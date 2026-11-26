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
];
