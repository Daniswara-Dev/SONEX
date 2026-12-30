/**
 * SONEX Chat Split Pane Controller (Direct CSS Grid Columns)
 *
 * Manages both:
 * 1. Collapsing / expanding the right panel (Tanya Solve / Scope Radar / Progres & Trace)
 * 2. Smooth mouse/touch/keyboard horizontal resizing of the right panel via a single
 *    CSS custom property (--sonex-chat-right-width) on the outer CSS Grid so Column 2
 *    (Chat E2EE) is mathematically guaranteed to keep >= MIN_CHAT_PX and never squish.
 */

export const DEFAULT_RIGHT_RATIO = 0.33;
export const MIN_RIGHT_PX = 300;
export const MIN_CHAT_PX = 360;
export const MAX_RIGHT_RATIO = 0.46;
export const HANDLE_WIDTH_PX = 16;
export const PROJECTS_GAP_PX = 16;
export const KEYBOARD_STEP_PX = 24;
export const STORAGE_KEY = 'sonex_chat_right_width_ratio_v2';

export function computeChatRightBounds(containerWidth, projectsWidth = 0, options = {}) {
    const handleWidth = options.handleWidth ?? HANDLE_WIDTH_PX;
    const projectsGap = options.projectsGap ?? PROJECTS_GAP_PX;
    const minRightPx = options.minRightPx ?? MIN_RIGHT_PX;
    const minChatPx = options.minChatPx ?? MIN_CHAT_PX;
    const maxRightRatio = options.maxRightRatio ?? MAX_RIGHT_RATIO;

    const total = Math.max(0, Number(containerWidth || 0));
    if (total <= 0) {
        return { minRight: 0, maxRight: 0 };
    }

    const reservedProjects = projectsWidth > 0 ? projectsWidth + projectsGap : total * 0.23 + projectsGap;
    const spaceAfterProjects = Math.max(0, total - reservedProjects - handleWidth);

    const minRight = Math.min(minRightPx, spaceAfterProjects * 0.45);
    const maxByChat = Math.max(minRight, spaceAfterProjects - minChatPx);
    const maxByRatio = Math.max(minRight, total * maxRightRatio);
    const maxRight = Math.max(minRight, Math.min(maxByChat, maxByRatio));

    return { minRight, maxRight };
}

export function clampChatRightWidth(proposedPx, containerWidth, projectsWidth = 0, options = {}) {
    const { minRight, maxRight } = computeChatRightBounds(containerWidth, projectsWidth, options);
    if (containerWidth <= 0 || maxRight <= 0) {
        return { widthPx: 0, ratio: DEFAULT_RIGHT_RATIO, minRight: 0, maxRight: 0 };
    }

    const widthPx = Math.round(Math.min(maxRight, Math.max(minRight, proposedPx)));
    const ratio = widthPx / containerWidth;

    return { widthPx, ratio, minRight, maxRight };
}

export function createChatSplitPaneController(options = {}) {
    const globalTarget = options.globalTarget ?? (typeof window !== 'undefined' ? window : null);
    const storage = options.storage !== undefined
        ? options.storage
        : (typeof window !== 'undefined' ? window.localStorage : null);

    return {
        rightPanelOpen: true,
        isResizing: false,
        rightRatio: DEFAULT_RIGHT_RATIO,
        rightWidthPx: null,
        activePointerId: null,
        startX: 0,
        startRightPx: 0,
        _resizeObserver: null,
        _onWindowResize: null,
        _boundMove: null,
        _boundUp: null,
        _boundCancel: null,

        get gridStyle() {
            if (!this.rightPanelOpen) {
                return '';
            }

            if (this.rightWidthPx !== null && this.rightWidthPx > 0) {
                return `--sonex-chat-right-width: ${this.rightWidthPx}px;`;
            }

            return `--sonex-chat-right-width: ${(this.rightRatio * 100).toFixed(2)}%;`;
        },

        get ariaValueNow() {
            return Math.round(this.rightRatio * 100);
        },

        init() {
            this.loadSavedRatio();
            this.syncLayout();

            const grid = this._grid();
            if (!grid) return;

            if (typeof ResizeObserver === 'function') {
                this._resizeObserver = new ResizeObserver((entries) => {
                    const next = entries?.[0]?.contentRect?.width ?? 0;
                    if (Math.abs(next - (this._observedWidth ?? -1)) < 0.5) {
                        return;
                    }
                    this._observedWidth = next;

                    if (this._syncRaf) {
                        return;
                    }
                    this._syncRaf = (globalTarget?.requestAnimationFrame ?? requestAnimationFrame)(() => {
                        this._syncRaf = 0;
                        this.syncLayout();
                    });
                });
                this._resizeObserver.observe(grid);
            } else if (globalTarget?.addEventListener) {
                this._onWindowResize = () => this.syncLayout();
                globalTarget.addEventListener('resize', this._onWindowResize, { passive: true });
            }
        },

        destroy() {
            this._detachGlobalPointerListeners();

            if (this._resizeObserver) {
                this._resizeObserver.disconnect();
                this._resizeObserver = null;
            }
            if (this._onWindowResize && globalTarget?.removeEventListener) {
                globalTarget.removeEventListener('resize', this._onWindowResize);
                this._onWindowResize = null;
            }
        },

        _grid() {
            return this.$refs?.chatGrid || this.$el || null;
        },

        _measureWidths() {
            const grid = this._grid();
            if (!grid) return { containerWidth: 0, projectsWidth: 0 };

            const containerWidth = typeof grid.getBoundingClientRect === 'function'
                ? grid.getBoundingClientRect().width
                : Number(grid.clientWidth || 0);

            const projectsEl = this.$refs?.projectsCol || null;
            const projectsWidth = projectsEl
                ? (typeof projectsEl.getBoundingClientRect === 'function'
                    ? projectsEl.getBoundingClientRect().width
                    : Number(projectsEl.clientWidth || 0))
                : 0;

            return { containerWidth, projectsWidth };
        },

        loadSavedRatio() {
            if (!storage) return;

            try {
                const raw = storage.getItem(STORAGE_KEY);
                const parsed = raw !== null ? Number(raw) : NaN;
                if (Number.isFinite(parsed) && parsed >= 0.2 && parsed <= 0.5) {
                    this.rightRatio = parsed;
                }
            } catch {
                // Ignore restricted storage access.
            }
        },

        saveRatio() {
            if (!storage) return;

            try {
                storage.setItem(STORAGE_KEY, this.rightRatio.toFixed(4));
            } catch {
                // Ignore restricted storage access.
            }
        },

        _isDesktopXl(containerWidth) {
            if (typeof globalTarget?.innerWidth === 'number') {
                return globalTarget.innerWidth >= 1280;
            }

            return containerWidth >= 900;
        },

        syncLayout() {
            const { containerWidth, projectsWidth } = this._measureWidths();
            if (containerWidth <= 0 || !this._isDesktopXl(containerWidth)) {
                this.rightWidthPx = null;
                return;
            }

            const clamped = clampChatRightWidth(this.rightRatio * containerWidth, containerWidth, projectsWidth);
            this.rightWidthPx = clamped.widthPx;
            this.rightRatio = clamped.ratio;
        },

        openRightPanel() {
            this.rightPanelOpen = true;
            this.syncLayout();
        },

        closeRightPanel() {
            this.isResizing = false;
            this._detachGlobalPointerListeners();
            this.rightPanelOpen = false;
        },

        _attachGlobalPointerListeners() {
            if (!globalTarget?.addEventListener || this._boundMove) {
                return;
            }

            this._boundMove = (event) => this.onPointerMove(event);
            this._boundUp = (event) => this.onPointerUp(event);
            this._boundCancel = (event) => this.onPointerCancel(event);

            globalTarget.addEventListener('pointermove', this._boundMove, { passive: false });
            globalTarget.addEventListener('pointerup', this._boundUp, { passive: true });
            globalTarget.addEventListener('pointercancel', this._boundCancel, { passive: true });
        },

        _detachGlobalPointerListeners() {
            if (!globalTarget?.removeEventListener || !this._boundMove) {
                return;
            }

            globalTarget.removeEventListener('pointermove', this._boundMove);
            globalTarget.removeEventListener('pointerup', this._boundUp);
            globalTarget.removeEventListener('pointercancel', this._boundCancel);

            this._boundMove = null;
            this._boundUp = null;
            this._boundCancel = null;
        },

        startResize(event) {
            if (!event || !this.rightPanelOpen) return;
            if (event.pointerType === 'mouse' && event.button !== 0) return;

            const { containerWidth, projectsWidth } = this._measureWidths();
            if (containerWidth <= 0 || !this._isDesktopXl(containerWidth)) return;

            const current = clampChatRightWidth(this.rightRatio * containerWidth, containerWidth, projectsWidth);
            event.preventDefault?.();

            this.isResizing = true;
            this.activePointerId = event.pointerId ?? null;
            this.startX = event.clientX;
            this.startRightPx = current.widthPx;
            this.rightWidthPx = current.widthPx;

            this._attachGlobalPointerListeners();
        },

        onPointerMove(event) {
            if (!this.isResizing || !event) return;
            if (this.activePointerId !== null && event.pointerId !== undefined && event.pointerId !== this.activePointerId) {
                return;
            }

            const { containerWidth, projectsWidth } = this._measureWidths();
            if (containerWidth <= 0 || !this._isDesktopXl(containerWidth)) return;

            event.preventDefault?.();

            // Dragging divider left (deltaX < 0) widens right panel;
            // dragging divider right (deltaX > 0) shrinks right panel (widens chat).
            const deltaX = event.clientX - this.startX;
            const clamped = clampChatRightWidth(this.startRightPx - deltaX, containerWidth, projectsWidth);

            this.rightWidthPx = clamped.widthPx;
            this.rightRatio = clamped.ratio;
        },

        onPointerUp(event) {
            if (!this.isResizing) return;
            if (this.activePointerId !== null && event?.pointerId !== undefined && event.pointerId !== this.activePointerId) {
                return;
            }

            this.isResizing = false;
            this.activePointerId = null;
            this._detachGlobalPointerListeners();
            this.saveRatio();
        },

        onPointerCancel(event) {
            this.onPointerUp(event);
        },

        onKeyDown(event) {
            if (!event || !this.rightPanelOpen) return;

            const { containerWidth, projectsWidth } = this._measureWidths();
            if (containerWidth <= 0 || !this._isDesktopXl(containerWidth)) return;

            const currentPx = this.rightWidthPx ?? Math.round(this.rightRatio * containerWidth);
            let nextPx = null;

            if (event.key === 'ArrowLeft') {
                nextPx = currentPx + KEYBOARD_STEP_PX;
            } else if (event.key === 'ArrowRight') {
                nextPx = currentPx - KEYBOARD_STEP_PX;
            } else if (event.key === 'Home') {
                nextPx = computeChatRightBounds(containerWidth, projectsWidth).maxRight;
            } else if (event.key === 'End') {
                nextPx = computeChatRightBounds(containerWidth, projectsWidth).minRight;
            } else {
                return;
            }

            event.preventDefault?.();
            const clamped = clampChatRightWidth(nextPx, containerWidth, projectsWidth);
            this.rightWidthPx = clamped.widthPx;
            this.rightRatio = clamped.ratio;
            this.saveRatio();
        },

        resetWidth() {
            this.rightRatio = DEFAULT_RIGHT_RATIO;
            this.syncLayout();
            this.saveRatio();
        },
    };
}

if (typeof window !== 'undefined') {
    window.sonexChatSplitPane = function sonexChatSplitPane() {
        return createChatSplitPaneController();
    };
}
