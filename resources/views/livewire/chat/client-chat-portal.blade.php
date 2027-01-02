<div class="sonex-chat-scope mx-auto max-w-7xl">
    @if (! $isVerified)
        <div class="relative isolate mx-auto my-6 max-w-lg px-4 py-2 sm:my-10 sm:px-0">
            {{-- Dekorasi Luar Angkasa Ringan (Selaras Login & Dashboard SONEX, non-interaktif) --}}
            <div aria-hidden="true" class="pointer-events-none absolute -inset-x-16 -inset-y-6 -z-10 hidden overflow-visible sm:block">
                <div class="sonex-space-item sonex-float opacity-85" style="top: 8px; left: 6px;">
                    <span class="sonex-space-star text-[26px]">✦</span>
                </div>
                <div class="sonex-space-item sonex-float-slow opacity-85" style="top: -4px; right: 2px;">
                    <div class="sonex-space-saturn scale-75">
                        <div class="sonex-space-saturn-core"></div>
                        <div class="sonex-space-saturn-ring"></div>
                    </div>
                </div>
                <div class="sonex-space-item sonex-float-slow opacity-75" style="bottom: 24px; left: -4px;">
                    <div class="sonex-space-planet scale-75">
                        <span class="sonex-space-planet-face">:)</span>
                    </div>
                </div>
                <div class="sonex-space-item sonex-float opacity-75" style="right: 12px; bottom: 14px;">
                    <span class="sonex-space-star text-[24px]">✧</span>
                </div>
            </div>

        @if ($invitationExpired)
            {{-- LINK UNDANGAN KEDALUWARSA --}}
            <div class="neo-card overflow-hidden rounded-3xl shadow-[6px_6px_0_#1C1B1B]">
                <div class="flex items-center justify-between gap-3 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-6 py-4 sm:px-8">
                    <div class="flex h-12 w-12 shrink-0 -rotate-3 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <span class="inline-flex items-center rounded-xl border-2 border-[#1C1B1B] bg-[#FF7E67] px-2.5 py-1 text-[10px] font-black tracking-wide text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
                        Link Undangan Kedaluwarsa
                    </span>
                </div>

                <div class="p-6 sm:p-8">
                    <h1 class="text-xl font-black tracking-tight text-[#1C1B1B] sm:text-2xl">{{ $project->title }}</h1>
                    <p class="mt-2 text-xs font-medium leading-relaxed text-[#4D4844]">
                        Link undangan ini sudah melewati masa berlaku. Hubungi
                        <span class="font-extrabold text-[#1C1B1B]">{{ $project->user?->name ?? 'freelancer Anda' }}</span>
                        untuk mengirim ulang undangan portal proyek.
                    </p>
                </div>
            </div>
        @else
        {{-- GERBANG KEAMANAN: VERIFIKASI 1X OTP GMAIL + TRUSTED DEVICE BINDING --}}
        <div
            class="neo-card overflow-hidden rounded-3xl shadow-[6px_6px_0_#1C1B1B]"
            x-data="sonexClientOtpGate({
                autoRequest: {{ $otpSent ? 'false' : 'true' }},
                initialResendIn: {{ (int) $resendAvailableIn }},
                otpLength: 6,
            })"
            x-on:client-portal-otp-sent.window="startCountdown($event.detail.retryAfter)"
            x-on:client-portal-otp-failed.window="onOtpFailed()"
        >
            {{-- Header Strip Warm Space Neo-Brutalist --}}
            <div class="flex items-center justify-between gap-3 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-5 py-3.5 sm:px-8 sm:py-4">
                <div class="flex h-12 w-12 shrink-0 -rotate-3 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>

                <span class="inline-flex items-center gap-1.5 rounded-xl border-2 border-[#1C1B1B] bg-[#E5F4F2] px-3 py-1 text-[10px] font-black tracking-wide text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
                    <span class="h-2 w-2 rounded-full border border-[#1C1B1B] bg-[#60B2AB]"></span>
                    Verifikasi 1x Saja
                </span>
            </div>

            <div class="p-5 sm:p-8">
                <p class="text-[11px] font-extrabold tracking-wider text-[#256D67] uppercase">Verifikasi Perangkat Klien (1x Saja)</p>
                <h1 class="mt-1 text-xl font-black tracking-tight text-[#1C1B1B] sm:text-2xl">{{ $project->title }}</h1>
                <p class="mt-2 text-xs font-medium leading-relaxed text-[#4D4844]">
                    Dikelola oleh <span class="font-extrabold text-[#1C1B1B]">{{ $project->user?->name ?? 'Freelancer SONEX' }}</span>.
                    Konfirmasikan email resmi klien
                    <span class="inline-block rounded-lg border border-[#1C1B1B]/25 bg-[#FFF5D6] px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#1C1B1B]">{{ $maskedEmailHint }}</span>
                    satu kali untuk mengikat perangkat ini dan mengaktifkan kunci End-to-End Encryption.
                </p>

                @if ($authError)
                    <div
                        class="mt-4 flex items-start gap-2.5 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFE8E3] px-4 py-3 text-xs font-bold text-[#9A2519] shadow-[3px_3px_0_#1C1B1B]"
                        role="alert"
                        x-init="$nextTick(() => $refs.otpInput?.focus())"
                    >
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#C93A2B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                        <span>{{ $authError }}</span>
                    </div>
                @endif

                @if ($authNotice)
                    <div
                        class="mt-4 flex items-start gap-2.5 rounded-2xl border-2 border-[#1C1B1B] bg-[#E5F4F2] px-4 py-3 text-xs font-bold text-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B]"
                        role="status"
                    >
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#256D67]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ $authNotice }}</span>
                    </div>
                @endif

                @if (! $otpSent)
                    {{-- Status pengiriman otomatis: JS memanggil requestOtpAutomatically() saat halaman dibuka --}}
                    <div class="mt-5 space-y-4">
                        <div class="flex items-start gap-3 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-4 shadow-[3px_3px_0_#1C1B1B]">
                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B]">
                                <svg x-show="autoRequesting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 109 9" />
                                </svg>
                                <svg x-show="! autoRequesting" style="display: none;" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p
                                    class="text-xs font-extrabold text-[#1C1B1B]"
                                    x-text="autoRequesting ? 'Mengirim kode verifikasi ke email resmi klien...' : 'Kode verifikasi belum terkirim'"
                                ></p>
                                <p class="mt-1 text-[11px] font-medium leading-relaxed text-[#4D4844]">
                                    Kode 6 digit dikirim otomatis ke
                                    <span class="font-mono font-bold text-[#1C1B1B]">{{ $maskedEmailHint }}</span>.
                                    Tidak perlu mengetik email lagi.
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            wire:click="requestOtpAutomatically"
                            wire:loading.attr="disabled"
                            wire:target="requestOtpAutomatically"
                            class="neo-btn flex w-full items-center justify-center gap-2 rounded-2xl bg-[#1C1B1B] px-4 py-3.5 text-xs font-black text-[#FFD56C] hover:bg-[#2F2D2D] disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="requestOtpAutomatically">Kirim Ulang Kode Verifikasi</span>
                            <span wire:loading wire:target="requestOtpAutomatically">Mengirim Kode OTP...</span>
                        </button>

                        <button
                            type="button"
                            x-on:click="showManualEmail = ! showManualEmail"
                            class="block w-full text-center text-xs font-extrabold text-[#77716C] underline decoration-2 decoration-[#FFD56C] underline-offset-4 transition hover:text-[#1C1B1B]"
                        >
                            Gunakan email lain (opsional)
                        </button>

                        <form
                            x-show="showManualEmail"
                            x-transition:enter="sonex-chat-t-drawer-enter"
                            x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.985]"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="sonex-chat-t-drawer-leave"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 -translate-y-2 scale-[0.985]"
                            style="display: none;"
                            wire:submit="requestOtp"
                            class="space-y-3 rounded-2xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] p-4"
                        >
                            <div>
                                <label for="client-portal-email" class="block text-xs font-extrabold text-[#1C1B1B]">
                                    Alamat Email Resmi Klien
                                </label>
                                <input
                                    id="client-portal-email"
                                    type="email"
                                    required
                                    wire:model="emailInput"
                                    placeholder="Masukkan email Anda ({{ $maskedEmailHint }})"
                                    class="mt-1.5 block w-full rounded-xl border-2 border-[#1C1B1B] bg-white px-3.5 py-2.5 text-sm font-semibold text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] placeholder:font-normal placeholder:text-[#77716C] focus:bg-[#FFFBF4] focus:outline-none"
                                >
                                <p class="mt-1.5 text-[11px] font-medium text-[#77716C]">
                                    Email harus sama dengan email klien yang terdaftar pada proyek ini.
                                </p>
                            </div>

                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                wire:target="requestOtp"
                                class="neo-btn flex w-full items-center justify-center gap-2 rounded-xl bg-[#FFD56C] px-4 py-2.5 text-xs font-black text-[#1C1B1B] hover:bg-[#F5C551] disabled:opacity-60"
                            >
                                <span wire:loading.remove wire:target="requestOtp">Kirim Kode Verifikasi ke Email</span>
                                <span wire:loading wire:target="requestOtp">Mengirim Kode OTP...</span>
                            </button>
                        </form>
                    </div>
                @else
                    <form wire:submit="verifyOtp" x-ref="otpForm" class="mt-5 space-y-4">
                        <div>
                            <label for="client-portal-otp" class="block text-xs font-extrabold tracking-wide text-[#1C1B1B] uppercase">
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
                                class="mt-2 block w-full rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] px-3.5 py-3 text-center font-mono text-lg font-black tracking-[0.28em] text-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B] transition-colors placeholder:font-sans placeholder:text-sm placeholder:font-semibold placeholder:tracking-normal placeholder:text-[#77716C] focus:bg-white focus:outline-none sm:px-4 sm:py-3.5 sm:text-xl sm:tracking-[0.4em]"
                            >
                            <p class="mt-2 text-[11px] font-medium text-[#4D4844]">
                                Kode dikirim ke <span class="font-mono font-bold text-[#1C1B1B]">{{ $maskedEmailHint }}</span>
                                dan berlaku <strong class="font-extrabold text-[#1C1B1B] tabular-nums">{{ $otpExpiryMinutes }} menit</strong>.
                            </p>
                        </div>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="verifyOtp"
                            class="neo-btn flex w-full items-center justify-center gap-2 rounded-2xl bg-[#1C1B1B] px-4 py-3.5 text-xs font-black text-[#FFD56C] hover:bg-[#2F2D2D] disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="verifyOtp">Verifikasi &amp; Buka Portal Proyek</span>
                            <span wire:loading wire:target="verifyOtp">Memverifikasi Perangkat...</span>
                        </button>

                        <div class="flex flex-col gap-2 pt-1 sm:flex-row sm:items-center sm:justify-between">
                            <button
                                type="button"
                                wire:click="resendOtp"
                                wire:loading.attr="disabled"
                                wire:target="resendOtp"
                                :disabled="! canResend"
                                class="inline-flex items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#E5F4F2] px-3 py-1.5 text-xs font-extrabold text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] transition hover:bg-[#60B2AB] disabled:cursor-not-allowed disabled:border-[#1C1B1B]/20 disabled:bg-[#FFFBF4] disabled:text-[#77716C] disabled:shadow-none"
                                x-text="resendLabel"
                            >Kirim ulang kode OTP</button>

                            <button
                                type="button"
                                wire:click="backToEmailStep"
                                class="inline-flex items-center justify-center rounded-xl border-2 border-transparent px-2.5 py-1.5 text-xs font-extrabold text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                            >
                                ← Ganti email
                            </button>
                        </div>
                    </form>
                @endif

                <div class="mt-6 rounded-2xl border-2 border-dashed border-[#1C1B1B]/20 bg-[#FFFBF4] p-3.5 text-[11px] font-medium leading-relaxed text-[#4D4844]">
                    <strong class="font-extrabold text-[#1C1B1B]">Kenapa perlu verifikasi ini?</strong> Meski seseorang mengetahui link portal ini, mereka tetap tidak bisa masuk atau mendekripsi chat tanpa kode sekali pakai dari inbox email Anda. Setelah diverifikasi, browser ini otomatis dikenali selama 30 hari.
                </div>
            </div>
        </div>
        @endif
        </div>
    @else
        {{-- PORTAL HUB PROYEK KLIEN 2 KOLOM (DI HP ALA WHATSAPP: LANGSUNG CHAT + KETUK INFO PROYEK) --}}
        <div
            x-data="{
                mobileView: 'chat',
                showFingerprint: false,
                setMobileView(next) {
                    if (this.mobileView === next) return;
                    const dir = next === 'info' ? 'push' : 'pop';
                    this.mobileView = next;
                    this.$nextTick(() => {
                        const target = next === 'info' ? this.$refs.portalInfo : this.$refs.portalChat;
                        if (target && window.sonexAnimateMobilePane) {
                            window.sonexAnimateMobilePane(target, dir);
                        }
                        if (next === 'chat') {
                            window.dispatchEvent(new CustomEvent('sonex-chat-scroll-bottom'));
                        }
                    });
                }
            }"
        >
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- KOLOM KIRI (60%): CHAT E2EE + KARTU INVOICE --}}
            <section
                x-ref="portalChat"
                wire:key="client-e2ee-room-{{ $project->id }}-{{ $activeDevice->id }}"
                wire:poll.2500ms="pollRoom"
                data-chat-room-id="client-{{ $project->id }}"
                x-data="sonexE2eeRoom()"
                x-on:sonex-e2ee-state.window="onStateEvent($event.detail.state)"
                :class="mobileView === 'chat' ? 'flex' : 'hidden lg:flex'"
                class="h-[calc(100dvh-3.5rem)] min-h-[380px] flex-col overflow-hidden bg-white sm:h-[calc(100dvh-6rem)] sm:min-h-[460px] sm:rounded-3xl sm:border-2 sm:border-[#1C1B1B] sm:shadow-[4px_4px_0_#1C1B1B] lg:col-span-7 lg:h-[calc(100dvh-6.75rem)] lg:min-h-[520px] lg:max-h-[780px]"
            >
                <div class="border-b-2 border-[#1C1B1B] bg-[#FFFBF4] px-3.5 py-2.5 sm:px-5 sm:py-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <div data-chat-header-item class="min-w-0 flex-1">
                            <button
                                type="button"
                                @click="if (window.innerWidth < 1024) setMobileView('info')"
                                class="block w-full min-w-0 text-left lg:cursor-default"
                                title="Ketuk untuk lihat info proyek, progres & invoice"
                            >
                                <div class="flex items-center gap-1.5 sm:gap-2">
                                    <h1 class="truncate text-sm font-black tracking-tight text-[#1C1B1B] sm:text-base">{{ $project->title }}</h1>
                                    <span class="hidden shrink-0 rounded-lg border-2 border-[#1C1B1B] bg-white px-2 py-0.5 text-[10px] font-black text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] sm:inline-flex">
                                        {{ $project->status->label() }}
                                    </span>
                                </div>
                                <p class="mt-0.5 truncate text-[11px] font-medium text-[#77716C] sm:mt-1 sm:text-xs">
                                    <span>{{ $project->user?->name ?? 'Freelancer' }}</span>
                                    @if ($project->user?->profession)
                                        <span class="hidden sm:inline">({{ $project->user->profession }})</span>
                                    @endif
                                    <span class="font-bold text-[#256D67] lg:hidden"> · Ketuk untuk info &amp; invoice</span>
                                </p>
                            </button>
                        </div>

                        <div data-chat-header-item class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                            <button
                                type="button"
                                @click="setMobileView('info')"
                                class="neo-btn inline-flex items-center gap-1 rounded-xl bg-[#FFD56C] px-2.5 py-1 text-[10px] font-black text-[#1C1B1B] lg:hidden"
                                title="Lihat Progres, Deliverable & Unduh Invoice PDF"
                            >
                                <span class="tabular-nums">{{ $progressPercent }}%</span>
                                <span>Info</span>
                            </button>

                            <span
                                x-show="peerFingerprint"
                                style="display: none;"
                                class="hidden rounded-xl border-2 border-[#1C1B1B] bg-white px-2.5 py-1 font-mono text-[10px] font-bold text-[#4D4844] shadow-[2px_2px_0_#1C1B1B] sm:inline-flex"
                                title="Fingerprint Kunci E2EE Freelancer (cocokkan dengan freelancer untuk verifikasi)"
                            >
                                FP: <span class="ml-1 font-black text-[#1C1B1B]" x-text="peerFingerprint"></span>
                            </span>
                            <button
                                type="button"
                                @click="if (peerFingerprint) showFingerprint = !showFingerprint"
                                :title="peerFingerprint ? 'Ketuk untuk melihat Fingerprint E2EE' : 'Status enkripsi E2EE'"
                                class="inline-flex items-center gap-1.5 rounded-xl border-2 border-[#1C1B1B] px-2 py-1 text-[10px] font-black text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] transition-colors duration-[400ms] ease-[cubic-bezier(0.22,1,0.36,1)] sm:px-2.5"
                                :class="e2eeReady ? 'bg-[#E5F4F2]' : 'bg-[#FFF5D6]'"
                            >
                                <span class="h-2 w-2 shrink-0 rounded-full border border-[#1C1B1B] transition-colors duration-[400ms] ease-[cubic-bezier(0.22,1,0.36,1)]" :class="e2eeReady ? 'bg-[#60B2AB]' : 'bg-[#FFD56C]'"></span>
                                <span class="hidden sm:inline" x-text="e2eeReady ? 'Kunci E2EE Tersinkron' : 'Menunggu Sinkronisasi Kunci'"></span>
                                <span class="sm:hidden" x-text="e2eeReady ? 'E2EE' : '...'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Strip Fingerprint E2EE untuk Verifikasi di Layar HP (< sm) --}}
                    <div
                        x-show="showFingerprint && peerFingerprint"
                        style="display: none;"
                        class="mt-2 flex items-center justify-between gap-2 rounded-xl border-2 border-[#1C1B1B]/20 bg-white px-2.5 py-1.5 text-[11px] sm:hidden"
                    >
                        <span class="font-bold text-[#77716C]">Fingerprint E2EE:</span>
                        <span class="font-mono font-black text-[#1C1B1B]" x-text="peerFingerprint"></span>
                    </div>
                </div>

                @if ($roomError)
                    <div class="sonex-chat-banner-in mx-4 mt-3 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFE8E3] px-3.5 py-2.5 text-xs font-bold text-[#9A2519] shadow-[2px_2px_0_#1C1B1B]">
                        {{ $roomError }}
                    </div>
                @endif

                <template x-if="e2eeError">
                    <div class="sonex-chat-banner-in mx-4 mt-3 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFE8E3] px-3.5 py-2.5 text-xs font-bold text-[#9A2519] shadow-[2px_2px_0_#1C1B1B]" x-text="e2eeError"></div>
                </template>

                <template x-if="e2eeWarning">
                    <div class="sonex-chat-banner-in mx-4 mt-3 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-3.5 py-2.5 text-xs font-bold text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]" x-text="e2eeWarning"></div>
                </template>

                <template x-if="peerKeyAlert">
                    <div class="sonex-chat-banner-in mx-4 mt-3 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFE8E3] p-3.5 text-xs text-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B]">
                        <p class="font-black text-[#C93A2B]" x-text="'Peringatan Keamanan TOFU: ' + peerKeyAlert.label"></p>
                        <p class="mt-1 text-[11px] font-medium leading-relaxed text-[#4D4844]">
                            Fingerprint lama: <code class="rounded border border-[#1C1B1B]/20 bg-white px-1 font-mono font-bold text-[#1C1B1B]" x-text="peerKeyAlert.expectedFingerprint"></code>
                            · Baru: <code class="rounded border border-[#1C1B1B]/20 bg-white px-1 font-mono font-bold text-[#1C1B1B]" x-text="peerKeyAlert.receivedFingerprint"></code>.
                            Pengiriman &amp; pembungkusan kunci ditahan hingga Anda memastikan perubahan kunci ini sah kepada freelancer.
                        </p>
                        <button
                            type="button"
                            @click="confirmPeerKeyChange()"
                            class="neo-btn mt-2.5 rounded-xl bg-[#FF7E67] px-3 py-1.5 text-[11px] font-black text-[#1C1B1B]"
                        >
                            Saya Sudah Verifikasi · Percayai Kunci Baru
                        </button>
                    </div>
                </template>

                {{-- Stream Pesan Terenkripsi dengan Smart Scroll --}}
                <div
                    x-data="sonexChatScroll()"
                    x-on:sonex-force-scroll.window="jumpToLatest()"
                    x-on:sonex-chat-scroll-bottom.window="snapToBottom()"
                    class="relative min-h-0 flex-1 bg-[#FFFBF4]/65"
                >
                    <div
                        x-ref="scrollBox"
                        @scroll.passive="onScroll()"
                        class="h-full space-y-3 overflow-y-auto p-3 sm:p-4"
                    >
                    @forelse ($chatMessages as $msg)
                        @if ($msg->sender_role === \App\Models\ChatMessage::SENDER_SYSTEM_INVOICE && $msg->agentAction && $msg->agentAction->status === \App\Enums\ActionStatus::EXECUTED)
                            <div wire:key="client-msg-{{ $msg->id }}" data-chat-msg-dir="center" class="mx-auto max-w-md rounded-2xl border-2 border-[#1C1B1B] bg-[#E5F4F2] p-4 shadow-[3px_3px_0_#1C1B1B]">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="rounded-lg border-2 border-[#1C1B1B] bg-[#60B2AB] px-2 py-0.5 text-[10px] font-black text-[#1C1B1B] uppercase">
                                        Addendum Scope &amp; Invoice Resmi
                                    </span>
                                    <span class="font-mono text-[11px] font-black text-[#1C1B1B]">
                                        {{ $msg->agentAction->invoice_number }}
                                    </span>
                                </div>
                                <p class="mt-2.5 text-sm font-black text-[#1C1B1B] tabular-nums">
                                    Biaya Tambahan: {{ \App\Models\Project::formatRupiah((int) $msg->agentAction->final_addon_fee) }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-medium text-[#4D4844]">
                                    Salinan lengkap juga telah dikirimkan ke email resmi Anda.
                                </p>
                                <div class="mt-3 flex items-center justify-between gap-2 border-t-2 border-dashed border-[#1C1B1B]/15 pt-2.5">
                                    <span class="text-[10px] font-semibold text-[#4D4844] tabular-nums">{{ $msg->created_at?->format('d M Y H:i') }}</span>
                                    <a
                                        href="{{ route('client.invoices.download', ['token' => $portalToken, 'action' => $msg->agentAction->id]) }}"
                                        class="neo-btn inline-flex items-center gap-1 rounded-xl bg-[#1C1B1B] px-3 py-1.5 text-[11px] font-black text-[#FFD56C] hover:bg-[#2F2D2D]"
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
                            <div wire:key="client-msg-{{ $msg->id }}" data-chat-msg-dir="left" class="flex justify-start">
                                <div
                                    @contextmenu.prevent="openMessageMenu($event, @js($portalFreelancerMeta))"
                                    @touchstart.passive="startLongPress($event, @js($portalFreelancerMeta))"
                                    @touchmove.passive="moveLongPress($event)"
                                    @touchend="cancelLongPress()"
                                    @touchcancel="cancelLongPress()"
                                    class="max-w-[85%] rounded-2xl rounded-tl-sm border-2 border-[#1C1B1B] bg-white px-3.5 py-2.5 shadow-[3px_3px_0_#1C1B1B]"
                                >
                                    <div class="mb-1">
                                        <span class="text-[11px] font-extrabold text-[#1C1B1B]">{{ $portalFreelancerName }}</span>
                                    </div>
                                    @if ($isDeletedForEveryone)
                                        <p class="flex items-center gap-1.5 text-xs italic text-[#77716C]">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9" />
                                                <path stroke-linecap="round" d="M5.6 5.6l12.8 12.8" />
                                            </svg>
                                            <span>Pesan dihapus</span>
                                        </p>
                                        <div class="mt-1 flex items-center justify-end text-[10px] font-semibold text-[#77716C] tabular-nums">
                                            <span>{{ $msg->created_at?->format('H:i') }}</span>
                                        </div>
                                    @else
                                        @if ($msg->reply_to_message_id)
                                            <div class="mb-2 rounded-xl border-l-3 border-[#1C1B1B] bg-[#FFFBF4] px-2.5 py-1.5 text-[11px]">
                                                <p class="font-extrabold text-[#1C1B1B]">{{ $msg->replyTo?->resolvedSenderName($project) ?? 'Pesan dihapus' }}</p>
                                                @if ($msg->replyTo && ! $msg->replyTo->isDeletedForEveryone())
                                                    <p class="truncate text-[#77716C]" x-text="replyPreview({{ $msg->reply_to_message_id }})"></p>
                                                @else
                                                    <p class="italic text-[#77716C]">Pesan dihapus</p>
                                                @endif
                                            </div>
                                        @endif
                                        @include('livewire.chat.partials.message-attachment', ['msg' => $msg, 'inverted' => false])

                                        <div
                                            wire:ignore
                                            x-show="hasMessageCaption({{ $msg->id }})"
                                            class="sonex-markdown text-xs text-[#1C1B1B]"
                                            x-html="renderMessageHtml({{ $msg->id }})"
                                        ></div>
                                        <div class="mt-1 flex items-center justify-end gap-1 text-[10px] font-semibold text-[#77716C] tabular-nums">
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
                            <div wire:key="client-msg-{{ $msg->id }}" data-chat-msg-dir="right" class="flex justify-end">
                                <div
                                    @contextmenu.prevent="openMessageMenu($event, @js($portalClientMeta))"
                                    @touchstart.passive="startLongPress($event, @js($portalClientMeta))"
                                    @touchmove.passive="moveLongPress($event)"
                                    @touchend="cancelLongPress()"
                                    @touchcancel="cancelLongPress()"
                                    class="max-w-[85%] rounded-2xl rounded-tr-sm border-2 border-[#1C1B1B] bg-[#1C1B1B] px-3.5 py-2.5 text-[#FFFBF4] shadow-[3px_3px_0_#FFD56C]"
                                >
                                    @if ($isDeletedForEveryone)
                                        <p class="flex items-center gap-1.5 text-xs italic text-[#B5AEA6]">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9" />
                                                <path stroke-linecap="round" d="M5.6 5.6l12.8 12.8" />
                                            </svg>
                                            <span>Pesan dihapus</span>
                                        </p>
                                        <div class="mt-1 flex items-center justify-end text-[10px] font-semibold text-[#A39C94] tabular-nums">
                                            <span>{{ $msg->created_at?->format('H:i') }}</span>
                                        </div>
                                    @else
                                        @if ($msg->reply_to_message_id)
                                            <div class="mb-2 rounded-xl border-l-3 border-[#FFD56C] bg-white/10 px-2.5 py-1.5 text-[11px]">
                                                <p class="font-extrabold text-[#FFD56C]">{{ $msg->replyTo?->resolvedSenderName($project) ?? 'Pesan dihapus' }}</p>
                                                @if ($msg->replyTo && ! $msg->replyTo->isDeletedForEveryone())
                                                    <p class="truncate text-[#E7E2DC]" x-text="replyPreview({{ $msg->reply_to_message_id }})"></p>
                                                @else
                                                    <p class="italic text-[#B5AEA6]">Pesan dihapus</p>
                                                @endif
                                            </div>
                                        @endif
                                        @include('livewire.chat.partials.message-attachment', ['msg' => $msg, 'inverted' => true])

                                        <div
                                            wire:ignore
                                            x-show="hasMessageCaption({{ $msg->id }})"
                                            class="sonex-markdown sonex-markdown-inverted text-xs text-[#FFFBF4]"
                                            x-html="renderMessageHtml({{ $msg->id }})"
                                        ></div>
                                        <div class="mt-1 flex items-center justify-end gap-1 text-[10px] font-semibold text-[#B5AEA6] tabular-nums">
                                            @if ($msg->edited_at)
                                                <span>Diedit ·</span>
                                            @endif
                                            <span>{{ $msg->created_at?->format('H:i') }}</span>
                                            @if ($msg->read_by_freelancer_at)
                                                <span
                                                    class="inline-flex items-center text-[#60B2AB]"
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
                                                    class="inline-flex items-center text-[#A39C94]"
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
                        <div x-show="pendingOutgoingQueue.length === 0" class="my-8 rounded-2xl border-2 border-dashed border-[#1C1B1B]/25 bg-white p-6 text-center shadow-[3px_3px_0_rgba(28,27,27,0.08)]">
                            <span class="mx-auto mb-2.5 flex h-10 w-10 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-base font-black text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]" aria-hidden="true">✦</span>
                            <p class="text-sm font-black text-[#1C1B1B]">Selamat Datang, {{ $project->client_name }}!</p>
                            <p class="mx-auto mt-1 max-w-sm text-xs font-medium leading-relaxed text-[#77716C]">
                                Gunakan ruang chat terenkripsi ini untuk menanyakan progres, mengirim masukan revisi, atau mendiskusikan kebutuhan tambahan.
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
                        class="neo-btn absolute right-4 bottom-3 inline-flex items-center gap-1 rounded-full bg-[#1C1B1B] px-3.5 py-1.5 text-[11px] font-black text-[#FFD56C] hover:bg-[#2F2D2D]"
                    >
                        <span>↓ Pesan terbaru</span>
                    </button>
                </div>

                {{-- Composer Pesan E2EE --}}
                <div class="shrink-0 border-t-2 border-[#1C1B1B] bg-[#FFFBF4] p-2.5 sm:p-3.5">
                    @if ($isReadOnlyRoom)
                        <p class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/20 bg-white px-3.5 py-2.5 text-center text-xs font-bold text-[#4D4844]">
                            Proyek ini berstatus <strong class="font-black text-[#1C1B1B]">{{ $project->status->label() }}</strong>. Riwayat chat &amp; dokumen invoice tetap tersedia untuk Anda unduh.
                        </p>
                    @else
                        <template x-if="replyingTo">
                            <div class="sonex-chat-pop-in mb-2.5 flex items-center justify-between gap-2 rounded-xl border-2 border-[#1C1B1B] bg-white px-3 py-2 text-xs shadow-[2px_2px_0_#1C1B1B]">
                                <div class="min-w-0 border-l-3 border-[#60B2AB] pl-2">
                                    <p class="truncate text-[11px] font-extrabold text-[#1C1B1B]" x-text="'Membalas ' + replyingTo.senderName"></p>
                                    <p class="truncate text-[11px] font-medium text-[#77716C]" x-text="replyingTo.preview"></p>
                                </div>
                                <button type="button" @click="cancelReply()" class="shrink-0 rounded-lg border border-[#1C1B1B]/20 px-1.5 py-0.5 text-xs font-bold text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-[#FFE8E3] hover:text-[#1C1B1B]" aria-label="Batal balas">✕</button>
                            </div>
                        </template>

                        <template x-if="editingMessage">
                            <div class="sonex-chat-pop-in mb-2.5 flex items-center justify-between gap-2 rounded-xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-3 py-2 text-xs shadow-[2px_2px_0_#1C1B1B]">
                                <div class="min-w-0 border-l-3 border-[#1C1B1B] pl-2">
                                    <p class="text-[11px] font-black text-[#1C1B1B]">Mengedit pesan</p>
                                    <p class="truncate text-[11px] font-medium text-[#4D4844]" x-text="editingMessage.originalText"></p>
                                </div>
                                <button type="button" @click="cancelEdit()" class="shrink-0 rounded-lg border border-[#1C1B1B]/20 px-1.5 py-0.5 text-xs font-bold text-[#4D4844] transition hover:border-[#1C1B1B] hover:bg-white hover:text-[#1C1B1B]" aria-label="Batal edit">✕</button>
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
                                    <svg class="sonex-chat-icon-spin h-5 w-5" :class="attachMenuOpen ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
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
                                    class="origin-bottom-left absolute bottom-full left-0 z-40 mb-2.5 w-48 overflow-hidden rounded-2xl border-2 border-[#1C1B1B] bg-[#1C1B1B] p-1.5 text-xs text-[#FFFBF4] shadow-[4px_4px_0_#FFD56C]"
                                >
                                    <button
                                        type="button"
                                        role="menuitem"
                                        data-chat-stagger-item
                                        @click="triggerFilePicker('document')"
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FFFBF4] transition hover:bg-white/10"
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
                                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left font-bold text-[#FFFBF4] transition hover:bg-white/10"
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
                                class="block min-h-[42px] max-h-36 w-full resize-none overflow-y-hidden rounded-xl border-2 border-[#1C1B1B] bg-white px-3.5 py-2.5 text-xs font-medium leading-snug text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] placeholder:truncate placeholder:text-[#77716C] focus:bg-[#FFFBF4] focus:outline-none"
                            ></textarea>
                            <button
                                type="button"
                                @click="sendEncrypted()"
                                :disabled="!draft.trim() && !pendingAttachment"
                                class="neo-btn inline-flex h-[42px] shrink-0 items-center justify-center rounded-xl bg-[#1C1B1B] px-3 text-xs font-black text-[#FFD56C] hover:bg-[#2F2D2D] disabled:opacity-45 sm:px-4"
                            >
                                <span x-text="editingMessage ? 'Simpan' : 'Kirim'"></span>
                            </button>
                        </div>
                    @endif
                </div>

                @include('livewire.chat.partials.message-context-menu')
            </section>

            {{-- KOLOM KANAN (40%): LIVE PROJECT TRACKER, KUOTA REVISI, SCOPE & INVOICE --}}
            <aside
                x-ref="portalInfo"
                :class="mobileView === 'info' ? 'block' : 'hidden lg:block'"
                class="space-y-4 p-3 sm:p-0 lg:col-span-5"
            >
                {{-- Header Kembali ke Chat ala Info Grup WhatsApp (< 1024px) --}}
                <div class="neo-card-sm flex items-center gap-2.5 rounded-2xl bg-[#FFF5D6] px-3 py-2.5 lg:hidden">
                    <button
                        type="button"
                        @click="setMobileView('chat')"
                        aria-label="Kembali ke ruang chat"
                        class="neo-btn inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-[#1C1B1B] hover:bg-[#FFD56C]"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                        </svg>
                    </button>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-black text-[#1C1B1B]">Info Proyek &amp; Invoice</p>
                        <p class="truncate text-[11px] font-semibold text-[#77716C]">{{ $project->title }}</p>
                    </div>
                </div>
                {{-- Card 1: Progress Bar, Deadline & Kuota Revisi --}}
                <section data-chat-portal-card class="neo-card overflow-hidden rounded-3xl">
                    <div class="flex items-center justify-between gap-2 border-b-2 border-[#1C1B1B] bg-[#E5F4F2] px-4 py-3 sm:px-5 sm:py-3.5">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#60B2AB] text-[#1C1B1B]">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                </svg>
                            </span>
                            <h2 class="text-xs font-black tracking-wider text-[#1C1B1B] uppercase">Ringkasan Progres Proyek</h2>
                        </div>
                        <span class="rounded-xl border-2 border-[#1C1B1B] bg-white px-2.5 py-0.5 text-xs font-black text-[#256D67] shadow-[2px_2px_0_#1C1B1B] tabular-nums">{{ $progressPercent }}%</span>
                    </div>

                    <div class="p-4 sm:p-5">
                        <div class="h-3 w-full overflow-hidden rounded-full border-2 border-[#1C1B1B] bg-[#FFFBF4]">
                            <div
                                class="h-full rounded-full bg-[#60B2AB] transition-all duration-700 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                style="width: {{ $progressPercent }}%"
                            ></div>
                        </div>
                        <p class="mt-2 text-xs font-bold text-[#4D4844] tabular-nums">
                            {{ $completedScopeCount }} dari {{ $totalScopeCount }} deliverable selesai dikerjakan
                        </p>

                        <div class="mt-4 grid grid-cols-1 gap-2.5 border-t-2 border-dashed border-[#1C1B1B]/12 pt-4 sm:grid-cols-2 sm:gap-3">
                            <div class="rounded-2xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] p-3 sm:p-3.5">
                                <p class="text-[10px] font-extrabold tracking-wide text-[#77716C] uppercase">Target Tenggat</p>
                                @if ($project->deadline)
                                    <p class="mt-1 text-sm font-black text-[#1C1B1B] tabular-nums">{{ $project->deadline->format('d M Y') }}</p>
                                    <p class="mt-0.5 text-[11px] font-extrabold tabular-nums {{ $daysRemaining !== null && $daysRemaining < 0 ? 'text-[#C93A2B]' : 'text-[#4D4844]' }}">
                                        @if ($daysRemaining === 0)
                                            Tenggat hari ini
                                        @elseif ($daysRemaining > 0)
                                            {{ $daysRemaining }} hari tersisa
                                        @else
                                            Lewat {{ abs((int) $daysRemaining) }} hari
                                        @endif
                                    </p>
                                @else
                                    <p class="mt-1 text-sm font-black text-[#1C1B1B]">Fleksibel</p>
                                @endif
                            </div>

                            <div class="rounded-2xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] p-3 sm:p-3.5">
                                <p class="text-[10px] font-extrabold tracking-wide text-[#77716C] uppercase">Kuota Revisi Gratis</p>
                                <p class="mt-1 text-sm font-black text-[#1C1B1B] tabular-nums">
                                    {{ $project->used_revisions }} / {{ $project->max_revisions }} terpakai
                                </p>
                                @php
                                    $remainingRevs = max(0, (int) $project->max_revisions - (int) $project->used_revisions);
                                @endphp
                                <p class="mt-0.5 text-[11px] font-extrabold tabular-nums {{ $remainingRevs === 0 ? 'text-[#C93A2B]' : 'text-[#256D67]' }}">
                                    {{ $remainingRevs > 0 ? "Sisa {$remainingRevs}x revisi" : 'Kuota revisi habis' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Card 2: Checklist Deliverable & Scope yang Disepakati --}}
                <section data-chat-portal-card class="neo-card overflow-hidden rounded-3xl">
                    <div class="flex items-center justify-between gap-2 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-4 py-3 sm:px-5 sm:py-3.5">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B]">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <h2 class="text-xs font-black tracking-wider text-[#1C1B1B] uppercase">
                                Deliverable yang Disepakati ({{ $totalScopeCount }})
                            </h2>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5">
                        <p class="text-[11px] font-medium text-[#77716C]">
                            Daftar pekerjaan resmi sesuai kesepakatan kontrak &amp; addendum yang disetujui.
                        </p>

                        <div class="mt-3 space-y-2 lg:max-h-60 lg:overflow-y-auto lg:pr-1">
                            @forelse ($project->scopeItems as $item)
                                @php
                                    $isDone = $item->status === \App\Enums\ScopeItemStatus::COMPLETED;
                                @endphp
                                <div class="flex flex-wrap items-start justify-between gap-2 rounded-2xl border-2 px-3 py-2.5 sm:flex-nowrap sm:gap-2.5 sm:px-3.5 {{ $isDone ? 'border-[#1C1B1B] bg-[#E5F4F2]' : 'border-[#1C1B1B]/15 bg-[#FFFBF4]' }}">
                                    <div class="flex min-w-0 flex-1 items-start gap-2.5">
                                        <span class="mt-0.5 flex h-4.5 w-4.5 shrink-0 items-center justify-center rounded-full border-2 border-[#1C1B1B] {{ $isDone ? 'bg-[#60B2AB] text-[#1C1B1B]' : 'bg-white' }}">
                                            @if ($isDone)
                                                <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-extrabold text-[#1C1B1B]">{{ $item->title }}</p>
                                            @if ($item->description)
                                                <p class="mt-0.5 text-[11px] font-medium text-[#4D4844]">{{ $item->description }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="shrink-0 pl-7 text-right sm:pl-0">
                                        @if ($item->is_addon)
                                            <span class="inline-block rounded-lg border border-[#1C1B1B] bg-[#FFD56C] px-2 py-0.5 text-[10px] font-black text-[#1C1B1B] tabular-nums">
                                                +{{ \App\Models\Project::formatRupiah((int) $item->addon_fee) }}
                                            </span>
                                        @else
                                            <span class="inline-block rounded-lg border px-2 py-0.5 text-[10px] font-extrabold {{ $isDone ? 'border-[#1C1B1B] bg-white text-[#1C1B1B]' : 'border-[#1C1B1B]/20 bg-white text-[#4D4844]' }}">
                                                {{ $isDone ? 'Selesai' : 'Kontrak Awal' }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/15 bg-[#FFFBF4] px-3.5 py-3 text-xs font-medium text-[#77716C]">Belum ada deliverable tercatat.</p>
                            @endforelse
                        </div>
                    </div>
                </section>

                {{-- Card 3: Ringkasan Nilai Proyek & Arsip Invoice PDF --}}
                <section data-chat-portal-card class="neo-card overflow-hidden rounded-3xl">
                    <div class="flex items-center gap-2 border-b-2 border-[#1C1B1B] bg-[#FFFBF4] px-4 py-3 sm:px-5 sm:py-3.5">
                        <span class="flex h-7 w-7 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FF7E67] text-[#1C1B1B]">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <h2 class="text-xs font-black tracking-wider text-[#1C1B1B] uppercase">Nilai Kontrak &amp; Dokumen Invoice</h2>
                    </div>

                    <div class="p-4 sm:p-5">
                        <div class="space-y-2 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-3.5 text-xs shadow-[2px_2px_0_#1C1B1B]">
                            <div class="flex items-center justify-between gap-2 font-semibold text-[#4D4844]">
                                <span>Nilai Kontrak Awal</span>
                                <span class="font-extrabold text-[#1C1B1B] tabular-nums">{{ \App\Models\Project::formatRupiah((int) $project->base_budget) }}</span>
                            </div>
                            @if ($project->approved_addon_total > 0)
                                <div class="flex items-center justify-between gap-2 font-bold text-[#256D67]">
                                    <span>Total Addendum / Add-On</span>
                                    <span class="font-black tabular-nums">+{{ \App\Models\Project::formatRupiah((int) $project->approved_addon_total) }}</span>
                                </div>
                            @endif
                            <div class="flex items-center justify-between gap-2 border-t-2 border-dashed border-[#1C1B1B]/15 pt-2 text-sm font-black text-[#1C1B1B]">
                                <span>Total Nilai Proyek</span>
                                <span class="tabular-nums">{{ \App\Models\Project::formatRupiah($project->total_budget) }}</span>
                            </div>
                        </div>

                        <div class="mt-3 space-y-2">
                            @forelse ($executedInvoices as $inv)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border-2 border-[#1C1B1B] bg-white px-3.5 py-2.5 shadow-[2px_2px_0_#1C1B1B]">
                                    <div class="min-w-0">
                                        <p class="font-mono text-xs font-black text-[#1C1B1B]">{{ $inv->invoice_number }}</p>
                                        <p class="text-[11px] font-semibold text-[#77716C] tabular-nums">
                                            {{ \App\Models\Project::formatRupiah((int) $inv->final_addon_fee) }}
                                            · {{ $inv->executed_at?->format('d M Y') }}
                                        </p>
                                    </div>
                                    <a
                                        href="{{ route('client.invoices.download', ['token' => $portalToken, 'action' => $inv->id]) }}"
                                        class="neo-btn shrink-0 rounded-xl bg-[#1C1B1B] px-3 py-1.5 text-[11px] font-black text-[#FFD56C] hover:bg-[#2F2D2D]"
                                    >
                                        Unduh PDF
                                    </a>
                                </div>
                            @empty
                                <p class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/15 bg-[#FFFBF4] px-3.5 py-2.5 text-[11px] font-medium text-[#77716C]">Belum ada invoice addendum tambahan pada proyek ini.</p>
                            @endforelse
                        </div>
                    </div>
                </section>
            </aside>
        </div>
        </div>
    @endif
</div>
