import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export const MOTION_EASE = [0.22, 1, 0.36, 1];
export const MOTION_EASE_EXIT = [0.4, 0, 0.9, 0.55];
export const MOTION_EASE_GSAP = 'power3.out';
export const MOTION_EASE_INOUT = 'power3.inOut';
export const MOTION_EASE_MOMENTUM = 'expo.out';
export const MOTION_EASE_POP = 'back.out(1.3)';

export const MOTION_SPRING_SMOOTH = {
    type: 'gsap',
    ease: MOTION_EASE_GSAP,
    duration: 0.65,
};

export const MOTION_SPRING_BUTTON = {
    type: 'gsap',
    ease: MOTION_EASE_GSAP,
    duration: 0.24,
};

export const MOTION_SPRING_CARD = {
    type: 'gsap',
    ease: MOTION_EASE_GSAP,
    duration: 0.28,
};

export const MOTION_SPRING_ICON = {
    type: 'gsap',
    ease: MOTION_EASE_POP,
    duration: 0.3,
};

export const MOTION_SPRING_TAB = {
    type: 'gsap',
    ease: MOTION_EASE_INOUT,
    duration: 0.62,
};

export const MOTION_DURATIONS = {
    workspaceTransition: 0.8,
    pageExit: 0.35,
    pageEnter: 0.55,
    modal: 0.68,
    drawer: 0.76,
    dropdown: 0.48,
    tab: 0.58,
    card: 0.68,
    scrollReveal: 0.7,
    chatMsg: 0.46,
    button: 0.24,
    icon: 0.3,
    stagger: 0.06,
};

const EXCLUDED_SELECTOR =
    '.sonex-ai-avatar, [data-sonex-ai-avatar], [data-sonex-welcome-screen], [data-sonex-ghost], [data-auth-card], .auth-card, [data-route-skeleton]';

const activeCleanups = [];
let boundButtons = new WeakSet();
let boundCards = new WeakSet();
let boundInputs = new WeakSet();
let activeCtx = null;
let mutationObserver = null;
let rebindRafId = null;
let livewireHookBound = false;
let initializedScope = null;
let initializedMain = null;
const countedElements = new WeakSet();
const revealedElements = new WeakSet();
const badgeTextCache = new WeakMap();

export function isMotionReduced() {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return false;
    }
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function shouldAnimateElement(el) {
    if (!el || typeof el.closest !== 'function') {
        return false;
    }
    if (el.closest(EXCLUDED_SELECTOR)) {
        return false;
    }
    if (el.hasAttribute('disabled') || el.getAttribute('aria-disabled') === 'true') {
        return false;
    }
    return true;
}

export function computeCountUpValue(target, progress) {
    const safeTarget = Number(target);
    const safeProgress = Math.max(0, Math.min(1, Number(progress) || 0));
    if (!Number.isFinite(safeTarget)) {
        return 0;
    }
    return Math.round(safeTarget * safeProgress);
}

/**
 * Parses authentic Indonesian Rupiah or plain integer counters without altering data.
 * Example: "Rp 24.500.000" -> { prefix: "Rp ", value: 24500000, suffix: "", isRupiah: true }
 */
export function parseStatCounterText(rawText = '') {
    if (typeof rawText !== 'string') {
        return null;
    }
    const text = rawText.trim();
    if (!text) {
        return null;
    }
    const match = text.match(/^(Rp\s*)?(\d{1,3}(?:\.\d{3})+|\d+)(.*)$/);
    if (!match) {
        return null;
    }
    const prefix = match[1] || '';
    const digits = match[2].replace(/\./g, '');
    const suffix = match[3] || '';
    // Avoid animating ratios/dates/times/percentages or compound subtitles (e.g. "1 risiko tinggi · 3 perangkat klien")
    if (/^[/:,\d]/.test(suffix.trim()) || suffix.includes('%') || /\d/.test(suffix) || suffix.includes('·')) {
        return null;
    }
    const value = Number(digits);
    if (!Number.isFinite(value) || value <= 0 || value > 999_999_999_999) {
        return null;
    }
    const isRupiah = prefix.length > 0 || match[2].includes('.');
    return { prefix, value, suffix, isRupiah, original: text };
}

export function formatStatCounterValue(parsed, currentValue) {
    const rounded = Math.max(0, Math.round(currentValue));
    const formatted = parsed.isRupiah
        ? String(rounded).replace(/\B(?=(\d{3})+(?!\d))/g, '.')
        : String(rounded);
    return `${parsed.prefix}${formatted}${parsed.suffix}`;
}

export function bindButtonReactions(scope) {
    if (!scope || isMotionReduced()) {
        return;
    }

    const buttons = scope.querySelectorAll('.neo-btn, [data-motion-btn]');
    buttons.forEach((btn) => {
        if (boundButtons.has(btn)) {
            // Livewire morphs strip non-Blade data-* attrs; re-stamp without attaching duplicate listeners
            btn.dataset.motionBtnBound = '1';
            btn.dataset.motionBound = '1';
            return;
        }
        if (
            btn.dataset.motionBtnBound === '1' ||
            !shouldAnimateElement(btn) ||
            btn.hasAttribute('data-sidebar-nav-item') ||
            btn.hasAttribute('data-gsap-filter-btn') ||
            btn.closest('.sonex-chat-scope') ||
            btn.closest('[data-sonex-copilot-root]')
        ) {
            return;
        }

        boundButtons.add(btn);
        btn.dataset.motionBtnBound = '1';
        btn.dataset.motionBound = '1';

        const icon = btn.querySelector('svg:not(.animate-spin):not([wire\\:loading])');
        const isDangerOrClose =
            btn.getAttribute('aria-label')?.toLowerCase().includes('tutup') ||
            btn.classList.contains('hover:bg-[#FFE8E3]');

        // Lazily initialize GSAP quickTo helpers on first interaction to keep DOMContentLoaded boot instant
        let yTo = null;
        let scaleTo = null;
        let iconX = null;
        let iconRot = null;
        let iconScale = null;
        const ensureQuickTo = () => {
            if (yTo) {
                return;
            }
            yTo = gsap.quickTo(btn, 'y', { duration: 0.24, ease: MOTION_EASE_GSAP });
            scaleTo = gsap.quickTo(btn, 'scale', { duration: 0.24, ease: MOTION_EASE_GSAP });
            if (icon) {
                iconX = gsap.quickTo(icon, 'x', { duration: 0.26, ease: MOTION_EASE_GSAP });
                iconRot = gsap.quickTo(icon, 'rotation', { duration: 0.28, ease: MOTION_EASE_POP });
                iconScale = gsap.quickTo(icon, 'scale', { duration: 0.26, ease: MOTION_EASE_POP });
            }
        };

        let hovered = false;

        const onEnter = () => {
            if (!shouldAnimateElement(btn)) {
                return;
            }
            ensureQuickTo();
            hovered = true;
            yTo(-2);
            scaleTo(1.018);
            if (iconScale && iconRot && iconX) {
                if (isDangerOrClose) {
                    iconRot(90);
                    iconScale(1.08);
                } else {
                    iconX(1.5);
                    iconScale(1.08);
                }
            }
        };

        const onLeave = () => {
            hovered = false;
            if (!yTo) {
                return;
            }
            yTo(0);
            scaleTo(1);
            if (iconScale && iconRot && iconX) {
                iconX(0);
                iconRot(0);
                iconScale(1);
            }
        };

        const onDown = () => {
            if (!shouldAnimateElement(btn)) {
                return;
            }
            ensureQuickTo();
            gsap.to(btn, { y: 1.5, scale: 0.955, duration: 0.12, ease: 'power2.out', overwrite: 'auto' });
            if (icon) {
                gsap.to(icon, { scale: 0.92, duration: 0.12, ease: 'power2.out', overwrite: 'auto' });
            }
        };

        const onUp = () => {
            if (!yTo) {
                return;
            }
            if (hovered) {
                yTo(-2);
                scaleTo(1.018);
                if (iconScale) {
                    iconScale(1.08);
                }
            } else {
                yTo(0);
                scaleTo(1);
                if (iconScale) {
                    iconScale(1);
                }
            }
        };

        btn.addEventListener('pointerenter', onEnter);
        btn.addEventListener('pointerleave', onLeave);
        btn.addEventListener('pointerdown', onDown);
        btn.addEventListener('pointerup', onUp);
        btn.addEventListener('pointercancel', onLeave);

        activeCleanups.push(() => {
            btn.removeEventListener('pointerenter', onEnter);
            btn.removeEventListener('pointerleave', onLeave);
            btn.removeEventListener('pointerdown', onDown);
            btn.removeEventListener('pointerup', onUp);
            btn.removeEventListener('pointercancel', onLeave);
            gsap.killTweensOf(btn);
            if (icon) {
                gsap.killTweensOf(icon);
            }
            delete btn.dataset.motionBtnBound;
            delete btn.dataset.motionBound;
        });
    });
}

export function bindCardReactions(scope) {
    if (!scope || isMotionReduced()) {
        return;
    }

    const cards = scope.querySelectorAll('.neo-card-interactive, a.neo-card, a.neo-card-sm');
    cards.forEach((card) => {
        if (boundCards.has(card)) {
            card.dataset.motionCardBound = '1';
            card.dataset.motionBound = '1';
            return;
        }
        if (
            card.dataset.motionCardBound === '1' ||
            !shouldAnimateElement(card) ||
            card.hasAttribute('data-motion-hover') ||
            card.closest('.sonex-chat-scope') ||
            card.closest('.sonex-solve-panel') ||
            card.closest('[data-sonex-copilot-root]')
        ) {
            return;
        }

        boundCards.add(card);
        card.dataset.motionCardBound = '1';
        card.dataset.motionBound = '1';

        let yTo = null;
        let scaleTo = null;
        const ensureQuickTo = () => {
            if (yTo) {
                return;
            }
            yTo = gsap.quickTo(card, 'y', { duration: 0.28, ease: MOTION_EASE_GSAP });
            scaleTo = gsap.quickTo(card, 'scale', { duration: 0.28, ease: MOTION_EASE_GSAP });
        };
        let hovered = false;

        const onEnter = () => {
            ensureQuickTo();
            hovered = true;
            yTo(-4);
            scaleTo(1.008);
        };

        const onLeave = () => {
            hovered = false;
            if (!yTo) {
                return;
            }
            yTo(0);
            scaleTo(1);
        };

        const onDown = () => {
            ensureQuickTo();
            gsap.to(card, { y: 1, scale: 0.988, duration: 0.12, ease: 'power2.out', overwrite: 'auto' });
        };

        const onUp = () => {
            if (!yTo) {
                return;
            }
            if (hovered) {
                yTo(-4);
                scaleTo(1.008);
            } else {
                yTo(0);
                scaleTo(1);
            }
        };

        card.addEventListener('pointerenter', onEnter);
        card.addEventListener('pointerleave', onLeave);
        card.addEventListener('pointerdown', onDown);
        card.addEventListener('pointerup', onUp);
        card.addEventListener('pointercancel', onLeave);

        activeCleanups.push(() => {
            card.removeEventListener('pointerenter', onEnter);
            card.removeEventListener('pointerleave', onLeave);
            card.removeEventListener('pointerdown', onDown);
            card.removeEventListener('pointerup', onUp);
            card.removeEventListener('pointercancel', onLeave);
            gsap.killTweensOf(card);
            delete card.dataset.motionCardBound;
            delete card.dataset.motionBound;
        });
    });
}

export function bindInputReactions(scope) {
    if (!scope || isMotionReduced()) {
        return;
    }

    const inputs = scope.querySelectorAll('.neo-input, .neo-input-sm');
    inputs.forEach((input) => {
        if (boundInputs.has(input)) {
            input.dataset.motionInputBound = '1';
            return;
        }
        if (
            input.tagName === 'SELECT' ||
            input.dataset.motionInputBound === '1' ||
            !shouldAnimateElement(input) ||
            input.closest('.sonex-chat-scope') ||
            input.closest('[data-sonex-copilot-root]')
        ) {
            return;
        }
        boundInputs.add(input);
        input.dataset.motionInputBound = '1';

        const onFocus = () => {
            gsap.to(input, { y: -1, duration: 0.22, ease: 'power2.out', overwrite: 'auto' });
            const wrapper = input.closest('div');
            const label = wrapper?.querySelector('label');
            if (label && shouldAnimateElement(label)) {
                gsap.to(label, { x: 2, duration: 0.24, ease: 'power2.out', overwrite: 'auto' });
            }
        };

        const onBlur = () => {
            gsap.to(input, { y: 0, duration: 0.22, ease: 'power2.out', overwrite: 'auto', clearProps: 'transform' });
            const wrapper = input.closest('div');
            const label = wrapper?.querySelector('label');
            if (label && shouldAnimateElement(label)) {
                gsap.to(label, { x: 0, duration: 0.22, ease: 'power2.out', overwrite: 'auto', clearProps: 'transform' });
            }
        };

        input.addEventListener('focus', onFocus);
        input.addEventListener('blur', onBlur);

        activeCleanups.push(() => {
            input.removeEventListener('focus', onFocus);
            input.removeEventListener('blur', onBlur);
            gsap.killTweensOf(input);
            delete input.dataset.motionInputBound;
        });
    });
}

export function bindIconReactions(scope) {
    if (!scope || isMotionReduced()) {
        return;
    }

    const headerButtons = scope.querySelectorAll('[data-sonex-header] button, [data-sonex-header] a');
    headerButtons.forEach((el) => {
        if (el.dataset.motionIconBound === '1' || !shouldAnimateElement(el)) {
            return;
        }
        el.dataset.motionIconBound = '1';
        const svg = el.querySelector('svg:not(.animate-spin):not([wire\\:loading])');
        if (!svg) {
            return;
        }

        const scaleTo = gsap.quickTo(svg, 'scale', { duration: 0.26, ease: MOTION_EASE_POP });
        const rotTo = gsap.quickTo(svg, 'rotation', { duration: 0.28, ease: MOTION_EASE_POP });

        const onEnter = () => {
            scaleTo(1.12);
            rotTo(-6);
        };
        const onLeave = () => {
            scaleTo(1);
            rotTo(0);
        };

        el.addEventListener('pointerenter', onEnter);
        el.addEventListener('pointerleave', onLeave);

        activeCleanups.push(() => {
            el.removeEventListener('pointerenter', onEnter);
            el.removeEventListener('pointerleave', onLeave);
            gsap.killTweensOf(svg);
            delete el.dataset.motionIconBound;
        });
    });
}

export function bindScrollReveals(main) {
    if (!main || isMotionReduced()) {
        return;
    }
    if (
        main.querySelector('[data-sonex-dashboard]') ||
        main.querySelector('[data-sonex-projects]') ||
        main.querySelector('.sonex-chat-scope')
    ) {
        return;
    }

    const candidates = Array.from(
        main.querySelectorAll('[data-motion-inview]'),
    ).filter((el) => {
        if (
            revealedElements.has(el) ||
            el.dataset?.motionRevealHandled === '1' ||
            el.dataset?.gsapCardDone === '1' ||
            el.hasAttribute('data-aos') ||
            el.closest('[data-gsap-card-group]') ||
            !shouldAnimateElement(el)
        ) {
            return false;
        }
        if (el.closest('[role="dialog"]') || el.closest('.sonex-solve-panel') || el.closest('[x-show]')) {
            return false;
        }
        const rect = el.getBoundingClientRect();
        // STRICT ANTI-FLICKER: only scroll-reveal elements genuinely below the viewport fold
        return rect.top >= window.innerHeight * 0.96;
    });

    if (candidates.length === 0) {
        return;
    }

    gsap.set(candidates, { autoAlpha: 0, y: 26, force3D: false });

    const triggers = ScrollTrigger.batch(candidates, {
        start: 'top 92%',
        once: true,
        onEnter: (batch) => {
            batch.forEach((el) => revealedElements.add(el));
            gsap.to(batch, {
                autoAlpha: 1,
                y: 0,
                duration: MOTION_DURATIONS.scrollReveal,
                stagger: MOTION_DURATIONS.stagger,
                ease: MOTION_EASE_GSAP,
                force3D: false,
                overwrite: true,
                clearProps: 'transform,opacity,visibility',
            });
        },
    });

    activeCleanups.push(() => {
        triggers.forEach((st) => st.kill());
    });
}

export function runStatCountUps(scope) {
    if (!scope || isMotionReduced()) {
        return;
    }

    const counters = scope.querySelectorAll(
        '[data-motion-card="kpi"] p.text-2xl.tabular-nums, [data-motion-card="kpi"] p.text-3xl.tabular-nums, [data-sonex-stat], main .neo-card p.text-3xl.tabular-nums',
    );

    const startDelay =
        typeof window !== 'undefined' && window.__sonexTransitionController?.isTransitioning?.() ? 0.24 : 0.12;

    counters.forEach((el) => {
        if (countedElements.has(el) || !shouldAnimateElement(el)) {
            return;
        }
        if (el.children.length > 0) {
            return;
        }
        const parsed = parseStatCounterText(el.textContent || '');
        if (!parsed) {
            return;
        }
        countedElements.add(el);
        let lastRenderedText = formatStatCounterValue(parsed, 0);
        el.textContent = lastRenderedText;

        let completed = false;
        const proxy = { progress: 0 };
        const tween = gsap.to(proxy, {
            progress: 1,
            delay: startDelay,
            duration: parsed.isRupiah ? 0.85 : 0.7,
            ease: MOTION_EASE_GSAP,
            paused: true,
            onUpdate: () => {
                const nextText = formatStatCounterValue(
                    parsed,
                    computeCountUpValue(parsed.value, proxy.progress),
                );
                if (nextText !== lastRenderedText) {
                    lastRenderedText = nextText;
                    el.textContent = nextText;
                }
            },
            onComplete: () => {
                completed = true;
                el.textContent = parsed.original;
            },
        });

        let rafId = null;
        if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
            rafId = window.requestAnimationFrame(() => {
                rafId = null;
                tween.play(0);
            });
        } else {
            tween.play(0);
        }

        activeCleanups.push(() => {
            if (rafId !== null && typeof window !== 'undefined') {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            tween.kill();
            // Always restore authoritative server text if cleanup interrupts a count-up mid-flight
            if (!completed) {
                el.textContent = parsed.original;
            }
        });
    });
}

function animateOverlayNode(node) {
    if (!node || node.nodeType !== 1 || isMotionReduced() || !shouldAnimateElement(node)) {
        return;
    }

    if (node.matches?.('[data-sonex-modal-card]')) {
        if (node.dataset.motionModalAnimated === '1') {
            return;
        }
        node.dataset.motionModalAnimated = '1';

        const tl = gsap.timeline();
        tl.fromTo(
            node,
            { autoAlpha: 0, y: 24, scale: 0.97 },
            {
                autoAlpha: 1,
                y: 0,
                scale: 1,
                duration: MOTION_DURATIONS.modal,
                ease: MOTION_EASE_GSAP,
                clearProps: 'transform,opacity,visibility',
            },
            0,
        );

        const items = Array.from(node.querySelectorAll('section, [data-sonex-modal-item]')).slice(0, 8);
        if (items.length > 0) {
            tl.fromTo(
                items,
                { autoAlpha: 0, y: 12 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.46,
                    stagger: 0.055,
                    ease: MOTION_EASE_GSAP,
                    clearProps: 'transform,opacity,visibility',
                },
                0.12,
            );
        }
        return;
    }

    if (node.matches?.('[data-sonex-modal-backdrop]')) {
        if (node.dataset.motionModalAnimated === '1') {
            return;
        }
        node.dataset.motionModalAnimated = '1';
        gsap.fromTo(
            node,
            { autoAlpha: 0 },
            {
                autoAlpha: 1,
                duration: 0.36,
                ease: 'power2.out',
                clearProps: 'opacity,visibility',
            },
        );
        return;
    }

    if (node.matches?.('[data-sonex-dropdown], [role="menu"]:not(.sonex-chat-scope [role="menu"])')) {
        if (node.dataset.motionDropdownAnimated === '1') {
            return;
        }
        node.dataset.motionDropdownAnimated = '1';
        const tl = gsap.timeline();
        tl.fromTo(
            node,
            { autoAlpha: 0, y: -10 },
            {
                autoAlpha: 1,
                y: 0,
                duration: MOTION_DURATIONS.dropdown,
                ease: MOTION_EASE_GSAP,
                clearProps: 'transform,opacity,visibility',
            },
            0,
        );
        const items = Array.from(node.querySelectorAll('[role="menuitem"], a, button')).slice(0, 10);
        if (items.length > 0) {
            tl.fromTo(
                items,
                { autoAlpha: 0, y: -6 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.34,
                    stagger: 0.045,
                    ease: MOTION_EASE_GSAP,
                    clearProps: 'transform,opacity,visibility',
                },
                0.06,
            );
        }
        return;
    }

    if (node.matches?.('[role="status"].neo-card, [role="alert"].neo-card')) {
        gsap.fromTo(
            node,
            { autoAlpha: 0, y: -14 },
            {
                autoAlpha: 1,
                y: 0,
                duration: 0.44,
                ease: MOTION_EASE_GSAP,
                clearProps: 'transform,opacity,visibility',
            },
        );
    }
}

function observeBadgeChanges(scope) {
    if (!scope || isMotionReduced()) {
        return;
    }

    scope.querySelectorAll('[data-sidebar-dot-badge]').forEach((badge) => {
        const text = (badge.textContent || '').trim();
        const prev = badgeTextCache.get(badge);
        badgeTextCache.set(badge, text);
        if (prev !== undefined && prev !== text && shouldAnimateElement(badge)) {
            gsap.fromTo(
                badge,
                { scale: 0.84 },
                { scale: 1, duration: 0.38, ease: MOTION_EASE_POP, clearProps: 'transform' },
            );
        }
    });
}

function bindDynamicObserver() {
    if (mutationObserver || typeof MutationObserver === 'undefined' || typeof document === 'undefined') {
        return;
    }

    mutationObserver = new MutationObserver((mutations) => {
        // Never fire component entrance animations mid-page-swap
        if (window.__sonexTransitionController?.getState?.() === 'exiting') {
            return;
        }
        let shouldRebind = false;
        for (const mutation of mutations) {
            if (mutation.type !== 'childList' || !mutation.addedNodes?.length) {
                continue;
            }
            for (const node of mutation.addedNodes) {
                if (node.nodeType !== 1) {
                    continue;
                }
                if (node.closest?.(EXCLUDED_SELECTOR) || node.closest?.('[data-sonex-three-bg]')) {
                    continue;
                }
                animateOverlayNode(node);
                node.querySelectorAll?.('[data-sonex-modal-card], [data-sonex-modal-backdrop], [data-sonex-dropdown]').forEach(
                    animateOverlayNode,
                );
                // Skip full-body button/card/input rescan storms for real-time chat & Solve message mutations
                if (node.closest?.('.sonex-chat-scope') || node.closest?.('[data-sonex-copilot-root]')) {
                    continue;
                }
                if (
                    node.matches?.('.neo-btn, .neo-card-interactive, .neo-input, [data-sidebar-dot-badge]') ||
                    node.querySelector?.('.neo-btn, .neo-card-interactive, .neo-input')
                ) {
                    shouldRebind = true;
                }
            }
        }
        if (shouldRebind && initializedScope && rebindRafId === null) {
            const runRebind = () => {
                rebindRafId = null;
                if (!initializedScope) {
                    return;
                }
                bindButtonReactions(initializedScope);
                bindCardReactions(initializedScope);
                bindInputReactions(initializedScope);
                observeBadgeChanges(initializedScope);
            };
            if (typeof window !== 'undefined' && typeof window.requestAnimationFrame === 'function') {
                rebindRafId = window.requestAnimationFrame(runRebind);
            } else {
                runRebind();
            }
        }
    });

    mutationObserver.observe(document.body, {
        childList: true,
        subtree: true,
    });
}

let deferredInitTimer = null;

export function cleanupMotionSystem() {
    if (deferredInitTimer !== null && typeof window !== 'undefined') {
        window.clearTimeout(deferredInitTimer);
        deferredInitTimer = null;
    }
    if (rebindRafId !== null && typeof window !== 'undefined') {
        window.cancelAnimationFrame(rebindRafId);
        rebindRafId = null;
    }
    while (activeCleanups.length > 0) {
        const fn = activeCleanups.pop();
        try {
            fn?.();
        } catch {
            // Ignore cleanup errors on detached nodes
        }
    }
    if (activeCtx) {
        activeCtx.revert();
        activeCtx = null;
    }
    if (mutationObserver) {
        mutationObserver.disconnect();
        mutationObserver = null;
    }
    boundButtons = new WeakSet();
    boundCards = new WeakSet();
    boundInputs = new WeakSet();
    initializedMain = null;
}

function bindInteractiveMotion(main) {
    if (!main || !main.isConnected || typeof document === 'undefined') {
        return;
    }

    if (activeCtx) {
        activeCtx.revert();
        activeCtx = null;
    }
    if (mutationObserver) {
        mutationObserver.disconnect();
        mutationObserver = null;
    }

    initializedScope = document.body;
    activeCtx = gsap.context(() => {
        bindButtonReactions(document.body);
        bindCardReactions(document.body);
        bindInputReactions(document.body);
        bindIconReactions(document.body);
        bindScrollReveals(main);
        observeBadgeChanges(document.body);
    }, document.body);

    bindDynamicObserver();
}

export function initMotionSystem() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    const main = document.querySelector('[data-sonex-main]');
    if (!main) {
        return;
    }

    cleanupMotionSystem();
    initializedMain = main;
    runStatCountUps(main);
    bindInteractiveMotion(main);

    if (!livewireHookBound) {
        livewireHookBound = true;
        document.addEventListener('livewire:navigating', () => {
            cleanupMotionSystem();
        });
        document.addEventListener('livewire:navigated', () => {
            // Skip redundant teardown when Livewire fires its initial boot navigated event on the exact same <main>
            const currentMain = document.querySelector('[data-sonex-main]');
            if (!currentMain || currentMain === initializedMain) {
                return;
            }
            cleanupMotionSystem();
            initializedMain = currentMain;
            // Start lightweight KPI count-ups immediately without interrupting them later
            runStatCountUps(currentMain);
            // Defer heavy full-body hover/input/observer scans until after the SPA & Dashboard entrance waves settle at 60fps
            const isDashboard = Boolean(currentMain.querySelector('[data-sonex-dashboard]'));
            deferredInitTimer = window.setTimeout(() => {
                deferredInitTimer = null;
                bindInteractiveMotion(currentMain);
            }, isDashboard ? 740 : 380);
        });
    }
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMotionSystem, { once: true });
    } else {
        initMotionSystem();
    }
}
