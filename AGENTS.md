# AGENTS.md — Panduan Konteks & Langkah Selanjutnya (SONEX)

File ini adalah sumber konteks utama bagi seluruh AI coding agent dan anggota tim (**Tim Sonion**) yang mengerjakan repository **SONEX**.

> ## 🎨 Sistem Desain & Standar Animasi — WAJIB BACA `DESIGN.md`
>
> Untuk seluruh pekerjaan UI, redesign halaman, CSS, maupun animasi GSAP, baca terlebih dahulu [`DESIGN.md`](DESIGN.md).
> - Tema kanonik SONEX adalah **Warm Space Neo-Brutalist** (`#FFFBF4` cream, `#1C1B1B` ink, `#FFD56C` yellow, `#60B2AB` teal, `#FF7E67` coral, `2px` border + *hard offset shadow*).
> - Dashboard (`/dashboard`) dan Floating Icon-Rail Sidebar (`layouts/app.blade.php`) sudah selesai di-redesign dan memakai **GSAP 3.15** (`dashboard-motion.js`, `sidebar-motion.js`) berbasis **8 Official GSAP Skills**.
> - Saat merombak halaman lain, jaga agar fungsionalitas Livewire/Alpine/E2EE serta seluruh guardrail keamanan tetap utuh, dan jangan menaruh flag CSS pre-paint pada root komponen Livewire.

> ## ✅ Status Audit Keamanan (`temuan.md` & `fix.md`) — SELESAI
>
> - **[`temuan.md`](temuan.md) (Audit Keamanan 15 Des 2026):** Seluruh **17/17 temuan (`SEC-01`–`SEC-17`)** berstatus **`SELESAI`** dan dilengkapi test regresi. (Catatan lokal: `.env` tidak di-commit; pastikan `php artisan key:generate` sudah dijalankan di tiap mesin lokal).
> - **[`fix.md`](fix.md) (Audit Repo & Uji Live):** Seluruh **17/17 temuan (`#1`–`#17`)** sudah selesai beserta test regresi.

> ## 🔐 Security Alert — Pentest Guardrail (WAJIB DIPERTAHANKAN)
>
> White-box pentest Strix (opengrep, gitleaks, trivy + review manual) **tidak menemukan kerentanan kritis** pada IDOR, AI tool-use, dan PDF generation. Laporan lengkap: `storage/app/private/security/strix-pentest-2026-12-12.md` (gitignored, jangan di-commit). **Dilarang regresi guardrail berikut:**
>
> - Semua akses `Project`/`AgentAction`/`CopilotConversation` wajib memverifikasi `user_id`; `ApprovalDetailModal::$actionId` & properti sensitif `ProjectIntake` tetap `#[Locked]`.
> - `generate_invoice_pdf` & `send_client_email` dilarang masuk `ToolRegistry`; hanya boleh lewat `ActionExecutionService` setelah `PENDING_APPROVAL` → `APPROVED` di dalam `DB::transaction()` + `lockForUpdate()`.
> - Nominal add-on selalu dihitung secara deterministik oleh `CalculateAddonPriceTool` / `HybridPricingEngine`, bukan dari argumen LLM; email tujuan selalu dari `projects.client_email`.
> - DomPDF tetap `isRemoteEnabled => false`; view PDF/email tetap escaped (tanpa `{!! !!}` mentah); markdown rendering (`resources/js/markdown.js`) tetap disanitasi dari XSS.
> - Enkripsi chat E2EE tetap mempertahankan pemulihan kunci `SEC-02`, TOFU pinning `SEC-03`, serta lampiran terenkripsi chunked `.enc`.
> - Retest wajib (`php artisan test` + `npm test`) setelah mengubah tool loop, `ActionExecutionService`, `InvoiceController`, atau E2EE/markdown/motion JS.

---

## 1. Konteks Proyek

- **Nama Produk:** **SONEX** (*Agentic AI Virtual Back-Office untuk Freelancer & Kreator Digital*)
- **Tim:** **Tim Sonion** — SMK Ma'arif NU 1 Ajibarang, Banyumas
- **Kompetisi:** Tech League 2026 – GDGoC IPB University (Cabang Software Development, batas pengumpulan Preliminary: **6 Januari 2027 23.59 WIB**)
- **Tema:** *Agentic Era: Human-AI Collaboration in the Digital Economy*
- **Tujuan Inti:** Membangun asisten operasional bisnis berbasis **Agentic AI** (bukan sekadar chatbot Q&A) yang mampu:
  1. Mengaudit brief/kontrak awal (teks chat atau file PDF) untuk mengekstrak struktur proyek dan mendeteksi *Red Flags* (**Modul 1**).
  2. Mendeteksi *Scope Creep* secara otomatis dengan membandingkan chat permintaan baru klien terhadap *baseline* proyek di database menggunakan **Real Function Calling** dan mesin harga deterministik (**Modul 2**).
  3. Mengunci setiap aksi berdampak eksternal (invoice & email ke klien) dalam **Approval Center (Human-in-the-Loop)** berstatus `PENDING_APPROVAL` hingga disetujui manusia (**Modul 3**).
  4. Mengeksekusi penerbitan **PDF Invoice (`DomPDF`)** dan pengiriman **Email Negosiasi (`Laravel Mail`)** secara nyata pasca-approval, sembari menampilkan **Live Agent Trace** secara transparan (**Modul 4**).
  5. Menyediakan **Chat E2EE + Portal Klien Tanpa Login (OTP 1x)** serta **Asisten Multimodal Solve** untuk diskusi strategi & simulasi harga (**Modul 5**).

---

## 2. Stack, Environment & Aturan Teknis Wajib

### Tech Stack Terpasang
- **Backend:** Laravel `13.46.0` (PHP `8.3+` / lokal `8.5`)
- **Frontend:** Blade + Livewire `4.4.12` + Alpine.js + Tailwind CSS `4.3.5` (`@tailwindcss/vite`, Vite `8.4.2`)
- **Animasi UI:** GSAP `3.15+` (`ScrollTrigger`, `Flip`, `SplitText`, `quickTo`, `matchMedia`) — ikuti [`DESIGN.md`](DESIGN.md)
- **Database:** MySQL 8.0 / MariaDB 10.6+ (`sonex` untuk dev lokal, `sonex_test` untuk PHPUnit)
- **AI Engine:** Google Gemini REST API (`v1beta/models/{model}:generateContent`) via `Illuminate\Support\Facades\Http` (konfigurasi default di `config/sonex.php` & `.env.example`: `gemini-3.5-flash-lite` + fallback `gemini-3.1-flash-lite`)
- **Packages:** `livewire/livewire`, `barryvdh/laravel-dompdf` (`3.1.2` / Dompdf `3.1.6`), `smalot/pdfparser` (`2.15.0`)
- **Pengujian:** PHPUnit `12.5` (`138` tests / `982` assertions) + Node.js Test Runner (`24` tests di `tests/js/*.test.mjs`)

### Aturan & Guardrail Kritis (WAJIB DIPATUHI)
1. **NO MOCK / DUMMY AI DI KODE PRODUKSI:** Seluruh logika penalaran agen wajib terhubung asli ke Gemini API menggunakan `config('sonex.gemini.api_key')` (`GEMINI_API_KEY` di `.env`). `Http::fake()` hanya boleh dipakai di dalam automated tests (`tests/`).
2. **HITL SECURITY-BY-DESIGN:** Tool berdampak eksternal (`generate_invoice_pdf`, `send_client_email`) **TIDAK BOLEH** didaftarkan ke deklarasi tool Gemini saat fase analisis. Keduanya hanya boleh dipanggil oleh `ActionExecutionService` setelah status `agent_actions` diverifikasi `PENDING_APPROVAL` → `APPROVED` di dalam `DB::transaction()` + `lockForUpdate()`.
3. **BATASAN EKSTENSI PHP LOKAL:** Ekstensi PHP `intl` dan `pdo_sqlite` tidak tersedia di environment lokal.
   - **DILARANG** memanggil `Illuminate\Support\Number::format()` / `Number::currency()`. Selalu gunakan `Project::formatRupiah(int $amount)` atau native `number_format()`.
   - Pertahankan `phpunit.xml` menggunakan MySQL `sonex_test` (jangan ubah ke SQLite) dengan kredensial MySQL mengikuti `.env`.
   - Saat menjalankan dev server lokal dengan PHP OPcache aktif, gunakan `php -d opcache.revalidate_freq=0 artisan serve` agar perubahan kelas PHP/Livewire langsung terbaca tanpa cache stale.
4. **KONVENSI DATA & OTORISASI:**
   - Semua nominal uang (IDR) disimpan sebagai `unsignedBigInteger` (rupiah penuh, tanpa float).
   - Gunakan PHP backed enums di `app/Enums/`.
   - Setiap query/aksi pada `Project`, `AgentAction`, `ChatMessage`, dan `CopilotConversation` wajib memverifikasi kepemilikan user (`user_id === Auth::id()`).
   - Livewire 4 full-page components menggunakan layout default `resources/views/layouts/app.blade.php` (`layouts::app`); Blade view non-Livewire menggunakan `@component('layouts.app')` / `@component('layouts.guest')`.
5. **NFR PRIVASI & DISCLAIMER:**
   - Pertahankan dukungan toggle **Auto-Masking PII** (`PiiMasker`) sebelum teks mentah dikirim ke Gemini API.
   - Pertahankan banner **Disclaimer Legal & Finansial** di layout utama (`resources/views/layouts/app.blade.php`).
6. **SINKRONISASI TIM & GIT:**
   - Semua perubahan tabel wajib lewat `php artisan make:migration`.
   - Kerjakan perubahan fitur/UI di branch `development` (atau branch fitur dari `development`), commit per file dengan pesan Bahasa Indonesia yang jelas, dan jangan pernah commit `.env`, file database lokal, atau file proposal/dokumen lomba ke dalam repo.

---

## 3. Status Fitur Terpasang (TERINTEGRASI & TERUJI ✅)

### Modul Inti 1–4 (SELESAI ✅)
- **Fondasi & Profil Tarif (`Phase 1`):** `AuthController`, `DemoScenarioSeeder` (`demo@sonex.app` / `password`), `Profile\RateCardSettings` dengan `HybridPricingEngine` + **Preset Profesi 1-Klik** (*Developer / Tech* default, *Desainer & Kreator*, *Freelancer Umum*) di atas 5 kategori tarif.
- **Smart Brief Audit & CRUD Proyek (`Phase 2`):** `BriefParserService` (`smalot/pdfparser`), `AuditBriefRisksTool`, `ProjectIndex`, `ProjectIntake` (Paste Chat / Upload PDF + Auto-Masking PII), dan `ProjectShow`.
- **Scope Creep Radar + Live Agent Trace (`Phase 3`):** `GeminiClient`, `PiiMasker`, `AgentTraceLogger`, `ToolRegistry` (guardrail HITL), `GetProjectBaselineTool`, `CalculateAddonPriceTool`, `CreateApprovalTaskTool` (`PENDING_APPROVAL` + `STOP_FOR_APPROVAL`), `ScopeCreepRadar`, dan `LiveAgentTrace`.
- **Approval Center + DomPDF + Laravel Mail (`Phase 4`):** `GenerateInvoicePdfTool`, `SendClientEmailTool` (`ClientNegotiationMail`), `ApprovalPayload`, `EmailDraftRegenerator`, `ActionExecutionService`, `InvoiceController`, `ApprovalCenter`, dan `ApprovalDetailModal`.

### Modul 5: Chat E2EE, Portal Klien OTP & Asisten Solve (SELESAI ✅)
- **Chat E2EE & Portal Klien (`/chat`, `/c/{token}`):**
  - Verifikasi perangkat klien via OTP surel 6 digit (`project_client_otps`, `project_client_devices`) tanpa perlu membuat akun.
  - Enkripsi di peramban (`resources/js/e2ee.js`: ECDH P-256, derivasi kunci SHA-256, AES-256-GCM) termasuk lampiran biner terenkripsi *chunked* (Foto, Video, Dokumen ≤15 MB).
  - Panel kanan *resizable/collapsible* (`chat-split-pane.js`), menu konteks ala WhatsApp (*Info pesan*, *Balas*, *Edit*, *Hapus untuk saya* + *Urungkan* 6 detik, *Hapus untuk semua orang* dengan tombstone `Pesan dihapus`), status centang terbaca, dan antrean kirim multi-pesan FIFO.
- **Asisten Bisnis Multimodal Solve (`/assistant` + Global Side Drawer):**
  - Mendukung teks + lampiran multimodal (Foto, Video, PDF, DOCX, teks ≤12 MB, termasuk paste screenshot).
  - Manajemen sesi `copilot_conversations` (`Recents`, `Pinned`, `New chat`, rename) dengan rail ikon *collapsible* bergaya ChatGPT (`252px ↔ 52px`), tombol `Salin`, dan `Masukkan ke Chat →` khusus di halaman `/chat`.

### Redesign UI & Sistem Animasi GSAP (TAHAP 1 SELESAI ✅)
- **Selesai:** Halaman Login/Register (`auth.css`), Shell Layout + Floating Icon-Rail Sidebar (`app.blade.php`, `sidebar-motion.js`), dan Dashboard (`/dashboard`, `overview.blade.php`, `dashboard-motion.js` dengan GSAP Timeline, SplitText, ScrollTrigger, quickTo, serta filter Daftar Proyek 2 tahap + GSAP Flip).
- **Berikutnya:** Lanjutkan redesign halaman operasional lain mengikuti [`DESIGN.md`](DESIGN.md).

---

## 4. Langkah Selanjutnya Menuju Pengumpulan Tech League 2026

1. **Lanjutkan Redesign UI Halaman Tersisa (ikuti [`DESIGN.md`](DESIGN.md)):**
   - `/projects`, `/projects/intake`, `/projects/{project}`, `/projects/{project}/radar`, `/approvals`, `/chat`, `/assistant`, `/settings/rate-card`, dan `/c/{token}`.
2. **Deploy Live & Uji E2E dengan Kredensial Asli:**
   - Deploy ke URL publik (minimal aktif hingga **19 Januari 2027 23.59 WIB** sesuai guidebook), pastikan `GEMINI_API_KEY` dan SMTP asli berjalan penuh untuk demo Smart Brief Audit → Scope Creep Radar → Approval Center → PDF Invoice + Surel klien.
3. **Finalisasi Berkas Lomba (sebelum 6 Januari 2027 23.59 WIB):**
   - Lengkapi 3 placeholder di [`README.md`](README.md) (URL Live Deployment, akun demo juri, URL Video Demonstrasi).
   - Tempel 3–6 tangkapan layar UI final ke Lampiran Proposal Teknis (`Gambar L1–L3`), rekam Video Demonstrasi (90 detik–3 menit), dan buat Poster Karya (4:5, 1080×1350).

---

## 5. Perintah Verifikasi Standar

Jalankan perintah berikut setiap kali menyelesaikan perubahan fitur atau UI:

```bash
# Jika ada perubahan migrasi atau seeder
php artisan migrate:fresh --seed

# Wajib setelah mengubah Blade / Tailwind CSS / JS
npm run build

# Jalankan seluruh test suite (JS + PHPUnit)
npm test && php artisan test
```
