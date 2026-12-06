# Changelog

## 1.0.0 - 2026-12-06

First release.

- `Billable` trait: customers, subscriptions, saved cards, one-off charges
- Checkout and saved-card subscriptions, cancel at period end, cancel now, resume, plan swap on the renewal date
- Signed, fingerprinted webhooks that are never applied twice, with Laravel events for each lifecycle change
- Billing portal routes and views: current plan, card on file, plan changes, cancel and resume, payment history
- Pricing table component with prices read from Paystack
- `settle.subscribed` route middleware
- Fake mode: a local Paystack stand-in with a test checkout page, in-process webhooks and `settle:fake` to trigger renewals and failures
- `settle:plans` to list the plans on your account
- Demo app in `demo/`
- Tested on Laravel 11, 12 and 13 with PHP 8.2 to 8.4
- Docker image and Railway config for the demo app
