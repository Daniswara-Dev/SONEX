# SONEX

**Agentic AI Virtual Back-Office untuk Freelancer & Kreator Digital Indonesia**

Aplikasi web berbasis *Agentic AI* yang membantu *freelancer* dan kreator digital mengaudit brief awal, mendeteksi *scope creep* secara otomatis melalui *Function Calling* nyata, menghitung estimasi add-on *fixed-price* secara deterministik, serta mengunci penerbitan PDF invoice dan pengiriman email klien di bawah kendali penuh manusia (*Human-in-the-Loop*).

> **Tim:** **Sonion**
>
> **Repositori:** `Daniswara-Dev/SONEX` (`https://github.com/Daniswara-Dev/SONEX`)
>
> **Kompetisi:** Tech League 2026 – GDGoC IPB University (Cabang *Software Development*)
>
> **Tema:** *Agentic Era: Human-AI Collaboration in the Digital Economy*

| Akses Cepat | Tautan / Status |
| :--- | :--- |
| **Live Deployment** | `[BELUM TERSEDIA — ISI URL LIVE DEPLOYMENT]` *(wajib aktif minimal hingga 19 Januari 2027)* |
| **Video Demonstrasi** | `[BELUM TERSEDIA — ISI URL VIDEO DEMO]` *(YouTube Unlisted / Google Drive, 90 detik – 3 menit)* |
| **Repositori Kode** | https://github.com/Daniswara-Dev/SONEX |
| **Automated Tests** | `138` PHPUnit tests (`982` assertions) & `23` Node.js tests — **PASS** |
| **Lisensi** | [MIT License](LICENSE) |

---

## 1. Gambaran Umum

**SONEX** adalah aplikasi web berbasis **Agentic AI** yang berfungsi sebagai *virtual back-office* bagi *freelancer* dan kreator digital independen di Indonesia (pengembang perangkat lunak, desainer, editor, dan konsultan).

Banyak *freelancer* kehilangan waktu dan pendapatan akibat brief awal yang ambigu, permintaan tambahan di luar kesepakatan (*scope creep*), serta keengganan menegosiasikan biaya tambahan secara profesional. SONEX menyelesaikan alur tersebut dari awal proyek hingga penerbitan invoice, dengan pembagian tanggung jawab yang tegas antara **otonomi agen AI** dan **kendali penuh manusia (*Human-in-the-Loop*)**.

### Mengapa SONEX Bukan Sekadar Chatbot AI?

1. **Task Decomposition & Real Function Calling:** Agen memanggil *tool* backend Laravel secara terprogram ke basis data MySQL dan mesin kalkulasi deterministik (bukan sekadar menjawab teks atau data *mock*).
2. **Hybrid Task-Based Pricing (Anti-Halusinasi Nominal):** AI hanya menganalisis kategori tugas, ruang lingkup, kompleksitas, *effort*, dan konteks proyek. **Nominal Rupiah selalu dihitung secara deterministik oleh backend PHP (`HybridPricingEngine`)** sebagai penawaran *fixed-price*—bukan sistem argo per jam dan tidak pernah dikarang AI.
3. **Human-in-the-Loop (HITL) Hard Stop:** Tool berdampak eksternal (`generate_invoice_pdf` & `send_client_email`) **diblokir keras di `ToolRegistry`** sehingga agen tidak mungkin menerbitkan invoice atau mengirim email tanpa tinjauan dan persetujuan eksplisit manusia di **Approval Center**.
4. **Privasi & Keamanan Berlapis:** Dilengkapi **Auto-Masking PII** reversibel sebelum teks dikirim ke model AI, **Live Agent Trace** untuk auditabilitas langkah agen, serta **Chat Klien E2EE** (*End-to-End Encrypted*) dengan verifikasi **1x OTP Email + Trusted Device**.

---

## 2. Key Features (Fitur Utama)

### 1) Dashboard Operasional (`/dashboard`)
- Menampilkan ringkasan **Total Nilai Portofolio** (beserta komposisi kontrak awal vs add-on terlindungi), **Pendapatan Terlindungi (*Protected Revenue*)**, **Persetujuan HITL**, dan **Proyek Aktif** (termasuk jumlah proyek berisiko tinggi dan perangkat klien aktif).
- Dilengkapi sortir proyek aktif di urutan teratas, tab filter status *inline*, indikator skor risiko brief (contoh: `78/100`), kuota revisi, peringatan otomatis jika kunci API AI belum terkonfigurasi, serta indikator status **Solve AI Engine** di sidebar.

### 2) Smart Brief Audit & Manajemen Proyek (`/projects/intake`, `/projects`, `/projects/{id}`)
- Mendukung input tempel (*paste*) percakapan kesepakatan awal (WhatsApp/DM/Email) maupun unggah file **PDF brief/kontrak** (`smalot/pdfparser`).
- Mengekstrak struktur proyek (*deliverable* awal, batas revisi, tenggat, anggaran) sekaligus mendeteksi **Red Flags** (seperti revisi tanpa batas, tidak ada DP, atau ruang lingkup ambigu) beserta skor risiko.
- Mendukung pengelolaan *baseline* `scope_items`, pembaruan status proyek, pemformatan otomatis pemisah ribuan Rupiah (`.`) pada input nominal, serta fitur **Hapus Proyek & Brief** (`ProjectDeletionService`) yang membersihkan relasi data dan berkas PDF terkait secara aman.

### 3) Scope Creep Radar & Live Agent Trace (`/projects/{id}/radar`)
- Menganalisis pesan permintaan baru klien (langsung dari halaman Radar atau satu klik tombol **Cek Scope AI** di ruang **Chat Klien E2EE**).
- Menjalankan rantai *tool* nyata secara berurutan:
  1. `get_project_baseline()` — mengambil *deliverable* awal, sisa kuota revisi, dan profil harga freelancer dari MySQL.
  2. `calculate_addon_price()` — menghitung estimasi *fixed-price* melalui `HybridPricingEngine`.
  3. `create_approval_task()` — menyimpan 3 draf email (Ramah-Santai, Profesional, Tegas) dan rincian add-on berstatus `PENDING_APPROVAL`, lalu **berhenti otomatis (*HITL Hard Stop*)**.
- Menyediakan tampilan **Side-by-Side Comparison** (Kesepakatan Awal vs Permintaan Baru) dan panel **Live Agent Trace** yang menampilkan urutan langkah, *tool*, durasi (ms), serta *payload* JSON tersanitasi.

### 4) Hybrid Task-Based Pricing, Preset Profesi 1-Klik & Privasi (`/settings/rate-card`)
- **Preset Profesi 1-Klik:** Memudahkan adopsi lintas profesi tanpa merusak tarif kustom freelancer:
  - **Developer / Tech *(Default)*** — fokus pengembangan web, UI, modul/CRUD, dan integrasi API/database.
  - **Desainer & Kreator** — penyesuaian label & deskripsi untuk aset grafis, konten/video, *redesign*, dan produksi skala besar.
  - **Freelancer Umum & Konsultan** — label netral untuk berbagai jasa digital.
  - Berpindah preset hanya memperbarui label & contoh pekerjaan (tarif kustom tetap aman), disertai tombol opsional **Gunakan nominal saran preset ini**.
- **Kalkulasi Deterministik & Anti-Double-Counting:** Menggunakan 5 kategori nilai dasar, *complexity multiplier* (`Low 1.0x`, `Medium 1.25x`, `High 1.5x`), batas *surcharge* konteks proyek (mencegah biaya integrasi dihitung ganda), **Minimum Add-On Fee**, dan simulator harga *live*.
- **Guardrail Manual Pricing & Snapshot:** Kategori tanpa nilai dasar otomatis berstatus `requires_manual_pricing` (menolak approval `Rp0` hingga freelancer mengisi nominal *fixed-price* valid). Perubahan pengaturan harga tidak pernah mengubah nominal add-on yang sudah disetujui sebelumnya.
- **Auto-Masking PII:** Menyamarkan nomor HP/WA, email, NIK, dan nomor rekening sebelum dikirim ke API AI, lalu memulihkannya secara lokal saat menyusun draf balasan.

### 5) Approval Center — Human-in-the-Loop Gate (`/approvals`)
- Mengunci seluruh aksi berdampak eksternal pada status `PENDING_APPROVAL`.
- Freelancer dapat mengganti gaya bahasa email, meregenerasi draf dengan AI, mengedit subjek/isi/nominal *fixed-price*, dan memeriksa **Live Preview PDF Addendum/Invoice**.
- Klik **Approve & Execute** (diamankan `DB::transaction()` + `lockForUpdate()` anti klik ganda) akan:
  1. Menerbitkan file **PDF Invoice Fixed-Price** (`DomPDF`) ke *private storage*.
  2. Mengirim **email negosiasi + lampiran PDF** ke `client_email` resmi proyek via `Laravel Mail`.
  3. Menambahkan item add-on ke `scope_items` dan memperbarui total nilai proyek serta **Protected Revenue**.

### 6) Chat Klien E2EE & Portal Klien Tanpa Login (`/chat`, `/c/{token}`)
- **Tanpa akun klien:** Freelancer membagikan tautan portal `/c/{token}` atau mengirim undangan email (masa berlaku tautan 14 hari).
- **Verifikasi 1x OTP Email + Trusted Device:** Perangkat baru klien memverifikasi kode OTP 6 digit yang dikirim ke email proyek; setelah terverifikasi, perangkat dipercaya selama 30 hari melalui cookie terenkripsi (*HttpOnly*, *SameSite*, *Secure* di HTTPS).
- **Enkripsi End-to-End Pesan & Lampiran (Web Crypto API):** Teks maupun berkas (**Dokumen**, **Foto & Video** hingga 15 MB) dienkripsi langsung di browser memakai **ECDH P-256 + HKDF-SHA-256 + AES-256-GCM** dan diunggah secara *chunked* ke *private storage* sehingga server hanya menyimpan *ciphertext*. Dilengkapi verifikasi *fingerprint* (TOFU), pratinjau foto (*lightbox*), pemutar video inline, serta pemulihan/reset kunci dan pencabutan perangkat.
- **Kontrol Pesan & Pengalaman Chat Modern:** Mendukung klik kanan (desktop) / tekan tahan (HP) untuk **Info pesan**, **Balas (*reply*)**, **Edit** (re-enkripsi dengan IV baru), serta **Hapus untuk semua orang** (`Pesan dihapus` + penghapusan *ciphertext* & lampiran) atau **Hapus untuk saya** dilengkapi tombol **Urungkan** (6 detik), tanda centang baca (`✓` / `✓✓` / biru `✓✓`), antrean kirim multi-pesan FIFO saat jaringan lambat, serta panel kanan *resizable & collapsible*.
- **0 Token AI pada Chat Manual:** Obrolan harian tidak memanggil API AI secara otomatis; AI hanya berjalan saat tombol **Cek Scope AI** atau tab privat **Tanya Solve** digunakan. Klien juga dapat memantau progres *deliverable* dan mengunduh PDF invoice langsung dari portal.

### 7) Asisten AI — Solve (`/assistant` & Drawer Mengambang)
- Menu **Asisten AI** menghadirkan **Solve**, asisten bisnis interaktif yang membaca konteks proyek, tenggat, skor risiko, dan profil tarif nyata dari basis data freelancer (mode global maupun spesifik proyek), serta dapat dibuka cepat dari tombol mengambang **`Tanya Solve`** di halaman utama.
- **Dukungan Lampiran Multimodal (`+` Foto, Video, & Dokumen hingga 12 MB + Paste Screenshot):** Mendukung analisis foto/screenshot, video (`MP4/WEBM/MOV`), `PDF`, `DOCX` (ekstraksi teks + Auto-Masking PII), dan berkas teks (`TXT/MD/CSV/JSON`) secara nyata melalui Gemini REST API.
- **Manajemen Sesi `Recents`, `Pinned`, & `New chat`:** Dilengkapi panel kiri yang dapat diperkecil menjadi *collapsed icon rail* (`252px` ↔ `52px`), pencarian riwayat, pin obrolan, ganti nama, dan hapus sesi (beserta pembersihan berkas lampiran otomatis).
- **UX Percakapan & Aksi Jawaban:** Renderer Markdown aman (anti-XSS), pengiriman pesan instan (*optimistic UI*) dengan animasi indikator berpikir AI, `Enter` untuk kirim / `Shift+Enter` untuk baris baru, tombol **`Salin`** di semua halaman, serta **`Masukkan ke Chat →`** khusus pada ruang `/chat`.

---

## 3. Alur Agentic & Keamanan Sistem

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
                 ├─► 4. generate_invoice_pdf()      [Privileged: DomPDF → Private Storage]
                 ├─► 5. send_client_email()         [Privileged: Laravel Mail + Lampiran PDF]
                 └─► 6. Tambah scope_items & update approved_addon_total proyek
                 │
                 ▼
          Status: EXECUTED (Tercatat di Live Agent Trace & tampil di Portal Klien)
```

### Ringkasan Hardening Keamanan
- **Isolasi Otorisasi & Anti-IDOR:** Seluruh akses `Project`, `AgentAction`, dan PDF Invoice memverifikasi `user_id`; properti sensitif Livewire dikunci dengan `#[Locked]`.
- **Hardening OTP & Concurrency:** Hash OTP menggunakan **HMAC-SHA256**, penguncian transaksi baris `Project::lockForUpdate()` & `ProjectClientOtp::lockForUpdate()`, *atomic cache lock* + *fencing token*, timeout SMTP eksplisit (`MAIL_TIMEOUT=10`), *lockout* atomik 600 detik setelah 5 kegagalan lintas IP, serta regenerasi sesi (`session()->regenerate(true)`).
- **Keamanan Dokumen & Konten:** DomPDF berjalan dengan `isRemoteEnabled => false` (anti-SSRF), seluruh template PDF/email di-escape penuh, dan renderer Markdown membersihkan HTML mentah serta membatasi skema tautan aman (`http`, `https`, `mailto`).
- **Reverse Proxy / HTTPS:** Mendukung `TRUSTED_PROXIES` (`config/trustedproxy.php`) agar aset Vite dan cookie `Secure` bekerja di balik Nginx/Cloudflare/load balancer.

---

## 4. Tech Stack & Dependency Utama

| Lapisan | Teknologi & Versi | Peran |
| :--- | :--- | :--- |
| **Backend** | PHP `^8.3` *(diuji di `8.5`)*, Laravel `^13.17` | Arsitektur aplikasi, routing, otorisasi, ORM, transaksi DB, Mail |
| **Frontend** | Blade, Livewire `^4.4`, Alpine.js, Tailwind CSS `^4.0`, Vite `^8.0` | Antarmuka reaktif, komponen interaktif, pemformatan input IDR, build aset |
| **Database** | MySQL / MariaDB | Penyimpanan proyek, baseline, jejak agen, approval, chat E2EE, & OTP |
| **AI Engine** | Google Gemini REST API (`v1beta/models/{model}:generateContent`) | *Native Function Calling*, audit brief, analisis *scope creep*, regenerasi draf, Asisten AI Solve |
| **Kriptografi Chat** | Web Crypto API (`ECDH P-256`, `HKDF-SHA-256`, `AES-256-GCM`) | Enkripsi *end-to-end* pesan di sisi klien (browser) |
| **Dokumen & PDF** | `barryvdh/laravel-dompdf` `^3.1`, `smalot/pdfparser` `^2.15` | Penerbitan PDF Invoice fixed-price & ekstraksi teks brief PDF |
| **Pengujian** | PHPUnit `^12.5`, Node.js built-in Test Runner (`node --test`) | Pengujian otomatis backend, concurrency MySQL, & kriptografi/UX frontend |

---

## 5. System Prerequisites (Prasyarat Sistem)

Pastikan lingkungan lokal atau server memenuhi kebutuhan berikut:
- **PHP `8.3+`** (disarankan `8.3`–`8.5`) dengan ekstensi aktif: `pdo_mysql`, `gd`, `dom`, `mbstring`, `xml`, `zip`, `curl`, `fileinfo`, `openssl`
- **Composer `2.x`**
- **Node.js `20+`** & **npm**
- **MySQL `8.0+`** atau **MariaDB `10.6+`**
- **API Key Google Gemini** yang aktif (dari Google AI Studio) untuk fitur AI nyata

---

## 6. Environment Variables

Salin `.env.example` menjadi `.env`, lalu sesuaikan variabel berikut:

| Variabel | Wajib | Contoh Nilai (Lokal) | Keterangan |
| :--- | :---: | :--- | :--- |
| `APP_ENV` | Ya | `local` *(atau `production`)* | Mode lingkungan aplikasi |
| `APP_KEY` | Ya | *(hasil `php artisan key:generate`)* | Kunci enkripsi aplikasi & pepper HMAC |
| `APP_DEBUG` | Ya | `true` *(wajib `false` di production)* | Menampilkan detail error saat development |
| `APP_URL` | Ya | `http://127.0.0.1:8000` | URL dasar aplikasi |
| `DB_CONNECTION` | Ya | `mysql` | Driver basis data utama |
| `DB_HOST` / `DB_PORT` | Ya | `127.0.0.1` / `3306` | Alamat dan port server MySQL/MariaDB |
| `DB_DATABASE` | Ya | `sonex` | Nama database aplikasi (`sonex_test` untuk PHPUnit) |
| `DB_USERNAME` / `DB_PASSWORD` | Ya | `root` / *(sesuai lokal)* | Kredensial database |
| `SESSION_DRIVER` | Ya | `database` | Penyimpanan sesi Laravel |
| `SESSION_SECURE_COOKIE` | Ya | `false` *(wajib `true` di HTTPS)* | Flag `Secure` untuk cookie sesi & Trusted Device |
| `CACHE_STORE` | Ya | `database` | Backend cache & *atomic lock* lockout OTP |
| `GEMINI_API_KEY` | Ya | `<your_gemini_api_key>` | Kunci API asli Google AI Studio (tanpa *mock*; jangan pernah di-commit) |
| `GEMINI_MODEL` | Opsional | `gemini-3.5-flash-lite` | Model utama untuk *Function Calling* & analisis |
| `GEMINI_FALLBACK_MODEL` | Opsional | `gemini-3.1-flash-lite` | Model cadangan otomatis saat retry |
| `GEMINI_BASE_URL` | Opsional | `https://generativelanguage.googleapis.com/v1beta` | Endpoint dasar Google Gemini REST API |
| `GEMINI_TIMEOUT` | Opsional | `45` | Timeout HTTP ke Gemini API (detik) |
| `GEMINI_MAX_ITERATIONS` | Opsional | `6` | Batas iterasi loop *tool calling* agen |
| `MAIL_MAILER` | Ya | `log` *(atau `smtp`)* | Mode `log` untuk uji lokal; `smtp` untuk email nyata |
| `MAIL_HOST` / `MAIL_PORT` | Jika SMTP | `smtp.gmail.com` / `587` | Server & port SMTP |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | Jika SMTP | `<smtp_email>` / `<smtp_app_password>` | Kredensial SMTP (Gmail wajib 2FA + App Password; jangan pernah di-commit) |
| `MAIL_TIMEOUT` | Opsional | `10` | Timeout koneksi SMTP eksplisit (detik) |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | Ya | `billing@sonex.local` / `SONEX` | Identitas pengirim email & OTP |
| `SONEX_CLIENT_PORTAL_INVITATION_TTL_DAYS` | Opsional | `14` | Masa berlaku tautan undangan Portal Klien (hari) |
| `TRUSTED_PROXIES` | Jika proxy | `127.0.0.1,::1` | IP *reverse proxy* HTTPS (Nginx / Cloudflare Tunnel) |

<details>
<summary>Lihat contoh konfigurasi <code>.env</code> minimal untuk development lokal</summary>

```env
APP_NAME=SONEX
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
SESSION_SECURE_COOKIE=false
CACHE_STORE=database

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sonex
DB_USERNAME=root
DB_PASSWORD=

GEMINI_API_KEY=your_real_gemini_api_key_here
GEMINI_MODEL=gemini-3.5-flash-lite
GEMINI_FALLBACK_MODEL=gemini-3.1-flash-lite

MAIL_MAILER=log
MAIL_TIMEOUT=10
MAIL_FROM_ADDRESS="billing@sonex.local"
MAIL_FROM_NAME="SONEX"
```

> Saat menggunakan `MAIL_MAILER=log`, jalankan `php artisan pail -vv` di terminal terpisah (atau baca `storage/logs/laravel.log`) untuk melihat kode OTP 6 digit dan isi email yang terbit secara lokal.

</details>

---

## 7. Getting Started (Instalasi & Menjalankan Lokal)

### 1. Clone & Install Dependency

```bash
git clone https://github.com/Daniswara-Dev/SONEX.git
cd SONEX

composer install
npm install

cp .env.example .env
php artisan key:generate
```

### 2. Siapkan Database & Konfigurasi `.env`
Buat dua database MySQL kosong: `sonex` (untuk aplikasi) dan `sonex_test` (untuk automated test), lalu isi kredensial DB dan `GEMINI_API_KEY` di `.env`.

### 3. Migrasi, Seed Data Demo & Build Aset

```bash
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Aplikasi berjalan di `http://127.0.0.1:8000`.

### 4. Pengujian & Verifikasi Otomatis

```bash
# Seluruh PHPUnit Feature, Unit & Multi-Process Concurrency Tests (138 tests, 982 assertions)
php artisan test

# Seluruh Node.js Tests (Web Crypto E2EE, Split-Pane, Markdown Sanitizer, Format Rupiah, Copilot UX — 23 tests)
npm test

# Build aset produksi Vite
npm run build
```

> **Catatan Keamanan Deploy Publik:**
> - Arahkan `DocumentRoot` web server **ke folder `public/`** (bukan root proyek) dan pastikan `GET /.env` serta `GET /storage/app/private` mengembalikan `404` / `403`.
> - Gunakan `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, dan isi `TRUSTED_PROXIES` bila berada di belakang *reverse proxy* HTTPS.
> - `DatabaseSeeder` secara sengaja hanya mengisi data demo pada `APP_ENV=local` / `testing`; pada server publik, buat akun demo penjurian secara terpisah dengan kredensial khusus.

---

## 8. Usage Example (Contoh Alur Penggunaan End-to-End)

1. **Konfigurasi Pricing & Preset Profesi (`/settings/rate-card`):**
   Login dengan akun demo, buka **Pricing & Privasi**, pilih preset profesi (*Developer / Tech*, *Desainer & Kreator*, atau *Freelancer Umum*), lalu uji simulasi kalkulasi *fixed-price* di panel simulator.
2. **Audit Brief Awal (`/projects/intake`):**
   Tempel potongan chat brief klien atau unggah file PDF brief. Aktifkan **Auto-Masking PII**, klik audit AI, tinjau *Red Flags* serta daftar *deliverable* hasil ekstraksi, lalu simpan sebagai proyek baru.
3. **Deteksi Scope Creep & Live Agent Trace (`/projects/{id}/radar` atau `/chat`):**
   Pada proyek *"Landing Page UMKM — Kopi Nusantara"*, kirim atau uji permintaan di luar kesepakatan, misalnya:
   > *"Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok."*
   Klik **Analisis / Cek Scope AI**. Panel **Live Agent Trace** menampilkan agen memanggil `get_project_baseline()` → `calculate_addon_price()` (`HybridPricingEngine`) → `create_approval_task()`, lalu berhenti otomatis pada status **Menunggu Persetujuan**.
4. **Human-in-the-Loop di Approval Center (`/approvals`):**
   Buka detail antrean, pilih gaya bahasa email (**Profesional** / **Ramah-Santai** / **Tegas**), sesuaikan nominal *fixed-price* bila perlu, periksa **Live Preview PDF Invoice**, lalu klik **Approve & Execute**.
5. **Hasil Eksekusi Nyata & Diskusi dengan Solve (`/dashboard` & `/assistant`):**
   PDF Invoice tersimpan di *private storage* dan dapat diunduh di Portal Klien, email + lampiran PDF terkirim, **Pendapatan Terlindungi (*Protected Revenue*)** di Dashboard otomatis bertambah, dan freelancer dapat berdiskusi strategi lanjutan bersama **Solve** di menu **Asisten AI**.

---

## 9. Demo Credentials (Akun Uji Coba)

Seluruh data pada skenario demo menggunakan **data sintetis/fiktif**.

### Lingkungan Lokal (hasil `php artisan migrate:fresh --seed` pada `APP_ENV=local`)
- **URL Login:** `http://127.0.0.1:8000/login`
- **Nama Akun:** `Raka Pratama` (*Web Developer & UI Designer*)
- **Email Freelancer:** `demo@sonex.app`
- **Password:** `password`
- **Proyek Demo Tersedia (`DemoScenarioSeeder`):**
  - *Landing Page UMKM — Kopi Nusantara* — klien fiktif: `Budi Santoso (Kopi Nusantara)` (`budi.kopinusantara@example.com`), kontrak `Rp2.000.000`, maks. 2 revisi (terpakai 1), skor risiko `22/100` (*Aman*), tanpa dashboard admin.
  - *Kampanye 4 Video Reels — GlowSkin ID* — klien fiktif: `Nadia Putri (GlowSkin ID)` (`nadia.brand@example.com`), kontrak `Rp1.600.000`, skor risiko `78/100` (*Berisiko Tinggi*).

### Lingkungan Live Deployment (untuk *Smoke Test* Dewan Juri)
- **URL Aplikasi:** `[BELUM TERSEDIA — ISI URL LIVE DEPLOYMENT]` *(wajib aktif minimal hingga 19 Januari 2027)*
- **Email Demo Juri:** `[BELUM TERSEDIA — ISI EMAIL AKUN DEMO JURI]`
- **Password Demo Juri:** `[BELUM TERSEDIA — ISI PASSWORD AKUN DEMO JURI]`
- **Catatan Uji Portal Klien (`/c/{token}`):** Tautan portal klien dapat disalin langsung dari menu **Chat Klien** pada proyek aktif. Verifikasi OTP 6 digit menggunakan alamat `client_email` proyek terkait (dapat diubah sementara ke email penguji pada halaman Detail Proyek untuk menerima OTP nyata saat SMTP aktif).

---

## 10. Struktur Folder & Ringkasan Basis Data

<details>
<summary>Lihat Struktur Folder Proyek & Ringkasan Tabel MySQL</summary>

```text
SONEX/
├── app/
│   ├── DTOs/                                     BriefAuditResult, BriefParseResult
│   ├── Enums/                                    ActionStatus, ActionType, EmailTone, ProjectStatus, RiskLevel, ScopeItemStatus
│   ├── Http/Controllers/                         AuthController, InvoiceController, ChatAttachmentController, CopilotAttachmentController
│   ├── Livewire/
│   │   ├── Agent/                                CopilotAssistant (Solve), LiveAgentTrace
│   │   ├── Approvals/                            ApprovalCenter, ApprovalDetailModal
│   │   ├── Chat/                                 ProjectChatWorkspace, ClientChatPortal
│   │   ├── Dashboard/                            Overview
│   │   ├── Profile/                              RateCardSettings (Pricing & Privasi + Preset Profesi)
│   │   └── Projects/                             ProjectIndex, ProjectIntake, ProjectShow, ScopeCreepRadar
│   ├── Mail/                                     ClientNegotiationMail, ClientPortalInvitationMail, ClientPortalOtpMail
│   ├── Models/                                   User, Project, ScopeItem, AgentAction, AgentLog,
│   │                                             ChatMessage, CopilotConversation, CopilotMessage, ProjectClientOtp, ProjectClientDevice
│   └── Services/
│       ├── Agent/                                GeminiClient, AgentService, CopilotService, PiiMasker,
│       │                                         AgentTraceLogger, ToolRegistry & 7 Tools (5 safe, 2 privileged)
│       ├── Brief/                                BriefParserService (smalot/pdfparser) & BriefParseException
│       ├── Chat/                                 ClientPortalAuthService (OTP HMAC, lockout atomik, Trusted Device)
│       ├── Execution/                            ActionExecutionService, ApprovalPayload, EmailDraftRegenerator, ExecutionTrace
│       ├── Pricing/                              PricingProfile (termasuk Preset Profesi), HybridPricingEngine
│       └── Projects/                             ProjectDeletionService
├── config/                                       sonex.php, trustedproxy.php
├── database/                                     migrations/, seeders/ (DemoScenarioSeeder, ApprovalDemoSeeder)
├── resources/
│   ├── css/                                      app.css (Tailwind CSS v4 + gaya tipografi, split-pane & Markdown SONEX)
│   ├── js/                                       app.js, auth.js, e2ee.js, chat-split-pane.js, markdown.js, chat-ux.js, currency-input.js, client-portal-otp.js
│   └── views/                                    layouts/, auth/, livewire/, emails/, pdf/
└── tests/
    ├── Feature/                                  13 suite PHPUnit (HITL, Hybrid Pricing, E2EE, OTP Concurrency, Copilot, Security)
    ├── Unit/                                     4 suite PHPUnit (AuditBrief, CalculateAddonPrice, PiiMasker, SafeMarkdown)
    └── js/                                       5 suite Node.js (e2ee, chat-split-pane, markdown, currency-input, copilot-chat)
```

| Tabel | Peran Utama |
| :--- | :--- |
| `users` | Profil freelancer, `pricing_config` (JSON Hybrid Pricing & preset profesi), `hourly_rate` (kompatibilitas lama), `default_tone`, `auto_mask_pii`. |
| `projects` | Data proyek & audit brief, budget awal, `approved_addon_total`, kuota revisi, `risk_score`, `risk_level`, `red_flags`, token portal klien, & kunci publik E2EE. |
| `scope_items` | Daftar *deliverable* kesepakatan awal (`is_addon = false`) dan add-on disetujui (`is_addon = true`). |
| `agent_actions` | **Gerbang HITL:** pesan pemicu, analisis AI, snapshot kalkulasi harga, 3 draf email, nominal final, path PDF, dan status (`PENDING_APPROVAL` → `APPROVED` → `EXECUTED` / `REJECTED` / `FAILED`). |
| `agent_logs` | Jejak eksekusi agen (*Live Agent Trace*) per `run_id`, urutan langkah, durasi (ms), dan payload tersanitasi. |
| `chat_messages` | Pesan & lampiran terenkripsi E2EE (`ciphertext`, `iv`, `sender_role`, `reply_to_message_id`, `edited_at`, `deleted_for_everyone_at`, `hidden_for_*_at`, `attachment_*`, `read_by_*_at`) untuk Chat Klien & Portal Klien. |
| `copilot_conversations` | Sesi percakapan **Solve** (`title`, `is_pinned`, `last_message_at`, `project_id`) untuk daftar `Recents` dan `Pinned`. |
| `copilot_messages` | Riwayat pesan privat & lampiran multimodal (`conversation_id`, `role`, `content`, `attachment_*`, `tool_calls`) antara freelancer dan Asisten AI **Solve**. |
| `project_client_otps` | Tantangan kode OTP 6 digit ter-hash HMAC-SHA256, percobaan verifikasi, kedaluwarsa, dan status pakai. |
| `project_client_devices` | Perangkat klien terpercaya (*Trusted Device*), token hash, kunci publik E2EE perangkat, & masa berlaku 30 hari. |

</details>

---

## 11. License & Acknowledgments

### Lisensi
Proyek ini dilisensikan di bawah **MIT License** — lihat berkas [LICENSE](LICENSE) untuk ketentuan lengkapnya. Hak kekayaan intelektual atas karya **SONEX** sepenuhnya merupakan milik **Tim Sonion**.

### Pustaka & Layanan Pihak Ketiga (*Acknowledgments*)
Terima kasih kepada para pengelola ekosistem *open-source* dan layanan berikut yang digunakan dalam pengembangan SONEX:
- **Laravel Framework** & **Livewire** (MIT License) — fondasi *full-stack* web dan komponen reaktif.
- **Alpine.js**, **Tailwind CSS**, & **Vite** (MIT License) — antarmuka modern, utilitas desain, dan *asset bundling*.
- **barryvdh/laravel-dompdf** & **Dompdf** (MIT / LGPL-2.1) — penerbitan dokumen PDF Invoice *fixed-price*.
- **smalot/pdfparser** (LGPL-3.0) — ekstraksi teks dari file PDF brief/kontrak klien.
- **PHPUnit** (BSD-3-Clause) — kerangka pengujian otomatis backend.
- **Google Gemini API** — mesin penalaran *Agentic AI* & *Native Function Calling*.
- **Web Crypto API (W3C Standard)** — kriptografi browser `ECDH P-256`, `HKDF-SHA-256`, dan `AES-256-GCM` untuk Chat Klien E2EE.
- **Google Developer Group on Campus (GDGoC) IPB University** — penyelenggara **Tech League 2026**.

### Catatan Transparansi Penggunaan AI
Selain integrasi **Google Gemini API** sebagai mesin *Agentic AI* di dalam produk, **Tim Sonion** juga memanfaatkan alat bantu AI selama proses pengembangan untuk *brainstorming*, perancangan arsitektur, bantuan penulisan/refactoring kode, *debugging*, audit keamanan, dan penyusunan dokumentasi. Seluruh keputusan desain, verifikasi keamanan, pengujian, serta isi karya sepenuhnya ditinjau dan dipertanggungjawabkan oleh tim sesuai deklarasi pada Surat Pernyataan Orisinalitas Tech League 2026.
