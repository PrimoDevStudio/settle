<h1>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/logo/logo-dark.svg">
    <img src="docs/logo/logo-light.svg" alt="Settle" height="48">
  </picture>
</h1>

Subscription billing for Laravel apps that take payments through Paystack.

Plans, subscriptions, signed webhooks, saved cards and one-off charges, with an API that will feel familiar if you have used Laravel Cashier.

```bash
composer require primodevstudio/settle
```

## Why another Paystack package

Most Laravel Paystack packages either wrap the raw API and leave subscriptions to you, or were Cashier ports that are no longer maintained. Settle covers the whole subscription lifecycle, handles webhooks safely, and is tested against every supported Laravel and PHP version on each release.

## Setup

Add your keys to `.env`:

```dotenv
PAYSTACK_SECRET_KEY=sk_test_xxx
PAYSTACK_PUBLIC_KEY=pk_test_xxx
SETTLE_CURRENCY=NGN
```

Run the migrations (or publish them first with `php artisan vendor:publish --tag=settle-migrations`):

```bash
php artisan migrate
```

Add the trait to your user model:

```php
use Settle\Billable;

class User extends Authenticatable
{
    use Billable;
}
```

In the Paystack dashboard, set the webhook URL to `https://your-app.com/paystack/webhook`. Exclude that path from CSRF protection:

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->validateCsrfTokens(except: ['paystack/webhook']);
})
```

List the plans on your account:

```bash
php artisan settle:plans
```

## Subscribing

Send the customer to Paystack to pay and save their card:

```php
return $request->user()
    ->newSubscription('default', 'PLN_pro_monthly')
    ->checkout(['callback_url' => route('billing')]);
```

The subscription is stored as `pending` and becomes `active` when Paystack sends `subscription.create`.

If the customer already has a saved card, skip the redirect:

```php
$user->newSubscription('default', 'PLN_team_monthly')->create();
```

Delay the first charge, for a trial:

```php
$user->newSubscription('default', 'PLN_pro_monthly')
    ->startingOn(now()->addDays(14))
    ->checkout();
```

## Checking access

```php
$user->subscribed();                       // any valid default subscription
$user->subscribed('default', 'PLN_team');  // on a specific plan
$user->subscription()->onGracePeriod();    // cancelled, still paid up
$user->subscription()->pastDue();          // last renewal failed
```

## Changing a subscription

```php
$subscription = $user->subscription();

$subscription->cancel();      // stops renewals, access until the paid period ends
$subscription->cancelNow();   // ends access immediately
$subscription->resume();      // only during the grace period
$subscription->swap('PLN_team_monthly');
```

Paystack has no in-place plan change. `swap()` creates the new subscription with the saved card, starting on the current renewal date so the customer is not charged twice, then disables the old one.

To let customers update their card, send them to Paystack's hosted page:

```php
return redirect($user->subscription()->manageUrl());
```

## One-off charges

```php
// Redirect to Paystack
return $user->checkoutCharge(250000, 'Onboarding session');

// Charge the saved card directly
$user->chargeSavedCard(250000, 'Extra seats');
```

Amounts are in the smallest currency unit (kobo, pesewas, cents).

## Webhooks

```mermaid
flowchart LR
    P[Paystack] -->|POST /paystack/webhook| V{Signature valid?}
    V -- no --> R400[400]
    V -- yes --> D{Seen this delivery?}
    D -- yes --> OK1[200, skipped]
    D -- no --> H[Update subscriptions and payments]
    H -- error --> R500[500, Paystack retries]
    H -- ok --> E[Dispatch Laravel event] --> OK2[200]
```

Every request is checked against the `x-paystack-signature` HMAC-SHA512 header. Each delivery is fingerprinted, so a retried webhook is never processed twice. If handling fails, Settle returns a 500 and keeps the event so Paystack's retry can finish the job.

Listen for the events you care about:

| Event | When |
|---|---|
| `Settle\Events\SubscriptionCreated` | Paystack confirmed a new subscription |
| `Settle\Events\SubscriptionRenewed` | A renewal charge succeeded |
| `Settle\Events\SubscriptionCancelled` | Renewals stopped |
| `Settle\Events\InvoicePaymentFailed` | A renewal failed; the subscription is past due |
| `Settle\Events\PaymentSucceeded` | Any successful charge |
| `Settle\Events\WebhookReceived` / `WebhookHandled` | Every verified webhook, before and after Settle handles it |

```php
Event::listen(InvoicePaymentFailed::class, function ($event) {
    $event->subscription->owner->notify(new PaymentFailed);
});
```

## Supported versions

| Laravel | PHP |
|---|---|
| 13.x | 8.3, 8.4 |
| 12.x | 8.2, 8.3, 8.4 |
| 11.x | 8.2, 8.3 |

## Testing

```bash
composer test
```

The suite never calls the real Paystack API.

## License

MIT
