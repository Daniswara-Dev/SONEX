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
        'model' => 'hybrid_task_based',
        'default_hourly_rate' => 150000,
        'default_minimum_addon_fee' => 250000,
        'rounding_increment' => 50000,
        'complexity_multipliers' => [
            'low' => 1.0,
            'medium' => 1.25,
            'high' => 1.5,
        ],
        'scope_multipliers' => [
            'narrow' => 0.85,
            'standard' => 1.0,
            'broad' => 1.35,
        ],
        'effort_bands_hours' => [
            'xs' => 1.5,
            's' => 4.0,
            'm' => 8.0,
            'l' => 16.0,
            'xl' => 32.0,
        ],
        'context_adjustments' => [
            'tight_deadline' => 0.15,
            'modifies_existing_architecture' => 0.10,
            'has_external_integration' => 0.15,
            'max_total_surcharge' => 0.30,
        ],
        'task_categories' => [
            'minor_adjustment' => [
                'label' => 'Revisi & Penyesuaian Tambahan',
                'description' => 'Revisi ekstra di luar kuota atau perubahan konten/layout lintas bagian.',
                'base_fee' => 200000,
                'included_hours' => 2.0,
            ],
            'content_asset' => [
                'label' => 'Aset Visual, Konten & Redesign',
                'description' => 'Pembuatan aset grafis, ilustrasi kustom, video/reels tambahan, atau copywriting baru.',
                'base_fee' => 350000,
                'included_hours' => 3.0,
            ],
            'ui_page_component' => [
                'label' => 'Halaman & Komponen UI Baru',
                'description' => 'Penambahan halaman baru, alur tampilan, atau komponen antarmuka interaktif.',
                'base_fee' => 500000,
                'included_hours' => 4.0,
            ],
            'feature_module' => [
                'label' => 'Modul & Fitur Fungsional Baru',
                'description' => 'Fitur dinamis seperti dashboard admin, CRUD, autentikasi, filter, atau laporan.',
                'base_fee' => 850000,
                'included_hours' => 8.0,
            ],
            'integration_architecture' => [
                'label' => 'Integrasi Sistem, Database & API',
                'description' => 'Integrasi payment gateway, API pihak ketiga, webhook, atau perubahan arsitektur data.',
                'base_fee' => 1200000,
                'included_hours' => 12.0,
            ],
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
