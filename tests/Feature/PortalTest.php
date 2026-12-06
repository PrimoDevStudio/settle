<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Settle\Settle;

beforeEach(function () {
    Http::preventStrayRequests();

    config(['settle.plans' => [
        'PLN_starter' => ['name' => 'Starter', 'features' => ['1 project']],
        'PLN_pro' => ['name' => 'Pro', 'features' => ['10 projects'], 'highlight' => true],
    ]]);

    Settle::routes('billing', ['web', 'auth']);

    Http::fake([
        'api.paystack.co/plan*' => Http::response(paystack([
            ['plan_code' => 'PLN_starter', 'name' => 'Starter', 'amount' => 900000, 'interval' => 'monthly', 'currency' => 'NGN'],
            ['plan_code' => 'PLN_pro', 'name' => 'Pro', 'amount' => 2500000, 'interval' => 'monthly', 'currency' => 'NGN'],
        ])),
    ]);
});

it('shows the plans with prices from Paystack to a customer without a plan', function () {
    $this->actingAs($this->user())
        ->get('/billing')
        ->assertOk()
        ->assertSee('Choose a plan')
        ->assertSee('₦9,000')
        ->assertSee('₦25,000')
        ->assertSee('Choose Pro');
});

it('sends a new customer to checkout', function () {
    Http::fake([
        'api.paystack.co/customer' => Http::response(paystack(['customer_code' => 'CUS_1', 'email' => 'ada@example.com'])),
        'api.paystack.co/transaction/initialize' => Http::response(paystack([
            'authorization_url' => 'https://checkout.paystack.com/xyz', 'reference' => 'ref_9',
        ])),
    ]);

    $this->actingAs($user = $this->user())
        ->post('/billing/subscribe', ['plan' => 'PLN_pro'])
        ->assertRedirect('https://checkout.paystack.com/xyz');

    expect($user->fresh()->subscription()->status)->toBe('pending');
});

it('rejects plans that are not on sale', function () {
    $this->actingAs($this->user())
        ->from('/billing')
        ->post('/billing/subscribe', ['plan' => 'PLN_secret'])
        ->assertSessionHasErrors('plan');
});

it('confirms the payment when the customer returns from checkout', function () {
    $user = $this->user();
    $user->paystackCustomer()->create(['customer_code' => 'CUS_1', 'email' => 'ada@example.com']);
    $user->subscriptions()->create(['type' => 'default', 'plan_code' => 'PLN_pro', 'status' => 'pending']);

    Http::fake([
        'api.paystack.co/transaction/verify/ref_9' => Http::response(paystack($this->fixture('charge.success', [
            'data' => ['reference' => 'ref_9', 'customer' => ['customer_code' => 'CUS_1', 'email' => 'ada@example.com']],
        ])['data'])),
    ]);

    $this->actingAs($user)
        ->get('/billing/return?reference=ref_9')
        ->assertRedirect('/billing')
        ->assertSessionHas('settle.status');

    expect($user->payments()->where('reference', 'ref_9')->value('status'))->toBe('success')
        ->and($user->fresh()->paystackCustomer->authorization_code)->not->toBeNull();
});

it('tells the customer when the payment failed', function () {
    Http::fake([
        'api.paystack.co/transaction/verify/ref_bad' => Http::response(paystack(['reference' => 'ref_bad', 'status' => 'failed'])),
    ]);

    $this->actingAs($this->user())
        ->get('/billing/return?reference=ref_bad')
        ->assertSessionHas('settle.error');
});

it('cancels and resumes from the portal', function () {
    Http::fake([
        'api.paystack.co/subscription/disable' => Http::response(paystack([])),
        'api.paystack.co/subscription/enable' => Http::response(paystack([])),
    ]);

    $user = $this->user();
    $subscription = $user->subscriptions()->create([
        'type' => 'default', 'plan_code' => 'PLN_pro', 'status' => 'active',
        'subscription_code' => 'SUB_1', 'email_token' => 'tok', 'next_payment_at' => now()->addDays(10),
    ]);

    $this->actingAs($user)->post('/billing/cancel')->assertSessionHas('settle.status');
    expect($subscription->fresh()->onGracePeriod())->toBeTrue();

    $this->actingAs($user)->get('/billing')->assertSee('Keep my plan');

    $this->actingAs($user)->post('/billing/resume')->assertSessionHas('settle.status');
    expect($subscription->fresh()->active())->toBeTrue();
});

it('guards routes with the subscribed middleware', function () {
    Route::get('/pro', fn () => 'pro area')->middleware(['web', 'auth', 'settle.subscribed']);

    $user = $this->user();
    $this->actingAs($user)->get('/pro')->assertRedirect('/billing');

    $user->subscriptions()->create(['type' => 'default', 'plan_code' => 'PLN_pro', 'status' => 'active', 'subscription_code' => 'SUB_2', 'email_token' => 't']);
    $this->actingAs($user->fresh())->get('/pro')->assertOk()->assertSee('pro area');
});
