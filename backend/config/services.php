<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // ─── Google OAuth (Socialite) ─────────────────────────────────
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // Callback URL yang sudah didaftarkan di Google Cloud Console
        'redirect' => env('GOOGLE_REDIRECT_URI', '/api/auth/google/callback'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Midtrans
    |--------------------------------------------------------------------------
    | Konfigurasi payment gateway Midtrans untuk QRIS.
    | signature_key (Signature Secret Key) dipakai untuk verifikasi signature webhook (SHA-512).
    | server_key dipakai untuk Basic Auth Core API (/v2/*).
    | is_production menentukan apakah menggunakan sandbox atau production.
    | base_url bisa dioverride lewat env; default mengikuti is_production.
    */
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'base_url' => env('MIDTRANS_BASE_URL', env('MIDTRANS_IS_PRODUCTION', false)
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
        'simulate' => env('PAYMENT_SIMULATE', false) && in_array(env('APP_ENV', 'production'), ['local', 'testing'], true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cloudinary
    |--------------------------------------------------------------------------
    | Konfigurasi storage Cloudinary untuk upload asset frame/stiker.
    */
    'cloudinary' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
        'secure' => env('CLOUDINARY_SECURE', true),
    ],
];
