<?php

declare(strict_types=1);

return [
    'default' => env('PAYMENT_GATEWAY', 'stripe'),

    'stripe' => [
        'key' => env('STRIPE_KEY', ''),
        'secret' => env('STRIPE_SECRET', ''),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', ''),
    ],
];
