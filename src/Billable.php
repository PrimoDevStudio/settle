<?php

namespace Settle;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Str;
use Settle\Models\Customer;
use Settle\Models\Payment;
use Settle\Models\Subscription;

trait Billable
{
    public function paystackCustomer(): MorphOne
    {
        return $this->morphOne(Customer::class, 'billable');
    }

    public function subscriptions(): MorphMany
    {
        return $this->morphMany(Subscription::class, 'billable')->latest('id');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'billable')->latest('id');
    }

    public function paystackEmail(): string
    {
        return $this->email;
    }

    /**
     * Name sent to Paystack when the customer is created. Override if your
     * model stores names differently.
     */
    public function paystackName(): array
    {
        $parts = preg_split('/\s+/', trim((string) ($this->name ?? '')), 2);

        return ['first_name' => $parts[0] ?? null, 'last_name' => $parts[1] ?? null];
    }

    public function createAsPaystackCustomer(): Customer
    {
        if ($existing = $this->paystackCustomer) {
            return $existing;
        }

        $data = app(Paystack::class)->createCustomer(array_filter([
            'email' => $this->paystackEmail(),
            ...$this->paystackName(),
        ]));

        return $this->paystackCustomer()->create([
            'customer_code' => $data['customer_code'],
            'email' => $data['email'] ?? $this->paystackEmail(),
        ]);
    }

    public function newSubscription(string $type, string $planCode): SubscriptionBuilder
    {
        return new SubscriptionBuilder($this, $type, $planCode);
    }

    public function subscription(string $type = 'default'): ?Subscription
    {
        return $this->subscriptions->firstWhere('type', $type);
    }

    public function subscribed(string $type = 'default', ?string $planCode = null): bool
    {
        $subscription = $this->subscription($type);

        if (! $subscription || ! $subscription->valid()) {
            return false;
        }

        return $planCode === null || $subscription->plan_code === $planCode;
    }

    public function onPlan(string $planCode): bool
    {
        return $this->subscriptions->contains(
            fn (Subscription $s) => $s->valid() && $s->plan_code === $planCode
        );
    }

    /**
     * Start a one-off payment. Returns a Checkout you can redirect to.
     *
     * @param  int  $amount  In the smallest currency unit (kobo, cents).
     */
    public function checkoutCharge(int $amount, string $description, array $options = []): Checkout
    {
        $reference = $options['reference'] ?? 'settle_'.Str::lower(Str::random(20));
        $currency = $options['currency'] ?? config('settle.currency');

        $data = app(Paystack::class)->initializeTransaction(array_filter([
            'email' => $this->paystackEmail(),
            'amount' => $amount,
            'currency' => $currency,
            'reference' => $reference,
            'callback_url' => $options['callback_url'] ?? null,
            'metadata' => [
                'settle_billable_type' => $this->getMorphClass(),
                'settle_billable_id' => $this->getKey(),
                'description' => $description,
            ],
        ]));

        $this->payments()->create([
            'reference' => $data['reference'] ?? $reference,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'pending',
            'description' => $description,
        ]);

        return new Checkout($data['authorization_url'], $data['reference'] ?? $reference);
    }

    /**
     * Charge the saved card without sending the customer to Paystack.
     */
    public function chargeSavedCard(int $amount, string $description, ?string $currency = null): Payment
    {
        $customer = $this->paystackCustomer;

        if (! $customer || ! $customer->authorization_code) {
            throw new Exceptions\PaystackException('No reusable card on file for this customer.');
        }

        $currency ??= config('settle.currency');

        $data = app(Paystack::class)->chargeAuthorization([
            'email' => $customer->email,
            'amount' => $amount,
            'currency' => $currency,
            'authorization_code' => $customer->authorization_code,
            'metadata' => ['description' => $description],
        ]);

        $payment = $this->payments()->updateOrCreate(
            ['reference' => $data['reference']],
            [
                'paystack_id' => $data['id'] ?? null,
                'amount' => $data['amount'] ?? $amount,
                'currency' => $data['currency'] ?? $currency,
                'status' => $data['status'] ?? 'pending',
                'description' => $description,
                'paid_at' => ($data['status'] ?? null) === 'success' ? now() : null,
            ],
        );

        if ($payment->paid()) {
            event(new Events\PaymentSucceeded($payment, $data));
        }

        return $payment;
    }
}
