/**
 * SONEX Chat Input & Smart Scroll UX Helpers
 *
 * - sonexAutoResize(el, maxHeight): smoothly grows textarea height as user types, resets cleanly on clear.
 * - sonexChatScroll(): follows newest messages only when user is near bottom; never hijacks scroll when reading history.
 */

export function sonexAutoResize(el, maxHeight = 144) {
    if (!el) {
        return;
    }

    el.style.height = 'auto';
    const nextHeight = Math.min(el.scrollHeight, maxHeight);
    el.style.height = `${Math.max(nextHeight, 42)}px`;
    el.style.overflowY = el.scrollHeight > maxHeight ? 'auto' : 'hidden';
}

export function sonexChatScroll() {
    return {
        nearBottom: true,
        hasUnseenBelow: false,
        lastScrollHeight: 0,
        observer: null,

        init() {
            this.destroy();

            this.$nextTick(() => {
                this.scrollToBottom(false);
                if (this.$refs.scrollBox) {
                    this.lastScrollHeight = this.$refs.scrollBox.scrollHeight;
                }
            });

            const box = this.$refs.scrollBox;
            if (box && typeof MutationObserver !== 'undefined') {
                this.observer = new MutationObserver(() => {
                    const currentHeight = box.scrollHeight;
                    const contentGrew = currentHeight > this.lastScrollHeight + 4;
                    this.lastScrollHeight = currentHeight;

                    if (!contentGrew) {
                        return;
                    }

                    if (this.nearBottom) {
                        this.scrollToBottom(false);
                    } else {
                        this.hasUnseenBelow = true;
                    }
                });

                this.observer.observe(box, {
                    childList: true,
                    subtree: true,
                    characterData: true,
                });
            }
        },

        destroy() {
            if (this.observer) {
                this.observer.disconnect();
                this.observer = null;
            }
        },

        onScroll() {
            const box = this.$refs.scrollBox;
            if (!box) {
                return;
            }

            const distance = box.scrollHeight - box.scrollTop - box.clientHeight;
            this.nearBottom = distance < 80;

            if (this.nearBottom) {
                this.hasUnseenBelow = false;
            }
        },

        scrollToBottom(smooth = false) {
            const box = this.$refs.scrollBox;
            if (!box) {
                return;
            }

            if (smooth && typeof box.scrollTo === 'function') {
                box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
            } else {
                box.scrollTop = box.scrollHeight;
            }
        },

        jumpToLatest() {
            this.nearBottom = true;
            this.hasUnseenBelow = false;
            this.scrollToBottom(true);
        },
    };
}

export function sonexCopilotChat() {
    const scroller = sonexChatScroll();

    return {
        ...scroller,
        draft: '',
        pendingPrompt: null,
        pendingTime: '',
        sending: false,

        init() {
            scroller.init.call(this);

            const runNextTick = (cb) => (typeof this.$nextTick === 'function' ? this.$nextTick(cb) : cb());

            if (this.$wire && typeof this.$wire.prompt === 'string' && this.$wire.prompt !== '') {
                this.draft = this.$wire.prompt;
                runNextTick(() => this.resizeInput());
            }

            if (typeof this.$watch === 'function') {
                this.$watch('$wire.prompt', (val) => {
                    if (!this.sending && typeof val === 'string' && val !== '' && val !== this.draft) {
                        this.draft = val;
                        runNextTick(() => this.resizeInput());
                    }
                });
            }
        },

        destroy() {
            scroller.destroy.call(this);
        },

        resizeInput() {
            if (this.$refs?.copilotInput) {
                sonexAutoResize(this.$refs.copilotInput);
            }
        },

        formatNowTime() {
            const now = new Date();
            return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
        },

        async submitPrompt() {
            const text = String(this.draft ?? '').trim();
            if (!text || this.sending) {
                return;
            }

            const runNextTick = (cb) => (typeof this.$nextTick === 'function' ? this.$nextTick(cb) : cb());

            this.pendingPrompt = text;
            this.pendingTime = this.formatNowTime();
            this.sending = true;
            this.draft = '';

            runNextTick(() => {
                this.resizeInput();
                this.jumpToLatest();
            });

            let requestFailed = false;
            try {
                if (this.$wire && typeof this.$wire.send === 'function') {
                    await this.$wire.send(text);
                }
            } catch (_) {
                requestFailed = true;
                this.draft = text;
            } finally {
                this.pendingPrompt = null;
                this.sending = false;

                if (!requestFailed && this.$wire?.errorMessage && !this.draft) {
                    this.draft = typeof this.$wire.prompt === 'string' && this.$wire.prompt !== ''
                        ? this.$wire.prompt
                        : text;
                }

                runNextTick(() => {
                    this.resizeInput();
                    this.jumpToLatest();
                });
            }
        },
    };
}

if (typeof window !== 'undefined') {
    window.sonexAutoResize = sonexAutoResize;
    window.sonexChatScroll = sonexChatScroll;
    window.sonexCopilotChat = sonexCopilotChat;
}
