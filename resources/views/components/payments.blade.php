@props(['payments'])

@php($plans = app(\Settle\Plans::class)->all()->keyBy('code'))

@if ($payments->isNotEmpty())
    <div class="settle-panel">
        <h2>Payments</h2>
        <table>
            <thead>
                <tr><th>Date</th><th>Description</th><th class="is-num">Amount</th></tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ ($payment->paid_at ?? $payment->created_at)->toFormattedDateString() }}</td>
                        @php($code = preg_match('/^Subscription (\S+)$/', (string) $payment->description, $m) ? $m[1] : null)
                        <td>{{ $code && $plans->has($code) ? $plans[$code]->name.' plan' : ($payment->description ?? 'Payment') }}</td>
                        <td class="is-num">{{ \Settle\Money::format($payment->amount, $payment->currency) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
