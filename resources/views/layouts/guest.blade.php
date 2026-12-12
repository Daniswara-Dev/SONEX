<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — {{ config('sonex.product_name', 'SONEX') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-zinc-50 text-zinc-900">
    <div class="flex min-h-screen flex-col justify-center px-6 py-12 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <a href="{{ route('login') }}" class="flex items-center justify-center gap-2.5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-950 text-white shadow-xs">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                    </svg>
                </span>
                <div class="text-left">
                    <span class="block text-lg font-bold tracking-tight text-zinc-950">{{ config('sonex.product_name', 'SONEX') }}</span>
                    <span class="block text-xs text-zinc-500">Agentic Virtual Back-Office</span>
                </div>
            </a>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="rounded-2xl border border-zinc-200/80 bg-white px-6 py-8 shadow-xs sm:px-8">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-xs leading-relaxed text-zinc-500">
                SONEX membantu freelancer & kreator mengaudit brief, mendeteksi scope creep, dan menerbitkan addendum invoice dengan kendali penuh manusia (Human-in-the-Loop).
            </p>
        </div>
    </div>
</body>
</html>
