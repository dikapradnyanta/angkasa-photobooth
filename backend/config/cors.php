<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration — AngkasaBooth
    |--------------------------------------------------------------------------
    |
    | Konfigurasi CORS resmi untuk menghubungkan:
    |   - Booth Web App (Vite port 5173 / custom)
    |   - Decoration Client PWA (Vite port 5174 / custom)
    |   - Admin Dashboard (Vite port 5175 / port 3000 / custom)
    |   - Staging & Production domain (angkasa.digital, angkasabooth.app)
    |
    */

    'paths' => [
        'api/*',
        'sanctum/csrf-cookie',
        'share/*',
        'up',
    ],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_filter(array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', '')))) ?: [
        'http://localhost:3000',
        'http://localhost:5173',
        'http://localhost:5174',
        'http://localhost:5175',
        'http://127.0.0.1:3000',
        'http://127.0.0.1:5173',
        'http://127.0.0.1:5174',
        'http://127.0.0.1:5175',
    ],

    'allowed_origins_patterns' => [
        '#^https?://.*\.angkasabooth\.app$#',
        '#^https?://.*\.angkasa\.digital$#',
        '#^https?://localhost(:[0-9]+)?$#',
        '#^https?://127\.0\.0\.1(:[0-9]+)?$#',
        '#^https?://192\.168\.[0-9]+\.[0-9]+(:[0-9]+)?$#',
        '#^https?://10\.[0-9]+\.[0-9]+\.[0-9]+(:[0-9]+)?$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [
        'ETag',
        'X-RateLimit-Limit',
        'X-RateLimit-Remaining',
        'Idempotency-Key',
    ],

    'max_age' => 86400,

    'supports_credentials' => true,

];

