<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Portal Proyek Klien' }} — {{ config('sonex.product_name', 'SONEX') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-zinc-50 text-zinc-900 flex flex-col">
    <header class="sticky top-0 z-30 border-b border-zinc-200/80 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-zinc-950 text-white">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                    </svg>
                </span>
                <div>
                    <span class="block text-sm font-bold tracking-tight text-zinc-950">{{ config('sonex.product_name', 'SONEX') }} · Client Project Hub</span>
                    <span class="block text-[11px] font-medium text-zinc-500">Ruang Kolaborasi Proyek Resmi & Terenkripsi</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-800">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>End-to-End Encrypted (AES-256-GCM)</span>
                </span>
            </div>
        </div>
    </header>

    <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200/80 bg-white px-4 py-3.5 sm:px-6 lg:px-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-1 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between">
            <p>
                Pesan chat dienkripsi di perangkat Anda menggunakan Web Crypto API (ECDH P-256 + AES-256-GCM) dengan pinning kunci TOFU. Cocokkan fingerprint kunci dengan freelancer untuk verifikasi tambahan.
            </p>
            <p class="shrink-0 font-mono text-[11px] text-zinc-400">SONEX · Verified Client Portal</p>
        </div>
    </footer>
</body>
</html>
