import gsap from 'gsap';
import { CustomEase } from 'gsap/CustomEase';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(CustomEase, ScrollTrigger);

const SOLVE_OPEN_EASE = CustomEase.create('sonexSolveOpen', '0.32, 0, 0.15, 1');
const SOLVE_CLOSE_EASE = CustomEase.create('sonexSolveClose', '0.4, 0, 0.6, 1');

const WIDTH_COLLAPSED = 70;
const WIDTH_EXPANDED = 240;
export const SIDEBAR_STORAGE_KEY = 'sonex_sidebar_expanded';
export const SIDEBAR_PILL_STORAGE_KEY = 'sonex_sidebar_pill_move';
export const SIDEBAR_PILL_DURATION_MS = 340;
const SIDEBAR_PILL_MAX_AGE_MS = 1600;

// Always include complementary viewport queries so gsap.matchMedia() ALWAYS executes
// its callback at every screen width (otherwise GSAP skips the callback when all conditions are false).
export const SIDEBAR_MEDIA_QUERIES = Object.freeze({
    isDesktop: '(min-width: 1024px)',
    isMobile: '(max-width: 1023.98px)',
    reduceMotion: '(prefers-reduced-motion: reduce)',
});

export const SOLVE_DRAWER_MEDIA_QUERIES = Object.freeze({
    isXl: '(min-width: 1280px)',
    isCompact: '(max-width: 1279.98px)',
    reduceMotion: '(prefers-reduced-motion: reduce)',
});

let activeSidebarMm = null;
let activeAside = null;
let activePillController = null;
let lastPillMove = null;

/**
 * Computes seamless cross-page continuity for the sliding sidebar active pill so it
 * never teleports or restarts from scratch when a full reload or SPA navigation lands.
 */
export function computePillContinuity({
    fromY,
    toY,
    startedAt,
    now = Date.now(),
    durationMs = SIDEBAR_PILL_DURATION_MS,
} = {}) {
    if (
        typeof fromY !== 'number' ||
        typeof toY !== 'number' ||
        typeof startedAt !== 'number' ||
        !Number.isFinite(fromY) ||
        !Number.isFinite(toY) ||
        !Number.isFinite(startedAt)
    ) {
        return null;
    }

    const elapsed = now - startedAt;
    if (elapsed < 0 || elapsed > SIDEBAR_PILL_MAX_AGE_MS) {
        return null;
    }

    const delta = toY - fromY;
    if (Math.abs(delta) < 2) {
        return null;
    }

    const safeDuration = Math.max(durationMs, 120);
    const linear = Math.min(1, Math.max(0, elapsed / safeDuration));
    const eased = 1 - (1 - linear) ** 3;
    // Use exact easing position (capped so landing glide always finishes cleanly without ever jumping backwards)
    const progress = Math.min(0.85, eased);
    const startY = fromY + delta * progress;
    const remainingSec = Math.min(0.36, Math.max(0.22, (safeDuration - elapsed * 0.5) / 1000));

    return {
        startY,
        remainingSec,
        direction: delta >= 0 ? 1 : -1,
    };
}

function getSafeSessionStorage() {
    try {
        return typeof window !== 'undefined' ? window.sessionStorage : null;
    } catch {
        return null;
    }
}

function savePillMove(payload) {
    lastPillMove = payload;
    const storage = getSafeSessionStorage();
    if (!storage) {
        return;
    }
    try {
        storage.setItem(SIDEBAR_PILL_STORAGE_KEY, JSON.stringify(payload));
    } catch {
        // Ignore private mode storage failures
    }
}

function consumePillMove() {
    let payload = lastPillMove;
    lastPillMove = null;

    const storage = getSafeSessionStorage();
    if (storage) {
        try {
            const raw = storage.getItem(SIDEBAR_PILL_STORAGE_KEY);
            storage.removeItem(SIDEBAR_PILL_STORAGE_KEY);
            if (!payload && raw) {
                payload = JSON.parse(raw);
            }
        } catch {
            // Ignore malformed storage payload
        }
    }

    return payload && typeof payload === 'object' ? payload : null;
}

export function readPersistedSidebarExpanded({
    storage = null,
    docExpanded = undefined,
    asideExpanded = undefined,
} = {}) {
    if (storage && typeof storage.getItem === 'function') {
        try {
            const raw = storage.getItem(SIDEBAR_STORAGE_KEY);
            if (raw === '1') {
                return true;
            }
            if (raw === '0') {
                return false;
            }
        } catch {
            // Ignore restricted storage access
        }
    }

    if (docExpanded === '1') {
        return true;
    }
    if (docExpanded === '0') {
        return false;
    }

    return asideExpanded === 'true';
}

function isSidebarExpanded(aside) {
    return aside?.dataset.expanded === 'true';
}

let activeIndicatorTl = null;
let activeIndicatorTarget = null;

/**
 * Drives the physical sliding black active pill behind sidebar nav items.
 * Reacts at 0ms on click (liquid glide + subtle stretch + icon micro-pop) and
 * resumes seamlessly across both Livewire SPA swaps and full page loads.
 */
function bindSidebarActivePill(aside, { reduceMotion, cleanups }) {
    const nav = aside.querySelector('[data-sidebar-nav]');
    const pill = nav?.querySelector('[data-sidebar-active-pill]');
    if (!nav || !pill) {
        return { syncPosition: () => {} };
    }

    const getNavLinks = () => Array.from(nav.querySelectorAll('a[data-sidebar-nav-item]'));
    const getVisualOrCurrentLink = () =>
        nav.querySelector('a[data-sidebar-nav-item][data-visual-active="true"]') ||
        nav.querySelector('a[data-sidebar-nav-item][aria-current="page"]');
    const getCurrentRouteLink = () => nav.querySelector('a[data-sidebar-nav-item][aria-current="page"]');

    const measureLink = (link) => {
        if (!link) {
            return null;
        }
        // Use layout offsetTop of the wrapper inside `nav` (position: relative) so hover/press scale
        // transforms on the link itself NEVER skew vertical measurement.
        const wrapper = link.closest('[data-sidebar-nav-wrapper]');
        const y = wrapper && wrapper.offsetParent === nav
            ? wrapper.offsetTop
            : link.getBoundingClientRect().top - nav.getBoundingClientRect().top + nav.scrollTop;
        const height = link.offsetHeight || wrapper?.offsetHeight || 44;
        return { y, height };
    };

    const setVisualActive = (targetLink) => {
        getNavLinks().forEach((link) => {
            if (link === targetLink) {
                link.dataset.visualActive = 'true';
            } else {
                delete link.dataset.visualActive;
            }
        });
    };

    const snapPillTo = (link) => {
        delete document.documentElement.dataset.sidebarPillPending;
        if (!link) {
            gsap.set(pill, { autoAlpha: 0 });
            nav.dataset.pillReady = 'true';
            return;
        }
        const rect = measureLink(link);
        if (!rect) {
            return;
        }
        setVisualActive(link);
        gsap.set(pill, {
            x: 0,
            y: rect.y,
            height: rect.height,
            scaleY: 1,
            autoAlpha: 1,
        });
        nav.dataset.pillReady = 'true';
    };

    const glidePillTo = (
        targetLink,
        { fromYOverride = null, durationSec = SIDEBAR_PILL_DURATION_MS / 1000, isResume = false } = {},
    ) => {
        if (!targetLink) {
            return;
        }
        const target = measureLink(targetLink);
        if (!target) {
            return;
        }

        const currentActive = getVisualOrCurrentLink();
        const fallbackFrom = currentActive ? measureLink(currentActive)?.y : target.y;
        const pillOpacity = Number(gsap.getProperty(pill, 'opacity')) || 0;
        const currentPillY = pillOpacity > 0.05 ? Number(gsap.getProperty(pill, 'y')) : fallbackFrom;
        const fromY =
            typeof fromYOverride === 'number' && Number.isFinite(fromYOverride)
                ? fromYOverride
                : Number.isFinite(currentPillY)
                  ? currentPillY
                  : target.y;

        setVisualActive(targetLink);
        nav.dataset.pillReady = 'true';
        delete document.documentElement.dataset.sidebarPillPending;

        const delta = target.y - fromY;
        if (reduceMotion || Math.abs(delta) < 1.5) {
            gsap.set(pill, {
                x: 0,
                y: target.y,
                height: target.height,
                scaleY: 1,
                autoAlpha: 1,
                force3D: true,
            });
            return;
        }

        activeIndicatorTl?.kill();
        activeIndicatorTarget = targetLink;

        gsap.set(pill, {
            x: 0,
            y: fromY,
            height: target.height,
            scaleY: 1,
            autoAlpha: 1,
            force3D: true,
            willChange: 'transform',
        });

        const tl = gsap.timeline({
            onComplete: () => {
                if (activeIndicatorTl === tl) {
                    activeIndicatorTl = null;
                    activeIndicatorTarget = null;
                }
                gsap.set(pill, {
                    x: 0,
                    y: target.y,
                    scaleY: 1,
                    willChange: 'auto',
                });
            },
        });
        activeIndicatorTl = tl;

        // Pure GPU translate3d glide only (height is set once above, zero per-frame layout/raster thrash)
        tl.to(
            pill,
            {
                y: target.y,
                duration: durationSec,
                ease: isResume ? 'power2.out' : 'power3.out',
                force3D: true,
            },
            0,
        );

        // Subtle icon pop ONLY on initial click (never replayed mid-flight when resuming across SPA swap)
        if (!isResume) {
            const targetIcon = targetLink.querySelector('[data-sidebar-icon]');
            if (targetIcon) {
                tl.fromTo(
                    targetIcon,
                    { scale: 0.9 },
                    {
                        scale: 1,
                        duration: 0.24,
                        ease: 'back.out(1.7)',
                        clearProps: 'transform',
                    },
                    0.02,
                );
            }
        }
    };

    const syncPosition = ({ animate = false, duration = 0.24, fromYOverride = null } = {}) => {
        const activeLink = getVisualOrCurrentLink();
        if (!activeLink) {
            return;
        }
        const rect = measureLink(activeLink);
        if (!rect) {
            return;
        }
        gsap.set(pill, { height: rect.height });
        if (!animate || reduceMotion) {
            gsap.set(pill, { x: 0, y: rect.y, scaleY: 1, autoAlpha: 1, force3D: true });
            return;
        }
        if (typeof fromYOverride === 'number' && Number.isFinite(fromYOverride)) {
            gsap.set(pill, { x: 0, y: fromYOverride, scaleY: 1, autoAlpha: 1, force3D: true });
        }
        gsap.to(pill, {
            x: 0,
            y: rect.y,
            scaleY: 1,
            autoAlpha: 1,
            duration,
            ease: 'power3.out',
            force3D: true,
            overwrite: 'auto',
        });
    };

    const getCurrentPillY = () => {
        const pillOpacity = Number(gsap.getProperty(pill, 'opacity')) || 0;
        if (pillOpacity <= 0.05) {
            return null;
        }
        const y = Number(gsap.getProperty(pill, 'y'));
        return Number.isFinite(y) ? y : null;
    };

    const alignToCurrentRoute = ({ allowGlide = true } = {}) => {
        const routeLink = getCurrentRouteLink();

        if (!routeLink) {
            consumePillMove();
            snapPillTo(null);
            return;
        }

        // Persisted sidebar fast-path: if the single click-initiated glide is ALREADY smoothly in flight
        // toward this exact destination link, let it complete uninterrupted (zero hitch, zero snap!).
        if (activeIndicatorTl && activeIndicatorTarget === routeLink) {
            consumePillMove();
            setVisualActive(routeLink);
            delete document.documentElement.dataset.sidebarPillPending;
            return;
        }

        const pendingMove = consumePillMove();

        const targetRect = measureLink(routeLink);
        if (!targetRect) {
            snapPillTo(routeLink);
            return;
        }

        // If the persisted pill already smoothly landed on targetRect before livewire:navigated arrived, keep it settled cleanly
        const pillOpacity = Number(gsap.getProperty(pill, 'opacity')) || 0;
        const currentPillY = Number(gsap.getProperty(pill, 'y'));
        if (pillOpacity > 0.9 && Number.isFinite(currentPillY) && Math.abs(targetRect.y - currentPillY) < 1.5) {
            setVisualActive(routeLink);
            delete document.documentElement.dataset.sidebarPillPending;
            nav.dataset.pillReady = 'true';
            gsap.set(pill, { x: 0, y: targetRect.y, height: targetRect.height, scaleY: 1, autoAlpha: 1 });
            return;
        }

        if (allowGlide && !reduceMotion) {
            // Persisted sidebar glide for in-page links (Audit Brief Baru, Chat E2EE, Scope Radar, Back/Forward, Logo)
            if (pillOpacity > 0.05 && Number.isFinite(currentPillY) && Math.abs(targetRect.y - currentPillY) >= 1.5) {
                glidePillTo(routeLink, {
                    fromYOverride: currentPillY,
                    durationSec: SIDEBAR_PILL_DURATION_MS / 1000,
                    isResume: false,
                });
                return;
            }

            if (pendingMove) {
                const continuity = computePillContinuity({
                    fromY: pendingMove.fromY,
                    toY: targetRect.y,
                    startedAt: pendingMove.startedAt,
                });
                if (continuity) {
                    const minY = Math.min(pendingMove.fromY, targetRect.y);
                    const maxY = Math.max(pendingMove.fromY, targetRect.y);
                    const hasLiveY =
                        typeof pendingMove.currentY === 'number' &&
                        Number.isFinite(pendingMove.currentY) &&
                        pendingMove.currentY >= minY - 2 &&
                        pendingMove.currentY <= maxY + 2;
                    const resumeY = hasLiveY ? pendingMove.currentY : continuity.startY;
                    const remainingDist = Math.abs(targetRect.y - resumeY);

                    if (remainingDist < 2) {
                        snapPillTo(routeLink);
                        return;
                    }

                    glidePillTo(routeLink, {
                        fromYOverride: resumeY,
                        durationSec: Math.min(0.24, Math.max(0.12, continuity.remainingSec)),
                        isResume: true,
                    });
                    return;
                }
            }
        }

        snapPillTo(routeLink);
    };

    // Initial mount / cross-page continuity
    alignToCurrentRoute({ allowGlide: true });

    // Immediate 0ms click response so the black active pill starts gliding the instant user clicks
    const onNavClick = (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
        }
        const target = event.target instanceof Element ? event.target.closest('a[data-sidebar-nav-item]') : null;
        if (!target || !nav.contains(target)) {
            return;
        }
        if (target.getAttribute('aria-current') === 'page') {
            // Prevent full-page restart when clicking the already-active sidebar item; give gentle feedback + scroll top
            event.preventDefault();
            if (!reduceMotion) {
                const icon = target.querySelector('[data-sidebar-icon]');
                if (icon) {
                    gsap.fromTo(
                        icon,
                        { scale: 0.88 },
                        { scale: 1, duration: 0.28, ease: 'back.out(2.2)', overwrite: 'auto', clearProps: 'transform' },
                    );
                }
            }
            if (window.scrollY > 24) {
                if (typeof window.__sonexScrollExperience?.scrollToTop === 'function') {
                    window.__sonexScrollExperience.scrollToTop();
                } else {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }
            return;
        }

        const currentActive = getVisualOrCurrentLink();
        const pillOpacity = Number(gsap.getProperty(pill, 'opacity')) || 0;
        const fromY =
            pillOpacity > 0.05
                ? Number(gsap.getProperty(pill, 'y'))
                : currentActive
                  ? measureLink(currentActive)?.y
                  : null;
        const targetRect = measureLink(target);
        if (targetRect && typeof fromY === 'number' && Number.isFinite(fromY)) {
            savePillMove({
                fromY,
                toY: targetRect.y,
                startedAt: Date.now(),
            });
        }

        glidePillTo(target, {
            fromYOverride: typeof fromY === 'number' && Number.isFinite(fromY) ? fromY : null,
            durationSec: SIDEBAR_PILL_DURATION_MS / 1000,
        });
    };

    const captureBeforeSwap = () => {
        if (!lastPillMove) {
            return;
        }
        const liveY = Number(gsap.getProperty(pill, 'y'));
        if (Number.isFinite(liveY)) {
            lastPillMove = { ...lastPillMove, currentY: liveY };
            savePillMove(lastPillMove);
        }
    };

    nav.addEventListener('click', onNavClick, true);
    document.addEventListener('livewire:navigating', captureBeforeSwap);
    cleanups.push(() => {
        nav.removeEventListener('click', onNavClick, true);
        document.removeEventListener('livewire:navigating', captureBeforeSwap);
        activeIndicatorTl?.kill();
    });

    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => {
            if (!activeIndicatorTl && aside.dataset.sidebarToggling !== '1') {
                syncPosition({ animate: false });
            }
        });
        ro.observe(nav);
        cleanups.push(() => ro.disconnect());
    }

    return {
        syncPosition,
        getCurrentPillY,
        onNavigated: () => alignToCurrentRoute({ allowGlide: true }),
    };
}

function bindNavItemMotion(wrapper, aside, { reduceMotion, cleanups }) {
    const link = wrapper.querySelector('[data-sidebar-nav-item]');
    const icon = wrapper.querySelector('[data-sidebar-icon]');
    const tooltip = wrapper.querySelector('[data-sidebar-tooltip]');

    if (!link) {
        return;
    }

    if (tooltip) {
        gsap.set(tooltip, { autoAlpha: 0, x: -10, scale: 0.94 });
    }

    const showTooltip = () => {
        if (!tooltip || isSidebarExpanded(aside)) {
            return;
        }
        if (reduceMotion) {
            gsap.set(tooltip, { autoAlpha: 1, x: 0, scale: 1 });
            return;
        }
        gsap.to(tooltip, {
            autoAlpha: 1,
            x: 0,
            scale: 1,
            duration: 0.24,
            ease: 'power3.out',
            overwrite: 'auto',
        });
    };

    const hideTooltip = () => {
        if (!tooltip) {
            return;
        }
        if (reduceMotion) {
            gsap.set(tooltip, { autoAlpha: 0, x: -10, scale: 0.94 });
            return;
        }
        gsap.to(tooltip, {
            autoAlpha: 0,
            x: -10,
            scale: 0.94,
            duration: 0.18,
            ease: 'power2.in',
            overwrite: 'auto',
        });
    };

    if (reduceMotion) {
        wrapper.addEventListener('pointerenter', showTooltip);
        wrapper.addEventListener('pointerleave', hideTooltip);
        link.addEventListener('focus', showTooltip);
        link.addEventListener('blur', hideTooltip);
        cleanups.push(() => {
            wrapper.removeEventListener('pointerenter', showTooltip);
            wrapper.removeEventListener('pointerleave', hideTooltip);
            link.removeEventListener('focus', showTooltip);
            link.removeEventListener('blur', hideTooltip);
        });
        return;
    }

    let linkX = null;
    let linkScale = null;
    let iconScale = null;
    let iconRot = null;
    const ensureQuickTo = () => {
        if (linkX) {
            return;
        }
        linkX = gsap.quickTo(link, 'x', { duration: 0.18, ease: 'power3.out' });
        linkScale = gsap.quickTo(link, 'scale', { duration: 0.18, ease: 'power3.out' });
        if (icon) {
            iconScale = gsap.quickTo(icon, 'scale', { duration: 0.2, ease: 'back.out(1.5)' });
            iconRot = gsap.quickTo(icon, 'rotation', { duration: 0.2, ease: 'power3.out' });
        }
    };

    const onEnter = () => {
        ensureQuickTo();
        if (isSidebarExpanded(aside)) {
            linkX(3);
            linkScale(1);
        } else {
            linkX(0);
            linkScale(1.045);
        }
        if (iconScale && iconRot) {
            iconScale(1.1);
            iconRot(-5);
        }
        showTooltip();
    };

    const onLeave = () => {
        if (linkX && linkScale) {
            linkX(0);
            linkScale(1);
        }
        if (iconScale && iconRot) {
            iconScale(1);
            iconRot(0);
        }
        hideTooltip();
    };

    const onDown = () => {
        ensureQuickTo();
        linkScale(0.95);
        if (iconScale) {
            iconScale(0.92);
        }
    };

    const onUp = () => {
        if (!linkScale) {
            return;
        }
        linkScale(isSidebarExpanded(aside) ? 1 : 1.04);
        if (iconScale) {
            iconScale(1.08);
        }
    };

    wrapper.addEventListener('pointerenter', onEnter);
    wrapper.addEventListener('pointerleave', onLeave);
    link.addEventListener('pointerdown', onDown);
    link.addEventListener('pointerup', onUp);
    link.addEventListener('pointercancel', onLeave);
    link.addEventListener('focus', showTooltip);
    link.addEventListener('blur', hideTooltip);

    cleanups.push(() => {
        wrapper.removeEventListener('pointerenter', onEnter);
        wrapper.removeEventListener('pointerleave', onLeave);
        link.removeEventListener('pointerdown', onDown);
        link.removeEventListener('pointerup', onUp);
        link.removeEventListener('pointercancel', onLeave);
        link.removeEventListener('focus', showTooltip);
        link.removeEventListener('blur', hideTooltip);
    });
}

export function formatNotificationBadgeCount(count) {
    const safe = Number.isFinite(Number(count)) && Number(count) > 0 ? Math.floor(Number(count)) : 0;
    if (safe <= 0) {
        return '0';
    }
    return safe > 99 ? '99+' : String(safe);
}

export function applyNotificationBadgeCounts(counts = {}, rootDoc = typeof document !== 'undefined' ? document : null) {
    if (!rootDoc) {
        return;
    }

    const payload = Array.isArray(counts) ? (counts[0] || {}) : (counts || {});
    const rawUnread = payload.unreadChat ?? payload.unread_chat;
    const rawPending = payload.pendingApprovals ?? payload.pending_approvals;

    const main = rootDoc.querySelector?.('[data-sonex-main]') || null;
    const unreadChat = rawUnread !== undefined
        ? Math.max(0, Math.floor(Number(rawUnread) || 0))
        : Math.max(0, Math.floor(Number(main?.dataset?.unreadChat || 0)));
    const pendingApprovals = rawPending !== undefined
        ? Math.max(0, Math.floor(Number(rawPending) || 0))
        : Math.max(0, Math.floor(Number(main?.dataset?.pendingApprovals || 0)));

    if (main?.dataset) {
        main.dataset.unreadChat = String(unreadChat);
        main.dataset.pendingApprovals = String(pendingApprovals);
    }

    const badgeCounts = {
        'chat.index': unreadChat,
        'approvals.index': pendingApprovals,
    };

    Object.entries(badgeCounts).forEach(([routeKey, count]) => {
        const text = formatNotificationBadgeCount(count);
        rootDoc.querySelectorAll?.(`[data-sidebar-badge-for="${routeKey}"]`)?.forEach((badgeEl) => {
            badgeEl.textContent = text;
            badgeEl.hidden = count <= 0;
        });
    });

    const total = unreadChat + pendingApprovals;
    const totalText = formatNotificationBadgeCount(total);
    rootDoc.querySelectorAll?.('[data-mobile-menu-badge]')?.forEach((badgeEl) => {
        badgeEl.textContent = totalText;
        badgeEl.hidden = total <= 0;
        if (badgeEl.classList) {
            badgeEl.classList.toggle('bg-[#FF7E67]', pendingApprovals > 0);
            badgeEl.classList.toggle('bg-[#60B2AB]', pendingApprovals === 0);
        }
    });
}

function syncPersistedSidebarFromMain(aside) {
    if (!aside || typeof document === 'undefined') {
        return;
    }

    const main = document.querySelector('[data-sonex-main]');
    if (!main) {
        return;
    }

    // 1. Sync active route attribute (`aria-current="page"`) on persisted nav links
    const activeRoute = main.dataset.activeSidebarRoute || '';
    aside.querySelectorAll('a[data-sidebar-nav-item][data-sidebar-route]').forEach((link) => {
        if (activeRoute && link.dataset.sidebarRoute === activeRoute) {
            link.setAttribute('aria-current', 'page');
        } else {
            link.removeAttribute('aria-current');
        }
    });

    // 2. Sync live unread chat, pending HITL approval, and mobile hamburger badge counts
    applyNotificationBadgeCounts(
        {
            unreadChat: Number(main.dataset.unreadChat || 0),
            pendingApprovals: Number(main.dataset.pendingApprovals || 0),
        },
        document,
    );

    // 3. Sync user profile name / profession / initials (e.g. after editing on Pricing & Privasi)
    if (main.dataset.userName) {
        aside.querySelectorAll('[data-sidebar-user-name]').forEach((el) => {
            el.textContent = main.dataset.userName;
        });
    }
    if (main.dataset.userProfession) {
        aside.querySelectorAll('[data-sidebar-user-profession]').forEach((el) => {
            el.textContent = main.dataset.userProfession;
        });
    }
    if (main.dataset.userInitials) {
        aside.querySelectorAll('[data-sidebar-user-initials]').forEach((el) => {
            el.textContent = main.dataset.userInitials;
        });
    }

    // 4. Keep logout CSRF token synchronized with current page <meta name="csrf-token">
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (csrfToken) {
        aside.querySelectorAll('input[name="_token"]').forEach((input) => {
            input.value = csrfToken;
        });
    }
}

function cleanupSidebarMotion() {
    if (activeSidebarMm) {
        activeSidebarMm.revert();
        activeSidebarMm = null;
    }
    activeAside = null;
    activePillController = null;
    activeIndicatorTarget = null;
}

export function initSidebarMotion() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    const aside = document.querySelector('[data-sonex-sidebar]');
    if (!aside) {
        cleanupSidebarMotion();
        return;
    }

    if (aside === activeAside) {
        // @persist('sonex-sidebar') preserved the exact <aside> DOM node -> sync route/badges & keep pill glide uninterrupted!
        syncPersistedSidebarFromMain(aside);
        activePillController?.onNavigated?.();
        return;
    }

    cleanupSidebarMotion();
    activeAside = aside;

    activeSidebarMm = gsap.matchMedia();

    activeSidebarMm.add(
        SIDEBAR_MEDIA_QUERIES,
        (context) => {
            const { isDesktop, reduceMotion } = context.conditions;
            const cleanups = [];

            const labels = aside.querySelectorAll('[data-sidebar-label]');
            const sections = aside.querySelectorAll('[data-sidebar-section]');
            const chevron = aside.querySelector('[data-sidebar-chevron]');
            const dotBadges = aside.querySelectorAll('[data-sidebar-dot-badge]');
            const navWrappers = aside.querySelectorAll('[data-sidebar-nav-wrapper]');
            const tooltips = aside.querySelectorAll('[data-sidebar-tooltip]');

            if (!isDesktop) {
                gsap.set(aside, { clearProps: 'width' });
                gsap.set(labels, { clearProps: 'opacity,visibility,transform' });
                gsap.set(sections, { clearProps: 'height,opacity,visibility,marginBottom' });
                gsap.set(dotBadges, { autoAlpha: 0, scale: 0 });
                activePillController = bindSidebarActivePill(aside, { reduceMotion, cleanups });
                return () => {
                    activePillController = null;
                    cleanups.forEach((fn) => fn());
                };
            }

            const applyImmediateState = (expanded) => {
                gsap.set(aside, { width: expanded ? WIDTH_EXPANDED : WIDTH_COLLAPSED });
                gsap.set(labels, {
                    autoAlpha: expanded ? 1 : 0,
                    x: expanded ? 0 : -8,
                });
                gsap.set(sections, {
                    height: expanded ? 'auto' : 0,
                    marginBottom: expanded ? 4 : 0,
                    autoAlpha: expanded ? 1 : 0,
                });
                if (chevron) {
                    gsap.set(chevron, { rotation: expanded ? 180 : 0 });
                }
                if (dotBadges.length > 0) {
                    gsap.set(dotBadges, {
                        autoAlpha: expanded ? 0 : 1,
                        scale: expanded ? 0 : 1,
                    });
                }
                if (expanded && tooltips.length > 0) {
                    gsap.set(tooltips, { autoAlpha: 0, x: -10, scale: 0.94 });
                }
            };

            let safeStorage = null;
            try {
                safeStorage = typeof window !== 'undefined' ? window.localStorage : null;
            } catch {
                safeStorage = null;
            }

            const initialExpanded = readPersistedSidebarExpanded({
                storage: safeStorage,
                docExpanded: document.documentElement.dataset.sidebarExpanded,
                asideExpanded: aside.dataset.expanded,
            });
            aside.dataset.expanded = initialExpanded ? 'true' : 'false';
            document.documentElement.dataset.sidebarExpanded = initialExpanded ? '1' : '0';

            // Apply persisted state synchronously BEFORE marking ready -> ZERO flicker on every page switch!
            applyImmediateState(initialExpanded);
            aside.dataset.sidebarReady = 'true';

            const pillController = bindSidebarActivePill(aside, { reduceMotion, cleanups });
            activePillController = pillController;

            let activeToggleTl = null;

            const animateSidebarToggle = (expanded) => {
                aside.dataset.expanded = expanded ? 'true' : 'false';
                document.documentElement.dataset.sidebarExpanded = expanded ? '1' : '0';

                if (activeToggleTl) {
                    activeToggleTl.kill();
                    activeToggleTl = null;
                }

                if (reduceMotion) {
                    applyImmediateState(expanded);
                    pillController.syncPosition({ animate: false });
                    window.dispatchEvent(new CustomEvent('sonex:sidebar-resized'));
                    return;
                }

                // Pause background 3D WebGL ticks briefly so flex-width glide stays locked at 60fps
                window.__sonexThreeBg?.pauseFor?.(320);
                aside.dataset.sidebarToggling = '1';
                aside.style.willChange = 'width';

                if (tooltips.length > 0) {
                    gsap.to(tooltips, { autoAlpha: 0, x: -10, scale: 0.94, duration: 0.1, overwrite: 'auto' });
                }

                const tl = gsap.timeline({
                    onComplete: () => {
                        activeToggleTl = null;
                        delete aside.dataset.sidebarToggling;
                        aside.style.willChange = '';
                        pillController.syncPosition({ animate: false });
                        if (!window.__sonexDashboardAnimating) {
                            window.__sonexThreeBg?.resume?.();
                        }
                        window.dispatchEvent(new CustomEvent('sonex:sidebar-resized'));
                    },
                });
                activeToggleTl = tl;

                const startPillY = pillController.getCurrentPillY?.() ?? null;

                if (expanded) {
                    if (dotBadges.length > 0) {
                        tl.to(dotBadges, { scale: 0, autoAlpha: 0, duration: 0.12, ease: 'power2.in' }, 0);
                    }

                    // Apply section box height once upfront -> single GPU pill glide (zero per-frame vertical layout thrash)
                    if (sections.length > 0) {
                        gsap.set(sections, { height: 'auto', marginBottom: 4, autoAlpha: 0, x: -6 });
                    }
                    pillController.syncPosition({ animate: true, duration: 0.24, fromYOverride: startPillY });

                    tl.to(
                        aside,
                        {
                            width: WIDTH_EXPANDED,
                            duration: 0.26,
                            ease: 'power3.out',
                        },
                        0,
                    );

                    if (chevron) {
                        tl.to(chevron, { rotation: 180, duration: 0.24, ease: 'back.out(1.4)' }, 0);
                    }

                    if (sections.length > 0) {
                        tl.to(
                            sections,
                            {
                                autoAlpha: 1,
                                x: 0,
                                duration: 0.18,
                                ease: 'power3.out',
                                clearProps: 'transform',
                            },
                            0.04,
                        );
                    }

                    if (labels.length > 0) {
                        tl.fromTo(
                            labels,
                            { autoAlpha: 0, x: -8 },
                            {
                                autoAlpha: 1,
                                x: 0,
                                duration: 0.2,
                                stagger: 0.012,
                                ease: 'power3.out',
                            },
                            0.04,
                        );
                    }
                } else {
                    if (labels.length > 0) {
                        tl.to(
                            labels,
                            {
                                autoAlpha: 0,
                                x: -6,
                                duration: 0.1,
                                ease: 'power2.in',
                            },
                            0,
                        );
                    }

                    // Collapse section boxes ONCE upfront and glide pill purely via GPU y (eliminates 60fps height + offsetTop thrashing!)
                    if (sections.length > 0) {
                        gsap.set(sections, { height: 0, marginBottom: 0, autoAlpha: 0 });
                    }
                    pillController.syncPosition({ animate: true, duration: 0.22, fromYOverride: startPillY });

                    tl.to(
                        aside,
                        {
                            width: WIDTH_COLLAPSED,
                            duration: 0.22,
                            ease: 'power3.out',
                        },
                        0.02,
                    );

                    if (chevron) {
                        tl.to(chevron, { rotation: 0, duration: 0.22, ease: 'back.out(1.3)' }, 0.02);
                    }

                    if (dotBadges.length > 0) {
                        tl.to(
                            dotBadges,
                            {
                                scale: 1,
                                autoAlpha: 1,
                                duration: 0.18,
                                ease: 'back.out(1.6)',
                            },
                            0.12,
                        );
                    }
                }
            };

            const onToggleEvent = (event) => {
                const expanded = Boolean(event?.detail?.expanded);
                if (aside.dataset.expanded === (expanded ? 'true' : 'false') && !activeToggleTl) {
                    return;
                }
                animateSidebarToggle(expanded);
            };

            window.addEventListener('sonex:sidebar-toggle', onToggleEvent);
            cleanups.push(() => {
                window.removeEventListener('sonex:sidebar-toggle', onToggleEvent);
                activeToggleTl?.kill();
            });

            navWrappers.forEach((wrapper) => {
                bindNavItemMotion(wrapper, aside, { reduceMotion, cleanups });
            });

            return () => {
                activePillController = null;
                cleanups.forEach((fn) => fn());
            };
        },
        aside,
    );
}

let activeSolveMm = null;
let activeSolveAside = null;

export function initSolveDrawerMotion() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    const drawer = document.querySelector('[data-solve-drawer]');
    if (!drawer) {
        if (activeSolveMm) {
            activeSolveMm.revert();
            activeSolveMm = null;
        }
        activeSolveAside = null;
        return;
    }

    if (drawer === activeSolveAside) {
        // Same element after a Livewire navigation: Alpine may have reset x-data, so make
        // sure the visual state matches data-open instead of keeping a stale transform.
        const shouldBeOpen = drawer.dataset.open === 'true';
        const isXlNow = window.matchMedia('(min-width: 1280px)').matches;
        const staleCard = drawer.querySelector('[data-solve-drawer-card]');
        if (isXlNow) {
            gsap.set(drawer, { width: shouldBeOpen ? 400 : 0, x: 0, xPercent: 0 });
        } else {
            const x = Number(gsap.getProperty(drawer, 'x')) || 0;
            const expected = shouldBeOpen ? 0 : window.innerWidth;
            if (Math.abs(x - expected) > 1) {
                gsap.set(drawer, { x: expected, xPercent: 0 });
            }
        }
        if (staleCard) {
            gsap.set(staleCard, { clearProps: 'transform,opacity,visibility' });
        }
        return;
    }

    if (activeSolveMm) {
        activeSolveMm.revert();
        activeSolveMm = null;
    }
    activeSolveAside = drawer;

    const card = drawer.querySelector('[data-solve-drawer-card]');
    if (!card) {
        return;
    }
    const header = card.querySelector('[data-solve-header]');
    const body = card.querySelector('[data-solve-body]');
    const backdrop = document.querySelector('[data-solve-backdrop]');
    const innerSections = [header, body].filter(Boolean);

    activeSolveMm = gsap.matchMedia();

    activeSolveMm.add(
        SOLVE_DRAWER_MEDIA_QUERIES,
        (context) => {
            const { isXl, reduceMotion } = context.conditions;
            const DESKTOP_WIDTH = 400; // 396px card + 4px hard ink shadow clearance
            const OPEN_DURATION = 0.32;
            const CLOSE_DURATION = 0.26;
            const backdropBlur = backdrop?.querySelector('[data-solve-backdrop-blur]') || null;

            let activeTl = null;

            const slideDistance = () => {
                const isXlNow = window.matchMedia('(min-width: 1280px)').matches;
                return isXlNow ? 400 : window.innerWidth;
            };

            const setBackdropState = (open) => {
                if (!backdrop) {
                    return;
                }
                gsap.set(backdrop, { autoAlpha: open ? 1 : 0, pointerEvents: open ? 'auto' : 'none' });
                if (backdropBlur) {
                    gsap.set(backdropBlur, { autoAlpha: open ? 1 : 0 });
                }
            };

            const setClosedState = () => {
                if (isXl) {
                    gsap.set(drawer, { width: 0, x: 0, xPercent: 0, autoAlpha: 1, pointerEvents: 'none' });
                    gsap.set(card, { autoAlpha: 0, x: 28, scale: 0.985, transformOrigin: 'right center' });
                } else {
                    gsap.set(drawer, { clearProps: 'width' });
                    gsap.set(drawer, { x: slideDistance(), xPercent: 0, autoAlpha: 1, pointerEvents: 'none' });
                    gsap.set(card, { clearProps: 'transform,opacity,visibility' });
                }
                if (innerSections.length > 0) {
                    gsap.set(innerSections, { autoAlpha: 0, y: 0 });
                }
                setBackdropState(false);
            };

            const setOpenState = () => {
                if (isXl) {
                    gsap.set(drawer, { width: DESKTOP_WIDTH, x: 0, xPercent: 0, autoAlpha: 1, pointerEvents: 'auto' });
                    gsap.set(card, { autoAlpha: 1, x: 0, scale: 1, transformOrigin: 'right center' });
                } else {
                    gsap.set(drawer, { clearProps: 'width' });
                    gsap.set(drawer, { x: 0, xPercent: 0, autoAlpha: 1, pointerEvents: 'auto' });
                    gsap.set(card, { clearProps: 'transform,opacity,visibility' });
                }
                if (innerSections.length > 0) {
                    gsap.set(innerSections, { autoAlpha: 1, y: 0 });
                }
                setBackdropState(true);
            };

            if (drawer.dataset.open === 'true') {
                setOpenState();
            } else {
                setClosedState();
            }
            drawer.dataset.gsapReady = '1';

            const animateDrawer = (open) => {
                if (activeTl) {
                    activeTl.kill();
                    activeTl = null;
                }
                gsap.killTweensOf([drawer, card, ...innerSections, backdrop, backdropBlur].filter(Boolean));

                if (reduceMotion) {
                    if (open) {
                        setOpenState();
                    } else {
                        setClosedState();
                    }
                    return;
                }

                drawer.style.pointerEvents = open ? 'auto' : 'none';
                drawer.style.willChange = isXl ? 'width' : 'transform';
                card.style.willChange = 'transform, opacity';
                window.__sonexThreeBg?.pauseFor(open ? 380 : 320);

                const duration = open ? OPEN_DURATION : CLOSE_DURATION;
                const ease = open ? SOLVE_OPEN_EASE : SOLVE_CLOSE_EASE;

                const tl = gsap.timeline({
                    onComplete: () => {
                        activeTl = null;
                        drawer.style.willChange = '';
                        card.style.willChange = '';
                        drawer.style.pointerEvents = open ? 'auto' : 'none';
                        if (!open) {
                            setClosedState();
                        }
                    },
                });
                activeTl = tl;

                if (isXl) {
                    gsap.set(drawer, { autoAlpha: 1, x: 0, xPercent: 0 });
                    if (open) {
                        const cardOpacity = Number(gsap.getProperty(card, 'opacity')) || 0;
                        if (cardOpacity < 0.05) {
                            gsap.set(card, { x: 28, scale: 0.985, autoAlpha: 0, transformOrigin: 'right center' });
                            if (header) {
                                gsap.set(header, { autoAlpha: 0, y: -6 });
                            }
                            if (body) {
                                gsap.set(body, { autoAlpha: 0, y: 10 });
                            }
                        }

                        tl.addLabel('open', 0)
                            .to(drawer, { width: DESKTOP_WIDTH, duration, ease }, 'open')
                            .to(card, { autoAlpha: 1, x: 0, scale: 1, duration: duration * 0.92, ease }, 'open+=' + (duration * 0.04).toFixed(3));

                        if (header) {
                            tl.to(
                                header,
                                { autoAlpha: 1, y: 0, duration: duration * 0.55, ease: 'power3.out' },
                                'open+=' + (duration * 0.18).toFixed(3),
                            );
                        }

                        if (body) {
                            tl.to(
                                body,
                                { autoAlpha: 1, y: 0, duration: duration * 0.7, ease: 'power3.out' },
                                'open+=' + (duration * 0.27).toFixed(3),
                            );
                        }
                    } else {
                        tl.addLabel('close', 0);

                        if (innerSections.length > 0) {
                            tl.to(
                                innerSections,
                                { autoAlpha: 0, y: 4, duration: duration * 0.42, ease: 'power2.in' },
                                'close',
                            );
                        }

                        tl.to(drawer, { width: 0, duration, ease }, 'close+=' + (duration * 0.08).toFixed(3)).to(
                            card,
                            {
                                autoAlpha: 0,
                                x: 26,
                                scale: 0.985,
                                transformOrigin: 'right center',
                                duration: duration * 0.86,
                                ease,
                            },
                            'close',
                        );
                    }
                } else {
                    tl.to(drawer, { x: open ? 0 : slideDistance(), xPercent: 0, duration, ease }, 0);

                    if (open) {
                        const openTargets = [header, body].filter(Boolean);
                        if (openTargets.length > 0) {
                            tl.fromTo(
                                openTargets,
                                { autoAlpha: 0, y: 14 },
                                {
                                    autoAlpha: 1,
                                    y: 0,
                                    duration: duration * 0.55,
                                    ease: 'power2.out',
                                    stagger: duration * 0.12,
                                },
                                duration * 0.22,
                            );
                        }
                    } else if (innerSections.length > 0) {
                        tl.to(innerSections, { autoAlpha: 0, y: 4, duration: duration * 0.35, ease: 'power2.in' }, 0);
                    }

                    if (backdrop) {
                        tl.to(backdrop, { autoAlpha: open ? 1 : 0, duration: duration * 0.9, ease }, 0);
                    }
                    if (backdropBlur) {
                        tl.to(backdropBlur, { autoAlpha: open ? 1 : 0, duration: duration * 0.9, ease }, 0);
                    }
                }
            };

            const onToggle = (event) => {
                animateDrawer(Boolean(event?.detail?.open));
            };

            window.addEventListener('sonex:solve-drawer-before-toggle', onToggle);

            return () => {
                window.removeEventListener('sonex:solve-drawer-before-toggle', onToggle);
                activeTl?.kill();
                activeTl = null;
                gsap.killTweensOf([drawer, card, ...innerSections, backdrop].filter(Boolean));
                drawer.style.willChange = '';
                card.style.willChange = '';
            };
        },
        drawer,
    );
}

let notificationSyncInitialized = false;
let notificationPollInFlight = false;

function fetchLiveNotificationCounts() {
    if (typeof document === 'undefined' || typeof fetch !== 'function') {
        return;
    }
    if (document.hidden || notificationPollInFlight) {
        return;
    }

    const url = document.querySelector('[data-sonex-main]')?.dataset?.notificationsUrl || '';
    if (!url) {
        return;
    }

    notificationPollInFlight = true;
    fetch(url, {
        method: 'GET',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    })
        .then((res) => (res.ok ? res.json() : null))
        .then((data) => {
            if (data && typeof data === 'object') {
                applyNotificationBadgeCounts(data, document);
            }
        })
        .catch(() => {})
        .finally(() => {
            notificationPollInFlight = false;
        });
}

function initLiveNotificationBadgeSync() {
    if (notificationSyncInitialized || typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }
    notificationSyncInitialized = true;

    window.addEventListener('sonex-notification-counts', (event) => {
        applyNotificationBadgeCounts(event?.detail, document);
    });

    window.addEventListener('approval-completed', () => {
        fetchLiveNotificationCounts();
    });

    window.addEventListener('sonex:refresh-badges', () => {
        fetchLiveNotificationCounts();
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            fetchLiveNotificationCounts();
        }
    });

    window.setInterval(() => {
        // Skip redundant background badge poll while on /chat (pollRoom already pushes live counts via sonex-notification-counts)
        if (window.location?.pathname?.startsWith('/chat')) {
            return;
        }
        fetchLiveNotificationCounts();
    }, 8000);
}

if (typeof document !== 'undefined') {
    let solveDrawerNavTimer = null;

    const scheduleSolveDrawerInit = () => {
        if (solveDrawerNavTimer !== null && typeof window !== 'undefined') {
            window.clearTimeout(solveDrawerNavTimer);
            solveDrawerNavTimer = null;
        }
        // Pre-paint CSS already keeps Solve drawer hidden until [data-gsap-ready='1'];
        // deferring gsap.matchMedia teardown/setup off frame 0 keeps SPA transitions locked at 60fps.
        if (typeof window !== 'undefined') {
            solveDrawerNavTimer = window.setTimeout(() => {
                solveDrawerNavTimer = null;
                initSolveDrawerMotion();
            }, 220);
        } else {
            initSolveDrawerMotion();
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSidebarMotion, { once: true });
        document.addEventListener('DOMContentLoaded', initSolveDrawerMotion, { once: true });
        document.addEventListener('DOMContentLoaded', initLiveNotificationBadgeSync, { once: true });
    } else {
        initSidebarMotion();
        initSolveDrawerMotion();
        initLiveNotificationBadgeSync();
    }

    // If user clicks Tanya Solve before the 220ms post-navigation defer completes, initialize eagerly!
    window.addEventListener(
        'sonex:solve-drawer-before-toggle',
        () => {
            if (solveDrawerNavTimer !== null) {
                window.clearTimeout(solveDrawerNavTimer);
                solveDrawerNavTimer = null;
                initSolveDrawerMotion();
            }
        },
        true,
    );

    document.addEventListener('livewire:navigating', () => {
        if (solveDrawerNavTimer !== null && typeof window !== 'undefined') {
            window.clearTimeout(solveDrawerNavTimer);
            solveDrawerNavTimer = null;
        }
    });
    document.addEventListener('livewire:navigated', initSidebarMotion);
    document.addEventListener('livewire:navigated', scheduleSolveDrawerInit);
}
