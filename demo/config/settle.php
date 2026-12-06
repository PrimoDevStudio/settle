<?php

use App\Models\User;

// Published from the package and trimmed to what the demo changes.
return [
    'secret' => env('PAYSTACK_SECRET_KEY'),
    'public_key' => env('PAYSTACK_PUBLIC_KEY'),
    'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    'currency' => env('SETTLE_CURRENCY', 'ZAR'),
    'model' => User::class,

    'webhook' => [
        'path' => 'paystack/webhook',
        'middleware' => [],
        'allowed_ips' => [],
    ],

    'grace_days' => 0,

    // With real keys, use your own plan codes; names and features come from
    // here, prices from Paystack. In fake mode the amounts below are used.
    'plans' => [
        'PLN_plotline_solo' => [
            'name' => 'Solo',
            'description' => 'For one person planning their own work.',
            'amount' => 9900,
            'currency' => 'ZAR',
            'interval' => 'monthly',
            'features' => ['3 boards', 'Unlimited cards', 'Email reminders'],
        ],
        'PLN_plotline_team' => [
            'name' => 'Team',
            'description' => 'For small teams sharing boards.',
            'amount' => 24900,
            'currency' => 'ZAR',
            'interval' => 'monthly',
            'features' => ['Unlimited boards', 'Up to 10 people', 'Comments and mentions', 'Priority support'],
            'highlight' => true,
        ],
        'PLN_plotline_studio' => [
            'name' => 'Studio',
            'description' => 'For agencies running client work.',
            'amount' => 59900,
            'currency' => 'ZAR',
            'interval' => 'monthly',
            'features' => ['Everything in Team', 'Unlimited people', 'Client guest access', 'Exports and API'],
        ],
    ],

    'portal' => [
        'layout' => env('SETTLE_PORTAL_LAYOUT', 'layouts.app'),
        'section' => 'content',
        'subscription_type' => 'default',
        'return_to' => null,
    ],

    'fake' => (bool) env('SETTLE_FAKE', true),
];
