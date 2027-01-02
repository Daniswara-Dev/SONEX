import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export const WELCOME_STORAGE_KEY = 'sonex_welcome_played';
export const DEFAULT_WELCOME_GREETING = 'Halo! Selamat datang kembali.';
export const SIDEBAR_TRANSITION_KEY = 'sonex_sidebar_transition';
export const SIDEBAR_TRANSITION_DIR_KEY = 'sonex_sidebar_transition_dir';

// Canonical Total Overhaul Page Transition Spec (Idle -> Exit -> Enter -> Idle)
export const PAGE_TRANSITION_MODE = 'gsap-clean-directional';
export const PAGE_TRANSITION_MS = 800;
export const PAGE_EXIT_MS = 350;
export const PAGE_EXIT_HANDOFF_MS = 250;
export const PAGE_ENTER_MS = 550;
export const PAGE_EASE = 'power3.inOut';
export const PAGE_EXIT_OFFSET_PX = 56;
export const PAGE_ENTER_OFFSET_PX = 56;
export const PAGE_TRANSITION_OPACITY = 0;
export const PAGE_TRANSITION_SCALE = 1;
export const PAGE_EASING_BEZIER = [0.22, 1, 0.36, 1];
export const PAGE_EASING_CSS = 'cubic-bezier(0.22, 1, 0.36, 1)';

// Post-login Welcome Screen timings (4000ms total)
export const WELCOME_ENTER_MS = 800;
export const WELCOME_HOLD_MS = 3200;
export const WELCOME_EXIT_MS = 800;

// Smart Delayed Route Skeleton threshold (only appears on slow/laggy navigations >220ms)
export const ROUTE_SKELETON_DELAY_MS = 220;

const SIDEBAR_TRANSITION_MAX_AGE_MS = 10000;

// Exact top-to-bottom order matching the left sidebar rail in layouts/app.blade.php
const PAGE_ROUTE_ORDER = [
    '/dashboard',
    '/projects',
    '/projects/intake',
    '/chat',
    '/assistant',
    '/approvals',
    '/settings/rate-card',
];

const AUTH_PATHS = new Set(['/login', '/register']);

let activeMatchMedia = null;
let logoutListenerBound = false;
let sidebarNavListenerBound = false;
let navigatingListenerBound = false;
let pageShowListenerBound = false;
let welcomeEventTimer = null;
let welcomeSafetyTimer = null;
let welcomeTimeline = null;
let routeSkeletonTimer = null;
let routeSkeletonTween = null;

/**
 * Single centralized state-machine controller enforcing strict lifecycle:
 * Idle -> Exit -> Enter -> Idle
 * Guarantees at most ONE active workspace transition at any time and
 * immediately supersedes stale navigations on rapid clicking.
 */
export function createTransitionController() {
    let state = 'idle';
    let runId = 0;
    let activeTimeline = null;
    let handoffTimer = null;
    let failsafeTimer = null;
    let pendingMeta = null;

    const clearTimers = () => {
        if (handoffTimer !== null && typeof window !== 'undefined') {
            window.clearTimeout(handoffTimer);
        }
        handoffTimer = null;
        if (failsafeTimer !== null && typeof window !== 'undefined') {
            window.clearTimeout(failsafeTimer);
        }
        failsafeTimer = null;
    };

    const killActiveTimeline = () => {
        if (activeTimeline) {
            try {
                activeTimeline.kill();
            } catch {
                // Ignore already-killed timeline
            }
            activeTimeline = null;
        }
    };

    return {
        getState() {
            return state;
        },
        isTransitioning() {
            return state !== 'idle';
        },
        getRunId() {
            return runId;
        },
        getPendingMeta() {
            return pendingMeta;
        },
        setTimeline(tl) {
            killActiveTimeline();
            activeTimeline = tl;
        },
        setHandoffTimer(id) {
            if (handoffTimer !== null && typeof window !== 'undefined') {
                window.clearTimeout(handoffTimer);
            }
            handoffTimer = id;
        },
        setFailsafeTimer(id) {
            if (failsafeTimer !== null && typeof window !== 'undefined') {
                window.clearTimeout(failsafeTimer);
            }
            failsafeTimer = id;
        },
        beginExit(meta = {}) {
            clearTimers();
            killActiveTimeline();
            runId += 1;
            state = 'exiting';
            pendingMeta = {
                direction: meta.direction === -1 ? -1 : 1,
                exitX: Number.isFinite(meta.exitX) ? meta.exitX : -PAGE_EXIT_OFFSET_PX,
                enterX: Number.isFinite(meta.enterX) ? meta.enterX : PAGE_ENTER_OFFSET_PX,
                timestamp: meta.timestamp || Date.now(),
            };
            return runId;
        },
        beginEnter(meta = {}) {
            clearTimers();
            killActiveTimeline();
            runId += 1;
            state = 'entering';
            const consumed = pendingMeta;
            pendingMeta = null;
            return {
                runId,
                meta: consumed || meta || null,
            };
        },
        complete(expectedRunId) {
            if (expectedRunId !== undefined && expectedRunId !== runId) {
                return false;
            }
            clearTimers();
            activeTimeline = null;
            state = 'idle';
            return true;
        },
        reset() {
            clearTimers();
            killActiveTimeline();
            pendingMeta = null;
            runId += 1;
            state = 'idle';
            return runId;
        },
    };
}

export const transitionController = createTransitionController();

if (typeof window !== 'undefined') {
    window.__sonexTransitionController = transitionController;
}

export function extractPathname(urlLike) {
    if (!urlLike || typeof urlLike !== 'string') {
        return '';
    }

    const trimmed = urlLike.trim();
    if (!trimmed) {
        return '';
    }

    try {
        const parsed = new URL(trimmed, 'http://sonex.local');
        const normalized = parsed.pathname.replace(/\/+$/, '');
        return normalized || '/';
    } catch {
        const fallback = trimmed.split(/[?#]/)[0].replace(/\/+$/, '');
        return fallback || '';
    }
}

export function isAuthPath(pathname) {
    if (!pathname || typeof pathname !== 'string') {
        return false;
    }

    const normalized = pathname.replace(/\/+$/, '') || '/';
    return AUTH_PATHS.has(normalized);
}

export function shouldPlayWelcome({ referrer = '', storage = null } = {}) {
    if (storage && typeof storage.getItem === 'function') {
        try {
            if (storage.getItem(WELCOME_STORAGE_KEY) === '1') {
                return false;
            }
        } catch {
            // Ignore restricted storage access
        }
    }

    return isAuthPath(extractPathname(referrer));
}

export function markWelcomePlayed(storage = null) {
    if (!storage || typeof storage.setItem !== 'function') {
        return;
    }

    try {
        storage.setItem(WELCOME_STORAGE_KEY, '1');
    } catch {
        // Ignore quota / privacy errors
    }
}

export function clearWelcomePlayed(storage = null) {
    if (!storage || typeof storage.removeItem !== 'function') {
        return;
    }

    try {
        storage.removeItem(WELCOME_STORAGE_KEY);
    } catch {
        // Ignore storage errors
    }
}

function getSessionStorage() {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        return window.sessionStorage || null;
    } catch {
        return null;
    }
}

function bindLogoutReset() {
    if (logoutListenerBound || typeof document === 'undefined') {
        return;
    }

    logoutListenerBound = true;
    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            const action = form.getAttribute('action') || '';
            if (action.includes('logout')) {
                clearWelcomePlayed(getSessionStorage());
            }
        },
        true,
    );
}

function resolveRouteOrderIndex(pathname = '') {
    const normalized = extractPathname(pathname);
    if (!normalized) {
        return -1;
    }
    const exact = PAGE_ROUTE_ORDER.indexOf(normalized);
    if (exact >= 0) {
        return exact;
    }
    return PAGE_ROUTE_ORDER.findIndex(
        (prefix) => prefix !== '/dashboard' && normalized.startsWith(`${prefix}/`),
    );
}

/**
 * Deterministic directional horizontal transition:
 * - Forward (lower in sidebar order): old exits left (-56px), new enters from right (+56px)
 * - Backward (higher in sidebar order): old exits right (+56px), new enters from left (-56px)
 * - Same-context / unordered routes: consistent forward default (-36px / +36px), never random.
 */
export function computePageTransitionDirection(fromPath = '', toPath = '') {
    const fromIdx = resolveRouteOrderIndex(fromPath);
    const toIdx = resolveRouteOrderIndex(toPath);

    if (fromIdx < 0 || toIdx < 0 || fromIdx === toIdx) {
        return {
            direction: 1,
            exitX: -36,
            enterX: 36,
            exitY: 0,
            enterY: 0,
            exitOpacity: PAGE_TRANSITION_OPACITY,
            enterOpacity: PAGE_TRANSITION_OPACITY,
            scale: PAGE_TRANSITION_SCALE,
        };
    }

    const direction = toIdx < fromIdx ? -1 : 1;
    const exitX = direction > 0 ? -PAGE_EXIT_OFFSET_PX : PAGE_EXIT_OFFSET_PX;
    const enterX = direction > 0 ? PAGE_ENTER_OFFSET_PX : -PAGE_ENTER_OFFSET_PX;

    return {
        direction,
        exitX,
        enterX,
        exitY: 0,
        enterY: 0,
        exitOpacity: PAGE_TRANSITION_OPACITY,
        enterOpacity: PAGE_TRANSITION_OPACITY,
        scale: PAGE_TRANSITION_SCALE,
    };
}

export function buildPageVariants(direction = 1) {
    const dir = direction < 0 ? -1 : 1;

    return {
        initial: {
            x: dir > 0 ? PAGE_ENTER_OFFSET_PX : -PAGE_ENTER_OFFSET_PX,
            y: 0,
            scale: PAGE_TRANSITION_SCALE,
            opacity: PAGE_TRANSITION_OPACITY,
        },
        animate: {
            x: 0,
            y: 0,
            scale: 1,
            opacity: 1,
        },
        exit: {
            x: dir > 0 ? -PAGE_EXIT_OFFSET_PX : PAGE_EXIT_OFFSET_PX,
            y: 0,
            scale: PAGE_TRANSITION_SCALE,
            opacity: PAGE_TRANSITION_OPACITY,
        },
    };
}

export function markSidebarTransition(storage = null, now = Date.now(), direction = 1) {
    if (!storage || typeof storage.setItem !== 'function') {
        return;
    }

    try {
        storage.setItem(SIDEBAR_TRANSITION_KEY, String(now));
        storage.setItem(SIDEBAR_TRANSITION_DIR_KEY, String(direction === -1 ? -1 : 1));
    } catch {
        // Ignore restricted storage errors
    }
}

export function readSidebarTransitionDir(storage = null) {
    if (!storage || typeof storage.getItem !== 'function') {
        return 1;
    }

    try {
        return storage.getItem(SIDEBAR_TRANSITION_DIR_KEY) === '-1' ? -1 : 1;
    } catch {
        return 1;
    }
}

export function clearSidebarTransitionFlag(storage = null) {
    if (!storage || typeof storage.removeItem !== 'function') {
        return;
    }

    try {
        storage.removeItem(SIDEBAR_TRANSITION_KEY);
        storage.removeItem(SIDEBAR_TRANSITION_DIR_KEY);
    } catch {
        // Ignore storage errors
    }
}

export function consumeSidebarTransitionFlag(storage = null, now = Date.now()) {
    if (!storage || typeof storage.getItem !== 'function') {
        return false;
    }

    try {
        const raw = storage.getItem(SIDEBAR_TRANSITION_KEY);
        storage.removeItem(SIDEBAR_TRANSITION_KEY);
        storage.removeItem(SIDEBAR_TRANSITION_DIR_KEY);
        if (!raw) {
            return false;
        }

        const timestamp = Number(raw);
        return Number.isFinite(timestamp) && now - timestamp >= 0 && now - timestamp < SIDEBAR_TRANSITION_MAX_AGE_MS;
    } catch {
        return false;
    }
}

export function shouldInterceptWorkspaceLink({
    href = '',
    currentUrl = '',
    button = 0,
    metaKey = false,
    ctrlKey = false,
    shiftKey = false,
    altKey = false,
    target = '',
    hasDownload = false,
    hasLivewireAction = false,
    noTransition = false,
} = {}) {
    if (
        !href ||
        button !== 0 ||
        metaKey ||
        ctrlKey ||
        shiftKey ||
        altKey ||
        hasDownload ||
        hasLivewireAction ||
        noTransition
    ) {
        return false;
    }

    if (target && target !== '_self') {
        return false;
    }

    const trimmed = href.trim();
    if (
        !trimmed ||
        trimmed.startsWith('#') ||
        trimmed.startsWith('mailto:') ||
        trimmed.startsWith('tel:') ||
        trimmed.startsWith('javascript:')
    ) {
        return false;
    }

    try {
        const base = currentUrl || 'http://sonex.local/';
        const currUrl = new URL(base);
        const nextUrl = new URL(trimmed, currUrl);

        if (nextUrl.origin !== currUrl.origin) {
            return false;
        }

        const nextPath = nextUrl.pathname.replace(/\/+$/, '') || '/';
        if (
            AUTH_PATHS.has(nextPath) ||
            nextPath === '/logout' ||
            nextPath.startsWith('/c/') ||
            nextPath.endsWith('/pdf') ||
            /\.(pdf|png|jpe?g|webp|zip|csv|docx?)$/i.test(nextPath)
        ) {
            return false;
        }

        if (nextUrl.pathname === currUrl.pathname && nextUrl.search === currUrl.search) {
            return false;
        }

        return true;
    } catch {
        return false;
    }
}

const PRESERVED_HTML_CLASSES = ['sonex-js', 'lenis', 'lenis-smooth'];
const PRESERVED_HTML_DATA_KEYS = ['threeBg', 'sidebarExpanded', 'solveSidebarCollapsed', 'avatarHasPos'];
const PRESERVED_HTML_CSS_VARS = ['--sonex-chat-right-width', '--sonex-avatar-left', '--sonex-avatar-top'];

/**
 * Captures runtime classes, data-* attributes, and CSS custom properties on <html>
 * before Livewire 4's `replaceHtmlAttributes(newHtml)` strips them during SPA swap.
 */
export function captureHtmlRuntimeState(docEl) {
    if (!docEl) {
        return null;
    }

    const classes = PRESERVED_HTML_CLASSES.filter((cls) => docEl.classList?.contains?.(cls));
    const dataset = {};
    for (const key of PRESERVED_HTML_DATA_KEYS) {
        if (docEl.dataset && docEl.dataset[key] !== undefined) {
            dataset[key] = docEl.dataset[key];
        }
    }
    const cssVars = {};
    if (typeof docEl.style?.getPropertyValue === 'function') {
        for (const prop of PRESERVED_HTML_CSS_VARS) {
            const val = docEl.style.getPropertyValue(prop);
            if (val) {
                cssVars[prop] = val;
            }
        }
    }

    return { classes, dataset, cssVars };
}

/**
 * Restores preserved <html> runtime state synchronously inside Livewire 4's `onSwap`
 * callback (right after `replaceHtmlAttributes` and `body.replaceWith`, BEFORE frame 0 paint)
 * so WebGL 3D background, Lenis height, sidebar width, avatar position, and pre-paint cloaks
 * NEVER blink or snap mid-transition.
 */
export function restoreHtmlRuntimeState(
    docEl,
    snapshot,
    { enterX = PAGE_ENTER_OFFSET_PX, sidebarPillPending = false, applyEnterCloak = true } = {},
) {
    if (!docEl) {
        return;
    }

    docEl.classList?.add?.('sonex-js');
    if (snapshot?.classes?.length) {
        for (const cls of snapshot.classes) {
            docEl.classList?.add?.(cls);
        }
    }

    if (snapshot?.dataset && docEl.dataset) {
        for (const [key, value] of Object.entries(snapshot.dataset)) {
            docEl.dataset[key] = value;
        }
    }

    if (snapshot?.cssVars && typeof docEl.style?.setProperty === 'function') {
        for (const [prop, value] of Object.entries(snapshot.cssVars)) {
            docEl.style.setProperty(prop, value);
        }
    }

    if (docEl.dataset) {
        delete docEl.dataset.dashboardReady;
        delete docEl.dataset.projectsReady;
        delete docEl.dataset.workspaceRefresh;

        if (sidebarPillPending) {
            docEl.dataset.sidebarPillPending = '1';
        }
        if (applyEnterCloak) {
            docEl.dataset.sidebarTransition = 'in';
            docEl.style?.setProperty?.('--sonex-page-enter-x', `${enterX}px`);
        }
    }
}

export function isSamePageWorkspaceLink({
    href = '',
    currentUrl = '',
    button = 0,
    metaKey = false,
    ctrlKey = false,
    shiftKey = false,
    altKey = false,
    target = '',
    hasDownload = false,
    hasLivewireAction = false,
} = {}) {
    if (
        !href ||
        button !== 0 ||
        metaKey ||
        ctrlKey ||
        shiftKey ||
        altKey ||
        hasDownload ||
        hasLivewireAction
    ) {
        return false;
    }

    if (target && target !== '_self') {
        return false;
    }

    const trimmed = href.trim();
    if (
        !trimmed ||
        trimmed.startsWith('#') ||
        trimmed.startsWith('mailto:') ||
        trimmed.startsWith('tel:') ||
        trimmed.startsWith('javascript:')
    ) {
        return false;
    }

    try {
        const base = currentUrl || 'http://sonex.local/';
        const currUrl = new URL(base);
        const nextUrl = new URL(trimmed, currUrl);

        if (nextUrl.origin !== currUrl.origin) {
            return false;
        }

        const currPath = currUrl.pathname.replace(/\/+$/, '') || '/';
        const nextPath = nextUrl.pathname.replace(/\/+$/, '') || '/';

        return nextPath === currPath && nextUrl.search === currUrl.search && !nextUrl.hash;
    } catch {
        return false;
    }
}

export function shouldInterceptSidebarLink(options = {}) {
    return shouldInterceptWorkspaceLink(options);
}

function restoreMainElement(main) {
    if (!main) {
        return;
    }
    gsap.killTweensOf(main);
    gsap.set(main, { clearProps: 'transform,opacity,visibility,willChange' });
    main.style.removeProperty('opacity');
    main.style.removeProperty('transform');
    main.style.removeProperty('will-change');
    if (typeof document !== 'undefined') {
        delete document.documentElement.dataset.sidebarTransition;
        delete document.documentElement.dataset.workspaceRefresh;
        document.documentElement.style.removeProperty('--sonex-page-enter-x');
    }
}

/**
 * Smooth, frame-0-committed refresh entrance for non-dashboard workspace pages.
 * Avoids compounded vertical travel when child sections/cards already glide via AOS/GSAP.
 */
function runRefreshEnter(main, { hasChildReveals = false } = {}) {
    if (!main || typeof document === 'undefined') {
        return () => {};
    }

    const docEl = document.documentElement;
    gsap.killTweensOf(main);

    const startY = hasChildReveals ? 0 : 12;
    gsap.set(main, {
        opacity: 0,
        y: startY,
        willChange: hasChildReveals ? 'opacity' : 'transform, opacity',
    });
    delete docEl.dataset.workspaceRefresh;

    let rafId = null;
    let tween = null;

    const startTween = () => {
        rafId = null;
        tween = gsap.to(main, {
            opacity: 1,
            y: 0,
            duration: hasChildReveals ? 0.34 : 0.44,
            ease: hasChildReveals ? 'power2.out' : 'power3.out',
            overwrite: 'auto',
            clearProps: 'transform,opacity,visibility,willChange',
        });
    };

    if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
        rafId = window.requestAnimationFrame(startTween);
    } else {
        startTween();
    }

    return () => {
        if (rafId !== null && typeof window !== 'undefined') {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (tween) {
            tween.kill();
            tween = null;
        }
    };
}

/**
 * Pure single-movement directional entrance (Enter -> Idle).
 * ZERO ghost clone, ZERO overlapping pages, ZERO scale distortion, ZERO blur.
 */
function runCleanEnter(main, { durationMs = PAGE_ENTER_MS, fromX = PAGE_ENTER_OFFSET_PX, fromY = 0, runId } = {}) {
    if (!main) {
        transitionController.complete(runId);
        return;
    }

    const docEl = document.documentElement;
    gsap.killTweensOf(main);

    // Apply initial transform before dropping pre-paint CSS class so there is zero frame flash
    gsap.set(main, {
        x: fromX,
        y: fromY,
        opacity: 0,
        force3D: true,
        willChange: 'transform, opacity',
    });
    delete docEl.dataset.sidebarTransition;
    delete docEl.dataset.workspaceRefresh;
    docEl.style.removeProperty('--sonex-page-enter-x');

    const enterSec = Math.min(durationMs, 400) / 1000;
    const tl = gsap.timeline({
        paused: true,
        onComplete: () => {
            gsap.set(main, { clearProps: 'transform,opacity,visibility,willChange' });
            if (!window.__sonexDashboardAnimating) {
                window.__sonexThreeBg?.resume?.();
            }
            transitionController.complete(runId);
        },
        onInterrupt: () => {
            if (!window.__sonexDashboardAnimating) {
                window.__sonexThreeBg?.resume?.();
            }
            transitionController.complete(runId);
        },
    });

    tl.to(main, {
        x: 0,
        y: 0,
        opacity: 1,
        force3D: true,
        duration: enterSec,
        ease: 'power3.out',
        overwrite: 'auto',
    });

    transitionController.setTimeline(tl);

    // During SPA navigation, `onSwap` already committed the initial cloaked state before paint ->
    // play immediately to avoid a 1-frame dead gap; reserve rAF deferral only for vertical welcome reveals.
    if (fromY !== 0 && typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
        window.requestAnimationFrame(() => {
            if (transitionController.getRunId() === runId) {
                tl.play(0);
            }
        });
    } else {
        tl.play(0);
    }
}

const prefetchedUrls = new Set();

function prefetchDocument(url) {
    if (typeof document === 'undefined' || !url || prefetchedUrls.has(url) || prefetchedUrls.size >= 24) {
        return;
    }
    if (typeof navigator !== 'undefined' && navigator.connection?.saveData) {
        return;
    }
    prefetchedUrls.add(url);
    const link = document.createElement('link');
    link.rel = 'prefetch';
    link.as = 'document';
    link.href = url;
    document.head?.appendChild(link);
}

function getWorkspaceAnchorFromEvent(event) {
    const link = event.target?.closest?.('a[href]');
    if (!link) {
        return null;
    }
    if (!link.closest('[data-sonex-sidebar], [data-sonex-header], [data-sonex-main], [data-solve-drawer]')) {
        return null;
    }
    if (link.closest('.sonex-ai-avatar, [data-sonex-welcome-screen]')) {
        return null;
    }
    return link;
}

function getWorkspaceLinkFromEvent(event) {
    const link = getWorkspaceAnchorFromEvent(event);
    if (!link) {
        return null;
    }
    const shouldIntercept = shouldInterceptWorkspaceLink({
        href: link.getAttribute('href') || '',
        currentUrl: window.location.href,
        button: event.button ?? 0,
        metaKey: Boolean(event.metaKey),
        ctrlKey: Boolean(event.ctrlKey),
        shiftKey: Boolean(event.shiftKey),
        altKey: Boolean(event.altKey),
        target: link.getAttribute('target') || '',
        hasDownload: link.hasAttribute('download'),
        hasLivewireAction:
            link.hasAttribute('wire:click') ||
            link.hasAttribute('wire:navigate') ||
            link.hasAttribute('wire:navigate.hover'),
        noTransition: link.hasAttribute('data-no-page-transition'),
    });
    return shouldIntercept ? link : null;
}

function bindPageShowRecovery() {
    if (pageShowListenerBound || typeof window === 'undefined') {
        return;
    }

    pageShowListenerBound = true;
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }
        hideRouteSkeleton();
        transitionController.reset();
        clearSidebarTransitionFlag(getSessionStorage());
        const main = document.querySelector('[data-sonex-main]');
        restoreMainElement(main);
        document.documentElement.dataset.dashboardReady = 'true';
        document.documentElement.dataset.projectsReady = 'true';
    });
}

export function resolveRouteSkeletonVariant(urlOrPath) {
    const pathname = extractPathname(urlOrPath);
    if (!pathname || pathname === '/' || pathname === '/dashboard') {
        return 'dashboard';
    }
    if (pathname === '/projects') {
        return 'projects';
    }
    if (pathname === '/chat' || pathname.startsWith('/chat/')) {
        return 'chat';
    }
    if (pathname === '/assistant' || pathname.startsWith('/assistant/')) {
        return 'assistant';
    }
    if (pathname === '/approvals' || pathname.startsWith('/approvals/')) {
        return 'approvals';
    }
    return 'generic';
}

function hideRouteSkeleton() {
    if (routeSkeletonTimer !== null && typeof window !== 'undefined') {
        window.clearTimeout(routeSkeletonTimer);
        routeSkeletonTimer = null;
    }
    if (routeSkeletonTween) {
        try {
            routeSkeletonTween.kill();
        } catch {
            // Ignore already-killed tween
        }
        routeSkeletonTween = null;
    }
    if (typeof document === 'undefined') {
        return;
    }
    const overlay = document.querySelector('[data-route-skeleton]');
    if (!overlay) {
        return;
    }
    gsap.killTweensOf(overlay);
    overlay.style.display = 'none';
    overlay.style.opacity = '0';
    overlay.style.removeProperty('transform');
    overlay.style.removeProperty('will-change');
    overlay.setAttribute('aria-hidden', 'true');
}

function showRouteSkeleton(targetUrl) {
    if (typeof document === 'undefined') {
        return;
    }
    const overlay = document.querySelector('[data-route-skeleton]');
    if (!overlay) {
        return;
    }

    const variant = resolveRouteSkeletonVariant(targetUrl);
    const panels = overlay.querySelectorAll('[data-skeleton-variant]');
    let matched = false;
    panels.forEach((panel) => {
        const isMatch = panel.getAttribute('data-skeleton-variant') === variant;
        panel.classList.toggle('hidden', !isMatch);
        if (isMatch) {
            matched = true;
        }
    });
    if (!matched) {
        overlay.querySelector('[data-skeleton-variant="generic"]')?.classList.remove('hidden');
    }

    overlay.style.display = 'block';
    overlay.setAttribute('aria-hidden', 'false');

    const reducedMotion =
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    gsap.killTweensOf(overlay);
    if (reducedMotion) {
        overlay.style.opacity = '1';
        return;
    }

    routeSkeletonTween = gsap.fromTo(
        overlay,
        { opacity: 0, y: 8 },
        {
            opacity: 1,
            y: 0,
            duration: 0.22,
            ease: 'power2.out',
            force3D: true,
            clearProps: 'transform,willChange',
        },
    );
}

function scheduleRouteSkeleton(targetUrl, runId) {
    hideRouteSkeleton();
    if (typeof window === 'undefined') {
        return;
    }
    routeSkeletonTimer = window.setTimeout(() => {
        routeSkeletonTimer = null;
        if (transitionController.getRunId() !== runId || transitionController.getState() !== 'exiting') {
            return;
        }
        showRouteSkeleton(targetUrl);
    }, ROUTE_SKELETON_DELAY_MS);
}

function performSpaOrFullNavigate(targetUrl) {
    if (typeof window === 'undefined') {
        return false;
    }
    try {
        if (typeof window.Alpine?.navigate === 'function') {
            window.Alpine.navigate(targetUrl);
            return true;
        }
        if (typeof window.Livewire?.navigate === 'function') {
            window.Livewire.navigate(targetUrl);
            return true;
        }
    } catch {
        // Safe fallback to full navigation if SPA router throws
    }
    window.location.assign(targetUrl);
    return false;
}

function bindSidebarPageTransitions() {
    if (sidebarNavListenerBound || typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    sidebarNavListenerBound = true;

    if (!navigatingListenerBound) {
        navigatingListenerBound = true;
        document.addEventListener('livewire:navigating', (event) => {
            // HTML response has arrived — cancel/hide route skeleton BEFORE Livewire snapshots outgoing DOM for history
            hideRouteSkeleton();

            const docEl = document.documentElement;
            const htmlSnapshot = captureHtmlRuntimeState(docEl);
            const reducedMotion =
                typeof window.matchMedia === 'function' &&
                window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            let freshPillMove = null;
            try {
                const rawPill = getSessionStorage()?.getItem('sonex_sidebar_pill_move');
                if (rawPill) {
                    const parsed = JSON.parse(rawPill);
                    if (typeof parsed?.startedAt === 'number' && Date.now() - parsed.startedAt < 1600) {
                        freshPillMove = parsed;
                    }
                }
            } catch {
                freshPillMove = null;
            }
            const hasFreshPillMove = Boolean(freshPillMove);

            if (reducedMotion) {
                transitionController.reset();
                event?.detail?.onSwap?.(() => {
                    restoreHtmlRuntimeState(docEl, htmlSnapshot, {
                        sidebarPillPending: false,
                        applyEnterCloak: false,
                    });
                });
                return;
            }

            // Browser Back/Forward without click interception: set deterministic reverse direction
            if (transitionController.getState() === 'idle') {
                transitionController.beginExit({
                    direction: -1,
                    exitX: PAGE_EXIT_OFFSET_PX,
                    enterX: -PAGE_ENTER_OFFSET_PX,
                    timestamp: Date.now(),
                });
            }

            const pending = transitionController.getPendingMeta();
            const enterX = pending?.enterX ?? PAGE_ENTER_OFFSET_PX;

            // Pause WebGL across the swap + entrance glide (~380ms) so GPU stays 100% dedicated to 60fps DOM slide
            window.__sonexThreeBg?.pauseFor?.(380);

            // Livewire 4 `replaceHtmlAttributes(newHtml)` strips runtime attributes/classes from <html> during swap.
            // Re-apply them synchronously inside `onSwap` (AFTER replaceHtmlAttributes & body.replaceWith, BEFORE paint)
            // so 3D canvas, Lenis, expanded sidebar, avatar coords, and <main> cloak NEVER blink mid-transition.
            const applyPostSwapState = () => {
                restoreHtmlRuntimeState(docEl, htmlSnapshot, {
                    enterX,
                    sidebarPillPending: hasFreshPillMove,
                    applyEnterCloak: true,
                });

                // Pre-position the new sidebar's sliding active pill synchronously BEFORE first paint
                // Read storage inside onSwap (after all livewire:navigating listeners incl. captureBeforeSwap have run)
                // so the black pill NEVER vanishes for 1 frame and destination text stays dark until pill arrives.
                let latestPillMove = freshPillMove;
                try {
                    const latestRaw = getSessionStorage()?.getItem('sonex_sidebar_pill_move');
                    if (latestRaw) {
                        const parsedLatest = JSON.parse(latestRaw);
                        if (typeof parsedLatest?.startedAt === 'number' && Date.now() - parsedLatest.startedAt < 1600) {
                            latestPillMove = parsedLatest;
                        }
                    }
                } catch {
                    // Fallback to snapshot captured earlier
                }

                if (latestPillMove) {
                    const nextNav = document.querySelector('[data-sidebar-nav]');
                    const nextPill = nextNav?.querySelector('[data-sidebar-active-pill]');
                    // Only pre-position when sidebar was NOT preserved via @persist (e.g. fresh nav without pillReady)
                    if (nextNav && nextPill && nextNav.dataset.pillReady !== 'true') {
                        const resumeY =
                            typeof latestPillMove.currentY === 'number' && Number.isFinite(latestPillMove.currentY)
                                ? latestPillMove.currentY
                                : typeof latestPillMove.fromY === 'number' && Number.isFinite(latestPillMove.fromY)
                                  ? latestPillMove.fromY
                                  : null;
                        if (resumeY !== null) {
                            const measuredHeight =
                                nextNav.querySelector('a[data-sidebar-nav-item]')?.offsetHeight || 44;
                            nextPill.style.opacity = '1';
                            nextPill.style.visibility = 'visible';
                            nextPill.style.height = `${measuredHeight}px`;
                            nextPill.style.transform = `translate3d(0px, ${resumeY}px, 0px)`;
                        }
                    }
                }

                const nextMain = document.querySelector('[data-sonex-main]');
                if (nextMain) {
                    const hasOwnChoreography = Boolean(
                        nextMain.querySelector('[data-sonex-dashboard], [data-sonex-projects]'),
                    );
                    const shiftX = hasOwnChoreography ? Math.sign(enterX || 1) * 20 : enterX;
                    nextMain.style.opacity = '0';
                    nextMain.style.transform = `translate3d(${shiftX}px, 0, 0)`;
                }
            };

            if (typeof event?.detail?.onSwap === 'function') {
                event.detail.onSwap(applyPostSwapState);
            } else {
                applyPostSwapState();
            }
        });
    }

    const onPrefetchHint = (event) => {
        const link = getWorkspaceLinkFromEvent(event);
        if (link?.href) {
            prefetchDocument(link.href);
        }
    };
    document.addEventListener('pointerenter', onPrefetchHint, true);
    document.addEventListener('focusin', onPrefetchHint, true);

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        // Prevent full browser restart/reload when clicking the active page link (e.g. clicking Dashboard while already on /dashboard)
        const rawAnchor = getWorkspaceAnchorFromEvent(event);
        if (
            rawAnchor &&
            isSamePageWorkspaceLink({
                href: rawAnchor.getAttribute('href') || '',
                currentUrl: window.location.href,
                button: event.button ?? 0,
                metaKey: Boolean(event.metaKey),
                ctrlKey: Boolean(event.ctrlKey),
                shiftKey: Boolean(event.shiftKey),
                altKey: Boolean(event.altKey),
                target: rawAnchor.getAttribute('target') || '',
                hasDownload: rawAnchor.hasAttribute('download'),
                hasLivewireAction:
                    rawAnchor.hasAttribute('wire:click') ||
                    rawAnchor.hasAttribute('wire:navigate') ||
                    rawAnchor.hasAttribute('wire:navigate.hover'),
            })
        ) {
            event.preventDefault();
            if (window.scrollY > 24) {
                if (typeof window.__sonexScrollExperience?.scrollToTop === 'function') {
                    window.__sonexScrollExperience.scrollToTop();
                } else {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }
            return;
        }

        const link = getWorkspaceLinkFromEvent(event);
        if (!link) {
            return;
        }

        const targetUrl = link.href;
        const reducedMotion =
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reducedMotion) {
            transitionController.reset();
            clearSidebarTransitionFlag(getSessionStorage());
            return;
        }

        const main = document.querySelector('[data-sonex-main]');
        if (!main) {
            return;
        }

        event.preventDefault();

        // Start network prefetch at t = 0ms while Exit glides cleanly
        prefetchDocument(targetUrl);

        const startedAt = Date.now();
        const move = computePageTransitionDirection(window.location.pathname, targetUrl);
        const runId = transitionController.beginExit({
            direction: move.direction,
            exitX: move.exitX,
            enterX: move.enterX,
            timestamp: startedAt,
        });
        markSidebarTransition(getSessionStorage(), startedAt, move.direction);

        // Fast, crisp Exit fade-out BEFORE Alpine.navigate swaps <body> (zero mid-flight hard cut, low latency)
        gsap.killTweensOf(main);
        gsap.set(main, { willChange: 'transform, opacity', force3D: true });
        const exitShiftX = Math.sign(move.exitX || -1) * 24;
        const headerTitle = document.querySelector('[data-sonex-header] h1');
        const exitTl = gsap.timeline();
        exitTl.to(
            main,
            {
                x: exitShiftX,
                opacity: 0,
                force3D: true,
                duration: 0.09,
                ease: 'power2.out',
                overwrite: 'auto',
            },
            0,
        );
        if (headerTitle) {
            exitTl.to(
                headerTitle,
                {
                    x: Math.sign(move.exitX || -1) * 8,
                    opacity: 0,
                    duration: 0.08,
                    ease: 'power2.out',
                    overwrite: 'auto',
                },
                0,
            );
        }
        transitionController.setTimeline(exitTl);

        // Trigger SPA swap at ~70ms when exit is >85% faded, and measure the 220ms slow-network skeleton threshold from fetch start
        const handoffId = window.setTimeout(() => {
            if (transitionController.getRunId() !== runId) {
                return;
            }
            scheduleRouteSkeleton(targetUrl, runId);
            performSpaOrFullNavigate(targetUrl);
        }, 70);
        transitionController.setHandoffTimer(handoffId);

        // Failsafe recovery if navigation is aborted or network fails
        const failsafeId = window.setTimeout(() => {
            if (transitionController.getRunId() === runId && transitionController.getState() === 'exiting') {
                hideRouteSkeleton();
                window.__sonexThreeBg?.resume?.();
                transitionController.reset();
                restoreMainElement(main);
            }
        }, 8000);
        transitionController.setFailsafeTimer(failsafeId);
    });
}

function dispatchAvatarPrepareWelcome({ reducedMotion = false } = {}) {
    if (typeof window === 'undefined') {
        return;
    }

    window.dispatchEvent(
        new CustomEvent('sonex:avatar-prepare-welcome', {
            detail: { reducedMotion },
        }),
    );
}

function dispatchAvatarWelcome({ greeting = DEFAULT_WELCOME_GREETING, reducedMotion = false } = {}) {
    if (typeof window === 'undefined') {
        return;
    }

    window.dispatchEvent(
        new CustomEvent('sonex:avatar-welcome', {
            detail: { greeting, reducedMotion },
        }),
    );
}

function isDenseRealtimePage(main) {
    if (!main) {
        return false;
    }

    const path = extractPathname(window.location?.pathname || '');
    return path.startsWith('/chat') || path.startsWith('/assistant');
}

function animateHeaderTitle({ header, direction = 1 }) {
    const headerTitle = header?.querySelector('h1');
    if (headerTitle) {
        gsap.fromTo(
            headerTitle,
            { opacity: 0.72, x: direction === -1 ? -6 : 6 },
            {
                opacity: 1,
                x: 0,
                duration: 0.22,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
            },
        );
    }
}

function finishWelcomeOverlay(overlay) {
    if (welcomeSafetyTimer) {
        window.clearTimeout(welcomeSafetyTimer);
        welcomeSafetyTimer = null;
    }
    if (welcomeTimeline) {
        welcomeTimeline.kill();
        welcomeTimeline = null;
    }
    if (typeof document !== 'undefined') {
        delete document.documentElement.dataset.welcomeScreen;
    }
    if (overlay) {
        overlay.setAttribute('aria-hidden', 'true');
        overlay.style.removeProperty('opacity');
        overlay.style.removeProperty('transform');
        overlay.style.removeProperty('will-change');
    }
}

function playWelcomeScreenSequence({
    overlay,
    main,
    header,
    sidebar,
    hasDashboard,
    denseRealtime,
    isDesktop,
    reduceMotion,
}) {
    if (!overlay) {
        if (typeof document !== 'undefined') {
            delete document.documentElement.dataset.welcomeScreen;
        }
        dispatchAvatarWelcome({ reducedMotion });
        return;
    }

    document.documentElement.dataset.welcomeScreen = 'active';
    overlay.setAttribute('aria-hidden', 'false');

    const revealWorkspace = ({ withMotion, triggerAvatar = false }) => {
        if (!withMotion) {
            if (triggerAvatar) {
                welcomeEventTimer = window.setTimeout(() => {
                    welcomeEventTimer = null;
                    dispatchAvatarWelcome({ reducedMotion: true });
                }, 120);
            }
            return;
        }

        if (main) {
            const { runId } = transitionController.beginEnter();
            runCleanEnter(main, {
                durationMs: WELCOME_EXIT_MS,
                fromX: 0,
                fromY: 18,
                runId,
            });
        }

        const shellTargets = [];
        if (sidebar && isDesktop) {
            shellTargets.push(sidebar);
        }
        if (header) {
            shellTargets.push(header);
        }
        if (shellTargets.length > 0) {
            gsap.fromTo(
                shellTargets,
                { autoAlpha: 0, y: -6 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.52,
                    stagger: 0.06,
                    ease: 'power3.out',
                    clearProps: 'transform,opacity,visibility',
                },
            );
        }

        if (!hasDashboard && !denseRealtime && main) {
            window.__sonexScrollExperience?.refresh?.();
        }

        if (triggerAvatar) {
            welcomeEventTimer = window.setTimeout(() => {
                welcomeEventTimer = null;
                dispatchAvatarWelcome({ reducedMotion: false });
            }, 320);
        }
    };

    if (reduceMotion) {
        dispatchAvatarPrepareWelcome({ reducedMotion: true });
        welcomeSafetyTimer = window.setTimeout(() => {
            finishWelcomeOverlay(overlay);
            revealWorkspace({ withMotion: false, triggerAvatar: true });
        }, 1600);
        return;
    }

    dispatchAvatarPrepareWelcome({ reducedMotion: false });

    const card = overlay.querySelector('[data-welcome-card]');
    const decos = overlay.querySelectorAll('[data-welcome-deco]');
    const brand = overlay.querySelector('[data-welcome-brand]');
    const brandIcon = overlay.querySelector('.sonex-welcome-brand-icon');
    const heading = overlay.querySelector('[data-welcome-heading]');
    const nameWrap = overlay.querySelector('[data-welcome-name]');
    const subtitle = overlay.querySelector('[data-welcome-subtitle]');
    const progress = overlay.querySelector('[data-welcome-progress]');

    welcomeSafetyTimer = window.setTimeout(() => {
        finishWelcomeOverlay(overlay);
        revealWorkspace({ withMotion: false, triggerAvatar: true });
    }, WELCOME_HOLD_MS + WELCOME_EXIT_MS + 1600);

    const tl = gsap.timeline();
    welcomeTimeline = tl;

    const enterSec = WELCOME_ENTER_MS / 1000;

    if (decos.length > 0) {
        tl.fromTo(
            decos,
            { autoAlpha: 0, scale: 0.72, y: 18 },
            {
                autoAlpha: 1,
                scale: 1,
                y: 0,
                duration: enterSec * 0.78,
                stagger: { amount: 0.36, from: 'random' },
                ease: 'power3.out',
                clearProps: 'transform',
            },
            0.04,
        );
    }

    if (card) {
        tl.fromTo(
            card,
            { autoAlpha: 0, y: 26, scale: 0.95 },
            {
                autoAlpha: 1,
                y: 0,
                scale: 1,
                duration: enterSec,
                ease: 'power3.out',
            },
            0,
        );
    }

    if (brand) {
        tl.fromTo(
            brand,
            { autoAlpha: 0, y: 12, scale: 0.94 },
            {
                autoAlpha: 1,
                y: 0,
                scale: 1,
                duration: 0.56,
                ease: 'power3.out',
            },
            0.14,
        );
    }

    if (brandIcon) {
        tl.fromTo(
            brandIcon,
            { scale: 0.7, rotation: -18 },
            {
                scale: 1,
                rotation: -7,
                duration: 0.62,
                ease: 'back.out(1.65)',
            },
            0.14,
        );
    }

    if (heading) {
        tl.fromTo(
            heading,
            { autoAlpha: 0, y: 22, scale: 0.96 },
            {
                autoAlpha: 1,
                y: 0,
                scale: 1,
                duration: 0.62,
                ease: 'power3.out',
            },
            0.26,
        );
    }

    if (nameWrap) {
        tl.fromTo(
            nameWrap,
            { autoAlpha: 0, y: 24, scale: 0.92 },
            {
                autoAlpha: 1,
                y: 0,
                scale: 1,
                duration: 0.68,
                ease: 'back.out(1.4)',
            },
            0.4,
        );
    }

    if (subtitle) {
        tl.fromTo(
            subtitle,
            { autoAlpha: 0, y: 14 },
            {
                autoAlpha: 1,
                y: 0,
                duration: 0.56,
                ease: 'power3.out',
            },
            0.54,
        );
    }

    if (progress) {
        tl.fromTo(
            progress,
            { scaleX: 0 },
            {
                scaleX: 1,
                duration: (WELCOME_HOLD_MS - 300) / 1000,
                ease: 'power2.inOut',
            },
            0.22,
        );
    }

    let exitStarted = false;
    let avatarTriggered = false;
    const triggerAvatarAfterWelcome = () => {
        if (avatarTriggered) {
            return;
        }
        avatarTriggered = true;
        welcomeEventTimer = window.setTimeout(() => {
            welcomeEventTimer = null;
            dispatchAvatarWelcome({ reducedMotion: false });
        }, 120);
    };

    const startExit = () => {
        if (exitStarted) {
            return;
        }
        exitStarted = true;

        revealWorkspace({ withMotion: true, triggerAvatar: false });

        const exitTl = gsap.timeline({
            onComplete: () => {
                finishWelcomeOverlay(overlay);
                triggerAvatarAfterWelcome();
            },
        });

        if (card) {
            exitTl.to(
                card,
                {
                    y: -20,
                    scale: 0.96,
                    duration: WELCOME_EXIT_MS / 1000,
                    ease: 'power3.inOut',
                },
                0,
            );
        }

        exitTl.to(
            overlay,
            {
                autoAlpha: 0,
                scale: 1.03,
                duration: WELCOME_EXIT_MS / 1000,
                ease: 'power3.inOut',
            },
            0,
        );
    };

    tl.call(startExit, [], WELCOME_HOLD_MS / 1000);
}

export function cleanupWorkspaceMotion() {
    hideRouteSkeleton();
    if (welcomeEventTimer) {
        window.clearTimeout(welcomeEventTimer);
        welcomeEventTimer = null;
    }
    if (welcomeSafetyTimer) {
        window.clearTimeout(welcomeSafetyTimer);
        welcomeSafetyTimer = null;
    }
    if (welcomeTimeline) {
        welcomeTimeline.kill();
        welcomeTimeline = null;
    }
    if (activeMatchMedia) {
        activeMatchMedia.revert();
        activeMatchMedia = null;
    }
}

export function initWorkspaceMotion() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    window.__sonexWorkspaceReady = true;
    try {
        window.Alpine?.navigate?.disableProgressBar?.();
    } catch {
        // Ignore if Alpine.navigate is unavailable
    }

    bindLogoutReset();
    bindSidebarPageTransitions();
    bindPageShowRecovery();

    const main = document.querySelector('[data-sonex-main]');
    if (!main) {
        return;
    }

    cleanupWorkspaceMotion();

    const header = document.querySelector('[data-sonex-header]');
    const sidebar = document.querySelector('[data-sonex-sidebar]');
    const welcomeOverlay = document.querySelector('[data-sonex-welcome-screen]');
    const hasDashboard = Boolean(main.querySelector('[data-sonex-dashboard]'));
    const hasProjects = Boolean(main.querySelector('[data-sonex-projects]'));
    const denseRealtime = isDenseRealtimePage(main);

    const storage = getSessionStorage();
    const pendingMeta = transitionController.getPendingMeta();
    const freshSpa =
        pendingMeta && Date.now() - pendingMeta.timestamp < SIDEBAR_TRANSITION_MAX_AGE_MS ? pendingMeta : null;

    const transitionDir = freshSpa ? freshSpa.direction : readSidebarTransitionDir(storage);
    const prePaintX = document.documentElement.style.getPropertyValue('--sonex-page-enter-x');
    const resolvedEnterX = freshSpa
        ? freshSpa.enterX
        : prePaintX
          ? parseInt(prePaintX, 10) || PAGE_ENTER_OFFSET_PX
          : transitionDir === -1
            ? -PAGE_ENTER_OFFSET_PX
            : PAGE_ENTER_OFFSET_PX;

    const consumedStorageFlag = consumeSidebarTransitionFlag(storage);
    const isSidebarTransition =
        Boolean(freshSpa) ||
        consumedStorageFlag ||
        document.documentElement.dataset.sidebarTransition === 'in';

    const isWelcome =
        shouldPlayWelcome({
            referrer: document.referrer,
            storage,
        }) || document.documentElement.dataset.welcomeScreen === 'active';

    if (isWelcome) {
        markWelcomePlayed(storage);
    }

    activeMatchMedia = gsap.matchMedia();

    activeMatchMedia.add(
        {
            reduceMotion: '(prefers-reduced-motion: reduce)',
            allowMotion: '(prefers-reduced-motion: no-preference)',
            isDesktop: '(min-width: 1024px)',
        },
        (context) => {
            const { reduceMotion, isDesktop } = context.conditions;

            if (reduceMotion) {
                transitionController.reset();
                restoreMainElement(main);
                if (isWelcome) {
                    playWelcomeScreenSequence({
                        overlay: welcomeOverlay,
                        main,
                        header,
                        sidebar,
                        hasDashboard,
                        denseRealtime,
                        isDesktop,
                        reduceMotion: true,
                    });
                } else {
                    delete document.documentElement.dataset.welcomeScreen;
                }
                return;
            }

            if (isWelcome) {
                transitionController.reset();
                delete document.documentElement.dataset.sidebarTransition;
                delete document.documentElement.dataset.workspaceRefresh;
                document.documentElement.style.removeProperty('--sonex-page-enter-x');
                playWelcomeScreenSequence({
                    overlay: welcomeOverlay,
                    main,
                    header,
                    sidebar,
                    hasDashboard,
                    denseRealtime,
                    isDesktop,
                    reduceMotion: false,
                });
            } else if (isSidebarTransition) {
                delete document.documentElement.dataset.welcomeScreen;
                delete document.documentElement.dataset.workspaceRefresh;
                const { runId } = transitionController.beginEnter({
                    direction: transitionDir,
                    enterX: resolvedEnterX,
                });

                // Pages with their own coordinated GSAP card wave use a subtler horizontal cue
                // so container motion and child cascades blend into one fluid movement without wobble.
                const hasOwnChoreography = hasDashboard || hasProjects;
                const enterOffsetX = hasOwnChoreography
                    ? Math.sign(resolvedEnterX || transitionDir) * 20
                    : resolvedEnterX;

                // ONE clean directional horizontal slide (zero overlap, GPU-composited)
                runCleanEnter(main, {
                    durationMs: hasOwnChoreography ? 300 : 360,
                    fromX: enterOffsetX,
                    fromY: 0,
                    runId,
                });

                animateHeaderTitle({ header, direction: transitionDir });
            } else {
                transitionController.reset();
                delete document.documentElement.dataset.welcomeScreen;
                delete document.documentElement.dataset.sidebarTransition;
                document.documentElement.style.removeProperty('--sonex-page-enter-x');

                if (hasDashboard || hasProjects) {
                    delete document.documentElement.dataset.workspaceRefresh;
                } else {
                    const hasChildReveals = Boolean(main.querySelector('[data-aos], [data-gsap-card-group]'));
                    return runRefreshEnter(main, { hasChildReveals });
                }
            }
        },
        main,
    );
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWorkspaceMotion, { once: true });
    } else {
        initWorkspaceMotion();
    }

    document.addEventListener('livewire:navigated', initWorkspaceMotion);
}
