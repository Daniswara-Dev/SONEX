import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

const WIDTH_COLLAPSED = 70;
const WIDTH_EXPANDED = 240;

let activeMatchMedia = null;
let activeAside = null;

function isSidebarExpanded(aside) {
    return aside?.dataset.expanded === 'true';
}

function bindNavItemMotion(wrapper, aside, { reduceMotion, cleanups }) {
    const link = wrapper.querySelector('[data-sidebar-nav-item]');
    const icon = wrapper.querySelector('[data-sidebar-icon]');
    const tooltip = wrapper.querySelector('[data-sidebar-tooltip]');

    if (!link) {
        return;
    }

    if (tooltip) {
        gsap.set(tooltip, { autoAlpha: 0, x: -6, scale: 0.96 });
    }

    if (reduceMotion) {
        if (!tooltip) {
            return;
        }
        const showTip = () => {
            if (!isSidebarExpanded(aside)) {
                gsap.set(tooltip, { autoAlpha: 1, x: 0, scale: 1 });
            }
        };
        const hideTip = () => {
            gsap.set(tooltip, { autoAlpha: 0, x: -6, scale: 0.96 });
        };
        wrapper.addEventListener('pointerenter', showTip);
        wrapper.addEventListener('pointerleave', hideTip);
        link.addEventListener('focus', showTip);
        link.addEventListener('blur', hideTip);
        cleanups.push(() => {
            wrapper.removeEventListener('pointerenter', showTip);
            wrapper.removeEventListener('pointerleave', hideTip);
            link.removeEventListener('focus', showTip);
            link.removeEventListener('blur', hideTip);
        });
        return;
    }

    const linkX = gsap.quickTo(link, 'x', { duration: 0.2, ease: 'power3.out' });
    const linkScale = gsap.quickTo(link, 'scale', { duration: 0.2, ease: 'power3.out' });
    const iconScale = icon ? gsap.quickTo(icon, 'scale', { duration: 0.22, ease: 'back.out(1.7)' }) : null;
    const iconRot = icon ? gsap.quickTo(icon, 'rotation', { duration: 0.22, ease: 'power3.out' }) : null;

    const showTooltip = () => {
        if (!tooltip || isSidebarExpanded(aside)) {
            return;
        }
        gsap.to(tooltip, {
            autoAlpha: 1,
            x: 0,
            scale: 1,
            duration: 0.16,
            ease: 'power3.out',
            overwrite: 'auto',
        });
    };

    const hideTooltip = () => {
        if (!tooltip) {
            return;
        }
        gsap.to(tooltip, {
            autoAlpha: 0,
            x: -6,
            scale: 0.96,
            duration: 0.12,
            ease: 'power2.in',
            overwrite: 'auto',
        });
    };

    const onEnter = () => {
        if (isSidebarExpanded(aside)) {
            linkX(2.5);
            linkScale(1);
        } else {
            linkX(0);
            linkScale(1.045);
        }

        if (iconScale && iconRot) {
            iconScale(1.1);
            iconRot(-6);
        }

        showTooltip();
    };

    const onLeave = () => {
        linkX(0);
        linkScale(1);

        if (iconScale && iconRot) {
            iconScale(1);
            iconRot(0);
        }

        hideTooltip();
    };

    const onDown = () => {
        linkScale(0.96);
    };

    const onUp = () => {
        linkScale(isSidebarExpanded(aside) ? 1 : 1.045);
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
    if (activeMatchMedia) {
        activeMatchMedia.revert();
        activeMatchMedia = null;
    }
    activeAside = null;
}

export function initSidebarMotion() {
    if (typeof document === 'undefined') {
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

    activeMatchMedia = gsap.matchMedia();

    activeMatchMedia.add(
        {
            isDesktop: '(min-width: 1024px)',
            reduceMotion: '(prefers-reduced-motion: reduce)',
        },
        (context) => {
            const { isDesktop, reduceMotion } = context.conditions;
            const cleanups = [];

            const labels = aside.querySelectorAll('[data-sidebar-label]');
            const sections = aside.querySelectorAll('[data-sidebar-section]');
            const chevron = aside.querySelector('[data-sidebar-chevron]');
            const dotBadges = aside.querySelectorAll('[data-sidebar-dot-badge]');
            const navWrappers = aside.querySelectorAll('[data-sidebar-nav-wrapper]');
            const tooltips = aside.querySelectorAll('[data-sidebar-tooltip]');

            // On mobile (< 1024px), keep full expanded drawer with zero desktop width overrides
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
                    gsap.set(tooltips, { autoAlpha: 0, x: -6, scale: 0.96 });
                }
            };

            applyImmediateState(isSidebarExpanded(aside));
            aside.dataset.sidebarReady = 'true';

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
                    ScrollTrigger.refresh();
                    return;
                }

                // Hide any open tooltip immediately on toggle
                if (tooltips.length > 0) {
                    gsap.to(tooltips, { autoAlpha: 0, x: -6, scale: 0.96, duration: 0.1, overwrite: 'auto' });
                }

                const tl = gsap.timeline({
                    onComplete: () => {
                        activeToggleTl = null;
                        ScrollTrigger.refresh();
                    },
                });
                activeToggleTl = tl;

                if (expanded) {
                    if (dotBadges.length > 0) {
                        tl.to(dotBadges, { scale: 0, autoAlpha: 0, duration: 0.14, ease: 'power2.in' }, 0);
                    }

                    tl.to(
                        aside,
                        {
                            width: WIDTH_EXPANDED,
                            duration: 0.34,
                            ease: 'power3.out',
                        },
                        0,
                    );

                    if (chevron) {
                        tl.to(chevron, { rotation: 180, duration: 0.3, ease: 'back.out(1.6)' }, 0);
                    }

                    if (sections.length > 0) {
                        tl.to(
                            sections,
                            {
                                height: 'auto',
                                marginBottom: 4,
                                autoAlpha: 1,
                                duration: 0.24,
                                ease: 'power3.out',
                            },
                            0.06,
                        );
                    }

                    if (labels.length > 0) {
                        tl.fromTo(
                            labels,
                            { autoAlpha: 0, x: -10 },
                            {
                                autoAlpha: 1,
                                x: 0,
                                duration: 0.24,
                                stagger: 0.018,
                                ease: 'power3.out',
                            },
                            0.08,
                        );
                    }
                } else {
                    if (labels.length > 0) {
                        tl.to(
                            labels,
                            {
                                autoAlpha: 0,
                                x: -8,
                                duration: 0.13,
                                ease: 'power2.in',
                            },
                            0,
                        );
                    }

                    if (sections.length > 0) {
                        tl.to(
                            sections,
                            {
                                height: 0,
                                marginBottom: 0,
                                autoAlpha: 0,
                                duration: 0.18,
                                ease: 'power2.inOut',
                            },
                            0.04,
                        );
                    }

                    tl.to(
                        aside,
                        {
                            width: WIDTH_COLLAPSED,
                            duration: 0.28,
                            ease: 'power3.inOut',
                        },
                        0.05,
                    );

                    if (chevron) {
                        tl.to(chevron, { rotation: 0, duration: 0.28, ease: 'back.out(1.4)' }, 0.05);
                    }

                    if (dotBadges.length > 0) {
                        tl.to(
                            dotBadges,
                            {
                                scale: 1,
                                autoAlpha: 1,
                                duration: 0.2,
                                ease: 'back.out(1.8)',
                            },
                            0.2,
                        );
                    }
                }
            };

            const onToggleEvent = (event) => {
                const expanded = Boolean(event?.detail?.expanded);
                animateSidebarToggle(expanded);
            };

            window.addEventListener('sonex:sidebar-toggle', onToggleEvent);
            cleanups.push(() => {
                window.removeEventListener('sonex:sidebar-toggle', onToggleEvent);
                activeToggleTl?.kill();
            });

            // Bind snappy GSAP quickTo hover + tooltips to every nav item & footer control
            navWrappers.forEach((wrapper) => {
                bindNavItemMotion(wrapper, aside, { reduceMotion, cleanups });
            });

            // Subtle spring settle on active menu icon after route change (zero layout shift)
            if (!reduceMotion) {
                const activeIcon = aside.querySelector('[data-sidebar-nav-item][aria-current="page"] [data-sidebar-icon]');
                if (activeIcon) {
                    gsap.fromTo(
                        activeIcon,
                        { scale: 0.84, rotation: -8 },
                        {
                            scale: 1,
                            rotation: 0,
                            duration: 0.34,
                            ease: 'back.out(1.9)',
                            clearProps: 'transform',
                        },
                    );
                }
            }

            return () => {
                cleanups.forEach((fn) => fn());
            };
        },
        aside,
    );
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSidebarMotion, { once: true });
    } else {
        initSidebarMotion();
    }

    document.addEventListener('livewire:navigated', initSidebarMotion);
}
