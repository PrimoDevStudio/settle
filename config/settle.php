<?php

return [

    /*
    | Your Paystack secret key. It is used for API calls and for verifying
    | the signature on incoming webhooks.
    */
    'secret' => env('PAYSTACK_SECRET_KEY'),

    'public_key' => env('PAYSTACK_PUBLIC_KEY'),

    'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),

    /*
    | Default currency for one-off charges. Subscription currency always
    | comes from the Paystack plan.
    */
    'currency' => env('SETTLE_CURRENCY', 'NGN'),

    /*
    | The model that uses the Billable trait.
    */
    'model' => env('SETTLE_MODEL', 'App\\Models\\User'),

    /*
    | Webhook route. Point your Paystack dashboard at {APP_URL}/{path}.
    */
    'webhook' => [
        'path' => env('SETTLE_WEBHOOK_PATH', 'paystack/webhook'),
        'middleware' => [],
        // Paystack only sends webhooks from these addresses. Leave empty to
        // rely on the signature alone (recommended behind proxies).
        'allowed_ips' => array_filter(explode(',', (string) env('SETTLE_WEBHOOK_IPS', ''))),
    ],

    /*
    | How long a cancelled subscription keeps access when it was paid up
    | to a known date and Paystack does not tell us the period end.
    */
    'grace_days' => (int) env('SETTLE_GRACE_DAYS', 0),

    /*
    | The plans shown on the pricing table and in the billing portal, keyed
    | by Paystack plan code. Amounts and intervals are read from Paystack;
    | set them here only for fake mode or if the API is unreachable.
    |
    | 'PLN_xxxxxxxx' => [
    |     'name' => 'Pro',
    |     'description' => 'For small teams',
    |     'features' => ['5 projects', 'Email support'],
    |     'highlight' => true,
    | ],
    */
    'plans' => [],

    /*
    | Billing portal, registered with Settle::routes() in routes/web.php.
    | Set 'layout' to one of your Blade layouts to render the portal inside
    | it; the portal goes into the section named by 'section'.
    */
    'portal' => [
        'layout' => env('SETTLE_PORTAL_LAYOUT'),
        'section' => 'content',
        'subscription_type' => 'default',
        'return_to' => null,
    ],

    /*
    | Fake mode replaces the Paystack API with a local stand-in, including a
    | test checkout page and signed webhooks sent straight to your app. Use
    | it to build and demo billing without a Paystack account or a tunnel.
    | Never enable it where real customers pay.
    */
    'fake' => (bool) env('SETTLE_FAKE', false),

];
