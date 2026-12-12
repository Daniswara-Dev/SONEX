# AGENTS.md — Panduan Konteks & Langkah Selanjutnya (SONEX)

File ini adalah sumber konteks utama bagi seluruh AI coding agent dan anggota tim yang mengerjakan repository **SONEX**.

> ## ⚠️ JOB PERTAMA — WAJIB SEBELUM FITUR BARU
>
> **Baca dan kerjakan [`fix.md`](fix.md) lebih dulu.** File itu berisi hasil audit repo 12 Desember 2026 (15 temuan berurut prioritas). Jangan mulai Fase 3 atau fitur apa pun sebelum temuan **Must fix 1–3** selesai dan `php artisan test` lulus:
>
> 1. **#1** `ProjectIntake`: reset `audited`/`briefFilePath`/preview di awal `auditWithAi()` agar hasil audit lama tidak tersimpan dengan brief baru.
> 2. **#2** `config/app.php`: timezone `Asia/Jakarta` (bukan `UTC`) agar deadline "hari ini" tidak meleset satu hari.
> 3. **#3** `AgentService`: jangan tulis pesan exception mentah ke `agent_logs` (bisa memuat PII klien).
>
> Setelah itu lanjutkan **Should fix #4–10** sebelum demo publik. Saat sebuah temuan selesai: centang/beri catatan di `fix.md` dan sertakan test regresinya. Nomor temuan di `fix.md` adalah referensi tetap — jangan dinomori ulang.

---

## 1. Konteks Proyek

- **Nama Produk:** **SONEX** (*Agentic AI Virtual Back-Office untuk Freelancer & Kreator Gen Z*)
- **Kompetisi:** Tech League 2026 – GDGoC IPB University (Cabang Software Development)
- **Tema:** *Agentic Era: Human-AI Collaboration in the Digital Economy*
- **Tujuan Inti:** Membangun asisten operasional bisnis berbasis **Agentic AI** (bukan sekadar chatbot Q&A) yang mampu:
  1. Mengaudit brief/kontrak awal (teks chat atau file PDF) untuk mengekstrak struktur proyek dan mendeteksi *Red Flags* (**Modul 1**).
  2. Mendeteksi *Scope Creep* secara otomatis dengan membandingkan chat permintaan baru klien terhadap *baseline* proyek di database menggunakan **Real Function Calling** (**Modul 2**).
  3. Mengunci setiap aksi berdampak eksternal (invoice & email ke klien) dalam **Approval Center (Human-in-the-Loop)** berstatus `PENDING_APPROVAL` hingga disetujui manusia (**Modul 3**).
  4. Mengeksekusi penerbitan **PDF Invoice (`DomPDF`)** dan pengiriman **Email Negosiasi (`Laravel Mail`)** secara nyata pasca-approval, sembari menampilkan **Live Agent Trace** secara transparan (**Modul 4**).

---

## 2. Stack, Environment & Aturan Teknis Wajib

### Tech Stack Terpasang
- **Backend:** Laravel `13.x` (PHP `8.5+`)
- **Frontend:** Blade + Livewire `4.x` + Alpine.js + Tailwind CSS v4 (`@tailwindcss/vite`)
- **Database:** MySQL / MariaDB (`sonex` untuk dev lokal, `sonex_test` untuk PHPUnit)
- **AI Engine:** Google Gemini 2.5 Flash REST API (`v1beta/models/{model}:generateContent`) via `Illuminate\Support\Facades\Http`
- **Packages:** `livewire/livewire`, `barryvdh/laravel-dompdf`, `smalot/pdfparser`

### Aturan & Guardrail Kritis (WAJIB DIPATUHI)
1. **NO MOCK / DUMMY AI DI KODE PRODUKSI:** Seluruh logika penalaran agen wajib terhubung asli ke Gemini API menggunakan `config('sonex.gemini.api_key')` (`GEMINI_API_KEY` di `.env`). `Http::fake()` hanya boleh dipakai di dalam automated tests (`tests/`).
2. **HITL SECURITY-BY-DESIGN:** Tool berdampak eksternal (`generate_invoice_pdf`, `send_client_email`) **TIDAK BOLEH** didaftarkan ke deklarasi tool Gemini saat fase analisis. Keduanya hanya boleh dipanggil oleh `ActionExecutionService` setelah status `agent_actions` diverifikasi `PENDING_APPROVAL` → `APPROVED` di dalam `DB::transaction()` + `lockForUpdate()`.
3. **BATASAN EKSTENSI PHP LOKAL:** Ekstensi PHP `intl` dan `pdo_sqlite` tidak tersedia di environment lokal.
   - **DILARANG** memanggil `Illuminate\Support\Number::format()` / `Number::currency()`. Selalu gunakan `Project::formatRupiah(int $amount)` atau native `number_format()`.
   - Pertahankan `phpunit.xml` menggunakan MySQL `sonex_test` (jangan ubah ke SQLite).
4. **KONVENSI DATA & OTORISASI:**
   - Semua nominal uang (IDR) disimpan sebagai `unsignedBigInteger` (rupiah penuh, tanpa float).
   - Gunakan PHP backed enums di `app/Enums/`.
   - Setiap query/aksi pada `Project` dan `AgentAction` wajib memverifikasi kepemilikan user (`$project->user_id === Auth::id()`).
   - Livewire 4 full-page components menggunakan layout default `resources/views/layouts/app.blade.php` (`layouts::app`); Blade view non-Livewire menggunakan `@component('layouts.app')` / `@component('layouts.guest')`.
5. **NFR PRIVASI & DISCLAIMER:**
   - Pertahankan dukungan toggle **Auto-Masking PII** (`PiiMasker`) sebelum teks mentah dikirim ke Gemini API.
   - Pertahankan banner **Disclaimer Legal & Finansial** di layout utama (`resources/views/layouts/app.blade.php`).
6. **SINKRONISASI TIM:** Semua perubahan tabel wajib lewat `php artisan make:migration`. Jangan pernah commit `.env` atau file database lokal.

---

## 3. Status Saat Ini — Fase 1 & 2 (SELESAI ✅)

`php artisan test` **20/20 passed**, `npm run build` sukses.

### Fase 1 — Fondasi
Hal-hal berikut sudah dibangun dan terverifikasi lulus:
- **Konfigurasi:** `config/sonex.php`, `.env`, `.env.example`, `phpunit.xml` (MySQL `sonex` & `sonex_test`), direktori `storage/app/private/briefs` dan `storage/app/private/invoices`.
- **Enums (`app/Enums/`):** `ActionStatus`, `ActionType`, `EmailTone`, `ProjectStatus`, `RiskLevel`, `ScopeItemStatus`.
- **Migrasi (`database/migrations/`):**
  - `2026_12_12_000001_add_freelancer_profile_to_users_table.php`
  - `2026_12_12_000002_create_projects_table.php`
  - `2026_12_12_000003_create_agent_actions_table.php`
  - `2026_12_12_000004_create_scope_items_table.php`
  - `2026_12_12_000005_create_agent_logs_table.php`
- **Models (`app/Models/`):** `User`, `Project`, `ScopeItem`, `AgentAction`, `AgentLog` beserta relasi dan helper `Project::formatRupiah()`.
- **Seeder (`database/seeders/DemoScenarioSeeder.php`):** Akun demo `demo@sonex.app` / `password` + proyek utama skenario PRD (*Landing Page UMKM — Kopi Nusantara*, Rp2.000.000, maks 2x revisi, tanpa dashboard admin) + 1 proyek contoh berisiko tinggi (*Kampanye 4 Video Reels — GlowSkin ID*).
- **Auth & Base UI:** `AuthController`, `layouts/app.blade.php`, `layouts/guest.blade.php`, Livewire `Dashboard\Overview`, Livewire `Profile\RateCardSettings`, dan route placeholder sementara untuk `/projects`, `/projects/intake`, `/approvals` di `routes/web.php`.

### Fase 2 — CRUD Proyek & Smart Brief Audit (Modul 1)
- **Layer AI (`app/Services/Agent/`):** `GeminiClient` (HTTP asli + retry 429/500/503, JSON mode), `PiiMasker` (email/HP/NIK/rekening + unmask), `AgentTraceLogger` (log per `run_id`), `AgentService::auditBrief()`, `Tools/AuditBriefRisksTool` (normalisasi + skor risiko), dan `Exceptions/GeminiApiException`.
- **Brief (`app/Services/Brief/`):** `BriefParserService` (simpan PDF ke disk `local` + ekstraksi `smalot/pdfparser`), `BriefParseException`.
- **DTO (`app/DTOs/`):** `BriefAuditResult`, `BriefParseResult`.
- **UI Livewire (`app/Livewire/Projects/`):** `ProjectIndex`, `ProjectIntake` (paste/PDF, toggle PII, preview editable, simpan baseline transaksional), `ProjectShow` (edit proyek, CRUD scope item baseline, counter revisi, red flags, daftar add-on).
- **Routing:** `/projects`, `/projects/intake`, `/projects/{project}` sudah aktif; link detail ditambahkan di Dashboard.
- **Test:** `tests/Unit/PiiMaskerTest`, `tests/Unit/AuditBriefRisksToolTest`, `tests/Feature/ProjectCrudAndAuditTest` (alur audit dengan `Http::fake()`, upload PDF asli, guardrail kepemilikan, filter index, CRUD scope item). `phpunit.xml` memakai kredensial MySQL dari `.env` (tetap database `sonex_test`), bukan password kosong.

---

## 4. Langkah-Langkah Selanjutnya (Roadmap Eksekusi)

Kerjakan secara bertahap satu fase per siklus. Selesaikan dan verifikasi tiap fase sebelum lanjut ke fase berikutnya.

### Fase 2: CRUD Proyek & Smart Brief Audit (Modul 1) — **SELESAI ✅**
1. **Fondasi Layer AI & Brief (`app/Services/`):**
   - `app/Services/Agent/Exceptions/GeminiApiException.php` — exception terstruktur (API key kosong, timeout, HTTP error).
   - `app/Services/Agent/GeminiClient.php` — HTTP client asli ke `v1beta/models/{model}:generateContent` yang mendukung `systemInstruction`, `contents`, `tools.functionDeclarations`, dan `responseMimeType: application/json` + retry terbatas (429/503).
   - `app/Services/Agent/PiiMasker.php` — deteksi & masking email, nomor HP/WA, NIK, dan nomor rekening (`[EMAIL_1]`, `[PHONE_1]`, dll.) + method `unmask()` dengan peta token.
   - `app/Services/Agent/AgentTraceLogger.php` — pencatatan kronologis ke `agent_logs` berdasarkan `run_id` UUID (step order, tool name, status, detail JSON, `duration_ms`).
   - `app/Services/Brief/BriefParserService.php` — ekstraksi teks bersih dari unggahan PDF menggunakan `smalot/pdfparser` dan simpan file ke `storage/app/private/briefs/`.
   - `app/Services/Agent/Tools/AuditBriefRisksTool.php` — validasi hasil ekstraksi + pembobotan skor risiko (0–100) dan pemetaan `RiskLevel::fromScore()`.
   - `app/Services/Agent/AgentService.php` — implementasi awal `auditBrief(User $user, string $rawText, ?string $pdfPath, bool $maskPii)` yang memanggil Gemini 2.5 Flash untuk mengekstrak field proyek, `scope_items` awal, `red_flags[]`, `risk_score`, dan `audit_summary`.
2. **UI Livewire & Routing:**
   - `App\Livewire\Projects\ProjectIndex` (`GET /projects`) — daftar proyek dengan filter status & `risk_level`, pencarian, dan aksi cepat.
   - `App\Livewire\Projects\ProjectIntake` (`GET /projects/intake`) — tab **Paste Chat Kesepakatan** & **Unggah PDF Brief**, toggle **Auto-Masking PII**, tombol **Audit dengan AI**, panel preview hasil ekstraksi + Red Flags + Skor Risiko (bisa diedit manual oleh user), lalu tombol **Simpan Proyek & Baseline**.
   - `App\Livewire\Projects\ProjectShow` (`GET /projects/{project}`) — detail proyek, edit data proyek/status, tambah/hapus/edit `scope_items` baseline, kontrol counter `used_revisions / max_revisions`, daftar Red Flags, dan slot tab untuk **Scope Creep Radar** (Fase 3).
   - Ganti route placeholder `/projects` dan `/projects/intake` di `routes/web.php`, serta sambungkan link detail proyek dari Dashboard `Overview`.
3. **Verifikasi Fase 2:**
   - Unit test `PiiMaskerTest` dan Feature test `ProjectCrudAndAuditTest` (menguji CRUD proyek, upload/parse brief, dan alur audit dengan `Http::fake()`).
   - Uji manual dengan `GEMINI_API_KEY` asli di `.env`.

### Fase 3: Scope Creep Radar + Real Tool Calling + Live Agent Trace (Modul 2) — **NEXT**
1. **Tool Calling Engine (`app/Services/Agent/`):**
   - `app/Services/Agent/Contracts/AgentToolInterface.php` (`name()`, `declaration()`, `execute(array $arguments, array $context)`).
   - `app/Services/Agent/ToolRegistry.php` — registrasi safe tools, export `functionDeclarations`, dan eksekusi tool dengan pencatatan durasi.
   - `app/Services/Agent/Tools/GetProjectBaselineTool.php` — baca `projects`, `baselineScopeItems`, revisi, dan `users.hourly_rate` dari MySQL.
   - `app/Services/Agent/Tools/CalculateAddonPriceTool.php` — kalkulator deterministik PHP (`estimated_hours * hourly_rate * complexity_multiplier`, pembulatan ke kelipatan `config('sonex.pricing.rounding_increment')`).
   - `app/Services/Agent/Tools/CreateApprovalTaskTool.php` — membuat record `agent_actions` berstatus `PENDING_APPROVAL` (berisi `comparison_data`, 3 varian draf email berdasarkan `EmailTone`, rincian item invoice, `final_addon_fee`, `invoice_number`), menulis trace `waiting_hitl`, dan mengembalikan sinyal `STOP_FOR_APPROVAL`.
   - Lengkapi `AgentService::analyzeScopeCreep(Project $project, string $clientMessage, bool $maskPii)` dengan loop multi-turn `functionCall` → `functionResponse` (maks. `config('sonex.gemini.max_iterations')`) dan **HITL Hard Stop** saat `create_approval_task` dipanggil, plus penanganan kasus **In-Scope** (tidak membuat invoice add-on).
2. **UI Livewire:**
   - `App\Livewire\Projects\ScopeCreepRadar` — input chat permintaan baru klien, toggle Auto-Masking PII, tombol **Analisis Scope Creep**, tampilan **Side-by-Side Comparison** (Kesepakatan Awal vs Permintaan Baru), badge `In-Scope` / `Out-of-Scope`, rincian perhitungan tarif, dan CTA langsung ke Approval Center.
   - `App\Livewire\Agent\LiveAgentTrace` — panel sisi kanan yang menampilkan setiap langkah `agent_logs` berdasarkan `run_id` terbaru secara kronologis (status ikon, nama tool, durasi ms, ringkasan payload).
3. **Verifikasi Fase 3:**
   - Unit test `CalculateAddonPriceToolTest` dan Feature test `ScopeCreepHitlGuardrailTest` (memastikan loop multi-turn berhenti pada `PENDING_APPROVAL` dan tool privileged tidak pernah terdaftar di deklarasi Gemini).
   - Uji langsung dengan skenario PRD (*"Landing Page UMKM"* + chat *"bikinin dashboard admin & ubah semua ilustrasi, deadline besok"*).

### Fase 4: Approval Center + DomPDF + Laravel Mail + E2E Verification (Modul 3 & 4)
1. **Eksekusi Pasca-Approval (`app/Services/`, `app/Mail/`, `app/Http/Controllers/`):**
   - `resources/views/pdf/addon-invoice.blade.php` — template PDF Invoice / Addendum resmi SONEX (layout bersih, nomor invoice, identitas freelancer & klien, tabel rincian add-on, total Rupiah, catatan termin).
   - `app/Services/Agent/Tools/GenerateInvoicePdfTool.php` — render & simpan PDF via `barryvdh/laravel-dompdf` ke `storage/app/private/invoices/{invoice_number}.pdf`.
   - `app/Mail/ClientNegotiationMail.php` + `resources/views/emails/client-negotiation.blade.php` — email negosiasi profesional ke `client_email` dengan lampiran PDF invoice.
   - `app/Services/Agent/Tools/SendClientEmailTool.php` — pengiriman nyata via `Mail::to(...)->send(...)`.
   - `app/Services/Execution/ActionExecutionService.php`:
     - `previewInvoicePdf(AgentAction $action, array $overrides = [])` — stream PDF preview sebelum eksekusi.
     - `approveAndExecute(AgentAction $action, User $approver, array $userEdits)` — `DB::transaction` + `lockForUpdate`, transisi `PENDING_APPROVAL` → `APPROVED` → eksekusi PDF & Mail → insert `scope_items` (`is_addon = true`, `status = approved_addon`) → tambah `projects.approved_addon_total` → status `EXECUTED` (atau `FAILED` + `execution_error` jika SMTP/PDF gagal, mendukung retry idempotent).
     - `reject(AgentAction $action, User $user, ?string $reason)` — transisi ke `REJECTED` tanpa eksekusi eksternal.
   - `app/Http/Controllers/InvoiceController.php` — endpoint terotorisasi untuk preview inline PDF (`GET /approvals/{action}/preview-pdf`) dan download PDF tersimpan (`GET /approvals/{action}/download-pdf`).
2. **UI Livewire:**
   - `App\Livewire\Approvals\ApprovalCenter` (`GET /approvals`) — antrean `PENDING_APPROVAL` dan tab riwayat (`EXECUTED`, `REJECTED`, `FAILED`).
   - `App\Livewire\Approvals\ApprovalDetailModal` — switch gaya bahasa (`Ramah-Santai`, `Profesional`, `Tegas`) + opsi regenerasi via Gemini, edit manual subjek/isi email & nominal add-on, live iframe/modal preview PDF, tombol **Approve & Execute**, **Retry** (jika `FAILED`), dan **Reject**.
3. **Verifikasi Fase 4 & Demo Presentasi:**
   - Feature test `ActionExecutionFlowTest` (verifikasi state machine `PENDING_APPROVAL` → `APPROVED` → `EXECUTED`, `REJECTED`, proteksi double-execute, pembuatan file PDF di storage, `Mail::fake()` attachment check, dan update `approved_addon_total` + `scope_items`).
   - Uji end-to-end skenario presentasi PRD lengkap sampai email + PDF invoice benar-benar masuk ke inbox tujuan.

---

## 5. Perintah Verifikasi Standar

Jalankan perintah berikut setiap kali menyelesaikan perubahan fitur:

```bash
# Jika ada perubahan migrasi atau seeder
php artisan migrate:fresh --seed

# Jika ada perubahan Blade / Tailwind CSS / JS
npm run build

# Selalu jalankan seluruh test suite sebelum selesai
php artisan test
```
    