<div class="settle settle-stack">
    <x-settle::styles />
    <x-settle::flash />

    @if ($subscription && ($subscription->valid() || $subscription->pastDue() || $subscription->status === \Settle\Models\Subscription::STATUS_PENDING))
        <x-settle::subscription :subscription="$subscription" :plan="$plan" :customer="$customer" />

        @if ($subscription->valid() && $plans->count() > 1)
            <section>
                <h2>Change plan</h2>
                <x-settle::pricing :plans="$plans" :current="$subscription->plan_code" />
            </section>
        @endif
    @else
        <section>
            <h2>Choose a plan</h2>
            @if ($plans->isEmpty())
                <p class="settle-muted">No plans are set up yet. Add them to config/settle.php.</p>
            @else
                <x-settle::pricing :plans="$plans" />
            @endif
        </section>
    @endif

    <x-settle::payments :payments="$payments" />
</div>
