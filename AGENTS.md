# AGENTS.md — Panduan Konteks & Langkah Selanjutnya (SONEX)

File ini adalah sumber konteks utama bagi seluruh AI coding agent dan anggota tim yang mengerjakan repository **SONEX**.

> ## 🔎 Audit Keamanan (15 Des 2026) — WAJIB BACA `temuan.md`
>
> Audit repo penuh dengan fokus keamanan ada di [`temuan.md`](temuan.md): 17 temuan berurut prioritas (`SEC-01`–`SEC-17`), **belum ada yang diperbaiki**. Baca file itu sebelum mengubah kode.
>
> Prioritas saat ini:
> 1. **SEC-01** `.env` tidak punya `APP_KEY` sehingga aplikasi dan test suite tidak bisa boot. Jalankan `php artisan key:generate` di mesin lokal masing-masing (jangan commit `.env`). Ini bukan bug kode.
> 2. **SEC-02** kunci E2EE hilang permanen saat `localStorage` dibersihkan/di-reset → ruang chat mati total. Perbaiki `resources/js/e2ee.js` (`syncCryptoAndDecrypt`) + `ProjectChatWorkspace`.
> 3. **SEC-03** klaim "Zero-Knowledge" tidak ditegakkan karena server menentukan `freelancer_chat_public_key`. Tambahkan pinning/fingerprint atau koreksi klaimnya.
>
> Aturan kerja: kerjakan berurutan Must fix → Should fix → Nice to have, satu temuan penuh (perbaikan + test regresi) sebelum pindah; jangan regresi guardrail di blok Security Alert di bawah; setelah selesai ubah `Status` temuan menjadi `SELESAI` di `temuan.md` dan isi tabel Log perbaikan.

> ## ⚠️ Catatan Audit Lama (`fix.md`)
>
> File [`fix.md`](fix.md) memuat hasil audit repo & uji live (17 temuan berurut prioritas). Seluruh temuan **#1–#17 sudah diselesaikan** dan dilengkapi test regresi. Langkah berikutnya adalah uji E2E live dengan kredensial asli (lihat §4).

> ## 🔐 Security Alert — Pentest (12 Des 2026)
>
> White-box pentest Strix (opengrep, gitleaks, trivy + review manual) **tidak menemukan kerentanan kritis** pada IDOR, AI tool-use, dan PDF generation. Laporan lengkap: `storage/app/private/security/strix-pentest-2026-12-12.md` (gitignored, jangan di-commit). Jangan regresi guardrail berikut:
>
> - Semua akses `Project`/`AgentAction` wajib memverifikasi `user_id`; `ApprovalDetailModal::$actionId` tetap `#[Locked]`.
> - `generate_invoice_pdf` & `send_client_email` dilarang masuk `ToolRegistry`; hanya boleh lewat `ActionExecutionService` setelah `PENDING_APPROVAL` → `APPROVED` di dalam `DB::transaction()` + `lockForUpdate()`.
> - Nominal add-on selalu dihitung `CalculateAddonPriceTool`, bukan dari argumen LLM; email tujuan selalu dari `projects.client_email`.
> - DomPDF tetap `isRemoteEnabled => false`; view PDF/email tetap escaped (tanpa `{!! !!}` mentah).
> - Retest wajib setelah mengubah tool loop, `ActionExecutionService`, atau `InvoiceController`.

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
   - Pertahankan `phpunit.xml` menggunakan MySQL `sonex_test` (jangan ubah ke SQLite) dengan kredensial MySQL mengikuti `.env`.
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

## 3. Status Saat Ini — Fase 1, 2, 3 & 4 (SELESAI & TERINTEGRASI ✅)

### Fase 1 (SELESAI ✅)
- **Konfigurasi:** `config/sonex.php`, `.env`, `.env.example`, `phpunit.xml` (MySQL `sonex` & `sonex_test`), direktori `storage/app/private/briefs` dan `storage/app/private/invoices`.
- **Enums (`app/Enums/`):** `ActionStatus`, `ActionType`, `EmailTone`, `ProjectStatus`, `RiskLevel`, `ScopeItemStatus`.
- **Migrasi (`database/migrations/`):** `users` freelancer profile, `projects`, `agent_actions`, `scope_items`, `agent_logs`.
- **Models & Seeder:** `User`, `Project`, `ScopeItem`, `AgentAction`, `AgentLog`, dan `DemoScenarioSeeder` (`demo@sonex.app` / `password`).
- **Auth & Base UI:** `AuthController`, `layouts/app.blade.php`, `layouts/guest.blade.php`, Livewire `Dashboard\Overview`, dan `Profile\RateCardSettings`.

### Fase 2: CRUD Proyek & Smart Brief Audit (SELESAI ✅)
- **Parser PDF & DTO (`app/Services/Brief/`, `app/DTOs/`):** `BriefParserService` (`smalot/pdfparser`, simpan PDF ke `storage/app/private/briefs`), `BriefParseException`, `BriefParseResult`, dan `BriefAuditResult`.
- **Layer Audit AI (`app/Services/Agent/`):** `Tools/AuditBriefRisksTool` (normalisasi & skor risiko), `AgentService::auditBrief()` (memakai `GeminiClient`, `PiiMasker`, dan `AgentTraceLogger`).
- **UI Livewire & Routing:**
  - `App\Livewire\Projects\ProjectIndex` (`GET /projects`) — daftar proyek dengan pencarian & filter status/risiko.
  - `App\Livewire\Projects\ProjectIntake` (`GET /projects/intake`) — tab Paste Chat & Upload PDF, toggle Auto-Masking PII, audit AI + preview editable, dan simpan proyek + baseline.
  - `App\Livewire\Projects\ProjectShow` (`GET /projects/{project}`) — edit proyek, CRUD baseline `scope_items`, kontrol revisi, Red Flags, add-on disetujui, serta tautan ke Scope Creep Radar.
- **Tests:** `AuditBriefRisksToolTest`, `ProjectCrudAndAuditTest`, dan `PiiMaskerTest`.

### Fase 3: Scope Creep Radar + Real Tool Calling + Live Agent Trace (SELESAI ✅)
- **Fondasi AI Terpadu (`app/Services/Agent/`):** `GeminiApiException`, `GeminiClient` (REST asli `v1beta/models/{model}:generateContent`, retry 429/500/503, multi-turn & JSON mode), `PiiMasker` (masking/unmasking reversibel), dan `AgentTraceLogger` (mendukung pola stateful `start()->log()` & run-based `record()/startStep()/finishStep()`).
- **Tool Calling Engine & Guardrail HITL:**
  - `Contracts/AgentToolInterface`, `ToolRegistry` (memblokir keras registrasi `generate_invoice_pdf` & `send_client_email`), `Data/ScopeCreepAnalysisResult`.
  - Safe tools: `Tools/GetProjectBaselineTool`, `Tools/CalculateAddonPriceTool`, `Tools/CreateApprovalTaskTool` (`PENDING_APPROVAL` + `STOP_FOR_APPROVAL`).
  - `AgentService::buildScopeCreepRegistry()` & `AgentService::analyzeScopeCreep()` (multi-turn loop dengan **HITL Hard Stop** & penanganan jalur **In-Scope**).
- **UI Livewire & Routing:**
  - `App\Livewire\Projects\ScopeCreepRadar` (`GET /projects/{project}/radar`, juga siap di-embed via `:embedded="true"`).
  - `App\Livewire\Agent\LiveAgentTrace` (timeline kronologis `agent_logs` + payload JSON expandable + switcher sesi trace).
- **Tests:** `CalculateAddonPriceToolTest` dan `ScopeCreepHitlGuardrailTest`.

### Fase 4: Approval Center + DomPDF + Laravel Mail (SELESAI & TERINTEGRASI ✅)
- **Eksekusi Pasca-Approval (`app/Services/Execution/`, `app/Services/Agent/Tools/`, `app/Mail/`, `app/Http/Controllers/`):**
  - `GenerateInvoicePdfTool` (`resources/views/pdf/addon-invoice.blade.php`) & `SendClientEmailTool` (`ClientNegotiationMail` + `resources/views/emails/client-negotiation.blade.php`) — tetap privileged dan tidak pernah didaftarkan ke `ToolRegistry`.
  - `ApprovalPayload` — menormalisasi payload `tool_payload` & `comparison_data` langsung dari `CreateApprovalTaskTool` (Fase 3) maupun seeder demo.
  - `EmailDraftRegenerator` — regenerasi draf email via Gemini (`x-goog-api-key`) dengan masking `PiiMasker`.
  - `ActionExecutionService` + `ExecutionTrace` — transisi terkunci `PENDING_APPROVAL` → `APPROVED` → `EXECUTED` / `REJECTED` / `FAILED` (`DB::transaction` + `lockForUpdate`), retry idempotent, mutasi `scope_items` & `projects.approved_addon_total`, serta pencatatan langkah eksekusi ke `agent_logs`.
  - `InvoiceController` (`GET /approvals/{action}/preview-pdf` & `/download-pdf`).
- **UI Livewire:**
  - `App\Livewire\Approvals\ApprovalCenter` (`GET /approvals`, mendukung deep-link `?open={actionId}` langsung dari Scope Creep Radar) & `App\Livewire\Approvals\ApprovalDetailModal` (tone switcher, regenerasi AI, edit subjek/isi/nominal, live PDF preview, Approve/Retry/Reject).
- **Tests:** `ActionExecutionFlowTest` (termasuk tes integrasi E2E Fase 3 → Fase 4 → `LiveAgentTrace`).

---

## 4. Langkah Selanjutnya — Perbaiki Audit Keamanan, lalu Uji Demo Live

0. **Selesaikan temuan keamanan ([`temuan.md`](temuan.md)) — prioritas utama:**
   - `SEC-01` (APP_KEY), `SEC-02` (kunci E2EE hilang), `SEC-03` (klaim zero-knowledge), lalu Should fix `SEC-04`–`SEC-13`. Update status di `temuan.md` setiap temuan selesai.
1. **Uji E2E Live (Manual dengan Kredensial Asli di `.env`):**
   - Isi `GEMINI_API_KEY` dan konfigurasi SMTP (`MAIL_MAILER=smtp`, Gmail App Password / Mailtrap / Resend) pada `.env` lokal.
   - Uji alur demo lengkap PRD: Smart Brief Audit → Scope Creep Radar → Review & ubah nominal di Approval Center → **Approve & Execute** → verifikasi email + PDF Invoice benar-benar masuk ke inbox tujuan.
2. **Hardening Pra-Demo ([`fix.md`](fix.md)):**
   - Seluruh temuan **#1–#17** sudah diselesaikan dan dilengkapi test regresi (termasuk rate limit di semua aksi AI, proteksi `#[Locked]` pada `ProjectIntake` & `ApprovalDetailModal`, dan sanitasi PII di log eksekusi). Fokus berikutnya: uji E2E live dan load test ringan.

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
