<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'stripe' => [
        'key'               => env('STRIPE_KEY'),
        'secret'            => env('STRIPE_SECRET'),
        'webhook_secret'    => env('STRIPE_WEBHOOK_SECRET'),
        // Gói đang bán (xem App\Support\Plans)
        'price_monthly'     => env('STRIPE_PRICE_MONTHLY'),
        'price_semi_annual' => env('STRIPE_PRICE_SEMI_ANNUAL'),
        'price_annual'      => env('STRIPE_PRICE_ANNUAL'),
        'trial_days'        => (int) env('STRIPE_TRIAL_DAYS', 14),
        // Giá cũ: không bán nữa, chỉ để nhận diện khách cũ và chuyển họ sang giá mới
        'legacy_price_quarterly'   => env('STRIPE_LEGACY_PRICE_QUARTERLY'),
        'legacy_price_semi_annual' => env('STRIPE_LEGACY_PRICE_SEMI_ANNUAL'),
        'legacy_price_annual'      => env('STRIPE_LEGACY_PRICE_ANNUAL'),
    ],

    // Server terminal ngoài: dashboard nhúng iframe tới url này kèm token ký (App\Services\TerminalToken)
    'terminal' => [
        'url' => env('TERMINAL_URL', 'https://terminal.phohoaviet.com'),
        'secret' => env('TERMINAL_SHARED_SECRET'),       // dùng chung với server terminal, >= 32 ký tự
        'token_ttl' => (int) env('TERMINAL_TOKEN_TTL', 120), // giây
        // Dashboard gửi token mới vào iframe mỗi N giây để server terminal gia hạn phiên (phiên bên đó sống 15 phút)
        'refresh_interval' => (int) env('TERMINAL_REFRESH_INTERVAL', 300),
    ],
];
