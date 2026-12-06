# Settle demo

A small Laravel app ("Plotline", a pretend planning tool) that shows Settle end to end: a pricing page, checkout, the billing portal, renewals, a failed card and cancellation.

It runs in Settle's fake mode by default, so you need no Paystack account and no tunnel for webhooks.

```bash
composer setup
composer dev
```

Open http://localhost:8000 and log in as one of the two demo customers:

- **Thandi Mokoena** has no plan. Subscribe and pay on the test checkout page.
- **Sipho Dlamini** is already on the Team plan.

The billing page has demo controls that send the webhooks Paystack would send weeks later: a renewal, a declined renewal and a customer turning off renewal.

## Against your own Paystack test account

1. Create plans in the Paystack dashboard (test mode) and put their codes in `config/settle.php`.
2. In `.env`, set `SETTLE_FAKE=false` and your `PAYSTACK_SECRET_KEY` and `PAYSTACK_PUBLIC_KEY` test keys.
3. Expose the app (for example with Hookyard or any tunnel) and set the webhook URL in Paystack to `https://your-url/paystack/webhook`.

## Resetting

`php artisan demo:reset` wipes and reseeds the database. The scheduler runs it every night at 03:00 on the public demo.

## Deploying the demo (Docker, Railway)

`demo/Dockerfile` builds from the repository root, so the demo installs Settle from the same checkout:

```bash
docker build -f demo/Dockerfile -t settle-demo .
docker run -p 8080:8080 -e APP_KEY=base64:... settle-demo
```

On [Railway](https://railway.com), create a service from this repo, set the Dockerfile path to `demo/Dockerfile` and the health check path to `/up`, set `APP_KEY` and `APP_URL`, and generate a domain. A volume at `/data` is optional: the demo reseeds itself on every start and at 03:00 each night.
