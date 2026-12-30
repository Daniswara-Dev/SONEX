# DESIGN.md — Panduan Sistem Desain & Motion SONEX

Dokumen ini adalah acuan visual dan interaksi kanonik untuk seluruh halaman **SONEX**. Semua anggota tim maupun AI coding agent yang mendesain atau merombak halaman UI wajib mengikuti sistem ini agar tampilan konsisten dari halaman Login hingga Dashboard dan modul lainnya.

---

## 1. Identitas Visual: *Warm Space Neo-Brutalist*

- **Karakter:** Hangat, bersih, tegas, ramah Gen Z, tetapi tetap kredibel sebagai back-office bisnis & finansial.
- **Sumber Referensi Kanonik di Repo:**
  - Halaman Auth (asal gaya visual): `resources/css/auth.css`
  - Token & utilitas Neo-Brutalist global: `resources/css/app.css`
  - Shell & Sidebar Rail: `resources/views/layouts/app.blade.php` + `resources/js/sidebar-motion.js`
  - Halaman Dashboard (acuan utama): `resources/views/livewire/dashboard/overview.blade.php` + `resources/js/dashboard-motion.js`

---

## 2. Palet Warna & Token CSS

Seluruh warna didefinisikan sebagai variabel di `:root` pada `resources/css/app.css`:

| Peran | Token / Hex | Penggunaan |
|---|---|---|
| **Canvas Utama** | `--sonex-cream` `#FFFBF4` | Latar halaman utama, header sticky, footer, blok konten dalam kartu |
| **Permukaan Kartu** | `--sonex-white` `#FFFFFF` | Permukaan kartu utama, sidebar rail, modal, input aktif |
| **Tinta Utama & Border** | `--sonex-ink` `#1C1B1B` | Teks utama, seluruh border tebal (`2px`), hard offset shadow, tombol primer gelap |
| **Teks Sekunder** | `#4D4844` | Label tombol sekunder, isi daftar, sub-info |
| **Teks Muted** | `--sonex-muted` `#77716C` | Subjudul, metadata tanggal, label kecil uppercase |
| **Aksen Kuning** | `--sonex-yellow` `#FFD56C` / tint `#FFF5D6` | Logo badge, status waspada, highlight filter aktif, latar hover lembut |
| **Aksen Teal** | `--sonex-teal` `#60B2AB` / teks `#256D67` / tint `#E5F4F2` | Status aman, pendapatan terlindungi, chat baru, status Solve AI siap |
| **Aksen Coral** | `--sonex-coral` `#FF7E67` / teks `#C93A2B` / tint `#FFE8E3` | CTA utama (`+ Audit Brief Baru`), risiko tinggi, antrean HITL menunggu |

**Aturan kontras:**
- Di atas `#FFD56C`, `#60B2AB`, dan `#FF7E67`, selalu gunakan teks tinta gelap **`#1C1B1B`** (bukan putih) agar kontras tajam.
- Di atas `#1C1B1B`, gunakan teks `#FFFBF4` dan aksen ikon/angka `#FFD56C`.

---

## 3. Tipografi & Angka

- **Font Utama:** `Plus Jakarta Sans` (`--font-sans`).
- **Font Monospace:** `JetBrains Mono` (`--font-mono`) untuk kode, trace agen, dan metadata teknis.
- **Hierarki Ukuran:**
  - Hero / sapaan halaman: `text-2xl sm:text-3xl font-black tracking-tight text-[#1C1B1B]`
  - Judul seksi: `text-lg font-black tracking-tight text-[#1C1B1B]`
  - Nilai KPI / nominal utama: `text-2xl font-black tracking-tight tabular-nums`
  - Label kategori kecil: `text-[10px]` / `text-xs font-extrabold tracking-wide uppercase text-[#77716C]`
- **Aturan Wajib Nominal:** Semua angka Rupiah, persentase, kuota revisi, dan badge hitungan wajib memakai class **`tabular-nums`** dan diformat via `Project::formatRupiah()` di backend (jangan memakai `Number::currency()`).

---

## 4. Permukaan, Border, Radius & Hard Offset Shadow

SONEX memakai bayangan tegas tanpa blur (*hard offset ink shadow*) dengan garis tepi hitam `#1C1B1B`:

| Utilitas CSS (`resources/css/app.css`) | Spesifikasi | Pemakaian |
|---|---|---|
| `.neo-card` | `border: 2px solid #1C1B1B`, `bg: #FFFFFF`, `box-shadow: 4px 4px 0 #1C1B1B` | Kartu statis, modal, panel |
| `.neo-motion-card` | Sama seperti `.neo-card` **tanpa** transisi CSS `transform`/`box-shadow` | Kartu yang dianimasikan oleh GSAP (anti-konflik CSS vs GSAP) |
| `.neo-card-sm` | `border: 2px solid #1C1B1B`, `box-shadow: 3px 3px 0 #1C1B1B` | Strip ringkasan total, banner info/peringatan |
| `.neo-card-interactive` | `.neo-card` + hover CSS `translate(-3px, -3px)` & shadow `7px 7px 0` | Kartu interaktif di halaman tanpa modul GSAP |
| `.neo-btn` | `border: 2px solid #1C1B1B`, `box-shadow: 3px 3px 0 #1C1B1B`, press `3px 3px` | Tombol aksi, tab filter, chip link |
| `.neo-rail` | `border: 2px solid #1C1B1B`, `box-shadow: 2px 3px 0 #1C1B1B` | Floating icon-rail sidebar kiri |

- **Radius:** `rounded-3xl` untuk kartu utama & sidebar; `rounded-2xl` untuk blok internal, tombol besar, dan baris daftar; `rounded-xl` untuk tombol kecil, tab filter, dan kotak ikon; `rounded-lg` untuk badge kecil.
- **Latar & Elemen Luar Angkasa:**
  - Pola titik kosmik `.sonex-space-bg` (`radial-gradient` 26px) boleh dipakai sebagai pembungkus halaman beranda/ringkasan.
  - Elemen dekorasi `.sonex-space-item` (bintang `✦`, Saturnus, planet `:)` teal, roket, golden record) wajib `aria-hidden="true"`, `pointer-events-none`, `-z-10`, dan `hidden sm:block` agar tidak menghalangi interaksi di layar kecil. Jangan menaruh dekorasi di dalam tabel data padat, form panjang, atau area ruang chat E2EE.

---

## 5. Layout Shell, Sidebar & Panel Solve

### Sidebar Kiri (*Floating Icon Rail*)
- Default desktop (`>= 1024px`): ramping **`70px`**, dapat diperluas ke **`240px`** dan status disimpan di `localStorage` (`sonex_sidebar_expanded`).
- **Aturan Anti-Lompat (*Zero-Jump Rail*):**
  - Header logo, setiap item navigasi, tombol `>>`, status Solve AI, dan avatar profil wajib memakai padding kiri tetap `px-[11px]` dan slot ikon kiri tetap (`w-10` / `w-11` `shrink-0`).
  - Seluruh teks label wajib dibungkus `[data-sidebar-label]` dengan `min-w-0 flex-1 overflow-hidden whitespace-nowrap` (tanpa padding horizontal langsung pada wrapper luarnya agar saat mengecil lebarnya tepat `0px`).
  - Pre-paint state diset dari `<script>` di `<head>` (`html[data-sidebar-expanded="1"]`) agar tidak ada kedip lebar saat refresh.

### Panel Kanan Asisten Solve
- Cukup **satu** tombol pemicu mengambang **`✦ Tanya Solve`** di pojok kanan bawah (`fixed right-6 bottom-6`); jangan menduplikasi tombol Solve di header atas.
- Panel drawer wajib `x-cloak` dan memulai dalam keadaan tertutup penuh (`solveDrawerReady: false` saat frame 0) agar tidak pernah muncul sekilas lalu menutup sendiri saat refresh.

---

## 6. Standar Animasi & Motion (GSAP)

SONEX memakai **GSAP (`gsap` v3.15+)** sebagai mesin animasi utama dengan mengacu pada **8 Official GSAP Skills** (`gsap-core`, `gsap-timeline`, `gsap-scrolltrigger`, `gsap-plugins`, `gsap-performance`, `gsap-frameworks`, `gsap-utils`, `gsap-react`).

### Prinsip Timing & Karakter
- **Snappy, halus, tidak menghambat interaksi:**
  - *Above-the-fold entrance* seluruh halaman selesai dalam **`~0.65–0.75 detik`** (`duration: 0.36–0.46s`, `stagger: 0.045–0.055s`, `ease: "power3.out"`).
  - Hover & *micro-interaction* memakai `gsap.quickTo()` dengan durasi **`0.18–0.24 detik`** (`power3.out` / `back.out(1.6)`).
  - Sidebar expand/collapse: **`0.34s` buka (`power3.out`) / `0.28s` tutup (`power3.inOut`)**.
- **Pemilihan Plugin Secara Selektif (sesuai kebutuhan UI, bukan dipaksa):**
  - **GSAP Timeline:** orkestrasi urutan masuk halaman dengan `addLabel()` + *position parameter*.
  - **`SplitText`:** hanya untuk judul sapaan/hero singkat (`type: "words"`, `mask: "words"`, `aria: "auto"`), lalu panggil `split.revert()` pada `onComplete` agar DOM kembali bersih.
  - **`ScrollTrigger` / `ScrollTrigger.batch()`:** hanya untuk bagian yang memang berada di bawah layar (*below-the-fold*), dengan `once: true`. Jika pada monitor tinggi elemen sudah masuk viewport awal, masukkan rapi ke akhir timeline agar urutannya tetap top-to-bottom.
  - **`Flip`:** untuk perpindahan layout/filter (contoh pada filter Daftar Proyek: Tahap 1 *exit* kartu keluar `0.26s` → Tahap 2 `Flip.from()` `0.44s` untuk menggeser kartu bertahan ke kolom baru + *enter* kartu masuk).
  - **`gsap.quickTo()`:** untuk hover kartu, reaksi ikon/ring mengikuti kursor (dengan `getBoundingClientRect()` di-cache pada `pointerenter` agar nol *layout thrashing*), serta hover baris daftar & item sidebar.

### Guardrail Teknis GSAP + Livewire 4 (WAJIB DIPATUHI)
1. **Jangan taruh flag pre-paint di root elemen Livewire:** Simpan flag seperti `data-dashboard-ready="true"` pada `document.documentElement` (`<html>`), karena Livewire morph akan menghapus atribut dinamis pada root komponen dan bisa membuat seluruh halaman menghilang.
2. **Lindungi elemen dekorasi GSAP dari Livewire morph:** Elemen yang dikontrol penuh oleh GSAP di dalam komponen Livewire (seperti sliding active pill `[data-gsap-filter-indicator]`) wajib memiliki atribut **`wire:ignore`**.
3. **Nol konflik CSS vs GSAP:** Jangan memasang CSS `transition: transform` atau `transition: width` pada elemen yang sedang ditween GSAP. Gunakan `.neo-motion-card` dan atur `will-change: transform` secara dinamis hanya saat elemen sedang di-hover.
4. **Wajib `gsap.matchMedia()` & Cleanup:** Seluruh modul animasi wajib dibungkus `gsap.matchMedia()` untuk menghormati `(prefers-reduced-motion: reduce)` dan breakpoint layar, serta membersihkan seluruh event listener, observer, dan tween saat `livewire:navigated`.
5. **Prefer `autoAlpha` & Transform Aliases:** Gunakan `x`, `y`, `scale`, `rotation`, dan `autoAlpha` (hindari menganimasi `top`, `left`, `margin`, `padding`).

---

## 7. Status Penerapan Desain per Halaman

| Area / Route | Status | Catatan |
|---|---|---|
| Login & Register (`/login`, `/register`) | **Selesai** | Acuan asal gaya Warm Space Neo-Brutalist (`auth.css`) |
| Shell Layout & Floating Sidebar Rail | **Selesai** | `app.blade.php`, `sidebar-motion.js` (GSAP zero-jump + anti-FOUC Solve) |
| Dashboard (`/dashboard`) | **Selesai** | `overview.blade.php`, `dashboard-motion.js` (GSAP Timeline, SplitText, ScrollTrigger, Flip, quickTo) |
| Daftar Proyek (`/projects`) | **Target Redesign** | Terapkan kartu `.neo-motion-card`, filter pill, dan spacing selaras Dashboard |
| Smart Brief Audit (`/projects/intake`) | **Target Redesign** | Terapkan kartu Neo-Brutalist untuk tab Paste/PDF & preview hasil audit |
| Detail Proyek (`/projects/{project}`) | **Target Redesign** | Terapkan header strip, progress ring, dan kartu scope/revisi selaras Dashboard |
| Scope Creep Radar (`/projects/{project}/radar`) | **Target Redesign** | Terapkan kartu analisis & timeline `LiveAgentTrace` Neo-Brutalist |
| Approval Center (`/approvals`) | **Target Redesign** | Terapkan kartu antrean HITL & modal review/PDF preview |
| Chat Klien E2EE (`/chat`) & Portal Klien (`/c/{token}`) | **Target Redesign** | Pertahankan fungsi penuh E2EE/lampiran/konteks menu; rapikan surface & border sesuai token |
| Asisten Solve (`/assistant`) | **Target Redesign** | Pertahankan sidebar Recents/Pinned & multimodal; selaraskan warna & border |
| Pricing & Privasi (`/settings/rate-card`) | **Target Redesign** | Pertahankan preset profesi 1-klik & 5 kategori; selaraskan kartu & tombol |

Saat merombak halaman target di atas, **dilarang menghapus atau memecah fungsionalitas bisnis, atribut Livewire/Alpine, maupun guardrail keamanan** yang tercatat di `AGENTS.md`.
