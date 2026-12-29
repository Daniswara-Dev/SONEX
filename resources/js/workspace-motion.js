import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { animate as motionAnimate, inView as motionInView, stagger as motionStagger } from 'motion';

gsap.registerPlugin(ScrollTrigger);

export const WELCOME_STORAGE_KEY = 'sonex_welcome_played';
export const DEFAULT_WELCOME_GREETING = 'Halo! Selamat datang kembali.';
export const SIDEBAR_TRANSITION_KEY = 'sonex_sidebar_transition';
export const SIDEBAR_TRANSITION_DIR_KEY = 'sonex_sidebar_transition_dir';
export const PAGE_TRANSITION_MODE = 'sync';
export const PAGE_TRANSITION_MS = 850;
export const PAGE_EXIT_MS = 850;
export const PAGE_ENTER_MS = 850;
export const PAGE_EXIT_OFFSET_PX = 60;
export const PAGE_ENTER_OFFSET_PX = 72;
export const PAGE_TRANSITION_OPACITY = 0.72;
export const PAGE_TRANSITION_SCALE = 0.985;
export const WELCOME_ENTER_MS = 800;
export const WELCOME_HOLD_MS = 3200;
export const WELCOME_EXIT_MS = 800;
export const PAGE_EASING_BEZIER = [0.22, 1, 0.36, 1];
export const PAGE_EASING_CSS = 'cubic-bezier(0.22, 1, 0.36, 1)';
const SIDEBAR_TRANSITION_MAX_AGE_MS = 10000;

const PAGE_ROUTE_ORDER = [
    '/dashboard',
    '/projects',
    '/projects/intake',
    '/approvals',
    '/chat',
    '/assistant',
    '/settings/rate-card',
];

const AUTH_PATHS = new Set(['/login', '/register']);

let activeMatchMedia = null;
let logoutListenerBound = false;
let sidebarNavListenerBound = false;
let viewTransitionListenersBound = false;
let pageShowListenerBound = false;
let welcomeEventTimer = null;
let welcomeSafetyTimer = null;
let welcomeTimeline = null;
let lastRevealHadViewTransition = false;
let activeMainAnimation = null;
let activeTransitionPhase = null;
let pendingNavTimer = null;
let navSequenceId = 0;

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

export function computePageTransitionDirection(fromPath = '', toPath = '') {
    const fromIdx = resolveRouteOrderIndex(fromPath);
    const toIdx = resolveRouteOrderIndex(toPath);
    if (fromIdx < 0 || toIdx < 0 || fromIdx === toIdx) {
        return {
            direction: 1,
            exitX: -40,
            enterX: 52,
            exitOpacity: PAGE_TRANSITION_OPACITY,
            enterOpacity: PAGE_TRANSITION_OPACITY,
            scale: PAGE_TRANSITION_SCALE,
        };
    }
    if (toIdx > fromIdx) {
        return {
            direction: 1,
            exitX: -PAGE_EXIT_OFFSET_PX,
            enterX: PAGE_ENTER_OFFSET_PX,
            exitOpacity: PAGE_TRANSITION_OPACITY,
            enterOpacity: PAGE_TRANSITION_OPACITY,
            scale: PAGE_TRANSITION_SCALE,
        };
    }
    return {
        direction: -1,
        exitX: PAGE_EXIT_OFFSET_PX,
        enterX: -PAGE_ENTER_OFFSET_PX,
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
            scale: PAGE_TRANSITION_SCALE,
            opacity: PAGE_TRANSITION_OPACITY,
        },
        animate: {
            x: 0,
            scale: 1,
            opacity: 1,
        },
        exit: {
            x: dir > 0 ? -PAGE_EXIT_OFFSET_PX : PAGE_EXIT_OFFSET_PX,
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
        storage.setItem(SIDEBAR_TRANSITION_DIR_KEY, direction === -1 ? '-1' : '1');
    } catch {
        // Ignore quota / privacy errors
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

export function consumeSidebarTransitionFlag(
    storage = null,
    now = Date.now(),
    maxAgeMs = SIDEBAR_TRANSITION_MAX_AGE_MS,
) {
    if (!storage || typeof storage.getItem !== 'function') {
        return false;
    }

    try {
        const raw = storage.getItem(SIDEBAR_TRANSITION_KEY);
        if (!raw) {
            return false;
        }
        clearSidebarTransitionFlag(storage);
        const timestamp = Number(raw);
        return Number.isFinite(timestamp) && timestamp > 0 && now - timestamp >= 0 && now - timestamp < maxAgeMs;
    } catch {
        return false;
    }
}

const NON_INTERCEPT_PATH_RE = /^\/(?:login|register|logout|c\/)/i;
const DOWNLOAD_PATH_RE = /(?:\/invoices\/[^/]+\/pdf|\/download|\.pdf(?:[?#]|$))/i;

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

    if (!href || typeof href !== 'string') {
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
        const nextUrl = new URL(trimmed, base);
        const currUrl = new URL(base);

        if (nextUrl.origin !== currUrl.origin) {
            return false;
        }

        if (NON_INTERCEPT_PATH_RE.test(nextUrl.pathname) || DOWNLOAD_PATH_RE.test(nextUrl.pathname)) {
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

export function shouldInterceptSidebarLink(options = {}) {
    return shouldInterceptWorkspaceLink(options);
}

function cancelActiveMainTransition() {
    if (pendingNavTimer) {
        window.clearTimeout(pendingNavTimer);
        pendingNavTimer = null;
    }
    if (activeMainAnimation) {
        stopActiveMotionAnim(activeMainAnimation);
        activeMainAnimation = null;
    }
    activeTransitionPhase = null;
}

function restoreMainElement(main) {
    if (!main) {
        return;
    }
    cancelActiveMainTransition();
    gsap.killTweensOf(main);
    gsap.set(main, { clearProps: 'transform,opacity,visibility' });
    main.style.removeProperty('opacity');
    main.style.removeProperty('transform');
    main.style.removeProperty('will-change');
    if (typeof document !== 'undefined') {
        delete document.documentElement.dataset.sidebarTransition;
    }
}

function stopActiveMotionAnim(anim) {
    if (!anim) {
        return;
    }
    try {
        if (typeof anim.stop === 'function') {
            anim.stop();
        } else if (typeof anim.cancel === 'function') {
            anim.cancel();
        }
    } catch {
        // Ignore already-finished animation errors
    }
}

function runMainExitAnimation(main, { exitX = -36, exitY = -6, exitScale = 0.986, endOpacity = 0.14 } = {}) {
    if (!main) {
        return Promise.resolve();
    }

    const computed = window.getComputedStyle(main);
    const startOpacity = Number(computed.opacity);
    const safeOpacity = Number.isFinite(startOpacity) ? startOpacity : 1;

    stopActiveMotionAnim(activeMainAnimation);
    activeMainAnimation = null;

    gsap.killTweensOf(main);
    if (typeof document !== 'undefined') {
        delete document.documentElement.dataset.sidebarTransition;
    }
    main.style.willChange = 'transform, opacity';

    const anim = motionAnimate(
        main,
        {
            opacity: [safeOpacity, endOpacity],
            x: [0, exitX],
            y: [0, exitY],
            scale: [1, exitScale],
        },
        {
            duration: PAGE_EXIT_MS / 1000,
            ease: PAGE_EASING_BEZIER,
        },
    );

    activeMainAnimation = anim;
    activeTransitionPhase = 'exit';

    return Promise.resolve(anim.finished)
        .catch(() => {})
        .finally(() => {
            if (activeMainAnimation === anim) {
                activeMainAnimation = null;
                activeTransitionPhase = null;
            }
        });
}

function runMainEntranceAnimation(
    main,
    { durationMs = PAGE_ENTER_MS, fromOpacity = 0, fromX = 46, fromY = 8, fromScale = 0.986 } = {},
) {
    if (!main) {
        return;
    }

    const docEl = document.documentElement;
    cancelActiveMainTransition();
    gsap.killTweensOf(main);

    main.style.willChange = 'transform, opacity';

    const anim = motionAnimate(
        main,
        {
            opacity: [fromOpacity, 1],
            x: [fromX, 0],
            y: [fromY, 0],
            scale: [fromScale, 1],
        },
        {
            duration: durationMs / 1000,
            ease: PAGE_EASING_BEZIER,
        },
    );

    activeMainAnimation = anim;
    activeTransitionPhase = 'enter';

    Promise.resolve(anim.finished)
        .catch(() => {})
        .finally(() => {
            if (activeMainAnimation === anim) {
                activeMainAnimation = null;
                activeTransitionPhase = null;
                delete docEl.dataset.sidebarTransition;
                docEl.style.removeProperty('--sonex-page-enter-x');
                main.style.removeProperty('opacity');
                main.style.removeProperty('transform');
                main.style.removeProperty('will-change');
            }
        });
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

function getWorkspaceLinkFromEvent(event) {
    const link = event.target?.closest?.('a[href]');
    if (!link) {
        return null;
    }
    if (!link.closest('[data-sonex-sidebar], [data-sonex-header], [data-sonex-main]')) {
        return null;
    }
    if (link.closest('.sonex-ai-avatar, [data-sonex-welcome-screen]')) {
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
        clearSidebarTransitionFlag(getSessionStorage());
        const main = document.querySelector('[data-sonex-main]');
        restoreMainElement(main);
        document.documentElement.dataset.dashboardReady = 'true';
    });
}

let pendingSpaTransition = null;
let navigatingListenerBound = false;
let activeOutgoingGhost = null;
let activeGhostAnim = null;

export function computeGhostContinuation(elapsedMs = 0, totalMs = PAGE_TRANSITION_MS, exitX = -PAGE_EXIT_OFFSET_PX) {
    const safeTotal = Math.max(200, Number(totalMs) || PAGE_TRANSITION_MS);
    const safeElapsed = Math.max(0, Number(elapsedMs) || 0);
    const ratio = Math.min(0.8, safeElapsed / safeTotal);
    // Approximate cubic-bezier(0.22, 1, 0.36, 1) ease-out progress so re-attached ghost never jumps backward
    const eased = 1 - Math.pow(1 - ratio, 2.6);
    const remainingSec = Math.max(0.28, (safeTotal - safeElapsed) / 1000);
    return {
        remainingSec,
        startX: Number((exitX * eased).toFixed(2)),
        startOpacity: Number((1 - eased * 0.65).toFixed(3)),
        startScale: Number((1 - (1 - PAGE_TRANSITION_SCALE) * eased).toFixed(4)),
    };
}

function stripGhostInteractivity(root) {
    const stripNode = (el) => {
        if (!el || !el.attributes) {
            return;
        }
        const toRemove = [];
        for (const attr of Array.from(el.attributes)) {
            const name = attr.name.toLowerCase();
            if (
                name === 'id' ||
                name === 'name' ||
                name === 'tabindex' ||
                name === 'autofocus' ||
                name.startsWith('wire:') ||
                name.startsWith('x-') ||
                name.startsWith('@') ||
                name.startsWith(':') ||
                name.startsWith('data-sonex-') ||
                name.startsWith('data-gsap-') ||
                name.startsWith('data-motion-')
            ) {
                toRemove.push(attr.name);
            }
        }
        toRemove.forEach((name) => el.removeAttribute(name));
        if (el.tagName === 'VIDEO' || el.tagName === 'AUDIO') {
            el.removeAttribute('autoplay');
        }
    };

    stripNode(root);
    root.querySelectorAll?.('*').forEach(stripNode);
}

function cleanupOutgoingGhost() {
    if (activeGhostAnim) {
        stopActiveMotionAnim(activeGhostAnim);
        activeGhostAnim = null;
    }
    if (activeOutgoingGhost) {
        activeOutgoingGhost.el?.remove?.();
        activeOutgoingGhost = null;
    }
}

function createOutgoingGhost(main, { exitX, startedAt }) {
    cleanupOutgoingGhost();
    if (!main || typeof document === 'undefined' || !document.body) {
        return null;
    }

    const rect = main.getBoundingClientRect();
    const header = document.querySelector('[data-sonex-header]');
    const headerBottom = header ? Math.max(0, header.getBoundingClientRect().bottom) : 0;
    const clone = main.cloneNode(true);
    stripGhostInteractivity(clone);

    const wrapper = document.createElement('div');
    wrapper.setAttribute('data-sonex-ghost', 'true');
    wrapper.setAttribute('aria-hidden', 'true');
    wrapper.style.position = 'fixed';
    wrapper.style.left = `${Math.round(rect.left)}px`;
    wrapper.style.top = `${Math.round(rect.top)}px`;
    wrapper.style.width = `${Math.round(rect.width)}px`;
    wrapper.style.height = `${Math.round(Math.max(rect.height, window.innerHeight - rect.top))}px`;
    wrapper.style.pointerEvents = 'none';
    wrapper.style.zIndex = '15';
    wrapper.style.overflow = 'hidden';
    wrapper.style.willChange = 'transform, opacity';
    if (headerBottom > rect.top) {
        wrapper.style.clipPath = `inset(${Math.round(headerBottom - rect.top)}px 0 0 0)`;
    }

    clone.style.margin = '0';
    clone.style.width = '100%';
    clone.style.pointerEvents = 'none';
    wrapper.appendChild(clone);
    document.body.appendChild(wrapper);

    activeOutgoingGhost = { el: wrapper, exitX, startedAt };
    activeGhostAnim = motionAnimate(
        wrapper,
        {
            x: [0, exitX],
            scale: [1, PAGE_TRANSITION_SCALE],
            opacity: [1, 0],
        },
        {
            duration: PAGE_EXIT_MS / 1000,
            ease: PAGE_EASING_BEZIER,
        },
    );

    return activeOutgoingGhost;
}

function continueOutgoingGhost() {
    if (!activeOutgoingGhost?.el || typeof document === 'undefined' || !document.body) {
        return;
    }

    const { el, exitX, startedAt } = activeOutgoingGhost;
    if (!el.isConnected) {
        document.body.appendChild(el);
    }

    const cont = computeGhostContinuation(Date.now() - startedAt, PAGE_EXIT_MS, exitX);
    stopActiveMotionAnim(activeGhostAnim);

    const anim = motionAnimate(
        el,
        {
            x: [cont.startX, exitX],
            scale: [cont.startScale, PAGE_TRANSITION_SCALE],
            opacity: [cont.startOpacity, 0],
        },
        {
            duration: cont.remainingSec,
            ease: PAGE_EASING_BEZIER,
        },
    );
    activeGhostAnim = anim;

    Promise.resolve(anim.finished)
        .catch(() => {})
        .finally(() => {
            if (activeGhostAnim === anim) {
                cleanupOutgoingGhost();
            }
        });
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
        document.addEventListener('livewire:navigating', () => {
            // Browser Back/Forward via Alpine.navigate without click handler: capture ghost + reverse slide immediately
            if (!pendingSpaTransition) {
                const main = document.querySelector('[data-sonex-main]');
                const startedAt = Date.now();
                pendingSpaTransition = {
                    direction: -1,
                    enterX: -56,
                    timestamp: startedAt,
                };
                if (main) {
                    createOutgoingGhost(main, { exitX: 52, startedAt });
                }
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

        const link = getWorkspaceLinkFromEvent(event);
        if (!link) {
            return;
        }

        const targetUrl = link.href;
        const reducedMotion =
            typeof window.matchMedia === 'function' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reducedMotion) {
            pendingSpaTransition = null;
            cleanupOutgoingGhost();
            clearSidebarTransitionFlag(getSessionStorage());
            return;
        }

        const main = document.querySelector('[data-sonex-main]');
        if (!main) {
            return;
        }

        event.preventDefault();
        cancelActiveMainTransition();

        const startedAt = Date.now();
        const move = computePageTransitionDirection(window.location.pathname, targetUrl);
        ++navSequenceId;

        pendingSpaTransition = {
            direction: move.direction,
            enterX: move.enterX,
            timestamp: startedAt,
        };
        markSidebarTransition(getSessionStorage(), startedAt, move.direction);

        // Quick tactile feedback on clicked nav icon (zero layout shift)
        const navIcon = link.querySelector('[data-sidebar-icon], svg');
        if (navIcon) {
            motionAnimate(navIcon, { scale: [1, 0.86, 1.12, 1] }, { duration: 0.34, ease: PAGE_EASING_BEZIER });
        }

        // Start outgoing ghost animation AND navigate IMMEDIATELY at t = 0ms (ZERO artificial delay!)
        createOutgoingGhost(main, { exitX: move.exitX, startedAt });
        performSpaOrFullNavigate(targetUrl);
    });
}

function bindViewTransitionHooks() {
    if (viewTransitionListenersBound || typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    viewTransitionListenersBound = true;
    // Cross-document @view-transition is disabled in app.css so Chromium root/shell snapshots
    // cannot collide with workspace-motion.js transitions. Keep state clean defensively.
    lastRevealHadViewTransition = false;
    delete document.documentElement.dataset.vtActive;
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

function isInViewport(el, ratio = 0.94) {
    if (typeof window === 'undefined' || !el) {
        return true;
    }

    const rect = el.getBoundingClientRect();
    return rect.top < window.innerHeight * ratio && rect.bottom > 0;
}

function isDenseRealtimePage(main) {
    if (!main) {
        return false;
    }

    const path = extractPathname(window.location?.pathname || '');
    return path.startsWith('/chat') || path.startsWith('/assistant');
}

function collectAnimatableCards(main) {
    if (!main) {
        return [];
    }

    return Array.from(main.querySelectorAll('.neo-card, .neo-card-sm, .neo-card-interactive')).filter((el) => {
        if (el.closest('[role="dialog"]')) {
            return false;
        }
        if (el.closest('.sonex-solve-panel')) {
            return false;
        }
        if (el.closest('[data-sonex-dashboard]')) {
            return false;
        }
        if (el.closest('[x-show]')) {
            return false;
        }
        if (el.hasAttribute('x-show') || el.hasAttribute('data-motion-reveal')) {
            return false;
        }
        const style = window.getComputedStyle(el);
        if (style.display === 'none' || style.visibility === 'hidden') {
            return false;
        }
        return true;
    });
}

function bindSpaceParallax(main, cleanups) {
    if (!main || typeof window.matchMedia !== 'function') {
        return;
    }

    if (!window.matchMedia('(pointer: fine)').matches) {
        return;
    }

    const items = Array.from(main.querySelectorAll('.sonex-space-item'));
    if (items.length === 0) {
        return;
    }

    const drivers = items.map((el, index) => {
        const depth = ((index % 3) + 1) * 3.2;
        const direction = index % 2 === 0 ? 1 : -1;
        return {
            el,
            depth,
            direction,
            xTo: gsap.quickTo(el, '--sonex-px', { duration: 0.9, ease: 'power3.out' }),
            yTo: gsap.quickTo(el, '--sonex-py', { duration: 0.9, ease: 'power3.out' }),
        };
    });

    const onPointerMove = (event) => {
        const vw = window.innerWidth || 1;
        const vh = window.innerHeight || 1;
        const nx = (event.clientX / vw - 0.5) * 2;
        const ny = (event.clientY / vh - 0.5) * 2;

        drivers.forEach(({ depth, direction, xTo, yTo }) => {
            xTo(`${(nx * depth * direction).toFixed(2)}px`);
            yTo(`${(ny * depth * direction * 0.75).toFixed(2)}px`);
        });
    };

    const onPointerLeave = () => {
        drivers.forEach(({ xTo, yTo }) => {
            xTo('0px');
            yTo('0px');
        });
    };

    window.addEventListener('pointermove', onPointerMove, { passive: true });
    document.addEventListener('pointerleave', onPointerLeave, { passive: true });

    cleanups.push(() => {
        window.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('pointerleave', onPointerLeave);
        items.forEach((el) => {
            el.style.removeProperty('--sonex-px');
            el.style.removeProperty('--sonex-py');
        });
    });
}

function animatePageCards(main, { isWelcome = false, startDelay = 0.08, fromX = 0 } = {}) {
    const cards = collectAnimatableCards(main);
    if (cards.length === 0) {
        return;
    }

    const inViewCards = [];
    const belowFoldCards = [];

    cards.forEach((card) => {
        card.dataset.motionRevealHandled = '1';
        const rect = card.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.96) {
            if (rect.bottom > 0) {
                inViewCards.push(card);
            }
        } else {
            belowFoldCards.push(card);
        }
    });

    if (inViewCards.length > 0) {
        const shiftX = fromX ? Math.sign(fromX) * 18 : 0;
        motionAnimate(
            inViewCards,
            {
                x: [shiftX, 0],
                y: [isWelcome ? 24 : 18, 0],
                scale: [isWelcome ? 0.974 : 0.982, 1],
            },
            {
                duration: isWelcome ? 0.66 : 0.56,
                delay: motionStagger(0.055, { startDelay }),
                ease: PAGE_EASING_BEZIER,
            },
        ).finished?.finally?.(() => {
            inViewCards.forEach((el) => el.style.removeProperty('transform'));
        });
    }

    if (belowFoldCards.length > 0) {
        belowFoldCards.forEach((el) => {
            el.style.opacity = '0';
            el.style.transform = 'translate3d(0, 24px, 0) scale(0.978)';
        });

        motionInView(
            belowFoldCards,
            (el) => {
                motionAnimate(
                    el,
                    { opacity: [0, 1], y: [24, 0], scale: [0.978, 1] },
                    { duration: 0.6, ease: PAGE_EASING_BEZIER },
                ).finished?.finally?.(() => {
                    el.style.removeProperty('opacity');
                    el.style.removeProperty('transform');
                });
            },
            { amount: 0.08 },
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
            runMainEntranceAnimation(main, {
                durationMs: WELCOME_EXIT_MS,
                fromY: 16,
                fromScale: 0.986,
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
            animatePageCards(main, { isWelcome: true, startDelay: 0.18 });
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

    // Hard safety cap guarantees the welcome overlay can never stall in background tabs
    welcomeSafetyTimer = window.setTimeout(() => {
        finishWelcomeOverlay(overlay);
        revealWorkspace({ withMotion: false, triggerAvatar: true });
    }, WELCOME_HOLD_MS + WELCOME_EXIT_MS + 1600);

    const tl = gsap.timeline();
    welcomeTimeline = tl;

    // 0.00s -> 0.80s: Entrance animation (never cut off before exit at 3.20s)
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

    // Fills calmly across entrance + 2.4s display hold before the 0.8s exit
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

        if (card) {
            gsap.to(card, {
                y: -20,
                scale: 0.96,
                duration: WELCOME_EXIT_MS / 1000,
                ease: 'power3.inOut',
            });
        }

        if (typeof overlay.animate === 'function') {
            overlay.style.willChange = 'transform, opacity';
            const exitAnim = overlay.animate(
                [
                    { opacity: 1, transform: 'scale(1)' },
                    { opacity: 0, transform: 'scale(1.03)' },
                ],
                {
                    duration: WELCOME_EXIT_MS,
                    easing: PAGE_EASING_CSS,
                    fill: 'forwards',
                },
            );
            exitAnim.finished
                .catch(() => {})
                .finally(() => {
                    exitAnim.cancel();
                    finishWelcomeOverlay(overlay);
                    triggerAvatarAfterWelcome();
                });
        } else {
            gsap.to(overlay, {
                autoAlpha: 0,
                scale: 1.03,
                duration: WELCOME_EXIT_MS / 1000,
                ease: 'power3.inOut',
                onComplete: () => {
                    finishWelcomeOverlay(overlay);
                    triggerAvatarAfterWelcome();
                },
            });
        }
    };

    tl.call(startExit, [], WELCOME_HOLD_MS / 1000);
}

export function cleanupWorkspaceMotion() {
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

    bindLogoutReset();
    bindSidebarPageTransitions();
    bindPageShowRecovery();
    bindViewTransitionHooks();

    const main = document.querySelector('[data-sonex-main]');
    if (!main) {
        return;
    }

    cleanupWorkspaceMotion();

    const header = document.querySelector('[data-sonex-header]');
    const sidebar = document.querySelector('[data-sonex-sidebar]');
    const welcomeOverlay = document.querySelector('[data-sonex-welcome-screen]');
    const hasDashboard = Boolean(main.querySelector('[data-sonex-dashboard]'));
    const denseRealtime = isDenseRealtimePage(main);

    const storage = getSessionStorage();
    const freshSpa =
        pendingSpaTransition && Date.now() - pendingSpaTransition.timestamp < SIDEBAR_TRANSITION_MAX_AGE_MS
            ? pendingSpaTransition
            : null;
    pendingSpaTransition = null;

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
            const cleanups = [];

            if (reduceMotion) {
                cleanupOutgoingGhost();
                delete document.documentElement.dataset.sidebarTransition;
                document.documentElement.style.removeProperty('--sonex-page-enter-x');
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
                return () => {
                    cleanups.forEach((fn) => fn());
                };
            }

            if (isWelcome) {
                cleanupOutgoingGhost();
                delete document.documentElement.dataset.sidebarTransition;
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
                // Simultaneous overlapping transition (mode="sync", 850ms, ZERO artificial delay):
                // Outgoing ghost continues gliding out while incoming page glides in immediately from opposite side.
                continueOutgoingGhost();
                runMainEntranceAnimation(main, {
                    durationMs: PAGE_ENTER_MS,
                    fromOpacity: hasDashboard ? 1 : PAGE_TRANSITION_OPACITY,
                    fromX: resolvedEnterX,
                    fromY: 0,
                    fromScale: PAGE_TRANSITION_SCALE,
                });

                if (!hasDashboard && !denseRealtime) {
                    animatePageCards(main, {
                        isWelcome: false,
                        startDelay: 0.04,
                        fromX: resolvedEnterX,
                    });
                }
            } else {
                cleanupOutgoingGhost();
                // Direct URL open, hard refresh, or non-SPA reload:
                // Never snap already-painted content from opacity: 1 -> 0 -> 1 or jump card positions!
                delete document.documentElement.dataset.welcomeScreen;
                delete document.documentElement.dataset.sidebarTransition;
                document.documentElement.style.removeProperty('--sonex-page-enter-x');
            }

            bindSpaceParallax(main, cleanups);

            return () => {
                cleanups.forEach((fn) => fn());
            };
        },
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
