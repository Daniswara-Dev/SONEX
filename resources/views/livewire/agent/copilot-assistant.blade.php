<div
    @if (! $embedded)
        x-data="sonexSolveSidebar()"
        x-effect="const nextOverflow = mobileOpen ? 'hidden' : ''; if (document.documentElement.style.overflow !== nextOverflow) document.documentElement.style.overflow = nextOverflow;"
        x-on:keydown.escape.window="closeConversationMenu(); closeRenameModal(); mobileOpen = false;"
        x-on:livewire:navigating.window="mobileOpen = false; document.documentElement.style.overflow = '';"
    @endif
    class="{{ $embedded ? 'flex h-full min-h-0 flex-col' : 'flex h-[calc(100dvh-4rem)] min-h-[380px] w-full flex-col overflow-hidden bg-white sm:mx-auto sm:h-[calc(100dvh-6rem)] sm:min-h-[460px] sm:max-w-[1440px] sm:flex-row sm:rounded-3xl sm:border-2 sm:border-[#1C1B1B] sm:shadow-[4px_4px_0_#1C1B1B] lg:h-[calc(100dvh-7.25rem)] lg:min-h-[500px]' }}"
>
    @if (! $embedded)
        {{-- PANEL KIRI SOLVE (EXPANDED 252px <-> COLLAPSED ICON RAIL 52px ALA CHATGPT) --}}
        <aside
            data-solve-sidebar
            :data-ready="ready ? 'true' : 'false'"
            :data-collapsed="collapsed ? 'true' : 'false'"
            :class="collapsed ? 'w-[52px]' : 'w-[252px]'"
            class="relative hidden shrink-0 flex-col border-r-2 border-[#1C1B1B] bg-[#FFFBF4] transition-[width] duration-200 ease-out lg:flex"
        >
            {{-- MODE EXPANDED --}}
            <div data-solve-expanded-panel x-show="!collapsed" class="flex h-full min-h-0 flex-col">
                {{-- Header Panel --}}
                <div class="flex shrink-0 items-center justify-between px-3 pt-3 pb-2">
                    <div class="flex items-center gap-2 pl-1">
                        <span class="flex h-7 w-7 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                            </svg>
                        </span>
                        <span class="text-sm font-black tracking-tight text-[#1C1B1B]">Solve</span>
                    </div>

                    <div class="flex items-center gap-0.5">
                        <button
                            type="button"
                            @click="toggleSearch()"
                            title="Cari obrolan"
                            aria-label="Cari obrolan"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl border-2 border-transparent text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            @click="collapse()"
                            title="Perkecil panel"
                            aria-label="Perkecil panel Solve"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl border-2 border-transparent text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="16" rx="3" />
                                <path stroke-linecap="round" d="M9 4v16" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Kotak Pencarian Ringkas --}}
                <div x-show="searchOpen" style="display: none;" class="px-2.5 pb-2">
                    <div class="relative">
                        <input
                            x-ref="searchInput"
                            type="text"
                            wire:model.live.debounce.250ms="searchQuery"
                            placeholder="Cari di Recents..."
                            class="neo-input-sm w-full rounded-xl py-1.5 pr-7 pl-3 text-xs font-medium"
                        >
                        @if (trim($searchQuery) !== '')
                            <button
                                type="button"
                                wire:click="$set('searchQuery', '')"
                                aria-label="Hapus pencarian"
                                class="absolute top-1/2 right-2 -translate-y-1/2 text-[11px] font-bold text-[#77716C] hover:text-[#1C1B1B]"
                            >
                                ✕
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Tombol New Chat --}}
                <div class="shrink-0 px-2.5 pb-2">
                    <button
                        type="button"
                        wire:click="startNewChat"
                        class="neo-btn flex w-full items-center gap-2.5 rounded-xl bg-[#FFD56C] px-3 py-2 text-xs font-black text-[#1C1B1B]"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v3A2.25 2.25 0 0117.25 19.5H6.75A2.25 2.25 0 014.5 17.25V6.75A2.25 2.25 0 016.75 4.5h3" />
                        </svg>
                        <span>New chat</span>
                    </button>
                </div>

                {{-- Daftar Pinned & Recents --}}
                <div class="min-h-0 flex-1 overflow-y-auto px-2 pb-3">
                    @if ($pinnedConversations->isNotEmpty())
                        <div x-ref="pinnedSection" class="mt-2">
                            <p class="px-2.5 pb-1 text-[10px] font-black tracking-wider text-[#77716C] uppercase">Pinned</p>
                            <div class="space-y-0.5">
                                @foreach ($pinnedConversations as $conv)
                                    @include('livewire.agent.partials.conversation-item', ['conv' => $conv, 'activeConversation' => $activeConversation])
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div x-ref="recentsSection" class="mt-3">
                        <p class="px-2.5 pb-1 text-[10px] font-black tracking-wider text-[#77716C] uppercase">Recents</p>
                        @if ($recentConversations->isNotEmpty())
                            <div class="space-y-0.5">
                                @foreach ($recentConversations as $conv)
                                    @include('livewire.agent.partials.conversation-item', ['conv' => $conv, 'activeConversation' => $activeConversation])
                                @endforeach
                            </div>
                        @elseif ($pinnedConversations->isEmpty())
                            <p class="px-2.5 py-2 text-[11px] font-medium text-[#77716C]">
                                {{ trim($searchQuery) !== '' ? 'Obrolan tidak ditemukan.' : 'Belum ada riwayat chat.' }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- MODE COLLAPSED ICON RAIL (52px, HOVER AREA SWAP IKON SOLVE -> BUKA SIDEBAR + CURSOR E-RESIZE) --}}
            <div
                data-solve-collapsed-rail
                x-show="collapsed"
                style="display: none;"
                @mouseenter="railHovered = true"
                @mouseleave="railHovered = false"
                class="flex h-full flex-col items-center py-2.5 select-none"
            >
                {{-- Ikon Atas: Solve (Normal) -> Buka Sidebar (Saat Kursor di Area Rail) --}}
                <div class="group/tip relative">
                    <button
                        type="button"
                        @click="expand()"
                        aria-label="Buka panel Solve"
                        class="inline-flex h-9 w-9 cursor-e-resize items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] transition hover:bg-[#FFF5D6]"
                    >
                        <svg x-show="!railHovered" class="h-4 w-4 text-[#1C1B1B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                        <svg x-show="railHovered" style="display: none;" class="h-4 w-4 text-[#1C1B1B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="3" />
                            <path stroke-linecap="round" d="M9 4v16" />
                        </svg>
                    </button>
                    <span class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-40 ml-2 -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-[11px] font-bold opacity-0 transition group-hover/tip:opacity-100">
                        Buka sidebar
                    </span>
                </div>

                {{-- Ikon Aksi Vertikal --}}
                <div class="mt-2.5 flex flex-col items-center gap-1.5">
                    <div class="group/tip relative">
                        <button
                            type="button"
                            wire:click="startNewChat"
                            aria-label="New chat"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border-2 border-transparent text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v3A2.25 2.25 0 0117.25 19.5H6.75A2.25 2.25 0 014.5 17.25V6.75A2.25 2.25 0 016.75 4.5h3" />
                            </svg>
                        </button>
                        <span class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-40 ml-2 -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-[11px] font-bold opacity-0 transition group-hover/tip:opacity-100">
                            New chat
                        </span>
                    </div>

                    <div class="group/tip relative">
                        <button
                            type="button"
                            @click="expandAndSearch()"
                            aria-label="Cari chat"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border-2 border-transparent text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                        <span class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-40 ml-2 -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-[11px] font-bold opacity-0 transition group-hover/tip:opacity-100">
                            Cari chat
                        </span>
                    </div>

                    <div class="group/tip relative">
                        <button
                            type="button"
                            @click="expandToSection('pinned')"
                            aria-label="Pinned"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border-2 border-transparent text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 3l5 5-3 3 1 5-4-4-5 5-1-1 5-5-4-4 5 1 3-3z" />
                            </svg>
                        </button>
                        <span class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-40 ml-2 -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-[11px] font-bold opacity-0 transition group-hover/tip:opacity-100">
                            Pinned
                        </span>
                    </div>

                    <div class="group/tip relative">
                        <button
                            type="button"
                            @click="expandToSection('recents')"
                            aria-label="Recents"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border-2 border-transparent text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                            </svg>
                        </button>
                        <span class="neo-tooltip pointer-events-none absolute top-1/2 left-full z-40 ml-2 -translate-y-1/2 whitespace-nowrap rounded-xl px-2.5 py-1 text-[11px] font-bold opacity-0 transition group-hover/tip:opacity-100">
                            Recents
                        </span>
                    </div>
                </div>

                {{-- Area Kosong Rail: Klik & Kursor e-resize untuk Membuka Panel --}}
                <button
                    type="button"
                    @click="expand()"
                    aria-label="Klik untuk membuka panel Recents"
                    title="Buka sidebar"
                    class="mt-2 w-full flex-1 cursor-e-resize"
                ></button>
            </div>
        </aside>

        {{-- DRAWER MOBILE RECENTS (< LG) — Backdrop & Sheet dipisah agar animasi slide-in/out 100% mulus tanpa terpotong --}}
        <div
            x-show="mobileOpen"
            x-cloak
            x-transition:enter="sonex-chat-t-backdrop-enter"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="sonex-chat-t-backdrop-leave"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileOpen = false"
            aria-hidden="true"
            style="display: none;"
            class="fixed inset-0 z-50 bg-[#1C1B1B]/45 backdrop-blur-xs lg:hidden"
        ></div>

        <aside
            x-show="mobileOpen"
            x-cloak
            x-transition:enter="sonex-chat-t-drawer-enter"
            x-transition:enter-start="-translate-x-full opacity-95"
            x-transition:enter-end="translate-x-0 opacity-100"
            x-transition:leave="sonex-chat-t-drawer-leave"
            x-transition:leave-start="translate-x-0 opacity-100"
            x-transition:leave-end="-translate-x-full opacity-95"
            aria-label="Riwayat obrolan Solve"
            style="display: none;"
            class="fixed inset-y-0 left-0 z-[55] flex h-dvh w-72 max-w-[85vw] flex-col border-r-2 border-[#1C1B1B] bg-[#FFFBF4] shadow-[6px_0_0_#1C1B1B] lg:hidden"
        >
            <div class="flex shrink-0 items-center justify-between border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-3.5 py-3">
                <span class="text-sm font-black text-[#1C1B1B]">Solve · Riwayat</span>
                <button
                    type="button"
                    @click="mobileOpen = false"
                    aria-label="Tutup daftar riwayat"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-white font-bold text-[#1C1B1B] hover:bg-[#FFE8E3]"
                >
                    ✕
                </button>
            </div>
            <div class="shrink-0 space-y-2 p-2.5">
                <button
                    type="button"
                    wire:click="startNewChat"
                    @click="mobileOpen = false"
                    class="neo-btn flex w-full items-center gap-2 rounded-xl bg-[#FFD56C] px-3 py-2 text-xs font-black text-[#1C1B1B]"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v3A2.25 2.25 0 0117.25 19.5H6.75A2.25 2.25 0 014.5 17.25V6.75A2.25 2.25 0 016.75 4.5h3" />
                    </svg>
                    <span>New chat</span>
                </button>
                <div class="relative">
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="searchQuery"
                        placeholder="Cari di Recents..."
                        class="neo-input-sm w-full rounded-xl py-1.5 pr-7 pl-3 text-xs font-medium"
                    >
                    @if (trim($searchQuery) !== '')
                        <button
                            type="button"
                            wire:click="$set('searchQuery', '')"
                            aria-label="Hapus pencarian"
                            class="absolute top-1/2 right-2 -translate-y-1/2 text-[11px] font-bold text-[#77716C] hover:text-[#1C1B1B]"
                        >
                            ✕
                        </button>
                    @endif
                </div>
            </div>
            <div data-lenis-prevent class="min-h-0 flex-1 overflow-y-auto px-2.5 pb-4">
                @if ($pinnedConversations->isNotEmpty())
                    <p class="px-2 pb-1 text-[10px] font-black tracking-wider text-[#77716C] uppercase">Pinned</p>
                    <div class="space-y-0.5">
                        @foreach ($pinnedConversations as $conv)
                            @include('livewire.agent.partials.conversation-item', ['conv' => $conv, 'activeConversation' => $activeConversation])
                        @endforeach
                    </div>
                @endif
                <p class="mt-3 px-2 pb-1 text-[10px] font-black tracking-wider text-[#77716C] uppercase">Recents</p>
                <div class="space-y-0.5">
                    @forelse ($recentConversations as $conv)
                        @include('livewire.agent.partials.conversation-item', ['conv' => $conv, 'activeConversation' => $activeConversation])
                    @empty
                        @if ($pinnedConversations->isEmpty())
                            <p class="px-2 py-2 text-[11px] font-medium text-[#77716C]">
                                {{ trim($searchQuery) !== '' ? 'Obrolan tidak ditemukan.' : 'Belum ada riwayat chat.' }}
                            </p>
                        @endif
                    @endforelse
                </div>
            </div>
        </aside>
    @endif

    {{-- AREA CHAT UTAMA SOLVE --}}
    <div
        x-data="sonexCopilotChat({ uploadUrl: @js($attachmentUploadUrl ?? url('/assistant/attachments')), maxBytes: {{ (int) ($attachmentMaxBytes ?? config('sonex.storage.copilot_attachment_max_bytes', 12 * 1024 * 1024)) }} })"
        x-on:copilot-message-sent.window="jumpToLatest(); $nextTick(() => resizeInput())"
        x-on:copilot-focus-input.window="$nextTick(() => $refs.copilotInput?.focus())"
        x-on:keydown.escape.window="closeAttachMenu(); closeLightbox();"
        class="{{ $embedded ? 'flex min-h-0 flex-1 flex-col overflow-hidden' : 'flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden bg-white sm:rounded-3xl lg:rounded-l-none' }}"
    >
        @if ($embedded)
            {{-- Header Panel Sempit (/chat kanan & drawer mengambang) --}}
            <div x-data="{ recentsOpen: false }" class="flex shrink-0 items-center justify-between gap-2 border-b-2 border-[#1C1B1B]/12 bg-[#FFFBF4] px-3 py-2 sm:px-4 sm:py-2.5">
                <div class="min-w-0">
                    <p class="truncate text-xs font-extrabold text-[#1C1B1B]">
                        {{ $activeConversation?->title ?? 'Diskusi Privat dengan Solve' }}
                    </p>
                    <p class="truncate text-[11px] font-medium text-[#77716C]">
                        Klien tidak pernah melihat obrolan ini
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="startNewChat"
                        title="New chat"
                        aria-label="New chat"
                        class="neo-btn inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#FFD56C] text-[#1C1B1B]"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v3A2.25 2.25 0 0117.25 19.5H6.75A2.25 2.25 0 014.5 17.25V6.75A2.25 2.25 0 016.75 4.5h3" />
                        </svg>
                    </button>

                    <div class="relative" @click.outside="recentsOpen = false">
                        <button
                            type="button"
                            @click="recentsOpen = !recentsOpen"
                            class="neo-btn inline-flex h-7 items-center gap-1 rounded-lg bg-white px-2 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                        >
                            <span>Recents</span>
                            @if ($allEmbeddedConversations->isNotEmpty())
                                <span class="rounded bg-[#FFF5D6] px-1 text-[10px] font-black text-[#1C1B1B] tabular-nums">{{ $allEmbeddedConversations->count() }}</span>
                            @endif
                        </button>

                        <div
                            x-show="recentsOpen"
                            x-transition:enter="sonex-chat-t-menu-enter"
                            x-transition:enter-start="opacity-0 -translate-y-3 scale-[0.93]"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="sonex-chat-t-menu-leave"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.95]"
                            style="display: none;"
                            class="origin-top-right neo-card absolute top-full right-0 z-30 mt-1.5 w-64 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl p-1.5"
                        >
                            <div class="px-2 py-1">
                                <span class="text-[10px] font-black tracking-wider text-[#77716C] uppercase">Recents</span>
                            </div>
                            <div class="max-h-56 space-y-0.5 overflow-y-auto">
                                @forelse ($allEmbeddedConversations as $conv)
                                    <div
                                        wire:key="embedded-conv-{{ $conv->id }}"
                                        class="group flex items-center justify-between gap-1 rounded-xl border-2 px-2 py-1.5 text-xs transition {{ $activeConversation?->id === $conv->id ? 'border-[#1C1B1B] bg-[#1C1B1B] font-extrabold text-[#FFFBF4]' : 'border-transparent text-[#4D4844] hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
                                    >
                                        <button
                                            type="button"
                                            wire:click="selectConversation({{ $conv->id }})"
                                            @click="recentsOpen = false"
                                            class="min-w-0 flex-1 truncate text-left"
                                            title="{{ $conv->title }}"
                                        >
                                            @if ($conv->is_pinned)
                                                <span class="mr-1 text-[10px]">📌</span>
                                            @endif
                                            {{ $conv->title }}
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteConversation({{ $conv->id }})"
                                            aria-label="Hapus obrolan"
                                            class="shrink-0 rounded-md p-1 opacity-100 transition hover:bg-[#FFE8E3] hover:text-[#C93A2B] lg:opacity-0 lg:group-hover:opacity-100 {{ $activeConversation?->id === $conv->id ? 'text-[#FFD56C]' : 'text-[#77716C]' }}"
                                        >
                                            ✕
                                        </button>
                                    </div>
                                @empty
                                    <p class="px-2 py-3 text-center text-[11px] font-medium text-[#77716C]">Belum ada riwayat chat.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Header Halaman Penuh /assistant (Ringkas di HP + Custom Neo-Brutalist Context Picker) --}}
            <div class="flex shrink-0 flex-col gap-2 border-b-2 border-[#1C1B1B] bg-[#FFF5D6]/60 px-3 py-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:px-5 sm:py-3">
                <div class="flex min-w-0 flex-1 items-center gap-2">
                    <button
                        type="button"
                        @click="mobileOpen = true"
                        aria-label="Buka riwayat obrolan Solve"
                        title="Riwayat obrolan"
                        class="neo-btn inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-[#1C1B1B] hover:bg-[#FFF5D6] lg:hidden"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="3" />
                            <path stroke-linecap="round" d="M9 4v16" />
                        </svg>
                    </button>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-sm font-black tracking-tight text-[#1C1B1B]">
                            {{ $activeConversation?->title ?? 'Solve' }}
                        </h2>
                        <p class="hidden truncate text-[11px] font-medium text-[#77716C] sm:block">
                            Diskusi strategi negosiasi, cek tenggat &amp; risiko proyek, atau hitung simulasi biaya add-on.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="startNewChat"
                        aria-label="Mulai obrolan baru"
                        title="New chat"
                        class="neo-btn inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#FFD56C] text-[#1C1B1B] lg:hidden"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v3A2.25 2.25 0 0117.25 19.5H6.75A2.25 2.25 0 014.5 17.25V6.75A2.25 2.25 0 016.75 4.5h3" />
                        </svg>
                    </button>
                </div>

                {{-- Custom Neo-Brutalist Context Picker (anti-overflow di HP & tampilkan nama klien) --}}
                <div
                    x-data="{ contextOpen: false }"
                    @click.outside="contextOpen = false"
                    @keydown.escape.window="contextOpen = false"
                    class="relative min-w-0 shrink-0 sm:w-auto"
                >
                    <button
                        type="button"
                        @click="contextOpen = !contextOpen"
                        :aria-expanded="contextOpen ? 'true' : 'false'"
                        aria-haspopup="listbox"
                        class="neo-btn flex w-full min-w-0 items-center justify-between gap-2 rounded-xl bg-white px-3 py-1.5 text-left text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FFFBF4] sm:w-auto sm:max-w-[280px]"
                    >
                        <span class="flex min-w-0 items-center gap-1.5">
                            <span class="h-2 w-2 shrink-0 rounded-full border border-[#1C1B1B] {{ $activeProject ? 'bg-[#60B2AB]' : 'bg-[#FFD56C]' }}"></span>
                            <span class="truncate">
                                @if ($activeProject)
                                    {{ $activeProject->title }} · {{ $activeProject->client_name }}
                                @else
                                    Konteks: Semua Proyek (Global)
                                @endif
                            </span>
                        </span>
                        <svg
                            class="h-3.5 w-3.5 shrink-0 text-[#4D4844] transition-transform duration-150"
                            :class="contextOpen ? 'rotate-180' : ''"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2.5"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>

                    <div
                        x-show="contextOpen"
                        x-transition:enter="sonex-chat-t-menu-enter"
                        x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.97]"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="sonex-chat-t-menu-leave"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 -translate-y-1.5 scale-[0.97]"
                        style="display: none;"
                        role="listbox"
                        aria-label="Pilih konteks proyek Solve"
                        class="origin-top sm:origin-top-right absolute top-full right-0 left-0 z-40 mt-1.5 overflow-hidden rounded-2xl border-2 border-[#1C1B1B] bg-white p-1.5 shadow-[4px_4px_0_#1C1B1B] sm:left-auto sm:w-80"
                    >
                        <div data-lenis-prevent class="max-h-64 space-y-1 overflow-y-auto">
                            <button
                                type="button"
                                role="option"
                                aria-selected="{{ $selectedProjectFilter === '' ? 'true' : 'false' }}"
                                @click="contextOpen = false; $wire.set('selectedProjectFilter', '')"
                                class="flex w-full items-start justify-between gap-2 rounded-xl border-2 px-3 py-2 text-left transition {{ $selectedProjectFilter === '' ? 'border-[#1C1B1B] bg-[#1C1B1B] text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]' : 'border-transparent text-[#1C1B1B] hover:border-[#1C1B1B] hover:bg-[#FFF5D6]' }}"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-black">Semua Proyek (Global)</p>
                                    <p class="mt-0.5 text-[10px] font-medium {{ $selectedProjectFilter === '' ? 'text-[#E5DFD6]' : 'text-[#77716C]' }}">
                                        Analisis lintas seluruh proyek &amp; tarif Anda
                                    </p>
                                </div>
                                @if ($selectedProjectFilter === '')
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#FFD56C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                @endif
                            </button>

                            @if ($projects->isNotEmpty())
                                <div class="my-1 border-t-2 border-dashed border-[#1C1B1B]/12"></div>
                                <p class="px-2.5 pt-0.5 pb-1 text-[10px] font-black tracking-wider text-[#77716C] uppercase">Konteks Proyek Spesifik</p>
                            @endif

                            @foreach ($projects as $proj)
                                @php
                                    $isSelectedProj = (string) $proj->id === (string) $selectedProjectFilter;
                                @endphp
                                <button
                                    type="button"
                                    role="option"
                                    wire:key="solve-ctx-proj-{{ $proj->id }}"
                                    aria-selected="{{ $isSelectedProj ? 'true' : 'false' }}"
                                    @click="contextOpen = false; $wire.set('selectedProjectFilter', '{{ $proj->id }}')"
                                    class="flex w-full items-start justify-between gap-2 rounded-xl border-2 px-3 py-2 text-left transition {{ $isSelectedProj ? 'border-[#1C1B1B] bg-[#1C1B1B] text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]' : 'border-transparent text-[#1C1B1B] hover:border-[#1C1B1B] hover:bg-[#FFF5D6]' }}"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="line-clamp-2 text-xs font-extrabold leading-snug">{{ $proj->title }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="truncate text-[10px] font-bold {{ $isSelectedProj ? 'text-[#FFD56C]' : 'text-[#4D4844]' }}">
                                                {{ $proj->client_name }}
                                            </span>
                                            @if ($proj->status)
                                                <span class="inline-flex rounded-md border px-1.5 py-0.2 text-[9px] font-black {{ $isSelectedProj ? 'border-white/25 bg-white/15 text-[#FFFBF4]' : 'border-[#1C1B1B]/20 bg-[#FFFBF4] text-[#4D4844]' }}">
                                                    {{ $proj->status->label() }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($isSelectedProj)
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#FFD56C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if (! $geminiConfigured)
            <div class="neo-card-sm mx-4 mt-3 shrink-0 rounded-2xl bg-[#FFF5D6] px-3.5 py-2.5 text-xs font-bold text-[#1C1B1B]">
                Layanan AI belum dikonfigurasi pada server untuk mengaktifkan Solve.
            </div>
        @endif

        @if ($errorMessage)
            <div class="neo-card-sm mx-4 mt-3 shrink-0 rounded-2xl bg-[#FFE8E3] px-3.5 py-2.5 text-xs font-bold text-[#C93A2B]">
                {{ $errorMessage }}
            </div>
        @endif

        <div
            x-show="clientError"
            style="display: none;"
            class="neo-card-sm mx-4 mt-3 shrink-0 rounded-2xl bg-[#FFE8E3] px-3.5 py-2.5 text-xs font-bold text-[#C93A2B]"
            x-text="clientError || ''"
        ></div>

        {{-- Conversation Area with Smart Scroll --}}
        <div class="relative min-h-0 flex-1">
            <div
                x-ref="scrollBox"
                @scroll.passive="onScroll()"
                class="h-full space-y-3 overflow-y-auto p-3 sm:space-y-3.5 sm:p-4 {{ ! $embedded ? 'mx-auto w-full max-w-3xl sm:px-5' : '' }}"
            >
                @forelse ($messages as $msg)
                    <div wire:key="copilot-msg-{{ $msg->id }}" class="flex {{ $msg->role === 'user' ? 'justify-end' : 'justify-start' }}">
                        <div class="{{ $msg->role === 'user' ? 'min-w-0 max-w-[88%] break-words rounded-2xl rounded-tr-sm border-2 border-[#1C1B1B] bg-[#1C1B1B] px-3 py-2 text-xs leading-relaxed text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C] sm:max-w-[85%] sm:px-3.5 sm:py-2.5' : 'min-w-0 max-w-[95%] break-words rounded-2xl rounded-tl-sm border-2 border-[#1C1B1B] bg-[#FFFBF4] px-3 py-2.5 text-xs text-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B] sm:max-w-[92%] sm:px-4 sm:py-3' }}">
                            @if ($msg->role === 'assistant')
                                @php
                                    $activitySummary = $msg->activitySummary();
                                    $activitySteps = $activitySummary !== null ? $msg->activitySteps() : [];
                                @endphp
                                @if ($activitySummary !== null)
                                    <details class="sonex-activity-details mb-2.5 border-b-2 border-dashed border-[#1C1B1B]/12 pb-2">
                                        <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 rounded-lg px-1 py-0.5 text-[11px] font-bold text-[#5C564F] transition hover:bg-[#1C1B1B]/5 hover:text-[#1C1B1B]">
                                            <svg class="h-3.5 w-3.5 shrink-0 text-[#256D67]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                            <span>{{ $activitySummary }}</span>
                                            <svg class="sonex-activity-chevron h-3 w-3 shrink-0 transition-transform duration-150" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                            </svg>
                                        </summary>
                                        <ul class="mt-2 space-y-1.5 rounded-xl border border-[#1C1B1B]/12 bg-white/80 px-2.5 py-2 text-[11px] text-[#4D4844]">
                                            @foreach ($activitySteps as $step)
                                                <li class="flex items-start gap-2">
                                                    <span class="mt-0.5 inline-flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full bg-[#E5F4F2] text-[#256D67]">
                                                        <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                        </svg>
                                                    </span>
                                                    <span class="min-w-0 flex-1 font-semibold leading-snug text-[#1C1B1B]">{{ $step['label'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            @endif

                            @if ($msg->role === 'assistant')
                                <x-markdown :content="$msg->content" />
                            @else
                                @if ($msg->hasAttachment())
                                    @php
                                        $attachmentUrl = route('assistant.attachments.download', ['message' => $msg->id]);
                                    @endphp
                                    <div class="{{ trim((string) $msg->content) !== '' ? 'mb-2' : '' }}">
                                        @if ($msg->attachment_kind === \App\Models\CopilotMessage::ATTACHMENT_IMAGE)
                                            <button
                                                type="button"
                                                @click="openLightbox(@js($attachmentUrl), @js($msg->attachment_name))"
                                                class="block overflow-hidden rounded-xl border border-white/20 bg-white/5"
                                            >
                                                <img
                                                    src="{{ $attachmentUrl }}"
                                                    alt="{{ $msg->attachment_name ?? 'Lampiran foto' }}"
                                                    loading="lazy"
                                                    class="max-h-52 max-w-full rounded-xl object-cover"
                                                >
                                            </button>
                                        @elseif ($msg->attachment_kind === \App\Models\CopilotMessage::ATTACHMENT_VIDEO)
                                            <div class="overflow-hidden rounded-xl border border-white/20 bg-black">
                                                <video
                                                    src="{{ $attachmentUrl }}"
                                                    controls
                                                    preload="metadata"
                                                    class="max-h-56 w-full rounded-xl"
                                                ></video>
                                            </div>
                                        @else
                                            <a
                                                href="{{ $attachmentUrl }}"
                                                class="flex items-center gap-2.5 rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-left text-[#FFFBF4] transition hover:bg-white/15"
                                            >
                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#FFD56C] text-[#1C1B1B]">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                                    </svg>
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate text-[11px] font-bold text-[#FFFBF4]">{{ $msg->attachment_name }}</span>
                                                    <span class="block text-[10px] text-[#E5DFD6]">{{ $msg->formattedAttachmentSize() }}</span>
                                                </span>
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                @if (trim((string) $msg->content) !== '')
                                    <div class="whitespace-pre-line break-words">{{ $msg->content }}</div>
                                @endif
                            @endif

                            <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                                <span class="text-[10px] font-semibold {{ $msg->role === 'user' ? 'text-[#C8C1B8]' : 'text-[#77716C]' }}">
                                    {{ $msg->created_at?->format('H:i') }}
                                </span>

                                @if ($msg->role === 'assistant')
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                        <button
                                            type="button"
                                            x-on:click="copyReply({{ $msg->id }}, @js($msg->content))"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-[#4D4844] transition hover:text-[#1C1B1B]"
                                        >
                                            <svg x-show="copiedMessageId !== {{ $msg->id }}" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75" />
                                            </svg>
                                            <svg x-show="copiedMessageId === {{ $msg->id }}" style="display: none;" class="h-3.5 w-3.5 text-[#256D67]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                            <span
                                                :class="copiedMessageId === {{ $msg->id }} ? 'text-[#256D67] font-black' : ''"
                                                x-text="copiedMessageId === {{ $msg->id }} ? 'Tersalin' : 'Salin'"
                                            ></span>
                                        </button>

                                        @if (! empty($canInsertToChat))
                                            <button
                                                type="button"
                                                x-on:click="window.dispatchEvent(new CustomEvent('sonex-fill-chat-draft', { detail: { text: @js($msg->content) } }))"
                                                class="text-[11px] font-black text-[#1C1B1B] underline decoration-2 decoration-[#FFD56C] underline-offset-2 hover:decoration-[#1C1B1B]"
                                            >
                                                Masukkan ke Chat →
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div x-show="!sending && pendingPrompt === null && pendingOutgoingAttachment === null" class="my-3 rounded-3xl border-2 border-dashed border-[#1C1B1B]/25 bg-[#FFFBF4] p-4 text-center sm:my-6 sm:p-6">
                        <p class="text-sm font-black text-[#1C1B1B]">
                            {{ $activeProject ? 'Tanya Solve soal proyek "'.$activeProject->title.'"' : 'Tanya Solve tentang seluruh proyek Anda' }}
                        </p>
                        <p class="mt-1 text-xs font-medium leading-relaxed text-[#77716C]">
                            Solve membaca data nyata dari database proyek &amp; kalkulator tarif Anda saat diminta.
                        </p>

                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            @if ($activeProject)
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Buatkan draf chat sopan ke klien untuk mengabarkan progres dan mengingatkan sisa kuota revisi.')"
                                    class="neo-btn rounded-xl bg-white px-3 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                >
                                    Draf update progres
                                </button>
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Kalau klien minta tambahan fitur sekitar 4 jam kompleksitas medium, berapa harga add-on sesuai rate card saya?')"
                                    class="neo-btn rounded-xl bg-white px-3 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                >
                                    Hitung simulasi 4 jam
                                </button>
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Jelaskan potensi risiko atau red flag pada kesepakatan awal proyek ini beserta cara mengatasinya.')"
                                    class="neo-btn rounded-xl bg-white px-3 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                >
                                    Bedah risiko kontrak
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Ringkas seluruh proyek aktif saya, proyek mana yang paling dekat deadline dan paling berisiko tinggi?')"
                                    class="neo-btn rounded-xl bg-white px-3 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                >
                                    Ringkasan semua proyek
                                </button>
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Kalau klien baru minta tambah modul laporan 6 jam kompleksitas high, berapa estimasi harga wajar sesuai rate card saya?')"
                                    class="neo-btn rounded-xl bg-white px-3 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                >
                                    Simulasi harga 6 jam
                                </button>
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Bagaimana strategi menolak permintaan revisi gratis yang sudah melewati batas kuota tanpa merusak hubungan dengan klien?')"
                                    class="neo-btn rounded-xl bg-white px-3 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                >
                                    Tips negosiasi revisi
                                </button>
                            @endif
                        </div>
                    </div>
                @endforelse

                {{-- Optimistic User Bubble saat menunggu respons AI --}}
                <div
                    x-show="pendingPrompt !== null || pendingOutgoingAttachment !== null"
                    style="display: none;"
                    class="flex justify-end"
                >
                    <div class="max-w-[85%] rounded-2xl rounded-tr-sm border-2 border-[#1C1B1B] bg-[#1C1B1B] px-3.5 py-2.5 text-xs leading-relaxed text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]">
                        <div x-show="pendingOutgoingAttachment !== null" class="mb-2">
                            <div x-show="pendingOutgoingAttachment?.kind === 'image' && pendingOutgoingAttachment?.previewUrl" class="relative overflow-hidden rounded-xl border border-white/15">
                                <img
                                    :src="pendingOutgoingAttachment?.previewUrl || ''"
                                    :alt="pendingOutgoingAttachment?.name || ''"
                                    class="max-h-48 w-full object-cover opacity-80"
                                >
                            </div>
                            <div
                                x-show="pendingOutgoingAttachment && !(pendingOutgoingAttachment.kind === 'image' && pendingOutgoingAttachment.previewUrl)"
                                class="flex items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-2.5 py-2"
                            >
                                <span class="text-xs font-semibold text-zinc-200" x-text="pendingOutgoingAttachment?.kind === 'video' ? '🎥' : '📄'"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[11px] font-semibold text-white" x-text="pendingOutgoingAttachment?.name || ''"></p>
                                    <p class="text-[10px] text-zinc-300" x-text="pendingOutgoingAttachment?.formattedSize || ''"></p>
                                </div>
                            </div>
                            <div x-show="uploadProgress > 0 && uploadProgress < 100" class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-white/15">
                                <div class="h-full rounded-full bg-[#60B2AB] transition-all duration-150" :style="`width: ${uploadProgress}%`"></div>
                            </div>
                        </div>

                        <div x-show="Boolean(pendingPrompt)" class="whitespace-pre-line break-words" x-text="pendingPrompt || ''"></div>
                        <div class="mt-2 flex items-center justify-end gap-1.5">
                            <span class="text-[10px] text-[#C8C1B8]" x-text="pendingTime"></span>
                        </div>
                    </div>
                </div>

                {{-- Animasi Thinking / Loading AI (ApplePulseDots + Live Activity Stream) saat Solve memproses --}}
                <div
                    x-show="sending"
                    style="display: none;"
                    class="flex justify-start"
                    role="status"
                    aria-live="polite"
                >
                    <div class="inline-flex max-w-[92%] items-center gap-3 rounded-2xl rounded-tl-sm border-2 border-[#1C1B1B] bg-[#FFF5D6] px-4 py-3 text-xs text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]">
                        <span class="inline-flex shrink-0 items-center gap-2" aria-hidden="true">
                            <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                            <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                            <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                        </span>
                        <span
                            x-show="uploadStage !== ''"
                            x-text="uploadStage"
                            class="sonex-thinking-shimmer font-bold"
                        ></span>
                        <span
                            x-show="uploadStage === ''"
                            x-ref="aiStatusEl"
                            wire:stream.replace="aiStatus"
                            class="sonex-thinking-shimmer font-bold"
                        >Memahami pertanyaan…</span>
                    </div>
                </div>
            </div>

            {{-- Floating Jump-to-Latest Pill --}}
            <button
                type="button"
                x-show="hasUnseenBelow"
                x-transition:enter="sonex-chat-t-btn-enter"
                x-transition:enter-start="opacity-0 translate-y-2 scale-90"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="sonex-chat-t-btn-leave"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 scale-90"
                @click="jumpToLatest()"
                style="display: none;"
                class="neo-btn absolute right-4 bottom-3 inline-flex items-center gap-1 rounded-full bg-[#1C1B1B] px-3 py-1.5 text-[11px] font-black text-[#FFD56C]"
            >
                <span>↓ Pesan terbaru</span>
            </button>
        </div>

        {{-- Stable Bottom Composer with Auto-Resize & Multimodal Attachment (+) --}}
        <form @submit.prevent="submitPrompt()" class="shrink-0 border-t-2 border-[#1C1B1B]/12 bg-[#FFFBF4] p-2.5 sm:p-3">
            <div class="{{ ! $embedded ? 'mx-auto w-full max-w-3xl' : '' }}">
                {{-- Pratinjau Lampiran Terpilih --}}
                <div
                    x-show="pendingAttachment !== null"
                    style="display: none;"
                    class="mb-2 flex items-center justify-between gap-2.5 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-3 py-2 text-xs"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <img
                            x-show="pendingAttachment?.kind === 'image' && pendingAttachment?.previewUrl"
                            :src="pendingAttachment?.previewUrl || ''"
                            :alt="pendingAttachment?.name || ''"
                            class="h-10 w-10 shrink-0 rounded-xl border-2 border-[#1C1B1B] object-cover"
                        >
                        <span
                            x-show="pendingAttachment && !(pendingAttachment.kind === 'image' && pendingAttachment.previewUrl)"
                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#1C1B1B] text-[#FFD56C]"
                        >
                            <svg x-show="pendingAttachment?.kind === 'video'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                            <svg x-show="pendingAttachment?.kind !== 'video'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-extrabold text-[#1C1B1B]" x-text="pendingAttachment?.name || ''"></p>
                            <p class="text-[10px] font-semibold text-[#4D4844]">
                                <span x-text="pendingAttachment?.kind === 'image' ? 'Foto' : (pendingAttachment?.kind === 'video' ? 'Video' : 'Dokumen')"></span>
                                ·
                                <span x-text="pendingAttachment?.formattedSize || ''"></span>
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="clearPendingAttachment()"
                        :disabled="sending"
                        aria-label="Hapus lampiran terpilih"
                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-transparent font-bold text-[#1C1B1B] transition hover:border-[#1C1B1B] hover:bg-white disabled:opacity-40"
                    >
                        ✕
                    </button>
                </div>

                <div class="flex items-end gap-2">
                    {{-- Tombol + Lampiran (Dokumen / Foto & Video) --}}
                    <div class="relative shrink-0" @click.outside="closeAttachMenu()">
                        <button
                            type="button"
                            @click="toggleAttachMenu()"
                            :disabled="sending"
                            aria-label="Lampirkan foto, video, atau dokumen untuk Solve"
                            :aria-expanded="attachMenuOpen"
                            class="neo-btn inline-flex h-[42px] w-[42px] items-center justify-center rounded-xl bg-white text-[#1C1B1B] hover:bg-[#FFF5D6] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg class="h-5 w-5 transition-transform duration-150" :class="attachMenuOpen ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                        </button>

                        <div
                            x-show="attachMenuOpen"
                            x-transition:enter="sonex-chat-t-menu-enter"
                            x-transition:enter-start="opacity-0 scale-90 -translate-x-2 translate-y-4"
                            x-transition:enter-end="opacity-100 scale-100 translate-x-0 translate-y-0"
                            x-transition:leave="sonex-chat-t-menu-leave"
                            x-transition:leave-start="opacity-100 scale-100 translate-x-0 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-90 -translate-x-2 translate-y-3"
                            style="display: none;"
                            role="menu"
                            class="origin-bottom-left absolute bottom-full left-0 z-30 mb-2 w-48 overflow-hidden rounded-2xl border-2 border-[#1C1B1B] bg-[#1C1B1B] p-1.5 text-xs text-[#FFFBF4] shadow-[4px_4px_0_#FFD56C]"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                @click="triggerFilePicker('doc')"
                                class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FFFBF4] transition hover:bg-white/12"
                            >
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#FFD56C] text-[#1C1B1B]">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                    </svg>
                                </span>
                                <span>Dokumen</span>
                            </button>

                            <button
                                type="button"
                                role="menuitem"
                                @click="triggerFilePicker('media')"
                                class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FFFBF4] transition hover:bg-white/12"
                            >
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#60B2AB] text-[#1C1B1B]">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                </span>
                                <span>Foto &amp; Video</span>
                            </button>
                        </div>

                        <input
                            x-ref="docInput"
                            type="file"
                            accept=".pdf,.docx,.txt,.md,.csv,.json"
                            @change="handleFileSelected($event, 'doc')"
                            class="hidden"
                        >
                        <input
                            x-ref="mediaInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                            @change="handleFileSelected($event, 'media')"
                            class="hidden"
                        >
                    </div>

                    <textarea
                        x-ref="copilotInput"
                        x-model="draft"
                        x-on:input="window.sonexAutoResize && window.sonexAutoResize($el)"
                        x-on:paste="handlePaste($event)"
                        x-on:keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); submitPrompt(); }"
                        rows="1"
                        placeholder="Tanya Solve"
                        class="neo-input-sm block min-h-[42px] max-h-36 w-full resize-none overflow-y-hidden rounded-xl px-3.5 py-2.5 text-xs font-medium leading-relaxed"
                    ></textarea>
                    <button
                        type="submit"
                        :disabled="sending || (!draft.trim() && !pendingAttachment)"
                        class="neo-btn inline-flex h-[42px] shrink-0 items-center justify-center rounded-xl bg-[#FF7E67] px-3 text-xs font-black text-[#1C1B1B] disabled:cursor-not-allowed disabled:opacity-60 sm:px-4"
                    >
                        <span x-show="!sending">Tanya</span>
                        <span x-show="sending" style="display: none;" class="inline-flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 animate-spin text-[#1C1B1B]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span class="sr-only">Mengirim…</span>
                        </span>
                    </button>
                </div>
                <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-[11px] font-semibold text-[#77716C]">
                    <label class="inline-flex cursor-pointer items-center gap-1.5">
                        <input type="checkbox" wire:model="maskPii" class="h-3.5 w-3.5 rounded border-2 border-[#1C1B1B] accent-[#60B2AB]">
                        <span>Auto-Masking PII aktif</span>
                    </label>
                </div>
            </div>
        </form>

        {{-- Lightbox Foto Lampiran Solve --}}
        <div wire:ignore>
            <div
                x-show="lightboxImage !== null"
                x-transition:enter="sonex-chat-t-backdrop-enter"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="sonex-chat-t-backdrop-leave"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="closeLightbox()"
                style="display: none;"
                class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-950/85 p-4 backdrop-blur-xs"
            >
                <div
                    x-show="lightboxImage !== null"
                    x-transition:enter="sonex-chat-t-modal-enter"
                    x-transition:enter-start="opacity-0 scale-[0.9] translate-y-6"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="sonex-chat-t-modal-leave"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-[0.92] translate-y-5"
                    @click.stop
                    class="relative flex max-h-[90vh] max-w-4xl flex-col items-center gap-3"
                >
                    <div class="flex w-full items-center justify-between gap-4 text-xs text-white">
                        <span class="truncate font-medium" x-text="lightboxImage?.name || ''"></span>
                        <button
                            type="button"
                            @click="closeLightbox()"
                            aria-label="Tutup pratinjau foto"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/15 text-white transition hover:bg-white/25"
                        >
                            ✕
                        </button>
                    </div>
                    <img
                        :src="lightboxImage?.url || ''"
                        :alt="lightboxImage?.name || ''"
                        class="max-h-[82vh] max-w-full rounded-2xl object-contain shadow-2xl"
                    >
                </div>
            </div>
        </div>
    </div>

    @if (! $embedded)
        {{-- Menu Konteks Item Recents (Pin / Ganti Nama / Hapus) & Modal Ganti Nama (Isolated via wire:ignore) --}}
        <div wire:ignore>
            <div
                x-show="menuConversation !== null"
                x-transition:enter="sonex-chat-t-menu-backdrop-enter"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="sonex-chat-t-menu-backdrop-leave"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="closeConversationMenu()"
                style="display: none;"
                class="fixed inset-0 z-[60]"
            >
                <div
                    x-show="menuConversation !== null"
                    x-transition:enter="sonex-chat-t-menu-enter"
                    x-transition:enter-start="opacity-0 scale-[0.92] -translate-y-3.5"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="sonex-chat-t-menu-leave"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-[0.94] -translate-y-2.5"
                    @click.stop
                    :style="menuConversation ? `left: ${menuConversation.x}px; top: ${menuConversation.y}px;` : ''"
                    role="menu"
                    class="origin-top fixed w-44 overflow-hidden rounded-2xl border-2 border-[#1C1B1B] bg-[#1C1B1B] p-1.5 text-xs text-[#FFFBF4] shadow-[4px_4px_0_#FFD56C]"
                >
                    <button
                        type="button"
                        role="menuitem"
                        @click="menuConversation && $wire.togglePinConversation(menuConversation.id); closeConversationMenu();"
                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FFFBF4] transition hover:bg-white/12"
                    >
                        <svg class="h-4 w-4 shrink-0 text-[#FFD56C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 3l5 5-3 3 1 5-4-4-5 5-1-1 5-5-4-4 5 1 3-3z" />
                        </svg>
                        <span x-text="menuConversation?.isPinned ? 'Lepas pin' : 'Pin obrolan'"></span>
                    </button>

                    <button
                        type="button"
                        role="menuitem"
                        @click="openRenameModal()"
                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FFFBF4] transition hover:bg-white/12"
                    >
                        <svg class="h-4 w-4 shrink-0 text-[#60B2AB]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                        </svg>
                        <span>Ganti nama</span>
                    </button>

                    <div class="my-1 border-t border-white/15"></div>

                    <button
                        type="button"
                        role="menuitem"
                        @click="menuConversation && $wire.deleteConversation(menuConversation.id); closeConversationMenu();"
                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FF7E67] transition hover:bg-[#FF7E67]/15"
                    >
                        <svg class="h-4 w-4 shrink-0 text-[#FF7E67]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                        </svg>
                        <span>Hapus</span>
                    </button>
                </div>
            </div>

            {{-- Modal Ganti Nama Obrolan --}}
            <div
                x-show="renameModal !== null"
                x-transition:enter="sonex-chat-t-backdrop-enter"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="sonex-chat-t-backdrop-leave"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="closeRenameModal()"
                style="display: none;"
                class="fixed inset-0 z-[60] flex items-center justify-center bg-[#1C1B1B]/50 p-4 backdrop-blur-xs"
            >
                <form
                    x-show="renameModal !== null"
                    x-transition:enter="sonex-chat-t-modal-enter"
                    x-transition:enter-start="opacity-0 scale-[0.93] translate-y-7 blur-[2px]"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0 blur-0"
                    x-transition:leave="sonex-chat-t-modal-leave"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-[0.95] translate-y-5"
                    @submit.prevent="submitRename()"
                    @click.stop
                    role="dialog"
                    aria-modal="true"
                    aria-label="Ganti nama obrolan"
                    class="w-full max-w-xs rounded-3xl border-2 border-[#1C1B1B] bg-white p-5 shadow-[6px_6px_0_#1C1B1B]"
                >
                    <h3 class="text-sm font-black text-[#1C1B1B]">Ganti nama obrolan</h3>
                    <input
                        x-ref="renameInput"
                        type="text"
                        maxlength="120"
                        :value="renameModal?.title || ''"
                        @input="if (renameModal) renameModal.title = $event.target.value"
                        class="neo-input-sm mt-3 w-full rounded-xl px-3 py-2 text-xs font-semibold"
                        placeholder="Judul obrolan..."
                    >
                    <div class="mt-4 flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="closeRenameModal()"
                            class="rounded-xl px-3 py-1.5 text-xs font-bold text-[#77716C] transition hover:bg-[#FFFBF4] hover:text-[#1C1B1B]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="savingRename || !(renameModal?.title || '').trim()"
                            class="neo-btn rounded-xl bg-[#FFD56C] px-3.5 py-1.5 text-xs font-black text-[#1C1B1B] disabled:opacity-50"
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
