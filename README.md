<h1>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/logo/logo-dark.svg">
    <img src="docs/logo/logo-light.svg" alt="Settle" height="48">
  </picture>
</h1>

Subscription billing for Laravel apps that take payments through Paystack.

Plans, subscriptions, signed webhooks, saved cards and one-off charges, with an API that will feel familiar if you have used Laravel Cashier. It also ships a drop-in billing portal and a fake Paystack, so you can build and demo the whole flow before you have a Paystack account.

```bash
composer require primodevstudio/settle
```

<p>
  <img src="docs/portal.png" alt="Billing portal with the current plan, card on file, plan options and payment history" width="560">
</p>

Try it in a minute: the [demo app](demo) runs the full flow, including renewals and a failed card, with no keys.

## Why another Paystack package

Most Laravel Paystack packages either wrap the raw API and leave subscriptions to you, or were Cashier ports that are no longer maintained. The complaints that come up again and again:

| What people run into | What Settle does |
|---|---|
| Packages that only wrap the API, so every app rebuilds subscription state from scratch | Subscriptions, payments and saved cards are stored and kept in sync for you |
| Duplicate or out-of-order webhooks granting access twice or never | Every delivery is signature-checked and fingerprinted; a retry is never applied twice |
| No way to change plans, because Paystack has no plan change endpoint | `swap()` moves the customer to the new plan on their renewal date with no double charge |
| Testing locally needs a tunnel and a test account just to see a webhook | Fake mode serves a test checkout page and delivers signed webhooks in-process |
| Every app has to build its own billing page | A billing portal and pricing table you can use as is or publish and restyle |
| Abandoned forks that break on new Laravel releases | Tested against Laravel 12 and 13 on every push |

## Setup

Install the package into your Laravel app:

```bash
composer require primodevstudio/settle
```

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

## Billing portal

Register the portal routes in `routes/web.php`:

```php
use Settle\Settle;

Settle::routes();                                   // /billing, behind ['web', 'auth']
Settle::routes('account/billing', ['web', 'auth', 'verified']);
```

List the plans you sell in `config/settle.php` (publish it with `php artisan vendor:publish --tag=settle-config`). Names, descriptions and features live here; prices and intervals are read from Paystack so they always match what customers are charged:

```php
'plans' => [
    'PLN_solo_monthly' => ['name' => 'Solo', 'features' => ['3 boards', 'Email reminders']],
    'PLN_team_monthly' => ['name' => 'Team', 'features' => ['Unlimited boards', 'Up to 10 people'], 'highlight' => true],
],
```

The portal shows the current plan and its status, the card on file, plan changes, cancel and resume, and payment history. Customers without a plan see the pricing table and go to Paystack checkout; when they come back the payment is verified straight away, so the page is correct before the webhook lands.

To render it inside your own layout, set `SETTLE_PORTAL_LAYOUT=layouts.app`; the portal goes into the `content` section. The pieces are also Blade components:

```blade
<x-settle::pricing />                         {{-- public pricing page --}}
<x-settle::subscription :subscription="$sub" />
<x-settle::payments :payments="$payments" />
```

Colours are CSS variables (`--settle-accent`, `--settle-ink`, `--settle-radius` and so on) on the `.settle` wrapper. For bigger changes, `php artisan vendor:publish --tag=settle-views`.

## Protecting routes

```php
Route::middleware(['auth', 'settle.subscribed'])->group(...);              // any valid plan
Route::middleware(['auth', 'settle.subscribed:default,PLN_team'])->get(...); // a specific plan
```

Customers without a plan are sent to the billing portal. JSON requests get a 402.

## Fake mode

Set `SETTLE_FAKE=true` and Settle swaps the Paystack API for a local stand-in:

- Checkout goes to a test page on your own app, with a card that succeeds and one that is declined.
- Webhooks are signed with your secret and delivered in-process, through the same verification as real ones. No tunnel needed.
- Prices come from the `amount`, `currency` and `interval` you set on each plan in config.

Things that normally take a month can be triggered on demand:

```bash
php artisan settle:fake renewal ada@example.com
php artisan settle:fake failed ada@example.com      # renewal declined, subscription past due
php artisan settle:fake not-renew ada@example.com
```

`Settle\Testing\FakePaystack` can be used in your own feature tests the same way. Never enable fake mode where real customers pay.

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

## Testing

```bash
composer test
```

The suite never calls the real Paystack API. It covers the API client with faked HTTP responses, every webhook path, the portal, and full checkouts through fake mode.

## Roadmap

- Proration when moving to a more expensive plan mid-cycle
- Invoice PDFs from payment history
- Coupons through Paystack's split and discount features
- Seat-based plans

## Licence

MIT
