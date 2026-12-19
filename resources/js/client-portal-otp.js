/**
 * SONEX Client Portal OTP Gate UX
 *
 * - Meminta OTP secara otomatis saat link undangan dibuka (via Livewire AJAX).
 * - Memformat & memvalidasi input 6 digit, auto-submit saat lengkap.
 * - Menangani countdown kirim ulang, fokus input saat error, dan status loading.
 *
 * Tidak ada kode OTP, email, atau kredensial rahasia yang disimpan di file ini.
 */

export function sonexClientOtpGate(config = {}) {
    return {
        autoRequest: config.autoRequest !== false,
        autoRequesting: config.autoRequest !== false,
        initialResendIn: Number(config.initialResendIn || 0),
        otpLength: Number(config.otpLength || 6),
        resendRemaining: 0,
        showManualEmail: false,
        lastAutoSubmitted: '',
        timer: null,
        initialized: false,

        get canResend() {
            return this.resendRemaining <= 0;
        },

        get resendLabel() {
            if (this.resendRemaining > 0) {
                return `Kirim ulang dalam ${this.resendRemaining} dtk`;
            }

            return 'Kirim ulang kode OTP';
        },

        init() {
            if (this.initialized) {
                return;
            }

            this.initialized = true;
            this.startCountdown(this.initialResendIn);

            if (!this.autoRequest) {
                return;
            }

            // Pemicu otomatis OTP: server memakai email dari database proyek.
            this.$nextTick(async () => {
                this.autoRequesting = true;

                try {
                    await this.$wire.requestOtpAutomatically();
                } catch (_) {
                    // Pesan error ditampilkan oleh state authError Livewire.
                } finally {
                    this.autoRequesting = false;
                }
            });
        },

        startCountdown(seconds) {
            this.resendRemaining = Math.max(0, Number(seconds) || 0);

            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }

            if (this.resendRemaining <= 0) {
                return;
            }

            this.timer = setInterval(() => {
                this.resendRemaining = Math.max(0, this.resendRemaining - 1);

                if (this.resendRemaining <= 0 && this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            }, 1000);
        },

        onOtpInput(event) {
            const input = event.target;
            const digits = String(input.value || '')
                .replace(/\D+/g, '')
                .slice(0, this.otpLength);

            if (input.value !== digits) {
                input.value = digits;
            }

            if (digits.length === this.otpLength && digits !== this.lastAutoSubmitted) {
                this.lastAutoSubmitted = digits;

                this.$nextTick(() => {
                    this.$refs.otpForm?.requestSubmit();
                });
            }
        },

        onOtpPaste(event) {
            event.preventDefault();

            const text = String(event.clipboardData?.getData('text') || '')
                .replace(/\D+/g, '')
                .slice(0, this.otpLength);

            const input = this.$refs.otpInput;
            if (!input) {
                return;
            }

            input.value = text;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        },

        onOtpFailed() {
            this.$nextTick(() => {
                const input = this.$refs.otpInput;
                if (!input) {
                    return;
                }

                input.focus();
                input.select?.();
            });
        },
    };
}

if (typeof window !== 'undefined') {
    window.sonexClientOtpGate = sonexClientOtpGate;
}
