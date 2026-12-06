<?php

namespace Settle\Testing;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Settle\Exceptions\PaystackException;
use Settle\Http\Controllers\WebhookController;
use Settle\Http\Middleware\VerifyWebhookSignature;
use Settle\Paystack;

/**
 * A local stand-in for the Paystack API. It keeps its state in the cache,
 * serves a test checkout page and delivers signed webhooks to the app
 * in-process, so the whole billing flow runs without network access.
 */
class FakePaystack extends Paystack
{
    public const TEST_CARD = ['brand' => 'visa', 'last4' => '4081', 'exp_month' => '12', 'exp_year' => '2030'];

    public function __construct()
    {
        parent::__construct((string) config('settle.secret'));
    }

    public function initializeTransaction(array $payload): array
    {
        $reference = $payload['reference'] ?? 'fake_'.Str::lower(Str::random(16));
        $plan = isset($payload['plan']) ? $this->plan($payload['plan']) : null;

        $this->store('tx', $reference, [
            'status' => 'pending',
            'payload' => $payload,
            'amount' => $plan['amount'] ?? (int) ($payload['amount'] ?? 0),
            'currency' => $plan['currency'] ?? $payload['currency'] ?? config('settle.currency'),
        ]);

        return [
            'authorization_url' => route('settle.fake.checkout', $reference),
            'access_code' => Str::random(12),
            'reference' => $reference,
        ];
    }

    public function verifyTransaction(string $reference): array
    {
        $tx = $this->load('tx', $reference) ?? throw new PaystackException('Transaction reference not found', 404);

        return $tx['charge'] ?? ['reference' => $reference, 'status' => $tx['status'] === 'pending' ? 'abandoned' : $tx['status']];
    }

    public function chargeAuthorization(array $payload): array
    {
        $customer = $this->customerByEmail($payload['email']);
        $charge = $this->charge(
            reference: 'fake_'.Str::lower(Str::random(16)),
            amount: (int) $payload['amount'],
            currency: $payload['currency'] ?? config('settle.currency'),
            customer: $customer,
            metadata: $payload['metadata'] ?? [],
        );

        $this->later('charge.success', $charge);

        return $charge;
    }

    public function createCustomer(array $payload): array
    {
        $existing = $this->customerByEmail($payload['email'], create: false);

        return $existing ?? $this->customerByEmail($payload['email']);
    }

    public function createSubscription(array $payload): array
    {
        $customer = $this->load('cus', $payload['customer']) ?? throw new PaystackException('Customer not found', 404);
        $start = isset($payload['start_date']) ? Carbon::parse($payload['start_date']) : null;
        $subscription = $this->newSubscription($payload['plan'], $customer, $start);

        $this->later('subscription.create', $this->subscriptionPayload($subscription));

        if ($start === null) {
            $this->later('charge.success', $this->renewalCharge($subscription));
        }

        return $this->subscriptionPayload($subscription);
    }

    public function fetchSubscription(string $code): array
    {
        return $this->subscriptionPayload($this->subscription($code));
    }

    public function disableSubscription(string $code, string $token): array
    {
        $this->updateSubscription($code, ['status' => 'non-renewing']);

        return [];
    }

    public function enableSubscription(string $code, string $token): array
    {
        $this->updateSubscription($code, ['status' => 'active']);

        return [];
    }

    public function manageSubscriptionLink(string $code): string
    {
        $this->subscription($code);

        return route('settle.fake.manage', $code);
    }

    public function plans(): array
    {
        return collect(config('settle.plans', []))->map(fn (array $plan, string $code) => [
            'plan_code' => $code,
            'name' => $plan['name'] ?? $code,
            'amount' => (int) ($plan['amount'] ?? 0),
            'interval' => $plan['interval'] ?? 'monthly',
            'currency' => $plan['currency'] ?? config('settle.currency'),
        ])->values()->all();
    }

    public function refund(string $transaction, ?int $amount = null): array
    {
        return ['status' => 'processed', 'transaction' => $transaction, 'amount' => $amount];
    }

    /**
     * Called by the test checkout page when the customer pays.
     */
    public function completeCheckout(string $reference, bool $succeed): string
    {
        $tx = $this->load('tx', $reference) ?? abort(404);
        $payload = $tx['payload'];
        $callback = $payload['callback_url'] ?? url('/');
        $back = $callback.(str_contains($callback, '?') ? '&' : '?').http_build_query(['trxref' => $reference, 'reference' => $reference]);

        if ($tx['status'] !== 'pending') {
            return $back;
        }

        if (! $succeed) {
            $this->store('tx', $reference, ['status' => 'failed'] + $tx);

            return $back;
        }

        $customer = $this->customerByEmail($payload['email']);
        $plan = isset($payload['plan']) ? $this->plan($payload['plan']) : null;

        $charge = $this->charge($reference, $tx['amount'], $tx['currency'], $customer, $payload['metadata'] ?? [], $plan);
        $this->store('tx', $reference, ['status' => 'success', 'charge' => $charge] + $tx);
        $this->deliver('charge.success', $charge);

        if ($plan) {
            $start = isset($payload['start_date']) ? Carbon::parse($payload['start_date']) : null;
            $subscription = $this->newSubscription($plan['plan_code'], $customer, $start, $payload['metadata'] ?? []);
            $this->deliver('subscription.create', $this->subscriptionPayload($subscription));
        }

        return $back;
    }

    /**
     * Called by the test "update card" page.
     */
    public function replaceCard(string $code): void
    {
        $subscription = $this->subscription($code);
        $customer = $this->load('cus', $subscription['customer']);
        $customer['authorization'] = $this->authorization(['brand' => 'mastercard', 'last4' => '5559', 'exp_month' => '08', 'exp_year' => '2031']);
        $this->store('cus', $customer['customer_code'], $customer);

        // Paystack confirms the new card with a small charge.
        $this->deliver('charge.success', $this->charge(
            reference: 'fake_'.Str::lower(Str::random(16)),
            amount: 5000,
            currency: $subscription['plan']['currency'],
            customer: $customer,
            metadata: ['description' => 'Card check'],
        ));

        if ($subscription['status'] === 'attention') {
            $this->deliver('charge.success', $this->renewalCharge($subscription));
            $this->updateSubscription($code, ['status' => 'active']);
        }
    }

    /**
     * Push the subscription through an event that would normally happen
     * days or weeks later: 'renewal', 'failed' or 'not-renew'.
     */
    public function simulate(string $code, string $event): void
    {
        $subscription = $this->subscription($code);

        match ($event) {
            'renewal' => $this->deliver('charge.success', $this->renewalCharge($this->advance($subscription))),
            'failed' => $this->failRenewal($subscription),
            'not-renew' => $this->deliver('subscription.not_renew', $this->subscriptionPayload(
                $this->updateSubscription($code, ['status' => 'non-renewing'])
            )),
            default => throw new \InvalidArgumentException("Unknown event [$event]. Use renewal, failed or not-renew."),
        };
    }

    public function deliver(string $event, array $data): void
    {
        $body = json_encode(['event' => $event, 'data' => $data]);

        $request = Request::create('/'.config('settle.webhook.path'), 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, (string) config('settle.secret')),
        ], content: $body);

        $response = app(VerifyWebhookSignature::class)->handle($request, fn ($r) => app(WebhookController::class)($r));

        if ($response->getStatusCode() >= 300) {
            throw new \RuntimeException("Fake webhook $event was rejected with HTTP ".$response->getStatusCode());
        }
    }

    protected function later(string $event, array $data): void
    {
        // Paystack sends these after the API call returns, never during it.
        app()->terminating(fn () => $this->deliver($event, $data));
    }

    protected function failRenewal(array $subscription): void
    {
        $subscription = $this->updateSubscription($subscription['subscription_code'], ['status' => 'attention']);

        $this->deliver('invoice.payment_failed', [
            'invoice_code' => 'INV_fake_'.Str::lower(Str::random(10)),
            'amount' => $subscription['amount'],
            'status' => 'failed',
            'paid' => false,
            'subscription' => $this->subscriptionPayload($subscription),
            'customer' => $this->customerPayload($this->load('cus', $subscription['customer'])),
        ]);
    }

    protected function advance(array $subscription): array
    {
        $next = $this->addInterval(Carbon::parse($subscription['next_payment_date']), $subscription['plan']['interval']);

        $subscription = $this->updateSubscription($subscription['subscription_code'], [
            'status' => 'active',
            'next_payment_date' => $next->toIso8601String(),
        ]);

        $this->deliver('invoice.update', [
            'status' => 'success',
            'paid' => true,
            'subscription' => $this->subscriptionPayload($subscription),
        ]);

        return $subscription;
    }

    protected function renewalCharge(array $subscription): array
    {
        return $this->charge(
            reference: 'fake_'.Str::lower(Str::random(16)),
            amount: $subscription['amount'],
            currency: $subscription['plan']['currency'],
            customer: $this->load('cus', $subscription['customer']),
            metadata: [],
            plan: $subscription['plan'],
        );
    }

    protected function newSubscription(string $planCode, array $customer, ?Carbon $start, array $metadata = []): array
    {
        $plan = $this->plan($planCode);
        $code = 'SUB_fake_'.Str::lower(Str::random(10));

        $subscription = [
            'subscription_code' => $code,
            'email_token' => Str::lower(Str::random(16)),
            'status' => 'active',
            'amount' => $plan['amount'],
            'plan' => $plan,
            'customer' => $customer['customer_code'],
            'metadata' => $metadata,
            'next_payment_date' => ($start ?? $this->addInterval(now(), $plan['interval']))->toIso8601String(),
        ];

        $this->store('sub', $code, $subscription);

        return $subscription;
    }

    protected function subscriptionPayload(array $subscription): array
    {
        $customer = $this->load('cus', $subscription['customer']);

        return [
            'subscription_code' => $subscription['subscription_code'],
            'email_token' => $subscription['email_token'],
            'status' => $subscription['status'],
            'amount' => $subscription['amount'],
            'next_payment_date' => $subscription['next_payment_date'],
            'plan' => $subscription['plan'],
            'customer' => $this->customerPayload($customer),
            'authorization' => $customer['authorization'] ?? null,
            'metadata' => $subscription['metadata'] ?? [],
        ];
    }

    protected function charge(string $reference, int $amount, string $currency, array $customer, array $metadata = [], ?array $plan = null): array
    {
        $customer['authorization'] ??= $this->authorization(self::TEST_CARD);
        $this->store('cus', $customer['customer_code'], $customer);

        return [
            'id' => random_int(100000000, 999999999),
            'reference' => $reference,
            'status' => 'success',
            'amount' => $amount,
            'currency' => $currency,
            'channel' => 'card',
            'paid_at' => now()->toIso8601String(),
            'metadata' => $metadata,
            'customer' => $this->customerPayload($customer),
            'authorization' => $customer['authorization'],
            'plan' => $plan ?? [],
        ];
    }

    protected function authorization(array $card): array
    {
        return [
            'authorization_code' => 'AUTH_fake_'.Str::lower(Str::random(10)),
            'card_type' => $card['brand'],
            'brand' => $card['brand'],
            'last4' => $card['last4'],
            'exp_month' => $card['exp_month'],
            'exp_year' => $card['exp_year'],
            'reusable' => true,
        ];
    }

    protected function customerByEmail(string $email, bool $create = true): ?array
    {
        $code = Cache::get($this->key('email', strtolower($email)));

        if ($code && ($customer = $this->load('cus', $code))) {
            return $customer;
        }

        if (! $create) {
            return null;
        }

        $customer = ['customer_code' => 'CUS_fake_'.Str::lower(Str::random(10)), 'email' => $email];
        $this->store('cus', $customer['customer_code'], $customer);
        Cache::forever($this->key('email', strtolower($email)), $customer['customer_code']);

        return $customer;
    }

    protected function customerPayload(array $customer): array
    {
        return ['customer_code' => $customer['customer_code'], 'email' => $customer['email']];
    }

    protected function plan(string $code): array
    {
        $plan = collect($this->plans())->firstWhere('plan_code', $code);

        if (! $plan) {
            throw new PaystackException("Plan $code is not in config('settle.plans').", 404);
        }

        return $plan;
    }

    protected function subscription(string $code): array
    {
        return $this->load('sub', $code) ?? throw new PaystackException('Subscription not found', 404);
    }

    protected function updateSubscription(string $code, array $changes): array
    {
        $subscription = array_replace($this->subscription($code), $changes);
        $this->store('sub', $code, $subscription);

        return $subscription;
    }

    protected function addInterval(Carbon $date, string $interval): Carbon
    {
        return match ($interval) {
            'hourly' => $date->copy()->addHour(),
            'daily' => $date->copy()->addDay(),
            'weekly' => $date->copy()->addWeek(),
            'quarterly' => $date->copy()->addMonthsNoOverflow(3),
            'biannually' => $date->copy()->addMonthsNoOverflow(6),
            'annually' => $date->copy()->addYear(),
            default => $date->copy()->addMonthNoOverflow(),
        };
    }

    protected function load(string $type, string $id): ?array
    {
        return Cache::get($this->key($type, $id));
    }

    protected function store(string $type, string $id, array $value): void
    {
        Cache::forever($this->key($type, $id), $value);
    }

    protected function key(string $type, string $id): string
    {
        return "settle-fake:$type:$id";
    }
}
