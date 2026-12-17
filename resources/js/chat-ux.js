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

            const reducedMotion = typeof window !== 'undefined'
                && typeof window.matchMedia === 'function'
                && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (smooth && !reducedMotion && typeof box.scrollTo === 'function') {
                box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
            } else {
                box.scrollTop = box.scrollHeight;
            }
        },

        jumpToLatest() {
            this.nearBottom = true;
            this.hasUnseenBelow = false;

            const scrollNow = () => {
                this.scrollToBottom(true);

                // Guarantee arrival even if smooth scrolling is interrupted by a Livewire re-render.
                const box = this.$refs.scrollBox;
                if (box && typeof window !== 'undefined') {
                    window.setTimeout(() => {
                        if (!box.isConnected) {
                            return;
                        }

                        const distance = box.scrollHeight - box.scrollTop - box.clientHeight;
                        if (distance > 4) {
                            box.scrollTop = box.scrollHeight;
                        }
                    }, 350);
                }
            };

            if (this.$nextTick) {
                this.$nextTick(scrollNow);
            } else {
                scrollNow();
            }
        },
    };
}

if (typeof window !== 'undefined') {
    window.sonexAutoResize = sonexAutoResize;
    window.sonexChatScroll = sonexChatScroll;
}
