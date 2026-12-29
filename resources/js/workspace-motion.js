import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export const WELCOME_PENDING_KEY = 'sonex_pending_welcome';
export const WELCOME_DONE_KEY = 'sonex_workspace_welcomed';
export const PAGE_TRANSITION_KEY = 'sonex_page_transition';

const SHADOW_REST = '4px 4px 0 #1C1B1B';
const SHADOW_HOVER = '6px 7px 0 #1C1B1B';
const AUTH_PATH_REGEX = /^\/(login|register)\/?$/i;
const DOWNLOAD_PATH_REGEX = /\/(invoices|download|attachments)\b/i;

const revealedElements = new WeakSet();

let activeMatchMedia = null;
let isNavigatingOut = false;

export function consumeWelcomeFlag({ storage, referrer = '', origin = '' } = {}) {
    let pendingFromAuth = false;
    let alreadyWelcomed = false;

    if (storage) {
        try {
            pendingFromAuth = storage.getItem(WELCOME_PENDING_KEY) === '1';
            alreadyWelcomed = storage.getItem(WELCOME_DONE_KEY) === '1';
        } catch {
            // Ignore storage restrictions
        }
    }

    let fromAuthReferrer = false;
    if (referrer && origin) {
        try {
            const refUrl = new URL(referrer, origin);
            fromAuthReferrer = refUrl.origin === origin && AUTH_PATH_REGEX.test(refUrl.pathname);
        } catch {
            fromAuthReferrer = false;
        }
    }

    const shouldWelcome = pendingFromAuth || (fromAuthReferrer && !alreadyWelcomed);

    if (storage && shouldWelcome) {
        try {
            storage.removeItem(WELCOME_PENDING_KEY);
            storage.setItem(WELCOME_DONE_KEY, '1');
        } catch {
            // Ignore storage restrictions
        }
    }

    return shouldWelcome;
}

export function consumePageTransitionFlag({ storage } = {}) {
    if (!storage) {
        return false;
    }

    try {
        const pending = storage.getItem(PAGE_TRANSITION_KEY) === '1';
        if (pending) {
            storage.removeItem(PAGE_TRANSITION_KEY);
        }
        return pending;
    } catch {
        return false;
    }
}

export function shouldAnimateLinkNavigation(anchor, event, currentLocation) {
    if (!anchor || !event || !currentLocation) {
        return false;
    }

    if (
        event.defaultPrevented ||
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey
    ) {
        return false;
    }

    const rawHref = anchor.getAttribute('href');
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:')) {
        return false;
    }

    if (
        anchor.target === '_blank' ||
        anchor.hasAttribute('download') ||
        anchor.hasAttribute('data-no-transition') ||
        anchor.closest('[role="dialog"]')
    ) {
        return false;
    }

    let targetUrl;
    let currentUrl;
    try {
        currentUrl = new URL(currentLocation.href);
        targetUrl = new URL(anchor.href, currentUrl.origin);
    } catch {
        return false;
    }

    if (targetUrl.origin !== currentUrl.origin) {
        return false;
    }

    if (targetUrl.protocol !== 'http:' && targetUrl.protocol !== 'https:') {
        return false;
    }

    if (targetUrl.pathname === currentUrl.pathname && targetUrl.search === currentUrl.search) {
        return false;
    }

    if (DOWNLOAD_PATH_REGEX.test(targetUrl.pathname) || /^\/logout\/?$/i.test(targetUrl.pathname)) {
        return false;
    }

    return true;
}

function clearPrePaintFlags() {
    if (typeof document === 'undefined') {
        return;
    }
    delete document.documentElement.dataset.welcomePending;
    delete document.documentElement.dataset.pageTransitionIn;
}

function collectRevealTargets(main) {
    const candidates = Array.from(
        main.querySelectorAll('article.neo-card, section.neo-card, form.neo-card, div.neo-card, div.neo-card-sm'),
    ).filter((el) => {
        if (revealedElements.has(el)) {
            return false;
        }
        if (el.closest('[role="dialog"], [x-cloak], [data-sonex-ai-avatar], .sonex-chat-grid')) {
            return false;
        }
        // Skip hidden elements
        if (el.offsetParent === null && getComputedStyle(el).position !== 'fixed') {
            return false;
        }
        return true;
    });

    // Deduplicate so we never animate both a parent card and a child card nested inside it
    return candidates.filter((el) => !candidates.some((other) => other !== el && other.contains(el)));
}

function bindWorkspaceCardHover(main, { reduceMotion, cleanups }) {
    if (reduceMotion) {
        return;
    }

    const cards = Array.from(main.querySelectorAll('article.neo-card, section.neo-card, div.neo-card')).filter(
        (card) => {
            if (card.dataset.gsapHoverBound === '1' || card.dataset.workspaceCardHover === '1') {
                return false;
            }
            if (
                card.closest(
                    '[data-sonex-dashboard], [role="dialog"], .sonex-chat-grid, form, [data-sonex-ai-avatar]',
                )
            ) {
                return false;
            }
            if (card.matches('form')) {
                return false;
            }
            const rect = card.getBoundingClientRect();
            // Keep tactile lift on compact/medium cards only so giant full-height containers stay grounded
            return rect.height > 40 && rect.height <= 420;
        },
    );

    cards.forEach((card) => {
        card.dataset.workspaceCardHover = '1';
        const yTo = gsap.quickTo(card, 'y', { duration: 0.2, ease: 'power3.out' });
        let isHovered = false;

        const onEnter = () => {
            isHovered = true;
            card.style.willChange = 'transform';
            yTo(-3);
            gsap.to(card, {
                boxShadow: SHADOW_HOVER,
                duration: 0.2,
                ease: 'power3.out',
                overwrite: 'auto',
            });
        };

        const onLeave = () => {
            isHovered = false;
            yTo(0);
            gsap.to(card, {
                boxShadow: SHADOW_REST,
                duration: 0.22,
                ease: 'power3.out',
                overwrite: 'auto',
                onComplete: () => {
                    if (!isHovered) {
                        card.style.willChange = '';
                    }
                },
            });
        };

        card.addEventListener('pointerenter', onEnter);
        card.addEventListener('pointerleave', onLeave);

        cleanups.push(() => {
            card.removeEventListener('pointerenter', onEnter);
            card.removeEventListener('pointerleave', onLeave);
            card.style.willChange = '';
            delete card.dataset.workspaceCardHover;
        });
    });
}

function bindSpaceParallax(main, { reduceMotion }) {
    if (reduceMotion) {
        return;
    }

    const spaceLayers = Array.from(main.querySelectorAll('[aria-hidden="true"]')).filter(
        (layer) => layer.querySelector('.sonex-space-item') !== null,
    );

    if (spaceLayers.length === 0) {
        return;
    }

    if (document.documentElement.scrollHeight <= window.innerHeight + 120) {
        return;
    }

    spaceLayers.forEach((layer) => {
        gsap.to(layer, {
            y: -16,
            ease: 'none',
            scrollTrigger: {
                trigger: main,
                start: 'top top',
                end: 'bottom bottom',
                scrub: 1.2,
            },
        });
    });
}

function bindPageTransitions(main, { reduceMotion, cleanups }) {
    const onPageShow = (event) => {
        isNavigatingOut = false;
        clearPrePaintFlags();
        if (event.persisted) {
            gsap.killTweensOf(main);
            gsap.set(main, { clearProps: 'transform,opacity,visibility' });
        }
    };

    window.addEventListener('pageshow', onPageShow);
    cleanups.push(() => window.removeEventListener('pageshow', onPageShow));

    if (reduceMotion) {
        return;
    }

    const onDocumentClick = (event) => {
        if (isNavigatingOut) {
            return;
        }

        const target = event.target instanceof Element ? event.target : null;
        const anchor = target?.closest('a[href]');
        if (!shouldAnimateLinkNavigation(anchor, event, window.location)) {
            return;
        }

        event.preventDefault();
        isNavigatingOut = true;

        try {
            window.sessionStorage.setItem(PAGE_TRANSITION_KEY, '1');
        } catch {
            // Ignore storage errors
        }

        const destination = anchor.href;
        let navigated = false;
        const go = () => {
            if (navigated) {
                return;
            }
            navigated = true;
            window.location.assign(destination);
        };

        // Failsafe: never leave main invisible if navigation is cancelled
        const restoreTimer = window.setTimeout(() => {
            isNavigatingOut = false;
            gsap.set(main, { clearProps: 'transform,opacity,visibility' });
        }, 900);

        gsap.to(main, {
            opacity: 0,
            y: -8,
            duration: 0.17,
            ease: 'power2.in',
            overwrite: 'auto',
            onComplete: () => {
                window.clearTimeout(restoreTimer);
                go();
            },
        });
    };

    document.addEventListener('click', onDocumentClick);
    cleanups.push(() => {
        document.removeEventListener('click', onDocumentClick);
        isNavigatingOut = false;
    });
}

function triggerWelcomeAvatar() {
    window.__sonexWelcomeAvatarPending = true;
    window.dispatchEvent(new CustomEvent('sonex:welcome-avatar'));
}

function cleanupWorkspaceMotion() {
    if (activeMatchMedia) {
        activeMatchMedia.revert();
        activeMatchMedia = null;
    }
}

export function initWorkspaceMotion() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    const main = document.querySelector('[data-sonex-main]');
    if (!main) {
        clearPrePaintFlags();
        return;
    }

    cleanupWorkspaceMotion();

    const header = document.querySelector('[data-sonex-header]');
    const sidebar = document.querySelector('[data-sonex-sidebar]');
    const isDashboard = main.querySelector('[data-sonex-dashboard]') !== null;

    const shouldWelcome = consumeWelcomeFlag({
        storage: window.sessionStorage,
        referrer: document.referrer,
        origin: window.location.origin,
    });
    const isPageTransitionIn = !shouldWelcome && consumePageTransitionFlag({ storage: window.sessionStorage });

    activeMatchMedia = gsap.matchMedia();

    activeMatchMedia.add(
        {
            isDesktop: '(min-width: 1024px)',
            reduceMotion: '(prefers-reduced-motion: reduce)',
        },
        (context) => {
            const { isDesktop, reduceMotion } = context.conditions;
            const cleanups = [];

            if (reduceMotion) {
                clearPrePaintFlags();
                gsap.set([main, header, sidebar].filter(Boolean), { clearProps: 'opacity,visibility' });
                if (shouldWelcome) {
                    triggerWelcomeAvatar();
                }
                bindPageTransitions(main, { reduceMotion: true, cleanups });
                return () => cleanups.forEach((fn) => fn());
            }

            const revealTargets = isDashboard ? [] : collectRevealTargets(main);
            const inViewTargets = [];
            const belowFoldTargets = [];

            revealTargets.forEach((el) => {
                if (el.getBoundingClientRect().top < window.innerHeight * 0.94) {
                    inViewTargets.push(el);
                } else {
                    belowFoldTargets.push(el);
                }
            });

            if (belowFoldTargets.length > 0) {
                gsap.set(belowFoldTargets, { autoAlpha: 0, y: 18 });
            }

            if (shouldWelcome) {
                // Choreographed post-login welcome sequence (runs ONCE per login session)
                if (header) {
                    gsap.set(header, { autoAlpha: 0, y: -10 });
                }
                if (sidebar && isDesktop) {
                    gsap.set(sidebar, { autoAlpha: 0, x: -14 });
                }
                gsap.set(main, { autoAlpha: 0, y: 14 });
                if (inViewTargets.length > 0) {
                    gsap.set(inViewTargets, { autoAlpha: 0, y: 16, scale: 0.985 });
                }

                clearPrePaintFlags();

                const welcomeTl = gsap.timeline({
                    defaults: { ease: 'power3.out' },
                });

                welcomeTl.addLabel('shell', 0);

                if (sidebar && isDesktop) {
                    welcomeTl.to(
                        sidebar,
                        {
                            autoAlpha: 1,
                            x: 0,
                            duration: 0.36,
                            clearProps: 'transform,opacity,visibility',
                        },
                        'shell',
                    );
                }

                if (header) {
                    welcomeTl.to(
                        header,
                        {
                            autoAlpha: 1,
                            y: 0,
                            duration: 0.32,
                            clearProps: 'transform,opacity,visibility',
                        },
                        'shell+=0.04',
                    );
                }

                welcomeTl.to(
                    main,
                    {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.38,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'shell+=0.08',
                );

                if (inViewTargets.length > 0) {
                    inViewTargets.forEach((el) => revealedElements.add(el));
                    welcomeTl.to(
                        inViewTargets,
                        {
                            autoAlpha: 1,
                            y: 0,
                            scale: 1,
                            duration: 0.38,
                            stagger: 0.05,
                            clearProps: 'transform,opacity,visibility',
                        },
                        'shell+=0.14',
                    );
                }

                // Trigger AI avatar pop-up + welcome speech bubble right as content settles
                welcomeTl.call(triggerWelcomeAvatar, [], 'shell+=0.42');
            } else {
                // Normal page navigation: sidebar & header remain 100% solid (zero flicker), only <main> transitions
                if (isPageTransitionIn) {
                    gsap.set(main, { opacity: 0, y: 12 });
                }

                clearPrePaintFlags();

                if (isPageTransitionIn) {
                    gsap.to(main, {
                        opacity: 1,
                        y: 0,
                        duration: 0.28,
                        ease: 'power2.out',
                        clearProps: 'transform,opacity',
                    });
                }

                if (inViewTargets.length > 0) {
                    inViewTargets.forEach((el) => revealedElements.add(el));
                    gsap.fromTo(
                        inViewTargets,
                        { autoAlpha: 0, y: 14 },
                        {
                            autoAlpha: 1,
                            y: 0,
                            duration: 0.36,
                            stagger: 0.045,
                            delay: isPageTransitionIn ? 0.04 : 0,
                            ease: 'power3.out',
                            clearProps: 'transform,opacity,visibility',
                        },
                    );
                }
            }

            // Below-the-fold scroll reveal (fires once per element, never re-triggers annoyingly)
            if (belowFoldTargets.length > 0) {
                belowFoldTargets.forEach((el) => revealedElements.add(el));
                ScrollTrigger.batch(belowFoldTargets, {
                    start: 'top 92%',
                    once: true,
                    onEnter: (batch) => {
                        gsap.to(batch, {
                            autoAlpha: 1,
                            y: 0,
                            duration: 0.42,
                            stagger: 0.055,
                            ease: 'power3.out',
                            overwrite: true,
                            clearProps: 'transform,opacity,visibility',
                        });
                    },
                });
            }

            if (!isDashboard) {
                bindWorkspaceCardHover(main, { reduceMotion: false, cleanups });
            }

            bindSpaceParallax(main, { reduceMotion: false });
            bindPageTransitions(main, { reduceMotion: false, cleanups });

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
