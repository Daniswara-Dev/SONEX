import gsap from 'gsap';
import { Flip } from 'gsap/Flip';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';

gsap.registerPlugin(ScrollTrigger, Flip, SplitText);

const enteredElements = new WeakSet();

let activeMatchMedia = null;
let activeRoot = null;
let refreshTimer = null;
let scrollGuardBound = false;
let guardedScrollState = null;

function beginScrollRefreshGuard() {
    if (typeof window === 'undefined' || typeof document === 'undefined' || guardedScrollState) {
        return;
    }

    const docEl = document.documentElement;
    const body = document.body;
    guardedScrollState = {
        scrollY: window.scrollY,
        docScrollBehavior: docEl.style.scrollBehavior,
        bodyScrollBehavior: body ? body.style.scrollBehavior : '',
    };

    // GSAP ScrollTrigger._refreshAll() temporarily calls scrollTo(0) for measurement.
    // Force scrollBehavior = 'auto' so CSS `html { scroll-behavior: smooth }` cannot
    // animate the page back to the top when switching dashboard filters while scrolled.
    docEl.style.scrollBehavior = 'auto';
    if (body) {
        body.style.scrollBehavior = 'auto';
    }
}

function endScrollRefreshGuard() {
    if (typeof window === 'undefined' || typeof document === 'undefined' || !guardedScrollState) {
        return;
    }

    const state = guardedScrollState;
    guardedScrollState = null;

    const docEl = document.documentElement;
    const body = document.body;

    try {
        if (Math.abs(window.scrollY - state.scrollY) > 1) {
            window.scrollTo({ top: state.scrollY, behavior: 'instant' });
        }
    } finally {
        docEl.style.scrollBehavior = state.docScrollBehavior;
        if (body) {
            body.style.scrollBehavior = state.bodyScrollBehavior;
        }
    }
}

function bindScrollTriggerRefreshGuard() {
    if (scrollGuardBound || typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }
    scrollGuardBound = true;
    ScrollTrigger.addEventListener('refreshInit', beginScrollRefreshGuard);
    ScrollTrigger.addEventListener('refresh', endScrollRefreshGuard);
}

export function prefersReducedMotion() {
    return (
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

export function refreshScrollTriggersSafely() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }
    if (ScrollTrigger.getAll().length === 0) {
        return;
    }
    bindScrollTriggerRefreshGuard();
    beginScrollRefreshGuard();
    try {
        ScrollTrigger.refresh();
    } finally {
        endScrollRefreshGuard();
    }
}

function scheduleScrollTriggerRefresh(delayMs = 120) {
    if (typeof window === 'undefined') {
        return;
    }
    if (refreshTimer) {
        window.clearTimeout(refreshTimer);
    }
    refreshTimer = window.setTimeout(() => {
        refreshTimer = null;
        refreshScrollTriggersSafely();
    }, delayMs);
}

function markEntered(elements) {
    Array.from(elements).forEach((el) => enteredElements.add(el));
}

function getFresh(elements) {
    return Array.from(elements).filter((el) => !enteredElements.has(el));
}

function isInInitialViewport(el, ratio = 0.94) {
    if (typeof window === 'undefined' || !el) {
        return true;
    }
    return el.getBoundingClientRect().top < window.innerHeight * ratio;
}

function bindCardQuickTo(card, { interactivePress = false, reduceMotion = false, cleanups }) {
    if (card.dataset.gsapHoverBound === '1') {
        return;
    }
    card.dataset.gsapHoverBound = '1';

    if (reduceMotion) {
        const onEnter = () => {
            card.dataset.hovered = 'true';
        };
        const onLeave = () => {
            delete card.dataset.hovered;
        };
        card.addEventListener('pointerenter', onEnter);
        card.addEventListener('pointerleave', onLeave);
        cleanups.push(() => {
            card.removeEventListener('pointerenter', onEnter);
            card.removeEventListener('pointerleave', onLeave);
            delete card.dataset.hovered;
            delete card.dataset.gsapHoverBound;
        });
        return;
    }

    const badge = card.querySelector('[data-motion-badge]');

    // Lazily create GSAP quickTo instances on first interaction to keep Dashboard mount instant
    let xTo = null;
    let yTo = null;
    let scaleTo = null;
    let badgeX = null;
    let badgeY = null;
    let badgeRot = null;
    let badgeScale = null;

    const ensureQuickTo = () => {
        if (xTo) {
            return;
        }
        xTo = gsap.quickTo(card, 'x', { duration: 0.22, ease: 'power3.out' });
        yTo = gsap.quickTo(card, 'y', { duration: 0.22, ease: 'power3.out' });
        scaleTo = gsap.quickTo(card, 'scale', { duration: 0.22, ease: 'power3.out' });
        if (badge) {
            badgeX = gsap.quickTo(badge, 'x', { duration: 0.24, ease: 'power2.out' });
            badgeY = gsap.quickTo(badge, 'y', { duration: 0.24, ease: 'power2.out' });
            badgeRot = gsap.quickTo(badge, 'rotation', { duration: 0.24, ease: 'power2.out' });
            badgeScale = gsap.quickTo(badge, 'scale', { duration: 0.22, ease: 'back.out(1.6)' });
        }
    };

    let isHovered = false;
    let cachedRect = null;
    let willChangeTimer = null;

    const onEnter = () => {
        // Never trigger hover lift / shadow repaints while actively scrolling through cards
        if (window.__sonexIsScrolling) {
            return;
        }
        ensureQuickTo();
        isHovered = true;
        if (willChangeTimer !== null) {
            window.clearTimeout(willChangeTimer);
            willChangeTimer = null;
        }
        cachedRect = badge ? card.getBoundingClientRect() : null;
        card.style.willChange = 'transform';
        card.dataset.hovered = 'true';

        xTo(-3);
        yTo(-4);
        scaleTo(1.008);

        if (badgeScale && badgeRot) {
            badgeScale(1.06);
            badgeRot(-4);
        }
    };

    const onMove = (event) => {
        if (
            !isHovered ||
            window.__sonexIsScrolling ||
            !badgeX ||
            !badgeY ||
            !badgeRot ||
            !cachedRect ||
            cachedRect.width === 0
        ) {
            return;
        }
        const relX = (event.clientX - cachedRect.left) / cachedRect.width - 0.5;
        const relY = (event.clientY - cachedRect.top) / cachedRect.height - 0.5;
        badgeX(gsap.utils.clamp(-3.5, 3.5, relX * 7));
        badgeY(gsap.utils.clamp(-3.5, 3.5, relY * 7));
        badgeRot(gsap.utils.clamp(-6, 4, -3 + relX * 8));
    };

    const onLeave = () => {
        isHovered = false;
        cachedRect = null;
        delete card.dataset.hovered;
        delete card.dataset.pressed;

        if (!xTo) {
            return;
        }

        xTo(0);
        yTo(0);
        scaleTo(1);

        if (badgeX && badgeY && badgeRot && badgeScale) {
            badgeX(0);
            badgeY(0);
            badgeRot(0);
            badgeScale(1);
        }

        if (willChangeTimer !== null) {
            window.clearTimeout(willChangeTimer);
        }
        willChangeTimer = window.setTimeout(() => {
            willChangeTimer = null;
            if (!isHovered) {
                card.style.willChange = '';
            }
        }, 260);
    };

    card.addEventListener('pointerenter', onEnter);
    if (badge) {
        card.addEventListener('pointermove', onMove, { passive: true });
    }
    card.addEventListener('pointerleave', onLeave);

    let onDown = null;
    let onUp = null;

    if (interactivePress) {
        onDown = (event) => {
            const target = event.target;
            if (target instanceof Element && target.closest('a, button') && target.closest('a, button') !== card) {
                return;
            }
            ensureQuickTo();
            card.dataset.pressed = 'true';
            xTo(1.5);
            yTo(1.5);
            scaleTo(0.992);
        };

        onUp = () => {
            delete card.dataset.pressed;
            if (!xTo) {
                return;
            }
            if (isHovered) {
                xTo(-3);
                yTo(-4);
                scaleTo(1.008);
            } else {
                xTo(0);
                yTo(0);
                scaleTo(1);
            }
        };

        card.addEventListener('pointerdown', onDown);
        card.addEventListener('pointerup', onUp);
        card.addEventListener('pointercancel', onUp);
    }

    cleanups.push(() => {
        if (willChangeTimer !== null) {
            window.clearTimeout(willChangeTimer);
            willChangeTimer = null;
        }
        card.removeEventListener('pointerenter', onEnter);
        if (badge) {
            card.removeEventListener('pointermove', onMove);
        }
        card.removeEventListener('pointerleave', onLeave);
        if (onDown && onUp) {
            card.removeEventListener('pointerdown', onDown);
            card.removeEventListener('pointerup', onUp);
            card.removeEventListener('pointercancel', onUp);
        }
        card.style.willChange = '';
        delete card.dataset.hovered;
        delete card.dataset.pressed;
        delete card.dataset.gsapHoverBound;
    });
}

function bindRowQuickTo(row, { reduceMotion = false, cleanups }) {
    if (reduceMotion || row.dataset.gsapRowBound === '1') {
        return;
    }
    row.dataset.gsapRowBound = '1';

    let xTo = null;
    const onEnter = () => {
        if (window.__sonexIsScrolling) {
            return;
        }
        if (!xTo) {
            xTo = gsap.quickTo(row, 'x', { duration: 0.18, ease: 'power3.out' });
        }
        xTo(4);
    };
    const onLeave = () => {
        if (xTo) {
            xTo(0);
        }
    };

    row.addEventListener('pointerenter', onEnter);
    row.addEventListener('pointerleave', onLeave);

    cleanups.push(() => {
        row.removeEventListener('pointerenter', onEnter);
        row.removeEventListener('pointerleave', onLeave);
        delete row.dataset.gsapRowBound;
    });
}

function bindAllInteractions(root, { reduceMotion, cleanups }) {
    root.querySelectorAll('[data-motion-hover="card"]').forEach((card) => {
        bindCardQuickTo(card, {
            interactivePress: card.dataset.motionPress === 'card',
            reduceMotion,
            cleanups,
        });
    });

    root.querySelectorAll('[data-motion-hover="row"]').forEach((row) => {
        bindRowQuickTo(row, { reduceMotion, cleanups });
    });
}

function bindProjectFilterMotion(root, { reduceMotion, cleanups }) {
    const projectSection = root.querySelector('[data-motion-project-section]');
    if (!projectSection) {
        return;
    }

    const tablist = projectSection.querySelector('[data-gsap-filter-tablist]');
    const indicator = tablist?.querySelector('[data-gsap-filter-indicator]');
    const stage = projectSection.querySelector('[data-gsap-project-stage]');

    const getButtons = () => Array.from(projectSection.querySelectorAll('[data-gsap-filter-btn]'));
    const getActiveButton = () =>
        projectSection.querySelector('[data-gsap-filter-btn][aria-selected="true"]') || getButtons()[0] || null;

    const getIndexForKey = (key) => {
        const btn = getButtons().find((b) => b.dataset.filterKey === key);
        return btn ? Number(btn.dataset.filterIndex || 0) : 0;
    };

    const setVisualActiveButton = (targetBtn) => {
        if (!tablist || !targetBtn) {
            return;
        }
        tablist.dataset.pillReady = 'true';
        getButtons().forEach((btn) => {
            if (btn === targetBtn) {
                btn.dataset.visualActive = 'true';
            } else {
                delete btn.dataset.visualActive;
            }
        });
    };

    const positionIndicator = (targetBtn, animateMove = true) => {
        if (!tablist || !indicator || !targetBtn) {
            return;
        }
        setVisualActiveButton(targetBtn);

        const x = targetBtn.offsetLeft;
        const y = targetBtn.offsetTop;
        const width = targetBtn.offsetWidth;
        const height = targetBtn.offsetHeight;

        if (!animateMove || reduceMotion) {
            gsap.set(indicator, { x, y, width, height, autoAlpha: 1 });
            return;
        }

        gsap.to(indicator, {
            x,
            y,
            width,
            height,
            autoAlpha: 1,
            duration: 0.34,
            ease: 'power3.out',
            overwrite: 'auto',
        });

        const countBadge = targetBtn.querySelector('[data-gsap-filter-count]');
        if (countBadge) {
            gsap.fromTo(
                countBadge,
                { scale: 1.22 },
                { scale: 1, duration: 0.32, ease: 'back.out(2.2)', clearProps: 'transform' },
            );
        }
    };

    // Position indicator initially once layout is ready
    const initialBtn = getActiveButton();
    if (initialBtn) {
        positionIndicator(initialBtn, false);
        requestAnimationFrame(() => positionIndicator(getActiveButton(), false));
    }

    if (tablist && typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => {
            positionIndicator(getActiveButton(), false);
        });
        ro.observe(tablist);
        cleanups.push(() => ro.disconnect());
    }

    const onSidebarAfterResize = () => {
        window.setTimeout(() => positionIndicator(getActiveButton(), false), 360);
    };
    window.addEventListener('sonex:sidebar-toggle', onSidebarAfterResize);
    cleanups.push(() => window.removeEventListener('sonex:sidebar-toggle', onSidebarAfterResize));

    if (!stage) {
        return;
    }

    let currentFilter = stage.dataset.activeFilter || 'all';
    const allRendered = stage.dataset.allRendered === 'true';
    const totalProjects = Number(stage.dataset.totalProjects || 0);
    const grid = stage.querySelector('[data-gsap-project-grid]');
    const clientEmpty = stage.querySelector('[data-gsap-client-empty]');

    let filterSummaries = {};
    try {
        filterSummaries = JSON.parse(stage.dataset.filterSummaries || '{}');
    } catch {
        filterSummaries = {};
    }

    let activeFilterTl = null;
    let activeFilterRunId = 0;

    const isCardVisible = (card) => card.style.display !== 'none';

    const revealVisibleLowerSections = () => {
        const lowerEls = Array.from(
            root.querySelectorAll('[data-motion-scroll="strip"], [data-motion-scroll="panel"]'),
        );
        lowerEls.forEach((el) => {
            if (el.getBoundingClientRect().top >= window.innerHeight * 1.05) {
                return;
            }
            const style = window.getComputedStyle(el);
            if (Number(style.opacity) >= 0.99 && style.visibility !== 'hidden') {
                return;
            }
            if (reduceMotion) {
                gsap.set(el, { clearProps: 'transform,opacity,visibility' });
                return;
            }
            gsap.to(el, {
                autoAlpha: 1,
                y: 0,
                scale: 1,
                duration: 0.36,
                ease: 'power3.out',
                overwrite: 'auto',
                clearProps: 'transform,opacity,visibility',
            });
        });
    };

    const updateTotalsStrip = (filterKey) => {
        const summary = filterSummaries[filterKey];
        if (!summary) {
            return;
        }
        const countEl = projectSection.querySelector('[data-gsap-totals-count]');
        const valueEl = projectSection.querySelector('[data-gsap-totals-value]');
        if (countEl) {
            countEl.textContent = `Menampilkan ${summary.count} dari ${totalProjects} proyek`;
        }
        if (valueEl) {
            valueEl.textContent = summary.total;
        }
        if (!reduceMotion) {
            const totalsText = projectSection.querySelectorAll('[data-gsap-totals-text]');
            if (totalsText.length > 0) {
                gsap.fromTo(
                    totalsText,
                    { y: 4, autoAlpha: 0.45 },
                    {
                        y: 0,
                        autoAlpha: 1,
                        duration: 0.26,
                        stagger: 0.03,
                        ease: 'power2.out',
                        clearProps: 'transform,opacity,visibility',
                    },
                );
            }
        }
    };

    const applyClientFlipFilter = (nextKey, clickedBtn) => {
        if (!nextKey || nextKey === currentFilter || !grid) {
            return;
        }

        const allCards = Array.from(grid.querySelectorAll('[data-motion-card="project"]'));
        if (allCards.length === 0) {
            return;
        }

        const runId = ++activeFilterRunId;
        const targetBtn = clickedBtn || getButtons().find((b) => b.dataset.filterKey === nextKey);
        currentFilter = nextKey;
        stage.dataset.activeFilter = nextKey;

        // Sync ARIA state, glide sliding black pill, and update Totals Strip immediately
        getButtons().forEach((btn) => {
            btn.setAttribute('aria-selected', btn.dataset.filterKey === nextKey ? 'true' : 'false');
        });
        positionIndicator(targetBtn, true);
        updateTotalsStrip(nextKey);

        // Cleanly cancel any in-flight filter animation so rapid clicks never get stuck
        if (activeFilterTl) {
            activeFilterTl.kill();
            activeFilterTl = null;
        }
        gsap.killTweensOf(allCards);
        if (clientEmpty) {
            gsap.killTweensOf(clientEmpty);
        }

        const matchingCards = [];
        const leavingCards = [];
        const enteringCards = [];
        const survivingCards = [];

        allCards.forEach((card) => {
            const tags = (card.dataset.projectFilters || 'all').split(/\s+/);
            const matches = tags.includes(nextKey);
            const wasVisible = isCardVisible(card) && !grid.classList.contains('hidden');

            if (matches) {
                matchingCards.push(card);
                if (wasVisible) {
                    survivingCards.push(card);
                } else {
                    enteringCards.push(card);
                }
            } else if (wasVisible) {
                leavingCards.push(card);
            }
        });

        const showEmpty = matchingCards.length === 0;
        const wasEmptyVisible = clientEmpty ? !clientEmpty.classList.contains('hidden') : false;

        if (reduceMotion) {
            grid.classList.toggle('hidden', showEmpty);
            allCards.forEach((card) => {
                const show = matchingCards.includes(card);
                card.style.display = show ? '' : 'none';
                card.style.pointerEvents = show ? '' : 'none';
                gsap.set(card, { clearProps: 'transform,opacity,visibility' });
            });
            if (clientEmpty) {
                clientEmpty.classList.toggle('hidden', !showEmpty);
                gsap.set(clientEmpty, { clearProps: 'transform,opacity,visibility' });
            }
            revealVisibleLowerSections();
            return;
        }

        // Phase 2: Reflow surviving cards smoothly with GSAP Flip, then fade+pop entering cards
        const runReflowAndEnter = () => {
            if (runId !== activeFilterRunId) {
                return;
            }

            // Lock stage height synchronously BEFORE hiding leaving cards so document scrollHeight
            // never collapses momentarily (prevents browser scroll-to-top clamping on Firefox/Chrome).
            const startHeight = stage.offsetHeight;
            if (startHeight > 0) {
                stage.style.height = `${startHeight}px`;
                stage.style.overflow = 'hidden';
            }

            const flipState = survivingCards.length > 0 ? Flip.getState(survivingCards, { simple: true }) : null;

            enteringCards.forEach((card) => {
                card.style.display = '';
                card.style.pointerEvents = '';
                gsap.set(card, { autoAlpha: 0, scale: 0.9, y: 16 });
            });

            leavingCards.forEach((card) => {
                card.style.display = 'none';
                card.style.pointerEvents = 'none';
                gsap.set(card, { clearProps: 'transform,opacity' });
            });

            if (clientEmpty) {
                clientEmpty.classList.toggle('hidden', !showEmpty);
            }

            grid.classList.toggle('hidden', showEmpty);

            survivingCards.forEach((card) => {
                card.style.display = '';
                card.style.pointerEvents = '';
            });

            // Smooth stage height glide without calling ScrollTrigger.refresh() (which calls scrollTo(0))
            gsap.killTweensOf(stage);
            gsap.set(stage, { clearProps: 'height,overflow' });
            const targetHeight = stage.offsetHeight;
            if (startHeight > 0 && Math.abs(startHeight - targetHeight) > 4) {
                gsap.fromTo(
                    stage,
                    { height: startHeight, overflow: 'hidden' },
                    {
                        height: targetHeight,
                        duration: 0.42,
                        ease: 'power3.inOut',
                        clearProps: 'height,overflow',
                        onComplete: () => revealVisibleLowerSections(),
                    },
                );
            } else {
                revealVisibleLowerSections();
            }

            const phase2Tl = gsap.timeline({
                onComplete: () => {
                    if (runId === activeFilterRunId) {
                        activeFilterTl = null;
                    }
                    matchingCards.forEach((card) => {
                        gsap.set(card, { clearProps: 'transform,opacity,visibility' });
                    });
                    revealVisibleLowerSections();
                },
            });
            activeFilterTl = phase2Tl;

            // Smoothly restore surviving cards if a rapid back-and-forth click interrupted Phase 1 exit
            if (survivingCards.length > 0) {
                phase2Tl.to(
                    survivingCards,
                    {
                        opacity: 1,
                        scale: 1,
                        y: 0,
                        duration: 0.28,
                        ease: 'power2.out',
                        overwrite: 'auto',
                    },
                    0,
                );
            }

            // Smoothly slide surviving cards (e.g. Pak Lutfi sliding col 2 -> col 1) into their new grid slot
            if (flipState && survivingCards.length > 0) {
                const flipTween = Flip.from(flipState, {
                    targets: survivingCards,
                    duration: 0.44,
                    ease: 'power3.inOut',
                    simple: true,
                    clearProps: 'transform',
                });
                phase2Tl.add(flipTween, 0);
            }

            // Smoothly reveal entering cards (staggered pop + SVG progress ring draw)
            if (enteringCards.length > 0) {
                const enterOffset = flipState ? 0.12 : 0;
                phase2Tl.to(
                    enteringCards,
                    {
                        autoAlpha: 1,
                        scale: 1,
                        y: 0,
                        duration: 0.38,
                        stagger: 0.055,
                        ease: 'power3.out',
                        clearProps: 'transform,opacity,visibility',
                    },
                    enterOffset,
                );

                const enterRings = enteringCards
                    .map((card) => card.querySelector('[data-gsap-ring]'))
                    .filter(Boolean);
                if (enterRings.length > 0) {
                    phase2Tl.from(
                        enterRings,
                        {
                            strokeDashoffset: 138.23,
                            duration: 0.56,
                            stagger: 0.05,
                            ease: 'power2.out',
                            clearProps: 'strokeDashoffset',
                        },
                        enterOffset + 0.08,
                    );
                }
            }

            // Smoothly reveal empty state when 0 projects match
            if (showEmpty && clientEmpty) {
                phase2Tl.fromTo(
                    clientEmpty,
                    { autoAlpha: 0, scale: 0.96, y: 12 },
                    {
                        autoAlpha: 1,
                        scale: 1,
                        y: 0,
                        duration: 0.36,
                        ease: 'power3.out',
                        clearProps: 'transform,opacity,visibility',
                    },
                    0,
                );
            }
        };

        // Phase 1: Visibly fade + shrink leaving cards (or empty state) FIRST so exit animation is unmistakably clear!
        const exitTargets = [...leavingCards, ...(wasEmptyVisible && !showEmpty && clientEmpty ? [clientEmpty] : [])];

        if (exitTargets.length > 0) {
            exitTargets.forEach((el) => {
                el.style.pointerEvents = 'none';
            });
            activeFilterTl = gsap.to(exitTargets, {
                opacity: 0,
                scale: 0.88,
                y: -14,
                duration: 0.26,
                stagger: 0.03,
                ease: 'power2.in',
                onComplete: runReflowAndEnter,
            });
        } else {
            runReflowAndEnter();
        }
    };

    // Capture phase click interception so GSAP Flip runs instantaneously at 0ms when all projects are already in the DOM
    if (allRendered && grid) {
        const onCaptureClick = (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) {
                return;
            }
            const filterBtn = target.closest('[data-gsap-filter-btn]');
            if (filterBtn) {
                event.preventDefault();
                event.stopImmediatePropagation();
                applyClientFlipFilter(filterBtn.dataset.filterKey, filterBtn);
                return;
            }
            const resetBtn = target.closest('[data-gsap-filter-reset]');
            if (resetBtn) {
                event.preventDefault();
                event.stopImmediatePropagation();
                const allBtn = getButtons().find((b) => b.dataset.filterKey === 'all');
                applyClientFlipFilter('all', allBtn);
            }
        };

        projectSection.addEventListener('click', onCaptureClick, true);
        cleanups.push(() => {
            projectSection.removeEventListener('click', onCaptureClick, true);
            activeFilterTl?.kill();
        });
    }
}

function cleanupDashboardMotion() {
    if (typeof window !== 'undefined') {
        window.__sonexDashboardAnimating = false;
    }

    if (refreshTimer && typeof window !== 'undefined') {
        window.clearTimeout(refreshTimer);
        refreshTimer = null;
    }

    if (activeMatchMedia) {
        activeMatchMedia.revert();
        activeMatchMedia = null;
    }

    activeRoot = null;
}

export function initDashboardMotion() {
    if (typeof document === 'undefined') {
        return;
    }

    const root = document.querySelector('[data-sonex-dashboard]');
    if (!root) {
        cleanupDashboardMotion();
        delete document.documentElement.dataset.dashboardReady;
        return;
    }

    if (root === activeRoot) {
        return;
    }

    cleanupDashboardMotion();
    bindScrollTriggerRefreshGuard();
    activeRoot = root;

    activeMatchMedia = gsap.matchMedia();

    activeMatchMedia.add(
        {
            reduceMotion: '(prefers-reduced-motion: reduce)',
            allowMotion: '(prefers-reduced-motion: no-preference)',
        },
        (context) => {
            const { reduceMotion } = context.conditions;
            const cleanups = [];

            const allReveal = root.querySelectorAll('[data-motion-reveal]');

            if (reduceMotion) {
                gsap.set(allReveal, { clearProps: 'all' });
                document.documentElement.dataset.dashboardReady = 'true';
                delete document.documentElement.dataset.workspaceRefresh;
                markEntered(allReveal);
                bindAllInteractions(root, { reduceMotion: true, cleanups });
                bindProjectFilterMotion(root, { reduceMotion: true, cleanups });
                return () => {
                    cleanups.forEach((fn) => fn());
                };
            }

            const heroHeading = root.querySelector('[data-gsap-heading]');
            const heroItems = getFresh(root.querySelectorAll('[data-gsap-hero-item]'));
            const kpiCards = getFresh(root.querySelectorAll('[data-motion-card="kpi"]'));
            const barFills = root.querySelectorAll('[data-gsap-bar]');
            const projectHeader = getFresh(root.querySelectorAll('[data-motion-section-header]'));
            const projectCards = getFresh(
                root.querySelectorAll('[data-motion-card="project"], [data-motion-card="empty"]'),
            );
            const progressRings = root.querySelectorAll('[data-gsap-ring]');
            const totalsStrip = getFresh(root.querySelectorAll('[data-motion-scroll="strip"]'));
            const opsPanels = getFresh(root.querySelectorAll('[data-motion-scroll="panel"]'));
            const opsGroup = root.querySelector('[data-motion-scroll-group="ops"]');

            const stripInView = totalsStrip.length > 0 && isInInitialViewport(totalsStrip[0], 0.96);
            const opsInView = opsPanels.length > 0 && isInInitialViewport(opsGroup || opsPanels[0], 0.92);

            const isWorkspaceTransition = Boolean(
                window.__sonexTransitionController?.isTransitioning?.() ||
                    document.documentElement.dataset.sidebarTransition === 'in',
            );

            // Prepare SplitText BEFORE bulk gsap.set writes (Read -> Write ordering avoids forced sync reflow)
            let headingSplit = null;
            if (heroHeading && !enteredElements.has(heroHeading)) {
                enteredElements.add(heroHeading);
                headingSplit = SplitText.create(heroHeading, {
                    type: 'words',
                    mask: 'words',
                    aria: 'auto',
                });
            }

            // Set initial hidden states via GSAP synchronously before lifting pre-paint CSS cloak (zero flash)
            if (headingSplit) {
                gsap.set(heroHeading, { autoAlpha: 1, y: 0 });
                gsap.set(headingSplit.words, { yPercent: 105, autoAlpha: 0 });
            }
            if (heroItems.length > 0) {
                gsap.set(heroItems, { autoAlpha: 0, y: 12, scale: 0.99 });
            }
            if (kpiCards.length > 0) {
                gsap.set(kpiCards, { autoAlpha: 0, y: 16, scale: 0.988 });
            }
            if (projectHeader.length > 0) {
                gsap.set(projectHeader, { autoAlpha: 0, y: 12 });
            }
            if (projectCards.length > 0) {
                gsap.set(projectCards, { autoAlpha: 0, y: 18, scale: 0.988 });
            }
            if (totalsStrip.length > 0) {
                gsap.set(totalsStrip, { autoAlpha: 0, y: stripInView ? 14 : 20 });
            }
            if (opsPanels.length > 0) {
                gsap.set(opsPanels, { autoAlpha: 0, y: opsInView ? 18 : 26, scale: 0.985 });
            }

            document.documentElement.dataset.dashboardReady = 'true';
            delete document.documentElement.dataset.workspaceRefresh;

            // 1. Unified, fluid opening timeline (starts immediately on SPA enter to eliminate 1-frame dead gap)
            if (typeof window !== 'undefined') {
                window.__sonexDashboardAnimating = true;
                if (isWorkspaceTransition) {
                    // Keep WebGL paused until Dashboard's entrance wave settles so GPU stays 100% dedicated to 60fps cards
                    window.__sonexThreeBg?.pauseFor?.(680);
                }
            }

            const settleDashboardMotion = () => {
                if (typeof window !== 'undefined') {
                    window.__sonexDashboardAnimating = false;
                    window.__sonexThreeBg?.resume?.();
                }
            };

            const tl = gsap.timeline({
                paused: true,
                delay: 0,
                defaults: { duration: 0.44, ease: 'power3.out', force3D: true },
                onComplete: settleDashboardMotion,
                onInterrupt: settleDashboardMotion,
            });

            tl.addLabel('intro', 0);

            if (headingSplit && headingSplit.words.length > 0) {
                tl.to(
                    headingSplit.words,
                    {
                        yPercent: 0,
                        autoAlpha: 1,
                        duration: 0.48,
                        stagger: 0.04,
                        ease: 'power3.out',
                        onComplete: () => {
                            headingSplit?.revert();
                            headingSplit = null;
                        },
                    },
                    'intro',
                );
            }

            if (heroItems.length > 0) {
                markEntered(heroItems);
                tl.to(
                    heroItems,
                    {
                        autoAlpha: 1,
                        y: 0,
                        scale: 1,
                        duration: 0.42,
                        stagger: 0.045,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'intro+=0.04',
                );
            }

            tl.addLabel('kpi', 'intro+=0.08');

            if (kpiCards.length > 0) {
                markEntered(kpiCards);
                tl.to(
                    kpiCards,
                    {
                        autoAlpha: 1,
                        y: 0,
                        scale: 1,
                        duration: 0.5,
                        stagger: 0.055,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'kpi',
                );
            }

            if (barFills.length > 0) {
                tl.fromTo(
                    barFills,
                    { scaleX: 0, transformOrigin: 'left center' },
                    {
                        scaleX: 1,
                        duration: 0.6,
                        ease: 'power2.out',
                        clearProps: 'transform',
                    },
                    'kpi+=0.14',
                );
            }

            tl.addLabel('projects', 'kpi+=0.15');

            if (projectHeader.length > 0) {
                markEntered(projectHeader);
                tl.to(
                    projectHeader,
                    {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.42,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'projects',
                );
            }

            if (projectCards.length > 0) {
                markEntered(projectCards);
                tl.to(
                    projectCards,
                    {
                        autoAlpha: 1,
                        y: 0,
                        scale: 1,
                        duration: 0.52,
                        stagger: 0.065,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'projects+=0.05',
                );
            }

            if (progressRings.length > 0) {
                tl.from(
                    progressRings,
                    {
                        strokeDashoffset: 138.23,
                        duration: 0.68,
                        stagger: 0.065,
                        ease: 'power2.out',
                        clearProps: 'strokeDashoffset',
                    },
                    'projects+=0.14',
                );
            }

            // 2. Totals Strip: folded smoothly into timeline when visible, ScrollTrigger when below fold
            if (totalsStrip.length > 0) {
                markEntered(totalsStrip);
                if (stripInView) {
                    tl.to(
                        totalsStrip,
                        {
                            autoAlpha: 1,
                            y: 0,
                            duration: 0.46,
                            clearProps: 'transform,opacity,visibility',
                        },
                        'projects+=0.17',
                    );
                } else {
                    gsap.to(totalsStrip, {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.54,
                        ease: 'power3.out',
                        clearProps: 'transform,opacity,visibility',
                        scrollTrigger: {
                            trigger: totalsStrip[0],
                            start: 'top 90%',
                            once: true,
                        },
                    });
                }
            }

            // 3. Lower Operational Cards: folded smoothly into timeline when visible, ScrollTrigger when below fold
            if (opsPanels.length > 0) {
                markEntered(opsPanels);
                if (opsInView) {
                    tl.to(
                        opsPanels,
                        {
                            autoAlpha: 1,
                            y: 0,
                            scale: 1,
                            duration: 0.52,
                            stagger: 0.08,
                            clearProps: 'transform,opacity,visibility',
                        },
                        'projects+=0.22',
                    );
                } else {
                    gsap.to(opsPanels, {
                        autoAlpha: 1,
                        y: 0,
                        scale: 1,
                        duration: 0.62,
                        stagger: 0.09,
                        ease: 'power3.out',
                        clearProps: 'transform,opacity,visibility',
                        scrollTrigger: {
                            trigger: opsGroup || opsPanels[0],
                            start: 'top 86%',
                            once: true,
                        },
                    });
                }
            }

            // On SPA navigation, `onSwap` already committed the cloaked layout -> play immediately without 1-frame dead gap
            let startRafId = null;
            if (
                !isWorkspaceTransition &&
                typeof window !== 'undefined' &&
                typeof window.requestAnimationFrame === 'function'
            ) {
                startRafId = window.requestAnimationFrame(() => {
                    startRafId = null;
                    tl.play(0);
                });
            } else {
                tl.play(0);
            }

            // 4. Bind GSAP quickTo hover & press interactions
            bindAllInteractions(root, { reduceMotion: false, cleanups });

            // 5. Bind sliding GSAP filter pill + smooth directional Flip & height transitions
            bindProjectFilterMotion(root, { reduceMotion: false, cleanups });

            return () => {
                if (startRafId !== null && typeof window !== 'undefined') {
                    window.cancelAnimationFrame(startRafId);
                    startRafId = null;
                }
                settleDashboardMotion();
                tl.kill();
                headingSplit?.revert();
                cleanups.forEach((fn) => fn());
            };
        },
        root,
    );
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboardMotion, { once: true });
    } else {
        initDashboardMotion();
    }

    document.addEventListener('livewire:navigating', cleanupDashboardMotion);
    document.addEventListener('livewire:navigated', initDashboardMotion);
}
