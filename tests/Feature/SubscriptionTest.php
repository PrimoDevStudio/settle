<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Settle\Exceptions\PaystackException;
use Settle\Tests\TestCase;

beforeEach(function () {
    Http::preventStrayRequests();
});

function paystack(array $data): array
{
    return ['status' => true, 'message' => 'ok', 'data' => $data];
}

it('starts a checkout for a plan and records a pending subscription', function () {
    Http::fake([
        'api.paystack.co/customer' => Http::response(paystack(['customer_code' => 'CUS_new', 'email' => 'ada@example.com'])),
        'api.paystack.co/transaction/initialize' => Http::response(paystack([
            'authorization_url' => 'https://checkout.paystack.com/abc123',
            'access_code' => 'abc123',
            'reference' => 'ref_1',
        ])),
    ]);

    $user = $this->user();
    $checkout = $user->newSubscription('default', 'PLN_pro_monthly')->checkout(['callback_url' => 'https://app.test/billing']);

    expect($checkout->url)->toBe('https://checkout.paystack.com/abc123')
        ->and($user->subscription()->status)->toBe('pending')
        ->and($user->subscribed())->toBeFalse();

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/transaction/initialize')
        && $r['plan'] === 'PLN_pro_monthly'
        && $r['email'] === 'ada@example.com'
        && $r['metadata']['settle_subscription_type'] === 'default'
        && $r->hasHeader('Authorization', 'Bearer '.TestCase::SECRET));
});

it('subscribes with a saved card without a redirect', function () {
    Http::fake([
        'api.paystack.co/subscription' => Http::response(paystack([
            'subscription_code' => 'SUB_saved',
            'email_token' => 'tok',
            'status' => 'active',
            'amount' => 900000,
        ])),
    ]);

    $user = $this->user();
    $user->paystackCustomer()->create(['customer_code' => 'CUS_1', 'email' => 'ada@example.com', 'authorization_code' => 'AUTH_1']);

    $subscription = $user->newSubscription('default', 'PLN_team')->create();

    expect($subscription->subscription_code)->toBe('SUB_saved')
        ->and($user->fresh()->subscribed('default', 'PLN_team'))->toBeTrue();
});

it('refuses a saved-card subscription when there is no card', function () {
    $user = $this->user();
    $user->paystackCustomer()->create(['customer_code' => 'CUS_1', 'email' => 'ada@example.com']);

    $user->newSubscription('default', 'PLN_team')->create();
})->throws(PaystackException::class);

it('cancels at period end and can resume', function () {
    Http::fake([
        'api.paystack.co/subscription/disable' => Http::response(paystack([])),
        'api.paystack.co/subscription/enable' => Http::response(paystack([])),
    ]);
    $this->travelTo('2027-01-10');

    $user = $this->user();
    $subscription = $user->subscriptions()->create([
        'type' => 'default', 'plan_code' => 'PLN_pro', 'status' => 'active',
        'subscription_code' => 'SUB_1', 'email_token' => 'tok', 'next_payment_at' => '2027-01-28',
    ]);

    $subscription->cancel();

    expect($subscription->onGracePeriod())->toBeTrue()
        ->and($subscription->ends_at->toDateString())->toBe('2027-01-28')
        ->and($user->fresh()->subscribed())->toBeTrue();

    $subscription->resume();

    expect($subscription->active())->toBeTrue()->and($subscription->ends_at)->toBeNull();

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/subscription/disable') && $r['code'] === 'SUB_1' && $r['token'] === 'tok');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/subscription/enable'));
});

it('swaps plans starting on the current renewal date', function () {
    Http::fake([
        'api.paystack.co/subscription' => Http::response(paystack(['subscription_code' => 'SUB_2', 'email_token' => 'tok2', 'status' => 'active'])),
        'api.paystack.co/subscription/disable' => Http::response(paystack([])),
    ]);
    $this->travelTo('2027-01-10');

    $user = $this->user();
    $user->paystackCustomer()->create(['customer_code' => 'CUS_1', 'email' => 'ada@example.com', 'authorization_code' => 'AUTH_1']);
    $subscription = $user->subscriptions()->create([
        'type' => 'default', 'plan_code' => 'PLN_pro', 'status' => 'active',
        'subscription_code' => 'SUB_1', 'email_token' => 'tok', 'next_payment_at' => '2027-01-28',
    ]);

    $subscription->swap('PLN_team');

    expect($subscription->plan_code)->toBe('PLN_team')->and($subscription->subscription_code)->toBe('SUB_2');

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/subscription')
        && $r['plan'] === 'PLN_team'
        && str_starts_with($r['start_date'], '2027-01-28'));
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/subscription/disable') && $r['code'] === 'SUB_1');
});

it('surfaces Paystack errors with their message', function () {
    Http::fake(['api.paystack.co/*' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);

    $this->user()->checkoutCharge(10000, 'Setup fee');
})->throws(PaystackException::class, 'Invalid key');
