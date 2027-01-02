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
        <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-2.5 px-3 sm:h-16 sm:gap-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-2 sm:gap-2.5">
                <span class="neo-brand-badge flex h-8 w-8 shrink-0 items-center justify-center rounded-xl sm:h-9 sm:w-9">
                    <svg class="h-4 w-4 sm:h-4.5 sm:w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="block truncate text-xs font-black tracking-tight text-[#1C1B1B] sm:text-sm">{{ config('sonex.product_name', 'SONEX') }} · Client Project Hub</span>
                    <span class="hidden truncate text-[11px] font-bold text-[#77716C] sm:block">Ruang Kolaborasi Proyek Resmi &amp; Terenkripsi</span>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-xl border-2 border-[#1C1B1B] bg-[#E5F4F2] px-2.5 py-1 text-[10px] font-black text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] sm:px-3 sm:text-[11px]">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#256D67]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="hidden sm:inline">End-to-End Encrypted (AES-256-GCM)</span>
                    <span class="sm:hidden">E2EE AES-256</span>
                </span>
            </div>
        </div>
    </header>

    <main class="flex-1 p-0 sm:px-6 sm:py-4 lg:px-8 lg:py-5">
        {{ $slot }}
    </main>
</body>
</html>
