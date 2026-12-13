# fix.md — Hasil Audit SONEX (12 Desember 2026)

Hasil audit penuh repo (skill `ponytail-audit`, cakupan `ponytail-review` untuk kode Fase 2). Tidak ada kode yang diubah saat audit; laporan ini satu-satunya output. Nomor temuan dipakai sebagai referensi tetap — jangan dinomori ulang saat item selesai.

**What this repo does:** SONEX adalah back-office AI untuk freelancer: mengaudit brief/kontrak dengan Gemini, mendeteksi risiko, menyimpan baseline proyek, dan nanti menangani scope creep serta approval invoice/email. Saat ini Fase 1–2 jalan: auth, dashboard, CRUD proyek, audit dari paste/PDF, PII masking, dan trace agen.

Asumsi beban: satu server kecil untuk demo kompetisi dan beberapa freelancer, bukan trafik produksi besar. Audit membaca seluruh `app/`, `routes`, `config`, migrasi, seeder, view, dan test, termasuk kode Fase 2 (commit hingga `485c612`). `php artisan test` lulus **20/20** (121 assertion).

---

## Must fix

1. **[SELESAI ✅] Hasil audit lama bisa tersimpan dengan brief baru** (`app/Livewire/Projects/ProjectIntake.php:75-128`, `:159-165`, `:195`, `:245`)
   - **Status:** Diperbaiki dengan `resetAuditPreview()` di awal `auditWithAi()` + test regresi di `ProjectCrudAndAuditTest`.
   - **Apa ini:** `auditWithAi()` mengisi `audited`, `briefFilePath`, dan semua field preview; `saveProject()` hanya memeriksa `audited`.
   - **Masalah:** `audited` tidak pernah direset dan `briefFilePath` tidak dibersihkan saat pindah dari PDF ke paste. Audit PDF A, pindah ke paste, audit teks B yang sukses → proyek menyimpan `raw_brief` B tetapi `brief_file_path` A. Kalau audit kedua gagal, `audited` tetap `true`, jadi data audit lama tetap bisa disimpan dengan brief baru. Sudah direproduksi dengan test sementara: proyek berisi judul audit pertama dan teks brief kedua.
   - **Perbaikan:** Di awal `auditWithAi()`, set `$this->audited = false`, `$this->briefFilePath = null`, dan kosongkan field preview; di cabang paste pastikan path null; di cabang PDF set path setelah parse. Tambah test: audit sukses → ganti brief → audit gagal → simpan harus ditolak.
   - **Kalau dilewati:** Baseline proyek bisa berisi kontrak yang salah; risiko dan scope dari brief lama menempel ke brief baru.

2. **[SELESAI ✅] Tanggal "hari ini" memakai UTC, bukan WIB** (`config/app.php:68`, `app/Services/Agent/AgentService.php:114`)
   - **Status:** Diperbaiki ke `env('APP_TIMEZONE', 'Asia/Jakarta')` di `config/app.php`, `.env`, dan `.env.example`.
   - **Apa ini:** Aplikasi memakai `'timezone' => 'UTC'`; prompt AI memakai `now()->toDateString()` untuk menghitung deadline dari durasi.
   - **Masalah:** OS mesin ini `Asia/Jakarta` (`timedatectl`), tetapi Laravel tetap UTC. Antara 00:00–06:59 WIB, "hari ini" di prompt adalah kemarin; brief "14 hari sejak DP" menghasilkan deadline satu hari lebih awal.
   - **Perbaikan:** `'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta')` dan tambahkan `APP_TIMEZONE=Asia/Jakarta` ke `.env.example`. Tambah test dengan waktu dibekukan di 00:30 WIB.
   - **Kalau dilewati:** Deadline kontrak bisa meleset satu hari setiap pagi.

3. **[SELESAI ✅] PII bisa masuk ke `agent_logs` saat masking dimatikan** (`app/Services/Agent/AgentService.php:56-63`, `app/Services/Agent/Exceptions/GeminiApiException.php:36-38`)
   - **Status:** `auditBrief()` hanya mencatat kelas exception & status code tanpa pesan mentah; `analyzeScopeCreep()` menyamarkan pesan error via `PiiMasker` sebelum dicatat ke `agent_logs`.
   - **Apa ini:** Saat Gemini gagal, `AgentService` menulis `$exception->getMessage()` ke `agent_logs.detail`.
   - **Masalah:** `invalidJson()` menyertakan 300 karakter respons mentah. Kalau user mematikan Auto-Masking dan respons Gemini yang rusak memuat email/telepon klien, data itu tersimpan di log. Sudah direproduksi dengan test sementara: email klien muncul di `agent_logs.detail`.
   - **Perbaikan:** Jangan log isi pesan; log kelas exception dan status saja. Kalau perlu cuplikan, masking dulu dengan `PiiMasker`. Tambah test untuk `maskPii=false`.
   - **Kalau dilewati:** Klaim privasi tidak benar; data klien bisa muncul di trace dan backup DB.

## Should fix

4. **[SELESAI ✅] Tidak ada rate limit di login dan audit AI** (`routes/web.php:19`, `app/Http/Controllers/AuthController.php:20-36`, `app/Livewire/Projects/ProjectIntake.php:73`)
   - **Status:** `throttle:6,1` di route `POST /login`; `RateLimiter` 10 audit/menit per user di `auditWithAi()`; test regresi di `Phase1FoundationTest` & `ProjectCrudAndAuditTest`.
   - **Apa ini:** `POST /login` dan aksi `auditWithAi` bisa dipanggil tanpa batas.
   - **Masalah:** Password bisa dicoba tanpa henti; user yang login bisa memanggil audit berulang untuk menghabiskan kuota/tagihan Gemini (1–2 panggilan per audit).
   - **Perbaikan:** `->middleware('throttle:6,1')` pada route login; `RateLimiter` per user (misalnya 10 audit/menit) di dalam `auditWithAi`.
   - **Kalau dilewati:** Akun bisa di-brute force dan biaya API membengkak saat demo publik.

5. **[SELESAI ✅] Skor risiko bisa bertentangan dengan red flag** (`app/Services/Agent/Tools/AuditBriefRisksTool.php:12-16`, `:137-144`, `app/Enums/RiskLevel.php:11-18`)
   - **Status:** Skor akhir `max($provided, deriveScore)`; bobot `high` dinaikkan ke 35 sehingga satu flag high minimal WARNING; prompt Gemini & test disamakan.
   - **Apa ini:** `risk_score` dari AI dipakai apa adanya; skor turunan dari red flag hanya dipakai kalau AI tidak memberi angka. Bobot `high=30`, batas warning `35`.
   - **Masalah:** AI bisa mengembalikan `risk_score: 10` bersama red flag `high` → badge "Aman". Bahkan tanpa AI, satu red flag high hanya bernilai 30, jadi tetap "Aman". Contoh: brief dengan "revisi tanpa batas" saja tampil hijau.
   - **Perbaikan:** Pakai `max($provided, $this->deriveScore($redFlags))`, dan pastikan minimal satu high flag → minimal `WARNING` (turunkan batas warning ke 30 atau naikkan skor high). Samakan teks UI dan prompt.
   - **Kalau dilewati:** Pengguna bisa mengabaikan klausul berbahaya karena badge hijau.

6. **[SELESAI ✅] Baseline terakhir bisa dihapus dari halaman detail** (`app/Livewire/Projects/ProjectShow.php:148-157`; aturan min 1 ada di `ProjectIntake.php:176`)
   - **Status:** `deleteScopeItem()` menolak jika baseline tersisa 1, pesan tampil via error `scopeDelete`; test regresi ditambahkan.
   - **Apa ini:** Intake mewajibkan minimal satu scope item baseline; halaman detail tidak.
   - **Masalah:** Hapus item terakhir → proyek punya nol baseline; Scope Creep Radar Fase 3 tidak punya pembanding, padahal UI bilang "tambah minimal satu".
   - **Perbaikan:** Di `deleteScopeItem`, tolak kalau `baselineScopeItems()->count() <= 1` dan tampilkan pesan. Tambah test.
   - **Kalau dilewati:** Proyek bisa masuk Fase 3 dalam keadaan tidak bisa dianalisis.

7. **[SELESAI ✅] Akun demo dan `APP_DEBUG=true` ikut ke setiap environment** (`database/seeders/DatabaseSeeder.php:14-16`, `database/seeders/DemoScenarioSeeder.php:19-29`, `.env.example:2-4`, `README.md:247-258`)
   - **Status:** `DatabaseSeeder` hanya jalan di `local`/`testing`; catatan deploy ditambahkan di `.env.example` & README; test memastikan seeder dilewati di `production`.
   - **Apa ini:** `DatabaseSeeder` selalu memanggil `DemoScenarioSeeder`; README menyuruh `migrate:fresh --seed`; `.env.example` memakai `APP_ENV=local`, `APP_DEBUG=true`.
   - **Masalah:** Kalau demo ditaruh di URL publik dengan langkah README, siapa pun bisa login `demo@sonex.app/password`; error 500 menampilkan stack trace dan detail environment. Di Fase 4 akun itu bisa menyetujui invoice/kirim email.
   - **Perbaikan:** Jalankan `DemoScenarioSeeder` hanya di `local`/`testing`, atau lewat `--class`; untuk deploy set `APP_ENV=production`, `APP_DEBUG=false`, dan buat akun admin terpisah.
   - **Kalau dilewati:** Data klien dan aksi eksternal terbuka untuk publik.

8. **[SELESAI ✅] Teks PDF tidak dibatasi, teks paste dibatasi 30.000 karakter** (`app/Livewire/Projects/ProjectIntake.php:78-103`, `app/Services/Brief/BriefParserService.php:32-50`)
   - **Status:** `BriefParserService::extractText()` memotong teks ke 30.000 karakter; test dengan PDF panjang memastikan `raw_brief` tersimpan tepat 30.000 karakter.
   - **Apa ini:** Cabang paste memvalidasi `max:30000`; cabang PDF mengambil seluruh teks dan langsung mengirimnya ke Gemini.
   - **Masalah:** PDF 10 MB yang penuh teks bisa menghasilkan teks beberapa MB; satu request bisa melewati batas input model, memakan biaya besar, dan menahan worker PHP.
   - **Perbaikan:** Potong `$parsed->text` ke 30.000 karakter (atau tolak dengan pesan) sebelum audit, sama seperti paste. Simpan teks yang dipotong.
   - **Kalau dilewati:** Satu upload bisa menggagalkan audit atau menghabiskan kuota.

9. **[SELESAI ✅] Jalur retry Gemini tidak punya test** (`app/Services/Agent/GeminiClient.php:66-98`; test yang ada hanya sukses dan HTTP 400)
   - **Status:** `GeminiClientRetryTest` menguji 503 → 200 (2 request) dan 429 ×3 → `GeminiApiException`.
   - **Apa ini:** Client mengulang 429/500/503 sampai 3 kali, lalu memberi jeda.
   - **Masalah:** Tidak ada test yang memastikan 503 lalu 200 benar-benar diulang, atau 429 tiga kali berhenti dengan exception. Regresi di sini hanya muncul saat Gemini sedang sibuk.
   - **Perbaikan:** Satu test `Http::fakeSequence`: 503 → 200 (2 request), dan 429 ×3 → exception; tambah kasus `ConnectionException` kalau mudah.
   - **Kalau dilewati:** Audit bisa gagal tepat saat demo ketika API sedang rate-limited.

10. **[SELESAI ✅] `phpunit.xml` hanya mengambil password DB dari `.env`** (`phpunit.xml:26-30`)
    - **Status:** `DB_HOST`, `DB_PORT`, `DB_USERNAME` dihapus dari `<php>`; tersisa `DB_CONNECTION=mysql` + `DB_DATABASE=sonex_test`, sisanya dari `.env`/`.env.testing`.
    - **Apa ini:** `DB_HOST`, `DB_PORT`, dan `DB_USERNAME=root` masih hardcoded; `DB_PASSWORD` sudah dihapus.
    - **Masalah:** Rekan tim yang memakai user MySQL bukan root (atau host/port lain) menjalankan `php artisan test` dan tetap konek sebagai root; test gagal atau menyentuh DB yang salah. AGENTS bilang kredensial diambil dari `.env`, jadi file dan dokumentasi tidak sinkron.
    - **Perbaikan:** Hapus `DB_HOST`, `DB_PORT`, `DB_USERNAME` dari `<php>`; sisakan `DB_CONNECTION=mysql` dan `DB_DATABASE=sonex_test` agar data dev aman, lalu biarkan sisanya dari `.env`/`.env.testing`.
    - **Kalau dilewati:** Test hanya jalan di laptopmu, bukan di laptop tiga rekan tim.

## Nice to have

11. **[SELESAI ✅] Simulasi rate card hardcode multiplier 1.25** (`app/Livewire/Profile/RateCardSettings.php:49`, `config/sonex.php:18-22`)
    - **Status:** Estimasi memakai `config('sonex.pricing.complexity_multipliers.medium', 1.25)`; label UI ikut config; test dengan multiplier 1.3.
    - **Apa ini:** `getSampleAddonEstimateProperty` memakai `4 * 1.25`; config punya `complexity_multipliers.medium = 1.25`.
    - **Masalah:** Ubah config ke 1.3, preview UI tetap 1.25; kalkulator Fase 3 akan memakai 1.3. Dua angka berbeda untuk aturan yang sama.
    - **Perbaikan:** `config('sonex.pricing.complexity_multipliers.medium', 1.25)`.
    - **Kalau dilewati:** Estimasi yang dilihat user tidak cocok dengan invoice.

12. **[SELESAI ✅] Pesan error parser PDF mentah ditampilkan ke user** (`app/Services/Brief/BriefParserService.php:37-41`; `BriefParseException.php:9-12` tidak dipakai)
    - **Status:** Exception asli di-`report()` lalu dilempar `BriefParseException::unreadablePdf()`; test memastikan pesan generik.
    - **Apa ini:** Semua exception parser dibungkus jadi pesan yang ditampilkan di `auditError`.
    - **Masalah:** Pesan parser bisa memuat path internal atau detail teknis; `BriefParseException::unreadablePdf()` sudah ada tetapi tidak pernah dipakai.
    - **Perbaikan:** `report($exception); throw BriefParseException::unreadablePdf();`.
    - **Kalau dilewati:** Info internal bocor sedikit dan pesan ke user membingungkan.

13. **[SELESAI ✅] File PDF tertinggal saat audit gagal atau draft ditinggalkan** (`app/Services/Brief/BriefParserService.php:21-27`, `app/Livewire/Projects/ProjectIntake.php:88`)
    - **Status:** File dihapus saat parse gagal, audit Gemini gagal, atau audit diulang (`discardBriefFile()`). Belum ada fitur hapus proyek, jadi cleanup saat proyek dihapus tidak relevan.
    - **Apa ini:** File disimpan sebelum parsing dan sebelum panggilan Gemini; tidak ada pembersihan.
    - **Masalah:** Setiap audit gagal/retry meninggalkan file baru; proyek yang dihapus juga tidak menghapus PDF-nya. Storage tumbuh tanpa pemilik.
    - **Perbaikan:** Parse dulu dari file temporary upload; simpan ke disk hanya setelah audit sukses dan proyek disimpan. Atau hapus file di cabang gagal.
    - **Kalau dilewati:** Storage `briefs/` penuh file yatim.

14. **[SELESAI ✅] Sekitar 280 baris kode mati** (`resources/views/welcome.blade.php:1-223`, `tests/Unit/ExampleTest.php`, `app/Services/Agent/GeminiClient.php:107-116`, `app/DTOs/*.php`)
    - **Status:** `welcome.blade.php`, `ExampleTest.php`, `GeminiClient::generateJson()`, dan dua `toArray()` DTO dihapus; method Fase 3/4 tetap.
    - **Apa ini:** `welcome.blade.php` tidak punya route; `tests/Unit/ExampleTest.php` hanya `assertTrue(true)`; `generateJson()` dan dua `toArray()` tidak dipanggil.
    - **Masalah:** Kode mati tetap harus dibaca dan dirawat; halaman welcome adalah sisa scaffold Laravel.
    - **Perbaikan:** Hapus. Pertahankan method Fase 3/4 yang sudah direncanakan (`approvedActions`, `agentLogs`, `ActionStatus::canBe...`).
    - **Kalau dilewati:** Tidak ada yang rusak; repo hanya lebih besar dari perlu.

15. **[SELESAI ✅] Dokumen repo bertentangan dengan kode** (`README.md:272`, `CLAUDE.md:39-44`)
    - **Status:** README sudah mencentang Fase 2; `CLAUDE.md` diganti satu baris penunjuk ke `AGENTS.md`.
    - **Apa ini:** README masih mencentang kosong Fase 2, padahal sudah selesai; `CLAUDE.md` menyuruh agent menjalankan `composer require laravel/boost --dev` dan `boost:install`.
    - **Masalah:** Juri/rekan tim bisa mengira Fase 2 belum jalan; agent yang mengikuti `CLAUDE.md` menambah dependency dan mengubah repo sebelum mengerjakan tugas, bertentangan dengan AGENTS global.
    - **Perbaikan:** Centang Fase 2 di README; hapus `CLAUDE.md` atau ganti dengan satu baris yang menunjuk ke `AGENTS.md`.
    - **Kalau dilewati:** Dokumentasi menyesatkan dan agent bisa memasang paket yang tidak dibutuhkan.

---

## Temuan Uji Live (12 Des 2026)

16. **[SELESAI ✅] Email klien bisa dihalusinasikan saat Auto-Masking PII aktif** (`app/Services/Agent/AgentService.php`, `app/Services/Agent/PiiMasker.php`)
    - **Status:** Prompt mewajibkan token `[EMAIL_1]` dikembalikan apa adanya; `PiiMasker::tokensByType('EMAIL')` + `AgentService::reconcileMaskedClientEmail()` memulihkan email asli jika brief memuat 1 email dan model mengarang domain baru, atau mengosongkannya bila multi-email & ambigu. Test regresi ditambahkan di `ProjectCrudAndAuditTest`.
    - **Apa ini:** Saat masking aktif, email diganti `[EMAIL_1]` sebelum dikirim ke Gemini. Pada uji-02, brief berisi `rani@larasatiwedding.id` tetapi preview menampilkan `rani@larasatiwedding.com`.
    - **Masalah:** `agent_logs` mencatat `EMAIL:1`, jadi email asli memang tidak terkirim. Model mengembalikan alamat karangan (bukan token), sehingga `unmask` tidak bisa memulihkan domain yang benar. Privasi aman, akurasi tidak. Email ini dipakai untuk invoice & email negosiasi Fase 4.
    - **Perbaikan:** Kalau masking aktif dan teks asli punya tepat satu email, pakai email asli dari `tokenMap` ketika nilai model bukan hasil unmask token. Alternatif: prompt mewajibkan mengembalikan token apa adanya, lalu validasi. Tambah test.
    - **Kalau dilewati:** Invoice atau email negosiasi bisa dikirim ke alamat yang salah.

17. **[SELESAI ✅] Permintaan "nanti" berharga belum jelas tidak dijadikan red flag** (`app/Services/Agent/AgentService.php`)
    - **Status:** Aturan prompt eksplisit ditambahkan untuk mengecualikan future work tentatif dari `scope_items` dan menandainya sebagai red flag `UNPRICED_FUTURE_SCOPE` (minimal `medium`, dengan contoh konkret). Test regresi ditambahkan di `ProjectCrudAndAuditTest`.
    - **Apa ini:** Uji-01 (dashboard admin + payment gateway + 10 artikel blog) dan uji-02 (20 konten TikTok sebulan) sama-sama tidak muncul sebagai red flag, padahal harganya belum disepakati.
    - **Masalah:** Baseline tetap benar (item tidak bocor ke `scope_items`), tetapi risiko future work/add-on tanpa harga jadi tidak terlihat pengguna.
    - **Perbaikan:** Tambah aturan prompt eksplisit: permintaan lanjutan/pekerjaan "nanti" tanpa harga = red flag minimal medium; sertakan contoh. Tambah test payload.
    - **Kalau dilewati:** Freelancer melewatkan potensi scope creep saat negosiasi awal.

---

**Verdict:** Seluruh temuan **#1–#17** sudah diselesaikan beserta test regresinya (termasuk rate limit paritas di Scope Creep Radar & regenerasi email, `#[Locked]` pada state internal `ProjectIntake`, keterkaitan `agent_logs` audit ke proyek, dan sanitasi PII error log eksekusi). Fokus berikutnya: uji E2E live dengan `GEMINI_API_KEY` dan SMTP asli, lalu load test ringan sebelum demo publik.

**Lean:** -~280 lines, -0 dependencies possible.

**Not checked:** Tidak menjalankan panggilan Gemini asli, `npm run build`, browser E2E, atau load test; `vendor/` dan `composer.lock` tidak diaudit. Tiga item kecil yang disisihkan: test alur auth, keterkaitan `agent_logs` audit ke proyek, dan query pending count ganda di layout/dashboard.

**Catatan alat:** Skill `task-observer` di `~/.config/opencode/skills/task-observer/` hanya punya `SKILL.md`; folder `references/` tidak ada. Protokol observasi/log-nya tidak bisa dijalankan. Install ulang bundle lengkapnya dari repo asal skill.
