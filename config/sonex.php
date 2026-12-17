<?php

return [
    'product_name' => env('APP_NAME', 'SONEX'),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'fallback_model' => env('GEMINI_FALLBACK_MODEL'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 45),
        'max_iterations' => (int) env('GEMINI_MAX_ITERATIONS', 6),
    ],

    'pricing' => [
        'currency' => 'IDR',
        'default_hourly_rate' => 150000,
        'rounding_increment' => 50000,
        'complexity_multipliers' => [
            'low' => 1.0,
            'medium' => 1.25,
            'high' => 1.5,
        ],
    ],

    'storage' => [
        'briefs_disk' => 'local',
        'briefs_directory' => 'briefs',
        'invoices_disk' => 'local',
        'invoices_directory' => 'invoices',
    ],

    'client_portal' => [
        // Masa berlaku link undangan yang dikirim via email (hari).
        'invitation_ttl_days' => (int) env('SONEX_CLIENT_PORTAL_INVITATION_TTL_DAYS', 14),
    ],
];
