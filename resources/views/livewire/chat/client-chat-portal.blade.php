<div class="mx-auto max-w-7xl">
    @if (! $isVerified)
        @if ($invitationExpired)
            {{-- LINK UNDANGAN KEDALUWARSA --}}
            <div class="mx-auto my-8 max-w-md rounded-3xl border border-amber-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>

                <p class="mt-4 text-[11px] font-bold tracking-wider text-amber-700 uppercase">Link Undangan Kedaluwarsa</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-zinc-950">{{ $project->title }}</h1>
                <p class="mt-2 text-xs leading-relaxed text-zinc-600">
                    Link undangan ini sudah melewati masa berlaku. Hubungi
                    <span class="font-semibold text-zinc-800">{{ $project->user?->name ?? 'freelancer Anda' }}</span>
                    untuk mengirim ulang undangan portal proyek.
                </p>
            </div>
        @else
        {{-- GERBANG KEAMANAN: VERIFIKASI 1X OTP GMAIL + TRUSTED DEVICE BINDING --}}
        <div
            class="mx-auto my-8 max-w-md rounded-3xl border border-zinc-200/90 bg-white p-6 shadow-sm sm:p-8"
            x-data="sonexClientOtpGate({
                autoRequest: {{ $otpSent ? 'false' : 'true' }},
                initialResendIn: {{ (int) $resendAvailableIn }},
                otpLength: 6,
            })"
            x-on:client-portal-otp-sent.window="startCountdown($event.detail.retryAfter)"
            x-on:client-portal-otp-failed.window="onOtpFailed()"
        >
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-zinc-950 text-white">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>

            <p class="mt-4 text-[11px] font-bold tracking-wider text-emerald-700 uppercase">Verifikasi Perangkat Klien (1x Saja)</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-zinc-950">{{ $project->title }}</h1>
            <p class="mt-1 text-xs leading-relaxed text-zinc-500">
                Dikelola oleh <span class="font-semibold text-zinc-800">{{ $project->user?->name ?? 'Freelancer SONEX' }}</span>.
                Konfirmasikan email resmi klien (<span class="font-mono font-semibold text-zinc-700">{{ $maskedEmailHint }}</span>) satu kali untuk mengikat perangkat ini dan mengaktifkan kunci End-to-End Encryption.
            </p>

            @if ($authError)
                <div
                    class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800"
                    role="alert"
                    x-init="$nextTick(() => $refs.otpInput?.focus())"
                >
                    {{ $authError }}
                </div>
            @endif

            @if ($authNotice)
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800" role="status">
                    {{ $authNotice }}
                </div>
            @endif

            @if (! $otpSent)
                {{-- Status pengiriman otomatis: JS memanggil requestOtpAutomatically() saat halaman dibuka --}}
                <div class="mt-5 space-y-4">
                    <div class="flex items-start gap-3 rounded-2xl border border-zinc-200 bg-zinc-50 p-4">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-700 ring-1 ring-zinc-200">
                            <svg x-show="autoRequesting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 109 9" />
                            </svg>
                            <svg x-show="! autoRequesting" style="display: none;" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <p
                                class="text-xs font-semibold text-zinc-900"
                                x-text="autoRequesting ? 'Mengirim kode verifikasi ke email resmi klien...' : 'Kode verifikasi belum terkirim'"
                            ></p>
                            <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">
                                Kode 6 digit dikirim otomatis ke
                                <span class="font-mono font-semibold text-zinc-700">{{ $maskedEmailHint }}</span>.
                                Tidak perlu mengetik email lagi.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        wire:click="requestOtpAutomatically"
                        wire:loading.attr="disabled"
                        wire:target="requestOtpAutomatically"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-zinc-950 px-4 py-3 text-xs font-semibold text-white shadow-xs transition hover:bg-zinc-800 disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="requestOtpAutomatically">Kirim Ulang Kode Verifikasi</span>
                        <span wire:loading wire:target="requestOtpAutomatically">Mengirim Kode OTP...</span>
                    </button>

                    <button
                        type="button"
                        x-on:click="showManualEmail = ! showManualEmail"
                        class="block w-full text-center text-xs font-semibold text-zinc-500 hover:text-zinc-950"
                    >
                        Gunakan email lain (opsional)
                    </button>

                    <form x-show="showManualEmail" style="display: none;" wire:submit="requestOtp" class="space-y-3">
                        <div>
                            <label for="client-portal-email" class="block text-xs font-semibold text-zinc-700">
                                Alamat Email Resmi Klien
                            </label>
                            <input
                                id="client-portal-email"
                                type="email"
                                required
                                wire:model="emailInput"
                                placeholder="Masukkan email Anda ({{ $maskedEmailHint }})"
                                class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 placeholder:text-zinc-400 focus:border-zinc-950 focus:outline-none"
                            >
                            <p class="mt-1 text-[11px] text-zinc-500">
                                Email harus sama dengan email klien yang terdaftar pada proyek ini.
                            </p>
                        </div>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="requestOtp"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-xs font-semibold text-zinc-800 shadow-xs transition hover:bg-zinc-50 disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="requestOtp">Kirim Kode Verifikasi ke Email</span>
                            <span wire:loading wire:target="requestOtp">Mengirim Kode OTP...</span>
                        </button>
                    </form>
                </div>
            @else
                <form wire:submit="verifyOtp" x-ref="otpForm" class="mt-5 space-y-4">
                    <div>
                        <label for="client-portal-otp" class="block text-xs font-semibold text-zinc-700">
                            6 Digit Kode Verifikasi Email
                        </label>
                        <input
                            id="client-portal-otp"
                            x-ref="otpInput"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9]*"
                            maxlength="6"
                            required
                            autofocus
                            wire:model="otpInput"
                            x-on:input.capture="onOtpInput($event)"
                            x-on:paste="onOtpPaste($event)"
                            placeholder="Contoh: 482910"
                            class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-center font-mono text-lg font-bold tracking-[0.35em] text-zinc-950 placeholder:font-sans placeholder:text-sm placeholder:font-normal placeholder:tracking-normal focus:border-zinc-950 focus:outline-none"
                        >
                        <p class="mt-1.5 text-[11px] text-zinc-500">
                            Kode dikirim ke <span class="font-mono font-semibold text-zinc-700">{{ $maskedEmailHint }}</span>
                            dan berlaku <strong>{{ $otpExpiryMinutes }} menit</strong>.
                        </p>
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="verifyOtp"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-zinc-950 px-4 py-3 text-xs font-semibold text-white shadow-xs transition hover:bg-zinc-800 disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="verifyOtp">Verifikasi &amp; Buka Portal Proyek</span>
                        <span wire:loading wire:target="verifyOtp">Memverifikasi Perangkat...</span>
                    </button>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <button
                            type="button"
                            wire:click="resendOtp"
                            wire:loading.attr="disabled"
                            wire:target="resendOtp"
                            :disabled="! canResend"
                            class="text-xs font-semibold text-emerald-700 hover:text-emerald-900 disabled:cursor-not-allowed disabled:text-zinc-400"
                            x-text="resendLabel"
                        >Kirim ulang kode OTP</button>

                        <button
                            type="button"
                            wire:click="backToEmailStep"
                            class="text-xs font-semibold text-zinc-500 hover:text-zinc-950"
                        >
                            ← Ganti email
                        </button>
                    </div>
                </form>
            @endif

            <div class="mt-6 rounded-2xl border border-zinc-100 bg-zinc-50 p-3 text-[11px] leading-relaxed text-zinc-500">
                <strong class="text-zinc-700">Kenapa perlu verifikasi ini?</strong> Meski seseorang mengetahui link portal ini, mereka tetap tidak bisa masuk atau mendekripsi chat tanpa kode sekali pakai dari inbox email Anda. Setelah diverifikasi, browser ini otomatis dikenali selama 30 hari.
            </div>
        </div>
        @endif
    @else
        {{-- PORTAL HUB PROYEK KLIEN 2 KOLOM (CHAT E2EE + LIVE PROJECT DASHBOARD) --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- KOLOM KIRI (60%): CHAT E2EE + QUICK CHIPS + KARTU INVOICE --}}
            <section
                wire:key="client-e2ee-room-{{ $project->id }}-{{ $activeDevice->id }}"
                wire:poll.2500ms="pollRoom"
                x-data="sonexE2eeRoom()"
                x-on:sonex-e2ee-state.window="onStateEvent($event.detail.state)"
                class="flex flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs lg:col-span-7 lg:h-[720px]"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200/80 px-4 py-3.5">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h1 class="truncate text-sm font-bold text-zinc-950">{{ $project->title }}</h1>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $project->status->badgeClasses() }}">
                                {{ $project->status->label() }}
                            </span>
                        </div>
                        <p class="mt-0.5 truncate text-xs text-zinc-500">
                            Chat langsung dengan <strong class="text-zinc-800">{{ $project->user?->name ?? 'Freelancer' }}</strong>
                            @if ($project->user?->profession)
                                ({{ $project->user->profession }})
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            x-show="peerFingerprint"
                            style="display: none;"
                            class="hidden rounded-lg border border-zinc-200 bg-zinc-50 px-2 py-1 font-mono text-[10px] text-zinc-600 sm:inline-flex"
                            title="Fingerprint Kunci E2EE Freelancer (cocokkan dengan freelancer untuk verifikasi)"
                        >
                            FP: <span class="ml-1 font-semibold text-zinc-900" x-text="peerFingerprint"></span>
                        </span>
                        <span
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-semibold"
                            :class="e2eeReady ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20'"
                        >
                            <span>🔒</span>
                            <span x-text="e2eeReady ? 'Kunci E2EE Tersinkron' : 'Menunggu Sinkronisasi Kunci'"></span>
                        </span>
                    </div>
                </div>

                @if ($roomError)
                    <div class="mx-4 mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800">
                        {{ $roomError }}
                    </div>
                @endif

                <template x-if="e2eeError">
                    <div class="mx-4 mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800" x-text="e2eeError"></div>
                </template>

                <template x-if="e2eeWarning">
                    <div class="mx-4 mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900" x-text="e2eeWarning"></div>
                </template>

                <template x-if="peerKeyAlert">
                    <div class="mx-4 mt-3 rounded-xl border border-rose-300 bg-rose-50 p-3 text-xs text-rose-900">
                        <p class="font-bold" x-text="'Peringatan Keamanan TOFU: ' + peerKeyAlert.label"></p>
                        <p class="mt-1 text-[11px] leading-relaxed">
                            Fingerprint lama: <code class="rounded bg-white px-1 font-mono" x-text="peerKeyAlert.expectedFingerprint"></code>
                            · Baru: <code class="rounded bg-white px-1 font-mono" x-text="peerKeyAlert.receivedFingerprint"></code>.
                            Pengiriman & pembungkusan kunci ditahan hingga Anda memastikan perubahan kunci ini sah kepada freelancer.
                        </p>
                        <button
                            type="button"
                            @click="confirmPeerKeyChange()"
                            class="mt-2 rounded-lg bg-rose-700 px-3 py-1 text-[11px] font-semibold text-white hover:bg-rose-800"
                        >
                            Saya Sudah Verifikasi · Percayai Kunci Baru
                        </button>
                    </div>
                </template>

                {{-- Stream Pesan Terenkripsi dengan Smart Scroll --}}
                <div
                    x-data="sonexChatScroll()"
                    x-on:sonex-force-scroll.window="jumpToLatest()"
                    class="relative min-h-0 flex-1 bg-zinc-50/50"
                >
                    <div
                        x-ref="scrollBox"
                        @scroll.passive="onScroll()"
                        class="h-full space-y-3 overflow-y-auto p-4"
                    >
                    @forelse ($chatMessages as $msg)
                        @if ($msg->sender_role === \App\Models\ChatMessage::SENDER_SYSTEM_INVOICE && $msg->agentAction && $msg->agentAction->status === \App\Enums\ActionStatus::EXECUTED)
                            <div wire:key="client-msg-{{ $msg->id }}" class="mx-auto max-w-md rounded-2xl border border-emerald-200 bg-emerald-50/90 p-3.5 shadow-2xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-full bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white uppercase">
                                        Addendum Scope & Invoice Resmi
                                    </span>
                                    <span class="font-mono text-[11px] font-semibold text-emerald-950">
                                        {{ $msg->agentAction->invoice_number }}
                                    </span>
                                </div>
                                <p class="mt-2 text-xs font-bold text-zinc-950">
                                    Biaya Tambahan: {{ \App\Models\Project::formatRupiah((int) $msg->agentAction->final_addon_fee) }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-zinc-600">
                                    Salinan lengkap juga telah dikirimkan ke email resmi Anda.
                                </p>
                                <div class="mt-2.5 flex items-center justify-between">
                                    <span class="text-[10px] text-zinc-500">{{ $msg->created_at?->format('d M Y H:i') }}</span>
                                    <a
                                        href="{{ route('client.invoices.download', ['token' => $portalToken, 'action' => $msg->agentAction->id]) }}"
                                        class="inline-flex items-center gap-1 rounded-lg bg-zinc-950 px-3 py-1 text-[11px] font-semibold text-white hover:bg-zinc-800"
                                    >
                                        <span>Unduh Invoice PDF</span>
                                    </a>
                                </div>
                            </div>
                        @elseif ($msg->sender_role === \App\Models\ChatMessage::SENDER_FREELANCER)
                            {{-- Bubble Freelancer (Kiri) --}}
                            @php
                                $portalFreelancerName = $msg->resolvedSenderName($project);
                                $isDeletedForEveryone = $msg->isDeletedForEveryone();
                                $portalFreelancerMeta = [
                                    'id' => $msg->id,
                                    'isOwn' => false,
                                    'canModify' => false,
                                    'canDelete' => ! $isReadOnlyRoom,
                                    'canDeleteForEveryone' => false,
                                    'isDeletedForEveryone' => $isDeletedForEveryone,
                                    'senderName' => $portalFreelancerName,
                                    'sentTime' => $msg->created_at?->format('H.i') ?? '',
                                    'isRead' => $msg->read_by_client_at !== null,
                                    'readAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->read_by_client_at),
                                    'deliveredAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->created_at),
                                    'editedAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->edited_at),
                                ];
                            @endphp
                            <div wire:key="client-msg-{{ $msg->id }}" class="flex justify-start">
                                <div
                                    @contextmenu.prevent="openMessageMenu($event, @js($portalFreelancerMeta))"
                                    @touchstart.passive="startLongPress($event, @js($portalFreelancerMeta))"
                                    @touchmove.passive="moveLongPress($event)"
                                    @touchend="cancelLongPress()"
                                    @touchcancel="cancelLongPress()"
                                    class="max-w-[85%] rounded-2xl rounded-tl-sm border border-zinc-200 bg-white px-3.5 py-2.5 shadow-2xs"
                                >
                                    <div class="mb-1">
                                        <span class="text-[11px] font-semibold text-zinc-800">{{ $portalFreelancerName }}</span>
                                    </div>
                                    @if ($isDeletedForEveryone)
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
                                        @if ($msg->reply_to_message_id)
                                            <div class="mb-2 rounded-lg border-l-2 border-zinc-400 bg-zinc-50 px-2.5 py-1.5 text-[11px]">
                                                <p class="font-semibold text-zinc-700">{{ $msg->replyTo?->resolvedSenderName($project) ?? 'Pesan dihapus' }}</p>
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
                                    @endif
                                </div>
                            </div>
                        @elseif ($msg->sender_role === \App\Models\ChatMessage::SENDER_CLIENT)
                            {{-- Bubble Klien Sendiri (Kanan) --}}
                            @php
                                $portalClientName = $msg->resolvedSenderName($project);
                                $isDeletedForEveryone = $msg->isDeletedForEveryone();
                                $portalClientMeta = [
                                    'id' => $msg->id,
                                    'isOwn' => true,
                                    'canModify' => ! $isReadOnlyRoom && ! $isDeletedForEveryone,
                                    'canDelete' => ! $isReadOnlyRoom,
                                    'canDeleteForEveryone' => ! $isReadOnlyRoom && ! $isDeletedForEveryone,
                                    'isDeletedForEveryone' => $isDeletedForEveryone,
                                    'senderName' => $portalClientName,
                                    'sentTime' => $msg->created_at?->format('H.i') ?? '',
                                    'isRead' => $msg->read_by_freelancer_at !== null,
                                    'readAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->read_by_freelancer_at),
                                    'deliveredAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->created_at),
                                    'editedAt' => \App\Models\ChatMessage::formatInfoTimestamp($msg->edited_at),
                                ];
                            @endphp
                            <div wire:key="client-msg-{{ $msg->id }}" class="flex justify-end">
                                <div
                                    @contextmenu.prevent="openMessageMenu($event, @js($portalClientMeta))"
                                    @touchstart.passive="startLongPress($event, @js($portalClientMeta))"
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
                                                <p class="font-semibold text-zinc-200">{{ $msg->replyTo?->resolvedSenderName($project) ?? 'Pesan dihapus' }}</p>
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
                                            @if ($msg->read_by_freelancer_at)
                                                <span
                                                    class="inline-flex items-center text-sky-400"
                                                    title="Dibaca freelancer · {{ $msg->read_by_freelancer_at->format('d M Y, H:i') }}"
                                                    aria-label="Dibaca freelancer"
                                                >
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2 12.5l4 4L15 7.5" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 16.5l1.5 1.5L22 7.5" />
                                                    </svg>
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center text-zinc-400"
                                                    title="Terkirim (belum dibaca freelancer)"
                                                    aria-label="Terkirim"
                                                >
                                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2 12.5l4 4L15 7.5" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 16.5l1.5 1.5L22 7.5" />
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
                            <p class="text-xs font-semibold text-zinc-900">Selamat Datang, {{ $project->client_name }}!</p>
                            <p class="mx-auto mt-1 max-w-sm text-[11px] leading-relaxed text-zinc-500">
                                Gunakan ruang chat terenkripsi ini untuk menanyakan progres, mengirim masukan revisi, atau mendiskusikan kebutuhan tambahan.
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

                {{-- Quick Action Chips & Composer --}}
                <div class="shrink-0 border-t border-zinc-200/80 bg-white p-3.5">
                    @if ($isReadOnlyRoom)
                        <p class="rounded-xl bg-zinc-100 px-3 py-2 text-center text-xs font-medium text-zinc-600">
                            Proyek ini berstatus <strong>{{ $project->status->label() }}</strong>. Riwayat chat & dokumen invoice tetap tersedia untuk Anda unduh.
                        </p>
                    @else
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
                                :placeholder="pendingAttachment ? 'Tambahkan keterangan (opsional)...' : 'Tulis pesan terenkripsi untuk {{ $project->user?->name ?? 'Freelancer' }}...'"
                                class="block min-h-[42px] max-h-36 w-full resize-none overflow-y-hidden rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-zinc-950 placeholder:text-zinc-400 focus:border-zinc-950 focus:outline-none"
                            ></textarea>
                            <button
                                type="button"
                                @click="sendEncrypted()"
                                :disabled="!draft.trim() && !pendingAttachment"
                                class="inline-flex h-[42px] shrink-0 items-center justify-center rounded-xl bg-zinc-950 px-4 text-xs font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-50"
                            >
                                <span x-text="editingMessage ? 'Simpan' : 'Kirim'"></span>
                            </button>
                        </div>
                    @endif
                </div>

                @include('livewire.chat.partials.message-context-menu')
            </section>

            {{-- KOLOM KANAN (40%): LIVE PROJECT TRACKER, KUOTA REVISI, SCOPE & INVOICE --}}
            <aside class="space-y-4 lg:col-span-5">
                {{-- Card 1: Progress Bar, Deadline & Kuota Revisi --}}
                <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xs font-bold tracking-wider text-zinc-900 uppercase">Ringkasan Progres Proyek</h2>
                        <span class="text-sm font-bold text-emerald-700 tabular-nums">{{ $progressPercent }}%</span>
                    </div>

                    <div class="mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-zinc-100">
                        <div
                            class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                            style="width: {{ $progressPercent }}%"
                        ></div>
                    </div>
                    <p class="mt-1.5 text-[11px] text-zinc-500">
                        {{ $completedScopeCount }} dari {{ $totalScopeCount }} deliverable selesai dikerjakan
                    </p>

                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-zinc-100 pt-4">
                        <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3">
                            <p class="text-[11px] font-medium text-zinc-500">Target Tenggat</p>
                            @if ($project->deadline)
                                <p class="mt-0.5 text-sm font-bold text-zinc-950">{{ $project->deadline->format('d M Y') }}</p>
                                <p class="mt-0.5 text-[11px] font-medium {{ $daysRemaining !== null && $daysRemaining < 0 ? 'text-rose-600' : 'text-zinc-600' }}">
                                    @if ($daysRemaining === 0)
                                        Tenggat hari ini
                                    @elseif ($daysRemaining > 0)
                                        {{ $daysRemaining }} hari tersisa
                                    @else
                                        Lewat {{ abs((int) $daysRemaining) }} hari
                                    @endif
                                </p>
                            @else
                                <p class="mt-0.5 text-sm font-bold text-zinc-700">Fleksibel</p>
                            @endif
                        </div>

                        <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3">
                            <p class="text-[11px] font-medium text-zinc-500">Kuota Revisi Gratis</p>
                            <p class="mt-0.5 text-sm font-bold text-zinc-950 tabular-nums">
                                {{ $project->used_revisions }} / {{ $project->max_revisions }} terpakai
                            </p>
                            @php
                                $remainingRevs = max(0, (int) $project->max_revisions - (int) $project->used_revisions);
                            @endphp
                            <p class="mt-0.5 text-[11px] font-medium {{ $remainingRevs === 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                {{ $remainingRevs > 0 ? "Sisa {$remainingRevs}x revisi" : 'Kuota revisi habis' }}
                            </p>
                        </div>
                    </div>
                </section>

                {{-- Card 2: Checklist Deliverable & Scope yang Disepakati --}}
                <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                    <h2 class="text-xs font-bold tracking-wider text-zinc-900 uppercase">
                        Deliverable yang Disepakati ({{ $totalScopeCount }})
                    </h2>
                    <p class="mt-0.5 text-[11px] text-zinc-500">
                        Daftar pekerjaan resmi sesuai kesepakatan kontrak & addendum yang disetujui.
                    </p>

                    <div class="mt-3 max-h-60 space-y-2 overflow-y-auto pr-1">
                        @forelse ($project->scopeItems as $item)
                            @php
                                $isDone = $item->status === \App\Enums\ScopeItemStatus::COMPLETED;
                            @endphp
                            <div class="flex items-start justify-between gap-2.5 rounded-xl border px-3 py-2.5 {{ $isDone ? 'border-emerald-200 bg-emerald-50/40' : 'border-zinc-200/80 bg-zinc-50/40' }}">
                                <div class="flex min-w-0 items-start gap-2.5">
                                    <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full {{ $isDone ? 'bg-emerald-600 text-white' : 'border border-zinc-300 bg-white' }}">
                                        @if ($isDone)
                                            <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold {{ $isDone ? 'text-emerald-950' : 'text-zinc-900' }}">{{ $item->title }}</p>
                                        @if ($item->description)
                                            <p class="mt-0.5 text-[11px] text-zinc-500">{{ $item->description }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="shrink-0 text-right">
                                    @if ($item->is_addon)
                                        <span class="inline-block rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 tabular-nums">
                                            +{{ \App\Models\Project::formatRupiah((int) $item->addon_fee) }}
                                        </span>
                                    @else
                                        <span class="inline-block rounded-md bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-600">
                                            {{ $isDone ? 'Selesai' : 'Kontrak Awal' }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-zinc-500">Belum ada deliverable tercatat.</p>
                        @endforelse
                    </div>
                </section>

                {{-- Card 3: Ringkasan Nilai Proyek & Arsip Invoice PDF --}}
                <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                    <h2 class="text-xs font-bold tracking-wider text-zinc-900 uppercase">Nilai Kontrak & Dokumen Invoice</h2>

                    <div class="mt-3 space-y-1.5 rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3 text-xs">
                        <div class="flex items-center justify-between text-zinc-600">
                            <span>Nilai Kontrak Awal</span>
                            <span class="font-semibold text-zinc-900 tabular-nums">{{ \App\Models\Project::formatRupiah((int) $project->base_budget) }}</span>
                        </div>
                        @if ($project->approved_addon_total > 0)
                            <div class="flex items-center justify-between text-emerald-700">
                                <span>Total Addendum / Add-On</span>
                                <span class="font-semibold tabular-nums">+{{ \App\Models\Project::formatRupiah((int) $project->approved_addon_total) }}</span>
                            </div>
                        @endif
                        <div class="flex items-center justify-between border-t border-zinc-200 pt-1.5 text-sm font-bold text-zinc-950">
                            <span>Total Nilai Proyek</span>
                            <span class="tabular-nums">{{ \App\Models\Project::formatRupiah($project->total_budget) }}</span>
                        </div>
                    </div>

                    <div class="mt-3 space-y-2">
                        @forelse ($executedInvoices as $inv)
                            <div class="flex items-center justify-between rounded-xl border border-zinc-200 px-3 py-2">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-semibold text-zinc-900">{{ $inv->invoice_number }}</p>
                                    <p class="text-[11px] text-zinc-500 tabular-nums">
                                        {{ \App\Models\Project::formatRupiah((int) $inv->final_addon_fee) }}
                                        · {{ $inv->executed_at?->format('d M Y') }}
                                    </p>
                                </div>
                                <a
                                    href="{{ route('client.invoices.download', ['token' => $portalToken, 'action' => $inv->id]) }}"
                                    class="shrink-0 rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] font-semibold text-zinc-800 transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white"
                                >
                                    Unduh PDF
                                </a>
                            </div>
                        @empty
                            <p class="text-[11px] text-zinc-500">Belum ada invoice addendum tambahan pada proyek ini.</p>
                        @endforelse
                    </div>
                </section>
            </aside>
        </div>
    @endif
</div>
