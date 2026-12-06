<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Settle\Testing\FakePaystack;

class DemoController extends Controller
{
    public function login(): View
    {
        return view('login', ['users' => User::orderBy('id')->get()]);
    }

    public function loginAs(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('settle.portal'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function boards(Request $request): View
    {
        return view('boards', ['user' => $request->user()]);
    }

    /**
     * Push the signed-in customer's subscription forward in time, so a
     * renewal or failed card can be seen without waiting a month.
     */
    public function simulate(Request $request, string $event, FakePaystack $fake): RedirectResponse
    {
        abort_unless(config('settle.fake'), 404);

        $subscription = $request->user()->subscription();

        if (! $subscription?->subscription_code) {
            return back()->with('settle.error', 'Subscribe first, then try this.');
        }

        $fake->simulate($subscription->subscription_code, $event);

        return back()->with('settle.status', match ($event) {
            'renewal' => 'A month has passed: Paystack renewed the plan and charged the saved card.',
            'failed' => 'The renewal charge was declined. The plan is now past due.',
            'not-renew' => 'The customer turned off renewal from Paystack\'s side.',
        });
    }
}
