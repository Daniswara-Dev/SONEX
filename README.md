# SONEX — Agentic AI Virtual Back-Office untuk Freelancer & Kreator

> **Tech League 2026 – GDGoC IPB University (Cabang Software Development)**  
> **Tema:** *Agentic Era: Human-AI Collaboration in the Digital Economy*

---

## 1. Apa yang Kita Bangun?

**SONEX** adalah aplikasi web berbasis **Agentic AI** yang berfungsi sebagai **asisten manajer bisnis otomatis (*virtual back-office*)** untuk *freelancer*, penyedia jasa digital (web/app dev, desainer, editor), dan *nano-creator* Gen Z.

**Kenapa SONEX bukan sekadar chatbot AI biasa?**
Chatbot biasa hanya menjawab pertanyaan. **SONEX bekerja sebagai agen yang mengambil tindakan nyata** dengan 4 pilar utama:

1. **Task Decomposition (Memecah Tugas):** Dari 1 teks chat mentah klien, agen otomatis membandingkan dengan kesepakatan awal di database → mendeteksi *scope creep* → menghitung biaya tambahan berdasarkan *rate card* → menyusun draf email negosiasi & rincian invoice.
2. **Real Tool Calling (Gemini 2.5 Flash Function Calling):** Agen benar-benar memanggil fungsi backend Laravel (query database proyek, kalkulator tarif deterministik, generator PDF invoice, dan pengirim email).
3. **Human-in-the-Loop (HITL):** Agen **tidak boleh** mengirim email atau menerbitkan invoice sembarangan. Semua rencana eksekusi dikunci dulu di **Approval Center** dengan status `PENDING_APPROVAL` hingga pengguna meninjau, mengedit bila perlu, lalu menekan **Approve & Execute**.
4. **Live Agent Trace:** Setiap langkah berpikir dan pemanggilan tool agen dicatat secara transparan di panel sisi kanan layar.

---

## 2. Isi Web SONEX Nanti Bakal Seperti Apa?

Berikut gambaran seluruh halaman dan fitur utama di aplikasi web SONEX:

### 1) Login, Register & Rate Card Settings (`/login`, `/settings/rate-card`)
- Freelancer mendaftar/masuk dan mengatur **profesi**, **tarif per jam (`hourly_rate`)**, **gaya bahasa negosiasi default**, dan toggle privasi **Auto-Masking PII** (menyamarkan nomor HP/WA, email, dan nomor rekening sebelum teks dikirim ke Gemini API).
- Nilai *hourly rate* inilah yang otomatis dipakai agen saat menghitung biaya tambahan (*add-on fee*).

### 2) Dashboard Bisnis (`/dashboard`)
- Menampilkan 4 metrik utama:
  - **Proyek Aktif**
  - **Total Nilai Proyek** (kontrak awal + seluruh add-on yang disetujui)
  - **Pendapatan Terlindungi (*Protected Revenue*)** — total uang tambahan yang berhasil diselamatkan dari *scope creep*
  - **Antrean Menunggu Persetujuan (HITL)** — jumlah rencana aksi agen yang perlu direview
- Daftar seluruh proyek lengkap dengan **Badge Skor Risiko** (*Aman* / *Waspada* / *Berisiko Tinggi*), jumlah revisi terpakai, deadline, dan status kesiapan `GEMINI_API_KEY`.

### 3) Smart Project Intake & Red-Flag Auditor (`/projects/intake` — *✓ Fase 2*)
- **Cara pakai:** User cukup *copy-paste* chat kesepakatan awal (WhatsApp/DM/Email) **atau** unggah file **PDF brief/kontrak**.
- **Kerja AI:** Gemini API mengekstrak data proyek secara otomatis (nama proyek, nama & email klien, daftar *deliverable* awal, batas revisi, deadline, budget) sekaligus mendeteksi **Red Flags** (mis. *"revisi sampai cocok"*, tanpa DP, harga terlalu rendah, atau hak pakai iklan permanen).
- **Output:** Preview hasil audit + Skor Risiko + rekomendasi klausul perbaikan → user bisa edit dulu lalu simpan sebagai **Baseline Proyek**.

### 4) Detail Proyek & Scope Creep Radar (`/projects/{id}` — *✓ Fase 2* · `/projects/{id}/radar` — *✓ Fase 3*)
- Menampilkan rincian kesepakatan awal (*Baseline Deliverables*), status revisi (`used/max`), dan add-on yang sudah disetujui.
- **Fitur Unggulan — Scope Creep Radar:**
  - User *paste* chat permintaan baru dari klien di tengah proyek (mis. *"Mas, sekalian bikinin dashboard admin sama ubah semua ilustrasi ya, deadline tetap besok"*).
  - Agen otomatis memanggil tool `get_project_baseline()` → membandingkan permintaan dengan baseline → mengklasifikasikan **In-Scope** atau **Out-of-Scope (Scope Creep)** → memanggil `calculate_addon_price()` → memanggil `create_approval_task()` lalu **berhenti menunggu persetujuan manusia**.
  - Layar menampilkan **Side-by-Side Comparison** (Kesepakatan Awal vs Permintaan Baru) berdampingan dengan panel **Live Agent Trace** di sisi kanan.

### 5) Approval Center — Human-in-the-Loop Gate (`/approvals` — *✓ Fase 4*)
- Antrean semua rencana eksekusi agen berstatus `PENDING_APPROVAL`.
- Sebelum menyetujui, user punya kendali penuh:
  - Memilih gaya bahasa balasan klien: **Ramah-Santai**, **Profesional**, atau **Tegas**.
  - Mengedit isi email dan mengubah nominal biaya tambahan secara manual (mis. dari Rp750.000 menjadi Rp600.000).
  - Melihat **Live Preview PDF Invoice / Addendum Tambahan**.
  - Menekan **Approve & Execute** atau **Reject**.
- **Pasca-Approve (Eksekusi Nyata):**
  1. Sistem men-generate file **PDF Invoice resmi** via `DomPDF` dan menyimpannya ke storage.
  2. Sistem mengirim **email negosiasi + lampiran PDF Invoice** langsung ke email klien via `Laravel Mail`.
  3. Sistem menambahkan item add-on ke proyek dan menaikkan total nilai proyek serta metrik *Protected Revenue* di Dashboard.

---

## 3. Alur Agentic & Human-in-the-Loop (HITL)

```text
Chat Klien Masuk
   │
   ▼
[AgentService + Gemini 2.5 Flash Function Calling]
   ├─► 1. get_project_baseline(project_id)       [Safe: Baca DB]
   ├─► 2. calculate_addon_price(hours, rate...)  [Safe: Kalkulasi PHP Deterministik]
   └─► 3. create_approval_task(drafts, invoice)  [HITL Checkpoint → STOP LOOP]
          │
          ▼
   Status: PENDING_APPROVAL (Terkunci di Approval Center)
          │
          ├── User klik Reject ──► Status: REJECTED (Selesai, tidak ada aksi eksternal)
          │
          └── User edit & klik Approve & Execute
                 │
                 ▼
          Status: APPROVED (Transaksi DB + Lock Anti Klik Ganda)
                 ├─► 4. generate_invoice_pdf()   [Privileged: DomPDF → Storage]
                 ├─► 5. send_client_email()      [Privileged: Laravel Mail + PDF]
                 └─► 6. Update scope_items & total nilai proyek
                 │
                 ▼
          Status: EXECUTED
```

> **Keamanan Arsitektur:** Tool berdampak eksternal (`generate_invoice_pdf` & `send_client_email`) **tidak pernah diekspos ke Gemini saat fase analisis**, sehingga *prompt injection* dari chat klien tidak mungkin mengirim email atau invoice tanpa persetujuan manual dari manusia.

---

## 4. Struktur Folder Proyek

Tanda `[✓]` berarti seluruh modul MVP **Fase 1 hingga Fase 4** sudah selesai dibangun dan terintegrasi end-to-end.

```text
SONEX/
├── app/
│   ├── DTOs/                                   [✓] BriefAuditResult, BriefParseResult
│   ├── Enums/                                  [✓] Status & konstanta domain (ActionStatus, EmailTone, RiskLevel, dll.)
│   ├── Http/
│   │   └── Controllers/
│   │       ├── AuthController.php              [✓] Login, Register, Logout
│   │       └── InvoiceController.php           [✓] Live preview inline & download PDF Invoice (terotorisasi)
│   ├── Livewire/                               Komponen UI reaktif (Livewire 4)
│   │   ├── Dashboard/Overview.php              [✓] KPI, Protected Revenue, Approval badge & ringkasan proyek
│   │   ├── Profile/RateCardSettings.php        [✓] Pengaturan tarif per jam, tone & Auto-Mask PII
│   │   ├── Projects/
│   │   │   ├── ProjectIndex.php                [✓] Daftar & filter proyek (pencarian, status, risk level)
│   │   │   ├── ProjectIntake.php               [✓] Paste brief / upload PDF + Red-Flag Audit AI & simpan baseline
│   │   │   ├── ProjectShow.php                 [✓] Detail proyek, CRUD baseline, kontrol revisi, Red Flags & tautan Radar
│   │   │   └── ScopeCreepRadar.php             [✓] Input chat klien, Side-by-Side Comparison & deep-link Approval Center
│   │   ├── Agent/LiveAgentTrace.php            [✓] Panel log langkah berpikir agen & eksekusi pasca-approval real-time
│   │   └── Approvals/
│   │       ├── ApprovalCenter.php              [✓] Antrean PENDING_APPROVAL, tab riwayat & deep-link ?open={id}
│   │       └── ApprovalDetailModal.php         [✓] Tone switcher, regenerasi AI, edit nominal, preview PDF & Approve/Reject
│   ├── Mail/
│   │   └── ClientNegotiationMail.php           [✓] Mailable balasan negosiasi + lampiran PDF invoice DomPDF
│   ├── Models/                                 [✓] User, Project, ScopeItem, AgentAction, AgentLog
│   └── Services/
│       ├── Brief/
│       │   ├── BriefParserService.php          [✓] Ekstraksi teks dari PDF brief (smalot/pdfparser) & storage private
│       │   └── Exceptions/BriefParseException.php [✓] Error handling unggahan/parsing PDF
│       ├── Agent/                              Inti Agentic AI (Gemini 2.5 Flash — tanpa mock)
│       │   ├── Exceptions/GeminiApiException.php [✓] Error handling terstruktur Gemini API
│       │   ├── Data/ScopeCreepAnalysisResult.php [✓] DTO hasil analisis Scope Creep
│       │   ├── Contracts/AgentToolInterface.php  [✓] Kontrak standar Function Calling tools
│       │   ├── GeminiClient.php                [✓] HTTP client asli ke Gemini REST API (multi-turn & JSON)
│       │   ├── PiiMasker.php                   [✓] Auto-masking & unmasking data sensitif (email, HP, NIK, rekening)
│       │   ├── AgentTraceLogger.php            [✓] Pencatat kronologis langkah agen ke tabel agent_logs
│       │   ├── AgentService.php                [✓] Orchestrator Audit Brief (Fase 2) & Scope Creep Loop + HITL Stop (Fase 3)
│       │   ├── ToolRegistry.php                [✓] Registrasi safe tools & pemblokiran keras privileged tools
│       │   └── Tools/
│       │       ├── AuditBriefRisksTool.php     [✓] Normalisasi hasil audit brief, Red Flags & skor risiko
│       │       ├── GetProjectBaselineTool.php  [✓] Baca baseline proyek & rate card dari MySQL
│       │       ├── CalculateAddonPriceTool.php [✓] Kalkulator tarif add-on deterministik PHP
│       │       ├── CreateApprovalTaskTool.php  [✓] Kunci aksi PENDING_APPROVAL (3 tone + invoice) & STOP_FOR_APPROVAL
│       │       ├── GenerateInvoicePdfTool.php  [✓] Generate PDF Invoice via DomPDF (privileged, pasca-Approve)
│       │       └── SendClientEmailTool.php     [✓] Kirim email + PDF ke klien via Laravel Mail (privileged, pasca-Approve)
│       └── Execution/
│           ├── ActionExecutionService.php      [✓] State machine HITL, lockForUpdate, DomPDF, Mail & mutasi proyek
│           ├── ApprovalPayload.php             [✓] Normalizer payload terpadu antara Fase 3 & Fase 4
│           ├── EmailDraftRegenerator.php       [✓] Regenerasi draf email via Gemini + PiiMasker
│           ├── ExecutionTrace.php              [✓] Pencatat jejak eksekusi pasca-approval ke agent_logs
│           └── Exceptions/ApprovalExecutionException.php [✓] Error handling transisi & eksekusi HITL
├── config/
│   └── sonex.php                               [✓] Konfigurasi Gemini API, tarif default & storage
├── database/
│   ├── migrations/                             [✓] Seluruh skema 5 tabel utama MySQL
│   └── seeders/
│       ├── DemoScenarioSeeder.php              [✓] Akun demo + proyek skenario PRD ("Landing Page UMKM")
│       └── ApprovalDemoSeeder.php              [✓] Skenario antrean PENDING_APPROVAL untuk uji cepat Approval Center
├── resources/
│   ├── css/app.css                             [✓] Tailwind CSS v4 + tipografi Plus Jakarta Sans & JetBrains Mono
│   └── views/
│       ├── layouts/                            [✓] Shell utama (sidebar, status Gemini, disclaimer legal/finansial)
│       ├── auth/                               [✓] Halaman login & register
│       ├── livewire/                           [✓] Template Blade seluruh komponen Fase 1–4
│       ├── emails/client-negotiation.blade.php [✓] Template HTML email negosiasi ke klien
│       └── pdf/addon-invoice.blade.php         [✓] Template resmi PDF Invoice / Addendum (DomPDF)
├── routes/web.php                              [✓] Routing lengkap auth, dashboard, projects, radar, approvals & PDF
├── storage/app/private/
│   ├── briefs/                                 [✓] Penyimpanan file PDF brief yang diunggah
│   └── invoices/                               [✓] Output file PDF invoice hasil generate DomPDF
└── tests/                                      [✓] Unit, Feature & E2E integration tests (MySQL sonex_test)
```

---

## 5. Ringkasan 5 Tabel Database Utama

| Tabel | Peran Utama |
| :--- | :--- |
| `users` | Data freelancer: nama, email, `profession`, `hourly_rate` (IDR), `default_tone`, `auto_mask_pii`. |
| `projects` | Data proyek & hasil audit brief: klien, budget awal, total add-on disetujui, batas revisi, deadline, `risk_score`, `risk_level`, `red_flags` (JSON). |
| `scope_items` | Daftar deliverable kesepakatan awal (`is_addon = false`) serta item add-on tambahan (`is_addon = true`) yang otomatis masuk setelah di-approve. |
| `agent_actions` | **Kunci HITL:** menyimpan trigger chat klien, hasil deteksi AI, payload 3 tone email & rincian invoice, nominal final editan user, path PDF, dan status (`PENDING_APPROVAL` → `APPROVED` → `EXECUTED` / `REJECTED` / `FAILED`). |
| `agent_logs` | Jejak langkah agen (*Live Agent Trace*) per `run_id`: urutan langkah, tool yang dipanggil, durasi (ms), dan detail JSON. |

---

## 6. Pembagian Peran Tim (4 Orang)

Agar pembagian kerja jelas dan minim konflik file:

1. **Backend & Database Lead**
   - Fokus: Migrasi, Model, CRUD proyek/scope items, `InvoiceController`, `ActionExecutionService`, `DomPDF` (`GenerateInvoicePdfTool`), dan `Laravel Mail` (`ClientNegotiationMail`).
   - Area folder: `database/`, `app/Models/`, `app/Enums/`, `app/Http/Controllers/`, `app/Mail/`, `app/Services/Execution/`.
2. **AI & Agentic Engineer**
   - Fokus: Desain *System Prompt*, integrasi Gemini 2.5 Flash Function Calling, `PiiMasker`, `BriefParserService`, `ToolRegistry`, dan akurasi deteksi *scope creep*.
   - Area folder: `config/sonex.php`, `app/Services/Agent/`, `app/Services/Brief/`.
3. **Frontend & UI/UX Engineer**
   - Fokus: Komponen Livewire + Blade + Tailwind CSS untuk Dashboard, Smart Project Intake, Scope Creep Radar (*Side-by-Side Comparison*), Approval Center, dan panel *Live Agent Trace*.
   - Area folder: `app/Livewire/`, `resources/views/`, `resources/css/`.
4. **QA, Integrasi & Pitch Lead**
   - Fokus: Template PDF invoice & email (`resources/views/pdf/`, `resources/views/emails/`), penyiapan skenario demo realistis, pengujian end-to-end (`tests/`), serta proposal & *pitch deck*.

---

## 7. Tech Stack

- **Backend:** Laravel 13 (PHP 8.3+, diuji pada PHP 8.5)
- **Frontend:** Blade + Livewire 4 + Alpine.js + Tailwind CSS v4 (Vite)
- **Database:** MySQL / MariaDB
- **AI Engine:** Google Gemini 2.5 Flash API (*Native Function Calling* via Laravel `Http` Client)
- **Dokumen & Email:** `barryvdh/laravel-dompdf`, `smalot/pdfparser`, `Laravel Mail` (SMTP Gmail / Mailtrap / Resend)

---

## 8. Cara Setup & Menjalankan Lokal

### Prasyarat
- PHP 8.3+ (diuji pada PHP 8.5; dengan ekstensi `pdo_mysql`, `gd`, `dom`, `mbstring`, `xml`, `zip`, `curl`, `fileinfo`)
- Composer, Node.js & npm
- MySQL / MariaDB aktif

### Langkah Instalasi

```bash
# 1. Clone repo dan masuk ke folder proyek
git clone <url-repo> SONEX
cd SONEX

# 2. Install dependency PHP & Frontend
composer install
npm install

# 3. Salin file environment & buat APP_KEY
cp .env.example .env
php artisan key:generate
```

### Konfigurasi `.env`
Buat database MySQL bernama `sonex` (dan `sonex_test` untuk PHPUnit), lalu sesuaikan `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sonex
DB_USERNAME=root
DB_PASSWORD=

# Wajib diisi kunci asli dari Google AI Studio (https://aistudio.google.com/apikey)
GEMINI_API_KEY=your_real_gemini_api_key_here
GEMINI_MODEL=gemini-2.5-flash

# Untuk pengiriman email nyata di Fase 4 (SMTP Gmail / Mailtrap / Resend)
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS="billing@sonex.local"
MAIL_FROM_NAME="SONEX"
```

### Migrasi, Seed & Jalankan Server

```bash
# 4. Jalankan migrasi & data demo skenario PRD
php artisan migrate:fresh --seed

# 5. Build aset frontend (atau gunakan `npm run dev` saat development)
npm run build

# 6. Jalankan server Laravel
php artisan serve
```

Buka `http://127.0.0.1:8000` dan login dengan akun demo lokal:
- **Email:** `demo@sonex.app`
- **Password:** `password`

> **Checklist Keamanan Deploy Publik (`DocumentRoot` Wajib `public/`):**
> - **Wajib arahkan `DocumentRoot` Apache/Nginx ke folder `.../SONEX/public`** — jangan pernah menunjuk ke root proyek di server publik! File `.htaccess` di root proyek hanya alat bantu saat pengembangan lokal (XAMPP/Laragon); jika `mod_rewrite` atau `AllowOverride` mati, `.env` dan `storage/` bisa terekspos.
> - Verifikasi pasca-deploy: akses `GET /.env` dan `GET /storage/app/private` wajib mengembalikan `404` / `403`.
> - Gunakan `APP_ENV=production`, `APP_DEBUG=false`, dan `TRUSTED_PROXIES=*` (bila di belakang reverse proxy TLS) agar cookie perangkat klien selalu memakai flag `Secure`.
> - Jalankan `php artisan migrate` (tanpa `--seed` agar akun demo lokal tidak dibuat). Untuk development lokal, ubah `APP_ENV=local` dan `APP_DEBUG=true` di `.env` lalu jalankan `php artisan migrate:fresh --seed`.

### Menjalankan Pengujian

```bash
php artisan test
npm test
```

---

## 9. Roadmap & Progres Pengerjaan

- [x] **Fase 1 — Setup & Database:** Instalasi Laravel + Livewire + Tailwind + DomPDF + PDFParser, konfigurasi MySQL & `config/sonex.php`, 6 Enums, 5 tabel inti + Model, Seeder skenario demo PRD, Auth, Layout utama, Dashboard KPI, dan halaman Rate Card & Privasi.
- [x] **Fase 2 — CRUD Proyek & Smart Brief Audit:** `BriefParserService` (`smalot/pdfparser`), `AuditBriefRisksTool`, `AgentService::auditBrief()`, serta UI `ProjectIndex`, `ProjectIntake` (Paste & Upload PDF + Audit Red-Flag AI), dan `ProjectShow` (CRUD proyek, baseline deliverables & kontrol revisi).
- [x] **Fase 3 — Scope Creep Radar + Real Tool Calling + Live Agent Trace:** Integrasi `GeminiClient` asli, `PiiMasker`, `AgentTraceLogger`, `ToolRegistry` (guardrail anti privileged-tool), 3 safe tools (`get_project_baseline` → `calculate_addon_price` → `create_approval_task`), multi-turn loop dengan **HITL Hard Stop**, halaman `/projects/{project}/radar` (*Side-by-Side Comparison* + pratinjau 3 tone), dan panel **Live Agent Trace**.
- [x] **Fase 4 — Approval Center + DomPDF + Laravel Mail:** Review HITL (ubah tone/nominal, regenerasi AI, live preview PDF), eksekusi nyata generate PDF Invoice (`DomPDF`) & kirim email ke klien (`Laravel Mail`), mutasi otomatis nilai proyek & `scope_items`, serta integrasi penuh dengan Scope Creep Radar & Live Agent Trace.

---

## 10. Skenario Demo Presentasi ("Aha! Moment")

1. Login sebagai freelancer (`demo@sonex.app`) lalu buka proyek aktif **"Landing Page UMKM — Kopi Nusantara"** (Rp2.000.000, maks 2x revisi, **tanpa dashboard admin**).
2. Di **Scope Creep Radar**, paste chat klien:  
   *"Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok."*
3. Klik **Analisis** → panel **Live Agent Trace** menampilkan agen membaca baseline DB, mendeteksi **Out-of-Scope (+Rp750.000)**, lalu berhenti otomatis di status **Menunggu Persetujuan**.
4. Buka **Approval Center** → ubah nominal menjadi **Rp600.000**, pilih gaya bahasa **Profesional**, cek preview PDF Invoice, lalu klik **Approve & Execute**.
5. Buka inbox email klien untuk membuktikan **email negosiasi + lampiran PDF Invoice resmi benar-benar terkirim**, dan total nilai proyek di Dashboard otomatis naik menjadi **Rp2.600.000**.
