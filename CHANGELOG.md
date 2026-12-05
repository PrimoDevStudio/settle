# Changelog

## 0.1.0 - unreleased

- Billable trait with Paystack customers, saved cards and one-off charges
- Subscriptions: checkout, saved-card subscribe, cancel at period end, cancel now, resume, plan swap
- Webhook route with HMAC-SHA512 verification and duplicate-delivery protection
- Laravel events for created, renewed, cancelled and failed-payment subscriptions
- `settle:plans` command
