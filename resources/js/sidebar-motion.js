import gsap from 'gsap';
import { CustomEase } from 'gsap/CustomEase';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(CustomEase, ScrollTrigger);

const SOLVE_OPEN_EASE = CustomEase.create('sonexSolveOpen', '0.22, 1, 0.36, 1');
const SOLVE_CLOSE_EASE = CustomEase.create('sonexSolveClose', '0.32, 0.72, 0, 1');

const WIDTH_COLLAPSED = 70;
const WIDTH_EXPANDED = 240;
export const SIDEBAR_STORAGE_KEY = 'sonex_sidebar_expanded';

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
let lastActiveNavOffsetTop = null;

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

function animateActiveIndicatorGlide(aside, { reduceMotion }) {
    const activeLink = aside.querySelector('[data-sidebar-nav-item][aria-current="page"]');
    if (!activeLink) {
        return;
    }

    const currentTop = activeLink.getBoundingClientRect().top;
    const prevTop = lastActiveNavOffsetTop;
    lastActiveNavOffsetTop = currentTop;

    if (reduceMotion || prevTop === null) {
        return;
    }

    const deltaY = prevTop - currentTop;
    if (Math.abs(deltaY) < 4 || Math.abs(deltaY) > 520) {
        return;
    }

    activeIndicatorTl?.kill();
    const activeIcon = activeLink.querySelector('[data-sidebar-icon]');
    const activeLabel = activeLink.querySelector('[data-sidebar-label]');

    const tl = gsap.timeline({
        onComplete: () => {
            if (activeIndicatorTl === tl) {
                activeIndicatorTl = null;
            }
        },
    });
    activeIndicatorTl = tl;

    tl.fromTo(
        activeLink,
        { y: gsap.utils.clamp(-12, 12, deltaY * 0.12) },
        {
            y: 0,
            duration: 0.36,
            ease: 'power3.out',
            clearProps: 'transform',
        },
        0,
    );

    if (activeIcon) {
        tl.fromTo(
            activeIcon,
            { scale: 0.9 },
            {
                scale: 1,
                duration: 0.3,
                ease: 'power3.out',
                clearProps: 'transform',
            },
            0.02,
        );
    }

    if (activeLabel && isSidebarExpanded(aside)) {
        tl.fromTo(
            activeLabel,
            { x: -5 },
            {
                x: 0,
                duration: 0.3,
                ease: 'power3.out',
                clearProps: 'transform',
            },
            0.03,
        );
    }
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

function cleanupSidebarMotion() {
    if (activeSidebarMm) {
        activeSidebarMm.revert();
        activeSidebarMm = null;
    }
    activeAside = null;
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
                return () => {};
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

            animateActiveIndicatorGlide(aside, { reduceMotion });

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
                    window.dispatchEvent(new CustomEvent('sonex:sidebar-resized'));
                    return;
                }

                // Pause background 3D WebGL ticks briefly so flex-width glide stays locked at 60fps
                window.__sonexThreeBg?.pauseFor?.(360);
                aside.style.willChange = 'width';

                if (tooltips.length > 0) {
                    gsap.to(tooltips, { autoAlpha: 0, x: -10, scale: 0.94, duration: 0.1, overwrite: 'auto' });
                }

                const tl = gsap.timeline({
                    onComplete: () => {
                        activeToggleTl = null;
                        aside.style.willChange = '';
                        window.__sonexThreeBg?.resume?.();
                        window.dispatchEvent(new CustomEvent('sonex:sidebar-resized'));
                    },
                });
                activeToggleTl = tl;

                if (expanded) {
                    if (dotBadges.length > 0) {
                        tl.to(dotBadges, { scale: 0, autoAlpha: 0, duration: 0.12, ease: 'power2.in' }, 0);
                    }

                    // Apply section box height once upfront (avoids per-frame vertical layout thrash)
                    if (sections.length > 0) {
                        gsap.set(sections, { height: 'auto', marginBottom: 4, autoAlpha: 0, x: -6 });
                    }

                    tl.to(
                        aside,
                        {
                            width: WIDTH_EXPANDED,
                            duration: 0.28,
                            ease: 'power3.out',
                        },
                        0,
                    );

                    if (chevron) {
                        tl.to(chevron, { rotation: 180, duration: 0.26, ease: 'back.out(1.4)' }, 0);
                    }

                    if (sections.length > 0) {
                        tl.to(
                            sections,
                            {
                                autoAlpha: 1,
                                x: 0,
                                duration: 0.2,
                                ease: 'power3.out',
                                clearProps: 'transform',
                            },
                            0.05,
                        );
                    }

                    if (labels.length > 0) {
                        tl.fromTo(
                            labels,
                            { autoAlpha: 0, x: -8 },
                            {
                                autoAlpha: 1,
                                x: 0,
                                duration: 0.22,
                                stagger: 0.014,
                                ease: 'power3.out',
                            },
                            0.05,
                        );
                    }
                } else {
                    if (labels.length > 0) {
                        tl.to(
                            labels,
                            {
                                autoAlpha: 0,
                                x: -6,
                                duration: 0.11,
                                ease: 'power2.in',
                            },
                            0,
                        );
                    }

                    if (sections.length > 0) {
                        tl.to(
                            sections,
                            {
                                autoAlpha: 0,
                                duration: 0.1,
                                ease: 'power2.in',
                                onComplete: () => {
                                    if (!isSidebarExpanded(aside)) {
                                        gsap.set(sections, { height: 0, marginBottom: 0 });
                                    }
                                },
                            },
                            0,
                        );
                    }

                    tl.to(
                        aside,
                        {
                            width: WIDTH_COLLAPSED,
                            duration: 0.24,
                            ease: 'power3.out',
                        },
                        0.03,
                    );

                    if (chevron) {
                        tl.to(chevron, { rotation: 0, duration: 0.24, ease: 'back.out(1.3)' }, 0.03);
                    }

                    if (dotBadges.length > 0) {
                        tl.to(
                            dotBadges,
                            {
                                scale: 1,
                                autoAlpha: 1,
                                duration: 0.2,
                                ease: 'back.out(1.6)',
                            },
                            0.14,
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
    const innerSections = [header, body].filter(Boolean);

    activeSolveMm = gsap.matchMedia();

    activeSolveMm.add(
        SOLVE_DRAWER_MEDIA_QUERIES,
        (context) => {
            const { isXl, reduceMotion } = context.conditions;
            const DESKTOP_WIDTH = 400; // 396px card + 4px hard ink shadow clearance
            const DESKTOP_MARGIN_RIGHT = 12;

            let activeTl = null;

            const setClosedState = () => {
                if (isXl) {
                    gsap.set(drawer, {
                        width: 0,
                        marginRight: 0,
                        x: 0,
                        xPercent: 0,
                        autoAlpha: 1,
                        pointerEvents: 'none',
                    });
                    gsap.set(card, { autoAlpha: 0, x: 28, scale: 0.985, transformOrigin: 'right center' });
                } else {
                    gsap.set(drawer, { clearProps: 'width,marginRight' });
                    gsap.set(drawer, { x: 0, xPercent: 100, autoAlpha: 0, pointerEvents: 'none' });
                    gsap.set(card, { clearProps: 'transform,opacity,visibility' });
                }
                if (innerSections.length > 0) {
                    gsap.set(innerSections, { autoAlpha: 0, y: 0 });
                }
            };

            const setOpenState = () => {
                if (isXl) {
                    gsap.set(drawer, {
                        width: DESKTOP_WIDTH,
                        marginRight: DESKTOP_MARGIN_RIGHT,
                        x: 0,
                        xPercent: 0,
                        autoAlpha: 1,
                        pointerEvents: 'auto',
                    });
                    gsap.set(card, { autoAlpha: 1, x: 0, scale: 1 });
                    gsap.set(card, { clearProps: 'transform' });
                } else {
                    gsap.set(drawer, { clearProps: 'width,marginRight' });
                    gsap.set(drawer, { x: 0, xPercent: 0, autoAlpha: 1, pointerEvents: 'auto' });
                    gsap.set(card, { clearProps: 'transform,opacity,visibility' });
                }
                if (innerSections.length > 0) {
                    gsap.set(innerSections, { clearProps: 'transform,opacity,visibility' });
                }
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
                gsap.killTweensOf([drawer, card, ...innerSections]);

                if (reduceMotion) {
                    if (open) {
                        setOpenState();
                    } else {
                        setClosedState();
                    }
                    return;
                }

                drawer.style.pointerEvents = open ? 'auto' : 'none';
                drawer.style.willChange = isXl ? 'width, margin-right' : 'transform';
                card.style.willChange = 'transform, opacity';
                window.__sonexThreeBg?.pauseFor?.(open ? 520 : 400);

                const tl = gsap.timeline({
                    onComplete: () => {
                        activeTl = null;
                        drawer.style.willChange = '';
                        card.style.willChange = '';
                        window.__sonexThreeBg?.resume?.();
                        if (open) {
                            if (innerSections.length > 0) {
                                gsap.set(innerSections, { clearProps: 'transform,opacity,visibility' });
                            }
                            gsap.set(card, { clearProps: 'transform' });
                        } else {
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
                            .to(
                                drawer,
                                {
                                    width: DESKTOP_WIDTH,
                                    marginRight: DESKTOP_MARGIN_RIGHT,
                                    duration: 0.48,
                                    ease: SOLVE_OPEN_EASE,
                                },
                                'open',
                            )
                            .to(
                                card,
                                {
                                    autoAlpha: 1,
                                    x: 0,
                                    scale: 1,
                                    duration: 0.44,
                                    ease: SOLVE_OPEN_EASE,
                                },
                                'open+=0.02',
                            );

                        if (header) {
                            tl.to(
                                header,
                                {
                                    autoAlpha: 1,
                                    y: 0,
                                    duration: 0.3,
                                    ease: 'power3.out',
                                },
                                'open+=0.09',
                            );
                        }

                        if (body) {
                            tl.to(
                                body,
                                {
                                    autoAlpha: 1,
                                    y: 0,
                                    duration: 0.36,
                                    ease: 'power3.out',
                                },
                                'open+=0.13',
                            );
                        }
                    } else {
                        tl.addLabel('close', 0);

                        if (innerSections.length > 0) {
                            tl.to(
                                innerSections,
                                {
                                    autoAlpha: 0,
                                    y: 4,
                                    duration: 0.14,
                                    ease: 'power2.in',
                                },
                                'close',
                            );
                        }

                        tl.to(
                            card,
                            {
                                autoAlpha: 0,
                                x: 26,
                                scale: 0.985,
                                transformOrigin: 'right center',
                                duration: 0.22,
                                ease: 'power2.in',
                            },
                            'close',
                        ).to(
                            drawer,
                            {
                                width: 0,
                                marginRight: 0,
                                duration: 0.34,
                                ease: SOLVE_CLOSE_EASE,
                            },
                            'close+=0.04',
                        );
                    }
                } else if (open) {
                    gsap.set(drawer, { clearProps: 'width,marginRight' });
                    gsap.set(drawer, { autoAlpha: 1 });
                    gsap.set(card, { autoAlpha: 1, x: 0, scale: 1 });
                    if (header) {
                        gsap.set(header, { autoAlpha: 0, y: -6 });
                    }
                    if (body) {
                        gsap.set(body, { autoAlpha: 0, y: 10 });
                    }

                    tl.addLabel('open', 0).to(
                        drawer,
                        {
                            x: 0,
                            xPercent: 0,
                            duration: 0.42,
                            ease: SOLVE_OPEN_EASE,
                        },
                        'open',
                    );

                    if (header) {
                        tl.to(header, { autoAlpha: 1, y: 0, duration: 0.26, ease: 'power3.out' }, 'open+=0.1');
                    }
                    if (body) {
                        tl.to(body, { autoAlpha: 1, y: 0, duration: 0.32, ease: 'power3.out' }, 'open+=0.14');
                    }
                } else {
                    tl.addLabel('close', 0).to(
                        drawer,
                        {
                            x: 0,
                            xPercent: 100,
                            duration: 0.32,
                            ease: SOLVE_CLOSE_EASE,
                        },
                        'close',
                    );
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
                gsap.killTweensOf([drawer, card, ...innerSections]);
                drawer.style.willChange = '';
                card.style.willChange = '';
            };
        },
        drawer,
    );
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSidebarMotion, { once: true });
        document.addEventListener('DOMContentLoaded', initSolveDrawerMotion, { once: true });
    } else {
        initSidebarMotion();
        initSolveDrawerMotion();
    }

    document.addEventListener('livewire:navigated', initSidebarMotion);
    document.addEventListener('livewire:navigated', initSolveDrawerMotion);
}
