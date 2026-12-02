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
        'NGN' => 2,
    ],
    'default_currency' => 'USD',

    'price_types' => ['retail', 'wholesale'],

    // Disk for product images and documents: public (local dev) or s3 (staging/production).
    'media_disk' => env('MEDIA_DISK', 'public'),

    // Private disk for commercial documents such as quotation PDFs. Never a public disk.
    'documents_disk' => env('DOCUMENTS_DISK', 'local'),

    'cart' => [
        'max_line_quantity' => 1000,
    ],

    'checkout' => [
        'reservation_minutes' => (int) env('CHECKOUT_RESERVATION_MINUTES', 60),
    ],

    'order_reference_prefix' => 'YJ',

    'rfq' => [
        'max_lines' => 50,
        // Standard Incoterms offered on the form. Which ones the company really uses is a business decision.
        'incoterms' => ['EXW', 'FCA', 'FOB', 'CFR', 'CIF', 'DAP', 'DDP'],
    ],

    'quotation' => [
        'default_validity_days' => 14,
    ],

    // Printed on quotation PDFs. Replace with the real legal entity details from the client.
    'company' => [
        'name' => env('COMPANY_NAME', 'Yinjiang Foods'),
        'address' => env('COMPANY_ADDRESS', ''),
        'email' => env('COMPANY_EMAIL', ''),
        'phone' => env('COMPANY_PHONE', ''),
    ],
];
