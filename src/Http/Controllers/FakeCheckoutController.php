<?php

namespace Settle\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Settle\Money;
use Settle\Testing\FakePaystack;

class FakeCheckoutController
{
    public function __construct(protected FakePaystack $fake) {}

    public function show(string $reference): View
    {
        $tx = Cache::get("settle-fake:tx:$reference") ?? abort(404);

        return view('settle::fake.checkout', [
            'reference' => $reference,
            'email' => $tx['payload']['email'] ?? '',
            'amount' => Money::format($tx['amount'], $tx['currency']),
            'description' => isset($tx['payload']['plan'])
                ? collect($this->fake->plans())->firstWhere('plan_code', $tx['payload']['plan'])['name'] ?? 'Subscription'
                : ($tx['payload']['metadata']['description'] ?? 'Payment'),
            'done' => $tx['status'] !== 'pending',
        ]);
    }

    public function pay(Request $request, string $reference): RedirectResponse
    {
        return redirect()->away($this->fake->completeCheckout($reference, $request->input('outcome') !== 'decline'));
    }

    public function manage(string $code): View
    {
        return view('settle::fake.manage', ['code' => $code]);
    }

    public function replace(string $code): RedirectResponse
    {
        $this->fake->replaceCard($code);

        return redirect()->route('settle.portal')->with('settle.status', 'Card updated.');
    }
}
