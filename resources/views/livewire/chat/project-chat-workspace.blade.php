<div class="sonex-chat-scope mx-auto flex h-full min-h-0 w-full max-w-[1600px] flex-col">
    @if ($statusBanner)
        <div class="sonex-chat-banner-in neo-card-sm mx-3 mt-2 mb-2 flex shrink-0 items-center justify-between rounded-2xl bg-[#E5F4F2] px-4 py-2.5 text-xs font-bold text-[#1C1B1B] sm:mx-0 sm:mt-0 sm:mb-3">
            <span>{{ $statusBanner }}</span>
            <button type="button" wire:click="$set('statusBanner', null)" class="font-black text-[#1C1B1B] transition hover:opacity-70">✕</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="sonex-chat-banner-in neo-card-sm mx-3 mt-2 mb-2 flex shrink-0 items-center justify-between rounded-2xl bg-[#FFE8E3] px-4 py-2.5 text-xs font-bold text-[#C93A2B] sm:mx-0 sm:mt-0 sm:mb-3">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="font-black text-[#C93A2B] transition hover:opacity-70">✕</button>
        </div>
    @endif

    @if ($projects->isEmpty() && trim($projectSearch) === '')
        <div class="p-4 sm:p-0">
        <div class="neo-card rounded-3xl p-8 text-center sm:p-10">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#60B2AB] text-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B]">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m-9 6l3.5-2H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2v2z" />
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-black text-[#1C1B1B]">Belum Ada Ruang Chat Proyek</h2>
            <p class="mx-auto mt-1 max-w-md text-sm font-medium text-[#77716C]">
                Buat proyek pertama lewat Smart Brief Audit untuk mengaktifkan ruang chat End-to-End Encrypted (E2EE) beserta Portal Hub Klien.
            </p>
            <a
                href="{{ route('projects.intake') }}"
                class="neo-btn mt-5 inline-flex items-center gap-2 rounded-2xl bg-[#FF7E67] px-4 py-2.5 text-xs font-black text-[#1C1B1B]"
            >
                <span>+ Audit Brief Baru</span>
            </a>
        </div>
        </div>
    @else
        <div
            x-data="sonexChatSplitPane({ initialMobilePane: @js(request()->filled('project') && $activeProject ? 'chat' : 'projects') })"
            x-on:sonex-open-right-panel.window="openRightPanel()"
            x-on:sonex-fill-chat-draft.window="onFillChatDraft()"
            x-on:keydown.escape.window="if (viewportMode === 'tablet' && tabletDrawerOpen) closeRightPanel()"
            class="flex min-h-0 flex-1 flex-col"
        >
            {{-- TABLET / LAPTOP SEMPIT BACKDROP DRAWER (1024px–1279px) --}}
            <div
                x-show="viewportMode === 'tablet' && tabletDrawerOpen"
                x-transition:enter="sonex-chat-t-backdrop-enter"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="sonex-chat-t-backdrop-leave"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="closeRightPanel()"
                style="display: none;"
                aria-hidden="true"
                class="fixed inset-0 z-40 hidden bg-[#1C1B1B]/55 lg:block xl:hidden"
            ></div>

        <div
            x-ref="chatGrid"
            :style="gridStyle"
            :data-right-panel="rightPanelOpen ? 'open' : 'closed'"
            :data-tablet-drawer="tabletDrawerOpen ? 'open' : 'closed'"
            :data-resizing="isResizing ? 'true' : 'false'"
            class="sonex-chat-grid grid min-h-0 flex-1 grid-cols-1 grid-rows-[minmax(0,1fr)] gap-4"
        >
            {{-- COLUMN 1: DAFTAR RUANG CHAT PROYEK (Layar awal HP ala WhatsApp Inbox) --}}
            <section
                x-ref="projectsCol"
                :class="mobilePane !== 'projects' ? 'max-lg:hidden' : ''"
                class="sonex-chat-projects flex h-full min-h-0 min-w-0 flex-col overflow-hidden bg-white sm:rounded-3xl sm:border-2 sm:border-[#1C1B1B] sm:shadow-[4px_4px_0_#1C1B1B]"
            >
                <div class="border-b-2 border-[#1C1B1B] bg-[#FFF5D6] p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-xs font-black tracking-wider text-[#1C1B1B] uppercase">Ruang Chat Proyek</h2>
                        <span class="rounded-lg border-2 border-[#1C1B1B] bg-[#60B2AB] px-2 py-0.5 font-mono text-[10px] font-black text-[#1C1B1B]">
                            E2EE AES-256
                        </span>
                    </div>
                    <div class="mt-2.5">
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="projectSearch"
                            placeholder="Cari proyek atau klien..."
                            class="neo-input-sm block w-full rounded-xl px-3 py-2 text-xs font-medium"
                        >
                    </div>
                </div>

                <div class="flex-1 divide-y-2 divide-[#1C1B1B]/10 overflow-y-auto">
                    @forelse ($projects as $item)
                        @php
                            $isSelected = $activeProject && $activeProject->id === $item->id;
                        @endphp
                        <button
                            type="button"
                            wire:key="chat-project-{{ $item->id }}"
                            @click="openProject({{ $item->id }}, {{ $activeProject?->id ?? 'null' }})"
                            :disabled="loadingProjectId !== null"
                            data-chat-project-id="freelancer-{{ $item->id }}"
                            class="sonex-chat-list-item flex w-full items-start justify-between gap-2.5 px-3.5 py-3 text-left transition-opacity disabled:opacity-75 {{ $isSelected ? 'bg-white text-[#1C1B1B] hover:bg-[#FFF5D6]/60 lg:bg-[#1C1B1B] lg:text-[#FFFBF4] lg:hover:bg-[#1C1B1B]' : 'bg-white text-[#1C1B1B] hover:bg-[#FFF5D6]/60' }}"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <p class="truncate text-xs font-extrabold {{ $isSelected ? 'text-[#1C1B1B] lg:text-[#FFFBF4]' : 'text-[#1C1B1B]' }}">
                                        {{ $item->title }}
                                    </p>
                                </div>
                                <p class="mt-0.5 truncate text-[11px] font-medium {{ $isSelected ? 'text-[#77716C] lg:text-[#FFD56C]' : 'text-[#77716C]' }}">
                                    {{ $item->client_name }}
                                </p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex rounded-md border px-1.5 py-0.5 text-[10px] font-bold {{ $isSelected ? 'border-[#1C1B1B]/20 bg-[#FFFBF4] text-[#4D4844] lg:border-white/25 lg:bg-white/12 lg:text-[#FFFBF4]' : 'border-[#1C1B1B]/20 bg-[#FFFBF4] text-[#4D4844]' }}">
                                        {{ $item->status->label() }}
                                    </span>
                                    @if ($item->pending_actions_count > 0)
                                        <span class="inline-flex rounded-md border border-[#1C1B1B] bg-[#FF7E67] px-1.5 py-0.5 text-[10px] font-black text-[#1C1B1B]">
                                            {{ $item->pending_actions_count }} HITL
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5 self-center">
                                @if ($item->unread_client_messages_count > 0)
                                    <span
                                        data-project-unread-badge="{{ $item->id }}"
                                        class="inline-flex min-w-5 items-center justify-center rounded-full border-2 px-1.5 py-0.5 text-[10px] font-black leading-4 tabular-nums {{ $isSelected ? 'border-[#1C1B1B] bg-[#60B2AB] text-[#1C1B1B] shadow-[1.5px_1.5px_0_#1C1B1B] lg:border-[#FFFBF4] lg:bg-[#FFD56C] lg:shadow-none' : 'border-[#1C1B1B] bg-[#60B2AB] text-[#1C1B1B] shadow-[1.5px_1.5px_0_#1C1B1B]' }}"
                                    >
                                        {{ $item->unread_client_messages_count > 99 ? '99+' : $item->unread_client_messages_count }}
                                    </span>
                                @endif
                                <svg
                                    x-show="loadingProjectId === {{ $item->id }}"
                                    style="display: none;"
                                    class="h-4 w-4 animate-spin text-[#1C1B1B] lg:hidden"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2.4"
                                    aria-hidden="true"
                                >
                                    <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                                </svg>
                                <svg
                                    x-show="loadingProjectId !== {{ $item->id }}"
                                    class="h-4 w-4 text-[#77716C] lg:hidden"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2.4"
                                    aria-hidden="true"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                </svg>
                            </div>
                        </button>
                    @empty
                        <p class="sonex-chat-banner-in px-4 py-8 text-center text-xs font-medium text-[#77716C]">Proyek tidak ditemukan.</p>
                    @endforelse
                </div>
            </section>

            @if ($activeProject)
                {{-- COLUMN 2: RUANG CHAT END-TO-END ENCRYPTED --}}
                <section
                    wire:key="e2ee-room-freelancer-{{ $activeProject->id }}"
                    wire:poll.4000ms="pollRoom"
                    data-chat-room-id="freelancer-{{ $activeProject->id }}"
                    x-data="sonexE2eeRoom()"
                    x-on:sonex-e2ee-state.window="onStateEvent($event.detail.state)"
                    x-on:sonex-fill-chat-draft.window="fillQuickTemplate($event.detail.text)"
                    :class="mobilePane !== 'chat' ? 'max-lg:hidden' : ''"
                    class="sonex-chat-main @container flex h-full min-h-0 min-w-0 flex-col overflow-hidden bg-white sm:rounded-3xl sm:border-2 sm:border-[#1C1B1B] sm:shadow-[4px_4px_0_#1C1B1B]"
                >
                    {{-- Header Ruang Chat + Kontrol Link & Perangkat (Tinggi disamakan 58px dengan Tab Bar Panel Kanan agar garis atas 100% sejajar) --}}
                    <div
                        x-data="{ showSecurity: false, showActionsMenu: false }"
                        @keydown.escape.window="showActionsMenu = false"
                        class="relative shrink-0 border-b-2 border-[#1C1B1B] bg-[#FFFBF4] px-3 sm:px-4"
                    >
                        <div class="flex min-h-[58px] items-center justify-between gap-2 py-2">
                            <div data-chat-header-item class="flex min-w-0 flex-1 items-center gap-2">
                                <button
                                    type="button"
                                    @click="setMobilePane('projects')"
                                    aria-label="Kembali ke daftar proyek"
                                    title="Daftar proyek"
                                    class="neo-btn inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-[#1C1B1B] hover:bg-[#FFF5D6] lg:hidden"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                                    </svg>
                                </button>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 sm:gap-2">
                                        <a href="{{ route('projects.show', $activeProject) }}" class="truncate text-xs font-black tracking-tight text-[#1C1B1B] hover:underline decoration-2 decoration-[#FFD56C] sm:text-sm">
                                            {{ $activeProject->title }}
                                        </a>
                                        <span
                                            class="inline-flex shrink-0 items-center gap-1 rounded-lg border-2 border-[#1C1B1B] px-1.5 py-0.5 text-[10px] font-black text-[#1C1B1B] @[420px]:px-2"
                                            :class="e2eeReady ? 'bg-[#60B2AB]' : 'bg-[#FFD56C]'"
                                        >
                                            <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                            <span class="hidden @[420px]:inline" x-text="e2eeReady ? 'E2EE Aktif' : 'Menyiapkan Kunci'"></span>
                                            <span class="@[420px]:hidden" x-text="e2eeReady ? 'E2EE' : '...'"></span>
                                        </span>
                                    </div>
                                    <p class="mt-0.5 truncate text-[11px] font-medium text-[#77716C]">
                                        <span>{{ $activeProject->client_name }}</span>
                                        <span class="hidden @[520px]:inline"> ({{ $activeProject->client_email }})</span>
                                        <span> · {{ $activeDevices->count() }} perangkat</span>
                                    </p>
                                </div>
                            </div>

                            <div data-chat-header-item class="flex shrink-0 items-center gap-1.5">
                                {{-- Tombol penuh saat lebar kolom chat >= 640px --}}
                                <div class="hidden items-center gap-1.5 @[640px]:flex">
                                    @if ($portalUrl)
                                        <button
                                            type="button"
                                            @click="copyPortalUrl(@js($portalUrl))"
                                            class="neo-btn inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl bg-white px-2.5 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                            </svg>
                                            <span x-text="copiedLink ? 'Tersalin!' : 'Link Klien'"></span>
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="sendClientPortalInvitation"
                                            wire:loading.attr="disabled"
                                            wire:target="sendClientPortalInvitation"
                                            class="neo-btn inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl bg-[#E5F4F2] px-2.5 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#60B2AB] disabled:opacity-60"
                                            title="Kirim link undangan ke email klien"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                            <span wire:loading.remove wire:target="sendClientPortalInvitation">Kirim Undangan</span>
                                            <span wire:loading wire:target="sendClientPortalInvitation">Mengirim...</span>
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        @click="showSecurity = !showSecurity"
                                        data-chat-stagger-trigger="security"
                                        :aria-expanded="showSecurity ? 'true' : 'false'"
                                        class="neo-btn inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-xl bg-white px-2.5 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                        title="Kelola akses perangkat klien"
                                    >
                                        <span>Keamanan</span>
                                        <span class="rounded bg-[#FFF5D6] px-1 font-mono text-[10px] font-black text-[#1C1B1B]">{{ $activeDevices->count() }}</span>
                                    </button>
                                </div>

                                {{-- Menu kompak saat lebar kolom chat < 640px (HP, tablet, atau desktop split sempit) --}}
                                <div class="relative flex items-center gap-1.5 @[640px]:hidden" @click.outside="showActionsMenu = false">
                                    @if ($portalUrl)
                                        <button
                                            type="button"
                                            @click="copyPortalUrl(@js($portalUrl))"
                                            title="Salin Link Portal Klien"
                                            class="neo-btn hidden shrink-0 items-center gap-1 whitespace-nowrap rounded-xl bg-white px-2 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6] @[440px]:inline-flex"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                            </svg>
                                            <span x-text="copiedLink ? 'Tersalin!' : 'Link'"></span>
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        @click="showActionsMenu = !showActionsMenu"
                                        :aria-expanded="showActionsMenu ? 'true' : 'false'"
                                        aria-label="Menu aksi ruang chat"
                                        title="Link klien, undangan & keamanan"
                                        class="neo-btn inline-flex h-8 items-center gap-1 rounded-xl bg-white px-2.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM12.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                                        </svg>
                                        <span class="hidden @[480px]:inline">Aksi</span>
                                    </button>

                                    <div
                                        x-show="showActionsMenu"
                                        x-transition:enter="sonex-chat-t-menu-enter"
                                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                        x-transition:leave="sonex-chat-t-menu-leave"
                                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                                        style="display: none;"
                                        role="menu"
                                        class="origin-top-right absolute top-full right-0 z-40 mt-2 w-52 overflow-hidden rounded-2xl border-2 border-[#1C1B1B] bg-white p-1.5 text-xs shadow-[4px_4px_0_#1C1B1B]"
                                    >
                                        @if ($portalUrl)
                                            <button
                                                type="button"
                                                role="menuitem"
                                                @click="copyPortalUrl(@js($portalUrl)); showActionsMenu = false"
                                                class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#1C1B1B] transition hover:bg-[#FFF5D6]"
                                            >
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                                </svg>
                                                <span x-text="copiedLink ? 'Link Tersalin!' : 'Salin Link Klien'"></span>
                                            </button>

                                            <button
                                                type="button"
                                                role="menuitem"
                                                wire:click="sendClientPortalInvitation"
                                                wire:loading.attr="disabled"
                                                wire:target="sendClientPortalInvitation"
                                                @click="showActionsMenu = false"
                                                class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#1C1B1B] transition hover:bg-[#E5F4F2] disabled:opacity-60"
                                            >
                                                <svg class="h-4 w-4 shrink-0 text-[#256D67]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                </svg>
                                                <span wire:loading.remove wire:target="sendClientPortalInvitation">Kirim Undangan Email</span>
                                                <span wire:loading wire:target="sendClientPortalInvitation">Mengirim...</span>
                                            </button>
                                        @endif

                                        <div class="my-1 border-t border-[#1C1B1B]/12"></div>

                                        <button
                                            type="button"
                                            role="menuitem"
                                            data-chat-stagger-trigger="security"
                                            :aria-expanded="showSecurity ? 'true' : 'false'"
                                            @click="showSecurity = !showSecurity; showActionsMenu = false"
                                            class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left font-bold text-[#1C1B1B] transition hover:bg-[#FFF5D6]"
                                        >
                                            <span class="flex items-center gap-2">
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                </svg>
                                                <span>Keamanan</span>
                                            </span>
                                            <span class="rounded bg-[#FFF5D6] px-1.5 py-0.5 font-mono text-[10px] font-black text-[#1C1B1B]">{{ $activeDevices->count() }}</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Tombol Buka Solve (kondisional: 0px dead-space saat panel kanan aktif!) --}}
                                <button
                                    type="button"
                                    x-show="showSolveTrigger"
                                    style="display: none;"
                                    @click="openRightPanel()"
                                    class="neo-btn inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl bg-[#1C1B1B] px-2.5 py-1.5 text-[11px] font-black text-[#FFD56C]"
                                    title="Buka panel Tanya Solve, Scope Radar & Progres"
                                >
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                                    </svg>
                                    <span class="hidden @[400px]:inline">Buka Solve</span>
                                    <span class="@[400px]:hidden">Solve</span>
                                </button>
                            </div>
                        </div>

                        {{-- Panel Keamanan Portal & Perangkat Klien --}}
                        <div
                            x-show="showSecurity"
                            x-cloak
                            data-chat-stagger-container="security"
                            :data-open="showSecurity ? 'true' : 'false'"
                            x-transition:enter="sonex-chat-t-drawer-enter"
                            x-transition:enter-start="sonex-chat-t-drawer-enter-start"
                            x-transition:enter-end="sonex-chat-t-drawer-enter-end"
                            x-transition:leave="sonex-chat-t-drawer-leave-instant"
                            x-transition:leave-start="sonex-chat-t-drawer-leave-instant"
                            x-transition:leave-end="sonex-chat-t-drawer-leave-instant"
                            class="mb-3 max-h-[44dvh] overflow-y-auto rounded-2xl border-2 border-[#1C1B1B] bg-white p-3.5 text-xs shadow-[3px_3px_0_#1C1B1B]"
                        >
                            <div data-chat-stagger-item class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-black text-[#1C1B1B]">Proteksi 1x OTP Gmail + Pengikatan Perangkat</p>
                                    <p class="text-[11px] font-medium text-[#77716C]">Hanya pemilik inbox <span class="font-mono font-bold text-[#1C1B1B]">{{ $activeProject->client_email }}</span> yang bisa mendaftarkan perangkat baru.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="if (window.confirm('Buat kunci sesi E2EE baru? Pesan lama yang memakai kunci sebelumnya tidak bisa dibaca ulang, tetapi chat baru akan langsung aktif.')) resetRoomEncryption()"
                                        :disabled="resettingE2ee"
                                        class="neo-btn rounded-xl bg-[#FFF5D6] px-2.5 py-1 text-[11px] font-extrabold text-[#1C1B1B] disabled:opacity-60"
                                    >
                                        <span x-text="resettingE2ee ? 'Mereset...' : 'Reset Ruang E2EE'"></span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="resetPortalLink"
                                        wire:confirm="Reset link portal dan cabut seluruh perangkat klien yang sedang terhubung?"
                                        class="neo-btn rounded-xl bg-[#FFE8E3] px-2.5 py-1 text-[11px] font-extrabold text-[#C93A2B]"
                                    >
                                        Reset Link &amp; Cabut Semua
                                    </button>
                                </div>
                            </div>

                            <div data-chat-stagger-item class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] px-2.5 py-1.5 text-[11px]">
                                <span class="font-medium text-[#77716C]">Fingerprint Kunci E2EE Anda (verifikasi out-of-band):</span>
                                <span class="font-mono font-black text-[#1C1B1B]" x-text="myFingerprint || 'Menyiapkan...'"></span>
                            </div>

                            @if ($portalUrl)
                                <div data-chat-stagger-item class="mt-2 rounded-xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] px-2.5 py-1.5 font-mono text-[11px] font-medium text-[#4D4844] break-all">
                                    {{ $portalUrl }}
                                </div>
                            @endif

                            <div data-chat-stagger-item class="mt-2.5 space-y-1.5">
                                @forelse ($activeDevices as $dev)
                                    <div class="flex items-center justify-between rounded-xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] px-2.5 py-1.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-[11px] font-extrabold text-[#1C1B1B]">{{ $dev->device_label }}</p>
                                            <p class="truncate text-[10px] font-medium text-[#77716C]">
                                                Aktif {{ $dev->last_active_at?->diffForHumans() ?? 'baru saja' }}
                                                · {{ filled($dev->encrypted_room_key) ? 'Kunci E2EE tersinkron' : 'Menunggu kunci E2EE' }}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="revokeClientDevice({{ $dev->id }})"
                                            class="neo-btn shrink-0 rounded-lg bg-[#FFE8E3] px-2 py-0.5 text-[10px] font-black text-[#C93A2B]"
                                        >
                                            Putuskan
                                        </button>
                                    </div>
                                @empty
                                    <p class="text-[11px] font-medium text-[#77716C]">Belum ada perangkat klien yang memverifikasi OTP Gmail.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <template x-if="e2eeError">
                        <div class="sonex-chat-banner-in mx-4 mt-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800" x-text="e2eeError"></div>
                    </template>

                    <template x-if="e2eeWarning">
                        <div class="sonex-chat-banner-in mx-4 mt-2.5 flex items-start justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                            <span x-text="e2eeWarning"></span>
                            <button type="button" @click="e2eeWarning = null" class="shrink-0 font-bold text-amber-700 transition hover:text-amber-950">✕</button>
                        </div>
                    </template>

                    <template x-if="peerKeyAlert">
                        <div class="sonex-chat-banner-in mx-4 mt-2.5 rounded-xl border border-rose-300 bg-rose-50 p-3 text-xs text-rose-900">
                            <p class="font-bold" x-text="'Peringatan Keamanan TOFU: ' + peerKeyAlert.label"></p>
                            <p class="mt-1 text-[11px] leading-relaxed">
                                Fingerprint lama: <code class="rounded bg-white px-1 font-mono" x-text="peerKeyAlert.expectedFingerprint"></code>
                                · Baru: <code class="rounded bg-white px-1 font-mono" x-text="peerKeyAlert.receivedFingerprint"></code>.
                                Konfirmasikan ke klien secara terpisah (mis. WhatsApp/telepon) sebelum mempercayai kunci baru.
                            </p>
                            <button
                                type="button"
                                @click="confirmPeerKeyChange()"
                                class="mt-2 rounded-lg bg-rose-700 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-rose-800"
                            >
                                Verifikasi & Percayai Kunci Baru
                            </button>
                        </div>
                    </template>

                    {{-- Multi-bubble AI Analysis Action Bar --}}
                    <div
                        x-show="selectedMessageIds.length > 0"
                        x-transition:enter="sonex-chat-t-menu-enter"
                        x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.985]"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="sonex-chat-t-menu-leave"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.985]"
                        class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-3 py-2 text-xs sm:px-4"
                        style="display: none;"
                    >
                        <span class="font-extrabold text-[#1C1B1B]">
                            <span x-text="selectedMessageIds.length"></span> pesan klien dipilih
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="selectedMessageIds = []"
                                class="text-[11px] font-bold text-[#4D4844] hover:text-[#1C1B1B]"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                @click="checkScopeOnDemand()"
                                :disabled="analyzingAi"
                                class="neo-btn inline-flex items-center gap-1.5 rounded-xl bg-[#1C1B1B] px-3 py-1 text-[11px] font-black text-[#FFD56C] disabled:opacity-60"
                            >
                                <span x-text="analyzingAi ? 'Menganalisis...' : '⚡ Analisis Gabungan Scope AI'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Stream Pesan Chat dengan Smart Scroll (latar solid bebas alpha-blending + contain untuk scroll 60/120fps) --}}
                    <div
                        x-data="sonexChatScroll()"
                        x-on:sonex-force-scroll.window="jumpToLatest()"
                        x-on:sonex-chat-scroll-bottom.window="snapToBottom()"
                        class="relative min-h-0 flex-1 bg-[#FFFDF8]"
                    >
                        <div
                            x-ref="scrollBox"
                            @scroll.passive="onScroll()"
                            class="sonex-chat-scroll-pane h-full space-y-3 overflow-y-auto overscroll-y-contain p-3 sm:p-4"
                        >
                        @forelse ($chatMessages as $msg)
                            @if ($msg->sender_role === \App\Models\ChatMessage::SENDER_SYSTEM_INVOICE && $msg->agentAction)
                                {{-- Kartu Resmi Addendum Invoice di Timeline Chat --}}
                                <div wire:key="chat-msg-{{ $msg->id }}" data-chat-msg-dir="center" class="neo-card-sm mx-auto max-w-md rounded-2xl bg-[#E5F4F2] p-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1 rounded-lg border border-[#1C1B1B] bg-[#60B2AB] px-2 py-0.5 text-[10px] font-black text-[#1C1B1B] uppercase">
                                            Addendum Resmi &amp; Invoice
                                        </span>
                                        <span class="font-mono text-[11px] font-black text-[#1C1B1B]">
                                            {{ $msg->agentAction->invoice_number }}
                                        </span>
                                    </div>
                                    <p class="mt-2 text-xs font-black text-[#1C1B1B]">
                                        Nilai Tambahan Disetujui: {{ \App\Models\Project::formatRupiah((int) $msg->agentAction->final_addon_fee) }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] font-medium text-[#4D4844]">
                                        Invoice PDF telah diterbitkan dan dikirim ke email resmi klien setelah persetujuan HITL.
                                    </p>
                                    <div class="mt-2.5 flex items-center justify-between">
                                        <span class="text-[10px] font-semibold text-[#4D4844]">{{ $msg->created_at?->format('d M H:i') }}</span>
                                        <a
                                            href="{{ route('approvals.download-pdf', $msg->agentAction) }}"
                                            class="neo-btn inline-flex items-center gap-1 rounded-lg bg-[#1C1B1B] px-2.5 py-1 text-[11px] font-black text-[#FFD56C]"
                                        >
                                            <span>Unduh PDF</span>
                                        </a>
                                    </div>
                                </div>
                            @elseif ($msg->sender_role === \App\Models\ChatMessage::SENDER_CLIENT)
                                {{-- Bubble Pesan Klien (Kiri) + Tombol On-Demand Cek Scope AI --}}
                                @php
                                    $clientDisplayName = $msg->resolvedSenderName($activeProject);
                                    $isDeletedForEveryone = $msg->isDeletedForEveryone();
                                    $clientMsgMeta = [
                                        'id' => $msg->id,
                                        'isOwn' => false,
                                        'canModify' => false,
                                        'canDelete' => true,
                                        'canDeleteForEveryone' => false,
                                        'isDeletedForEveryone' => $isDeletedForEveryone,
                                        'senderName' => $clientDisplayName,
                                        'sentTime' => $msg->created_at?->format('H.i') ?? '',
                                        'isRead' => $msg->read_by_freelancer_at !== null,
                                        'readAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->read_by_freelancer_at),
                                        'deliveredAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->created_at),
                                        'editedAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->edited_at),
                                    ];
                                @endphp
                                <div wire:key="chat-msg-{{ $msg->id }}" data-chat-msg-dir="left" class="flex justify-start">
                                    <div
                                        @contextmenu.prevent="openMessageMenu($event, @js($clientMsgMeta))"
                                        @touchstart.passive="startLongPress($event, @js($clientMsgMeta))"
                                        @touchmove.passive="moveLongPress($event)"
                                        @touchend="cancelLongPress()"
                                        @touchcancel="cancelLongPress()"
                                        class="max-w-[85%] rounded-2xl rounded-tl-sm border-2 border-[#1C1B1B] bg-white px-3.5 py-2.5 shadow-[2px_2px_0_#1C1B1B]"
                                    >
                                        @if ($isDeletedForEveryone)
                                            <div class="mb-1 text-[11px] font-semibold text-zinc-700">{{ $clientDisplayName }}</div>
                                            <p class="flex items-center gap-1.5 text-xs italic text-zinc-400">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="9" />
                                                    <path stroke-linecap="round" d="M5.6 5.6l12.8 12.8" />
                                                </svg>
                                                <span>Pesan dihapus</span>
                                            </p>
                                            <div class="mt-1 flex items-center justify-end text-[10px] text-zinc-400 tabular-nums">
                                                <span>{{ $msg->created_at?->format('H:i') }}</span>
                                            </div>
                                        @else
                                            <div class="mb-1">
                                                <label class="inline-flex cursor-pointer items-center gap-1.5 text-[11px] font-semibold text-zinc-700">
                                                    <input
                                                        type="checkbox"
                                                        :checked="selectedMessageIds.includes({{ $msg->id }})"
                                                        @change="toggleSelectMessage({{ $msg->id }})"
                                                        class="h-3.5 w-3.5 rounded border-zinc-300 text-zinc-950 focus:ring-zinc-950"
                                                    >
                                                    <span>{{ $clientDisplayName }}</span>
                                                </label>
                                            </div>

                                            @if ($msg->reply_to_message_id)
                                                <div class="mb-2 rounded-lg border-l-2 border-zinc-400 bg-zinc-50 px-2.5 py-1.5 text-[11px]">
                                                    <p class="font-semibold text-zinc-700">{{ $msg->replyTo?->resolvedSenderName($activeProject) ?? 'Pesan dihapus' }}</p>
                                                    @if ($msg->replyTo && ! $msg->replyTo->isDeletedForEveryone())
                                                        <p class="truncate text-zinc-500" x-text="replyPreview({{ $msg->reply_to_message_id }})"></p>
                                                    @else
                                                        <p class="italic text-zinc-400">Pesan dihapus</p>
                                                    @endif
                                                </div>
                                            @endif

                                            @include('livewire.chat.partials.message-attachment', ['msg' => $msg, 'inverted' => false])

                                            <div
                                                wire:ignore
                                                x-show="hasMessageCaption({{ $msg->id }})"
                                                class="sonex-markdown text-xs text-zinc-900"
                                                x-html="renderMessageHtml({{ $msg->id }})"
                                            ></div>

                                            <div class="mt-1 flex items-center justify-end gap-1 text-[10px] text-zinc-400 tabular-nums">
                                                @if ($msg->edited_at)
                                                    <span>Diedit ·</span>
                                                @endif
                                                <span>{{ $msg->created_at?->format('H:i') }}</span>
                                            </div>

                                            <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 pt-1.5">
                                                <div class="flex items-center gap-1.5">
                                                    @if ($msg->flaggedAction)
                                                        <button
                                                            type="button"
                                                            wire:click="openApprovalModal({{ $msg->flaggedAction->id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="openApprovalModal({{ $msg->flaggedAction->id }})"
                                                            class="inline-flex items-center gap-1 rounded-lg border border-[#1C1B1B] bg-[#FFD56C] px-2 py-0.5 text-[10px] font-black text-[#1C1B1B] hover:bg-[#FFF5D6] disabled:opacity-60"
                                                        >
                                                            <span wire:loading.remove wire:target="openApprovalModal({{ $msg->flaggedAction->id }})">Scope Creep · {{ \App\Models\Project::formatRupiah((int) $msg->flaggedAction->final_addon_fee) }} ({{ $msg->flaggedAction->status->label() }})</span>
                                                            <span wire:loading.inline-flex wire:target="openApprovalModal({{ $msg->flaggedAction->id }})" class="hidden items-center gap-1">Membuka review…</span>
                                                        </button>
                                                    @endif
                                                </div>

                                                <button
                                                    type="button"
                                                    @click="checkScopeOnDemand({{ $msg->id }})"
                                                    :disabled="analyzingAi"
                                                    class="inline-flex items-center gap-1 rounded-lg border-2 border-[#1C1B1B] bg-[#FFF5D6] px-2 py-0.5 text-[10px] font-black text-[#1C1B1B] transition hover:bg-[#1C1B1B] hover:text-[#FFD56C] disabled:opacity-50"
                                                >
                                                    <span x-text="analyzingAi ? 'Menganalisis...' : '⚡ Cek Scope AI'"></span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                {{-- Bubble Pesan Freelancer (Kanan) --}}
                                @php
                                    $freelancerDisplayName = $msg->resolvedSenderName($activeProject);
                                    $isDeletedForEveryone = $msg->isDeletedForEveryone();
                                    $freelancerMsgMeta = [
                                        'id' => $msg->id,
                                        'isOwn' => true,
                                        'canModify' => ! $isDeletedForEveryone,
                                        'canDelete' => true,
                                        'canDeleteForEveryone' => ! $isDeletedForEveryone,
                                        'isDeletedForEveryone' => $isDeletedForEveryone,
                                        'senderName' => $freelancerDisplayName,
                                        'sentTime' => $msg->created_at?->format('H.i') ?? '',
                                        'isRead' => $msg->read_by_client_at !== null,
                                        'readAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->read_by_client_at),
                                        'deliveredAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->created_at),
                                        'editedAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->edited_at),
                                    ];
                                @endphp
                                <div wire:key="chat-msg-{{ $msg->id }}" data-chat-msg-dir="right" class="flex justify-end">
                                    <div
                                        @contextmenu.prevent="openMessageMenu($event, @js($freelancerMsgMeta))"
                                        @touchstart.passive="startLongPress($event, @js($freelancerMsgMeta))"
                                        @touchmove.passive="moveLongPress($event)"
                                        @touchend="cancelLongPress()"
                                        @touchcancel="cancelLongPress()"
                                        class="max-w-[85%] rounded-2xl rounded-tr-sm border-2 border-[#1C1B1B] bg-[#1C1B1B] px-3.5 py-2.5 text-[#FFFBF4] shadow-[2px_2px_0_#FFD56C]"
                                    >
                                        @if ($isDeletedForEveryone)
                                            <p class="flex items-center gap-1.5 text-xs italic text-zinc-400">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="9" />
                                                    <path stroke-linecap="round" d="M5.6 5.6l12.8 12.8" />
                                                </svg>
                                                <span>Pesan dihapus</span>
                                            </p>
                                            <div class="mt-1 flex items-center justify-end text-[10px] text-zinc-500 tabular-nums">
                                                <span>{{ $msg->created_at?->format('H:i') }}</span>
                                            </div>
                                        @else
                                            @if ($msg->reply_to_message_id)
                                                <div class="mb-2 rounded-lg border-l-2 border-zinc-400 bg-white/10 px-2.5 py-1.5 text-[11px]">
                                                    <p class="font-semibold text-zinc-200">{{ $msg->replyTo?->resolvedSenderName($activeProject) ?? 'Pesan dihapus' }}</p>
                                                    @if ($msg->replyTo && ! $msg->replyTo->isDeletedForEveryone())
                                                        <p class="truncate text-zinc-300" x-text="replyPreview({{ $msg->reply_to_message_id }})"></p>
                                                    @else
                                                        <p class="italic text-zinc-400">Pesan dihapus</p>
                                                    @endif
                                                </div>
                                            @endif

                                            @include('livewire.chat.partials.message-attachment', ['msg' => $msg, 'inverted' => true])

                                            <div
                                                wire:ignore
                                                x-show="hasMessageCaption({{ $msg->id }})"
                                                class="sonex-markdown sonex-markdown-inverted text-xs text-white"
                                                x-html="renderMessageHtml({{ $msg->id }})"
                                            ></div>
                                            <div class="mt-1 flex items-center justify-end gap-1 text-[10px] text-zinc-400 tabular-nums">
                                                @if ($msg->edited_at)
                                                    <span>Diedit ·</span>
                                                @endif
                                                <span>{{ $msg->created_at?->format('H:i') }}</span>
                                                @if ($msg->read_by_client_at)
                                                    <span
                                                        class="inline-flex items-center text-sky-400"
                                                        title="Dibaca klien · {{ $msg->read_by_client_at->format('d M Y, H:i') }}"
                                                        aria-label="Dibaca klien"
                                                    >
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12.5l4 4L15 7.5" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 16.5l1.5 1.5L22 7.5" />
                                                        </svg>
                                                    </span>
                                                @elseif ($activeDevices->isNotEmpty())
                                                    <span
                                                        class="inline-flex items-center text-zinc-400"
                                                        title="Terkirim ke perangkat klien (belum dibaca)"
                                                        aria-label="Terkirim ke perangkat klien"
                                                    >
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12.5l4 4L15 7.5" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 16.5l1.5 1.5L22 7.5" />
                                                        </svg>
                                                    </span>
                                                @else
                                                    <span
                                                        class="inline-flex items-center text-zinc-400"
                                                        title="Terkirim (menunggu perangkat klien)"
                                                        aria-label="Terkirim"
                                                    >
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @empty
                            <div x-show="pendingOutgoingQueue.length === 0" class="my-8 rounded-3xl border-2 border-dashed border-[#1C1B1B]/25 bg-white p-6 text-center">
                                <p class="text-sm font-black text-[#1C1B1B]">Ruang Chat E2EE Siap Digunakan</p>
                                <p class="mx-auto mt-1 max-w-sm text-xs font-medium leading-relaxed text-[#77716C]">
                                    Klik tombol <strong>Link Klien</strong> di atas dan bagikan ke {{ $activeProject->client_name }}. Klien cukup verifikasi 1x lewat kode OTP ke Gmail mereka, lalu langsung bisa chat terenkripsi &amp; memantau progres proyek.
                                </p>
                            </div>
                        @endforelse

                        @include('livewire.chat.partials.pending-outgoing-bubble')
                        </div>

                        <button
                            type="button"
                            x-show="hasUnseenBelow"
                            x-transition:enter="sonex-chat-t-btn-enter"
                            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="sonex-chat-t-btn-leave"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                            @click="jumpToLatest()"
                            style="display: none;"
                            class="neo-btn absolute right-4 bottom-3 inline-flex items-center gap-1 rounded-full bg-[#1C1B1B] px-3 py-1.5 text-[11px] font-black text-[#FFD56C]"
                        >
                            <span>↓ Pesan terbaru</span>
                        </button>
                    </div>

                    {{-- Composer Chat Manual Terenkripsi --}}
                    <div class="shrink-0 border-t-2 border-[#1C1B1B]/12 bg-[#FFFBF4] p-2.5 sm:p-3">
                        <template x-if="replyingTo">
                            <div class="sonex-chat-pop-in mb-2 flex items-center justify-between gap-2 rounded-xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-3 py-1.5 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate text-[11px] font-black text-[#1C1B1B]" x-text="'Membalas ' + replyingTo.senderName"></p>
                                    <p class="truncate text-[11px] font-medium text-[#4D4844]" x-text="replyingTo.preview"></p>
                                </div>
                                <button type="button" @click="cancelReply()" class="shrink-0 rounded-md px-1.5 py-0.5 font-bold text-[#1C1B1B] transition hover:bg-white" aria-label="Batal balas">✕</button>
                            </div>
                        </template>

                        <template x-if="editingMessage">
                            <div class="sonex-chat-pop-in mb-2 flex items-center justify-between gap-2 rounded-xl border-2 border-[#1C1B1B] bg-[#FFE8E3] px-3 py-1.5 text-xs">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-black text-[#1C1B1B]">Mengedit pesan</p>
                                    <p class="truncate text-[11px] font-medium text-[#4D4844]" x-text="editingMessage.originalText"></p>
                                </div>
                                <button type="button" @click="cancelEdit()" class="shrink-0 rounded-md px-1.5 py-0.5 font-bold text-[#1C1B1B] transition hover:bg-white" aria-label="Batal edit">✕</button>
                            </div>
                        </template>

                        @include('livewire.chat.partials.attachment-picker-preview')

                        <div class="flex items-end gap-2">
                            <div class="relative shrink-0" @click.outside="closeAttachMenu()">
                                <button
                                    type="button"
                                    @click="toggleAttachMenu()"
                                    data-chat-stagger-trigger="attach-menu"
                                    :disabled="Boolean(editingMessage)"
                                    title="Lampirkan dokumen, foto, atau video"
                                    aria-label="Tambah lampiran"
                                    aria-haspopup="menu"
                                    :aria-expanded="attachMenuOpen ? 'true' : 'false'"
                                    class="neo-btn inline-flex h-[42px] w-[42px] items-center justify-center rounded-xl bg-white text-[#1C1B1B] hover:bg-[#FFF5D6] disabled:opacity-40"
                                >
                                    <svg class="sonex-chat-icon-spin h-5 w-5" :class="attachMenuOpen ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                </button>

                                <div
                                    x-show="attachMenuOpen"
                                    data-chat-stagger-container="attach-menu"
                                    :data-open="attachMenuOpen ? 'true' : 'false'"
                                    x-transition:enter="sonex-chat-t-menu-enter"
                                    x-transition:enter-start="opacity-0 scale-90 -translate-x-2 translate-y-4"
                                    x-transition:enter-end="opacity-100 scale-100 translate-x-0 translate-y-0"
                                    x-transition:leave="sonex-chat-t-menu-leave"
                                    x-transition:leave-start="opacity-100 scale-100 translate-x-0 translate-y-0"
                                    x-transition:leave-end="opacity-0 scale-90 -translate-x-2 translate-y-3"
                                    role="menu"
                                    aria-label="Pilih jenis lampiran"
                                    style="display: none;"
                                    class="origin-bottom-left absolute bottom-full left-0 z-40 mb-2 w-48 overflow-hidden rounded-2xl border-2 border-[#1C1B1B] bg-[#1C1B1B] p-1.5 text-xs text-[#FFFBF4] shadow-[4px_4px_0_#FFD56C]"
                                >
                                    <button
                                        type="button"
                                        role="menuitem"
                                        data-chat-stagger-item
                                        @click="triggerFilePicker('document')"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FFFBF4] transition hover:bg-white/12"
                                    >
                                        <svg class="h-4 w-4 shrink-0 text-[#FFD56C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                        </svg>
                                        <span>Dokumen</span>
                                    </button>
                                    <button
                                        type="button"
                                        role="menuitem"
                                        data-chat-stagger-item
                                        @click="triggerFilePicker('media')"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FFFBF4] transition hover:bg-white/12"
                                    >
                                        <svg class="h-4 w-4 shrink-0 text-[#60B2AB]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                        </svg>
                                        <span>Foto &amp; Video</span>
                                    </button>
                                </div>
                            </div>

                            <textarea
                                x-ref="chatInput"
                                x-model="draft"
                                x-on:input="window.sonexAutoResize && window.sonexAutoResize($el)"
                                @keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); sendEncrypted(); }"
                                @keydown.escape="if (editingMessage) { cancelEdit(); } else if (replyingTo) { cancelReply(); } else if (pendingAttachment) { clearPendingAttachment(); }"
                                rows="1"
                                :placeholder="pendingAttachment ? 'Tambah keterangan (opsional)...' : 'Ketik pesan'"
                                class="neo-input-sm block min-h-[42px] max-h-36 w-full resize-none overflow-y-hidden rounded-xl px-3.5 py-2.5 text-xs font-medium leading-snug placeholder:truncate"
                            ></textarea>
                            <button
                                type="button"
                                @click="sendEncrypted()"
                                :disabled="!draft.trim() && !pendingAttachment"
                                class="neo-btn inline-flex h-[42px] shrink-0 items-center gap-1.5 rounded-xl bg-[#FF7E67] px-3 text-xs font-black text-[#1C1B1B] disabled:opacity-50 sm:px-4"
                            >
                                <span x-text="editingMessage ? 'Simpan' : 'Kirim'"></span>
                            </button>
                        </div>
                    </div>

                    @include('livewire.chat.partials.message-context-menu')
                </section>

                {{-- DRAG DIVIDER ANTARA CHAT E2EE & PANEL KANAN (XL DESKTOP) --}}
                <div
                    role="separator"
                    aria-orientation="vertical"
                    aria-label="Geser batas lebar ruang chat dan panel kanan"
                    aria-valuemin="22"
                    aria-valuemax="46"
                    :aria-valuenow="ariaValueNow"
                    :aria-hidden="!rightPanelOpen ? 'true' : 'false'"
                    :tabindex="rightPanelOpen ? 0 : -1"
                    title="Geser kanan/kiri untuk mengatur lebar panel kanan (klik ganda untuk reset)"
                    @pointerdown="startResize($event)"
                    @dblclick="resetWidth()"
                    @keydown="onKeyDown($event)"
                    class="sonex-chat-divider group hidden shrink-0 cursor-col-resize select-none touch-none items-center justify-center focus:outline-none xl:flex"
                >
                    <span
                        class="h-14 w-1.5 rounded-full border border-[#1C1B1B] transition-colors"
                        :class="isResizing ? 'bg-[#FFD56C]' : 'bg-[#FFF5D6] group-hover:bg-[#FFD56C] group-focus-visible:bg-[#FF7E67]'"
                    ></span>
                </div>

                {{-- COLUMN 3: PANEL PRIVAT SONEX AI COPILOT & SCOPE RADAR --}}
                <div
                    :aria-hidden="!isRightPanelActive ? 'true' : 'false'"
                    :inert="!isRightPanelActive"
                    :class="mobilePane !== 'panel' ? 'max-lg:hidden' : ''"
                    class="sonex-chat-right-slot h-full min-h-0"
                >
                <section
                    class="sonex-chat-right-panel flex h-full min-h-0 min-w-0 flex-col overflow-hidden bg-white sm:rounded-3xl sm:border-2 sm:border-[#1C1B1B] sm:shadow-[4px_4px_0_#1C1B1B]"
                >
                    {{-- Tab Navigation + Tombol Kembali (HP) / Sembunyikan ke Kanan (Desktop) — Tinggi 58px sejajar dengan Header Chat Klien --}}
                    <div class="flex min-h-[58px] shrink-0 items-center gap-1 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-2 py-1.5">
                        <button
                            type="button"
                            @click="closeRightPanel()"
                            title="Kembali ke ruang chat"
                            aria-label="Kembali ke ruang chat"
                            class="neo-btn inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-[#1C1B1B] hover:bg-[#FFD56C] lg:hidden"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                            </svg>
                        </button>

                        <div class="grid min-w-0 flex-1 grid-cols-3 gap-1 [&>button]:min-w-0 [&>button]:truncate [&>button]:whitespace-nowrap">
                            <button
                                type="button"
                                wire:click="setRightTab('copilot')"
                                title="Tanya Solve"
                                class="sonex-chat-tab-btn rounded-xl border-2 px-2 py-2 text-[11px] font-black leading-tight {{ $rightTab === 'copilot' ? 'border-[#1C1B1B] bg-[#1C1B1B] text-[#FFD56C] shadow-[2px_2px_0_#1C1B1B]' : 'border-transparent text-[#4D4844] hover:border-[#1C1B1B]/25 hover:bg-white hover:text-[#1C1B1B]' }}"
                            >
                                Tanya Solve
                            </button>
                            <button
                                type="button"
                                wire:click="setRightTab('radar')"
                                title="Scope Radar"
                                class="sonex-chat-tab-btn rounded-xl border-2 px-2 py-2 text-[11px] font-black leading-tight {{ $rightTab === 'radar' ? 'border-[#1C1B1B] bg-[#1C1B1B] text-[#FFD56C] shadow-[2px_2px_0_#1C1B1B]' : 'border-transparent text-[#4D4844] hover:border-[#1C1B1B]/25 hover:bg-white hover:text-[#1C1B1B]' }}"
                            >
                                Scope Radar
                            </button>
                            <button
                                type="button"
                                wire:click="setRightTab('baseline')"
                                title="Progres & Trace"
                                class="sonex-chat-tab-btn rounded-xl border-2 px-2 py-2 text-[11px] font-black leading-tight {{ $rightTab === 'baseline' ? 'border-[#1C1B1B] bg-[#1C1B1B] text-[#FFD56C] shadow-[2px_2px_0_#1C1B1B]' : 'border-transparent text-[#4D4844] hover:border-[#1C1B1B]/25 hover:bg-white hover:text-[#1C1B1B]' }}"
                            >
                                Progres &amp; Trace
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="closeRightPanel()"
                            title="Sembunyikan panel kanan agar ruang chat lebih lega"
                            aria-label="Sembunyikan panel kanan"
                            class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-xl border-2 border-transparent text-[#4D4844] transition duration-[280ms] ease-[cubic-bezier(0.22,1,0.36,1)] hover:border-[#1C1B1B] hover:bg-white hover:text-[#1C1B1B] active:scale-95 lg:inline-flex"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>

                    <div wire:key="right-tab-panel-{{ $activeProject->id }}-{{ $rightTab }}" data-chat-tab-name="{{ $rightTab }}" class="flex min-h-0 flex-1 flex-col">
                    @if ($rightTab === 'copilot')
                        <div class="flex-1 overflow-hidden">
                            <livewire:agent.copilot-assistant
                                :project-id="$activeProject->id"
                                :embedded="true"
                                :can-insert-to-chat="true"
                                :key="'embedded-copilot-'.$activeProject->id"
                            />
                        </div>
                    @elseif ($rightTab === 'radar')
                        <div class="flex-1 space-y-4 overflow-y-auto p-4">
                            <div data-chat-stagger-item class="flex items-center justify-between rounded-2xl border-2 border-[#1C1B1B] bg-[#E5F4F2] px-3.5 py-2.5 text-xs">
                                <span class="font-extrabold text-[#1C1B1B]">Auto-Masking PII sebelum analisis</span>
                                <input type="checkbox" wire:model="maskPii" class="h-4 w-4 rounded border-2 border-[#1C1B1B] accent-[#60B2AB]">
                            </div>

                            @if ($scopeAnalysis)
                                @php
                                    $isOut = (bool) ($scopeAnalysis['is_out_of_scope'] ?? false);
                                @endphp
                                <div data-chat-stagger-item class="rounded-2xl border-2 border-[#1C1B1B] p-4 shadow-[3px_3px_0_#1C1B1B] {{ $isOut ? 'bg-[#FFE8E3]' : 'bg-[#E5F4F2]' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2.5 py-0.5 text-[10px] font-black text-[#1C1B1B] {{ $isOut ? 'bg-[#FF7E67]' : 'bg-[#60B2AB]' }}">
                                            {{ $isOut ? 'SCOPE CREEP TERDETEKSI' : 'MASIH DALAM SCOPE' }}
                                        </span>
                                        @if (! empty($scopeAnalysis['invoice_number']))
                                            <span class="font-mono text-[11px] font-black text-[#1C1B1B]">
                                                {{ $scopeAnalysis['invoice_number'] }}
                                            </span>
                                        @endif
                                    </div>

                                    @if (! empty($scopeAnalysis['trigger_message']))
                                        <blockquote class="mt-2.5 rounded-xl border-2 border-[#1C1B1B]/15 bg-white px-3 py-2 text-[11px] italic font-medium text-[#4D4844]">
                                            "{{ $scopeAnalysis['trigger_message'] }}"
                                        </blockquote>
                                    @endif

                                    <div class="mt-3 text-xs text-[#1C1B1B]">
                                        <x-markdown :content="$scopeAnalysis['ai_reasoning'] ?? 'Analisis selesai.'" />
                                    </div>

                                    @if ($isOut && ! empty($scopeAnalysis['action_id']))
                                        <div class="mt-3 rounded-xl border-2 border-[#1C1B1B] bg-white p-3">
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="font-medium text-[#77716C]">Estimasi Biaya Add-On</span>
                                                <span class="text-sm font-black text-[#1C1B1B] tabular-nums">
                                                    {{ \App\Models\Project::formatRupiah((int) ($scopeAnalysis['final_addon_fee'] ?? 0)) }}
                                                </span>
                                            </div>
                                            @php
                                                $analysisStatus = strtolower((string) ($scopeAnalysis['status'] ?? 'pending_approval'));
                                                $analysisActionId = (int) $scopeAnalysis['action_id'];
                                                $isExecutedOrFinal = in_array($analysisStatus, ['executed', 'rejected'], true);
                                            @endphp
                                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                                <span class="rounded-md border border-[#1C1B1B]/20 bg-[#FFF5D6] px-2 py-0.5 font-mono text-[10px] font-bold text-[#1C1B1B]">
                                                    Status: {{ strtoupper($analysisStatus) }}
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="openApprovalModal({{ $analysisActionId }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="openApprovalModal({{ $analysisActionId }})"
                                                    class="neo-btn inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-black text-[#1C1B1B] disabled:opacity-60 {{ $isExecutedOrFinal ? 'bg-[#60B2AB]' : 'bg-[#FF7E67]' }}"
                                                >
                                                    <span wire:loading.remove wire:target="openApprovalModal({{ $analysisActionId }})">
                                                        {{ $isExecutedOrFinal ? 'Lihat Detail & Invoice →' : 'Review & Setujui (HITL) →' }}
                                                    </span>
                                                    <span wire:loading.inline-flex wire:target="openApprovalModal({{ $analysisActionId }})" class="hidden items-center gap-1.5">
                                                        <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-[#1C1B1B]"></span>
                                                        <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-[#1C1B1B]"></span>
                                                        <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-[#1C1B1B]"></span>
                                                        <span>Membuka…</span>
                                                    </span>
                                                </button>
                                            </div>
                                        </div>
                                    @elseif (! empty($scopeAnalysis['suggested_reply']))
                                        <div class="mt-3 rounded-xl border-2 border-[#1C1B1B] bg-white p-3">
                                            <p class="text-[11px] font-black text-[#1C1B1B]">Saran Balasan Sopan:</p>
                                            <div class="mt-1 text-xs text-[#4D4844]">
                                                <x-markdown :content="$scopeAnalysis['suggested_reply']" />
                                            </div>
                                            <button
                                                type="button"
                                                x-on:click="window.dispatchEvent(new CustomEvent('sonex-fill-chat-draft', { detail: { text: @js($scopeAnalysis['suggested_reply']) } }))"
                                                class="mt-2 text-[11px] font-black text-[#1C1B1B] underline decoration-2 decoration-[#FFD56C]"
                                            >
                                                Masukkan ke kolom chat →
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div data-chat-stagger-item class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/25 bg-[#FFFBF4] p-6 text-center">
                                    <p class="text-xs font-black text-[#1C1B1B]">Belum Ada Analisis Scope Creep</p>
                                    <p class="mt-1 text-[11px] font-medium leading-relaxed text-[#77716C]">
                                        Klik tombol <strong>⚡ Cek Scope AI</strong> pada salah satu chat klien (atau centang beberapa bubble sekaligus) untuk membandingkan permintaan klien terhadap baseline kontrak.
                                    </p>
                                </div>
                            @endif

                            <div data-chat-stagger-item class="pt-1">
                                <a
                                    href="{{ route('projects.radar', $activeProject) }}"
                                    class="inline-flex items-center gap-1 text-xs font-extrabold text-[#1C1B1B] underline decoration-2 decoration-[#FFD56C] underline-offset-4 hover:decoration-[#1C1B1B]"
                                >
                                    <span>Buka halaman penuh Scope Creep Radar →</span>
                                </a>
                            </div>
                        </div>
                    @else
                        {{-- TAB 3: CHECKLIST DELIVERABLE (SINKRON KE PORTAL KLIEN) + LIVE AGENT TRACE --}}
                        <div class="flex-1 space-y-4 overflow-y-auto p-3.5 sm:p-4">
                            <div data-chat-stagger-item class="rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-3.5 shadow-[3px_3px_0_#1C1B1B]">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="text-xs font-black text-[#1C1B1B]">Progres Deliverable Proyek</h3>
                                        <p class="mt-0.5 text-[11px] font-medium text-[#77716C]">Centang item selesai — otomatis memperbarui progress bar di Portal Klien.</p>
                                    </div>
                                    <span class="shrink-0 rounded-lg border-2 border-[#1C1B1B] bg-white px-2 py-0.5 text-[11px] font-black text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] tabular-nums">
                                        Revisi {{ $activeProject->used_revisions }}/{{ $activeProject->max_revisions }}
                                    </span>
                                </div>

                                <div class="mt-3 space-y-2">
                                    @foreach ($activeProject->scopeItems as $scopeItem)
                                        @php
                                            $done = $scopeItem->status === \App\Enums\ScopeItemStatus::COMPLETED;
                                        @endphp
                                        <button
                                            type="button"
                                            wire:key="chat-scope-item-{{ $scopeItem->id }}"
                                            wire:click="toggleScopeItemStatus({{ $scopeItem->id }})"
                                            data-chat-stagger-item
                                            class="flex w-full items-start gap-2.5 rounded-xl border-2 px-3 py-2 text-left transition duration-[280ms] ease-[cubic-bezier(0.22,1,0.36,1)] active:scale-[0.985] {{ $done ? 'border-[#1C1B1B] bg-[#E5F4F2]' : 'border-[#1C1B1B]/20 bg-white hover:border-[#1C1B1B]' }}"
                                        >
                                            <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded border-2 border-[#1C1B1B] {{ $done ? 'bg-[#60B2AB] text-[#1C1B1B]' : 'bg-white' }}">
                                                @if ($done)
                                                    <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                @endif
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-xs font-bold {{ $done ? 'line-through text-[#4D4844]' : 'text-[#1C1B1B]' }}">
                                                    {{ $scopeItem->title }}
                                                </span>
                                                @if ($scopeItem->is_addon)
                                                    <span class="text-[10px] font-extrabold text-[#256D67]">
                                                        Add-On · {{ \App\Models\Project::formatRupiah((int) $scopeItem->addon_fee) }}
                                                    </span>
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <livewire:agent.live-agent-trace
                                :project-id="$activeProject->id"
                                :run-id="$activeRunId"
                                :key="'chat-live-trace-'.$activeProject->id"
                            />
                        </div>
                    @endif
                    </div>
                </section>
                </div>
            @endif
        </div>
        </div>
    @endif

    @if ($reviewingActionId !== null)
        <livewire:approvals.approval-detail-modal
            :action-id="$reviewingActionId"
            :key="'chat-approval-detail-'.$reviewingActionId"
        />
    @endif
</div>
