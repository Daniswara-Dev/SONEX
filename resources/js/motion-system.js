import { animate, hover, inView, press, stagger } from 'motion';

export const MOTION_EASE = [0.22, 1, 0.36, 1];
export const MOTION_EASE_EXIT = [0.4, 0, 0.9, 0.55];

export const MOTION_SPRING_SMOOTH = {
    type: 'spring',
    stiffness: 130,
    damping: 24,
    mass: 1,
};

export const MOTION_SPRING_BUTTON = {
    type: 'spring',
    stiffness: 280,
    damping: 18,
    mass: 0.9,
};

export const MOTION_SPRING_CARD = {
    type: 'spring',
    stiffness: 220,
    damping: 22,
    mass: 0.95,
};

export const MOTION_SPRING_ICON = {
    type: 'spring',
    stiffness: 320,
    damping: 16,
    mass: 0.8,
};

export const MOTION_SPRING_TAB = {
    type: 'spring',
    stiffness: 240,
    damping: 26,
    mass: 0.9,
};

export const MOTION_DURATIONS = {
    pageExit: 0.85,
    pageEnter: 0.85,
    modal: 0.72,
    drawer: 0.78,
    dropdown: 0.55,
    tab: 0.62,
    card: 0.66,
    scrollReveal: 0.7,
    chatMsg: 0.52,
    button: 0.28,
    icon: 0.34,
    stagger: 0.06,
};

const EXCLUDED_SELECTOR =
    '.sonex-ai-avatar, [data-sonex-ai-avatar], [data-sonex-welcome-screen], [data-sonex-ghost], [data-auth-card], .auth-card';

const activeCleanups = [];
let mutationObserver = null;
let livewireHookBound = false;
let initializedScope = null;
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
    // Avoid animating ratios/dates/times like "12/20", "14:30", or decimals like "2.5 jam"
    if (/^[/:,\d]/.test(suffix.trim()) || suffix.includes('%')) {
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
        if (
            btn.dataset.motionBtnBound === '1' ||
            !shouldAnimateElement(btn) ||
            btn.hasAttribute('data-sidebar-nav-item') ||
            btn.hasAttribute('data-gsap-filter-btn') ||
            btn.closest('.sonex-chat-scope')
        ) {
            return;
        }

        btn.dataset.motionBtnBound = '1';
        btn.dataset.motionBound = '1';

        const icon = btn.querySelector('svg');
        const isDangerOrClose =
            btn.getAttribute('aria-label')?.toLowerCase().includes('tutup') ||
            btn.classList.contains('hover:bg-[#FFE8E3]');

        const stopHover = hover(btn, (target) => {
            if (!shouldAnimateElement(target)) {
                return undefined;
            }
            const hoverAnim = animate(
                target,
                { y: -2, scale: 1.018 },
                { ...MOTION_SPRING_BUTTON },
            );
            if (icon) {
                animate(
                    icon,
                    isDangerOrClose ? { rotate: 90, scale: 1.08 } : { x: 1.5, scale: 1.08 },
                    { ...MOTION_SPRING_ICON },
                );
            }
            return () => {
                hoverAnim.stop?.();
                animate(target, { y: 0, scale: 1 }, { ...MOTION_SPRING_BUTTON });
                if (icon) {
                    animate(icon, { x: 0, rotate: 0, scale: 1 }, { ...MOTION_SPRING_ICON });
                }
            };
        });

        const stopPress = press(btn, (target) => {
            if (!shouldAnimateElement(target)) {
                return undefined;
            }
            animate(target, { y: 1.5, scale: 0.955 }, { duration: 0.12, ease: MOTION_EASE });
            if (icon) {
                animate(icon, { scale: 0.92 }, { duration: 0.12, ease: MOTION_EASE });
            }
            return () => {
                animate(target, { y: 0, scale: 1 }, { ...MOTION_SPRING_BUTTON });
                if (icon) {
                    animate(icon, { scale: 1 }, { ...MOTION_SPRING_ICON });
                }
            };
        });

        activeCleanups.push(() => {
            stopHover();
            stopPress();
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
        if (
            card.dataset.motionCardBound === '1' ||
            !shouldAnimateElement(card) ||
            card.hasAttribute('data-motion-hover') ||
            card.closest('.sonex-chat-scope') ||
            card.closest('.sonex-solve-panel')
        ) {
            return;
        }

        card.dataset.motionCardBound = '1';
        card.dataset.motionBound = '1';

        const stopHover = hover(card, (target) => {
            animate(target, { y: -4, scale: 1.008 }, { ...MOTION_SPRING_CARD });
            return () => {
                animate(target, { y: 0, scale: 1 }, { ...MOTION_SPRING_CARD });
            };
        });

        const stopPress = press(card, (target) => {
            animate(target, { y: 1, scale: 0.986 }, { duration: 0.12, ease: MOTION_EASE });
            return () => {
                animate(target, { y: 0, scale: 1 }, { ...MOTION_SPRING_CARD });
            };
        });

        activeCleanups.push(() => {
            stopHover();
            stopPress();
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
        if (input.dataset.motionInputBound === '1' || !shouldAnimateElement(input)) {
            return;
        }
        input.dataset.motionInputBound = '1';

        const onFocus = () => {
            animate(input, { y: -1, scale: 1.004 }, { ...MOTION_SPRING_BUTTON });
            const wrapper = input.closest('div');
            const label = wrapper?.querySelector('label');
            if (label && shouldAnimateElement(label)) {
                animate(label, { x: 2 }, { duration: 0.24, ease: MOTION_EASE });
            }
        };

        const onBlur = () => {
            animate(input, { y: 0, scale: 1 }, { ...MOTION_SPRING_BUTTON });
            const wrapper = input.closest('div');
            const label = wrapper?.querySelector('label');
            if (label && shouldAnimateElement(label)) {
                animate(label, { x: 0 }, { duration: 0.22, ease: MOTION_EASE });
            }
        };

        input.addEventListener('focus', onFocus);
        input.addEventListener('blur', onBlur);

        activeCleanups.push(() => {
            input.removeEventListener('focus', onFocus);
            input.removeEventListener('blur', onBlur);
            delete input.dataset.motionInputBound;
        });
    });
}

export function bindIconReactions(scope) {
    if (!scope || isMotionReduced()) {
        return;
    }

    // Header brand badge & mobile menu button subtle spring reaction
    const headerButtons = scope.querySelectorAll('[data-sonex-header] button, [data-sonex-header] a');
    headerButtons.forEach((el) => {
        if (el.dataset.motionIconBound === '1' || !shouldAnimateElement(el)) {
            return;
        }
        el.dataset.motionIconBound = '1';
        const svg = el.querySelector('svg');
        if (!svg) {
            return;
        }
        const stopHover = hover(el, () => {
            animate(svg, { scale: 1.12, rotate: -6 }, { ...MOTION_SPRING_ICON });
            return () => {
                animate(svg, { scale: 1, rotate: 0 }, { ...MOTION_SPRING_ICON });
            };
        });
        activeCleanups.push(() => {
            stopHover();
            delete el.dataset.motionIconBound;
        });
    });
}

export function bindScrollReveals(main) {
    if (!main || isMotionReduced()) {
        return;
    }
    if (main.querySelector('[data-sonex-dashboard]') || main.querySelector('.sonex-chat-scope')) {
        return;
    }

    const candidates = Array.from(
        main.querySelectorAll('.neo-card, .neo-card-sm, [data-motion-inview]'),
    ).filter((el) => {
        if (
            revealedElements.has(el) ||
            el.dataset?.motionRevealHandled === '1' ||
            !shouldAnimateElement(el)
        ) {
            return false;
        }
        if (el.closest('[role="dialog"]') || el.closest('.sonex-solve-panel') || el.closest('[x-show]')) {
            return false;
        }
        const rect = el.getBoundingClientRect();
        // STRICT ANTI-FLICKER: only scroll-reveal elements genuinely below the viewport fold
        return rect.top >= window.innerHeight * 0.98;
    });

    if (candidates.length === 0) {
        return;
    }

    candidates.forEach((el) => {
        el.style.opacity = '0';
        el.style.transform = 'translate3d(0, 26px, 0) scale(0.98)';
    });

    const stopInView = inView(
        candidates,
        (el) => {
            if (revealedElements.has(el)) {
                return;
            }
            revealedElements.add(el);
            animate(
                el,
                { opacity: [0, 1], y: [26, 0], scale: [0.98, 1] },
                { duration: MOTION_DURATIONS.scrollReveal, ease: MOTION_EASE },
            ).finished?.finally?.(() => {
                el.style.removeProperty('opacity');
                el.style.removeProperty('transform');
            });
        },
        { amount: 0.08 },
    );

    activeCleanups.push(stopInView);
}

export function runStatCountUps(scope) {
    if (!scope || isMotionReduced()) {
        return;
    }

    const counters = scope.querySelectorAll(
        '[data-motion-card="kpi"] p.tabular-nums, [data-sonex-stat], main .neo-card p.text-3xl.tabular-nums',
    );

    counters.forEach((el) => {
        if (countedElements.has(el) || !shouldAnimateElement(el)) {
            return;
        }
        // Skip small captions like "Awal Rp ... · Add-on 12%"
        if (el.children.length > 0) {
            return;
        }
        const parsed = parseStatCounterText(el.textContent || '');
        if (!parsed) {
            return;
        }
        countedElements.add(el);
        const startText = formatStatCounterValue(parsed, 0);
        el.textContent = startText;

        animate(0, 1, {
            duration: parsed.isRupiah ? 0.92 : 0.72,
            ease: MOTION_EASE,
            onUpdate: (progress) => {
                el.textContent = formatStatCounterValue(
                    parsed,
                    computeCountUpValue(parsed.value, progress),
                );
            },
            onComplete: () => {
                el.textContent = parsed.original;
            },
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
        animate(
            node,
            { opacity: [0, 1], y: [30, 0], scale: [0.94, 1] },
            { type: 'spring', stiffness: 210, damping: 24, mass: 0.95 },
        );
        const items = node.querySelectorAll('section, [data-sonex-modal-item]');
        if (items.length > 0) {
            animate(
                Array.from(items).slice(0, 8),
                { opacity: [0, 1], y: [14, 0] },
                {
                    duration: 0.48,
                    delay: stagger(0.055, { startDelay: 0.1 }),
                    ease: MOTION_EASE,
                },
            );
        }
        return;
    }

    if (node.matches?.('[data-sonex-modal-backdrop]')) {
        if (node.dataset.motionModalAnimated === '1') {
            return;
        }
        node.dataset.motionModalAnimated = '1';
        animate(node, { opacity: [0, 1] }, { duration: 0.44, ease: MOTION_EASE });
        return;
    }

    if (node.matches?.('[role="status"].neo-card, [role="alert"].neo-card')) {
        animate(
            node,
            { opacity: [0, 1], y: [-14, 0], scale: [0.95, 1] },
            { ...MOTION_SPRING_BUTTON },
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
            animate(
                badge,
                { scale: [1, 1.32, 0.92, 1] },
                { duration: 0.44, ease: MOTION_EASE },
            );
        }
    });
}

function bindDynamicObserver() {
    if (mutationObserver || typeof MutationObserver === 'undefined' || typeof document === 'undefined') {
        return;
    }

    mutationObserver = new MutationObserver((mutations) => {
        let shouldRebind = false;
        for (const mutation of mutations) {
            if (mutation.type !== 'childList' || !mutation.addedNodes?.length) {
                continue;
            }
            for (const node of mutation.addedNodes) {
                if (node.nodeType !== 1) {
                    continue;
                }
                if (node.closest?.(EXCLUDED_SELECTOR)) {
                    continue;
                }
                animateOverlayNode(node);
                node.querySelectorAll?.('[data-sonex-modal-card], [data-sonex-modal-backdrop]').forEach(
                    animateOverlayNode,
                );
                if (
                    node.matches?.('.neo-btn, .neo-card-interactive, .neo-input, [data-sidebar-dot-badge]') ||
                    node.querySelector?.('.neo-btn, .neo-card-interactive, .neo-input')
                ) {
                    shouldRebind = true;
                }
            }
        }
        if (shouldRebind && initializedScope) {
            bindButtonReactions(initializedScope);
            bindCardReactions(initializedScope);
            bindInputReactions(initializedScope);
            observeBadgeChanges(initializedScope);
        }
    });

    mutationObserver.observe(document.body, {
        childList: true,
        subtree: true,
    });
}

export function cleanupMotionSystem() {
    while (activeCleanups.length > 0) {
        const fn = activeCleanups.pop();
        try {
            fn?.();
        } catch {
            // Ignore cleanup errors on detached nodes
        }
    }
    if (mutationObserver) {
        mutationObserver.disconnect();
        mutationObserver = null;
    }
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
    initializedScope = document.body;

    // Bind interactive Framer Motion (motion v15) gestures across the entire workspace
    bindButtonReactions(document.body);
    bindCardReactions(document.body);
    bindInputReactions(document.body);
    bindIconReactions(document.body);
    bindScrollReveals(main);
    runStatCountUps(main);
    observeBadgeChanges(document.body);
    bindDynamicObserver();

    if (!livewireHookBound) {
        livewireHookBound = true;
        document.addEventListener('livewire:navigated', () => {
            initMotionSystem();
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
