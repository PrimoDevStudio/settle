<?php

use Illuminate\Support\Facades\Event;
use Settle\Events\InvoicePaymentFailed;
use Settle\Events\PaymentSucceeded;
use Settle\Events\SubscriptionCancelled;
use Settle\Events\SubscriptionCreated;
use Settle\Events\SubscriptionRenewed;
use Settle\Models\Subscription;
use Settle\Models\WebhookEvent;

it('rejects a webhook with a bad signature', function () {
    $this->postWebhook($this->fixture('charge.success'), 'sk_test_wrong')->assertStatus(400);

    expect(WebhookEvent::count())->toBe(0);
});

it('rejects a webhook with no signature', function () {
    $this->postJson('/paystack/webhook', $this->fixture('charge.success'))->assertStatus(400);
});

it('activates a pending subscription when Paystack confirms it', function () {
    Event::fake([SubscriptionCreated::class]);

    $user = $this->user();
    $user->subscriptions()->create(['type' => 'default', 'plan_code' => 'PLN_pro_monthly', 'status' => 'pending']);

    $this->postWebhook($this->fixture('subscription.create'))->assertOk();

    $subscription = $user->fresh()->subscription();

    expect($subscription->status)->toBe('active')
        ->and($subscription->subscription_code)->toBe('SUB_vsyqdmlzble3uii')
        ->and($subscription->next_payment_at->toDateString())->toBe('2027-01-28')
        ->and($user->fresh()->subscribed())->toBeTrue()
        ->and($user->fresh()->paystackCustomer->customer_code)->toBe('CUS_xnxdt6s1zg1f4nx');

    Event::assertDispatched(SubscriptionCreated::class);
});

it('creates a default subscription when none was pending', function () {
    $user = $this->user();

    $this->postWebhook($this->fixture('subscription.create'))->assertOk();

    expect($user->fresh()->subscribed('default', 'PLN_pro_monthly'))->toBeTrue();
});

it('processes a retried delivery only once', function () {
    Event::fake([PaymentSucceeded::class]);
    $this->user();
    $payload = $this->fixture('charge.success');

    $this->postWebhook($payload)->assertOk();
    $this->postWebhook($payload)->assertOk()->assertSee('Already handled');

    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
    expect(WebhookEvent::count())->toBe(1);
});

it('records payments and saves a reusable card', function () {
    $user = $this->user();

    $this->postWebhook($this->fixture('charge.success'))->assertOk();

    $payment = $user->payments()->first();
    $customer = $user->fresh()->paystackCustomer;

    expect($payment->paid())->toBeTrue()
        ->and($payment->amount)->toBe(500000)
        ->and($payment->total())->toBe('5000.00')
        ->and($customer->authorization_code)->toBe('AUTH_96xphygz')
        ->and($customer->card_last_four)->toBe('4081')
        ->and($customer->card_expiry)->toBe('12/30');
});

it('fires a renewal for charges on an active subscription', function () {
    Event::fake([SubscriptionRenewed::class]);
    $user = $this->user();
    $this->postWebhook($this->fixture('subscription.create'))->assertOk();

    $this->postWebhook($this->fixture('charge.success', ['data' => ['reference' => 'renewal-2027-01']]))->assertOk();

    Event::assertDispatched(SubscriptionRenewed::class, fn ($e) => $e->payment->reference === 'renewal-2027-01');
    expect($user->subscription()->payments()->count())->toBe(1);
});

it('marks a subscription past due when a renewal fails, and active again after payment', function () {
    Event::fake([InvoicePaymentFailed::class]);
    $user = $this->user();
    $this->postWebhook($this->fixture('subscription.create'))->assertOk();

    $this->postWebhook([
        'event' => 'invoice.payment_failed',
        'data' => ['subscription' => ['subscription_code' => 'SUB_vsyqdmlzble3uii'], 'amount' => 500000],
    ])->assertOk();

    expect($user->fresh()->subscription()->pastDue())->toBeTrue();
    Event::assertDispatched(InvoicePaymentFailed::class);

    $this->postWebhook($this->fixture('charge.success', ['data' => ['reference' => 'retry-ok']]))->assertOk();

    expect($user->fresh()->subscription()->active())->toBeTrue();
});

it('keeps access until the period ends when a subscription will not renew', function () {
    Event::fake([SubscriptionCancelled::class]);
    $user = $this->user();
    $this->postWebhook($this->fixture('subscription.create'))->assertOk();

    $this->travelTo('2027-01-10');

    $this->postWebhook([
        'event' => 'subscription.not_renew',
        'data' => ['subscription_code' => 'SUB_vsyqdmlzble3uii', 'status' => 'non-renewing', 'next_payment_date' => '2027-01-28T00:00:00.000Z'],
    ])->assertOk();

    $subscription = $user->fresh()->subscription();

    expect($subscription->onGracePeriod())->toBeTrue()
        ->and($user->fresh()->subscribed())->toBeTrue();

    $this->travelTo('2027-01-29');

    expect($user->fresh()->subscribed())->toBeFalse()
        ->and($user->fresh()->subscription()->ended())->toBeTrue();

    Event::assertDispatched(SubscriptionCancelled::class);
});

it('returns 500 and keeps the event for retry when handling throws', function () {
    $this->user();
    Subscription::creating(fn () => throw new RuntimeException('database down'));

    $this->postWebhook($this->fixture('subscription.create'))->assertStatus(500);

    $event = WebhookEvent::first();
    expect($event->processed_at)->toBeNull()->and($event->error)->toBe('database down');

    Subscription::flushEventListeners();

    $this->postWebhook($this->fixture('subscription.create'))->assertOk();
    expect(WebhookEvent::first()->processed_at)->not->toBeNull();
});
