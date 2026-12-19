<?php

namespace App\Services\Agent\Tools;

use App\Models\Project;
use App\Models\User;
use App\Services\Agent\Contracts\AgentToolInterface;
use App\Services\Pricing\HybridPricingEngine;

class CalculateAddonPriceTool implements AgentToolInterface
{
    public function __construct(
        private ?HybridPricingEngine $engine = null,
    ) {
        $this->engine ??= new HybridPricingEngine;
    }

    public function name(): string
    {
        return 'calculate_addon_price';
    }

    public function label(): string
    {
        return 'Menghitung estimasi biaya add-on fixed-price secara deterministik (Hybrid Task-Based)';
    }

    public function declaration(): array
    {
        return [
            'name' => $this->name(),
            'description' => 'Menghitung estimasi biaya tambahan fixed-price (Rupiah) secara deterministik menggunakan Hybrid Task-Based Pricing berdasarkan kategori pekerjaan (task_type), cakupan ruang lingkup (task_scope), kompleksitas teknis (complexity), estimasi effort (effort_band/estimated_hours), dan konteks proyek (project_context). Wajib dipanggil sebelum create_approval_task ketika permintaan terdeteksi Out-of-Scope.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'task_type' => [
                        'type' => 'STRING',
                        'enum' => [
                            'minor_adjustment',
                            'content_asset',
                            'ui_page_component',
                            'feature_module',
                            'integration_architecture',
                        ],
                        'description' => 'Kategori pekerjaan tambahan: minor_adjustment (revisi ekstra/penyesuaian), content_asset (aset visual/ilustrasi/konten), ui_page_component (halaman/komponen UI baru), feature_module (modul/fitur fungsional seperti dashboard admin/CRUD), atau integration_architecture (integrasi API/payment gateway/arsitektur database).',
                    ],
                    'task_scope' => [
                        'type' => 'STRING',
                        'enum' => ['narrow', 'standard', 'broad'],
                        'description' => 'Luas cakupan perubahan: narrow (terbatas pada satu bagian kecil), standard (cakupan umum kategori), atau broad (luas/lintas banyak halaman atau alur).',
                    ],
                    'complexity' => [
                        'type' => 'STRING',
                        'enum' => ['low', 'medium', 'high'],
                        'description' => 'Tingkat kompleksitas teknis: low (1.0x), medium (1.25x), atau high (1.5x).',
                    ],
                    'effort_band' => [
                        'type' => 'STRING',
                        'enum' => ['xs', 's', 'm', 'l', 'xl'],
                        'description' => 'Skala usaha pengerjaan: xs (<=2 jam), s (~0.5 hari), m (~1 hari), l (~2 hari), xl (>=4 hari / multi-hari). Effort bukan tagihan argo, hanya faktor skala bila melebihi baseline kategori.',
                    ],
                    'estimated_hours' => [
                        'type' => 'NUMBER',
                        'description' => 'Perkiraan total jam usaha (contoh: 4, 8, atau 24 untuk fitur multi-hari) sebagai referensi effort di atas baseline kategori.',
                    ],
                    'project_context' => [
                        'type' => 'OBJECT',
                        'description' => 'Faktor konteks proyek eksisting untuk penilaian kontekstual (backend mencegah double counting).',
                        'properties' => [
                            'tight_deadline' => [
                                'type' => 'BOOLEAN',
                                'description' => 'True jika klien meminta percepatan atau deadline sangat mepet (<= 2 hari).',
                            ],
                            'modifies_existing_architecture' => [
                                'type' => 'BOOLEAN',
                                'description' => 'True jika permintaan mengubah struktur/alur sistem yang sudah dibangun.',
                            ],
                            'has_external_integration' => [
                                'type' => 'BOOLEAN',
                                'description' => 'True jika ada dependensi layanan/API pihak ketiga di luar kategori integration_architecture.',
                            ],
                        ],
                    ],
                    'hourly_rate' => [
                        'type' => 'INTEGER',
                        'description' => 'Opsional (legacy fallback): referensi tarif lama dalam Rupiah jika profil hybrid belum digunakan.',
                    ],
                    'line_items' => [
                        'type' => 'ARRAY',
                        'description' => 'Opsional: rincian per pekerjaan tambahan untuk pemecahan biaya fixed-price pada invoice.',
                        'items' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'title' => [
                                    'type' => 'STRING',
                                    'description' => 'Nama pekerjaan tambahan.',
                                ],
                                'task_type' => [
                                    'type' => 'STRING',
                                    'enum' => [
                                        'minor_adjustment',
                                        'content_asset',
                                        'ui_page_component',
                                        'feature_module',
                                        'integration_architecture',
                                    ],
                                    'description' => 'Opsional: kategori khusus item ini.',
                                ],
                                'task_scope' => [
                                    'type' => 'STRING',
                                    'enum' => ['narrow', 'standard', 'broad'],
                                    'description' => 'Opsional: cakupan item ini.',
                                ],
                                'estimated_hours' => [
                                    'type' => 'NUMBER',
                                    'description' => 'Estimasi effort (jam) item ini untuk alokasi proporsional.',
                                ],
                            ],
                            'required' => ['title'],
                        ],
                    ],
                ],
                'required' => ['complexity'],
            ],
        ];
    }

    public function execute(array $arguments, array $context = []): array
    {
        /** @var Project|null $project */
        $project = $context['project'] ?? null;

        /** @var User|null $user */
        $user = $context['user'] ?? $project?->user;

        return $this->engine->calculate($arguments, $project, $user);
    }
}
