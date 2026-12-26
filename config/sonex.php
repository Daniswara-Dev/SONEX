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
        'default_preset' => 'developer',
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
        'profession_presets' => [
            'developer' => [
                'label' => 'Developer / Tech',
                'short_description' => 'Web, aplikasi, UI, fitur dinamis & integrasi API',
                'recommended_minimum_fee' => 250000,
                'categories' => [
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
            'creative' => [
                'label' => 'Desainer & Kreator',
                'short_description' => 'Desain grafis, video/reels, konten & lisensi iklan',
                'recommended_minimum_fee' => 200000,
                'categories' => [
                    'minor_adjustment' => [
                        'label' => 'Revisi Ekstra & Penyesuaian Minor',
                        'description' => 'Revisi ekstra di luar kuota, perbaikan warna/tipografi, atau penyesuaian potongan ringan.',
                        'base_fee' => 150000,
                        'included_hours' => 2.0,
                    ],
                    'content_asset' => [
                        'label' => 'Aset Grafis, Ilustrasi & Copy Tambahan',
                        'description' => 'Pembuatan aset grafis ekstra, thumbnail, ilustrasi kustom, atau copywriting tambahan.',
                        'base_fee' => 300000,
                        'included_hours' => 3.0,
                    ],
                    'ui_page_component' => [
                        'label' => 'Paket Konten, Video Reels & Layout Baru',
                        'description' => 'Penambahan video Reels/TikTok baru, deck presentasi, atau seri layout desain baru.',
                        'base_fee' => 450000,
                        'included_hours' => 4.0,
                    ],
                    'feature_module' => [
                        'label' => 'Konsep Visual & Redesign Menyeluruh',
                        'description' => 'Perombakan arah visual, panduan brand tambahan, atau produksi seri kampanye baru.',
                        'base_fee' => 750000,
                        'included_hours' => 8.0,
                    ],
                    'integration_architecture' => [
                        'label' => 'Produksi Skala Besar & Lisensi Iklan',
                        'description' => 'Penggunaan komersial lintas kanal, hak iklan berbayar (whitelisting), atau produksi besar.',
                        'base_fee' => 1100000,
                        'included_hours' => 12.0,
                    ],
                ],
            ],
            'general' => [
                'label' => 'Freelancer Umum & Konsultan',
                'short_description' => 'Riset, penulisan, strategi, administrasi & konsultasi',
                'recommended_minimum_fee' => 200000,
                'categories' => [
                    'minor_adjustment' => [
                        'label' => 'Penyesuaian & Revisi Tambahan',
                        'description' => 'Revisi ekstra di luar kesepakatan, pembaruan data ringan, atau perbaikan format dokumen.',
                        'base_fee' => 150000,
                        'included_hours' => 2.0,
                    ],
                    'content_asset' => [
                        'label' => 'Deliverable & Materi Pendukung',
                        'description' => 'Penyusunan ringkasan, materi pendukung, presentasi singkat, atau lampiran tambahan.',
                        'base_fee' => 300000,
                        'included_hours' => 3.0,
                    ],
                    'ui_page_component' => [
                        'label' => 'Paket Pekerjaan & Dokumen Baru',
                        'description' => 'Penambahan dokumen baru, sesi konsultasi ekstra, atau paket deliverable di luar brief.',
                        'base_fee' => 450000,
                        'included_hours' => 4.0,
                    ],
                    'feature_module' => [
                        'label' => 'Modul Kerja, Riset & Analisis Utama',
                        'description' => 'Riset mendalam, penyusunan strategi lengkap, audit operasional, atau laporan menyeluruh.',
                        'base_fee' => 800000,
                        'included_hours' => 8.0,
                    ],
                    'integration_architecture' => [
                        'label' => 'Kebutuhan Khusus & Pekerjaan Kompleks',
                        'description' => 'Pendampingan intensif lintas divisi, koordinasi vendor eksternal, atau proyek khusus berisiko tinggi.',
                        'base_fee' => 1100000,
                        'included_hours' => 12.0,
                    ],
                ],
            ],
        ],
    ],

    'storage' => [
        'briefs_disk' => 'local',
        'briefs_directory' => 'briefs',
        'invoices_disk' => 'local',
        'invoices_directory' => 'invoices',
        'chat_attachments_disk' => 'local',
        'chat_attachments_directory' => 'chat-attachments',
        'chat_attachment_max_bytes' => 15 * 1024 * 1024, // 15 MB
        'copilot_attachments_disk' => 'local',
        'copilot_attachments_directory' => 'copilot-attachments',
        'copilot_attachment_max_bytes' => 12 * 1024 * 1024, // 12 MB (aman di bawah batas 20 MB inlineData Gemini)
    ],

    'client_portal' => [
        // Masa berlaku link undangan yang dikirim via email (hari).
        'invitation_ttl_days' => (int) env('SONEX_CLIENT_PORTAL_INVITATION_TTL_DAYS', 14),
    ],
];
