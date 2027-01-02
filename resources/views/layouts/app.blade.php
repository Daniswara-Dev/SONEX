@php
    $user = auth()->user();
    $pendingApprovalsCount = $user
        ? $user->agentActions()->where('agent_actions.status', \App\Enums\ActionStatus::PENDING_APPROVAL->value)->count()
        : 0;
    $unreadChatCount = $user
        ? $user->chatMessages()
            ->where('chat_messages.sender_role', \App\Models\ChatMessage::SENDER_CLIENT)
            ->whereNull('chat_messages.read_by_freelancer_at')
            ->whereNull('chat_messages.deleted_for_everyone_at')
            ->whereNull('chat_messages.hidden_for_freelancer_at')
            ->count()
        : 0;
    $totalNotifCount = $unreadChatCount + $pendingApprovalsCount;
    $notificationsCountUrl = $user ? route('notifications.counts') : '';
    $geminiConfigured = filled(config('sonex.gemini.api_key'));
    $isViewportChatRoute = request()->routeIs('chat.*', 'assistant.*');
    $showGlobalSolveDrawer = $user !== null && ! $isViewportChatRoute;
    $routeProjectParam = request()->route('project');
    $globalSolveProject = ($showGlobalSolveDrawer && $routeProjectParam instanceof \App\Models\Project && $routeProjectParam->user_id === $user->id)
        ? $routeProjectParam
        : null;
    $globalSolveProjectId = $globalSolveProject?->id;

    $userInitials = 'SN';
    if ($user && filled($user->name)) {
        $parts = preg_split('/\s+/', trim($user->name)) ?: [];
        $userInitials = mb_strtoupper(
            mb_substr($parts[0] ?? 'S', 0, 1).mb_substr($parts[1] ?? ($parts[0] ?? 'N'), isset($parts[1]) ? 0 : 1, 1)
        );
    }

    $activeSidebarRoute = match (true) {
        request()->routeIs('dashboard') => 'dashboard',
        request()->routeIs('projects.*') => 'projects.index',
        request()->routeIs('chat.*') => 'chat.index',
        request()->routeIs('assistant.*') => 'assistant.index',
        request()->routeIs('approvals.*') => 'approvals.index',
        request()->routeIs('settings.*') => 'settings.rate-card',
        default => '',
    };
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — {{ config('sonex.product_name', 'SONEX') }}</title>
    <script>
        (function () {
            var d = document.documentElement;
            d.classList.add('sonex-js');
            try {
                d.dataset.sidebarExpanded = localStorage.getItem('sonex_sidebar_expanded') === '1' ? '1' : '0';
            } catch (_) {
                d.dataset.sidebarExpanded = '0';
            }
            try {
                var st = Number(sessionStorage.getItem('sonex_sidebar_transition') || 0);
                if (st && Date.now() - st < 10000) {
                    var sd = sessionStorage.getItem('sonex_sidebar_transition_dir') === '-1' ? '-56px' : '56px';
                    d.style.setProperty('--sonex-page-enter-x', sd);
                    d.dataset.sidebarTransition = 'in';
                }
            } catch (_) {}
            try {
                var ref = document.referrer || '';
                var refPath = ref ? new URL(ref, location.origin).pathname.replace(/\/+$/, '') : '';
                var welcomePlayed = sessionStorage.getItem('sonex_welcome_played') === '1';
                if (!welcomePlayed && (refPath === '/login' || refPath === '/register')) {
                    d.dataset.welcomeScreen = 'active';
                }
            } catch (_) {}
            if (d.dataset.welcomeScreen !== 'active' && d.dataset.sidebarTransition !== 'in') {
                d.dataset.workspaceRefresh = 'pending';
            }
            try {
                if (localStorage.getItem('sonex_solve_sidebar_collapsed') === '1') {
                    d.dataset.solveSidebarCollapsed = '1';
                }
            } catch (_) {}
            try {
                var cr = parseFloat(localStorage.getItem('sonex_chat_right_width_ratio_v2') || '');
                if (isFinite(cr) && cr >= 0.2 && cr <= 0.5) {
                    d.style.setProperty('--sonex-chat-right-width', (cr * 100).toFixed(2) + '%');
                }
            } catch (_) {}
            try {
                var sp = JSON.parse(sessionStorage.getItem('sonex_sidebar_pill_move') || 'null');
                if (sp && typeof sp.startedAt === 'number' && Date.now() - sp.startedAt < 1600) {
                    d.dataset.sidebarPillPending = '1';
                }
            } catch (_) {}
            window.setTimeout(function () {
                if (!window.__sonexWorkspaceReady) {
                    delete d.dataset.sidebarTransition;
                    delete d.dataset.sidebarPillPending;
                    delete d.dataset.workspaceRefresh;
                    d.style.removeProperty('--sonex-page-enter-x');
                    d.dataset.dashboardReady = 'true';
                    d.dataset.projectsReady = 'true';
                }
            }, 1800);
            try {
                var ap = JSON.parse(localStorage.getItem('sonex_ai_avatar_pos') || 'null');
                if (ap && typeof ap.left === 'number' && typeof ap.top === 'number' && isFinite(ap.left) && isFinite(ap.top)) {
                    var aw = window.innerWidth < 640 ? 78 : 88;
                    var maxL = Math.max(12, window.innerWidth - aw - 12);
                    var maxT = Math.max(12, window.innerHeight - aw - 12);
                    var al = Math.round(Math.max(12, Math.min(ap.left, maxL)));
                    var at = Math.round(Math.max(12, Math.min(ap.top, maxT)));
                    d.style.setProperty('--sonex-avatar-left', al + 'px');
                    d.style.setProperty('--sonex-avatar-top', at + 'px');
                    d.dataset.avatarHasPos = '1';
                }
            } catch (_) {}
        })();
    </script>
    <style>
        [x-cloak] { display: none !important; }
        @media (max-width: 1023.98px) {
            [data-mobile-sidebar]:not([data-open='true']) { transform: translateX(-100%); }
        }
        @media (min-width: 1024px) {
            [data-sonex-sidebar]:not([data-sidebar-ready='true']) { width: 70px; }
            html[data-sidebar-expanded='1'] [data-sonex-sidebar]:not([data-sidebar-ready='true']) { width: 240px; }
            [data-sonex-sidebar]:not([data-sidebar-ready='true']) [data-sidebar-label] { opacity: 0; visibility: hidden; }
            html[data-sidebar-expanded='1'] [data-sonex-sidebar]:not([data-sidebar-ready='true']) [data-sidebar-label] { opacity: 1; visibility: visible; }
            [data-sonex-sidebar]:not([data-sidebar-ready='true']) [data-sidebar-section] { height: 0; margin-bottom: 0; opacity: 0; visibility: hidden; }
            html[data-sidebar-expanded='1'] [data-sonex-sidebar]:not([data-sidebar-ready='true']) [data-sidebar-section] { height: auto; margin-bottom: 4px; opacity: 1; visibility: visible; }
            html[data-sidebar-expanded='1'] [data-sonex-sidebar]:not([data-sidebar-ready='true']) [data-sidebar-chevron] { transform: rotate(180deg); }
            html[data-sidebar-expanded='1'] [data-sonex-sidebar]:not([data-sidebar-ready='true']) [data-sidebar-dot-badge] { opacity: 0; visibility: hidden; transform: scale(0); }
            [data-sonex-sidebar] [data-sidebar-tooltip] { opacity: 0; visibility: hidden; }
            [data-solve-sidebar]:not([data-ready='true']) { transition: none !important; }
            html[data-solve-sidebar-collapsed='1'] [data-solve-sidebar]:not([data-ready='true']) { width: 52px; }
            html[data-solve-sidebar-collapsed='1'] [data-solve-sidebar]:not([data-ready='true']) [data-solve-expanded-panel] { display: none !important; }
            html[data-solve-sidebar-collapsed='1'] [data-solve-sidebar]:not([data-ready='true']) [data-solve-collapsed-rail] { display: flex !important; }
        }
        @media (prefers-reduced-motion: no-preference) {
            html.sonex-js[data-sidebar-transition='in'] [data-sonex-main] {
                opacity: 0;
                transform: translate3d(var(--sonex-page-enter-x, 56px), 0, 0);
            }
            html.sonex-js[data-workspace-refresh='pending'] [data-sonex-main]:not(:has([data-sonex-dashboard], [data-sonex-projects])) {
                opacity: 0;
                transform: translate3d(0, 12px, 0);
            }
            html.sonex-js:not([data-dashboard-ready='true']) [data-sonex-dashboard] [data-motion-reveal],
            html.sonex-js:not([data-projects-ready='true']) [data-sonex-projects] [data-projects-reveal] {
                opacity: 0;
                visibility: hidden;
                transform: translate3d(0, 16px, 0);
            }
        }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    data-no-progress-bar
    class="h-full bg-[#FFFBF4] text-[#1C1B1B]"
    style="scrollbar-gutter: stable;"
    x-data="{
        solveDrawerOpen: false,
        solveDrawerReady: false,
        init() {
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    this.solveDrawerReady = true;
                });
            });
        },
        setSolveDrawer(open) {
            if (this.solveDrawerOpen === open) {
                return;
            }
            window.dispatchEvent(new CustomEvent('sonex:solve-drawer-before-toggle', { detail: { open } }));
            this.solveDrawerOpen = open;
            this.$nextTick(() => {
                window.dispatchEvent(new CustomEvent('sonex:solve-drawer-after-toggle', { detail: { open } }));
            });
        }
    }"
    @keydown.escape.window="setSolveDrawer(false);"
>
    {{-- Three.js 3D Space × Neubrutalism Background (persistent across Alpine.navigate SPA swaps -> zero WebGL blink/reattach) --}}
    @persist('sonex-three-bg')
        <div
            id="sonex-three-bg"
            data-sonex-three-bg
            wire:ignore
            aria-hidden="true"
            class="sonex-three-bg pointer-events-none fixed inset-0 z-0 overflow-hidden"
        ></div>
    @endpersist

    <div class="relative z-10 min-h-full overflow-x-clip lg:flex">
        {{-- Floating Icon Rail Sidebar (@persist agar animasi pill hitam 1 kurva utuh tanpa terpotong DOM swap) --}}
        <div class="lg:shrink-0 lg:p-3.5 lg:pr-0">
            @persist('sonex-sidebar')
                <div
                    data-sidebar-persist-root
                    x-data="{
                        mobileMenuOpen: false,
                        userPopoverOpen: false,
                        sidebarExpanded: document.documentElement.dataset.sidebarExpanded === '1',
                        toggleSidebar() {
                            this.sidebarExpanded = !this.sidebarExpanded;
                            this.userPopoverOpen = false;
                            try { localStorage.setItem('sonex_sidebar_expanded', this.sidebarExpanded ? '1' : '0'); } catch (_) {}
                            window.dispatchEvent(new CustomEvent('sonex:sidebar-toggle', { detail: { expanded: this.sidebarExpanded } }));
                        }
                    }"
                    x-effect="const nextOverflow = mobileMenuOpen ? 'hidden' : ''; if (document.documentElement.style.overflow !== nextOverflow) document.documentElement.style.overflow = nextOverflow;"
                    x-on:sonex-mobile-menu-open.window="mobileMenuOpen = true"
                    x-on:livewire:navigated.window="mobileMenuOpen = false; userPopoverOpen = false;"
                    x-on:keydown.escape.window="mobileMenuOpen = false; userPopoverOpen = false;"
                >
                {{-- Mobile Sidebar Overlay --}}
                <div
                    x-show="mobileMenuOpen"
                    x-transition.opacity
                    @click="mobileMenuOpen = false"
                    class="fixed inset-0 z-40 bg-[#1C1B1B]/45 backdrop-blur-xs lg:hidden"
                    style="display: none;"
                ></div>

                <aside
                data-mobile-sidebar
                data-sonex-sidebar
                :data-open="mobileMenuOpen"
                :data-expanded="sidebarExpanded ? 'true' : 'false'"
                class="neo-rail fixed inset-y-0 left-0 z-50 flex h-dvh w-72 max-w-[85vw] flex-col transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] lg:sticky lg:top-3.5 lg:z-30 lg:h-[calc(100dvh-1.75rem)] lg:w-[70px] lg:rounded-3xl lg:transition-none"
            >
                {{-- Brand Logo Header (Fixed left 44px icon slot -> logo badge tidak pernah geser) --}}
                <div data-sidebar-header class="flex h-16 shrink-0 items-center justify-between border-b-2 border-[#1C1B1B]/10 px-[11px]">
                    <a
                        href="{{ route('dashboard') }}"
                        aria-label="SONEX Dashboard"
                        class="group flex min-w-0 flex-1 items-center rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1C1B1B]"
                    >
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center">
                            <span class="neo-brand-badge flex h-9 w-9 items-center justify-center rounded-xl">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                                </svg>
                            </span>
                        </span>
                        <div data-sidebar-label class="min-w-0 flex-1 overflow-hidden whitespace-nowrap">
                            <div class="pl-1.5">
                                <span class="block text-base font-black tracking-tight text-[#1C1B1B]">{{ config('sonex.product_name', 'SONEX') }}</span>
                                <span class="block text-[10px] font-bold text-[#77716C]">Virtual Back-Office AI</span>
                            </div>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="mobileMenuOpen = false"
                        class="inline-flex min-h-10 min-w-10 shrink-0 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FFFBF4] text-[#1C1B1B] hover:bg-[#FFD56C] lg:hidden"
                        aria-label="Tutup menu"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Navigation Links (Fixed px-[11px] & 44px icon column -> anti-lompat saat expand/collapse) --}}
                <nav
                    data-sidebar-nav
                    data-lenis-prevent
                    aria-label="Navigasi utama SONEX"
                    class="relative flex min-h-0 flex-1 flex-col gap-1.5 px-[11px] py-4 max-lg:overflow-y-auto"
                >
                    {{-- Sliding GSAP Active Pill (wire:ignore agar morph Livewire tidak pernah mereset posisi transform GSAP) --}}
                    <span
                        wire:ignore
                        data-sidebar-active-pill
                        aria-hidden="true"
                        class="sonex-sidebar-active-pill pointer-events-none absolute top-0 right-[11px] left-[11px] z-0 rounded-2xl border-2 border-[#1C1B1B] bg-[#1C1B1B] opacity-0 shadow-[2px_2px_0_#FFD56C]"
                    ></span>
                    @php
                        $navItems = [
                            [
                                'route' => 'dashboard',
                                'active' => request()->routeIs('dashboard'),
                                'label' => 'Dashboard',
                                'badge' => 0,
                                'badgeBg' => '',
                                'icon' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
                            ],
                            [
                                'route' => 'projects.index',
                                'active' => request()->routeIs('projects.*'),
                                'label' => 'Proyek & Brief',
                                'badge' => 0,
                                'badgeBg' => '',
                                'icon' => 'M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z',
                            ],
                            [
                                'route' => 'chat.index',
                                'active' => request()->routeIs('chat.*'),
                                'label' => 'Chat Klien',
                                'badge' => $unreadChatCount,
                                'badgeBg' => 'bg-[#60B2AB] text-[#1C1B1B]',
                                'icon' => 'M8 10h8m-8 4h5m-9 6l3.5-2H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2v2z',
                            ],
                            [
                                'route' => 'assistant.index',
                                'active' => request()->routeIs('assistant.*'),
                                'label' => 'Asisten AI',
                                'badge' => 0,
                                'badgeBg' => '',
                                'icon' => 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.25 18L17.8 19.75 16.05 20.2l1.75.45.45 1.75.45-1.75 1.75-.45-1.75-.45L18.25 18z',
                            ],
                            [
                                'route' => 'approvals.index',
                                'active' => request()->routeIs('approvals.*'),
                                'label' => 'Approval Center',
                                'badge' => $pendingApprovalsCount,
                                'badgeBg' => 'bg-[#FF7E67] text-[#1C1B1B]',
                                'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                            ],
                        ];
                    @endphp

                    <p
                        data-sidebar-section
                        class="overflow-hidden whitespace-nowrap px-2.5 text-[10px] font-extrabold tracking-wider text-[#77716C] uppercase"
                    >
                        Workspace
                    </p>

                    @foreach ($navItems as $item)
                        <div data-sidebar-nav-wrapper class="relative z-10 w-full">
                            <a
                                href="{{ route($item['route']) }}"
                                data-sidebar-nav-item
                                data-sidebar-route="{{ $item['route'] }}"
                                aria-label="{{ $item['label'] }}"
                                @if ($item['active']) aria-current="page" data-visual-active="true" @endif
                                class="sonex-sidebar-nav-link relative flex h-11 w-full items-center rounded-2xl text-sm font-bold transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1C1B1B] {{ $item['active']
                                    ? 'border-2 border-[#1C1B1B] bg-[#1C1B1B] text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]'
                                    : 'border-2 border-transparent text-[#4D4844] hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
                            >
                                {{-- Fixed 40px inner icon slot (with 2px border each side = exact 44px button width) --}}
                                <span class="relative flex h-10 w-10 shrink-0 items-center justify-center">
                                    <svg
                                        data-sidebar-icon
                                        class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-[#FFD56C]' : '' }}"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                    </svg>

                                    @if (in_array($item['route'], ['chat.index', 'approvals.index'], true))
                                        <span
                                            data-sidebar-dot-badge
                                            data-sidebar-badge-for="{{ $item['route'] }}"
                                            data-sidebar-badge-kind="dot"
                                            @if ($item['badge'] <= 0) hidden @endif
                                            class="pointer-events-none absolute -top-1 -right-1 hidden min-w-5 items-center justify-center rounded-full border-2 border-[#1C1B1B] px-1 text-[10px] font-black tabular-nums lg:inline-flex {{ $item['badgeBg'] }}"
                                        >
                                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                        </span>
                                    @endif
                                </span>

                                <span data-sidebar-label class="min-w-0 flex-1 overflow-hidden whitespace-nowrap">
                                    <span class="flex items-center justify-between gap-2 pr-3 pl-1">
                                        <span class="truncate">{{ $item['label'] }}</span>
                                        @if (in_array($item['route'], ['chat.index', 'approvals.index'], true))
                                            <span
                                                data-sidebar-badge-for="{{ $item['route'] }}"
                                                data-sidebar-badge-kind="label"
                                                @if ($item['badge'] <= 0) hidden @endif
                                                class="inline-flex min-w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#1C1B1B] px-1 text-[10px] font-black tabular-nums {{ $item['badgeBg'] }}"
                                            >
                                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                            </span>
                                        @endif
                                    </span>
                                </span>
                            </a>

                            {{-- Tooltip kanan saat mode icon-rail ramping (dianimasikan oleh GSAP) --}}
                            <span
                                data-sidebar-tooltip
                                class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-50 ml-3 hidden -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-xs font-bold lg:inline-flex lg:items-center lg:gap-1.5"
                            >
                                <span>{{ $item['label'] }}</span>
                                @if (in_array($item['route'], ['chat.index', 'approvals.index'], true))
                                    <span
                                        data-sidebar-badge-for="{{ $item['route'] }}"
                                        data-sidebar-badge-kind="tooltip"
                                        @if ($item['badge'] <= 0) hidden @endif
                                        class="rounded-md bg-[#FFD56C] px-1 text-[10px] font-black text-[#1C1B1B] tabular-nums"
                                    >{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </span>
                        </div>
                    @endforeach

                    {{-- Divider tipis antara Workspace & Pengaturan --}}
                    <div data-sidebar-divider class="my-1.5 w-full border-t-2 border-dashed border-[#1C1B1B]/12"></div>

                    <p
                        data-sidebar-section
                        class="overflow-hidden whitespace-nowrap px-2.5 text-[10px] font-extrabold tracking-wider text-[#77716C] uppercase"
                    >
                        Pengaturan
                    </p>

                    <div data-sidebar-nav-wrapper class="relative z-10 w-full">
                        <a
                            href="{{ route('settings.rate-card') }}"
                            data-sidebar-nav-item
                            data-sidebar-route="settings.rate-card"
                            aria-label="Pricing & Privasi"
                            @if (request()->routeIs('settings.*')) aria-current="page" data-visual-active="true" @endif
                            class="sonex-sidebar-nav-link relative flex h-11 w-full items-center rounded-2xl text-sm font-bold transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1C1B1B] {{ request()->routeIs('settings.*')
                                ? 'border-2 border-[#1C1B1B] bg-[#1C1B1B] text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]'
                                : 'border-2 border-transparent text-[#4D4844] hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
                        >
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center">
                                <svg
                                    data-sidebar-icon
                                    class="h-5 w-5 shrink-0 {{ request()->routeIs('settings.*') ? 'text-[#FFD56C]' : '' }}"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    aria-hidden="true"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <span data-sidebar-label class="min-w-0 flex-1 overflow-hidden whitespace-nowrap">
                                <span class="block truncate pr-3 pl-1">Pricing &amp; Privasi</span>
                            </span>
                        </a>

                        <span
                            data-sidebar-tooltip
                            class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-50 ml-3 hidden -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-xs font-bold lg:inline-block"
                        >
                            Pricing &amp; Privasi
                        </span>
                    </div>

                    {{-- Spacer + Tombol Expand / Collapse Desktop (Fixed 40px icon slot -> chevron berputar mulus di tempat) --}}
                    <div data-sidebar-toggle-wrap class="mt-auto hidden w-full pt-2 lg:block">
                        <div data-sidebar-nav-wrapper class="relative w-full">
                            <button
                                type="button"
                                data-sidebar-nav-item
                                data-sidebar-toggle-btn
                                @click="toggleSidebar()"
                                :aria-label="sidebarExpanded ? 'Perkecil sidebar ke mode ikon' : 'Perluas sidebar untuk lihat nama menu'"
                                :aria-expanded="sidebarExpanded"
                                class="flex h-10 w-full items-center rounded-xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] text-xs font-bold text-[#4D4844] transition-colors duration-150 hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                            >
                                <span class="flex h-9 w-10 shrink-0 items-center justify-center">
                                    <svg
                                        data-sidebar-chevron
                                        class="h-4 w-4 shrink-0"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2.2"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                                    </svg>
                                </span>
                                <span data-sidebar-label class="min-w-0 flex-1 overflow-hidden whitespace-nowrap text-left">
                                    <span class="block truncate pr-3 pl-1">Perkecil menu</span>
                                </span>
                            </button>

                            <span
                                data-sidebar-tooltip
                                class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-50 ml-3 hidden -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-xs font-bold lg:inline-block"
                            >
                                Perluas menu
                            </span>
                        </div>
                    </div>
                </nav>

                {{-- Footer Rail: Status Solve AI + Avatar Profil (Fixed 44px left anchor -> tanpa loncatan tinggi/lebar) --}}
                <div data-sidebar-footer class="shrink-0 space-y-2.5 border-t-2 border-[#1C1B1B]/10 px-[11px] pt-3 pb-3.5">
                    {{-- Status Solve AI --}}
                    <div data-sidebar-nav-wrapper class="relative w-full">
                        <div
                            data-sidebar-nav-item
                            data-sidebar-status-pill
                            class="flex h-10 w-full items-center rounded-xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] text-xs"
                        >
                            <span class="flex h-9 w-10 shrink-0 items-center justify-center">
                                <span class="h-2.5 w-2.5 rounded-full border border-[#1C1B1B] {{ $geminiConfigured ? 'bg-[#60B2AB]' : 'bg-[#FFD56C]' }}"></span>
                            </span>
                            <div data-sidebar-label class="min-w-0 flex-1 overflow-hidden whitespace-nowrap">
                                <div class="flex items-center justify-between gap-2 pr-3 pl-1">
                                    <span class="font-bold text-[#1C1B1B]">Solve AI</span>
                                    <span class="font-extrabold {{ $geminiConfigured ? 'text-[#2C7A74]' : 'text-[#B45309]' }}">
                                        {{ $geminiConfigured ? 'Siap' : 'Perlu Key' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <span
                            data-sidebar-tooltip
                            class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-50 ml-3 hidden -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-xs font-bold lg:inline-block"
                        >
                            Solve AI Engine · {{ $geminiConfigured ? 'Siap' : 'Perlu Key' }}
                        </span>
                    </div>

                    {{-- User Avatar / Profile --}}
                    @if ($user)
                        <div class="relative w-full" @click.outside="userPopoverOpen = false">
                            <div data-sidebar-user-row class="flex h-11 w-full items-center">
                                <div class="flex h-full w-11 shrink-0 items-center justify-center">
                                    <button
                                        type="button"
                                        data-sidebar-avatar-btn
                                        @click="if (!sidebarExpanded) { userPopoverOpen = !userPopoverOpen; }"
                                        aria-label="Profil {{ $user->name }}"
                                        :aria-expanded="userPopoverOpen"
                                        :class="sidebarExpanded ? 'cursor-default' : 'cursor-pointer'"
                                        class="neo-btn flex h-10 w-10 items-center justify-center rounded-full bg-[#FFD56C] text-xs font-black text-[#1C1B1B]"
                                    >
                                        <span data-sidebar-user-initials>{{ $userInitials }}</span>
                                    </button>
                                </div>

                                <div data-sidebar-label class="min-w-0 flex-1 overflow-hidden whitespace-nowrap">
                                    <div class="flex items-center justify-between gap-2 py-1 pr-1 pl-2">
                                        <div class="min-w-0">
                                            <p data-sidebar-user-name class="truncate text-xs font-extrabold text-[#1C1B1B]">{{ $user->name }}</p>
                                            <p data-sidebar-user-profession class="truncate text-[11px] font-medium text-[#77716C]">{{ $user->profession ?: 'Freelancer Digital' }}</p>
                                        </div>
                                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="neo-btn rounded-xl bg-[#FFFBF4] px-2.5 py-1 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFE8E3]"
                                                title="Keluar"
                                            >
                                                Keluar
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            {{-- Popover Profil/Logout saat mode icon-rail collapsed --}}
                            <div
                                x-show="userPopoverOpen && !sidebarExpanded"
                                x-transition:enter="sonex-chat-t-menu-enter"
                                x-transition:enter-start="opacity-0 -translate-x-3 translate-y-2 scale-[0.93]"
                                x-transition:enter-end="opacity-100 translate-x-0 translate-y-0 scale-100"
                                x-transition:leave="sonex-chat-t-menu-leave"
                                x-transition:leave-start="opacity-100 translate-x-0 translate-y-0 scale-100"
                                x-transition:leave-end="opacity-0 -translate-x-2 translate-y-2 scale-[0.95]"
                                style="display: none;"
                                class="origin-bottom-left neo-card absolute bottom-0 left-full z-50 ml-3 hidden w-56 rounded-2xl p-3.5 lg:block"
                            >
                                <div class="flex items-center gap-2.5">
                                    <span data-sidebar-user-initials class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2 border-[#1C1B1B] bg-[#FFD56C] text-xs font-black text-[#1C1B1B]">
                                        {{ $userInitials }}
                                    </span>
                                    <div class="min-w-0">
                                        <p data-sidebar-user-name class="truncate text-xs font-extrabold text-[#1C1B1B]">{{ $user->name }}</p>
                                        <p data-sidebar-user-profession class="truncate text-[11px] font-medium text-[#77716C]">{{ $user->profession ?: 'Freelancer Digital' }}</p>
                                    </div>
                                </div>
                                <div class="mt-3 border-t-2 border-dashed border-[#1C1B1B]/12 pt-3">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="neo-btn w-full rounded-xl bg-[#FFE8E3] px-3 py-2 text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FF7E67]"
                                        >
                                            Keluar dari Akun
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </aside>
            </div>
            @endpersist
        </div>

        {{-- Main Content Area --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header data-sonex-header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b-2 border-[#1C1B1B]/10 bg-[#FFFBF4]/92 px-4 backdrop-blur-md sm:px-6 lg:top-3.5 lg:mx-8 lg:mt-3.5 lg:h-[66px] lg:rounded-3xl lg:border-2 lg:border-[#1C1B1B] lg:bg-white lg:px-6 lg:shadow-[2px_3px_0_#1C1B1B] lg:backdrop-blur-none">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="$dispatch('sonex-mobile-menu-open')"
                        class="neo-btn relative inline-flex min-h-10 min-w-10 items-center justify-center rounded-xl bg-white p-2 text-[#1C1B1B] lg:hidden"
                        aria-label="Buka menu"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span
                            data-mobile-menu-badge
                            @if ($totalNotifCount <= 0) hidden @endif
                            class="pointer-events-none absolute -top-1.5 -right-1.5 inline-flex min-w-5 items-center justify-center rounded-full border-2 border-[#1C1B1B] px-1 text-[10px] font-black leading-4 text-[#1C1B1B] shadow-[1.5px_1.5px_0_#1C1B1B] tabular-nums {{ $pendingApprovalsCount > 0 ? 'bg-[#FF7E67]' : 'bg-[#60B2AB]' }}"
                        >
                            {{ $totalNotifCount > 99 ? '99+' : $totalNotifCount }}
                        </span>
                    </button>
                    <div>
                        <h1 class="text-base font-black tracking-tight text-[#1C1B1B] sm:text-lg">{{ $title ?? 'Dashboard' }}</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    @if ($user)
                        <span class="hidden items-center gap-1.5 rounded-xl border-2 border-[#1C1B1B] bg-[#FFFBF4] px-2.5 py-1 text-xs font-bold text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] sm:inline-flex">
                            <span class="h-2 w-2 rounded-full border border-[#1C1B1B] {{ $user->auto_mask_pii ? 'bg-[#60B2AB]' : 'bg-[#D6D0C8]' }}"></span>
                            Auto-Mask PII: {{ $user->auto_mask_pii ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    @endif
                </div>
            </header>

            <div class="relative flex flex-1 flex-col">
                <main
                    data-sonex-main
                    data-active-sidebar-route="{{ $activeSidebarRoute }}"
                    data-unread-chat="{{ $unreadChatCount }}"
                    data-pending-approvals="{{ $pendingApprovalsCount }}"
                    data-notifications-url="{{ $notificationsCountUrl }}"
                    @if ($user)
                        data-user-name="{{ $user->name }}"
                        data-user-profession="{{ $user->profession ?: 'Freelancer Digital' }}"
                        data-user-initials="{{ $userInitials }}"
                    @endif
                    class="{{ $isViewportChatRoute ? 'flex-1 p-0 sm:px-6 sm:py-4 lg:px-8 lg:py-4' : 'flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:pt-5' }}"
                >
                    {{ $slot }}
                </main>

                @persist('sonex-route-skeleton')
                    @include('layouts.partials.route-skeleton')
                @endpersist
            </div>

            @if (! $isViewportChatRoute)
                {{-- NFR Legal & Financial Disclaimer (tampil di seluruh halaman operasional/audit; disembunyikan di layar chat full-viewport agar bebas scroll luar) --}}
                <footer class="border-t-2 border-[#1C1B1B]/10 bg-[#FFFBF4] px-4 py-3.5 sm:px-6 lg:px-8">
                    <div class="flex flex-col gap-1 text-xs text-[#77716C] sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            <span class="font-extrabold text-[#1C1B1B]">Disclaimer:</span>
                            Analisis kontrak, audit risiko brief, dan estimasi biaya oleh AI SONEX bersifat bantuan awal dan bukan nasihat hukum atau finansial resmi.
                        </p>
                        <p class="shrink-0 font-mono text-[11px] font-medium text-[#77716C]">SONEX · Human-in-the-Loop Back-Office</p>
                    </div>
                </footer>
            @endif
        </div>

        @if ($showGlobalSolveDrawer)
            {{-- Backdrop Drawer Solve untuk Layar < xl (CSS-driven agar langsung tampil saat window diperkecil dari desktop) --}}
            <div
                aria-hidden="true"
                @click="setSolveDrawer(false)"
                data-solve-backdrop
                class="fixed inset-0 z-40 bg-[#1C1B1B]/45 opacity-0 pointer-events-none xl:hidden"
            >
                <div data-solve-backdrop-blur class="absolute inset-0 backdrop-blur-xs"></div>
            </div>

            {{-- Global Side Panel Solve (1 rigid sheet glide matching reference video, responsif penuh di semua lebar window) --}}
            <aside
                x-cloak
                data-solve-drawer
                data-lenis-prevent
                aria-label="Panel Asisten AI Solve"
                :aria-hidden="!solveDrawerOpen"
                :inert="!solveDrawerOpen"
                :data-ready="solveDrawerReady ? 'true' : 'false'"
                :data-open="solveDrawerOpen ? 'true' : 'false'"
                class="sonex-solve-panel fixed inset-y-0 right-0 z-50 flex flex-col overflow-hidden pointer-events-none w-full max-w-full p-0 sm:w-[400px] sm:max-w-[92vw] xl:sticky xl:top-3.5 xl:z-30 xl:my-3.5 xl:h-[calc(100dvh-1.75rem+4px)] xl:w-0 xl:max-w-none xl:shrink-0"
            >
                <div
                    data-solve-drawer-card
                    class="flex h-full w-full max-w-full shrink-0 flex-col overflow-hidden border-l-0 border-[#1C1B1B] bg-white shadow-2xl sm:w-[396px] sm:max-w-[92vw] sm:border-l-2 xl:mb-1 xl:mr-1 xl:h-[calc(100%-4px)] xl:rounded-3xl xl:border-2 xl:shadow-[4px_4px_0_#1C1B1B]"
                >
                    <div data-solve-header class="flex h-16 shrink-0 items-center justify-between gap-2 border-b-2 border-[#1C1B1B]/10 bg-[#FFFBF4] px-4">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-sm font-black tracking-tight text-[#1C1B1B]">Solve</span>
                                    <span class="h-2 w-2 rounded-full border border-[#1C1B1B] {{ $geminiConfigured ? 'bg-[#60B2AB]' : 'bg-[#FFD56C]' }}"></span>
                                </div>
                                <p class="truncate text-[11px] font-medium text-[#77716C]">
                                    {{ $globalSolveProject ? 'Proyek: '.$globalSolveProject->title : 'Konteks: Semua Proyek' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1.5">
                            <a
                                href="{{ route('assistant.index') }}"
                                @click="setSolveDrawer(false)"
                                title="Buka halaman penuh Asisten AI"
                                class="inline-flex h-8 items-center rounded-xl border-2 border-transparent px-2 text-[11px] font-bold text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-white hover:text-[#1C1B1B]"
                            >
                                Penuh ↗
                            </a>
                            <button
                                type="button"
                                @click="setSolveDrawer(false)"
                                aria-label="Tutup panel Solve"
                                title="Tutup panel Solve (Esc)"
                                class="neo-btn inline-flex h-8 w-8 items-center justify-center rounded-xl bg-white text-[#1C1B1B] hover:bg-[#FFE8E3]"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div data-solve-body class="min-h-0 flex-1 overflow-hidden">
                        <livewire:agent.copilot-assistant
                            :project-id="$globalSolveProjectId"
                            :embedded="true"
                            :key="'global-solve-drawer-'.($globalSolveProjectId ?? 'all')"
                        />
                    </div>
                </div>
            </aside>

            @php
                $avatarFirstName = '';
                if ($user && filled(trim((string) $user->name))) {
                    $nameParts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
                    $avatarFirstName = (string) ($nameParts[0] ?? '');
                }
            @endphp
            {{-- Floating Draggable Solve AI Mascot Avatar (terhubung langsung ke drawer Solve yang sudah ada) --}}
            <button
                type="button"
                data-sonex-ai-avatar
                data-user-name="{{ $avatarFirstName }}"
                x-show="!solveDrawerOpen"
                x-transition:enter="transition duration-300 delay-150 ease-[cubic-bezier(0.34,1.56,0.64,1)]"
                x-transition:enter-start="opacity-0 scale-75"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-75"
                @click="setSolveDrawer(true)"
                aria-label="Buka panel Asisten AI Solve. Tekan tombol panah untuk menggeser posisi avatar."
                title="Tanya Solve (klik untuk membuka, seret untuk memindahkan)"
                class="sonex-ai-avatar rounded-full focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-[#1C1B1B]"
            >
                <span data-sonex-ai-greeting class="sonex-ai-greeting rounded-2xl px-3.5 py-2.5" aria-hidden="true">
                    <span data-sonex-ai-greeting-title class="block text-xs font-black tracking-tight text-[#1C1B1B]">
                        {{ $avatarFirstName !== '' ? 'Hallo, '.$avatarFirstName.'!' : 'Hallo!' }}
                    </span>
                    <span data-sonex-ai-greeting-body class="mt-0.5 block text-[11px] font-semibold leading-snug text-[#5C5550]">
                        Senang melihatmu kembali. Siap melanjutkan aktivitas hari ini?
                    </span>
                </span>
                <span data-avatar-burp-bubble class="sonex-ai-mini-bubble rounded-xl px-2 py-0.5 text-[11px] font-black tracking-tight" aria-hidden="true">
                    urp!
                </span>
                <span class="sonex-ai-avatar-label rounded-xl px-3 py-1.5 text-xs font-black tracking-tight" aria-hidden="true">
                    ✦ Tanya Solve
                </span>
                <span data-sonex-ai-magnet class="block">
                    <span class="sonex-ai-avatar-float block">
                        <span data-avatar-head class="sonex-ai-avatar-shell">
                            <svg viewBox="0 0 80 80" class="h-full w-full overflow-visible" aria-hidden="true">
                                {{-- Hard offset ink shadow --}}
                                <rect x="15" y="25" width="54" height="44" rx="22" fill="#1C1B1B" />
                                {{-- Antenna stem & animated yellow sparkle star --}}
                                <line x1="40" y1="22" x2="40" y2="11" stroke="#1C1B1B" stroke-width="3.5" stroke-linecap="round" />
                                <g data-avatar-sparkle class="sonex-ai-avatar-sparkle">
                                    <path d="M40 2 L42.8 7.4 L48.5 10 L42.8 12.6 L40 18 L37.2 12.6 L31.5 10 L37.2 7.4 Z" fill="#FFD56C" stroke="#1C1B1B" stroke-width="2.2" stroke-linejoin="round" />
                                </g>
                                {{-- Side ear pods --}}
                                <rect data-avatar-ear="left" x="5" y="37" width="10" height="16" rx="5" fill="#FF7E67" stroke="#1C1B1B" stroke-width="3" />
                                <rect data-avatar-ear="right" x="65" y="37" width="10" height="16" rx="5" fill="#FFD56C" stroke="#1C1B1B" stroke-width="3" />
                                {{-- Helmet body (Teal matching ElectroDoodle planet) --}}
                                <rect x="11" y="21" width="58" height="44" rx="22" fill="#60B2AB" stroke="#1C1B1B" stroke-width="3.2" />
                                {{-- Gloss highlight dot --}}
                                <path d="M23 28.5 C26.5 26 32 26 35 27" fill="none" stroke="#FFFBF4" stroke-width="3" stroke-linecap="round" opacity="0.7" />
                                {{-- Cream visor face screen --}}
                                <rect x="19" y="29.5" width="42" height="27" rx="13.5" fill="#FFFBF4" stroke="#1C1B1B" stroke-width="2.8" />
                                {{-- Hidden sweat drop (shown only during panic/scared/nervous drag reactions) --}}
                                <path data-avatar-sweat d="M61 30 Q65 36.5 61 39 Q57 36.5 61 30 Z" fill="#7DD3FC" stroke="#1C1B1B" stroke-width="1.8" stroke-linejoin="round" />
                                {{-- Rosy coral cheeks --}}
                                <ellipse data-avatar-cheek="left" cx="26.5" cy="47.5" rx="3.8" ry="2.3" fill="#FF7E67" opacity="0.8" />
                                <ellipse data-avatar-cheek="right" cx="53.5" cy="47.5" rx="3.8" ry="2.3" fill="#FF7E67" opacity="0.8" />
                                {{-- Blinking expressive eyes (outer: tracking offset, inner: pose rotation/scale, per-eye: blink in place) --}}
                                <g data-avatar-eyes>
                                    <g data-avatar-eyes-pose>
                                        <g data-avatar-eye="left">
                                            <ellipse class="sonex-ai-avatar-eye" cx="31.5" cy="41.5" rx="3.1" ry="3.7" fill="#1C1B1B" />
                                            <circle cx="32.6" cy="40.1" r="1.15" fill="#FFFBF4" />
                                        </g>
                                        <g data-avatar-eye="right">
                                            <ellipse class="sonex-ai-avatar-eye" cx="48.5" cy="41.5" rx="3.1" ry="3.7" fill="#1C1B1B" />
                                            <circle cx="49.6" cy="40.1" r="1.15" fill="#FFFBF4" />
                                        </g>
                                    </g>
                                </g>
                                {{-- Cheerful smile --}}
                                <path data-avatar-smile d="M35.5 47 Q40 51.5 44.5 47" fill="none" stroke="#1C1B1B" stroke-width="2.6" stroke-linecap="round" />
                                {{-- Live readiness badge --}}
                                <circle cx="62" cy="24" r="6.5" fill="{{ $geminiConfigured ? '#FFD56C' : '#FF7E67' }}" stroke="#1C1B1B" stroke-width="2.4" />
                            </svg>
                        </span>
                    </span>
                </span>
            </button>
            <div data-sonex-ai-avatar-live class="sr-only" aria-live="polite"></div>
        @endif
    </div>
    <x-welcome-screen :user="$user" />
    @livewireScripts
</body>
</html>
