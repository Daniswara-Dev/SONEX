import AOS from 'aos';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

import { refreshScrollTriggersSafely } from './dashboard-motion.js';

gsap.registerPlugin(ScrollTrigger);

export const LENIS_CONFIG = {
    smoothWheel: true,
    duration: 1.1,
    easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
    syncTouch: false,
    allowNestedScroll: true,
};

export const AOS_CONFIG = {
    duration: 600,
    easing: 'ease-out-cubic',
    once: true,
    offset: 80,
    mirror: false,
};

export const CARD_SCROLL_CONFIG = {
    y: 35,
    scale: 0.97,
    opacity: 0,
    duration: 0.75,
    stagger: 0.12,
    ease: 'power3.out',
    start: 'top 82%',
    once: true,
};

const EXCLUDED_SCROLL_SELECTORS = [
    '[data-lenis-prevent]',
    '[role="dialog"]',
    '[data-sonex-modal-card]',
    '.sonex-solve-panel',
    '.sonex-ai-avatar',
    '[data-sonex-ai-avatar]',
    '[data-sonex-welcome-screen]',
    'textarea',
    'select',
    '[contenteditable="true"]',
].join(', ');

const animatedCards = new WeakSet();

let lenisInstance = null;
let lenisTickerCallback = null;
let aosInitialized = false;
let activeCardCtx = null;
let resizeObserver = null;
let bodyLockObserver = null;
let refreshDebounceTimer = null;
let scrollIdleTimer = null;
let initialAosRafId = null;
let initialCardRafIds = [];
let cachedScrollLimit = 0;
let hooksBound = false;
const preventCache = new WeakMap();

function refreshCachedScrollLimit() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return 0;
    }
    cachedScrollLimit = Math.max(0, (document.documentElement.scrollHeight || 0) - (window.innerHeight || 0));
    return cachedScrollLimit;
}

export function prefersReducedMotion() {
    return (
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/**
 * Determines whether Lenis should step aside and allow native internal scrolling
 * (chat panes, modals, drawers, textareas, AI avatar, or any scrollable inner element).
 */
export function shouldPreventLenisScroll(node) {
    if (!node || typeof node.closest !== 'function') {
        return false;
    }

    const excludedMatch = node.closest(EXCLUDED_SCROLL_SELECTORS);
    if (excludedMatch) {
        // In real DOM, single-row <select> dropdowns do not scroll internally — never cut off Lenis smooth wheel over them
        if (
            excludedMatch.tagName === 'SELECT' &&
            !excludedMatch.multiple &&
            Number(excludedMatch.size || 0) <= 1
        ) {
            return false;
        }
        // In real DOM, never trap page wheel scrolling over an unfocused or non-overflowing <textarea>
        if (
            excludedMatch.tagName === 'TEXTAREA' &&
            typeof excludedMatch.scrollHeight === 'number' &&
            typeof document !== 'undefined'
        ) {
            const isFocused = document.activeElement === excludedMatch;
            const canScroll = excludedMatch.scrollHeight > excludedMatch.clientHeight + 2;
            if (!isFocused || !canScroll) {
                return false;
            }
        }
        // In real DOM, if an inline scrollable pane marked [data-lenis-prevent] (e.g. Chat room / project list)
        // currently has no vertical overflow of its own, let Lenis scroll the outer page smoothly instead of creating a dead zone.
        if (
            typeof excludedMatch.hasAttribute === 'function' &&
            excludedMatch.hasAttribute('data-lenis-prevent') &&
            typeof excludedMatch.scrollHeight === 'number' &&
            !excludedMatch.closest?.('[role="dialog"], .sonex-solve-panel, .sonex-ai-avatar, [data-sonex-welcome-screen]')
        ) {
            const canInnerScroll = excludedMatch.scrollHeight > excludedMatch.clientHeight + 2;
            if (!canInnerScroll) {
                return false;
            }
        }
        return true;
    }

    // Inline overflow-y-auto panes (e.g. Chat Klien, Ruang Chat Proyek, Tanya Solve) are handled by
    // Lenis's direction-aware allowNestedScroll so scrolling chains smoothly to the outer page at top/bottom.
    return false;
}

function isWorkspaceShellPresent() {
    if (typeof document === 'undefined') {
        return false;
    }
    // Only activate on authenticated workspace pages (never on Login / Register / guest layouts)
    return Boolean(document.querySelector('[data-sonex-main]'));
}

export function hasVisibleDialog(root = typeof document !== 'undefined' ? document : null) {
    if (!root || typeof root.querySelectorAll !== 'function') {
        return false;
    }

    const dialogs = root.querySelectorAll('[role="dialog"]');
    for (const dialog of dialogs) {
        if (
            !dialog ||
            dialog.hasAttribute?.('hidden') ||
            dialog.getAttribute?.('aria-hidden') === 'true' ||
            dialog.style?.display === 'none' ||
            dialog.style?.visibility === 'hidden'
        ) {
            continue;
        }
        if (typeof window !== 'undefined' && typeof window.getComputedStyle === 'function') {
            let current = dialog;
            let isHidden = false;
            while (current && current !== document.body && current !== document.documentElement) {
                if (current.style?.display === 'none' || current.style?.visibility === 'hidden') {
                    isHidden = true;
                    break;
                }
                const style = window.getComputedStyle(current);
                if (style.display === 'none' || style.visibility === 'hidden') {
                    isHidden = true;
                    break;
                }
                current = current.parentElement;
            }
            if (isHidden) {
                continue;
            }
        }
        return true;
    }

    return false;
}

function isViewportChatLocked() {
    if (typeof document === 'undefined') {
        return false;
    }
    return Boolean(document.querySelector('[data-sonex-main][data-viewport-chat="1"]'));
}

function syncLenisLockState() {
    if (!lenisInstance || typeof document === 'undefined') {
        return;
    }

    const docEl = document.documentElement;
    const lockedByOverlay =
        isViewportChatLocked() ||
        docEl.dataset.welcomeScreen === 'active' ||
        docEl.style.overflow === 'hidden' ||
        hasVisibleDialog(document);

    if (lockedByOverlay) {
        lenisInstance.stop();
    } else {
        lenisInstance.start();
    }
}

/**
 * Initializes Lenis ONCE as a workspace singleton synchronized to GSAP's single ticker
 * (zero duplicate requestAnimationFrame loops).
 */
export function initLenisSingleton() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return null;
    }

    if (!isWorkspaceShellPresent() || prefersReducedMotion()) {
        return null;
    }

    if (lenisInstance) {
        lenisInstance.resize();
        syncLenisLockState();
        return lenisInstance;
    }

    lenisInstance = new Lenis({
        ...LENIS_CONFIG,
        prevent: (node) => shouldPreventLenisScroll(node),
    });

    refreshCachedScrollLimit();

    lenisInstance.on('scroll', (e) => {
        const extraTriggerCount = ScrollTrigger.getAll().length - (activeDustScrollTrigger ? 1 : 0);
        if (extraTriggerCount > 0) {
            ScrollTrigger.update();
        }

        // Mark brief active-scroll window so hover card repaints step aside while scrolling
        window.__sonexIsScrolling = true;
        if (scrollIdleTimer !== null) {
            window.clearTimeout(scrollIdleTimer);
        }
        scrollIdleTimer = window.setTimeout(() => {
            scrollIdleTimer = null;
            window.__sonexIsScrolling = false;
        }, 120);

        // Use Lenis's cached limit directly (ZERO forced documentElement.scrollHeight layout reads per scroll frame!)
        const limit =
            typeof e?.limit === 'number' && Number.isFinite(e.limit)
                ? Math.max(0, e.limit)
                : cachedScrollLimit;
        const scroll =
            typeof e?.scroll === 'number' && Number.isFinite(e.scroll)
                ? Math.max(0, e.scroll)
                : Math.max(0, window.scrollY || 0);
        const progress =
            limit > 4
                ? typeof e?.progress === 'number' && Number.isFinite(e.progress)
                    ? e.progress
                    : scroll / limit
                : 0;

        window.__sonexThreeBg?.setScrollState?.({
            scroll,
            limit,
            progress,
        });
    });

    lenisTickerCallback = (time) => {
        const now =
            typeof performance !== 'undefined' && typeof performance.now === 'function'
                ? performance.now()
                : time * 1000;
        lenisInstance?.raf(now);
    };
    gsap.ticker.add(lenisTickerCallback);
    // Keep GSAP lag smoothing active so startup/refresh CPU spikes never teleport entrance tweens
    gsap.ticker.lagSmoothing(120, 16);

    window.__sonexLenis = lenisInstance;

    // Pause Lenis automatically whenever a modal or welcome overlay locks document scroll
    if (typeof MutationObserver !== 'undefined' && !bodyLockObserver) {
        bodyLockObserver = new MutationObserver(() => {
            syncLenisLockState();
        });
        bodyLockObserver.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-welcome-screen', 'style'],
        });
        if (document.body) {
            bodyLockObserver.observe(document.body, {
                childList: true,
            });
        }
    }

    syncLenisLockState();
    return lenisInstance;
}

/**
 * Initializes AOS once for section-level Fade Up (600ms, ease-out-cubic, once: true).
 */
export function initAosWorkspace() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return false;
    }

    if (!isWorkspaceShellPresent()) {
        return false;
    }

    // Skip AOS scan/layout work completely when current route has no [data-aos] sections
    if (!document.querySelector('[data-aos]')) {
        return true;
    }

    const reduced = prefersReducedMotion();

    if (!aosInitialized) {
        AOS.init({
            ...AOS_CONFIG,
            disable: reduced,
        });
        aosInitialized = true;
    } else if (!reduced) {
        AOS.refreshHard();
    }

    return true;
}

/**
 * Collects cards inside a single card group container while strictly skipping
 * any element controlled by AOS, Dashboard Motion, Chat Scope, Modals, or AI Avatar.
 */
function collectGroupCards(group) {
    if (!group) {
        return [];
    }

    const selector = ':scope > .neo-card, :scope > .neo-card-sm, :scope > .neo-card-interactive, :scope > article.neo-card, :scope > [data-gsap-card]';
    const direct = Array.from(group.querySelectorAll(selector));
    const candidates =
        direct.length > 0
            ? direct
            : Array.from(group.querySelectorAll('.neo-card, .neo-card-sm, .neo-card-interactive'));

    return candidates.filter((el) => {
        if (animatedCards.has(el) || el.dataset.gsapCardDone === '1') {
            return false;
        }
        // Strict separation: NEVER apply GSAP ScrollTrigger transform on an element that uses AOS
        if (el.hasAttribute('data-aos')) {
            return false;
        }
        if (
            el.closest('[role="dialog"]') ||
            el.closest('.sonex-solve-panel') ||
            el.closest('.sonex-ai-avatar') ||
            el.closest('[data-sonex-dashboard]') ||
            el.closest('[data-sonex-projects]') ||
            el.closest('.sonex-chat-scope') ||
            el.closest('[x-show]')
        ) {
            return false;
        }
        if (el.hasAttribute('x-show')) {
            return false;
        }
        const style = window.getComputedStyle(el);
        return style.display !== 'none' && style.visibility !== 'hidden';
    });
}

/**
 * Registers per-group GSAP ScrollTrigger staggered card entrances on workspace pages
 * (y: 35 -> 0, scale: 0.97 -> 1, opacity: 0 -> 1, duration: 0.75s, stagger: 0.12s, start: "top 82%", once: true).
 */
export function initScrollTriggerCardGroups(main, { isNavigation = false } = {}) {
    if (!main || typeof window === 'undefined') {
        return 0;
    }

    while (initialCardRafIds.length > 0) {
        window.cancelAnimationFrame(initialCardRafIds.pop());
    }

    if (activeCardCtx) {
        activeCardCtx.revert();
        activeCardCtx = null;
    }

    if (prefersReducedMotion()) {
        return 0;
    }

    // Dashboard & Projects/Brief pages own their own coordinated GSAP timelines;
    // Chat / Assistant realtime panes should not stagger chat bubbles as cards.
    if (
        main.querySelector('[data-sonex-dashboard]') ||
        main.querySelector('[data-sonex-projects]') ||
        main.querySelector('.sonex-chat-scope')
    ) {
        return 0;
    }

    const explicitGroups = Array.from(main.querySelectorAll('[data-gsap-card-group]'));
    const fallbackGrids = Array.from(main.querySelectorAll('.grid')).filter((grid) => {
        if (grid.hasAttribute('data-gsap-card-group') || grid.closest('[data-gsap-card-group]')) {
            return false;
        }
        if (grid.closest('[role="dialog"]') || grid.closest('.sonex-solve-panel')) {
            return false;
        }
        return grid.querySelectorAll(':scope > .neo-card, :scope > .neo-card-sm, :scope > .neo-card-interactive').length >= 2;
    });

    const groups = [...explicitGroups, ...fallbackGrids];
    let boundGroupCount = 0;
    const viewportFoldY = (window.innerHeight || 900) * 0.85;

    activeCardCtx = gsap.context(() => {
        groups.forEach((group, groupIndex) => {
            const cards = collectGroupCards(group);
            if (cards.length === 0) {
                return;
            }

            cards.forEach((card) => {
                animatedCards.add(card);
                card.dataset.gsapCardDone = '1';
                card.dataset.motionRevealHandled = '1';
            });

            const rect = group.getBoundingClientRect();
            const isAboveFold = rect.top < viewportFoldY;

            if (isAboveFold) {
                gsap.set(cards, {
                    y: 16,
                    scale: 0.988,
                    autoAlpha: 0,
                });

                const tween = gsap.to(cards, {
                    y: 0,
                    scale: 1,
                    autoAlpha: 1,
                    duration: 0.5,
                    stagger: 0.055,
                    delay: (isNavigation ? 0.02 : 0.03) + Math.min(groupIndex, 2) * 0.06,
                    ease: CARD_SCROLL_CONFIG.ease,
                    paused: true,
                    clearProps: 'transform,opacity,visibility',
                });

                const rafId = window.requestAnimationFrame(() => {
                    tween.play(0);
                });
                initialCardRafIds.push(rafId);
            } else {
                gsap.fromTo(
                    cards,
                    {
                        y: CARD_SCROLL_CONFIG.y,
                        scale: CARD_SCROLL_CONFIG.scale,
                        opacity: CARD_SCROLL_CONFIG.opacity,
                    },
                    {
                        y: 0,
                        scale: 1,
                        opacity: 1,
                        duration: CARD_SCROLL_CONFIG.duration,
                        stagger: CARD_SCROLL_CONFIG.stagger,
                        ease: CARD_SCROLL_CONFIG.ease,
                        clearProps: 'transform,opacity,visibility',
                        scrollTrigger: {
                            trigger: group,
                            start: CARD_SCROLL_CONFIG.start,
                            once: CARD_SCROLL_CONFIG.once,
                        },
                    },
                );
            }

            boundGroupCount += 1;
        });
    }, main);

    return boundGroupCount;
}

export function scheduleDynamicScrollRefresh(delayMs = 160) {
    if (typeof window === 'undefined') {
        return;
    }

    if (refreshDebounceTimer) {
        window.clearTimeout(refreshDebounceTimer);
    }

    refreshDebounceTimer = window.setTimeout(() => {
        refreshDebounceTimer = null;
        if (!isWorkspaceShellPresent() || isViewportChatLocked()) {
            return;
        }

        // Never interrupt an active user wheel/scroll glide or Dashboard entrance wave with ScrollTrigger.refresh()
        if (lenisInstance?.isScrolling || window.__sonexIsScrolling || window.__sonexDashboardAnimating) {
            scheduleDynamicScrollRefresh(220);
            return;
        }

        lenisInstance?.resize();
        syncLenisLockState();

        const main = document.querySelector('[data-sonex-main]');
        if (main && !prefersReducedMotion()) {
            // Never snap dynamically swapped Livewire tab/filter cards back to opacity: 0 after 160ms;
            // mark newly inserted in-viewport cards settled so toggling tabs never flickers or stays invisible.
            const newGroups = Array.from(main.querySelectorAll('[data-gsap-card-group]')).filter(
                (group) => collectGroupCards(group).length > 0,
            );
            if (newGroups.length > 0) {
                const foldY = (window.innerHeight || 900) * 0.92;
                newGroups.forEach((group) => {
                    const cards = collectGroupCards(group);
                    if (cards.length === 0) {
                        return;
                    }
                    const rect = group.getBoundingClientRect();
                    cards.forEach((card) => {
                        animatedCards.add(card);
                        card.dataset.gsapCardDone = '1';
                        card.dataset.motionRevealHandled = '1';
                    });
                    if (rect.top <= foldY) {
                        return;
                    }
                    gsap.fromTo(
                        cards,
                        {
                            y: CARD_SCROLL_CONFIG.y,
                            scale: CARD_SCROLL_CONFIG.scale,
                            opacity: CARD_SCROLL_CONFIG.opacity,
                        },
                        {
                            y: 0,
                            scale: 1,
                            opacity: 1,
                            duration: CARD_SCROLL_CONFIG.duration,
                            stagger: CARD_SCROLL_CONFIG.stagger,
                            ease: CARD_SCROLL_CONFIG.ease,
                            clearProps: 'transform,opacity,visibility',
                            scrollTrigger: {
                                trigger: group,
                                start: CARD_SCROLL_CONFIG.start,
                                once: CARD_SCROLL_CONFIG.once,
                            },
                        },
                    );
                });
            }
        }

        const extraTriggerCount = ScrollTrigger.getAll().length - (activeDustScrollTrigger ? 1 : 0);
        if (extraTriggerCount > 0) {
            refreshScrollTriggersSafely();
        }

        // Resync cached scroll limit & Three.js cosmic dust after Livewire/layout height changes
        const refreshedLimit = refreshCachedScrollLimit();
        const refreshedScroll = Math.max(0, window.scrollY || 0);
        window.__sonexThreeBg?.setScrollState?.({
            scroll: refreshedScroll,
            limit: refreshedLimit,
            progress: refreshedLimit > 4 ? refreshedScroll / refreshedLimit : 0,
        });

        if (aosInitialized && !prefersReducedMotion() && document.querySelector('[data-aos]')) {
            try {
                AOS.refresh();
            } catch {
                // Ignore AOS refresh errors
            }
        }
    }, delayMs);
}

function observeMainLayoutHeight(main) {
    if (resizeObserver) {
        resizeObserver.disconnect();
        resizeObserver = null;
    }

    if (!main || typeof ResizeObserver === 'undefined') {
        return;
    }

    let lastHeight = Math.round(main.getBoundingClientRect().height);
    const mountedAt = Date.now();
    resizeObserver = new ResizeObserver(() => {
        const nextHeight = Math.round(main.getBoundingClientRect().height);
        if (Date.now() - mountedAt < 750) {
            // Suppress mid-entrance ScrollTrigger/AOS refresh thrash while initial animations settle
            lastHeight = nextHeight;
            return;
        }
        if (Math.abs(nextHeight - lastHeight) >= 24) {
            lastHeight = nextHeight;
            scheduleDynamicScrollRefresh(180);
        }
    });
    resizeObserver.observe(main);
}

let activeDustScrollTrigger = null;

function bindWorkspaceDustParallaxTrigger(main) {
    if (activeDustScrollTrigger) {
        activeDustScrollTrigger.kill();
        activeDustScrollTrigger = null;
    }
    if (!main || typeof window === 'undefined') {
        return;
    }

    const syncFromDom = (triggerProgress, { forceMeasure = false } = {}) => {
        const limit = forceMeasure ? refreshCachedScrollLimit() : cachedScrollLimit;
        const scroll = Math.max(0, window.scrollY || 0);
        const progress =
            limit > 4
                ? typeof triggerProgress === 'number' && Number.isFinite(triggerProgress)
                    ? triggerProgress
                    : scroll / limit
                : 0;
        window.__sonexThreeBg?.setScrollState?.({
            progress,
            scroll,
            limit,
        });
    };

    activeDustScrollTrigger = ScrollTrigger.create({
        trigger: main,
        start: 'top top',
        end: 'bottom bottom',
        // When Lenis is active, lenis.on('scroll') already feeds Three.js once per frame;
        // only fall back to ScrollTrigger onUpdate when Lenis is inactive (e.g. reduced motion).
        onUpdate: (self) => {
            if (!lenisInstance) {
                syncFromDom(self.progress);
            }
        },
        onRefresh: (self) => syncFromDom(self.progress, { forceMeasure: true }),
    });

    syncFromDom(activeDustScrollTrigger.progress, { forceMeasure: true });
}

let initialNavSetupRafId = null;

export function cleanupScrollExperienceForNavigation() {
    if (initialNavSetupRafId !== null && typeof window !== 'undefined') {
        window.cancelAnimationFrame(initialNavSetupRafId);
        initialNavSetupRafId = null;
    }
    if (refreshDebounceTimer) {
        window.clearTimeout(refreshDebounceTimer);
        refreshDebounceTimer = null;
    }
    if (initialAosRafId !== null && typeof window !== 'undefined') {
        window.cancelAnimationFrame(initialAosRafId);
        initialAosRafId = null;
    }
    if (typeof window !== 'undefined') {
        while (initialCardRafIds.length > 0) {
            window.cancelAnimationFrame(initialCardRafIds.pop());
        }
    } else {
        initialCardRafIds = [];
    }
    if (activeDustScrollTrigger) {
        activeDustScrollTrigger.kill();
        activeDustScrollTrigger = null;
    }
    if (activeCardCtx) {
        activeCardCtx.revert();
        activeCardCtx = null;
    }
    if (resizeObserver) {
        resizeObserver.disconnect();
        resizeObserver = null;
    }
}

export function initScrollExperience({ isNavigation = false } = {}) {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    if (!isWorkspaceShellPresent()) {
        return;
    }

    const main = document.querySelector('[data-sonex-main]');
    if (!main) {
        return;
    }

    const viewportChat = isViewportChatLocked();

    // Switch Three.js into calm 15fps low-power mode on full-viewport chat pages (92% covered by opaque panels)
    window.__sonexThreeBg?.setLowPowerMode?.(viewportChat);

    // 1. On full-viewport chat routes (/chat, /assistant), stop Lenis so native 60/120fps compositor scrolling
    // handles inner chat panes with ZERO JS wheel interception, ZERO Dust ScrollTrigger, and ZERO Livewire refresh churn!
    if (viewportChat) {
        if (lenisInstance) {
            lenisInstance.stop();
        }
        if (isNavigation) {
            window.__sonexThreeBg?.resetScrollState?.();
        }
    } else {
        // Initialize Lenis singleton once (never re-created on route switch)
        const lenis = initLenisSingleton();
        if (isNavigation) {
            if (lenis) {
                lenis.scrollTo(0, { immediate: true });
            }
            window.__sonexThreeBg?.resetScrollState?.();
        }

        // 2. Bind per-group GSAP ScrollTrigger staggered card animations for current route
        initScrollTriggerCardGroups(main, { isNavigation });

        // 3. Defer layout-measuring setup (dust ScrollTrigger, ResizeObserver, Lenis resize, AOS)
        // off frame 0 during SPA navigations so the route entrance never stalls or drops frames.
        const runDeferredScrollSetup = () => {
            if (!main.isConnected || isViewportChatLocked()) {
                return;
            }
            if (isNavigation && lenis) {
                lenis.resize();
                refreshCachedScrollLimit();
            }
            bindWorkspaceDustParallaxTrigger(main);
            observeMainLayoutHeight(main);
        };

        if (initialNavSetupRafId !== null) {
            window.cancelAnimationFrame(initialNavSetupRafId);
            initialNavSetupRafId = null;
        }
        if (isNavigation && typeof window.requestAnimationFrame === 'function') {
            initialNavSetupRafId = window.requestAnimationFrame(() => {
                initialNavSetupRafId = null;
                runDeferredScrollSetup();
            });
        } else {
            runDeferredScrollSetup();
        }

        // 4. Initialize / refresh AOS section Fade Up on the next paint frame so route enter never stalls on frame 0
        if (initialAosRafId !== null) {
            window.cancelAnimationFrame(initialAosRafId);
            initialAosRafId = null;
        }
        if (!prefersReducedMotion() && typeof window.requestAnimationFrame === 'function') {
            initialAosRafId = window.requestAnimationFrame(() => {
                initialAosRafId = null;
                initAosWorkspace();
            });
        } else {
            initAosWorkspace();
        }
    }

    // 5. Bind Livewire & window lifecycle hooks ONCE
    if (!hooksBound) {
        hooksBound = true;

        document.addEventListener('livewire:navigating', () => {
            cleanupScrollExperienceForNavigation();
        });

        document.addEventListener('livewire:navigated', () => {
            initScrollExperience({ isNavigation: true });
            // Wait until the 400ms page-enter glide finishes before refreshing ScrollTrigger/AOS
            scheduleDynamicScrollRefresh(520);
        });

        window.addEventListener('sonex:sidebar-resized', () => {
            scheduleDynamicScrollRefresh(60);
        });

        const bindLivewireMorphHook = () => {
            if (typeof window.Livewire?.hook === 'function') {
                window.Livewire.hook('commit', ({ succeed }) => {
                    succeed(() => {
                        scheduleDynamicScrollRefresh(160);
                    });
                });
            }
        };

        if (window.Livewire) {
            bindLivewireMorphHook();
        } else {
            document.addEventListener('livewire:init', bindLivewireMorphHook, { once: true });
        }
    }

    window.__sonexScrollExperience = {
        getLenis: () => lenisInstance,
        refresh: () => scheduleDynamicScrollRefresh(60),
        scrollToTop: () => {
            if (lenisInstance) {
                lenisInstance.scrollTo(0, { duration: 0.65 });
            } else if (typeof window !== 'undefined') {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
    };
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initScrollExperience({ isNavigation: false }), {
            once: true,
        });
    } else {
        initScrollExperience({ isNavigation: false });
    }
}
