import gsap from 'gsap';
import { CustomEase } from 'gsap/CustomEase';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger, CustomEase);

const PAGE_ENTER_EASE = CustomEase.create('sonexPageEnter', '0.22, 1, 0.36, 1');

export const WELCOME_STORAGE_KEY = 'sonex_welcome_played';
export const DEFAULT_WELCOME_GREETING = 'Halo! Selamat datang kembali.';
export const SIDEBAR_TRANSITION_KEY = 'sonex_sidebar_transition';
export const SIDEBAR_TRANSITION_DIR_KEY = 'sonex_sidebar_transition_dir';
export const PAGE_TRANSITION_MODE = 'vertical';
export const PAGE_TRANSITION_MS = 340;
export const PAGE_EXIT_MS = 145;
export const PAGE_ENTER_MS = 340;
export const PAGE_EXIT_OFFSET_PX = 10;
export const PAGE_ENTER_OFFSET_PX = 16;
export const PAGE_TRANSITION_OPACITY = 0;
export const PAGE_TRANSITION_SCALE = 1;
export const WELCOME_ENTER_MS = 800;
export const WELCOME_HOLD_MS = 3200;
export const WELCOME_EXIT_MS = 800;
export const PAGE_EASING_BEZIER = [0.22, 1, 0.36, 1];
export const PAGE_EASING_CSS = 'cubic-bezier(0.22, 1, 0.36, 1)';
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
    const direction = fromIdx >= 0 && toIdx >= 0 && toIdx < fromIdx ? -1 : 1;
    const enterY = direction > 0 ? PAGE_ENTER_OFFSET_PX : -Math.round(PAGE_ENTER_OFFSET_PX * 0.875);
    const exitY = direction > 0 ? -PAGE_EXIT_OFFSET_PX : PAGE_EXIT_OFFSET_PX;

    return {
        direction,
        exitX: 0,
        enterX: 0,
        exitY,
        enterY,
        exitOpacity: PAGE_TRANSITION_OPACITY,
        enterOpacity: PAGE_TRANSITION_OPACITY,
        scale: PAGE_TRANSITION_SCALE,
    };
}

export function buildPageVariants(direction = 1) {
    const dir = direction < 0 ? -1 : 1;
    const enterY = dir > 0 ? PAGE_ENTER_OFFSET_PX : -Math.round(PAGE_ENTER_OFFSET_PX * 0.875);
    const exitY = dir > 0 ? -PAGE_EXIT_OFFSET_PX : PAGE_EXIT_OFFSET_PX;

    return {
        initial: {
            x: 0,
            y: enterY,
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
            x: 0,
            y: exitY,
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
    gsap.set(main, { clearProps: 'transform,opacity,visibility,willChange' });
    main.style.removeProperty('opacity');
    main.style.removeProperty('transform');
    main.style.removeProperty('will-change');
    if (typeof document !== 'undefined') {
        delete document.documentElement.dataset.sidebarTransition;
        document.documentElement.style.removeProperty('--sonex-page-enter-y');
    }
}

function stopActiveMotionAnim(anim) {
    if (!anim) {
        return;
    }
    try {
        if (typeof anim.kill === 'function') {
            anim.kill();
        } else if (typeof anim.stop === 'function') {
            anim.stop();
        } else if (typeof anim.cancel === 'function') {
            anim.cancel();
        }
    } catch {
        // Ignore already-finished animation errors
    }
}

function runMainExitAnimation(main, { exitY = -PAGE_EXIT_OFFSET_PX } = {}) {
    if (!main) {
        return Promise.resolve();
    }

    stopActiveMotionAnim(activeMainAnimation);
    activeMainAnimation = null;

    gsap.killTweensOf(main);
    if (typeof document !== 'undefined') {
        delete document.documentElement.dataset.sidebarTransition;
        document.documentElement.style.removeProperty('--sonex-page-enter-y');
    }

    return new Promise((resolve) => {
        // Zero scale + force3D: false keeps every font & 2px border razor-sharp (zero subpixel blur)
        const tween = gsap.to(main, {
            opacity: 0,
            y: exitY,
            duration: PAGE_EXIT_MS / 1000,
            ease: 'power2.in',
            force3D: false,
            overwrite: 'auto',
            onComplete: () => {
                if (activeMainAnimation === tween) {
                    activeMainAnimation = null;
                    activeTransitionPhase = null;
                }
                resolve();
            },
            onInterrupt: () => {
                if (activeMainAnimation === tween) {
                    activeMainAnimation = null;
                    activeTransitionPhase = null;
                }
                resolve();
            },
        });

        activeMainAnimation = tween;
        activeTransitionPhase = 'exit';
    });
}

function runMainEntranceAnimation(
    main,
    { durationMs = PAGE_ENTER_MS, fromOpacity = 0, fromY = PAGE_ENTER_OFFSET_PX } = {},
) {
    if (!main) {
        return;
    }

    const docEl = document.documentElement;
    cancelActiveMainTransition();
    gsap.killTweensOf(main);

    // Set initial GSAP state before dropping pre-paint CSS attribute (zero flash, zero scale blur)
    gsap.set(main, {
        opacity: fromOpacity,
        y: fromY,
        force3D: false,
    });
    delete docEl.dataset.sidebarTransition;
    docEl.style.removeProperty('--sonex-page-enter-y');

    const tween = gsap.to(main, {
        opacity: 1,
        y: 0,
        duration: durationMs / 1000,
        ease: PAGE_ENTER_EASE,
        force3D: false,
        overwrite: 'auto',
        onComplete: () => {
            if (activeMainAnimation === tween) {
                activeMainAnimation = null;
                activeTransitionPhase = null;
                gsap.set(main, { clearProps: 'transform,opacity,visibility,willChange' });
            }
        },
    });

    activeMainAnimation = tween;
    activeTransitionPhase = 'enter';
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

function cleanupOutgoingGhost() {
    if (activeGhostAnim) {
        stopActiveMotionAnim(activeGhostAnim);
        activeGhostAnim = null;
    }
    if (activeOutgoingGhost) {
        activeOutgoingGhost.el?.remove?.();
        activeOutgoingGhost = null;
    }
    if (typeof document !== 'undefined') {
        document.querySelectorAll('[data-sonex-ghost]').forEach((el) => el.remove());
    }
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
            // Browser Back/Forward via Alpine.navigate without click handler: reverse vertical direction
            if (!pendingSpaTransition) {
                const startedAt = Date.now();
                pendingSpaTransition = {
                    direction: -1,
                    enterY: -Math.round(PAGE_ENTER_OFFSET_PX * 0.875),
                    timestamp: startedAt,
                };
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
        cleanupOutgoingGhost();
        cancelActiveMainTransition();

        const startedAt = Date.now();
        const move = computePageTransitionDirection(window.location.pathname, targetUrl);
        const seq = ++navSequenceId;

        pendingSpaTransition = {
            direction: move.direction,
            enterY: move.enterY,
            timestamp: startedAt,
        };
        markSidebarTransition(getSessionStorage(), startedAt, move.direction);

        // Crisp tactile press feedback on clicked sidebar nav icon (zero blur, zero layout shift)
        const navIcon = link.querySelector('[data-sidebar-icon], svg');
        if (navIcon) {
            gsap.fromTo(
                navIcon,
                { scale: 0.86 },
                { scale: 1, duration: 0.28, ease: 'back.out(2)', clearProps: 'transform' },
            );
        }

        // Failsafe recovery if navigation is aborted or slow
        pendingNavTimer = window.setTimeout(() => {
            if (seq === navSequenceId) {
                pendingNavTimer = null;
                restoreMainElement(main);
            }
        }, 900);

        // Clean, crisp 145ms vertical fade-out (NO blurry overlapping ghost clone!), then navigate
        runMainExitAnimation(main, { exitY: move.exitY }).then(() => {
            if (seq !== navSequenceId) {
                return;
            }
            if (pendingNavTimer) {
                window.clearTimeout(pendingNavTimer);
                pendingNavTimer = null;
            }
            performSpaOrFullNavigate(targetUrl);
        });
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

function animatePageCards(main, { isWelcome = false, startDelay = 0.05, direction = 1 } = {}) {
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
        const shiftY = isWelcome ? 18 : direction > 0 ? 12 : -10;
        gsap.fromTo(
            inViewCards,
            {
                autoAlpha: 0,
                y: shiftY,
            },
            {
                autoAlpha: 1,
                y: 0,
                duration: isWelcome ? 0.46 : 0.34,
                delay: startDelay,
                stagger: 0.04,
                ease: PAGE_ENTER_EASE,
                force3D: false,
                clearProps: 'transform,opacity,visibility',
            },
        );
    }

    if (belowFoldCards.length > 0) {
        gsap.set(belowFoldCards, { autoAlpha: 0, y: 18, force3D: false });

        ScrollTrigger.batch(belowFoldCards, {
            start: 'top 93%',
            once: true,
            onEnter: (batch) => {
                gsap.to(batch, {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.42,
                    stagger: 0.05,
                    ease: PAGE_ENTER_EASE,
                    force3D: false,
                    overwrite: true,
                    clearProps: 'transform,opacity,visibility',
                });
            },
        });
    }
}

function animateRouteChromeDetails({ header, sidebar, direction = 1 }) {
    // Subtle vertical title glide inside the solid sticky header (header itself never blinks)
    const headerTitle = header?.querySelector('h1');
    if (headerTitle) {
        gsap.fromTo(
            headerTitle,
            { autoAlpha: 0, y: direction > 0 ? 6 : -6 },
            {
                autoAlpha: 1,
                y: 0,
                duration: 0.28,
                ease: PAGE_ENTER_EASE,
                force3D: false,
                clearProps: 'transform,opacity,visibility',
            },
        );
    }

    // Crisp micro-settle on the active sidebar route icon (sidebar rail stays rock-solid)
    const activeIcon = sidebar?.querySelector('[data-sidebar-nav-item][aria-current="page"] [data-sidebar-icon]');
    if (activeIcon) {
        gsap.fromTo(
            activeIcon,
            { scale: 0.86, rotation: direction > 0 ? -7 : 7 },
            {
                scale: 1,
                rotation: 0,
                duration: 0.32,
                ease: 'back.out(1.9)',
                clearProps: 'transform',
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
    const prePaintY = document.documentElement.style.getPropertyValue('--sonex-page-enter-y');
    const resolvedEnterY = freshSpa
        ? freshSpa.enterY
        : prePaintY
          ? parseInt(prePaintY, 10) || PAGE_ENTER_OFFSET_PX
          : transitionDir === -1
            ? -Math.round(PAGE_ENTER_OFFSET_PX * 0.875)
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
                document.documentElement.style.removeProperty('--sonex-page-enter-y');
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
                document.documentElement.style.removeProperty('--sonex-page-enter-y');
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
                cleanupOutgoingGhost();
                delete document.documentElement.dataset.welcomeScreen;

                // Crisp vertical directional entrance (zero ghost blur, zero fractional scale softening)
                runMainEntranceAnimation(main, {
                    durationMs: PAGE_ENTER_MS,
                    fromOpacity: hasDashboard ? 1 : PAGE_TRANSITION_OPACITY,
                    fromY: hasDashboard ? Math.sign(resolvedEnterY) * 10 : resolvedEnterY,
                });

                animateRouteChromeDetails({ header, sidebar, direction: transitionDir });

                if (!hasDashboard && !denseRealtime) {
                    animatePageCards(main, {
                        isWelcome: false,
                        startDelay: 0.04,
                        direction: transitionDir,
                    });
                }
            } else {
                cleanupOutgoingGhost();
                // Direct URL open, hard refresh, or non-SPA reload:
                // Never snap already-painted content from opacity: 1 -> 0 -> 1 or jump card positions!
                delete document.documentElement.dataset.welcomeScreen;
                delete document.documentElement.dataset.sidebarTransition;
                document.documentElement.style.removeProperty('--sonex-page-enter-y');
            }

            bindSpaceParallax(main, cleanups);

            return () => {
                cleanups.forEach((fn) => fn());
            };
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
