<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Portal Proyek Klien' }} — {{ config('sonex.product_name', 'SONEX') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sonex-space-bg min-h-full bg-[#FFFBF4] text-[#1C1B1B] flex flex-col">
    <header class="sticky top-0 z-30 border-b-2 border-[#1C1B1B] bg-[#FFFBF4]/95 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="neo-brand-badge flex h-9 w-9 shrink-0 items-center justify-center rounded-xl">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="block truncate text-sm font-black tracking-tight text-[#1C1B1B]">{{ config('sonex.product_name', 'SONEX') }} · Client Project Hub</span>
                    <span class="block truncate text-[11px] font-bold text-[#77716C]">Ruang Kolaborasi Proyek Resmi &amp; Terenkripsi</span>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-xl border-2 border-[#1C1B1B] bg-[#E5F4F2] px-3 py-1 text-[11px] font-black text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#256D67]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="hidden sm:inline">End-to-End Encrypted (AES-256-GCM)</span>
                    <span class="sm:hidden">E2EE AES-256</span>
                </span>
            </div>
        </div>
    </header>

    <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
        {{ $slot }}
    </main>

    <footer class="border-t-2 border-[#1C1B1B]/12 bg-[#FFFBF4] px-4 py-3.5 sm:px-6 lg:px-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-1 text-xs font-medium text-[#77716C] sm:flex-row sm:items-center sm:justify-between">
            <p>
                Pesan chat dienkripsi di perangkat Anda menggunakan Web Crypto API (ECDH P-256 + AES-256-GCM) dengan pinning kunci TOFU. Cocokkan fingerprint kunci dengan freelancer untuk verifikasi tambahan.
            </p>
            <p class="shrink-0 font-mono text-[11px] font-semibold text-[#77716C]">SONEX · Verified Client Portal</p>
        </div>
    </footer>
</body>
</html>
