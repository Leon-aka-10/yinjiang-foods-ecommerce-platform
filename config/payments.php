<?php

return [
    // 'sandbox' (local development only), 'stripe', or 'none' (bank transfer only).
    'online_provider' => env('PAYMENT_PROVIDER', env('APP_ENV') === 'local' ? 'sandbox' : 'none'),

    'providers' => [
        'sandbox' => [
            'webhook_secret' => env('SANDBOX_WEBHOOK_SECRET', 'dev-only-secret'),
        ],
        'stripe' => [
            'secret_key' => env('STRIPE_SECRET_KEY'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
            'api_base' => env('STRIPE_API_BASE', 'https://api.stripe.com'),
            'tolerance_seconds' => 300,
        ],
    ],

    // How long a hosted checkout link stays valid, and the extra time stock is held after it.
    'checkout_window_minutes' => 60,
    'reservation_buffer_minutes' => 15,

    'bank_transfer' => [
        // Stock for an unpaid retail order is held this long once the customer chooses bank transfer.
        'hold_days' => (int) env('BANK_TRANSFER_HOLD_DAYS', 5),
        'proof_max_kb' => 5120,
        // JSON keyed by currency, with "*" as the fallback. Never commit real values.
        // BANK_ACCOUNTS_JSON='{"USD":{"account_name":"...","bank_name":"...","account_number":"...","swift":"...","bank_address":"..."},"*":{...}}'
        'accounts' => json_decode((string) env('BANK_ACCOUNTS_JSON', '{}'), true) ?: [],
    ],
];
