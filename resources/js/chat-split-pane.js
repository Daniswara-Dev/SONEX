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
export const VIEWPORT_LG_PX = 1024;
export const VIEWPORT_XL_PX = 1280;
export const STORAGE_KEY = 'sonex_chat_right_width_ratio_v2';

export function resolveChatViewportMode(viewportWidth, containerWidth = 0) {
    if (typeof viewportWidth === 'number' && Number.isFinite(viewportWidth) && viewportWidth > 0) {
        if (viewportWidth >= VIEWPORT_XL_PX) {
            return 'desktop';
        }
        if (viewportWidth >= VIEWPORT_LG_PX) {
            return 'tablet';
        }
        return 'mobile';
    }

    if (containerWidth >= 900) {
        return 'desktop';
    }
    if (containerWidth >= 680) {
        return 'tablet';
    }
    return 'mobile';
}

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
    const initialMobilePane = ['projects', 'chat', 'panel'].includes(options.initialMobilePane)
        ? options.initialMobilePane
        : 'projects';

    return {
        rightPanelOpen: true,
        tabletDrawerOpen: false,
        mobilePane: initialMobilePane,
        loadingProjectId: null,
        viewportMode: resolveChatViewportMode(globalTarget?.innerWidth, 0),
        isResizing: false,
        preferredRatio: DEFAULT_RIGHT_RATIO,
        rightRatio: DEFAULT_RIGHT_RATIO,
        rightWidthPx: null,
        activePointerId: null,
        startX: 0,
        startRightPx: 0,
        _resizeObserver: null,
        _onWindowResize: null,
        _onVisibilityChange: null,
        _lastReportedRoomVisible: null,
        _visibilityTimer: null,
        _syncRaf: 0,
        _boundMove: null,
        _boundUp: null,
        _boundCancel: null,

        get gridStyle() {
            if (!this.rightPanelOpen || this.viewportMode !== 'desktop') {
                return '';
            }

            if (this.rightWidthPx !== null && this.rightWidthPx > 0) {
                return `--sonex-chat-right-width: ${this.rightWidthPx}px;`;
            }

            return `--sonex-chat-right-width: ${(this.rightRatio * 100).toFixed(2)}%;`;
        },

        get showSolveTrigger() {
            if (this.viewportMode === 'desktop') {
                return !this.rightPanelOpen;
            }
            if (this.viewportMode === 'tablet') {
                return !this.tabletDrawerOpen;
            }
            return true;
        },

        get isRightPanelActive() {
            if (this.viewportMode === 'desktop') {
                return this.rightPanelOpen;
            }
            if (this.viewportMode === 'tablet') {
                return this.tabletDrawerOpen;
            }
            return this.mobilePane === 'panel';
        },

        get ariaValueNow() {
            return Math.round(this.rightRatio * 100);
        },

        init() {
            this.loadSavedRatio();
            this.syncLayout();

            const scheduleSync = () => {
                if (this._syncRaf) {
                    return;
                }
                const raf = globalTarget?.requestAnimationFrame
                    ?? (typeof requestAnimationFrame === 'function' ? requestAnimationFrame : (cb) => cb());
                this._syncRaf = raf(() => {
                    this._syncRaf = 0;
                    this.syncLayout();
                });
            };

            const grid = this._grid();
            if (grid && typeof ResizeObserver === 'function') {
                this._resizeObserver = new ResizeObserver((entries) => {
                    const next = entries?.[0]?.contentRect?.width ?? 0;
                    if (Math.abs(next - (this._observedWidth ?? -1)) < 0.5) {
                        return;
                    }
                    this._observedWidth = next;
                    scheduleSync();
                });
                this._resizeObserver.observe(grid);
            }

            if (globalTarget?.addEventListener) {
                this._onWindowResize = () => scheduleSync();
                globalTarget.addEventListener('resize', this._onWindowResize, { passive: true });
            }

            if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
                this._onVisibilityChange = () => this._syncRoomVisibility();
                document.addEventListener('visibilitychange', this._onVisibilityChange);
            }

            const syncInitialVisibility = () => this._syncRoomVisibility();
            if (typeof this.$nextTick === 'function') {
                this.$nextTick(syncInitialVisibility);
            } else {
                syncInitialVisibility();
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
            if (this._visibilityTimer !== null && typeof clearTimeout === 'function') {
                clearTimeout(this._visibilityTimer);
                this._visibilityTimer = null;
            }
            if (this._onVisibilityChange && typeof document !== 'undefined' && typeof document.removeEventListener === 'function') {
                document.removeEventListener('visibilitychange', this._onVisibilityChange);
                this._onVisibilityChange = null;
            }
        },

        _isRoomVisible() {
            const tabVisible = typeof document === 'undefined' || !document.hidden;
            if (!tabVisible) {
                return false;
            }
            return this.viewportMode !== 'mobile' || this.mobilePane === 'chat';
        },

        _syncRoomVisibility(force = false) {
            const nextVisible = this._isRoomVisible();
            if (!force && this._lastReportedRoomVisible === nextVisible) {
                return;
            }
            const isFirstBootReport = this._lastReportedRoomVisible === null;
            this._lastReportedRoomVisible = nextVisible;
            if (!this.$wire || typeof this.$wire.setRoomVisibility !== 'function') {
                return;
            }

            if (this._visibilityTimer !== null && typeof clearTimeout === 'function') {
                clearTimeout(this._visibilityTimer);
                this._visibilityTimer = null;
            }

            // Defer desktop initial room-visibility Livewire round-trip until SPA entrance slide finishes
            if (
                isFirstBootReport &&
                nextVisible &&
                globalTarget?.__sonexTransitionController?.isTransitioning?.() &&
                typeof setTimeout === 'function'
            ) {
                this._visibilityTimer = setTimeout(() => {
                    this._visibilityTimer = null;
                    if (this._lastReportedRoomVisible === true && this.$wire?.setRoomVisibility) {
                        this.$wire.setRoomVisibility(true);
                    }
                }, 420);
                return;
            }

            this.$wire.setRoomVisibility(nextVisible);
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
                    this.preferredRatio = parsed;
                    this.rightRatio = parsed;
                }
            } catch {
                // Ignore restricted storage access.
            }
        },

        saveRatio() {
            if (!storage) return;

            try {
                storage.setItem(STORAGE_KEY, this.preferredRatio.toFixed(4));
            } catch {
                // Ignore restricted storage access.
            }
        },

        _isDesktopXl(containerWidth) {
            return resolveChatViewportMode(globalTarget?.innerWidth, containerWidth) === 'desktop';
        },

        syncLayout() {
            const { containerWidth, projectsWidth } = this._measureWidths();
            const nextMode = resolveChatViewportMode(globalTarget?.innerWidth, containerWidth);
            this.viewportMode = nextMode;

            if (nextMode !== 'desktop') {
                if (this.isResizing) {
                    this.isResizing = false;
                    this._detachGlobalPointerListeners();
                }
                if (nextMode === 'mobile') {
                    this.tabletDrawerOpen = false;
                }
                this.rightWidthPx = null;
                this._syncRoomVisibility();
                return;
            }

            this.tabletDrawerOpen = false;
            if (containerWidth <= 0) {
                this.rightWidthPx = null;
                this._syncRoomVisibility();
                return;
            }

            const clamped = clampChatRightWidth(this.preferredRatio * containerWidth, containerWidth, projectsWidth);
            this.rightWidthPx = clamped.widthPx;
            this.rightRatio = clamped.ratio;
            this._syncRoomVisibility();
        },

        _animatePane(pane, direction = 'push') {
            if (this.viewportMode !== 'mobile') {
                return;
            }
            const run = () => {
                const grid = this._grid();
                if (!grid) {
                    return;
                }
                const selector = pane === 'projects'
                    ? '.sonex-chat-projects'
                    : (pane === 'panel' ? '.sonex-chat-right-panel' : '.sonex-chat-main');
                const target = grid.querySelector?.(selector);
                if (target && typeof globalTarget?.sonexAnimateMobilePane === 'function') {
                    globalTarget.sonexAnimateMobilePane(target, direction);
                }
                if (pane === 'chat' && typeof globalTarget?.dispatchEvent === 'function' && typeof CustomEvent === 'function') {
                    globalTarget.dispatchEvent(new CustomEvent('sonex-chat-scroll-bottom'));
                }
            };
            if (typeof this.$nextTick === 'function') {
                this.$nextTick(run);
            } else {
                run();
            }
        },

        setMobilePane(pane, direction = null) {
            if (!['projects', 'chat', 'panel'].includes(pane)) {
                return;
            }
            const prev = this.mobilePane;
            if (prev === pane) {
                return;
            }
            const order = { projects: 0, chat: 1, panel: 2 };
            const resolvedDir = direction || (order[pane] < order[prev] ? 'pop' : 'push');
            this.mobilePane = pane;
            this._animatePane(pane, resolvedDir);
            this._syncRoomVisibility();
        },

        selectMobileProject() {
            if (this.viewportMode === 'mobile') {
                this.setMobilePane('chat', 'push');
            }
        },

        async openProject(projectId, currentActiveId = null) {
            const targetId = Number(projectId);
            const activeId = currentActiveId !== null ? Number(currentActiveId) : null;
            const isSame = activeId !== null && targetId === activeId;

            if (this.viewportMode !== 'mobile') {
                if (!isSame && this.$wire && typeof this.$wire.selectProject === 'function') {
                    this._lastReportedRoomVisible = true;
                    await this.$wire.selectProject(targetId);
                }
                return;
            }

            // Mobile WhatsApp flow:
            // - If already loaded in DOM, push straight into chat with clean slide + bottom scroll
            //   and mark messages as read now that the user actually opened the room.
            // - If switching to another project, wait for Livewire morph BEFORE revealing chat
            //   so the old project never flashes ghosted on screen!
            if (isSame) {
                this.setMobilePane('chat', 'push');
                return;
            }

            if (this.loadingProjectId !== null) {
                return;
            }

            this.loadingProjectId = targetId;
            try {
                if (this.$wire && typeof this.$wire.selectProject === 'function') {
                    this._lastReportedRoomVisible = true;
                    await this.$wire.selectProject(targetId);
                }
                this.setMobilePane('chat', 'push');
            } finally {
                this.loadingProjectId = null;
            }
        },

        onFillChatDraft() {
            if (this.viewportMode === 'mobile') {
                this.setMobilePane('chat', 'pop');
            } else if (this.viewportMode === 'tablet') {
                this.tabletDrawerOpen = false;
            }
        },

        openRightPanel() {
            if (this.viewportMode === 'mobile') {
                this.setMobilePane('panel', 'push');
                return;
            }
            if (this.viewportMode === 'tablet') {
                this.tabletDrawerOpen = true;
                return;
            }
            this.rightPanelOpen = true;
            this.syncLayout();
        },

        closeRightPanel() {
            this.isResizing = false;
            this._detachGlobalPointerListeners();
            if (this.viewportMode === 'mobile') {
                this.setMobilePane('chat', 'pop');
                return;
            }
            if (this.viewportMode === 'tablet') {
                this.tabletDrawerOpen = false;
                return;
            }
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
            this.preferredRatio = clamped.ratio;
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
            this.preferredRatio = clamped.ratio;
            this.saveRatio();
        },

        resetWidth() {
            this.preferredRatio = DEFAULT_RIGHT_RATIO;
            this.rightRatio = DEFAULT_RIGHT_RATIO;
            this.syncLayout();
            this.saveRatio();
        },
    };
}

if (typeof window !== 'undefined') {
    window.sonexChatSplitPane = function sonexChatSplitPane(options = {}) {
        return createChatSplitPaneController(options);
    };
}
