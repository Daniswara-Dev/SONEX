<?php

namespace Database\Seeders;

use App\Enums\ActionStatus;
use App\Enums\ActionType;
use App\Enums\EmailTone;
use App\Models\AgentAction;
use App\Models\Project;
use Illuminate\Database\Seeder;

class ApprovalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $project = Project::query()
            ->where('title', 'Landing Page UMKM — Kopi Nusantara')
            ->first();

        if (! $project) {
            $this->call(DemoScenarioSeeder::class);

            $project = Project::query()
                ->where('title', 'Landing Page UMKM — Kopi Nusantara')
                ->firstOrFail();
        }

        $runId = '11111111-1111-4111-8111-111111111111';

        $comparison = [
            'agreed_scope' => [
                '1 halaman landing page statis: Hero, Tentang Kami, Katalog 6 Produk, Testimoni, dan CTA WhatsApp.',
                'Maksimal 2x revisi minor (teks/warna/tata letak).',
                'Tidak termasuk dashboard admin, database produk dinamis, atau payment gateway.',
                'Aset ilustrasi & foto produk disediakan oleh klien.',
            ],
            'new_request' => 'Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok.',
            'verdict' => 'OUT_OF_SCOPE',
            'reasoning' => 'Dashboard admin dan pembuatan ulang seluruh ilustrasi tidak termasuk baseline. Keduanya menambah pekerjaan desain, development CRUD, dan migrasi aset, sehingga pantas dikenakan add-on fee.',
        ];

        $payload = [
            'comparison_data' => $comparison,
            'email_drafts' => [
                EmailTone::FRIENDLY->value => [
                    'subject' => 'Update kecil soal tambahan dashboard & ilustrasi — Kopi Nusantara',
                    'body' => <<<'TEXT'
Halo Budi,

Terima kasih sudah sharing update-nya. Kami sudah cek permintaan dashboard admin dan perubahan seluruh ilustrasi dibandingkan kesepakatan awal.

Karena dashboard admin dan pembuatan ulang ilustrasi berada di luar lingkup awal, kami menawarkan add-on dengan total Rp750.000. Rincian pekerjaan dan invoice terlampir di email ini.

Kalau setuju, cukup balas email ini ya. Setelah konfirmasi, kami atur jadwal pengerjaannya supaya deadline utama tetap aman.

Salam hangat,
Raka
TEXT,
                ],
                EmailTone::PROFESSIONAL->value => [
                    'subject' => 'Penyesuaian Lingkup Proyek — Dashboard Admin & Ilustrasi Baru',
                    'body' => <<<'TEXT'
Halo Budi,

Terima kasih atas pembaruan permintaan untuk proyek Landing Page UMKM — Kopi Nusantara.

Setelah kami bandingkan dengan kesepakatan awal, permintaan dashboard admin dan pembuatan ulang seluruh ilustrasi berada di luar lingkup proyek. Lingkup awal hanya mencakup landing page statis, integrasi WhatsApp, dan maksimal 2x revisi minor.

Sebagai penyesuaian, kami menawarkan add-on dengan total Rp750.000. Rincian pekerjaan dan invoice resmi terlampir pada email ini.

Apabila Anda setuju, silakan balas email ini untuk konfirmasi. Pekerjaan tambahan akan dijadwalkan setelah konfirmasi diterima agar tenggat proyek utama tetap terjaga.

Salam,
Raka Pratama
Web Developer & UI Designer
TEXT,
                ],
                EmailTone::FIRM->value => [
                    'subject' => 'Konfirmasi Add-On: Dashboard Admin & Ilustrasi di Luar Lingkup',
                    'body' => <<<'TEXT'
Halo Budi,

Kami perlu menegaskan bahwa dashboard admin dan pembuatan ulang seluruh ilustrasi tidak termasuk dalam kesepakatan awal proyek Landing Page UMKM — Kopi Nusantara.

Pekerjaan tersebut memerlukan development CRUD, desain ulang aset, dan waktu pengerjaan tambahan. Total add-on yang kami tawarkan adalah Rp750.000, dengan rincian pada invoice terlampir.

Mohon konfirmasi persetujuan melalui balasan email ini. Kami tidak dapat menjadwalkan pekerjaan tambahan sebelum ada konfirmasi tertulis.

Salam,
Raka Pratama
TEXT,
                ],
            ],
            'invoice_items' => [
                [
                    'title' => 'Pembuatan Dashboard Admin & CRUD Produk',
                    'description' => 'Panel admin untuk menambah, mengubah, dan menghapus 6 produk katalog, termasuk autentikasi sederhana.',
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
            'invoice_number' => 'INV-DEMO-2026-001',
            'notes' => 'Pembayaran add-on dilakukan 50% di awal dan 50% setelah dashboard admin disetujui. Perubahan seluruh ilustrasi mengikuti aset yang disediakan klien.',
        ];

        AgentAction::query()->firstOrCreate(
            ['run_id' => $runId],
            [
                'project_id' => $project->id,
                'trigger_message' => 'Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok.',
                'action_type' => ActionType::SCOPE_CREEP_ADDON,
                'is_out_of_scope' => true,
                'ai_reasoning' => 'Permintaan dashboard admin dan pembuatan ulang seluruh ilustrasi tidak ada di baseline. Agen menghitung add-on 4 jam × Rp150.000 × kompleksitas 1,25 = Rp750.000, lalu berhenti di HITL untuk persetujuan manusia.',
                'comparison_data' => $comparison,
                'tool_payload' => $payload,
                'selected_tone' => EmailTone::PROFESSIONAL,
                'final_addon_fee' => 750000,
                'invoice_number' => 'INV-DEMO-2026-001',
                'status' => ActionStatus::PENDING_APPROVAL,
            ]
        );
    }
}
