<?php

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Settle\Events\InvoicePaymentFailed;
use Settle\Events\SubscriptionRenewed;
use Settle\Testing\FakePaystack;

beforeEach(fn () => Http::preventStrayRequests());

function checkoutReference(string $url): string
{
    return basename(parse_url($url, PHP_URL_PATH));
}

it('runs a full checkout without touching the network', function () {
    $user = $this->user();

    $redirect = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'PLN_basic'])->headers->get('Location');
    expect($redirect)->toContain('/settle/fake/checkout/');

    $reference = checkoutReference($redirect);
    $this->get($redirect)->assertOk()->assertSee('R99')->assertSee('Test mode');

    $back = $this->post("/settle/fake/checkout/$reference", ['outcome' => 'success'])->headers->get('Location');
    expect($back)->toContain('/billing/return')->toContain($reference);

    $this->get($back)->assertRedirect('/billing')->assertSessionHas('settle.status');

    $user->refresh();
    expect($user->subscribed('default', 'PLN_basic'))->toBeTrue()
        ->and($user->subscription()->subscription_code)->toStartWith('SUB_fake_')
        ->and($user->paystackCustomer->card_last_four)->toBe('4081')
        ->and($user->payments()->where('status', 'success')->count())->toBe(1);

    $this->get('/billing')->assertSee('Active')->assertSee('Visa ending in 4081');
});

it('leaves nothing active when the card is declined', function () {
    $user = $this->user();
    $redirect = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'PLN_basic'])->headers->get('Location');
    $back = $this->post('/settle/fake/checkout/'.checkoutReference($redirect), ['outcome' => 'decline'])->headers->get('Location');

    $this->get($back)->assertSessionHas('settle.error');
    expect($user->fresh()->subscribed())->toBeFalse();
});

it('simulates renewals and failed renewals', function () {
    Event::fake([SubscriptionRenewed::class, InvoicePaymentFailed::class]);

    $user = $this->user();
    $redirect = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'PLN_plus'])->headers->get('Location');
    $this->post('/settle/fake/checkout/'.checkoutReference($redirect), ['outcome' => 'success']);

    $subscription = $user->fresh()->subscription();
    $firstRenewal = $subscription->next_payment_at;

    app(FakePaystack::class)->simulate($subscription->subscription_code, 'renewal');
    Event::assertDispatched(SubscriptionRenewed::class);
    expect($subscription->fresh()->next_payment_at->gt($firstRenewal))->toBeTrue()
        ->and($user->payments()->where('status', 'success')->count())->toBe(2);

    app(FakePaystack::class)->simulate($subscription->subscription_code, 'failed');
    Event::assertDispatched(InvoicePaymentFailed::class);
    expect($subscription->fresh()->pastDue())->toBeTrue();
});

it('swaps plans with the saved card', function () {
    $user = $this->user();
    $redirect = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'PLN_basic'])->headers->get('Location');
    $this->post('/settle/fake/checkout/'.checkoutReference($redirect), ['outcome' => 'success']);

    $this->actingAs($user->fresh())->post('/billing/swap', ['plan' => 'PLN_plus'])->assertSessionHas('settle.status');

    $user->refresh();
    expect($user->subscribed('default', 'PLN_plus'))->toBeTrue()
        ->and($user->subscriptions()->count())->toBe(1);
});

it('replaces the card from the test manage page', function () {
    $user = $this->user();
    $redirect = $this->actingAs($user)->post('/billing/subscribe', ['plan' => 'PLN_basic'])->headers->get('Location');
    $this->post('/settle/fake/checkout/'.checkoutReference($redirect), ['outcome' => 'success']);

    $manage = $this->actingAs($user->fresh())->get('/billing/card')->headers->get('Location');
    $this->post(parse_url($manage, PHP_URL_PATH))->assertRedirect('/billing');

    expect($user->fresh()->paystackCustomer->card_last_four)->toBe('5559');
});
