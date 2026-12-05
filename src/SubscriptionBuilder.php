<?php

namespace Settle;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Settle\Exceptions\PaystackException;
use Settle\Models\Subscription;

class SubscriptionBuilder
{
    protected ?Carbon $startDate = null;

    public function __construct(
        protected Model $owner,
        protected string $type,
        protected string $planCode,
    ) {}

    /**
     * Delay the first charge, e.g. for a trial or to line up with an
     * existing billing date.
     */
    public function startingOn(Carbon $date): static
    {
        $this->startDate = $date;

        return $this;
    }

    /**
     * Send the customer to Paystack to pay and save their card. The
     * subscription becomes active when the subscription.create webhook
     * arrives.
     */
    public function checkout(array $options = []): Checkout
    {
        $this->owner->createAsPaystackCustomer();

        $data = app(Paystack::class)->initializeTransaction(array_filter([
            'email' => $this->owner->paystackEmail(),
            // Paystack ignores the amount when a plan is given, but the
            // field is still required.
            'amount' => $options['amount'] ?? 100,
            'plan' => $this->planCode,
            'callback_url' => $options['callback_url'] ?? null,
            'start_date' => $this->startDate?->toIso8601String(),
            'metadata' => [
                'settle_billable_type' => $this->owner->getMorphClass(),
                'settle_billable_id' => $this->owner->getKey(),
                'settle_subscription_type' => $this->type,
            ],
        ]));

        $this->pending();

        return new Checkout($data['authorization_url'], $data['reference']);
    }

    /**
     * Subscribe using the card already saved for this customer.
     */
    public function create(): Subscription
    {
        $customer = $this->owner->createAsPaystackCustomer();

        if (! $customer->authorization_code) {
            throw new PaystackException('No reusable card on file. Use checkout() first.');
        }

        $data = app(Paystack::class)->createSubscription(array_filter([
            'customer' => $customer->customer_code,
            'plan' => $this->planCode,
            'authorization' => $customer->authorization_code,
            'start_date' => $this->startDate?->toIso8601String(),
        ]));

        $subscription = $this->pending();

        $subscription->fill([
            'subscription_code' => $data['subscription_code'],
            'email_token' => $data['email_token'] ?? null,
            'status' => $data['status'] ?? Subscription::STATUS_ACTIVE,
            'amount' => $data['amount'] ?? null,
            'next_payment_at' => isset($data['next_payment_date']) ? Carbon::parse($data['next_payment_date']) : $this->startDate,
        ])->save();

        return $subscription;
    }

    protected function pending(): Subscription
    {
        return $this->owner->subscriptions()->updateOrCreate(
            ['type' => $this->type, 'status' => Subscription::STATUS_PENDING],
            ['plan_code' => $this->planCode],
        );
    }
}
