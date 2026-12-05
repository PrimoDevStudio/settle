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

];
