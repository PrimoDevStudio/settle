@props(['subscription', 'plan' => null, 'customer' => null])

@php
    $name = $plan?->name ?? $subscription->plan_code;
    $price = $plan?->price() ?? ($subscription->amount ? \Settle\Money::format($subscription->amount, $subscription->currency ?? config('settle.currency')) : null);
@endphp

<div class="settle-panel">
    <div class="settle-status">
        <div>
            <h2>{{ $name }}</h2>
            @if ($price)
                <p class="settle-muted">{{ $price }}@if ($plan?->period()) per {{ $plan->period() }}@endif</p>
            @endif
        </div>
        @if ($subscription->status === \Settle\Models\Subscription::STATUS_PENDING)
            <span class="settle-pill is-neutral">Waiting for payment</span>
        @elseif ($subscription->pastDue())
            <span class="settle-pill is-bad">Payment failed</span>
        @elseif ($subscription->onGracePeriod())
            <span class="settle-pill is-warn">Ends {{ $subscription->ends_at->toFormattedDateString() }}</span>
        @elseif ($subscription->active())
            <span class="settle-pill">Active</span>
        @else
            <span class="settle-pill is-neutral">Ended</span>
        @endif
    </div>

    <div class="settle-rows">
        @if ($subscription->status === \Settle\Models\Subscription::STATUS_PENDING)
            <p>We are waiting for Paystack to confirm your first payment. This page updates once it does.</p>
        @elseif ($subscription->pastDue())
            <p>Your last renewal did not go through. Update your card to keep your plan.</p>
        @elseif ($subscription->onGracePeriod())
            <p>Your plan will not renew. You keep access until {{ $subscription->ends_at->toFormattedDateString() }}.</p>
        @elseif ($subscription->active() && $subscription->next_payment_at)
            <p>Renews on {{ $subscription->next_payment_at->toFormattedDateString() }}.</p>
        @endif
        @if ($customer?->card_last_four)
            <p class="settle-muted">{{ ucfirst($customer->card_brand ?? 'Card') }} ending in {{ $customer->card_last_four }}@if ($customer->card_expiry), expires {{ $customer->card_expiry }}@endif</p>
        @endif
    </div>

    @if ($subscription->valid() || $subscription->pastDue())
        <div class="settle-actions">
            @if ($subscription->onGracePeriod())
                <form method="POST" action="{{ route('settle.resume') }}">
                    @csrf
                    <button class="settle-btn" type="submit">Keep my plan</button>
                </form>
            @endif
            @if ($subscription->subscription_code)
                <a class="settle-btn is-quiet" href="{{ route('settle.card') }}">Update card</a>
            @endif
            @if ($subscription->active())
                <form method="POST" action="{{ route('settle.cancel') }}" onsubmit="return confirm('Cancel your plan? You keep access until the end of the period you have paid for.')">
                    @csrf
                    <button class="settle-btn is-danger" type="submit">Cancel plan</button>
                </form>
            @endif
        </div>
    @endif
</div>
