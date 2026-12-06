<?php

namespace Settle\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Settle\Exceptions\PaystackException;
use Settle\Paystack;
use Settle\Plans;

class BillingController
{
    public function __construct(protected Plans $plans) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $subscription = $user->subscription($this->type());

        $data = [
            'plans' => $this->plans->all(),
            'subscription' => $subscription,
            'plan' => $this->plans->find($subscription?->plan_code),
            'customer' => $user->paystackCustomer,
            'payments' => $user->payments()->where('status', 'success')->limit(12)->get(),
        ];

        return config('settle.portal.layout')
            ? view('settle::portal-in-layout', $data)
            : view('settle::portal', $data);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $plan = $this->validPlan($request);
        $user = $request->user();

        if ($user->subscribed($this->type())) {
            return $this->back('You already have a plan. Change it below instead.', 'error');
        }

        return $this->attempt(function () use ($user, $plan) {
            $builder = $user->newSubscription($this->type(), $plan);

            if ($user->paystackCustomer?->hasCard()) {
                $builder->create();

                return $this->back('You are subscribed. Your saved card will be charged.');
            }

            return redirect()->away($builder->checkout(['callback_url' => route('settle.return')])->url);
        });
    }

    /**
     * Paystack sends the customer back here after checkout. The webhook does
     * the authoritative work; verifying here just means the portal shows the
     * right state straight away.
     */
    public function returned(Request $request, Paystack $paystack, WebhookController $webhooks): RedirectResponse
    {
        $reference = (string) ($request->query('reference') ?? $request->query('trxref') ?? '');

        if ($reference === '') {
            return $this->back();
        }

        try {
            $transaction = $paystack->verifyTransaction($reference);
        } catch (PaystackException) {
            return $this->back('We could not confirm that payment yet. It will update here once Paystack lets us know.', 'error');
        }

        if (($transaction['status'] ?? null) !== 'success') {
            return $this->back('The payment did not go through. No money was taken.', 'error');
        }

        $webhooks->process('charge.success', $transaction);

        return $this->back('Payment received. Thank you.');
    }

    public function swap(Request $request): RedirectResponse
    {
        $plan = $this->validPlan($request);
        $subscription = $request->user()->subscription($this->type());

        if (! $subscription?->valid()) {
            return $this->back('There is no active plan to change.', 'error');
        }

        if ($subscription->plan_code === $plan) {
            return $this->back();
        }

        return $this->attempt(function () use ($subscription, $plan) {
            $subscription->swap($plan);

            return $this->back('Plan changed. The new price applies from your next billing date.');
        });
    }

    public function cancel(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription($this->type());

        if (! $subscription?->active()) {
            return $this->back();
        }

        return $this->attempt(function () use ($subscription) {
            $subscription->cancel();

            return $this->back($subscription->ends_at?->isFuture()
                ? 'Your plan will not renew. You keep access until '.$subscription->ends_at->toFormattedDateString().'.'
                : 'Your plan has been cancelled.');
        });
    }

    public function resume(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription($this->type());

        if (! $subscription?->onGracePeriod()) {
            return $this->back();
        }

        return $this->attempt(function () use ($subscription) {
            $subscription->resume();

            return $this->back('Welcome back. Your plan will renew as normal.');
        });
    }

    public function card(Request $request): RedirectResponse
    {
        $subscription = $request->user()->subscription($this->type());

        if (! $subscription?->valid() && ! $subscription?->pastDue()) {
            return $this->back();
        }

        return $this->attempt(fn () => redirect()->away($subscription->manageUrl()));
    }

    protected function validPlan(Request $request): string
    {
        $request->validate(['plan' => ['required', 'string', function ($attribute, $value, $fail) {
            if (! $this->plans->has($value)) {
                $fail('That plan is not available.');
            }
        }]]);

        return $request->input('plan');
    }

    protected function attempt(callable $action): RedirectResponse
    {
        try {
            return $action();
        } catch (PaystackException $e) {
            report($e);

            return $this->back('Paystack could not complete that just now. Please try again in a minute.', 'error');
        }
    }

    protected function back(?string $message = null, string $level = 'status'): RedirectResponse
    {
        $redirect = redirect(config('settle.portal.return_to') ?? route('settle.portal'));

        return $message ? $redirect->with('settle.'.$level, $message) : $redirect;
    }

    protected function type(): string
    {
        return (string) config('settle.portal.subscription_type', 'default');
    }
}
