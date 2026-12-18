# SONEX — Agentic AI Virtual Back-Office untuk Freelancer & Kreator

> **Tech League 2026 – GDGoC IPB University (Cabang Software Development)**  
> **Tema:** *Agentic Era: Human-AI Collaboration in the Digital Economy*

---

## 1. Apa itu SONEX?

**SONEX** adalah aplikasi web berbasis **Agentic AI** yang bekerja sebagai **asisten operasional bisnis (*virtual back-office*)** untuk *freelancer*, penyedia jasa digital (web/app developer, desainer, editor), dan kreator Gen Z di Indonesia.

Banyak *freelancer* rugi waktu dan uang karena kontrak awal yang tidak jelas, revisi melebar tanpa batas (*scope creep*), atau sungkan menagih biaya tambahan ke klien. SONEX hadir untuk menyelesaikan masalah itu dari awal kontrak sampai invoice terkirim.

### Kenapa SONEX bukan sekadar chatbot AI biasa?

Chatbot biasa hanya menjawab teks. **SONEX bekerja sebagai agen yang mengambil tindakan nyata**, dengan 5 pilar utama:

1. **Task Decomposition (Memecah Tugas Otomatis):** Dari satu pesan klien, agen membaca kesepakatan awal di database → mendeteksi apakah permintaan keluar dari kesepakatan (*scope creep*) → menghitung estimasi biaya tambahan secara objektif → menyiapkan draf email negosiasi & rincian invoice.
2. **Real Function Calling (Gemini API):** Agen memanggil *tool* backend Laravel secara nyata (bukan jawaban karangan/mock) untuk membaca data proyek dan menghitung harga secara deterministik.
3. **Hybrid Task-Based Pricing (Bukan Sistem Argo):** Harga tambahan dihitung berdasarkan jenis tugas, ruang lingkup, kompleksitas, estimasi effort, dan konteks proyek—**bukan menagih per jam**. Hasil akhirnya berupa penawaran *fixed-price* yang transparan.
4. **Human-in-the-Loop (HITL) Hard Stop:** Agen **dilarang keras** mengirim email atau menerbitkan invoice sendiri. Semua aksi eksternal terkunci di **Approval Center** (`PENDING_APPROVAL`) sampai manusia meninjau, mengedit bila perlu, lalu klik **Approve & Execute**.
5. **Privasi & Keamanan Berlapis:** Dilengkapi **Auto-Masking PII** sebelum teks dikirim ke AI, **Live Agent Trace** agar setiap langkah AI transparan, serta **Chat Klien E2EE** (*End-to-End Encrypted*) dengan verifikasi **1x OTP Email + Trusted Device**.

---

## 2. Fitur Utama yang Sudah Tersedia

Seluruh fitur inti di bawah ini sudah selesai dibangun, terintegrasi penuh, dan diuji otomatis:

### 1) Dashboard Bisnis (`/dashboard`)
Ringkasan kondisi bisnis freelancer dalam satu layar:
- **Proyek Aktif** & **Total Nilai Proyek** (nilai kontrak awal + seluruh add-on yang disetujui).
- **Pendapatan Terlindungi (*Protected Revenue*):** total uang tambahan yang berhasil diselamatkan dari *scope creep*.
- **Antrean Menunggu Persetujuan (HITL):** jumlah rencana aksi agen yang perlu direview.
- Daftar proyek lengkap dengan **Badge Skor Risiko** (*Aman* / *Waspada* / *Berisiko Tinggi*), kuota revisi, tenggat waktu, dan indikator kesiapan sistem (Database, Gemini API, Mail Driver).

### 2) Smart Project Intake & Red-Flag Auditor (`/projects/intake`, `/projects`, `/projects/{id}`)
- **Cara pakai:** Tempel (*paste*) chat kesepakatan awal (WhatsApp/DM/Email) **atau** unggah file **PDF brief/kontrak**.
- **Kerja AI:** Gemini API otomatis mengekstrak nama proyek, data klien, daftar *deliverable* awal, batas revisi, deadline, dan budget, sekaligus mendeteksi **Red Flags** (contoh: *"revisi sampai cocok"*, tanpa DP, atau hak pakai tak terbatas).
- **Kendali penuh:** Freelancer dapat mengedit hasil ekstraksi sebelum menyimpannya sebagai **Baseline Proyek**, lalu mengelola item deliverable dan kuota revisi kapan saja di halaman detail proyek.

### 3) Scope Creep Radar & Live Agent Trace (`/projects/{id}/radar`)
- Masukkan chat permintaan baru dari klien (atau kirim langsung dari **Chat Klien E2EE** lewat tombol **Cek Scope AI**).
- Agen menjalankan rangkaian *tool* nyata secara berurutan:
  1. `get_project_baseline()` — mengambil kesepakatan awal, kuota revisi tersisa, dan profil harga freelancer dari MySQL.
  2. `calculate_addon_price()` — menghitung estimasi biaya tambahan melalui **Hybrid Pricing Engine** (PHP deterministik).
  3. `create_approval_task()` — menyimpan 3 pilihan draf email + rincian invoice berstatus `PENDING_APPROVAL`, lalu **berhenti otomatis**.
- Layar menampilkan **Side-by-Side Comparison** (Kesepakatan Awal vs Permintaan Baru) dan panel **Live Agent Trace** yang mencatat setiap langkah, durasi (ms), dan payload agen secara transparan.

### 4) Hybrid Task-Based Pricing & Privasi (`/settings/rate-card`)
SONEX tidak memaksa freelancer menagih klien pakai sistem argo/per jam. Estimasi add-on menggunakan **Hybrid Task-Based Pricing**:

- **AI menganalisis, Backend menghitung:** Gemini hanya mengklasifikasikan pekerjaan (jenis tugas, luas scope, kompleksitas, estimasi effort, dan faktor konteks). Nominal Rupiah **selalu dihitung oleh backend (`HybridPricingEngine`)**, sehingga konsisten dan tidak bisa dikarang oleh AI.
- **5 Kategori Tugas yang Bisa Diatur Sendiri:**
  1. *Revisi & Penyesuaian Tambahan* (default mulai Rp200.000)
  2. *Aset Visual, Konten & Redesign* (default mulai Rp350.000)
  3. *Halaman & Komponen UI Baru* (default mulai Rp500.000)
  4. *Modul & Fitur Fungsional Baru* (default mulai Rp850.000)
  5. *Integrasi Sistem, Database & API* (default mulai Rp1.200.000)
- **Pengali & Aturan Anti-Double-Counting:**
  - Kompleksitas: **Low (`1.0x`)**, **Medium (`1.25x`)**, **High (`1.5x`)** (dapat disesuaikan).
  - Konteks proyek (deadline ketat, ubah arsitektur lama, integrasi eksternal) memiliki batas surcharge maksimal dan otomatis mencegah perhitungan ganda (misalnya kategori integrasi tidak kena biaya tambahan integrasi dua kali).
  - **Minimum Add-On Fee** (default Rp250.000) menjaga agar pekerjaan kecil tidak dibanderol terlalu rendah.
- **Simulasi Harga Interaktif:** Freelancer bisa menguji hasil kalkulasi fixed-price langsung di halaman pengaturan sebelum menyimpan.
- **Perlindungan Manual Quote & Snapshot:**
  - Jika sebuah kategori belum diisi harga dasarnya, sistem menandainya sebagai `requires_manual_pricing` dan **melarang approval bernilai Rp0** sampai freelancer memasukkan harga fixed-price secara manual.
  - Mengubah pengaturan harga di kemudian hari **tidak akan pernah mengubah** nominal invoice atau add-on yang sudah disetujui sebelumnya.
- **Auto-Masking PII:** Secara otomatis menyamarkan nomor HP/WA, alamat email, NIK, dan nomor rekening sebelum teks dikirim ke Gemini API, lalu memulihkannya secara lokal saat menyusun draf balasan.

### 5) Approval Center — Human-in-the-Loop Gate (`/approvals`)
Semua rencana eksekusi agen yang berdampak ke klien terkumpul di sini dengan status `PENDING_APPROVAL`:
- Pilih gaya bahasa balasan: **Ramah-Santai**, **Profesional**, atau **Tegas** (bisa regenerasi ulang via AI).
- Edit subjek/isi email dan sesuaikan nominal **Fixed-Price Addendum** secara manual.
- Lihat **Live Preview PDF Invoice / Addendum** sebelum mengirim.
- Klik **Approve & Execute** (dilindungi transaksi database + `lockForUpdate()` anti klik ganda) untuk:
  1. Menerbitkan file **PDF Invoice Fixed-Price** via `DomPDF` ke storage private.
  2. Mengirim **email negosiasi + lampiran PDF Invoice** langsung ke alamat `client_email` proyek via `Laravel Mail`.
  3. Memasukkan item add-on ke `scope_items` dan menaikkan total nilai proyek serta **Protected Revenue** di Dashboard.

### 6) Chat Klien E2EE & Portal Klien Tanpa Login (`/chat`, `/c/{token}`)
Ruang komunikasi langsung antara freelancer dan klien yang aman sekaligus praktis:
- **Tanpa buat akun untuk klien:** Freelancer cukup klik **Kirim Undangan** atau bagikan link portal `/c/{token}` (masa berlaku link default 14 hari).
- **Verifikasi 1x OTP Email + Trusted Device:** Saat pertama kali membuka link di perangkat baru, klien memverifikasi 1x kode OTP 6 digit yang dikirim ke email resminya. Setelah lolos, perangkat tersebut dipercaya selama 30 hari lewat cookie terenkripsi (*HttpOnly*, *SameSite*, *Secure* di HTTPS).
- **Enkripsi End-to-End (Web Crypto API):** Pesan dienkripsi langsung di browser memakai **ECDH P-256 + HKDF-SHA-256 + AES-256-GCM**. Server hanya menyimpan *ciphertext* dan tidak dapat membaca isi obrolan.
- **Verifikasi Fingerprint (TOFU) & Pemulihan Kunci:** Menampilkan *fingerprint* kunci untuk verifikasi out-of-band, serta tombol **Reset Ruang E2EE** & **Reset Link / Putuskan Perangkat** bila kunci browser terhapus atau perangkat perlu dicabut.
- **Hemat Token (0 Token saat Chat Manual):** Obrolan dua arah tidak otomatis memanggil AI. AI hanya berjalan ketika freelancer menekan tombol **Cek Scope AI** pada pesan klien tertentu atau bertanya di tab privat **Tanya AI**.
- **Portal Klien Informatif:** Selain chat, klien dapat melihat progres *deliverable* proyek secara real-time dan mengunduh PDF invoice add-on yang sudah diterbitkan.

### 7) Asisten AI SONEX Interaktif (`/assistant`)
- Partner diskusi bisnis pribadi yang membaca data proyek, tenggat waktu, risiko, dan profil harga nyata dari database freelancer.
- Menggunakan **Markdown renderer adaptif & aman (anti-XSS)** sehingga judul, poin penting, daftar, tabel, kutipan, dan blok kode tampil rapi di semua halaman chat.
- Input chat responsif (`Enter` untuk kirim, `Shift + Enter` untuk baris baru, auto-resize, dan smart scroll agar layar tidak memaksa turun saat pengguna membaca pesan lama).

---

## 3. Alur Agentic & Human-in-the-Loop (HITL)

```text
Chat Klien Masuk (via Scope Creep Radar atau tombol "Cek Scope AI" di Chat E2EE)
   │
   ▼
[AgentService + Gemini REST API Function Calling + PiiMasker]
   ├─► 1. get_project_baseline(project_id)          [Safe Tool: Baca DB & Profil Harga]
   ├─► 2. calculate_addon_price(task_type, scope…)  [Safe Tool: HybridPricingEngine PHP]
   └─► 3. create_approval_task(drafts, invoice)     [HITL Checkpoint → STOP LOOP]
          │
          ▼
   Status: PENDING_APPROVAL (Terkunci di Approval Center)
          │
          ├── Freelancer klik Reject ──► Status: REJECTED (Selesai, tanpa aksi eksternal)
          │
          └── Freelancer review, edit fixed-price & klik Approve & Execute
                 │
                 ▼
          Status: APPROVED (DB::transaction + lockForUpdate + Validasi Nominal > 0)
                 ├─► 4. generate_invoice_pdf()      [Privileged: DomPDF → Storage Private]
                 ├─► 5. send_client_email()         [Privileged: Laravel Mail + Lampiran PDF]
                 └─► 6. Tambah scope_items & update approved_addon_total proyek
                 │
                 ▼
          Status: EXECUTED (Tercatat di Live Agent Trace & tampil di Portal Klien)
```

> **Jaminan Keamanan Arsitektur:** Tool berdampak eksternal (`generate_invoice_pdf` & `send_client_email`) **diblokir keras di `ToolRegistry`** dan tidak pernah diekspos ke Gemini saat fase analisis. Dengan demikian, *prompt injection* dari teks klien tidak mungkin memicu pengiriman email atau penerbitan invoice tanpa persetujuan manusia.

---

## 4. Ringkasan Keamanan yang Sudah Diterapkan

Selain arsitektur HITL di atas, SONEX telah melalui **Audit Keamanan Phase 1 (`SEC-01`–`SEC-17`)** dan **Phase 2 Wave 1 & 1.1 (Deep Audit OTP & Concurrency)**:

- **Otorisasi Ketat & Anti-IDOR:** Setiap akses ke `Project`, `AgentAction`, dan PDF Invoice selalu memverifikasi kepemilikan `user_id`; properti sensitif Livewire dikunci dengan `#[Locked]`.
- **Hardening OTP Portal Klien:**
  - Hash OTP menggunakan **HMAC-SHA256** dengan secret server-side (tahan *offline brute-force*).
  - Proteksi *race condition* multi-proses menggunakan `Project::lockForUpdate()`, `ProjectClientOtp::lockForUpdate()`, serta *atomic cache lock* + *fencing token* dan timeout SMTP eksplisit (`MAIL_TIMEOUT=10`).
  - Lockout penuh selama **600 detik** (10 menit) lintas IP saat gagal 5 kali, serta *cooldown* pengiriman ulang OTP agar tidak bisa di-spam atau di-reset lewat resend.
  - Regenerasi sesi (`session()->regenerate(true)`) setelah verifikasi OTP berhasil untuk mencegah *session fixation*.
- **Keamanan Konten & Dokumen:**
  - Renderer Markdown sisi server & klien men-escape HTML mentah dan hanya mengizinkan skema URL aman (`http`, `https`, `mailto`).
  - DomPDF berjalan dengan `isRemoteEnabled => false` (anti-SSRF) dan seluruh template PDF/email di-escape penuh.
- **Reverse Proxy / HTTPS Support:** Dukungan `TRUSTED_PROXIES` di `config/trustedproxy.php` agar aset Vite dan flag cookie `Secure` bekerja mulus di belakang Nginx, Cloudflare Tunnel, atau load balancer HTTPS.

---

## 5. Struktur Folder Proyek

```text
SONEX/
├── app/
│   ├── DTOs/                                     BriefAuditResult, BriefParseResult
│   ├── Enums/                                    ActionStatus, ActionType, EmailTone, ProjectStatus, RiskLevel, ScopeItemStatus
│   ├── Http/Controllers/
│   │   ├── AuthController.php                    Login, Register (dengan minimum_addon_fee), Logout
│   │   └── InvoiceController.php                 Live preview & download PDF Invoice (freelancer & portal klien)
│   ├── Livewire/
│   │   ├── Agent/
│   │   │   ├── CopilotAssistant.php              Halaman Asisten AI SONEX Interaktif (/assistant)
│   │   │   └── LiveAgentTrace.php                Timeline langkah agen & eksekusi pasca-approval
│   │   ├── Approvals/
│   │   │   ├── ApprovalCenter.php                Antrean PENDING_APPROVAL, riwayat & deep-link ?open={id}
│   │   │   └── ApprovalDetailModal.php           Tone switcher, regenerasi AI, edit fixed-price, preview PDF, Approve/Reject
│   │   ├── Chat/
│   │   │   ├── ProjectChatWorkspace.php          Ruang Chat Klien E2EE freelancer + panel AI/Radar/Progres (/chat)
│   │   │   └── ClientChatPortal.php              Portal Klien tanpa login: OTP Gmail, Trusted Device, Chat E2EE & Progres (/c/{token})
│   │   ├── Dashboard/Overview.php                KPI, Protected Revenue, antrean HITL & ringkasan proyek
│   │   ├── Profile/RateCardSettings.php          Halaman Pricing & Privasi (Hybrid Task-Based + Simulator + Auto-Mask PII)
│   │   └── Projects/
│   │       ├── ProjectIndex.php                  Daftar & filter proyek (pencarian, status, risiko)
│   │       ├── ProjectIntake.php                 Paste chat / upload PDF + Smart Brief Audit AI
│   │       ├── ProjectShow.php                   Detail proyek, CRUD baseline, kuota revisi & Red Flags
│   │       └── ScopeCreepRadar.php               Deteksi scope creep, Side-by-Side Comparison & deep-link Approval
│   ├── Mail/
│   │   ├── ClientNegotiationMail.php             Email negosiasi add-on + lampiran PDF invoice
│   │   ├── ClientPortalInvitationMail.php        Email undangan link Portal Klien (berlaku 14 hari)
│   │   └── ClientPortalOtpMail.php               Email kode OTP 6 digit verifikasi perangkat klien
│   ├── Models/                                   User, Project, ScopeItem, AgentAction, AgentLog,
│   │                                             ChatMessage, CopilotMessage, ProjectClientOtp, ProjectClientDevice
│   └── Services/
│       ├── Agent/                                GeminiClient, AgentService, CopilotService, PiiMasker,
│       │                                         AgentTraceLogger, ToolRegistry & 7 Tools (5 safe, 2 privileged)
│       ├── Brief/                                BriefParserService (smalot/pdfparser) & BriefParseException
│       ├── Chat/                                 ClientPortalAuthService (OTP HMAC, lockout atomik, Trusted Device)
│       ├── Execution/                            ActionExecutionService, ApprovalPayload, EmailDraftRegenerator, ExecutionTrace
│       └── Pricing/
│           ├── PricingProfile.php                Profil harga per freelancer + fallback aman & backward compatibility
│           └── HybridPricingEngine.php           Kalkulator Hybrid Task-Based Pricing deterministik + anti-double-counting
├── config/
│   ├── sonex.php                                 Konfigurasi Gemini API, kategori & multiplier pricing, TTL portal
│   └── trustedproxy.php                          Konfigurasi reverse proxy HTTPS (Cloudflare Tunnel / Nginx)
├── database/
│   ├── migrations/                               Seluruh skema tabel MySQL (termasuk chat E2EE, OTP, & pricing_config)
│   └── seeders/                                  DemoScenarioSeeder & ApprovalDemoSeeder
├── resources/
│   ├── css/app.css                               Tailwind CSS v4 + gaya tipografi & Markdown SONEX
│   ├── js/
│   │   ├── e2ee.js                               Web Crypto ECDH P-256 + AES-256-GCM, TOFU & morph-safe cache
│   │   ├── markdown.js                           Markdown renderer & XSS sanitizer sisi klien
│   │   ├── chat-ux.js                            Auto-resize, Enter/Shift+Enter & smart scroll chat
│   │   └── client-portal-otp.js                  Interaksi input OTP 6 digit otomatis di Portal Klien
│   └── views/                                    Layouts, Auth, Livewire views, Email templates & PDF Invoice template
└── tests/
    ├── Feature/                                  13 suite PHPUnit (HITL, Hybrid Pricing, E2EE, OTP Concurrency, Security)
    ├── Unit/                                     4 suite PHPUnit (AuditBrief, CalculateAddonPrice, PiiMasker, SafeMarkdown)
    └── js/                                       2 suite Node.js (e2ee.test.mjs & markdown.test.mjs)
```

---

## 6. Ringkasan Tabel Database Utama

| Tabel | Peran Utama |
| :--- | :--- |
| `users` | Profil freelancer: nama, email, profesi, `pricing_config` (JSON Hybrid Task-Based Pricing), `hourly_rate` (kompatibilitas lama), `default_tone`, `auto_mask_pii`. |
| `projects` | Data proyek & audit brief: klien, budget awal, `approved_addon_total`, batas & pemakaian revisi, deadline, `risk_score`, `risk_level`, `red_flags`, token portal klien, kunci publik E2EE, & `client_portal_invitation_expires_at`. |
| `scope_items` | Daftar *deliverable* kesepakatan awal (`is_addon = false`) dan item add-on tambahan (`is_addon = true`) yang otomatis masuk setelah disetujui. |
| `agent_actions` | **Kunci HITL:** menyimpan pesan pemicu klien, hasil analisis AI, snapshot kalkulasi harga, 3 draf email, nominal final editan freelancer, path PDF, dan status (`PENDING_APPROVAL` → `APPROVED` → `EXECUTED` / `REJECTED` / `FAILED`). |
| `agent_logs` | Jejak langkah agen (*Live Agent Trace*) per `run_id`: urutan langkah, tool yang dipanggil, durasi (ms), dan detail JSON tersanitasi. |
| `chat_messages` | Pesan terenkripsi E2EE (`ciphertext`, `iv`, `sender_type`, `key_generation`) untuk ruang Chat Klien & Portal Klien. |
| `copilot_messages` | Riwayat percakapan privat antara freelancer dan Asisten AI SONEX (global maupun per proyek). |
| `project_client_otps` | Tantangan kode OTP 6 digit ter-hash HMAC-SHA256, batas percobaan, waktu kedaluwarsa, dan status pemakaian. |
| `project_client_devices` | Daftar perangkat klien terverifikasi (*Trusted Device*), token hash, kunci publik E2EE perangkat, info browser, dan masa berlaku 30 hari. |

---

## 7. Tech Stack

- **Backend:** Laravel `13.x` (PHP `8.3+`, diuji pada PHP `8.5`)
- **Frontend:** Blade + Livewire `4.x` + Alpine.js + Tailwind CSS `v4` (Vite)
- **Database:** MySQL / MariaDB (`sonex` untuk dev lokal, `sonex_test` untuk PHPUnit)
- **AI Engine:** Google Gemini REST API (*Native Function Calling* via `Illuminate\Support\Facades\Http`, default `gemini-3.5-flash-lite` + dukungan fallback model)
- **Keamanan Chat:** Web Crypto API (`ECDH P-256`, `HKDF-SHA-256`, `AES-256-GCM`)
- **Dokumen & Email:** `barryvdh/laravel-dompdf`, `smalot/pdfparser`, `Laravel Mail`

---

## 8. Cara Setup & Menjalankan Lokal

### Prasyarat
- PHP `8.3+` (dengan ekstensi `pdo_mysql`, `gd`, `dom`, `mbstring`, `xml`, `zip`, `curl`, `fileinfo`)
- Composer, Node.js (`20+`) & npm
- MySQL / MariaDB aktif

### Langkah 1 — Instalasi Awal

```bash
# 1. Clone repo dan masuk ke folder proyek
git clone https://github.com/Daniswara-Dev/SONEX.git
cd SONEX

# 2. Install dependency PHP & Frontend
composer install
npm install

# 3. Salin file environment & generate APP_KEY
cp .env.example .env
php artisan key:generate
```

### Langkah 2 — Konfigurasi `.env`

Buat dua database MySQL kosong: `sonex` (aplikasi) dan `sonex_test` (untuk automated test), lalu atur `.env` untuk development lokal:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
SESSION_SECURE_COOKIE=false

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sonex
DB_USERNAME=root
DB_PASSWORD=

# Wajib diisi kunci asli dari Google AI Studio (https://aistudio.google.com/apikey)
GEMINI_API_KEY=your_real_gemini_api_key_here
GEMINI_MODEL=gemini-3.5-flash-lite
GEMINI_FALLBACK_MODEL=gemini-3.1-flash-lite

# Mode Email Lokal (tanpa perlu SMTP — kode OTP & email tampil di terminal via `php artisan pail -vv`)
MAIL_MAILER=log
MAIL_TIMEOUT=10
MAIL_FROM_ADDRESS="billing@sonex.local"
MAIL_FROM_NAME="SONEX"
```

#### Catatan Tambahan Konfigurasi (Opsional)
- **Ingin kirim email & OTP sungguhan ke Gmail?**
  Ubah `MAIL_MAILER=smtp`, isi `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USERNAME=emailanda@gmail.com`, dan isi `MAIL_PASSWORD` dengan **App Password 16 karakter** dari akun Google (wajib aktifkan Verifikasi 2 Langkah terlebih dahulu). Alternatif lain: Brevo SMTP, Resend, atau Mailtrap.
- **Ingin cek kode OTP saat memakai `MAIL_MAILER=log`?**
  Jalankan `php artisan pail -vv` di terminal terpisah (atau baca `storage/logs/laravel.log`), kode OTP 6 digit akan muncul di sana saat klien meminta kode.
- **Ingin preview lewat Cloudflare Tunnel (`trycloudflare.com`)?**
  Tambahkan `TRUSTED_PROXIES=127.0.0.1,::1` di `.env` dan jalankan `npm run build` agar aset CSS/JS serta cookie `Secure` termuat normal lewat HTTPS.

### Langkah 3 — Migrasi, Seed & Jalankan Aplikasi

```bash
# 4. Jalankan migrasi & data demo skenario PRD
php artisan migrate:fresh --seed

# 5. Build aset frontend (atau gunakan `npm run dev` saat aktif mengedit UI)
npm run build

# 6. Jalankan server lokal
php artisan serve
```

Buka `http://127.0.0.1:8000` dan login dengan akun demo lokal:
- **Email:** `demo@sonex.app`
- **Password:** `password`

> **Checklist Keamanan Deploy Publik (`DocumentRoot` Wajib `public/`):**
> - **Wajib arahkan `DocumentRoot` Apache/Nginx ke folder `.../SONEX/public`** — jangan pernah menunjuk ke root proyek di server publik! File `.htaccess` di root proyek hanya alat bantu saat pengembangan lokal (XAMPP/Laragon); jika `mod_rewrite` atau `AllowOverride` mati, `.env` dan `storage/` bisa terekspos.
> - Verifikasi pasca-deploy: akses `GET /.env` dan `GET /storage/app/private` wajib mengembalikan `404` / `403`.
> - Gunakan `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dan `TRUSTED_PROXIES` sesuai IP reverse proxy TLS Anda agar cookie perangkat klien selalu memakai flag `Secure`.
> - Jalankan `php artisan migrate` (tanpa `--seed` agar akun demo lokal tidak dibuat di server publik).

---

## 9. Pengujian & Verifikasi Otomatis

Pastikan seluruh test suite lulus sebelum menggabungkan perubahan:

```bash
# 1. Seluruh PHPUnit Feature, Unit & Multi-Process Concurrency Test (125 tests)
php artisan test

# 2. Seluruh Node.js Test untuk Web Crypto E2EE & Markdown Sanitizer (8 tests)
npm test

# 3. Build aset produksi Vite
npm run build
```

---

## 10. Status Progres Pengerjaan

- [x] **Fase 1 — Fondasi, Auth & Database:** Laravel 13, Livewire 4, Tailwind v4, MySQL schema, Enums, Dashboard KPI, dan halaman profil freelancer.
- [x] **Fase 2 — CRUD Proyek & Smart Brief Audit:** Upload PDF (`smalot/pdfparser`) & paste chat, ekstraksi baseline + deteksi *Red Flags* & skor risiko via Gemini API.
- [x] **Fase 3 — Scope Creep Radar + Real Tool Calling + Live Agent Trace:** `GeminiClient` asli, `PiiMasker`, `ToolRegistry` dengan blokir *privileged tool*, multi-turn Function Calling + HITL Hard Stop, dan panel *Live Agent Trace*.
- [x] **Fase 4 — Approval Center + DomPDF + Laravel Mail:** Review HITL (ubah tone, regenerasi AI, edit nominal, live preview PDF), eksekusi nyata PDF Invoice + kirim email ke klien, serta pembaruan nilai proyek otomatis.
- [x] **Chat Klien E2EE & Portal Klien Tanpa Login:** Enkripsi Web Crypto ECDH P-256 + AES-256-GCM, TOFU fingerprint, pemulihan/reset E2EE, undangan email otomatis (TTL 14 hari), verifikasi 1x OTP Gmail, dan *Trusted Device* 30 hari.
- [x] **Asisten AI SONEX & Peningkatan Chat UX:** Halaman `/assistant` berbasis konteks proyek nyata, renderer Markdown konsisten & anti-XSS, input auto-resize, `Enter`/`Shift+Enter`, dan smart scroll.
- [x] **Hardening Keamanan Phase 1 & Phase 2 Wave 1/1.1:** Seluruh temuan `SEC-01`–`SEC-17` terselesaikan, plus proteksi *concurrency* OTP multi-proses MySQL, HMAC-SHA256, lockout atomik 600 detik, dan `TRUSTED_PROXIES` untuk HTTPS/Cloudflare Tunnel.
- [x] **Hybrid Task-Based Pricing Evolution:** Evolusi dari tarif per jam menjadi sistem penawaran *fixed-price* kontekstual (`PricingProfile` + `HybridPricingEngine`), 5 kategori tugas, aturan anti-double-counting, guardrail manual pricing (anti-Rp0), dan halaman **Pricing & Privasi** dengan simulator harga live.

---

## 11. Skenario Demo Presentasi ("Aha! Moment")

1. **Login & Atur Harga:** Masuk sebagai freelancer (`demo@sonex.app`), tunjukkan halaman **Pricing & Privasi** (`/settings/rate-card`) dengan 5 kategori tugas dan simulator *fixed-price* (bukan sistem argo).
2. **Audit Brief / Chat Klien E2EE:** Buka proyek aktif **"Landing Page UMKM — Kopi Nusantara"** (Rp2.000.000, maks 2x revisi, **tanpa dashboard admin**). Klien mengirim permintaan baru lewat **Portal Klien E2EE** atau langsung diuji di **Scope Creep Radar**:
   *"Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok."*
3. **Deteksi AI & Live Agent Trace:** Klik **Analisis / Cek Scope AI** → panel **Live Agent Trace** memperlihatkan agen membaca baseline DB, mengklasifikasikan pekerjaan (`feature_module` + konteks *tight deadline*), menghitung estimasi *fixed-price* secara deterministik di backend, lalu berhenti otomatis di status **Menunggu Persetujuan**.
4. **Kendali Penuh di Approval Center:** Buka **Approval Center** (`/approvals`) → pilih gaya bahasa **Profesional**, sesuaikan nominal *fixed-price* bila perlu, cek **Live Preview PDF Addendum/Invoice**, lalu klik **Approve & Execute**.
5. **Hasil Nyata:** PDF Invoice resmi terbit (bisa langsung diunduh klien dari Portal Klien), email negosiasi + lampiran PDF benar-benar terkirim ke inbox tujuan, dan metrik **Pendapatan Terlindungi (*Protected Revenue*)** di Dashboard otomatis bertambah.
