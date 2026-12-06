<?php

namespace Settle\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Settle\Events\InvoicePaymentFailed;
use Settle\Events\PaymentSucceeded;
use Settle\Events\SubscriptionCancelled;
use Settle\Events\SubscriptionCreated;
use Settle\Events\SubscriptionRenewed;
use Settle\Events\WebhookHandled;
use Settle\Events\WebhookReceived;
use Settle\Models\Customer;
use Settle\Models\Payment;
use Settle\Models\Subscription;
use Settle\Models\WebhookEvent;
use Throwable;

class WebhookController
{
    public function __invoke(Request $request): Response
    {
        $payload = $request->json()->all();
        $event = (string) ($payload['event'] ?? '');

        // Paystack retries with an identical body, so a hash of the raw body
        // identifies a delivery reliably.
        $fingerprint = hash('sha256', $request->getContent());

        try {
            $record = WebhookEvent::create([
                'event' => $event,
                'fingerprint' => $fingerprint,
                'payload' => $payload,
            ]);
        } catch (QueryException) {
            $existing = WebhookEvent::where('fingerprint', $fingerprint)->first();

            if ($existing?->processed_at) {
                return new Response('Already handled', 200);
            }

            $record = $existing;
        }

        event(new WebhookReceived($payload));

        try {
            $this->process($event, $payload['data'] ?? []);
        } catch (Throwable $e) {
            $record?->forceFill(['error' => $e->getMessage()])->save();

            // A non-2xx makes Paystack retry later.
            report($e);

            return new Response('Webhook failed', 500);
        }

        $record?->forceFill(['processed_at' => now(), 'error' => null])->save();

        event(new WebhookHandled($payload));

        return new Response('Webhook handled', 200);
    }

    /**
     * Apply an event to the local records. Also used when the customer
     * returns from checkout, so the portal is up to date before the
     * webhook arrives.
     */
    public function process(string $event, array $data): void
    {
        DB::transaction(function () use ($event, $data) {
            $method = 'handle'.Str::studly(str_replace('.', '_', $event));

            if (method_exists($this, $method)) {
                $this->{$method}($data);
            }
        });
    }

    protected function handleChargeSuccess(array $data): void
    {
        // The same charge can reach us twice: once when the customer returns
        // from checkout and once as a webhook. Records are updated both
        // times, events only fire the first time.
        $alreadyPaid = (bool) Payment::where('reference', $data['reference'] ?? '')->first()?->paid();

        $owner = $this->resolveOwner($data);

        if ($owner && ($auth = $data['authorization'] ?? null) && ($auth['reusable'] ?? false)) {
            $this->customerFor($owner, $data)->forceFill([
                'authorization_code' => $auth['authorization_code'] ?? null,
                'card_brand' => $auth['brand'] ?? $auth['card_type'] ?? null,
                'card_last_four' => $auth['last4'] ?? null,
                'card_expiry' => isset($auth['exp_month'], $auth['exp_year'])
                    ? sprintf('%02d/%s', $auth['exp_month'], substr((string) $auth['exp_year'], -2))
                    : null,
            ])->save();
        }

        $subscription = null;
        $planCode = $data['plan']['plan_code'] ?? (is_string($data['plan'] ?? null) ? $data['plan'] : null);

        if ($owner && $planCode) {
            $subscription = $owner->subscriptions()
                ->where('plan_code', $planCode)
                ->whereIn('status', [Subscription::STATUS_ACTIVE, Subscription::STATUS_ATTENTION, Subscription::STATUS_PENDING])
                ->first();
        }

        $payment = Payment::updateOrCreate(
            ['reference' => $data['reference']],
            [
                'billable_type' => $owner?->getMorphClass(),
                'billable_id' => $owner?->getKey(),
                'subscription_id' => $subscription?->id,
                'paystack_id' => $data['id'] ?? null,
                'amount' => (int) ($data['amount'] ?? 0),
                'currency' => $data['currency'] ?? config('settle.currency'),
                'status' => 'success',
                'description' => $data['metadata']['description'] ?? ($planCode ? 'Subscription '.$planCode : null),
                'paid_at' => isset($data['paid_at']) ? Carbon::parse($data['paid_at']) : now(),
            ],
        );

        if ($alreadyPaid) {
            return;
        }

        event(new PaymentSucceeded($payment, $data));

        if ($subscription && $subscription->status !== Subscription::STATUS_PENDING) {
            if ($subscription->pastDue()) {
                $subscription->forceFill(['status' => Subscription::STATUS_ACTIVE])->save();
            }

            event(new SubscriptionRenewed($subscription, $payment));
        }
    }

    protected function handleSubscriptionCreate(array $data): void
    {
        $owner = $this->resolveOwner($data);

        if (! $owner) {
            return;
        }

        $this->customerFor($owner, $data);

        $planCode = $data['plan']['plan_code'] ?? null;

        $subscription = Subscription::where('subscription_code', $data['subscription_code'])->first()
            ?? $owner->subscriptions()
                ->where('status', Subscription::STATUS_PENDING)
                ->where('plan_code', $planCode)
                ->first()
            ?? $owner->subscriptions()->make(['type' => 'default']);

        $subscription->forceFill([
            'subscription_code' => $data['subscription_code'],
            'email_token' => $data['email_token'] ?? $subscription->email_token,
            'plan_code' => $planCode ?? $subscription->plan_code,
            'status' => $data['status'] ?? Subscription::STATUS_ACTIVE,
            'amount' => $data['amount'] ?? $data['plan']['amount'] ?? null,
            'currency' => $data['plan']['currency'] ?? null,
            'next_payment_at' => isset($data['next_payment_date']) ? Carbon::parse($data['next_payment_date']) : null,
            'ends_at' => null,
        ])->save();

        // Link the first charge, which usually arrives just before this event.
        Payment::where('billable_type', $owner->getMorphClass())
            ->where('billable_id', $owner->getKey())
            ->whereNull('subscription_id')
            ->where('created_at', '>=', now()->subHour())
            ->where('description', 'like', '%'.$subscription->plan_code)
            ->update(['subscription_id' => $subscription->id]);

        event(new SubscriptionCreated($subscription, $data));
    }

    protected function handleSubscriptionNotRenew(array $data): void
    {
        $subscription = $this->subscription($data);

        if (! $subscription) {
            return;
        }

        $subscription->forceFill([
            'status' => Subscription::STATUS_NON_RENEWING,
            'ends_at' => isset($data['next_payment_date']) ? Carbon::parse($data['next_payment_date']) : $subscription->next_payment_at,
        ])->save();

        event(new SubscriptionCancelled($subscription, $data));
    }

    protected function handleSubscriptionDisable(array $data): void
    {
        $subscription = $this->subscription($data);

        if (! $subscription) {
            return;
        }

        $alreadyCancelled = $subscription->status === Subscription::STATUS_CANCELLED;

        $subscription->forceFill([
            'status' => ($data['status'] ?? null) === 'complete' ? Subscription::STATUS_COMPLETED : Subscription::STATUS_CANCELLED,
            'ends_at' => $subscription->ends_at ?? now(),
        ])->save();

        if (! $alreadyCancelled) {
            event(new SubscriptionCancelled($subscription, $data));
        }
    }

    protected function handleInvoicePaymentFailed(array $data): void
    {
        $subscription = $this->subscription($data['subscription'] ?? $data);

        if (! $subscription) {
            return;
        }

        $subscription->forceFill(['status' => Subscription::STATUS_ATTENTION])->save();

        event(new InvoicePaymentFailed($subscription, $data));
    }

    protected function handleInvoiceUpdate(array $data): void
    {
        $subscription = $this->subscription($data['subscription'] ?? []);

        if ($subscription && isset($data['subscription']['next_payment_date'])) {
            $subscription->forceFill([
                'next_payment_at' => Carbon::parse($data['subscription']['next_payment_date']),
            ])->save();
        }
    }

    protected function subscription(array $data): ?Subscription
    {
        $code = $data['subscription_code'] ?? null;

        return $code ? Subscription::where('subscription_code', $code)->first() : null;
    }

    protected function resolveOwner(array $data): ?Model
    {
        $meta = $data['metadata'] ?? [];

        if (is_array($meta) && isset($meta['settle_billable_type'], $meta['settle_billable_id'])) {
            $class = Model::getActualClassNameForMorph($meta['settle_billable_type']);

            if ($owner = $class::find($meta['settle_billable_id'])) {
                return $owner;
            }
        }

        $code = $data['customer']['customer_code'] ?? null;

        if ($code && ($customer = Customer::where('customer_code', $code)->first())) {
            return $customer->billable;
        }

        $email = $data['customer']['email'] ?? null;
        $model = config('settle.model');

        if ($email && class_exists($model)) {
            return $model::where('email', $email)->first();
        }

        return null;
    }

    protected function customerFor(Model $owner, array $data): Customer
    {
        $code = $data['customer']['customer_code'] ?? null;

        $customer = $owner->paystackCustomer;

        if (! $customer && $code) {
            $customer = $owner->paystackCustomer()->create([
                'customer_code' => $code,
                'email' => $data['customer']['email'] ?? $owner->paystackEmail(),
            ]);
        }

        return $customer;
    }
}
