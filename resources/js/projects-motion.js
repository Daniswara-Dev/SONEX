import gsap from 'gsap';
import { Flip } from 'gsap/Flip';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';

gsap.registerPlugin(ScrollTrigger, SplitText, Flip);

const SHADOW_REST = '4px 4px 0 #1C1B1B';
const SHADOW_HOVER = '7px 8px 0 #1C1B1B';
const SHADOW_PRESS = '2px 2px 0 #1C1B1B';

// Complementary motion media queries so gsap.matchMedia() always executes on every device
export const PROJECTS_MEDIA_QUERIES = Object.freeze({
    reduceMotion: '(prefers-reduced-motion: reduce)',
    allowMotion: '(prefers-reduced-motion: no-preference)',
});

export const PROJECT_MOTION_CONFIG = {
    maxStaggerRows: 12,
    spaEntryDelay: 0.02,
    heroPillDuration: 0.44,
    heroHeadingDuration: 0.48,
    heroHeadingStagger: 0.038,
    heroItemDuration: 0.42,
    heroItemStagger: 0.045,
    heroCtaDuration: 0.46,
    panelDuration: 0.5,
    panelStagger: 0.065,
    rowDuration: 0.44,
    rowStagger: 0.052,
    filterDuration: 0.44,
    scrollStart: 'top 88%',
    ease: 'power3.out',
    popEase: 'back.out(1.7)',
};

const enteredElements = new WeakSet();
const animatedDynamicNodes = new WeakSet();

let activeMatchMedia = null;
let activeRoot = null;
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

export function refreshProjectsScrollTriggersSafely() {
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

export function prefersReducedMotion() {
    return (
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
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
    return el.getBoundingClientRect().top < (window.innerHeight || 900) * ratio;
}

function isTruncatedOverflow(el) {
    if (!el || !el.classList?.contains('truncate')) {
        return false;
    }
    return el.scrollWidth > el.clientWidth + 2;
}

/**
 * Lazy-initialized GSAP quickTo hover & press reaction for Neo-Brutalist cards on Proyek & Brief pages.
 * Follows gsap-performance: zero upfront tween allocations, GPU-only transforms, dynamic will-change,
 * and skips hover lift while actively scrolling so cards never stutter under the pointer.
 */
function bindProjectCardQuickTo(card, { reduceMotion = false, cleanups }) {
    if (!card || card.dataset.projectsHoverBound === '1') {
        return;
    }
    card.dataset.projectsHoverBound = '1';

    if (reduceMotion) {
        const onEnter = () => {
            card.style.boxShadow = SHADOW_HOVER;
        };
        const onLeave = () => {
            card.style.boxShadow = SHADOW_REST;
        };
        card.addEventListener('pointerenter', onEnter);
        card.addEventListener('pointerleave', onLeave);
        cleanups.push(() => {
            card.removeEventListener('pointerenter', onEnter);
            card.removeEventListener('pointerleave', onLeave);
            delete card.dataset.projectsHoverBound;
        });
        return;
    }

    let xTo = null;
    let yTo = null;
    let scaleTo = null;
    let isHovered = false;

    const ensureQuickTo = () => {
        if (xTo) {
            return;
        }
        xTo = gsap.quickTo(card, 'x', { duration: 0.22, ease: 'power3.out' });
        yTo = gsap.quickTo(card, 'y', { duration: 0.22, ease: 'power3.out' });
        scaleTo = gsap.quickTo(card, 'scale', { duration: 0.22, ease: 'power3.out' });
    };

    const onEnter = () => {
        if (typeof window !== 'undefined' && window.__sonexIsScrolling) {
            return;
        }
        ensureQuickTo();
        isHovered = true;
        card.style.willChange = 'transform';
        xTo(-2.5);
        yTo(-3.5);
        scaleTo(1.006);
        card.style.boxShadow = SHADOW_HOVER;
    };

    const onLeave = () => {
        isHovered = false;
        if (xTo && yTo && scaleTo) {
            xTo(0);
            yTo(0);
            scaleTo(1);
        }
        card.style.boxShadow = SHADOW_REST;
        card.style.willChange = '';
    };

    const onDown = (event) => {
        const target = event.target;
        if (target instanceof Element && target.closest('a, button, input, select, textarea, label')) {
            return;
        }
        ensureQuickTo();
        xTo(1);
        yTo(1);
        scaleTo(0.994);
        card.style.boxShadow = SHADOW_PRESS;
    };

    const onUp = () => {
        if (!xTo) {
            return;
        }
        if (isHovered) {
            xTo(-2.5);
            yTo(-3.5);
            scaleTo(1.006);
            card.style.boxShadow = SHADOW_HOVER;
        } else {
            xTo(0);
            yTo(0);
            scaleTo(1);
            card.style.boxShadow = SHADOW_REST;
        }
    };

    card.addEventListener('pointerenter', onEnter);
    card.addEventListener('pointerleave', onLeave);
    card.addEventListener('pointerdown', onDown);
    card.addEventListener('pointerup', onUp);
    card.addEventListener('pointercancel', onLeave);

    cleanups.push(() => {
        card.removeEventListener('pointerenter', onEnter);
        card.removeEventListener('pointerleave', onLeave);
        card.removeEventListener('pointerdown', onDown);
        card.removeEventListener('pointerup', onUp);
        card.removeEventListener('pointercancel', onLeave);
        gsap.killTweensOf(card);
        card.style.willChange = '';
        delete card.dataset.projectsHoverBound;
    });
}

/**
 * Lazy-initialized GSAP quickTo micro-choreography for project list rows on /projects:
 * - main title/meta glides gently right (+6px)
 * - risk & status badges lift with subtle editorial tilt
 * - Detail -> action button nudges subtly right (+2.5px)
 */
function bindProjectRowQuickTo(row, { reduceMotion = false, cleanups }) {
    if (!row || reduceMotion || row.dataset.projectsRowBound === '1') {
        return;
    }
    row.dataset.projectsRowBound = '1';

    const content = row.querySelector('[data-projects-row-main]');
    const badges = Array.from(row.querySelectorAll('[data-projects-row-badge]'));
    const actionBtn = row.querySelector('[data-projects-row-action]');
    if (!content) {
        return;
    }

    let xTo = null;
    let actionXTo = null;
    let badgeControls = null;

    const ensureQuickTo = () => {
        if (xTo) {
            return;
        }
        xTo = gsap.quickTo(content, 'x', { duration: 0.24, ease: 'power3.out' });
        if (actionBtn) {
            actionXTo = gsap.quickTo(actionBtn, 'x', { duration: 0.24, ease: 'power3.out' });
        }
        if (badges.length > 0) {
            badgeControls = badges.map((badge) => ({
                y: gsap.quickTo(badge, 'y', { duration: 0.24, ease: 'power3.out' }),
                scale: gsap.quickTo(badge, 'scale', { duration: 0.24, ease: 'back.out(1.6)' }),
                rot: gsap.quickTo(badge, 'rotation', { duration: 0.24, ease: 'power3.out' }),
            }));
        }
    };

    const onEnter = () => {
        if (typeof window !== 'undefined' && window.__sonexIsScrolling) {
            return;
        }
        ensureQuickTo();
        content.style.willChange = 'transform';
        xTo(6);
        actionXTo?.(2.5);
        badgeControls?.forEach((ctrl, idx) => {
            ctrl.y(-2);
            ctrl.scale(1.045);
            ctrl.rot(idx % 2 === 0 ? -1.5 : 1.5);
        });
    };

    const onLeave = () => {
        if (xTo) {
            xTo(0);
        }
        actionXTo?.(0);
        badgeControls?.forEach((ctrl) => {
            ctrl.y(0);
            ctrl.scale(1);
            ctrl.rot(0);
        });
        content.style.willChange = '';
    };

    row.addEventListener('pointerenter', onEnter);
    row.addEventListener('pointerleave', onLeave);
    row.addEventListener('pointercancel', onLeave);

    cleanups.push(() => {
        row.removeEventListener('pointerenter', onEnter);
        row.removeEventListener('pointerleave', onLeave);
        row.removeEventListener('pointercancel', onLeave);
        gsap.killTweensOf(content);
        if (actionBtn) {
            gsap.killTweensOf(actionBtn);
        }
        if (badges.length > 0) {
            gsap.killTweensOf(badges);
        }
        content.style.willChange = '';
        delete row.dataset.projectsRowBound;
    });
}

/**
 * Coordinates GSAP Flip + smooth height glide + ghost exit + editorial staggered enter
 * whenever Livewire filters, searches, resets, or deletes rows in Daftar Proyek (/projects).
 *
 * Uses Livewire's `commit` hook (fires exactly ONCE per component round-trip) instead of
 * per-node `morph`/`morphed` hooks, eliminating partial-snapshot corruption and flicker.
 */
function bindIndexLivewireTransitions(root, { reduceMotion, cleanups }) {
    if (reduceMotion || typeof window === 'undefined') {
        return;
    }

    const rowsContainer = root.querySelector('[data-projects-rows-container]');
    if (!rowsContainer) {
        return;
    }

    const countPill = root.querySelector('[data-projects-count-pill]');
    let pendingSnapshot = null;
    let activeFilterTl = null;
    let activeGhosts = [];

    const clearActiveGhosts = () => {
        while (activeGhosts.length > 0) {
            const ghost = activeGhosts.pop();
            gsap.killTweensOf(ghost);
            ghost.remove();
        }
    };

    const finishActiveFilterAnim = () => {
        if (activeFilterTl) {
            activeFilterTl.kill();
            activeFilterTl = null;
        }
        clearActiveGhosts();
        gsap.set(rowsContainer, { clearProps: 'height,overflow,position' });
    };

    const captureSnapshot = () => {
        if (!root.isConnected || !rowsContainer.isConnected) {
            return;
        }

        finishActiveFilterAnim();

        const prevRows = Array.from(rowsContainer.querySelectorAll('[data-projects-row]'));
        const prevEmpty = rowsContainer.querySelector('[data-projects-empty]');
        const prevHeight = rowsContainer.getBoundingClientRect().height;
        const prevIds = prevRows.map((r) => r.dataset.projectId || r.getAttribute('wire:key') || '');

        const ghosts = prevRows.map((row) => {
            const clone = row.cloneNode(true);
            clone.removeAttribute('wire:key');
            clone.removeAttribute('data-projects-row');
            clone.removeAttribute('data-projects-reveal');
            clone.setAttribute('aria-hidden', 'true');
            clone.style.position = 'absolute';
            clone.style.top = `${row.offsetTop}px`;
            clone.style.left = '0';
            clone.style.right = '0';
            clone.style.height = `${row.offsetHeight}px`;
            clone.style.pointerEvents = 'none';
            clone.style.zIndex = '0';
            clone.style.backgroundColor = '#FFFFFF';
            return {
                id: row.dataset.projectId || row.getAttribute('wire:key') || '',
                clone,
            };
        });

        pendingSnapshot = {
            prevHeight,
            prevIds,
            hadEmpty: Boolean(prevEmpty),
            flipState: prevRows.length > 0 ? Flip.getState(prevRows) : null,
            ghosts,
            prevCountText: countPill ? (countPill.textContent || '').trim() : '',
        };
    };

    const animateAfterUpdate = () => {
        if (!pendingSnapshot || !root.isConnected || !rowsContainer.isConnected) {
            pendingSnapshot = null;
            return;
        }

        const snap = pendingSnapshot;
        pendingSnapshot = null;

        const nextRows = Array.from(rowsContainer.querySelectorAll('[data-projects-row]'));
        const nextEmpty = rowsContainer.querySelector('[data-projects-empty]');
        const nextIds = nextRows.map((r) => r.dataset.projectId || r.getAttribute('wire:key') || '');
        const hasEmpty = Boolean(nextEmpty);

        const listChanged = snap.prevIds.join(',') !== nextIds.join(',') || snap.hadEmpty !== hasEmpty;
        if (!listChanged) {
            return;
        }

        nextRows.forEach((row) => bindProjectRowQuickTo(row, { reduceMotion: false, cleanups }));

        const prevIdSet = new Set(snap.prevIds);
        const nextIdSet = new Set(nextIds);

        const removedGhosts = snap.ghosts.filter((g) => !nextIdSet.has(g.id));
        const survivingRows = nextRows.filter((row) =>
            prevIdSet.has(row.dataset.projectId || row.getAttribute('wire:key') || ''),
        );
        const enteringRows = nextRows
            .filter((row) => !prevIdSet.has(row.dataset.projectId || row.getAttribute('wire:key') || ''))
            .slice(0, PROJECT_MOTION_CONFIG.maxStaggerRows);

        const nextHeight = rowsContainer.getBoundingClientRect().height;
        const heightDelta = Math.abs(nextHeight - snap.prevHeight);

        const tl = gsap.timeline({
            onComplete: () => {
                clearActiveGhosts();
                gsap.set(rowsContainer, { clearProps: 'height,overflow,position' });
                if (survivingRows.length > 0) {
                    gsap.set(survivingRows, { clearProps: 'position,zIndex' });
                }
                if (activeFilterTl === tl) {
                    activeFilterTl = null;
                }
                refreshProjectsScrollTriggersSafely();
            },
        });
        activeFilterTl = tl;

        // 1. Smoothly glide container height so Daftar Proyek never snaps abruptly
        if (heightDelta > 1 || removedGhosts.length > 0) {
            gsap.set(rowsContainer, {
                position: 'relative',
                overflow: 'hidden',
                height: snap.prevHeight,
            });
            tl.to(
                rowsContainer,
                {
                    height: nextHeight,
                    duration: PROJECT_MOTION_CONFIG.filterDuration,
                    ease: PROJECT_MOTION_CONFIG.ease,
                },
                0,
            );
        }

        // 2. Smoothly fade & glide out removed rows via non-interactive ghosts
        if (removedGhosts.length > 0) {
            const ghostNodes = removedGhosts.map((g) => {
                rowsContainer.appendChild(g.clone);
                activeGhosts.push(g.clone);
                return g.clone;
            });
            tl.to(
                ghostNodes,
                {
                    autoAlpha: 0,
                    x: -12,
                    y: -6,
                    duration: 0.26,
                    stagger: 0.025,
                    ease: 'power2.in',
                },
                0,
            );
        }

        // 3. Smoothly Flip surviving rows above fading ghosts into their new slots
        if (survivingRows.length > 0 && snap.flipState) {
            gsap.set(survivingRows, { position: 'relative', zIndex: 2 });
            const flipTween = Flip.from(snap.flipState, {
                targets: survivingRows,
                duration: PROJECT_MOTION_CONFIG.filterDuration,
                ease: PROJECT_MOTION_CONFIG.ease,
                simple: true,
                clearProps: 'transform',
            });
            tl.add(flipTween, removedGhosts.length > 0 ? 0.04 : 0);
        }

        // 4. Stagger newly revealed rows or empty state cleanly into place
        if (enteringRows.length > 0) {
            tl.fromTo(
                enteringRows,
                { autoAlpha: 0, x: -8, y: 12 },
                {
                    autoAlpha: 1,
                    x: 0,
                    y: 0,
                    duration: 0.42,
                    stagger: 0.05,
                    ease: PROJECT_MOTION_CONFIG.ease,
                    clearProps: 'transform,opacity,visibility',
                },
                0.05,
            );
        } else if (nextEmpty) {
            tl.fromTo(
                nextEmpty,
                { autoAlpha: 0, y: 12, scale: 0.988 },
                {
                    autoAlpha: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.36,
                    ease: PROJECT_MOTION_CONFIG.ease,
                    clearProps: 'transform,opacity,visibility',
                },
                0.08,
            );
        }

        // 5. Tactile pop on the "X proyek" count pill
        if (countPill) {
            const nextCountText = (countPill.textContent || '').trim();
            if (nextCountText && nextCountText !== snap.prevCountText) {
                tl.fromTo(
                    countPill,
                    { scale: 0.86 },
                    {
                        scale: 1,
                        duration: 0.32,
                        ease: PROJECT_MOTION_CONFIG.popEase,
                        clearProps: 'transform',
                    },
                    0.06,
                );
            }
        }
    };

    let offCommit = null;

    const matchesComponent = (component) => {
        const compEl = component?.el;
        if (!compEl) {
            return false;
        }
        return compEl === root || compEl.contains(root) || root.contains(compEl);
    };

    const attachLivewireHooks = () => {
        if (typeof window.Livewire?.hook !== 'function') {
            return;
        }

        // Capture exactly ONCE on the component root right before DOM diffing (`morph`)
        // and animate ONCE right after DOM diffing completes (`morphed`), never per child node.
        let morphInFlight = false;
        const offMorph = window.Livewire.hook('morph', ({ el, component }) => {
            if (morphInFlight || !matchesComponent(component)) {
                return;
            }
            if (el && component?.el && el !== component.el) {
                return;
            }
            morphInFlight = true;
            captureSnapshot();
        });

        const offMorphed = window.Livewire.hook('morphed', ({ el, component }) => {
            if (!morphInFlight || !matchesComponent(component)) {
                return;
            }
            if (el && component?.el && el !== component.el) {
                return;
            }
            morphInFlight = false;
            animateAfterUpdate();
        });

        offCommit = () => {
            morphInFlight = false;
            if (typeof offMorph === 'function') {
                offMorph();
            }
            if (typeof offMorphed === 'function') {
                offMorphed();
            }
        };
    };

    if (window.Livewire) {
        attachLivewireHooks();
    } else {
        const onLivewireInit = () => attachLivewireHooks();
        document.addEventListener('livewire:init', onLivewireInit, { once: true });
        cleanups.push(() => document.removeEventListener('livewire:init', onLivewireInit));
    }

    cleanups.push(() => {
        finishActiveFilterAnim();
        pendingSnapshot = null;
        if (typeof offCommit === 'function') {
            offCommit();
            offCommit = null;
        }
    });
}

/**
 * Observes Livewire dynamic updates on /projects/intake:
 * - Switching Paste Chat <-> Upload PDF mode panel
 * - Revealing the AI Audit Result section once audit completes
 * - Popping in newly added deliverables or red flags
 */
function bindIntakeLivewireTransitions(root, { reduceMotion, cleanups }) {
    if (reduceMotion || typeof MutationObserver === 'undefined') {
        return;
    }

    root.querySelectorAll(
        '[data-intake-mode-panel], [data-intake-audit-result], [data-intake-scope-item], [data-intake-red-flag]',
    ).forEach((el) => animatedDynamicNodes.add(el));

    const observer = new MutationObserver((mutations) => {
        let auditSection = null;
        let modePanel = null;
        const freshItems = [];

        for (const mutation of mutations) {
            if (mutation.type !== 'childList' || !mutation.addedNodes?.length) {
                continue;
            }
            for (const node of mutation.addedNodes) {
                if (node.nodeType !== 1) {
                    continue;
                }
                if (node.matches?.('[data-intake-audit-result]') && !animatedDynamicNodes.has(node)) {
                    animatedDynamicNodes.add(node);
                    auditSection = node;
                    continue;
                }
                const nestedAudit = node.querySelector?.('[data-intake-audit-result]');
                if (nestedAudit && !animatedDynamicNodes.has(nestedAudit)) {
                    animatedDynamicNodes.add(nestedAudit);
                    auditSection = nestedAudit;
                    continue;
                }
                if (node.matches?.('[data-intake-mode-panel]') && !animatedDynamicNodes.has(node)) {
                    animatedDynamicNodes.add(node);
                    modePanel = node;
                    continue;
                }
                if (
                    node.matches?.('[data-intake-scope-item], [data-intake-red-flag]') &&
                    !animatedDynamicNodes.has(node)
                ) {
                    animatedDynamicNodes.add(node);
                    freshItems.push(node);
                }
            }
        }

        if (modePanel) {
            gsap.fromTo(
                modePanel,
                { autoAlpha: 0, y: 10 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.3,
                    ease: PROJECT_MOTION_CONFIG.ease,
                    clearProps: 'transform,opacity,visibility',
                },
            );
        }

        if (auditSection) {
            const riskBadge = auditSection.querySelector('[data-intake-risk-badge]');
            const auditItems = Array.from(
                auditSection.querySelectorAll('[data-intake-scope-item], [data-intake-red-flag]'),
            ).slice(0, PROJECT_MOTION_CONFIG.maxStaggerRows);
            auditItems.forEach((el) => animatedDynamicNodes.add(el));

            const tl = gsap.timeline({
                defaults: { ease: PROJECT_MOTION_CONFIG.ease },
                onComplete: () => refreshProjectsScrollTriggersSafely(),
            });
            tl.fromTo(
                auditSection,
                { autoAlpha: 0, y: 20, scale: 0.988 },
                {
                    autoAlpha: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.5,
                    clearProps: 'transform,opacity,visibility',
                },
                0,
            );
            if (riskBadge) {
                tl.fromTo(
                    riskBadge,
                    { scale: 0.86, autoAlpha: 0 },
                    {
                        scale: 1,
                        autoAlpha: 1,
                        duration: 0.36,
                        ease: PROJECT_MOTION_CONFIG.popEase,
                        clearProps: 'transform,opacity,visibility',
                    },
                    0.12,
                );
            }
            if (auditItems.length > 0) {
                tl.fromTo(
                    auditItems,
                    { autoAlpha: 0, x: -8, y: 8 },
                    {
                        autoAlpha: 1,
                        x: 0,
                        y: 0,
                        duration: 0.36,
                        stagger: 0.04,
                        clearProps: 'transform,opacity,visibility',
                    },
                    0.16,
                );
            }
            return;
        }

        if (freshItems.length > 0) {
            gsap.fromTo(
                freshItems.slice(0, 6),
                { autoAlpha: 0, y: 10, scale: 0.988 },
                {
                    autoAlpha: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.32,
                    stagger: 0.04,
                    ease: PROJECT_MOTION_CONFIG.ease,
                    clearProps: 'transform,opacity,visibility',
                },
            );
        }
    });

    observer.observe(root, { childList: true, subtree: true });

    cleanups.push(() => {
        observer.disconnect();
    });
}

/**
 * Adds tactile feedback on /projects/{id} when adjusting revisions.
 */
function bindShowInteractions(root, { reduceMotion, cleanups }) {
    if (reduceMotion) {
        return;
    }

    const revDisplay = root.querySelector('[data-projects-revision-count]');
    if (!revDisplay || typeof MutationObserver === 'undefined') {
        return;
    }

    const observer = new MutationObserver(() => {
        gsap.fromTo(
            revDisplay,
            { scale: 0.88 },
            {
                scale: 1,
                duration: 0.3,
                ease: PROJECT_MOTION_CONFIG.popEase,
                overwrite: 'auto',
                clearProps: 'transform',
            },
        );
    });

    observer.observe(revDisplay, { childList: true, characterData: true, subtree: true });
    cleanups.push(() => observer.disconnect());
}

export function cleanupProjectsMotion() {
    if (activeMatchMedia) {
        activeMatchMedia.revert();
        activeMatchMedia = null;
    }
    activeRoot = null;
}

export function initProjectsMotion() {
    if (typeof document === 'undefined') {
        return;
    }

    const root = document.querySelector('[data-sonex-projects]');
    if (!root) {
        cleanupProjectsMotion();
        delete document.documentElement.dataset.projectsReady;
        return;
    }

    if (root === activeRoot) {
        return;
    }

    cleanupProjectsMotion();
    bindScrollTriggerRefreshGuard();
    activeRoot = root;

    const variant = root.dataset.sonexProjects || 'index';
    activeMatchMedia = gsap.matchMedia();

    activeMatchMedia.add(
        PROJECTS_MEDIA_QUERIES,
        (context) => {
            const { reduceMotion } = context.conditions;
            const cleanups = [];

            const allReveal = root.querySelectorAll('[data-projects-reveal]');

            if (reduceMotion) {
                gsap.set(allReveal, { clearProps: 'all' });
                document.documentElement.dataset.projectsReady = 'true';
                delete document.documentElement.dataset.workspaceRefresh;
                markEntered(allReveal);
                root.querySelectorAll('[data-projects-hover="card"]').forEach((card) => {
                    bindProjectCardQuickTo(card, { reduceMotion: true, cleanups });
                });
                return () => {
                    cleanups.forEach((fn) => fn());
                };
            }

            const heroPills = getFresh(root.querySelectorAll('[data-projects-hero-pill]'));
            const heroHeading = root.querySelector('[data-gsap-heading]');
            const heroItems = getFresh(root.querySelectorAll('[data-gsap-hero-item]'));
            const heroCtas = getFresh(root.querySelectorAll('[data-projects-hero-cta]'));
            const panels = getFresh(root.querySelectorAll('[data-projects-panel]'));
            const rows = getFresh(root.querySelectorAll('[data-projects-row]'));
            const countPill = root.querySelector('[data-projects-count-pill]');

            const immediatePanels = [];
            const scrollPanels = [];
            panels.forEach((panel) => {
                if (isInInitialViewport(panel, 0.94)) {
                    immediatePanels.push(panel);
                } else {
                    scrollPanels.push(panel);
                }
            });

            const immediateRows = rows.slice(0, PROJECT_MOTION_CONFIG.maxStaggerRows);
            const overflowRows = rows.slice(PROJECT_MOTION_CONFIG.maxStaggerRows);
            const rowBadges = immediateRows.flatMap((row) =>
                Array.from(row.querySelectorAll('[data-projects-row-badge]')),
            );

            const isWorkspaceTransition = Boolean(
                window.__sonexTransitionController?.isTransitioning?.() ||
                    document.documentElement.dataset.sidebarTransition === 'in',
            );

            // Prepare SplitText / truncation check BEFORE bulk gsap.set writes (Read -> Write avoids forced sync reflow)
            let headingSplit = null;
            let plainHeading = null;
            if (heroHeading && !enteredElements.has(heroHeading)) {
                enteredElements.add(heroHeading);
                if (isTruncatedOverflow(heroHeading)) {
                    plainHeading = heroHeading;
                } else {
                    headingSplit = SplitText.create(heroHeading, {
                        type: 'words',
                        mask: 'words',
                        aria: 'auto',
                    });
                }
            }

            // Set initial GSAP states synchronously BEFORE lifting pre-paint CSS cloak (zero flash)
            if (plainHeading) {
                gsap.set(plainHeading, { autoAlpha: 0, y: 14 });
            } else if (headingSplit) {
                gsap.set(heroHeading, { autoAlpha: 1, y: 0 });
                gsap.set(headingSplit.words, { yPercent: 108, autoAlpha: 0 });
            }
            if (heroPills.length > 0) {
                gsap.set(heroPills, { autoAlpha: 0, y: 10, scale: 0.94, rotation: -2 });
            }
            if (heroItems.length > 0) {
                gsap.set(heroItems, { autoAlpha: 0, y: 12, scale: 0.99 });
            }
            if (heroCtas.length > 0) {
                gsap.set(heroCtas, { autoAlpha: 0, x: 14, y: 6, scale: 0.97 });
            }
            if (immediatePanels.length > 0) {
                gsap.set(immediatePanels, { autoAlpha: 0, y: 18, scale: 0.988 });
            }
            if (scrollPanels.length > 0) {
                gsap.set(scrollPanels, { autoAlpha: 0, y: 24, scale: 0.986 });
            }
            if (immediateRows.length > 0) {
                // Avoid double-opacity (parent list panel already fades 0 -> 1); glide rows cleanly on GPU transform only
                gsap.set(immediateRows, { x: -10, y: 8 });
            }
            if (overflowRows.length > 0) {
                gsap.set(overflowRows, { clearProps: 'all' });
                markEntered(overflowRows);
            }

            document.documentElement.dataset.projectsReady = 'true';
            delete document.documentElement.dataset.workspaceRefresh;

            // Unified choreographed opening timeline (immediate start on SPA enter eliminates 1-frame dead gap)
            const tl = gsap.timeline({
                paused: true,
                delay: 0,
                defaults: { duration: 0.48, ease: PROJECT_MOTION_CONFIG.ease },
            });

            tl.addLabel('intro', 0);

            if (heroPills.length > 0) {
                markEntered(heroPills);
                tl.to(
                    heroPills,
                    {
                        autoAlpha: 1,
                        y: 0,
                        scale: 1,
                        rotation: 0,
                        duration: PROJECT_MOTION_CONFIG.heroPillDuration,
                        ease: PROJECT_MOTION_CONFIG.popEase,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'intro',
                );
            }

            if (headingSplit && headingSplit.words.length > 0) {
                tl.to(
                    headingSplit.words,
                    {
                        yPercent: 0,
                        autoAlpha: 1,
                        duration: PROJECT_MOTION_CONFIG.heroHeadingDuration,
                        stagger: PROJECT_MOTION_CONFIG.heroHeadingStagger,
                        ease: PROJECT_MOTION_CONFIG.ease,
                        onComplete: () => {
                            headingSplit?.revert();
                            headingSplit = null;
                        },
                    },
                    heroPills.length > 0 ? 'intro+=0.03' : 'intro',
                );
            } else if (plainHeading) {
                tl.to(
                    plainHeading,
                    {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.44,
                        clearProps: 'transform,opacity,visibility',
                    },
                    heroPills.length > 0 ? 'intro+=0.03' : 'intro',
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
                        duration: PROJECT_MOTION_CONFIG.heroItemDuration,
                        stagger: PROJECT_MOTION_CONFIG.heroItemStagger,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'intro+=0.05',
                );
            }

            if (heroCtas.length > 0) {
                markEntered(heroCtas);
                tl.to(
                    heroCtas,
                    {
                        autoAlpha: 1,
                        x: 0,
                        y: 0,
                        scale: 1,
                        duration: PROJECT_MOTION_CONFIG.heroCtaDuration,
                        ease: PROJECT_MOTION_CONFIG.ease,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'intro+=0.07',
                );
            }

            tl.addLabel('content', 'intro+=0.09');

            if (immediatePanels.length > 0) {
                markEntered(immediatePanels);
                tl.to(
                    immediatePanels,
                    {
                        autoAlpha: 1,
                        y: 0,
                        scale: 1,
                        duration: PROJECT_MOTION_CONFIG.panelDuration,
                        stagger: PROJECT_MOTION_CONFIG.panelStagger,
                        clearProps: 'transform,opacity,visibility',
                    },
                    'content',
                );
            }

            // Cascade rows tightly with the list card (transform-only so parent × child opacity never compounds)
            if (immediateRows.length > 0) {
                markEntered(immediateRows);
                tl.to(
                    immediateRows,
                    {
                        x: 0,
                        y: 0,
                        duration: PROJECT_MOTION_CONFIG.rowDuration,
                        stagger: PROJECT_MOTION_CONFIG.rowStagger,
                        clearProps: 'transform',
                    },
                    'content+=0.03',
                );
            }

            if (rowBadges.length > 0) {
                tl.fromTo(
                    rowBadges.slice(0, PROJECT_MOTION_CONFIG.maxStaggerRows * 2),
                    { scale: 0.88 },
                    {
                        scale: 1,
                        duration: 0.34,
                        stagger: 0.024,
                        ease: PROJECT_MOTION_CONFIG.popEase,
                        clearProps: 'transform',
                    },
                    'content+=0.14',
                );
            }

            if (countPill && !enteredElements.has(countPill)) {
                enteredElements.add(countPill);
                tl.fromTo(
                    countPill,
                    { scale: 0.86 },
                    {
                        scale: 1,
                        duration: 0.34,
                        ease: PROJECT_MOTION_CONFIG.popEase,
                        clearProps: 'transform',
                    },
                    'content+=0.16',
                );
            }

            // Below-the-fold panels reveal cleanly on scroll (scoped inside matchMedia for automatic cleanup)
            if (scrollPanels.length > 0) {
                markEntered(scrollPanels);
                scrollPanels.forEach((panel) => {
                    gsap.to(panel, {
                        autoAlpha: 1,
                        y: 0,
                        scale: 1,
                        duration: 0.54,
                        ease: PROJECT_MOTION_CONFIG.ease,
                        clearProps: 'transform,opacity,visibility',
                        scrollTrigger: {
                            trigger: panel,
                            start: PROJECT_MOTION_CONFIG.scrollStart,
                            once: true,
                        },
                    });
                });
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

            // Bind lazy quickTo micro-interactions
            root.querySelectorAll('[data-projects-hover="card"]').forEach((card) => {
                bindProjectCardQuickTo(card, { reduceMotion: false, cleanups });
            });
            root.querySelectorAll('[data-projects-row]').forEach((row) => {
                bindProjectRowQuickTo(row, { reduceMotion: false, cleanups });
            });

            // Bind variant-specific Livewire dynamic transitions
            if (variant === 'index') {
                bindIndexLivewireTransitions(root, { reduceMotion: false, cleanups });
            } else if (variant === 'intake') {
                bindIntakeLivewireTransitions(root, { reduceMotion: false, cleanups });
            } else if (variant === 'show') {
                bindShowInteractions(root, { reduceMotion: false, cleanups });
            }

            return () => {
                if (startRafId !== null && typeof window !== 'undefined') {
                    window.cancelAnimationFrame(startRafId);
                    startRafId = null;
                }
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
        document.addEventListener('DOMContentLoaded', initProjectsMotion, { once: true });
    } else {
        initProjectsMotion();
    }

    document.addEventListener('livewire:navigating', cleanupProjectsMotion);
    document.addEventListener('livewire:navigated', initProjectsMotion);
}
