import gsap from 'gsap';
import { CustomEase } from 'gsap/CustomEase';
import { animate, hover, press, stagger } from 'motion';

gsap.registerPlugin(CustomEase);

const SOLVE_OPEN_EASE = CustomEase.create('sonexSolveOpen', '0.22, 1, 0.36, 1');
const SOLVE_CLOSE_EASE = CustomEase.create('sonexSolveClose', '0.32, 0.72, 0, 1');

const WIDTH_COLLAPSED = 70;
const WIDTH_EXPANDED = 240;
export const SIDEBAR_STORAGE_KEY = 'sonex_sidebar_expanded';

const SIDEBAR_EASE = [0.22, 1, 0.36, 1];
const SIDEBAR_SPRING = { type: 'spring', stiffness: 260, damping: 22, mass: 0.9 };
const ICON_SPRING = { type: 'spring', stiffness: 320, damping: 16, mass: 0.8 };

let activeAside = null;
let activeCleanups = [];
let desktopMq = null;
let reduceMq = null;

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

function setStyles(elements, styles) {
    if (!elements) {
        return;
    }
    const list = typeof elements.length === 'number' && !elements.style ? Array.from(elements) : [elements];
    list.forEach((el) => {
        if (!el?.style) {
            return;
        }
        Object.entries(styles).forEach(([key, value]) => {
            if (value === null) {
                el.style.removeProperty(key);
            } else {
                el.style[key] = value;
            }
        });
    });
}

function bindNavItemMotion(wrapper, aside, { reduceMotion, cleanups }) {
    const link = wrapper.querySelector('[data-sidebar-nav-item]');
    const icon = wrapper.querySelector('[data-sidebar-icon]');
    const tooltip = wrapper.querySelector('[data-sidebar-tooltip]');

    if (!link) {
        return;
    }

    if (tooltip) {
        setStyles(tooltip, {
            opacity: '0',
            visibility: 'hidden',
            transform: 'translate3d(-10px, 0, 0) scale(0.94)',
        });
    }

    const showTooltip = () => {
        if (!tooltip || isSidebarExpanded(aside)) {
            return;
        }
        tooltip.style.visibility = 'visible';
        if (reduceMotion) {
            tooltip.style.opacity = '1';
            tooltip.style.transform = 'translate3d(0, 0, 0) scale(1)';
            return;
        }
        animate(
            tooltip,
            { opacity: 1, x: 0, scale: 1 },
            { duration: 0.24, ease: SIDEBAR_EASE },
        );
    };

    const hideTooltip = () => {
        if (!tooltip) {
            return;
        }
        if (reduceMotion) {
            tooltip.style.opacity = '0';
            tooltip.style.visibility = 'hidden';
            return;
        }
        animate(
            tooltip,
            { opacity: 0, x: -10, scale: 0.94 },
            { duration: 0.18, ease: [0.4, 0, 1, 1] },
        ).finished?.finally?.(() => {
            if (tooltip.style.opacity === '0') {
                tooltip.style.visibility = 'hidden';
            }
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

    const stopHover = hover(wrapper, () => {
        if (isSidebarExpanded(aside)) {
            animate(link, { x: 3, scale: 1 }, { ...SIDEBAR_SPRING });
        } else {
            animate(link, { x: 0, scale: 1.05 }, { ...SIDEBAR_SPRING });
        }
        if (icon) {
            animate(icon, { scale: 1.12, rotate: -6 }, { ...ICON_SPRING });
        }
        showTooltip();

        return () => {
            animate(link, { x: 0, scale: 1 }, { ...SIDEBAR_SPRING });
            if (icon) {
                animate(icon, { scale: 1, rotate: 0 }, { ...ICON_SPRING });
            }
            hideTooltip();
        };
    });

    const stopPress = press(link, () => {
        animate(link, { scale: 0.94 }, { duration: 0.11, ease: SIDEBAR_EASE });
        if (icon) {
            animate(icon, { scale: 0.9 }, { duration: 0.11, ease: SIDEBAR_EASE });
        }
        return () => {
            animate(link, { scale: isSidebarExpanded(aside) ? 1 : 1.04 }, { ...SIDEBAR_SPRING });
            if (icon) {
                animate(icon, { scale: 1 }, { ...ICON_SPRING });
            }
        };
    });

    link.addEventListener('focus', showTooltip);
    link.addEventListener('blur', hideTooltip);

    cleanups.push(() => {
        stopHover();
        stopPress();
        link.removeEventListener('focus', showTooltip);
        link.removeEventListener('blur', hideTooltip);
    });
}

function cleanupSidebarMotion() {
    while (activeCleanups.length > 0) {
        const fn = activeCleanups.pop();
        try {
            fn?.();
        } catch {
            // Ignore cleanup errors
        }
    }
    activeAside = null;
}

function setupSidebar() {
    const aside = document.querySelector('[data-sonex-sidebar]');
    if (!aside) {
        cleanupSidebarMotion();
        return;
    }

    cleanupSidebarMotion();
    activeAside = aside;

    const isDesktop = typeof window.matchMedia === 'function'
        ? window.matchMedia('(min-width: 1024px)').matches
        : true;
    const reduceMotion = typeof window.matchMedia === 'function'
        ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
        : false;

    const labels = Array.from(aside.querySelectorAll('[data-sidebar-label]'));
    const sections = Array.from(aside.querySelectorAll('[data-sidebar-section]'));
    const chevron = aside.querySelector('[data-sidebar-chevron]');
    const dotBadges = Array.from(aside.querySelectorAll('[data-sidebar-dot-badge]'));
    const navWrappers = Array.from(aside.querySelectorAll('[data-sidebar-nav-wrapper]'));
    const tooltips = Array.from(aside.querySelectorAll('[data-sidebar-tooltip]'));

    if (!isDesktop) {
        setStyles(aside, { width: null });
        setStyles(labels, { opacity: null, visibility: null, transform: null });
        setStyles(sections, { height: null, opacity: null, visibility: null, 'margin-bottom': null });
        setStyles(dotBadges, { opacity: '0', visibility: 'hidden', transform: 'scale(0)' });
        return;
    }

    const applyImmediateState = (expanded) => {
        aside.style.width = `${expanded ? WIDTH_EXPANDED : WIDTH_COLLAPSED}px`;
        setStyles(labels, {
            opacity: expanded ? '1' : '0',
            visibility: expanded ? 'visible' : 'hidden',
            transform: expanded ? 'translate3d(0, 0, 0)' : 'translate3d(-8px, 0, 0)',
        });
        setStyles(sections, {
            height: expanded ? 'auto' : '0px',
            marginBottom: expanded ? '4px' : '0px',
            opacity: expanded ? '1' : '0',
            visibility: expanded ? 'visible' : 'hidden',
        });
        if (chevron) {
            chevron.style.transform = `rotate(${expanded ? 180 : 0}deg)`;
        }
        setStyles(dotBadges, {
            opacity: expanded ? '0' : '1',
            visibility: expanded ? 'hidden' : 'visible',
            transform: expanded ? 'scale(0)' : 'scale(1)',
        });
        if (expanded) {
            setStyles(tooltips, {
                opacity: '0',
                visibility: 'hidden',
                transform: 'translate3d(-10px, 0, 0) scale(0.94)',
            });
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

    let activeAnims = [];
    const stopActiveAnims = () => {
        while (activeAnims.length > 0) {
            activeAnims.pop()?.stop?.();
        }
    };

    const animateSidebarToggle = (expanded) => {
        aside.dataset.expanded = expanded ? 'true' : 'false';
        document.documentElement.dataset.sidebarExpanded = expanded ? '1' : '0';
        stopActiveAnims();

        if (reduceMotion) {
            applyImmediateState(expanded);
            window.dispatchEvent(new CustomEvent('sonex:sidebar-resized'));
            return;
        }

        if (tooltips.length > 0) {
            setStyles(tooltips, { opacity: '0', visibility: 'hidden' });
        }

        if (expanded) {
            if (dotBadges.length > 0) {
                activeAnims.push(
                    animate(dotBadges, { scale: 0, opacity: 0 }, { duration: 0.14, ease: [0.4, 0, 1, 1] }),
                );
                dotBadges.forEach((b) => {
                    window.setTimeout(() => {
                        if (isSidebarExpanded(aside)) {
                            b.style.visibility = 'hidden';
                        }
                    }, 150);
                });
            }

            const widthAnim = animate(
                aside,
                { width: `${WIDTH_EXPANDED}px` },
                { duration: 0.36, ease: SIDEBAR_EASE },
            );
            widthAnim.finished?.finally?.(() => {
                window.dispatchEvent(new CustomEvent('sonex:sidebar-resized'));
            });
            activeAnims.push(widthAnim);

            if (chevron) {
                activeAnims.push(animate(chevron, { rotate: 180 }, { ...SIDEBAR_SPRING }));
            }

            if (sections.length > 0) {
                setStyles(sections, { height: 'auto', marginBottom: '4px', visibility: 'visible' });
                activeAnims.push(
                    animate(sections, { opacity: [0, 1] }, { duration: 0.24, delay: 0.06, ease: SIDEBAR_EASE }),
                );
            }

            if (labels.length > 0) {
                setStyles(labels, { visibility: 'visible' });
                activeAnims.push(
                    animate(
                        labels,
                        { opacity: [0, 1], x: [-10, 0] },
                        {
                            duration: 0.26,
                            delay: stagger(0.018, { startDelay: 0.08 }),
                            ease: SIDEBAR_EASE,
                        },
                    ),
                );
            }
        } else {
            if (labels.length > 0) {
                const labelAnim = animate(
                    labels,
                    { opacity: 0, x: -8 },
                    { duration: 0.13, ease: [0.4, 0, 1, 1] },
                );
                labelAnim.finished?.finally?.(() => {
                    if (!isSidebarExpanded(aside)) {
                        setStyles(labels, { visibility: 'hidden' });
                    }
                });
                activeAnims.push(labelAnim);
            }

            if (sections.length > 0) {
                const secAnim = animate(
                    sections,
                    { opacity: 0, marginBottom: '0px' },
                    { duration: 0.16, delay: 0.03, ease: SIDEBAR_EASE },
                );
                secAnim.finished?.finally?.(() => {
                    if (!isSidebarExpanded(aside)) {
                        setStyles(sections, { height: '0px', visibility: 'hidden' });
                    }
                });
                activeAnims.push(secAnim);
            }

            const widthAnim = animate(
                aside,
                { width: `${WIDTH_COLLAPSED}px` },
                { duration: 0.3, delay: 0.05, ease: SIDEBAR_EASE },
            );
            widthAnim.finished?.finally?.(() => {
                window.dispatchEvent(new CustomEvent('sonex:sidebar-resized'));
            });
            activeAnims.push(widthAnim);

            if (chevron) {
                activeAnims.push(animate(chevron, { rotate: 0 }, { ...SIDEBAR_SPRING }));
            }

            if (dotBadges.length > 0) {
                setStyles(dotBadges, { visibility: 'visible' });
                activeAnims.push(
                    animate(
                        dotBadges,
                        { scale: [0, 1.12, 1], opacity: [0, 1] },
                        { duration: 0.28, delay: 0.2, ease: SIDEBAR_EASE },
                    ),
                );
            }
        }
    };

    const onToggleEvent = (event) => {
        const expanded = Boolean(event?.detail?.expanded);
        if (aside.dataset.expanded === (expanded ? 'true' : 'false') && activeAnims.length === 0) {
            return;
        }
        animateSidebarToggle(expanded);
    };

    window.addEventListener('sonex:sidebar-toggle', onToggleEvent);
    activeCleanups.push(() => {
        window.removeEventListener('sonex:sidebar-toggle', onToggleEvent);
        stopActiveAnims();
    });

    navWrappers.forEach((wrapper) => {
        bindNavItemMotion(wrapper, aside, { reduceMotion, cleanups: activeCleanups });
    });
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

    setupSidebar();

    if (!desktopMq && typeof window.matchMedia === 'function') {
        desktopMq = window.matchMedia('(min-width: 1024px)');
        desktopMq.addEventListener?.('change', setupSidebar);
    }
    if (!reduceMq && typeof window.matchMedia === 'function') {
        reduceMq = window.matchMedia('(prefers-reduced-motion: reduce)');
        reduceMq.addEventListener?.('change', setupSidebar);
    }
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
        {
            isXl: '(min-width: 1280px)',
            reduceMotion: '(prefers-reduced-motion: reduce)',
        },
        (context) => {
            const { isXl, reduceMotion } = context.conditions;
            const DESKTOP_WIDTH = 400; // 396px card + 4px hard ink shadow clearance
            const DESKTOP_MARGIN_RIGHT = 12;

            let activeTl = null;

            const setClosedState = () => {
                if (isXl) {
                    gsap.set(drawer, { width: 0, marginRight: 0, x: 0, xPercent: 0, pointerEvents: 'none' });
                    gsap.set(card, { autoAlpha: 0, x: 28, scale: 0.985, transformOrigin: 'right center' });
                } else {
                    gsap.set(drawer, { clearProps: 'width,marginRight,x', xPercent: 100, pointerEvents: 'none' });
                    gsap.set(card, { autoAlpha: 1, x: 0, scale: 1 });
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
                        pointerEvents: 'auto',
                    });
                    gsap.set(card, { autoAlpha: 1, x: 0, scale: 1 });
                } else {
                    gsap.set(drawer, { clearProps: 'width,marginRight,x', xPercent: 0, pointerEvents: 'auto' });
                    gsap.set(card, { autoAlpha: 1, x: 0, scale: 1 });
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

                const tl = gsap.timeline({
                    onComplete: () => {
                        activeTl = null;
                        drawer.style.willChange = '';
                        card.style.willChange = '';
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
