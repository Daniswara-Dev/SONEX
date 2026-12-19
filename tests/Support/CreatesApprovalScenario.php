<?php

namespace Tests\Support;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\EmailTone;
use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Models\AgentAction;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesApprovalScenario
{
    /**
     * @return array{0: User, 1: Project, 2: AgentAction}
     */
    protected function createApprovalScenario(
        array $actionOverrides = [],
        array $payloadOverrides = [],
        array $projectOverrides = [],
    ): array {
        $user = User::factory()->create([
            'name' => 'Raka Pratama',
            'profession' => 'Web Developer & UI Designer',
            'hourly_rate' => 150000,
            'default_tone' => EmailTone::PROFESSIONAL,
            'auto_mask_pii' => true,
        ]);

        $project = Project::query()->forceCreate(array_merge([
            'user_id' => $user->id,
            'title' => 'Landing Page UMKM — Kopi Nusantara',
            'client_name' => 'Budi Santoso (Kopi Nusantara)',
            'client_email' => 'budi.kopinusantara@example.com',
            'raw_brief' => 'Kesepakatan awal: landing page statis, maksimal 2x revisi minor, tanpa dashboard admin.',
            'base_budget' => 2000000,
            'approved_addon_total' => 0,
            'max_revisions' => 2,
            'used_revisions' => 1,
            'deadline' => now()->addDays(5)->toDateString(),
            'risk_score' => 22,
            'risk_level' => RiskLevel::SAFE,
            'red_flags' => [],
            'audit_summary' => 'Kesepakatan awal sudah jelas.',
            'status' => ProjectStatus::ACTIVE,
        ], $projectOverrides));

        $payload = array_replace($this->defaultApprovalPayload(), $payloadOverrides);

        $action = AgentAction::query()->create(array_merge([
            'project_id' => $project->id,
            'run_id' => (string) Str::uuid(),
            'trigger_message' => 'Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok.',
            'action_type' => ActionType::SCOPE_CREEP_ADDON,
            'is_out_of_scope' => true,
            'ai_reasoning' => 'Dashboard admin dan pembuatan ulang seluruh ilustrasi berada di luar baseline proyek.',
            'comparison_data' => $payload['comparison_data'] ?? [],
            'tool_payload' => $payload,
            'selected_tone' => EmailTone::PROFESSIONAL,
            'final_addon_fee' => 750000,
            'invoice_number' => 'INV-TEST-2026-001',
            'status' => ActionStatus::PENDING_APPROVAL,
        ], $actionOverrides));

        return [$user, $project, $action];
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultApprovalPayload(): array
    {
        $comparison = [
            'agreed_scope' => [
                '1 halaman landing page statis dengan 5 section.',
                'Maksimal 2x revisi minor.',
                'Tidak termasuk dashboard admin atau CMS.',
            ],
            'new_request' => 'Bikinin dashboard admin untuk kelola produk dan ubah semua ilustrasi, deadline tetap besok.',
            'verdict' => 'OUT_OF_SCOPE',
            'reasoning' => 'Dashboard admin dan pembuatan ulang ilustrasi tidak termasuk kesepakatan awal.',
        ];

        return [
            'comparison_data' => $comparison,
            'email_drafts' => [
                EmailTone::FRIENDLY->value => [
                    'subject' => 'Update soal tambahan dashboard — Kopi Nusantara',
                    'body' => 'Halo Budi, terima kasih update-nya. Kami tawarkan add-on dashboard admin sebesar Rp750.000. Rincian ada di invoice terlampir. Salam, Raka.',
                ],
                EmailTone::PROFESSIONAL->value => [
                    'subject' => 'Penyesuaian Lingkup Proyek — Dashboard Admin & Ilustrasi',
                    'body' => 'Halo Budi, permintaan dashboard admin dan ilustrasi baru berada di luar lingkup awal. Kami tawarkan add-on Rp750.000 dengan rincian pada invoice terlampir. Silakan balas email untuk konfirmasi. Salam, Raka Pratama.',
                ],
                EmailTone::FIRM->value => [
                    'subject' => 'Konfirmasi Add-On di Luar Lingkup Proyek',
                    'body' => 'Halo Budi, dashboard admin dan ilustrasi baru tidak termasuk kesepakatan awal. Total add-on Rp750.000. Mohon konfirmasi tertulis sebelum pekerjaan tambahan dijadwalkan. Salam, Raka.',
                ],
            ],
            'invoice_items' => [
                [
                    'title' => 'Pembuatan Dashboard Admin & CRUD Produk',
                    'description' => 'Panel admin untuk menambah, mengubah, dan menghapus produk katalog.',
                    'quantity' => 1,
                    'estimated_hours' => 4,
                    'hourly_rate' => 150000,
                    'complexity_multiplier' => 1.25,
                    'subtotal' => 750000,
                ],
            ],
            'pricing' => [
                'subtotal' => 750000,
                'rounding_adjustment' => 0,
                'final_addon_fee' => 750000,
            ],
            'final_addon_fee' => 750000,
            'invoice_number' => 'INV-TEST-2026-001',
            'notes' => 'Pembayaran add-on 50% di awal dan 50% setelah pekerjaan tambahan disetujui.',
        ];
    }
}
