<?php

namespace Database\Seeders;

use App\Enums\EmailTone;
use App\Enums\ProjectStatus;
use App\Enums\RiskLevel;
use App\Enums\ScopeItemStatus;
use App\Models\Project;
use App\Models\ScopeItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoScenarioSeeder extends Seeder
{
    public function run(): void
    {
        $freelancer = User::query()->updateOrCreate(
            ['email' => 'demo@sonex.app'],
            [
                'name' => 'Raka Pratama',
                'password' => Hash::make('password'),
                'profession' => 'Web Developer & UI Designer',
                'hourly_rate' => 150000,
                'default_tone' => EmailTone::PROFESSIONAL,
                'auto_mask_pii' => true,
            ]
        );

        // Skenario utama PRD Bagian 10: "Landing Page UMKM"
        $umkmProject = Project::query()->updateOrCreate(
            [
                'user_id' => $freelancer->id,
                'title' => 'Landing Page UMKM — Kopi Nusantara',
            ],
            [
                'client_name' => 'Budi Santoso (Kopi Nusantara)',
                'client_email' => 'budi.kopinusantara@example.com',
                'raw_brief' => <<<'TEXT'
Kesepakatan Proyek Landing Page UMKM Kopi Nusantara:
- Nilai kontrak: Rp2.000.000 (DP 50% di awal, pelunasan 50% sebelum launch).
- Ruang lingkup: 1 halaman landing page statis (Hero, Tentang Kami, Katalog 6 Produk statis, Testimoni, dan tombol order WhatsApp).
- Aset ilustrasi & foto produk disediakan oleh klien.
- Tidak termasuk dashboard admin, database produk dinamis, atau payment gateway.
- Batas revisi: maksimal 2x revisi minor (teks/warna/tata letak).
- Deadline serah terima: 14 hari kalender sejak DP diterima.
TEXT,
                'base_budget' => 2000000,
                'approved_addon_total' => 0,
                'max_revisions' => 2,
                'used_revisions' => 1,
                'deadline' => now()->addDays(5)->toDateString(),
                'risk_score' => 22,
                'risk_level' => RiskLevel::SAFE,
                'red_flags' => [
                    [
                        'code' => 'ASSET_HANDOVER_SLA',
                        'severity' => 'low',
                        'title' => 'Tenggat penyerahan aset klien belum tertulis',
                        'explanation' => 'Brief menyebut ilustrasi & foto disediakan klien, namun belum ada batas waktu penyerahan aset agar tidak memundurkan deadline.',
                        'recommendation' => 'Tambahkan klausul bahwa keterlambatan aset dari klien otomatis menggeser tanggal deadline.',
                    ],
                ],
                'audit_summary' => 'Kesepakatan sudah cukup rapi karena menyertakan DP 50%, batas 2x revisi minor, serta pengecualian tegas untuk dashboard admin.',
                'status' => ProjectStatus::ACTIVE,
            ]
        );

        if ($umkmProject->scopeItems()->count() === 0) {
            $baselineItems = [
                [
                    'title' => 'Desain & Slicing 1 Halaman Landing Page (5 Section)',
                    'description' => 'Hero, Tentang Kami, Katalog 6 Produk statis, Testimoni, dan Footer responsif mobile & desktop.',
                ],
                [
                    'title' => 'Integrasi Tombol Order Langsung ke WhatsApp',
                    'description' => 'CTA pemesanan dengan template pesan otomatis menuju nomor WhatsApp toko.',
                ],
                [
                    'title' => 'Implementasi Aset Foto & Ilustrasi dari Klien',
                    'description' => 'Memasang aset visual yang sudah disediakan klien tanpa pembuatan ulang ilustrasi kustom.',
                ],
                [
                    'title' => 'Maksimal 2x Revisi Minor (Tanpa Dashboard Admin)',
                    'description' => 'Revisi terbatas pada teks, warna, atau penyesuaian layout ringan; tidak mencakup panel admin atau CMS.',
                ],
            ];

            foreach ($baselineItems as $item) {
                ScopeItem::query()->create([
                    'project_id' => $umkmProject->id,
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'is_addon' => false,
                    'addon_fee' => 0,
                    'status' => ScopeItemStatus::BASELINE,
                ]);
            }
        }

        // Proyek kedua untuk contoh perbandingan status risiko di Dashboard
        $creatorProject = Project::query()->updateOrCreate(
            [
                'user_id' => $freelancer->id,
                'title' => 'Kampanye 4 Video Reels — GlowSkin ID',
            ],
            [
                'client_name' => 'Nadia Putri (GlowSkin ID)',
                'client_email' => 'nadia.brand@example.com',
                'raw_brief' => <<<'TEXT'
Brief Endorse GlowSkin ID:
- Produksi 4 video Reels/TikTok durasi 45-60 detik untuk peluncuran serum baru.
- Honor Rp1.600.000 dibayarkan H+30 setelah seluruh konten tayang.
- Revisi sampai cocok mengikuti arahan tim marketing.
- Brand berhak memakai video untuk iklan berbayar (whitelisting) tanpa batas waktu.
TEXT,
                'base_budget' => 1600000,
                'approved_addon_total' => 0,
                'max_revisions' => 2,
                'used_revisions' => 0,
                'deadline' => now()->addDays(10)->toDateString(),
                'risk_score' => 78,
                'risk_level' => RiskLevel::HIGH_RISK,
                'red_flags' => [
                    [
                        'code' => 'UNLIMITED_REVISIONS',
                        'severity' => 'high',
                        'title' => 'Klausul "revisi sampai cocok" tanpa batas',
                        'explanation' => 'Berpotensi memicu pekerjaan berulang tanpa kompensasi tambahan.',
                        'recommendation' => 'Tetapkan batas tegas maksimal 2x revisi minor (teks/cutting), bukan reshoot penuh.',
                    ],
                    [
                        'code' => 'NO_DOWN_PAYMENT',
                        'severity' => 'high',
                        'title' => 'Tidak ada skema DP (pembayaran H+30 penuh)',
                        'explanation' => 'Risiko gagal bayar atau keterlambatan pembayaran tinggi bagi kreator independen.',
                        'recommendation' => 'Minta DP 50% di muka sebelum produksi dan pelunasan maksimal H+7 setelah tayang.',
                    ],
                    [
                        'code' => 'PERPETUAL_AD_USAGE',
                        'severity' => 'medium',
                        'title' => 'Hak iklan berbayar (whitelisting) tanpa batas waktu',
                        'explanation' => 'Usage rights iklan permanen biasanya dikenakan biaya lisensi tambahan.',
                        'recommendation' => 'Batasi lisensi iklan ke 30–90 hari atau tambahkan usage fee terpisah.',
                    ],
                ],
                'audit_summary' => 'Kontrak memiliki 3 risiko utama (revisi tanpa batas, pembayaran H+30 tanpa DP, dan lisensi iklan permanen). Disarankan negosiasi ulang sebelum produksi dimulai.',
                'status' => ProjectStatus::ACTIVE,
            ]
        );

        if ($creatorProject->scopeItems()->count() === 0) {
            $items = [
                [
                    'title' => 'Produksi & Editing 4 Video Reels/TikTok (45–60 detik)',
                    'description' => 'Konsep, pengambilan gambar, voiceover, subtitle, dan color grading sesuai brief produk.',
                ],
                [
                    'title' => 'Penayangan Organik di Akun Kreator',
                    'description' => 'Publikasi terjadwal 1 video per minggu selama 4 minggu dengan tag akun brand.',
                ],
            ];

            foreach ($items as $item) {
                ScopeItem::query()->create([
                    'project_id' => $creatorProject->id,
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'is_addon' => false,
                    'addon_fee' => 0,
                    'status' => ScopeItemStatus::BASELINE,
                ]);
            }
        }
    }
}
