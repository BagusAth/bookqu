<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateway Driver
    |--------------------------------------------------------------------------
    |
    | Menentukan provider payment gateway aktif untuk seluruh sistem BookQu
    | (Customer Booking & Owner Subscription Checkout).
    |
    | Didukung: "singapay", "midtrans"
    |
    */

    'default' => env('PAYMENT_GATEWAY_DRIVER', 'singapay'),

    /*
    | Fee of the payment provider as a share of the amount (D-032 point 8): taken from the owner's balance for
    | bookings and added to the bill for a subscription. Rounded up to whole rupiah.
    */
    'provider_fee_percent' => 0.7,

    /*
    |--------------------------------------------------------------------------
    | Payment Deadline (ADR-0009)
    |--------------------------------------------------------------------------
    |
    | One deadline per payment, stored in payments.expired_at at creation. The
    | provider link, the slot hold, the expiry sweep and the countdowns all derive
    | from it. A pending payment is reclaimed only after deadline + margin.
    |
    */

    'deadline' => [
        'booking_minutes' => (int) env('PAYMENT_BOOKING_DEADLINE_MINUTES', env('SINGAPAY_PAYMENT_EXPIRY_MINUTES', 15)),
        'subscription_minutes' => (int) env('PAYMENT_SUBSCRIPTION_DEADLINE_MINUTES', 60),
        'settlement_margin_minutes' => (int) env('PAYMENT_SETTLEMENT_MARGIN_MINUTES', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Drivers Configuration
    |--------------------------------------------------------------------------
    */

    'drivers' => [

        // SingaPay credentials live in config/services.php (`services.singapay`).

        'midtrans' => [
            'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
            'client_key' => env('MIDTRANS_CLIENT_KEY'),
            'server_key' => env('MIDTRANS_SERVER_KEY'),
            'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
            'is_sanitized' => (bool) env('MIDTRANS_IS_SANITIZED', true),
            'is_3ds' => (bool) env('MIDTRANS_IS_3DS', true),
            'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js',
            'api_url' => env('MIDTRANS_IS_PRODUCTION', false)
                ? 'https://api.midtrans.com'
                : 'https://api.sandbox.midtrans.com',
        ],

    ],

];
