@props([
    'plans' => app(\Settle\Plans::class)->all(),
    'current' => null,
    'action' => null,
    'button' => null,
])

@php
    $action ??= \Illuminate\Support\Facades\Route::has('settle.subscribe') ? route($current ? 'settle.swap' : 'settle.subscribe') : null;
@endphp

<div {{ $attributes->class(['settle']) }}>
    <x-settle::styles />
    <div class="settle-plans">
        @foreach ($plans as $plan)
            @php($isCurrent = $current === $plan->code)
            <div @class(['settle-plan', 'is-highlight' => $plan->highlight && ! $current, 'is-current' => $isCurrent])>
                <div>
                    <p class="settle-plan-name">{{ $plan->name }}</p>
                    @if ($plan->description)
                        <p class="settle-muted">{{ $plan->description }}</p>
                    @endif
                </div>
                @if ($plan->price())
                    <p class="settle-price">{{ $plan->price() }}@if ($plan->period()) <small>/ {{ $plan->period() }}</small>@endif</p>
                @endif
                @if ($plan->features)
                    <ul class="settle-features">
                        @foreach ($plan->features as $feature)
                            <li>{{ $feature }}</li>
                        @endforeach
                    </ul>
                @endif
                @if ($action)
                    <form method="POST" action="{{ $action }}">
                        @csrf
                        <input type="hidden" name="plan" value="{{ $plan->code }}">
                        @if ($isCurrent)
                            <button class="settle-btn is-quiet" type="button" disabled>Current plan</button>
                        @else
                            <button @class(['settle-btn', 'is-quiet' => ! $plan->highlight && ! $current]) type="submit">
                                {{ $button ?? ($current ? 'Switch to '.$plan->name : 'Choose '.$plan->name) }}
                            </button>
                        @endif
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</div>
