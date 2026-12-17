<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Portal Proyek Klien' }} — {{ config('sonex.product_name', 'SONEX') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-zinc-50 text-zinc-900 flex flex-col">
    <header class="sticky top-0 z-30 border-b border-zinc-200/80 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-2 px-3 py-2 sm:h-16 sm:px-6 sm:py-0 lg:px-8">
            <div class="flex min-w-0 flex-1 items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-zinc-950 text-white">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="block truncate text-xs font-bold tracking-tight text-zinc-950 sm:text-sm">{{ config('sonex.product_name', 'SONEX') }} · Client Project Hub</span>
                    <span class="hidden truncate text-[11px] font-medium text-zinc-500 sm:block">Ruang Kolaborasi Proyek Resmi & Terenkripsi</span>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <span
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800 sm:px-3"
                    title="End-to-End Encrypted (AES-256-GCM)"
                    aria-label="End-to-End Encrypted (AES-256-GCM)"
                >
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="hidden md:inline">End-to-End Encrypted (AES-256-GCM)</span>
                </span>
            </div>
        </div>
    </header>

    <main class="min-w-0 flex-1 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200/80 bg-white px-4 py-3.5 pb-[calc(0.875rem_+_env(safe-area-inset-bottom))] sm:px-6 lg:px-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-1 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between">
            <p>
                Pesan chat dienkripsi langsung di perangkat Anda menggunakan Web Crypto API. Server SONEX tidak menyimpan kunci dekripsi percakapan.
            </p>
            <p class="shrink-0 font-mono text-[11px] text-zinc-400">SONEX · Verified Client Portal</p>
        </div>
    </footer>
</body>
</html>
