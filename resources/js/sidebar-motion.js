import { animate, hover, press, stagger } from 'motion';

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

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSidebarMotion, { once: true });
    } else {
        initSidebarMotion();
    }

    document.addEventListener('livewire:navigated', initSidebarMotion);
}
