@php
    $user = auth()->user();
    $pendingApprovalsCount = $user
        ? $user->agentActions()->where('agent_actions.status', \App\Enums\ActionStatus::PENDING_APPROVAL->value)->count()
        : 0;
    $unreadChatCount = $user
        ? $user->chatMessages()
            ->where('chat_messages.sender_role', \App\Models\ChatMessage::SENDER_CLIENT)
            ->whereNull('chat_messages.read_by_freelancer_at')
            ->count()
        : 0;
    $geminiConfigured = filled(config('sonex.gemini.api_key'));
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — {{ config('sonex.product_name', 'SONEX') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    class="h-full bg-zinc-50 text-zinc-900"
    x-data="{ mobileMenuOpen: false }"
    :class="{ 'overflow-hidden': mobileMenuOpen }"
    @keydown.escape.window="mobileMenuOpen = false"
    @resize.window="if (window.innerWidth >= 1024) mobileMenuOpen = false"
>
    <div class="min-h-full lg:flex">
        {{-- Mobile Sidebar Overlay --}}
        <div
            x-show="mobileMenuOpen"
            x-transition.opacity
            @click="mobileMenuOpen = false"
            class="fixed inset-0 z-40 bg-zinc-950/40 backdrop-blur-xs lg:hidden"
            style="display: none;"
        ></div>

        {{-- Sidebar --}}
        <aside
            data-mobile-sidebar
            :data-open="mobileMenuOpen"
            class="sonex-app-sidebar fixed top-0 left-0 z-50 flex w-68 max-w-[85vw] flex-col overflow-hidden border-r border-zinc-200/80 bg-white transition-transform duration-200 ease-out lg:static lg:inset-auto lg:w-68 lg:shrink-0"
        >
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-zinc-200/80 px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-zinc-950 text-white">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                        </svg>
                    </span>
                    <div>
                        <span class="block text-sm font-bold tracking-tight text-zinc-950">{{ config('sonex.product_name', 'SONEX') }}</span>
                        <span class="block text-[11px] font-medium text-zinc-500">Virtual Back-Office AI</span>
                    </div>
                </a>
                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 lg:hidden"
                    aria-label="Tutup menu"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain px-3 py-4">
                <p class="px-3 pb-1 text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">Workspace</p>

                <a
                    href="{{ route('dashboard') }}"
                    class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-zinc-950 text-white shadow-xs' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('projects.index') }}"
                    class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('projects.*') ? 'bg-zinc-950 text-white shadow-xs' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                    </svg>
                    <span>Proyek & Brief</span>
                </a>

                <a
                    href="{{ route('chat.index') }}"
                    class="flex min-h-11 items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('chat.*') ? 'bg-zinc-950 text-white shadow-xs' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m-9 6l3.5-2H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2v2z" />
                        </svg>
                        <span>Chat Klien</span>
                    </span>
                    @if ($unreadChatCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-emerald-500 px-1.5 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                            {{ $unreadChatCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('assistant.index') }}"
                    class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('assistant.*') ? 'bg-zinc-950 text-white shadow-xs' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.25 18L17.8 19.75 16.05 20.2l1.75.45.45 1.75.45-1.75 1.75-.45-1.75-.45L18.25 18z" />
                    </svg>
                    <span>Asisten AI</span>
                </a>

                <a
                    href="{{ route('approvals.index') }}"
                    class="flex min-h-11 items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('approvals.*') ? 'bg-zinc-950 text-white shadow-xs' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}"
                >
                    <span class="flex items-center gap-3">
                        <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Approval Center</span>
                    </span>
                    @if ($pendingApprovalsCount > 0)
                        <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-amber-500 px-1.5 py-0.5 text-[11px] font-semibold text-white tabular-nums">
                            {{ $pendingApprovalsCount }}
                        </span>
                    @endif
                </a>

                <p class="px-3 pt-5 pb-1 text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">Pengaturan</p>

                <a
                    href="{{ route('settings.rate-card') }}"
                    class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('settings.*') ? 'bg-zinc-950 text-white shadow-xs' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}"
                >
                    <svg class="h-4.5 w-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Rate Card & Privasi</span>
                </a>
            </nav>

            {{-- AI Engine Status + User Profile --}}
            <div class="shrink-0 space-y-3 border-t border-zinc-200/80 p-4 pb-[calc(1rem_+_env(safe-area-inset-bottom))]">
                <div class="rounded-xl border border-zinc-200/80 bg-zinc-50 px-3 py-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-zinc-700">Gemini Agent Engine</span>
                        @if ($geminiConfigured)
                            <span class="inline-flex items-center gap-1.5 font-medium text-emerald-700">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                Siap
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 font-medium text-amber-700">
                                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                                Perlu Key
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 font-mono text-[11px] text-zinc-500 truncate">{{ config('sonex.gemini.model') }}</p>
                </div>

                @if ($user)
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-zinc-900">{{ $user->name }}</p>
                            <p class="truncate text-xs text-zinc-500">{{ $user->formattedHourlyRate() }}/jam</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="min-h-11 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-600 transition hover:border-zinc-300 hover:bg-zinc-100 hover:text-zinc-950"
                                title="Keluar"
                            >
                                Keluar
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </aside>

        {{-- Main Area --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex min-h-16 items-center justify-between gap-2 border-b border-zinc-200/80 bg-white/90 px-3 backdrop-blur-md sm:px-6 lg:px-8">
                <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
                    <button
                        type="button"
                        @click="mobileMenuOpen = true"
                        class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 lg:hidden"
                        aria-label="Buka menu"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-base font-semibold tracking-tight text-zinc-950 sm:text-lg">{{ $title ?? 'Dashboard' }}</h1>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
                    @if ($user)
                        <span class="hidden items-center gap-1.5 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-xs font-medium text-zinc-600 sm:inline-flex">
                            <span class="h-1.5 w-1.5 rounded-full {{ $user->auto_mask_pii ? 'bg-emerald-500' : 'bg-zinc-400' }}"></span>
                            Auto-Mask PII: {{ $user->auto_mask_pii ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    @endif
                    <a
                        href="{{ route('projects.intake') }}"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-zinc-950 px-3 py-2 text-xs font-semibold whitespace-nowrap text-white shadow-xs transition hover:bg-zinc-800 sm:px-3.5 sm:text-sm"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Audit Brief Baru</span>
                    </a>
                </div>
            </header>

            <main class="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">
                {{ $slot }}
            </main>

            {{-- NFR Legal & Financial Disclaimer --}}
            <footer class="border-t border-zinc-200/80 bg-white px-4 py-3.5 pb-[calc(0.875rem_+_env(safe-area-inset-bottom))] sm:px-6 lg:px-8">
                <div class="flex flex-col gap-1 text-xs text-zinc-500 sm:flex-row sm:items-center sm:justify-between">
                    <p>
                        <span class="font-semibold text-zinc-700">Disclaimer:</span>
                        Analisis kontrak, audit risiko brief, dan estimasi biaya oleh AI SONEX bersifat bantuan awal dan bukan nasihat hukum atau finansial resmi.
                    </p>
                    <p class="shrink-0 font-mono text-[11px] text-zinc-400">SONEX · Human-in-the-Loop Back-Office</p>
                </div>
            </footer>
        </div>
    </div>
    @livewireScripts
</body>
</html>
