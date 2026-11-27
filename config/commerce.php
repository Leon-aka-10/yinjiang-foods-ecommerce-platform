<?php

return [
    'locales' => ['en', 'zh_CN'],
    'default_locale' => 'en',

    // currency code => minor-unit precision (never assume 2)
    'currencies' => [
        'USD' => 2,
        'CNY' => 2,
        'EUR' => 2,
        'GBP' => 2,
    ],
    'default_currency' => 'USD',

    'price_types' => ['retail', 'wholesale'],

    // Disk for product images and documents: public (local dev) or s3 (staging/production).
    'media_disk' => env('MEDIA_DISK', 'public'),

    'cart' => [
        'max_line_quantity' => 1000,
    ],

    'checkout' => [
        // How long stock stays reserved for an unpaid order before the scheduler releases it.
        'reservation_minutes' => (int) env('CHECKOUT_RESERVATION_MINUTES', 60),
    ],

    'order_reference_prefix' => 'YJ',
];
