<div class="mx-auto max-w-[1600px] space-y-4">
    @if ($statusBanner)
        <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-900">
            <span>{{ $statusBanner }}</span>
            <button type="button" wire:click="$set('statusBanner', null)" class="text-emerald-700 hover:text-emerald-950">✕</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-medium text-rose-900">
            <span>{{ $errorMessage }}</span>
            <button type="button" wire:click="$set('errorMessage', null)" class="text-rose-700 hover:text-rose-950">✕</button>
        </div>
    @endif

    @if ($projects->isEmpty() && trim($projectSearch) === '')
        <div class="rounded-2xl border border-zinc-200/80 bg-white p-10 text-center shadow-2xs">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-zinc-950 text-white">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m-9 6l3.5-2H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2v2z" />
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-bold text-zinc-950">Belum Ada Ruang Chat Proyek</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-zinc-500">
                Buat proyek pertama lewat Smart Brief Audit untuk mengaktifkan ruang chat End-to-End Encrypted (E2EE) beserta Portal Hub Klien.
            </p>
            <a
                href="{{ route('projects.intake') }}"
                class="mt-5 inline-flex items-center gap-2 rounded-xl bg-zinc-950 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-zinc-800"
            >
                <span>+ Audit Brief Baru</span>
            </a>
        </div>
    @else
        <div
            x-data="sonexChatSplitPane()"
            x-ref="chatGrid"
            x-on:sonex-open-right-panel.window="openRightPanel()"
            :style="gridStyle"
            :data-right-panel="rightPanelOpen ? 'open' : 'closed'"
            :data-resizing="isResizing ? 'true' : 'false'"
            class="sonex-chat-grid grid grid-cols-1 gap-4"
        >
            {{-- COLUMN 1: DAFTAR RUANG CHAT PROYEK --}}
            <section x-ref="projectsCol" class="sonex-chat-projects flex min-w-0 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs xl:h-[740px]">
                <div class="border-b border-zinc-100 p-3.5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xs font-bold tracking-wider text-zinc-900 uppercase">Ruang Chat Proyek</h2>
                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            E2EE AES-256
                        </span>
                    </div>
                    <div class="mt-2.5">
                        <input
                            type="search"
                            wire:model.live.debounce.250ms="projectSearch"
                            placeholder="Cari proyek atau klien..."
                            class="block w-full rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs text-zinc-900 placeholder:text-zinc-400 focus:border-zinc-950 focus:bg-white focus:outline-none"
                        >
                    </div>
                </div>

                <div class="flex-1 divide-y divide-zinc-100 overflow-y-auto">
                    @forelse ($projects as $item)
                        @php
                            $isSelected = $activeProject && $activeProject->id === $item->id;
                        @endphp
                        <button
                            type="button"
                            wire:key="chat-project-{{ $item->id }}"
                            wire:click="selectProject({{ $item->id }})"
                            class="flex w-full items-start justify-between gap-2.5 px-3.5 py-3 text-left transition {{ $isSelected ? 'bg-zinc-950 text-white' : 'hover:bg-zinc-50 text-zinc-900' }}"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5">
                                    <p class="truncate text-xs font-semibold {{ $isSelected ? 'text-white' : 'text-zinc-950' }}">
                                        {{ $item->title }}
                                    </p>
                                </div>
                                <p class="mt-0.5 truncate text-[11px] {{ $isSelected ? 'text-zinc-300' : 'text-zinc-500' }}">
                                    {{ $item->client_name }}
                                </p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex rounded-md px-1.5 py-0.5 text-[10px] font-medium {{ $isSelected ? 'bg-white/15 text-zinc-200' : 'bg-zinc-100 text-zinc-600' }}">
                                        {{ $item->status->label() }}
                                    </span>
                                    @if ($item->pending_actions_count > 0)
                                        <span class="inline-flex rounded-md bg-amber-500/90 px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                            {{ $item->pending_actions_count }} HITL
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if ($item->unread_client_messages_count > 0)
                                <span class="inline-flex min-w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500 px-1.5 py-0.5 text-[11px] font-bold text-white tabular-nums">
                                    {{ $item->unread_client_messages_count }}
                                </span>
                            @endif
                        </button>
                    @empty
                        <p class="px-4 py-8 text-center text-xs text-zinc-500">Proyek tidak ditemukan.</p>
                    @endforelse
                </div>
            </section>

            @if ($activeProject)
                {{-- COLUMN 2: RUANG CHAT END-TO-END ENCRYPTED --}}
                <section
                    wire:key="e2ee-room-freelancer-{{ $activeProject->id }}"
                    wire:poll.2500ms="pollRoom"
                    x-data="sonexE2eeRoom()"
                    x-on:sonex-e2ee-state.window="onStateEvent($event.detail.state)"
                    x-on:sonex-fill-chat-draft.window="fillQuickTemplate($event.detail.text)"
                    class="sonex-chat-main flex min-w-0 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs xl:h-[740px]"
                >
                    {{-- Header Ruang Chat + Kontrol Link & Perangkat --}}
                    <div x-data="{ showSecurity: false }" class="border-b border-zinc-200/80 bg-white px-4 py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('projects.show', $activeProject) }}" class="truncate text-sm font-bold text-zinc-950 hover:underline">
                                        {{ $activeProject->title }}
                                    </a>
                                    <span
                                        class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                        :class="e2eeReady ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20'"
                                    >
                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                        <span x-text="e2eeReady ? 'E2EE Aktif' : 'Menyiapkan Kunci'"></span>
                                    </span>
                                </div>
                                <p class="mt-0.5 truncate text-[11px] text-zinc-500">
                                    {{ $activeProject->client_name }} ({{ $activeProject->client_email }}) · {{ $activeDevices->count() }} perangkat terverifikasi
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5">
                                @if ($portalUrl)
                                    <button
                                        type="button"
                                        @click="copyPortalUrl(@js($portalUrl))"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-[11px] font-semibold text-zinc-800 transition hover:border-zinc-950 hover:bg-white"
                                    >
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                        </svg>
                                        <span x-text="copiedLink ? 'Tersalin!' : 'Link Klien'"></span>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="sendClientPortalInvitation"
                                        wire:loading.attr="disabled"
                                        wire:target="sendClientPortalInvitation"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-800 transition hover:border-emerald-600 hover:bg-emerald-100 disabled:opacity-60"
                                        title="Kirim link undangan ke email klien"
                                    >
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                        <span wire:loading.remove wire:target="sendClientPortalInvitation">Kirim Undangan</span>
                                        <span wire:loading wire:target="sendClientPortalInvitation">Mengirim...</span>
                                    </button>
                                @endif

                                <button
                                    type="button"
                                    @click="showSecurity = !showSecurity"
                                    class="inline-flex items-center gap-1 rounded-xl border border-zinc-200 px-2.5 py-1.5 text-[11px] font-semibold text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-950"
                                    title="Kelola akses perangkat klien"
                                >
                                    <span>Keamanan</span>
                                    <span class="rounded bg-zinc-100 px-1 font-mono text-[10px] text-zinc-700">{{ $activeDevices->count() }}</span>
                                </button>

                                <button
                                    type="button"
                                    x-show="!rightPanelOpen"
                                    x-transition.opacity
                                    @click="openRightPanel()"
                                    style="display: none;"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-zinc-800"
                                    title="Buka kembali panel Tanya Solve, Scope Radar & Progres"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                                    </svg>
                                    <span>Buka Solve</span>
                                </button>
                            </div>
                        </div>

                        {{-- Panel Keamanan Portal & Perangkat Klien --}}
                        <div x-show="showSecurity" x-transition class="mt-3 rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-xs" style="display: none;">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-zinc-900">Proteksi 1x OTP Gmail + Pengikatan Perangkat</p>
                                    <p class="text-[11px] text-zinc-500">Hanya pemilik inbox <span class="font-mono text-zinc-700">{{ $activeProject->client_email }}</span> yang bisa mendaftarkan perangkat baru.</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="if (window.confirm('Buat kunci sesi E2EE baru? Pesan lama yang memakai kunci sebelumnya tidak bisa dibaca ulang, tetapi chat baru akan langsung aktif.')) resetRoomEncryption()"
                                        :disabled="resettingE2ee"
                                        class="rounded-lg border border-amber-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-amber-800 transition hover:bg-amber-50 disabled:opacity-60"
                                    >
                                        <span x-text="resettingE2ee ? 'Mereset...' : 'Reset Ruang E2EE'"></span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="resetPortalLink"
                                        wire:confirm="Reset link portal dan cabut seluruh perangkat klien yang sedang terhubung?"
                                        class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-50"
                                    >
                                        Reset Link & Cabut Semua
                                    </button>
                                </div>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px]">
                                <span class="text-zinc-500">Fingerprint Kunci E2EE Anda (verifikasi out-of-band):</span>
                                <span class="font-mono font-semibold text-zinc-900" x-text="myFingerprint || 'Menyiapkan...'"></span>
                            </div>

                            @if ($portalUrl)
                                <div class="mt-2 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 font-mono text-[11px] text-zinc-600 break-all">
                                    {{ $portalUrl }}
                                </div>
                            @endif

                            <div class="mt-2.5 space-y-1.5">
                                @forelse ($activeDevices as $dev)
                                    <div class="flex items-center justify-between rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-[11px] font-semibold text-zinc-800">{{ $dev->device_label }}</p>
                                            <p class="truncate text-[10px] text-zinc-500">
                                                Aktif {{ $dev->last_active_at?->diffForHumans() ?? 'baru saja' }}
                                                · {{ filled($dev->encrypted_room_key) ? 'Kunci E2EE tersinkron' : 'Menunggu kunci E2EE' }}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="revokeClientDevice({{ $dev->id }})"
                                            class="shrink-0 rounded-md border border-rose-200 px-2 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-50"
                                        >
                                            Putuskan
                                        </button>
                                    </div>
                                @empty
                                    <p class="text-[11px] text-zinc-500">Belum ada perangkat klien yang memverifikasi OTP Gmail.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <template x-if="e2eeError">
                        <div class="mx-4 mt-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800" x-text="e2eeError"></div>
                    </template>

                    <template x-if="e2eeWarning">
                        <div class="mx-4 mt-2.5 flex items-start justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                            <span x-text="e2eeWarning"></span>
                            <button type="button" @click="e2eeWarning = null" class="shrink-0 font-bold text-amber-700 hover:text-amber-950">✕</button>
                        </div>
                    </template>

                    <template x-if="peerKeyAlert">
                        <div class="mx-4 mt-2.5 rounded-xl border border-rose-300 bg-rose-50 p-3 text-xs text-rose-900">
                            <p class="font-bold" x-text="'Peringatan Keamanan TOFU: ' + peerKeyAlert.label"></p>
                            <p class="mt-1 text-[11px] leading-relaxed">
                                Fingerprint lama: <code class="rounded bg-white px-1 font-mono" x-text="peerKeyAlert.expectedFingerprint"></code>
                                · Baru: <code class="rounded bg-white px-1 font-mono" x-text="peerKeyAlert.receivedFingerprint"></code>.
                                Konfirmasikan ke klien secara terpisah (mis. WhatsApp/telepon) sebelum mempercayai kunci baru.
                            </p>
                            <button
                                type="button"
                                @click="confirmPeerKeyChange()"
                                class="mt-2 rounded-lg bg-rose-700 px-3 py-1 text-[11px] font-semibold text-white hover:bg-rose-800"
                            >
                                Verifikasi & Percayai Kunci Baru
                            </button>
                        </div>
                    </template>

                    {{-- Multi-bubble AI Analysis Action Bar --}}
                    <div
                        x-show="selectedMessageIds.length > 0"
                        x-transition
                        class="flex items-center justify-between border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs"
                        style="display: none;"
                    >
                        <span class="font-semibold text-amber-950">
                            <span x-text="selectedMessageIds.length"></span> pesan klien dipilih
                        </span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="selectedMessageIds = []"
                                class="text-[11px] font-medium text-amber-800 hover:underline"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                @click="checkScopeOnDemand()"
                                :disabled="analyzingAi"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-zinc-950 px-3 py-1 text-[11px] font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-60"
                            >
                                <span x-text="analyzingAi ? 'Menganalisis...' : '⚡ Analisis Gabungan Scope AI'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Stream Pesan Chat dengan Smart Scroll --}}
                    <div
                        x-data="sonexChatScroll()"
                        x-on:sonex-force-scroll.window="jumpToLatest()"
                        class="relative min-h-0 flex-1 bg-zinc-50/40"
                    >
                        <div
                            x-ref="scrollBox"
                            @scroll.passive="onScroll()"
                            class="h-full space-y-3 overflow-y-auto p-4"
                        >
                        @forelse ($chatMessages as $msg)
                            @if ($msg->sender_role === \App\Models\ChatMessage::SENDER_SYSTEM_INVOICE && $msg->agentAction)
                                {{-- Kartu Resmi Addendum Invoice di Timeline Chat --}}
                                <div wire:key="chat-msg-{{ $msg->id }}" class="mx-auto max-w-md rounded-2xl border border-emerald-200 bg-emerald-50/80 p-3.5 shadow-2xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white uppercase">
                                            Addendum Resmi & Invoice
                                        </span>
                                        <span class="font-mono text-[11px] font-semibold text-emerald-900">
                                            {{ $msg->agentAction->invoice_number }}
                                        </span>
                                    </div>
                                    <p class="mt-2 text-xs font-semibold text-zinc-950">
                                        Nilai Tambahan Disetujui: {{ \App\Models\Project::formatRupiah((int) $msg->agentAction->final_addon_fee) }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-zinc-600">
                                        Invoice PDF telah diterbitkan dan dikirim ke email resmi klien setelah persetujuan HITL.
                                    </p>
                                    <div class="mt-2.5 flex items-center justify-between">
                                        <span class="text-[10px] text-zinc-500">{{ $msg->created_at?->format('d M H:i') }}</span>
                                        <a
                                            href="{{ route('approvals.download-pdf', $msg->agentAction) }}"
                                            class="inline-flex items-center gap-1 rounded-lg bg-zinc-950 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-zinc-800"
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
                                <div wire:key="chat-msg-{{ $msg->id }}" class="flex justify-start">
                                    <div
                                        @contextmenu.prevent="openMessageMenu($event, @js($clientMsgMeta))"
                                        @touchstart.passive="startLongPress($event, @js($clientMsgMeta))"
                                        @touchmove.passive="moveLongPress($event)"
                                        @touchend="cancelLongPress()"
                                        @touchcancel="cancelLongPress()"
                                        class="max-w-[85%] rounded-2xl rounded-tl-sm border border-zinc-200 bg-white px-3.5 py-2.5 shadow-2xs"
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
                                                            class="inline-flex items-center gap-1 rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-900 hover:bg-amber-200"
                                                        >
                                                            <span>Scope Creep · {{ \App\Models\Project::formatRupiah((int) $msg->flaggedAction->final_addon_fee) }}</span>
                                                            <span>({{ $msg->flaggedAction->status->label() }})</span>
                                                        </button>
                                                    @endif
                                                </div>

                                                <button
                                                    type="button"
                                                    @click="checkScopeOnDemand({{ $msg->id }})"
                                                    :disabled="analyzingAi"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[10px] font-semibold text-zinc-800 transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white disabled:opacity-50"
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
                                <div wire:key="chat-msg-{{ $msg->id }}" class="flex justify-end">
                                    <div
                                        @contextmenu.prevent="openMessageMenu($event, @js($freelancerMsgMeta))"
                                        @touchstart.passive="startLongPress($event, @js($freelancerMsgMeta))"
                                        @touchmove.passive="moveLongPress($event)"
                                        @touchend="cancelLongPress()"
                                        @touchcancel="cancelLongPress()"
                                        class="max-w-[85%] rounded-2xl rounded-tr-sm bg-zinc-950 px-3.5 py-2.5 text-white shadow-2xs"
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
                            <div x-show="pendingOutgoingQueue.length === 0" class="my-8 rounded-2xl border border-dashed border-zinc-200 bg-white p-6 text-center">
                                <p class="text-xs font-semibold text-zinc-900">Ruang Chat E2EE Siap Digunakan</p>
                                <p class="mx-auto mt-1 max-w-sm text-[11px] leading-relaxed text-zinc-500">
                                    Klik tombol <strong>Link Klien</strong> di atas dan bagikan ke {{ $activeProject->client_name }}. Klien cukup verifikasi 1x lewat kode OTP ke Gmail mereka, lalu langsung bisa chat terenkripsi & memantau progres proyek.
                                </p>
                            </div>
                        @endforelse

                        @include('livewire.chat.partials.pending-outgoing-bubble')
                        </div>

                        <button
                            type="button"
                            x-show="hasUnseenBelow"
                            x-transition
                            @click="jumpToLatest()"
                            style="display: none;"
                            class="absolute right-4 bottom-3 inline-flex items-center gap-1 rounded-full bg-zinc-950 px-3 py-1.5 text-[11px] font-semibold text-white shadow-md transition hover:bg-zinc-800"
                        >
                            <span>↓ Pesan terbaru</span>
                        </button>
                    </div>

                    {{-- Composer Chat Manual Terenkripsi --}}
                    <div class="shrink-0 border-t border-zinc-200/80 bg-white p-3">
                        <template x-if="replyingTo">
                            <div class="mb-2 flex items-center justify-between gap-2 rounded-xl border-l-2 border-zinc-950 bg-zinc-100 px-3 py-1.5 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate text-[11px] font-semibold text-zinc-900" x-text="'Membalas ' + replyingTo.senderName"></p>
                                    <p class="truncate text-[11px] text-zinc-500" x-text="replyingTo.preview"></p>
                                </div>
                                <button type="button" @click="cancelReply()" class="shrink-0 rounded-md px-1.5 py-0.5 text-zinc-500 hover:bg-zinc-200 hover:text-zinc-950" aria-label="Batal balas">✕</button>
                            </div>
                        </template>

                        <template x-if="editingMessage">
                            <div class="mb-2 flex items-center justify-between gap-2 rounded-xl border-l-2 border-amber-500 bg-amber-50 px-3 py-1.5 text-xs">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold text-amber-950">Mengedit pesan</p>
                                    <p class="truncate text-[11px] text-amber-800" x-text="editingMessage.originalText"></p>
                                </div>
                                <button type="button" @click="cancelEdit()" class="shrink-0 rounded-md px-1.5 py-0.5 text-amber-700 hover:bg-amber-100 hover:text-amber-950" aria-label="Batal edit">✕</button>
                            </div>
                        </template>

                        @include('livewire.chat.partials.attachment-picker-preview')

                        <div class="flex items-end gap-2">
                            <div class="relative shrink-0" @click.outside="closeAttachMenu()">
                                <button
                                    type="button"
                                    @click="toggleAttachMenu()"
                                    :disabled="Boolean(editingMessage)"
                                    title="Lampirkan dokumen, foto, atau video"
                                    aria-label="Tambah lampiran"
                                    aria-haspopup="menu"
                                    :aria-expanded="attachMenuOpen ? 'true' : 'false'"
                                    class="inline-flex h-[42px] w-[42px] items-center justify-center rounded-xl border border-zinc-300 bg-white text-zinc-700 transition hover:border-zinc-950 hover:bg-zinc-50 hover:text-zinc-950 disabled:opacity-40"
                                >
                                    <svg class="h-5 w-5 transition-transform" :class="attachMenuOpen ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                </button>

                                <div
                                    x-show="attachMenuOpen"
                                    x-transition.opacity.duration.100ms
                                    role="menu"
                                    aria-label="Pilih jenis lampiran"
                                    style="display: none;"
                                    class="absolute bottom-full left-0 z-40 mb-2 w-48 overflow-hidden rounded-2xl border border-white/10 bg-zinc-900/95 p-1.5 text-xs text-zinc-100 shadow-2xl backdrop-blur-md"
                                >
                                    <button
                                        type="button"
                                        role="menuitem"
                                        @click="triggerFilePicker('document')"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-medium text-zinc-100 transition hover:bg-white/10"
                                    >
                                        <svg class="h-4 w-4 shrink-0 text-indigo-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                        </svg>
                                        <span>Dokumen</span>
                                    </button>
                                    <button
                                        type="button"
                                        role="menuitem"
                                        @click="triggerFilePicker('media')"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-medium text-zinc-100 transition hover:bg-white/10"
                                    >
                                        <svg class="h-4 w-4 shrink-0 text-sky-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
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
                                :placeholder="pendingAttachment ? 'Tambahkan keterangan (opsional)...' : 'Balas chat klien secara manual (dienkripsi AES-256-GCM di browser Anda)...'"
                                class="block min-h-[42px] max-h-36 w-full resize-none overflow-y-hidden rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-zinc-950 placeholder:text-zinc-400 focus:border-zinc-950 focus:outline-none"
                            ></textarea>
                            <button
                                type="button"
                                @click="sendEncrypted()"
                                :disabled="!draft.trim() && !pendingAttachment"
                                class="inline-flex h-[42px] shrink-0 items-center gap-1.5 rounded-xl bg-zinc-950 px-4 text-xs font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-50"
                            >
                                <span x-text="editingMessage ? 'Simpan' : 'Kirim'"></span>
                            </button>
                        </div>
                    </div>

                    @include('livewire.chat.partials.message-context-menu')
                </section>

                {{-- DRAG DIVIDER ANTARA CHAT E2EE & PANEL KANAN (XL DESKTOP) --}}
                <div
                    x-show="rightPanelOpen"
                    role="separator"
                    aria-orientation="vertical"
                    aria-label="Geser batas lebar ruang chat dan panel kanan"
                    aria-valuemin="22"
                    aria-valuemax="46"
                    :aria-valuenow="ariaValueNow"
                    tabindex="0"
                    title="Geser kanan/kiri untuk mengatur lebar panel kanan (klik ganda untuk reset)"
                    @pointerdown="startResize($event)"
                    @dblclick="resetWidth()"
                    @keydown="onKeyDown($event)"
                    class="group hidden w-4 shrink-0 cursor-col-resize select-none touch-none items-center justify-center focus:outline-none xl:flex"
                >
                    <span
                        class="h-12 w-1 rounded-full transition-colors"
                        :class="isResizing ? 'bg-zinc-900' : 'bg-zinc-300/80 group-hover:bg-zinc-500 group-focus-visible:bg-zinc-900'"
                    ></span>
                </div>

                {{-- COLUMN 3: PANEL PRIVAT SONEX AI COPILOT & SCOPE RADAR --}}
                <section
                    x-show="rightPanelOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-x-4"
                    x-transition:enter-end="opacity-100 translate-x-0"
                    class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs xl:h-[740px]"
                >
                    {{-- Tab Navigation + Tombol Sembunyikan ke Kanan --}}
                    <div class="flex items-center gap-1 border-b border-zinc-200/80 bg-zinc-50/70 p-1.5">
                        <div class="grid min-w-0 flex-1 grid-cols-3 gap-1">
                            <button
                                type="button"
                                wire:click="setRightTab('copilot')"
                                class="rounded-xl px-2 py-2 text-xs font-semibold transition {{ $rightTab === 'copilot' ? 'bg-zinc-950 text-white shadow-2xs' : 'text-zinc-600 hover:bg-white hover:text-zinc-950' }}"
                            >
                                Tanya Solve
                            </button>
                            <button
                                type="button"
                                wire:click="setRightTab('radar')"
                                class="rounded-xl px-2 py-2 text-xs font-semibold transition {{ $rightTab === 'radar' ? 'bg-zinc-950 text-white shadow-2xs' : 'text-zinc-600 hover:bg-white hover:text-zinc-950' }}"
                            >
                                Scope Radar
                            </button>
                            <button
                                type="button"
                                wire:click="setRightTab('baseline')"
                                class="rounded-xl px-2 py-2 text-xs font-semibold transition {{ $rightTab === 'baseline' ? 'bg-zinc-950 text-white shadow-2xs' : 'text-zinc-600 hover:bg-white hover:text-zinc-950' }}"
                            >
                                Progres & Trace
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="closeRightPanel()"
                            title="Sembunyikan panel kanan agar ruang chat lebih lega"
                            aria-label="Sembunyikan panel kanan"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-zinc-400 transition hover:bg-white hover:text-zinc-900"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>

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
                            <div class="flex items-center justify-between rounded-xl border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs">
                                <span class="font-medium text-zinc-700">Auto-Masking PII sebelum analisis</span>
                                <input type="checkbox" wire:model="maskPii" class="h-4 w-4 rounded border-zinc-300 text-zinc-950 focus:ring-zinc-950">
                            </div>

                            @if ($scopeAnalysis)
                                @php
                                    $isOut = (bool) ($scopeAnalysis['is_out_of_scope'] ?? false);
                                @endphp
                                <div class="rounded-2xl border p-4 {{ $isOut ? 'border-amber-200 bg-amber-50/70' : 'border-emerald-200 bg-emerald-50/70' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $isOut ? 'bg-amber-500 text-white' : 'bg-emerald-600 text-white' }}">
                                            {{ $isOut ? 'SCOPE CREEP TERDETEKSI' : 'MASIH DALAM SCOPE' }}
                                        </span>
                                        @if (! empty($scopeAnalysis['invoice_number']))
                                            <span class="font-mono text-[11px] font-semibold text-zinc-700">
                                                {{ $scopeAnalysis['invoice_number'] }}
                                            </span>
                                        @endif
                                    </div>

                                    @if (! empty($scopeAnalysis['trigger_message']))
                                        <blockquote class="mt-2.5 rounded-xl border border-black/5 bg-white/80 px-3 py-2 text-[11px] italic text-zinc-600">
                                            "{{ $scopeAnalysis['trigger_message'] }}"
                                        </blockquote>
                                    @endif

                                    <div class="mt-3 text-xs text-zinc-800">
                                        <x-markdown :content="$scopeAnalysis['ai_reasoning'] ?? 'Analisis selesai.'" />
                                    </div>

                                    @if ($isOut && ! empty($scopeAnalysis['action_id']))
                                        <div class="mt-3 rounded-xl border border-amber-200/80 bg-white p-3">
                                            <div class="flex items-center justify-between text-xs">
                                                <span class="text-zinc-500">Estimasi Biaya Add-On</span>
                                                <span class="text-sm font-bold text-zinc-950 tabular-nums">
                                                    {{ \App\Models\Project::formatRupiah((int) ($scopeAnalysis['final_addon_fee'] ?? 0)) }}
                                                </span>
                                            </div>
                                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                                <span class="rounded-md bg-zinc-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-zinc-700">
                                                    Status: {{ strtoupper((string) ($scopeAnalysis['status'] ?? 'PENDING_APPROVAL')) }}
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="openApprovalModal({{ (int) $scopeAnalysis['action_id'] }})"
                                                    class="inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-zinc-800"
                                                >
                                                    <span>Review & Setujui (HITL) →</span>
                                                </button>
                                            </div>
                                        </div>
                                    @elseif (! empty($scopeAnalysis['suggested_reply']))
                                        <div class="mt-3 rounded-xl border border-emerald-200 bg-white p-3">
                                            <p class="text-[11px] font-semibold text-zinc-900">Saran Balasan Sopan:</p>
                                            <div class="mt-1 text-xs text-zinc-700">
                                                <x-markdown :content="$scopeAnalysis['suggested_reply']" />
                                            </div>
                                            <button
                                                type="button"
                                                x-on:click="window.dispatchEvent(new CustomEvent('sonex-fill-chat-draft', { detail: { text: @js($scopeAnalysis['suggested_reply']) } }))"
                                                class="mt-2 text-[11px] font-semibold text-emerald-800 underline"
                                            >
                                                Masukkan ke kolom chat →
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="rounded-2xl border border-dashed border-zinc-200 bg-zinc-50/50 p-6 text-center">
                                    <p class="text-xs font-semibold text-zinc-900">Belum Ada Analisis Scope Creep</p>
                                    <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">
                                        Klik tombol <strong>⚡ Cek Scope AI</strong> pada salah satu chat klien (atau centang beberapa bubble sekaligus) untuk membandingkan permintaan klien terhadap baseline kontrak.
                                    </p>
                                </div>
                            @endif

                            <div class="pt-1">
                                <a
                                    href="{{ route('projects.radar', $activeProject) }}"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-zinc-600 hover:text-zinc-950"
                                >
                                    <span>Buka halaman penuh Scope Creep Radar →</span>
                                </a>
                            </div>
                        </div>
                    @else
                        {{-- TAB 3: CHECKLIST DELIVERABLE (SINKRON KE PORTAL KLIEN) + LIVE AGENT TRACE --}}
                        <div class="flex-1 space-y-4 overflow-y-auto p-4">
                            <div class="rounded-2xl border border-zinc-200/80 bg-zinc-50/60 p-3.5">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-xs font-bold text-zinc-950">Progres Deliverable Proyek</h3>
                                        <p class="text-[11px] text-zinc-500">Centang item selesai — otomatis memperbarui progress bar di Portal Klien.</p>
                                    </div>
                                    <span class="rounded-lg bg-white px-2 py-0.5 text-[11px] font-bold text-zinc-800 ring-1 ring-zinc-200 tabular-nums">
                                        Revisi {{ $activeProject->used_revisions }}/{{ $activeProject->max_revisions }}
                                    </span>
                                </div>

                                <div class="mt-3 space-y-1.5">
                                    @foreach ($activeProject->scopeItems as $scopeItem)
                                        @php
                                            $done = $scopeItem->status === \App\Enums\ScopeItemStatus::COMPLETED;
                                        @endphp
                                        <button
                                            type="button"
                                            wire:key="chat-scope-item-{{ $scopeItem->id }}"
                                            wire:click="toggleScopeItemStatus({{ $scopeItem->id }})"
                                            class="flex w-full items-start gap-2.5 rounded-xl border bg-white px-3 py-2 text-left transition {{ $done ? 'border-emerald-200 bg-emerald-50/40' : 'border-zinc-200 hover:border-zinc-400' }}"
                                        >
                                            <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded border {{ $done ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-zinc-300 bg-white' }}">
                                                @if ($done)
                                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                @endif
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-xs font-medium {{ $done ? 'line-through text-zinc-500' : 'text-zinc-900' }}">
                                                    {{ $scopeItem->title }}
                                                </span>
                                                @if ($scopeItem->is_addon)
                                                    <span class="text-[10px] font-semibold text-emerald-700">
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
                </section>
            @endif
        </div>
    @endif

    @if ($reviewingActionId !== null)
        <livewire:approvals.approval-detail-modal
            :action-id="$reviewingActionId"
            :key="'chat-approval-detail-'.$reviewingActionId"
        />
    @endif
</div>
