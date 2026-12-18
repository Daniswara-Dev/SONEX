# temuan.md — Audit Keamanan SONEX (15 Desember 2026)

Laporan audit repo penuh dengan fokus keamanan. Dokumen ini ditujukan untuk manusia **dan** AI coding agent. Tidak ada kode yang diubah saat audit; file ini satu-satunya output.

- **Tanggal audit:** 15 Desember 2026
- **Commit saat diaudit:** `09d1d5a` (branch `main`, ada `package-lock.json` yang belum di-stage)
- **Cakupan:** seluruh `app/`, `routes/`, `config/`, `database/`, `resources/`, `tests/`, `bootstrap/`, `public/`, root `.htaccess`, dan `README.md`
- **Asumsi beban:** satu instance Laravel untuk demo kompetisi (laptop/STB), satu freelancer aktif per sesi, puluhan proyek, link portal klien dibagikan lewat WhatsApp. Bukan trafik publik besar, tetapi portal klien `/c/{token}` bisa diakses tanpa login sehingga dinilai lebih ketat.
- **Status keseluruhan:** 17/17 temuan `SELESAI` (3 Must fix, 10 Should fix, 4 Nice to have) pada branch `fix/security-audit-sec`.

---

## 0. Cara memakai dokumen ini (untuk AI agent)

1. **Baca seluruh file ini sebelum mengubah kode.** Temuan bernomor `SEC-01` sampai `SEC-17`; nomor tidak boleh diubah atau diurutkan ulang.
2. **Kerjakan berurutan:** Must fix → Should fix → Nice to have. Selesaikan satu temuan penuh (perbaikan + test regresi) sebelum pindah ke temuan berikutnya.
3. **Setiap perbaikan wajib punya test** yang gagal sebelum perbaikan dan lulus sesudahnya. Jalankan `php artisan test` sebelum menyatakan selesai.
4. **Jangan regresi guardrail** di `AGENTS.md` (blok Security Alert): HITL `PENDING_APPROVAL → APPROVED` di dalam transaksi + `lockForUpdate()`, tool privileged tidak pernah masuk `ToolRegistry`, otorisasi `user_id` pada `Project`/`AgentAction`, DomPDF `isRemoteEnabled => false`, view PDF/email tetap escaped.
5. **Setelah selesai,** ubah field `Status` temuan terkait menjadi `SELESAI` dan tambahkan satu baris di bagian "Log perbaikan" di bawah (tanggal, temuan, file utama, nama test).
6. **Jangan commit:** `.env`, file database, `storage/app/private/security/*`, atau kredensial apa pun.
7. **Kondisi awal mesin lokal saat audit:** MariaDB mati dan `APP_KEY` kosong. Test suite tidak bisa dijalankan sebelum SEC-01 diselesaikan dan database `sonex_test` aktif.

### Perintah verifikasi standar

```bash
cd ~/Projects/SONEX
php artisan key:generate        # hanya jika APP_KEY masih kosong
php artisan migrate:fresh --seed
npm run build                   # jika mengubah Blade/JS/CSS
php artisan test
```

---

## 1. Must fix

### SEC-01 — Aplikasi tidak bisa boot: `APP_KEY` kosong

- **Prioritas:** Must fix
- **File:** `.env` (baris `APP_KEY=`), `phpunit.xml`
- **Status:** `SELESAI`
- **Apa ini:** Laravel memakai `APP_KEY` untuk mengenkripsi cookie/session, menandatangani snapshot Livewire, dan data terenkripsi lain.
- **Masalah:** Nilai `APP_KEY` di `.env` kosong (panjang 0). Akibatnya `php artisan test` langsung gagal: **55 dari 73 test error**, `ExampleTest` berhenti dengan pesan `No application encryption key has been specified`. Ini bukan sekadar test merah — aplikasi tidak bisa membuka halaman apa pun.
- **Perbaikan:** jalankan `php artisan key:generate` di mesin lokal. Tidak ada perubahan kode. `.env` gitignored, jadi setiap mesin/agent harus membuat key sendiri.
- **Test penerimaan:** `php artisan test` minimal tidak lagi gagal karena `APP_KEY` (kegagalan tersisa hanya karena database mati).
- **Dampak jika dilewati:** seluruh aplikasi dan seluruh test suite tidak bisa dipakai.

### SEC-02 — Kunci E2EE bisa hilang permanen dan ruang chat mati total

- **Prioritas:** Must fix
- **File:** `resources/js/e2ee.js:256-282`, `:328-334`; `app/Livewire/Chat/ProjectChatWorkspace.php:105-124`
- **Status:** `SELESAI`
- **Apa ini:** Private key ECDH hanya disimpan di `localStorage` browser. Kunci ruang AES-256 dibungkus (wrap) per perangkat, lalu disimpan di database.
- **Masalah:** Jika freelancer membersihkan data situs atau membuka chat dari browser lain, dibuat key pair baru dan `freelancer_chat_public_key` **ditimpa**. Saat membuka kunci ruang yang tersimpan, dekripsi AEAD gagal. Karena `roomInitialized` tetap `true`, kode menolak membuat kunci ruang baru. Hasilnya `e2eeReady=false` selamanya: tombol kirim mati, semua pesan lama tampil `[Pesan dienkripsi dengan kunci sesi berbeda]`, dan klien juga tidak bisa membuat kunci baru karena `roomInitialized` masih `true`. Tidak ada jalur pemulihan di UI.
- **Perbaikan:** di `syncCryptoAndDecrypt()`, bila unwrap gagal dan tidak ada kunci lokal, perlakukan ruang sebagai belum terinisialisasi: buat kunci baru, tampilkan peringatan bahwa riwayat lama tidak bisa dibaca, lalu bungkus ulang untuk semua device aktif. Alternatif yang lebih eksplisit: tombol "Reset Ruang E2EE" di samping reset link portal.
- **Test penerimaan:** test JS/feature yang mensimulasikan `localStorage` kosong + `freelancer_encrypted_room_key` terisi + `roomInitialized=true`; setelah perbaikan state harus bisa membuat kunci baru (tidak macet).
- **Dampak jika dilewati:** satu kali bersih-bersih browser di tengah demo = riwayat chat hilang dan fitur andalan terlihat rusak.

### SEC-03 — Klaim "zero-knowledge" tidak ditegakkan: server menentukan public key lawan bicara

- **Prioritas:** Must fix
- **File:** `resources/js/e2ee.js:1-7`, `:303-314`; `app/Livewire/Chat/ClientChatPortal.php:158-188`
- **Status:** `SELESAI`
- **Apa ini:** Agar E2EE benar-benar end-to-end, public key tujuan pembungkusan kunci ruang harus terautentikasi.
- **Masalah:** Klien membungkus kunci ruang ke `$project->freelancer_chat_public_key`, dan nilai itu diberikan oleh server. Siapa pun yang dapat menulis database (admin, restore backup, bug SQL) dapat menggantinya dengan public key miliknya. Kunjungan klien berikutnya membungkus kunci ruang ke key penyerang, dan seluruh isi chat terbaca. Tidak ada fingerprint, pinning, atau verifikasi out-of-band. Private key juga disimpan polos di `localStorage`, sehingga satu XSS membaca seluruh riwayat. Header file menyebut "Zero-Knowledge", jadi klaim ini bisa diuji pihak luar.
- **Perbaikan:** simpan public key freelancer pertama yang dilihat per perangkat (trust-on-first-use), tampilkan fingerprint (hash pendek public key) di kedua UI, dan minta konfirmasi bila key berubah. Alternatif minimal: hapus klaim "zero-knowledge" dan dokumentasikan model ancaman yang benar (server dipercaya, kompromi DB = chat terbaca).
- **Test penerimaan:** unit test yang memastikan key berubah pada perangkat yang sama memicu peringatan/penolakan, bukan langsung dipakai.
- **Dampak jika dilewati:** privasi klien bergantung penuh pada server, padahal produk menjual sebaliknya.

---

## 2. Should fix

### SEC-04 — Kode OTP ditulis di subjek email

- **Prioritas:** Should fix
- **File:** `app/Mail/ClientPortalOtpMail.php:22`
- **Status:** `SELESAI`
- **Apa ini:** Subjek email OTP berbentuk `"[482910] Kode Verifikasi Portal Proyek — ..."`.
- **Masalah:** Subjek muncul di notifikasi lock-screen, preview inbox, dan log mail server/SMTP — jalur yang biasanya tidak dianggap rahasia. Pencuri yang melihat notifikasi ponsel cukup membaca kode (berlaku 10 menit) untuk mengikat perangkat sendiri.
- **Perbaikan:** hapus kode dari subjek; biarkan hanya di badan email.
- **Test penerimaan:** test yang memastikan `$mail->subject` tidak memuat kode OTP.
- **Dampak jika dilewati:** kode sekali pakai bocor lewat jalur yang tidak dianggap sensitif.

### SEC-05 — Polling mengirim seluruh riwayat chat setiap 2,5 detik

- **Prioritas:** Should fix
- **File:** `resources/views/livewire/chat/client-chat-portal.blade.php:104`, `resources/views/livewire/chat/project-chat-workspace.blade.php:103`, `syncE2eeState()` di `ClientChatPortal.php:349-389` dan `ProjectChatWorkspace.php:432-478`
- **Status:** `SELESAI`
- **Apa ini:** `wire:poll.2500ms` memanggil `pollRoom`, yang memuat **semua** `chat_messages` proyek lalu mengirim ulang seluruh snapshot Livewire termasuk `e2eeState`.
- **Masalah:** Biaya tumbuh linear dengan riwayat. 500 pesan terenkripsi (sekitar 1 KB masing-masing dalam base64) ≈ 0,5 MB per poll per tab, dua arah, tiap 2,5 detik. Dua tab terbuka menggandakan trafik.
- **Perbaikan:** kirim hanya pesan dengan `id > lastSeenId`; simpan `lastSeenId` sebagai properti komponen dan reset saat ganti proyek.
- **Test penerimaan:** test komponen yang memastikan `e2eeState['messages']` pada poll kedua hanya berisi pesan baru.
- **Dampak jika dilewati:** chat makin lambat seiring pemakaian dan CPU laptop demo naik terus.

### SEC-06 — Renderer Markdown sisi klien tidak punya test, padahal satu-satunya penahan XSS

- **Prioritas:** Should fix
- **File:** `resources/js/markdown.js`; dipakai `x-html` di `client-chat-portal.blade.php:191,198` dan `project-chat-workspace.blade.php:302,335`
- **Status:** `SELESAI`
- **Apa ini:** Pesan klien didekripsi di browser lalu dimasukkan ke `x-html` lewat `renderSafeMarkdown` (escape manual, bukan DOMPurify).
- **Masalah:** Ini permukaan stored XSS: klien mengetik Markdown jahat, kode berjalan di sesi freelancer yang bisa menekan Approve & Execute. Implementasi saat ini cukup hati-hati, tetapi `package.json` tidak punya script test dan tidak ada satu pun test JS.
- **Perbaikan:** tambahkan test JS (`node:test` atau Vitest) dengan payload wajib: `<img onerror>`, `[x](javascript:...)`, backtick tidak tertutup, `\u0000TOK0\u0000`, dan tabel dengan pipa di dalam sel. Alternatif jangka panjang: ganti dengan parser matang + sanitizer.
- **Test penerimaan:** test di atas lulus dan dijalankan di CI/lokal (`npm test`).
- **Dampak jika dilewati:** regresi sanitizer tidak tertangkap sampai ada yang mengeksploitasinya.

### SEC-07 — Login memuat script dari CDN

- **Prioritas:** Should fix
- **File:** `resources/js/auth.js:41`
- **Status:** `SELESAI`
- **Apa ini:** `import('https://cdn.jsdelivr.net/npm/motion@12.23.24/+esm')` untuk animasi halaman login/register.
- **Masalah:** Script pihak ketiga berjalan di halaman yang memuat form kata sandi. Isi `+esm` dapat berubah di sisi CDN dan tidak bisa dipasangi integrity hash pada dynamic import. Jika CDN disusupi, kredensial bisa dibaca; jika venue tanpa internet, animasi tidak jalan (fallback masih aman).
- **Perbaikan:** hapus import CDN dan andalkan `element.animate()` yang sudah ada, atau bundle `motion` lewat Vite.
- **Test penerimaan:** tidak ada request jaringan ke host selain domain aplikasi saat halaman login dimuat.
- **Dampak jika dilewati:** rantai pasok pihak ketiga ikut menentukan keamanan halaman login.

### SEC-08 — Cookie perangkat klien bisa terkirim tanpa flag `Secure`

- **Prioritas:** Should fix
- **File:** `app/Services/Chat/ClientPortalAuthService.php:169-179`, `bootstrap/app.php`
- **Status:** `SELESAI`
- **Apa ini:** Cookie `sonex_client_device_*` adalah token akses portal selama 30 hari.
- **Masalah:** Kode memakai `secure: request()->isSecure()`. Aplikasi tidak mengonfigurasi `trustProxies`, sehingga di belakang reverse proxy TLS Laravel melihat koneksi HTTP dan cookie dikirim tanpa `Secure` — token bisa ikut terkirim pada permintaan HTTP dan disadap.
- **Perbaikan:** paksa `secure: true` saat `app()->environment('production')`, atau daftarkan trusted proxies di `bootstrap/app.php`.
- **Test penerimaan:** test yang memastikan atribut `Secure` ada pada cookie perangkat di environment production.
- **Dampak jika dilewati:** token portal 30 hari dapat dicuri lewat downgrade ke HTTP.

### SEC-09 — `POST /register` tanpa rate limit

- **Prioritas:** Should fix
- **File:** `routes/web.php:31`
- **Status:** `SELESAI`
- **Apa ini:** Login dibatasi `throttle:6,1`, register tidak.
- **Masalah:** Akun bisa dibuat otomatis berulang. Setiap akun bisa memanggil audit brief dan Copilot (masing-masing 10–15 panggilan Gemini/menit) sehingga kuota/tagihan API bisa dibakar.
- **Perbaikan:** tambahkan `->middleware('throttle:6,1')` pada route register.
- **Test penerimaan:** test yang memastikan percobaan ke-7 dalam satu menit mendapat 429.
- **Dampak jika dilewati:** biaya Gemini terbuka untuk siapa pun yang menemukan URL demo.

### SEC-10 — Aksi berstatus `APPROVED` tidak bisa di-retry

- **Prioritas:** Should fix
- **File:** `app/Enums/ActionStatus.php:39-42`, `app/Services/Execution/ActionExecutionService.php:63-101`, `app/Livewire/Approvals/ApprovalDetailModal.php:104-108`
- **Status:** `SELESAI`
- **Apa ini:** Transaksi pertama menandai aksi `APPROVED`; PDF dan email dikirim setelah transaksi itu commit.
- **Masalah:** Jika proses mati di antara keduanya (OOM, worker dibunuh, deploy), status tertinggal `APPROVED`. `canBeExecuted()` hanya menerima `PENDING_APPROVAL` dan `FAILED`, dan modal hanya bisa diedit untuk dua status itu. Tidak ada tombol Retry maupun Reject; satu-satunya jalan adalah mengubah database manual.
- **Perbaikan:** izinkan `APPROVED` masuk `canBeExecuted()`. Retry aman karena `hasCompletedStep(..., $contentHash)` sudah mencegah email ganda.
- **Test penerimaan:** test yang menyetel aksi `APPROVED` lalu memanggil retry; harus lanjut ke `EXECUTED` tanpa email duplikat.
- **Dampak jika dilewati:** satu crash di waktu yang salah = invoice menggantung tanpa jalan keluar di UI.

### SEC-11 — Root `.htaccess` bergantung pada `mod_rewrite`; jika mati, `.env` dan `storage/` terbuka

- **Prioritas:** Should fix
- **File:** `.htaccess:1-13`, `README.md` (bagian deploy)
- **Status:** `SELESAI`
- **Apa ini:** `.htaccess` di root proyek menulis ulang semua request ke `public/`.
- **Masalah:** Jika `DocumentRoot` menunjuk root proyek dan `mod_rewrite`/`AllowOverride` dimatikan, seluruh file proyek bisa diunduh: `.env`, `storage/app/private/briefs/*.pdf`, `storage/app/private/invoices/*.pdf`. README hanya menyuruh mengatur `APP_ENV`/`APP_DEBUG`, tidak menyebut `DocumentRoot` wajib `public/`.
- **Perbaikan:** tulis eksplisit di README bahwa `DocumentRoot` wajib menunjuk `.../SONEX/public`; anggap `.htaccess` root hanya alat bantu pengembangan.
- **Test penerimaan:** checklist deploy di README + verifikasi manual `GET /.env` mengembalikan 404.
- **Dampak jika dilewati:** satu salah konfigurasi Apache = kunci API dan PDF invoice klien dapat diunduh publik.

### SEC-12 — `.env.example` masih `APP_DEBUG=true`

- **Prioritas:** Should fix
- **File:** `.env.example:6`
- **Status:** `SELESAI`
- **Apa ini:** Template env yang disalin saat instalasi.
- **Masalah:** `fix.md` #7 menandai ini selesai lewat dokumentasi, tetapi nilainya masih `true`. Siapa pun yang deploy dengan `cp .env.example .env` lalu lupa mengubah dua baris akan menampilkan stack trace, query SQL, dan path server saat error.
- **Perbaikan:** ubah menjadi `APP_DEBUG=false` dan `APP_ENV=production` di `.env.example`; dokumentasi cukup menjelaskan cara menyalakan debug lokal.
- **Test penerimaan:** `grep '^APP_DEBUG' .env.example` menghasilkan `false`.
- **Dampak jika dilewati:** satu langkah instalasi yang terlewat mengekspos detail internal.

### SEC-13 — Batas percobaan OTP dan akses portal setelah perangkat dicabut belum ada test-nya

- **Prioritas:** Should fix
- **File:** `tests/Feature/E2eeChatAndClientPortalTest.php`, `app/Models/ProjectClientOtp.php:34-40`
- **Status:** `SELESAI`
- **Apa ini:** OTP mati setelah 5 percobaan salah, dan perangkat yang dicabut harus kehilangan akses ke portal.
- **Masalah:** Test yang ada hanya menguji satu kode salah. Jika `attempts < 5` berubah menjadi `<= 5` atau filter `revoked_at` lupa dipasang, semua test tetap hijau. Ini pengaman utama portal tanpa login.
- **Perbaikan:** dua test: (a) 5 kode salah lalu kode benar tetap ditolak; (b) setelah `resetPortalLink`/`revokeClientDevice`, `GET /c/{token}` dengan cookie lama tidak lagi menampilkan hub.
- **Test penerimaan:** dua test di atas gagal pada kode saat ini bila guard sengaja dirusak.
- **Dampak jika dilewati:** brute force 6 digit dan akses perangkat lama bisa kembali tanpa alarm.

---

## 3. Nice to have

### SEC-14 — `Project::$fillable` memuat `user_id`, `chat_room_token`, `approved_addon_total`

- **Prioritas:** Nice to have
- **File:** `app/Models/Project.php:26-49`
- **Status:** `SELESAI`
- **Apa ini:** Kolom kepemilikan, token portal, dan total add-on ikut mass-assignable.
- **Masalah:** Saat ini semua penulisan memakai array eksplisit sehingga belum dieksploitasi. Satu `$project->update($request->validated())` di masa depan bisa memindahkan proyek ke user lain atau mencetak token portal baru dari input.
- **Perbaikan:** keluarkan tiga kolom itu dari `$fillable`.
- **Dampak jika dilewati:** bug otorisasi menunggu satu refactor.

### SEC-15 — Setiap langkah trace menambah satu query `MAX(step_order)`

- **Prioritas:** Nice to have
- **File:** `app/Services/Agent/AgentTraceLogger.php:97-99`, `app/Services/Execution/ExecutionTrace.php:25-28`
- **Status:** `SELESAI`
- **Apa ini:** Nomor urut langkah dihitung dengan query agregat per log.
- **Masalah:** Satu analisis scope creep menulis 6–10 langkah, jadi 6–10 query tambahan yang hasilnya selalu bertambah satu.
- **Perbaikan:** simpan counter di memori per `run_id` dalam satu request.
- **Dampak jika dilewati:** latensi kecil, bukan masalah untuk demo.

### SEC-16 — Duplikasi kecil yang bisa dihapus

- **Prioritas:** Nice to have
- **File:** `app/Services/Agent/PiiMasker.php:94-149`, `app/Services/Execution/ApprovalPayload.php:213-341`, `app/Services/Agent/Tools/GetWorkspaceSummaryTool.php`
- **Status:** `SELESAI`
- **Apa ini:** `unmaskArray()` dan `unmaskRecursive()` mengerjakan hal yang sama; `ApprovalPayload` menerima 5–6 nama key berbeda untuk data yang sama; tool workspace menduplikasi format Rupiah/rate card.
- **Masalah:** Toleransi key alternatif dari Fase 3 sudah tidak perlu karena payload sekarang selalu ditulis `CreateApprovalTaskTool`. Setiap varian adalah jalur yang harus dibaca dan diuji.
- **Perbaikan:** pertahankan satu nama key kanonik dan satu helper unmask; hapus sisanya (estimasi −90 baris).
- **Dampak jika dilewati:** lebih banyak kode untuk diuji saat demo.

### SEC-17 — Email klien dibocorkan sebagian sebelum verifikasi

- **Prioritas:** Nice to have
- **File:** `app/Services/Chat/ClientPortalAuthService.php:26-37`
- **Status:** `SELESAI`
- **Apa ini:** `maskEmailHint()` menampilkan `ra***i@gmail.com` di gerbang OTP.
- **Masalah:** Siapa pun yang memegang link `/c/{token}` (link sering diteruskan) melihat dua huruf awal, satu huruf akhir, dan domain email klien.
- **Perbaikan:** tampilkan hanya domain, atau tanpa petunjuk sama sekali.
- **Dampak jika dilewati:** kebocoran PII kecil ke penerima link yang salah.

---

## 4. Yang sudah benar dan tidak boleh diregresi

- Otorisasi `Project`/`AgentAction` memakai `user_id`; `ApprovalDetailModal::$actionId` dan `ClientChatPortal::$deviceId` tetap `#[Locked]`.
- Tool privileged (`generate_invoice_pdf`, `send_client_email`) diblokir `ToolRegistry` dan hanya jalan lewat `ActionExecutionService` di dalam transaksi + `lockForUpdate()`.
- Nominal add-on selalu dihitung `CalculateAddonPriceTool`; email tujuan selalu dari `projects.client_email`; OTP selalu dikirim ke email klien di database.
- DomPDF `isRemoteEnabled => false`; view PDF dan email tetap escaped (tidak ada `{!! !!}` mentah).
- `SafeMarkdown` (server) memakai `html_input => 'strip'` dan `allow_unsafe_links => false`; `markdown.js` (klien) meng-escape input sebelum parsing.
- Rate limit sudah ada untuk login, audit brief, scope creep, regenerasi email, dan Copilot.
- Token portal 48 hex karakter acak (`bin2hex(random_bytes(24))`), cookie perangkat menyimpan hash SHA-256, OTP disimpan sebagai hash bcrypt.
- `downloadForClient` memverifikasi token proyek, status `EXECUTED`, dan cookie perangkat terverifikasi sebelum mengirim PDF.

---

## 5. Log perbaikan

| Tanggal | Temuan | File utama | Test |
| --- | --- | --- | --- |
| 2026-12-17 | SEC-01 | `.env` (lokal, gitignored) | `ExampleTest::test_the_application_returns_a_successful_response` |
| 2026-12-17 | SEC-02 | `resources/js/e2ee.js`, `app/Livewire/Chat/ProjectChatWorkspace.php`, `app/Livewire/Chat/ClientChatPortal.php` | `tests/js/e2ee.test.mjs`, `SecurityAuditRegressionTest::test_sec02_reset_e2ee_room_keys_and_client_rewrap_clear_stale_wraps` |
| 2026-12-17 | SEC-03 | `resources/js/e2ee.js`, `resources/views/livewire/chat/*.blade.php`, `resources/views/layouts/client-portal.blade.php` | `tests/js/e2ee.test.mjs` (TOFU pinning & key-swap block) |
| 2026-12-17 | SEC-04 | `app/Mail/ClientPortalOtpMail.php` | `SecurityAuditRegressionTest::test_sec04_otp_email_subject_never_contains_otp_code` |
| 2026-12-17 | SEC-05 | `app/Livewire/Chat/ProjectChatWorkspace.php`, `app/Livewire/Chat/ClientChatPortal.php` | `SecurityAuditRegressionTest::test_sec05_chat_polling_only_transmits_new_delta_messages` |
| 2026-12-17 | SEC-06 | `resources/js/markdown.js`, `package.json`, `tests/js/markdown.test.mjs` | `npm test` (`tests/js/markdown.test.mjs`) |
| 2026-12-17 | SEC-07 | `resources/js/auth.js` | `SecurityAuditRegressionTest::test_sec07_auth_script_does_not_load_external_cdn_scripts` |
| 2026-12-17 | SEC-08 | `app/Services/Chat/ClientPortalAuthService.php`, `bootstrap/app.php` | `SecurityAuditRegressionTest::test_sec08_client_device_cookie_enforces_secure_flag_in_production` |
| 2026-12-17 | SEC-09 | `routes/web.php` | `SecurityAuditRegressionTest::test_sec09_register_endpoint_is_rate_limited_after_six_attempts` |
| 2026-12-17 | SEC-10 | `app/Enums/ActionStatus.php`, `app/Livewire/Approvals/ApprovalDetailModal.php`, `app/Livewire/Approvals/ApprovalCenter.php`, `app/Services/Execution/ActionExecutionService.php` | `SecurityAuditRegressionTest::test_sec10_stuck_approved_action_can_be_retried_to_executed_without_duplicate_email` |
| 2026-12-17 | SEC-11 | `README.md` | Checklist deploy `DocumentRoot` wajib `public/` & verifikasi `GET /.env` |
| 2026-12-17 | SEC-12 | `.env.example` | `SecurityAuditRegressionTest::test_sec12_env_example_defaults_to_safe_production_non_debug` |
| 2026-12-17 | SEC-13 | `tests/Feature/SecurityAuditRegressionTest.php` | `SecurityAuditRegressionTest::test_sec13_otp_locks_out_after_five_wrong_attempts_and_revoked_device_cannot_open_portal` |
| 2026-12-17 | SEC-14 | `app/Models/Project.php`, `app/Livewire/Projects/ProjectIntake.php`, `database/seeders/DemoScenarioSeeder.php` | `SecurityAuditRegressionTest::test_sec14_project_fillable_protects_ownership_token_and_addon_total` |
| 2026-12-17 | SEC-15 | `app/Services/Agent/AgentTraceLogger.php`, `app/Services/Execution/ExecutionTrace.php` | `SecurityAuditRegressionTest::test_sec15_trace_loggers_cache_step_order_in_memory_without_repeated_max_queries` |
| 2026-12-17 | SEC-16 | `app/Services/Agent/PiiMasker.php`, `app/Services/Agent/AgentService.php`, `app/Services/Agent/Tools/GetWorkspaceSummaryTool.php` | `PiiMaskerTest`, `CopilotAssistantTest` |
| 2026-12-17 | SEC-17 | `app/Services/Chat/ClientPortalAuthService.php` | `SecurityAuditRegressionTest::test_sec17_email_hint_never_exposes_local_part_characters` |

---

## 6. Catatan audit

- Test suite tidak dapat dijalankan saat audit (MariaDB mati dan `APP_KEY` kosong). Seluruh temuan berasal dari pembacaan kode, bukan dari hasil eksekusi.
- `npm run build` tidak dijalankan; tidak ada uji browser/E2E untuk `e2ee.js`.
- Panggilan Gemini dan SMTP asli tidak dilakukan.
- `vendor/` dan `composer.lock` tidak diaudit.
- `resources/js/chat-ux.js` hanya dibaca sekilas dan tidak menunjukkan masalah keamanan.
- `fix.md` (audit 12 Desember 2026) memuat 17 temuan lama yang seluruhnya sudah selesai; dokumen ini adalah audit baru dengan nomor sendiri (`SEC-*`) agar tidak bentrok.
