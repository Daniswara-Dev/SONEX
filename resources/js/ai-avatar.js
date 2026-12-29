import gsap from 'gsap';

const STORAGE_KEY = 'sonex_ai_avatar_pos';
const DEFAULT_MARGIN = 12;
const KEYBOARD_STEP = 15;
const PROXIMITY_RADIUS = 150;
const GREETING_DURATION_MS = 4200;
export const DRAG_THRESHOLD = 6;

export function clampAvatarPosition({
    left,
    top,
    width = 68,
    height = 68,
    viewportWidth = 1280,
    viewportHeight = 720,
    margin = DEFAULT_MARGIN,
}) {
    const safeMargin = Math.max(0, Number(margin) || 0);
    const maxLeft = Math.max(safeMargin, viewportWidth - width - safeMargin);
    const maxTop = Math.max(safeMargin, viewportHeight - height - safeMargin);

    return {
        left: Math.round(Math.max(safeMargin, Math.min(Number(left) || 0, maxLeft))),
        top: Math.round(Math.max(safeMargin, Math.min(Number(top) || 0, maxTop))),
    };
}

export function shouldTreatAsDrag(deltaX, deltaY, threshold = DRAG_THRESHOLD) {
    return Math.hypot(Number(deltaX) || 0, Number(deltaY) || 0) >= threshold;
}

export function computeProximityOffset({
    pointerX,
    pointerY,
    centerX,
    centerY,
    radius = PROXIMITY_RADIUS,
    maxShift = 4.5,
    maxRotation = 4,
}) {
    const dx = Number(pointerX) - Number(centerX);
    const dy = Number(pointerY) - Number(centerY);
    const dist = Math.hypot(dx, dy);

    if (!Number.isFinite(dist) || dist >= radius || radius <= 0) {
        return { x: 0, y: 0, rotation: 0, active: false };
    }

    const strength = 1 - dist / radius;
    const normX = dist > 0 ? dx / dist : 0;
    const normY = dist > 0 ? dy / dist : 0;

    return {
        x: Number((normX * maxShift * strength).toFixed(2)),
        y: Number((normY * maxShift * strength).toFixed(2)),
        rotation: Number((normX * maxRotation * strength).toFixed(2)),
        active: true,
    };
}

function prefersReducedMotion() {
    return (
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

function readStoredPosition() {
    if (typeof window === 'undefined' || !window.localStorage) {
        return null;
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return null;
        }
        const parsed = JSON.parse(raw);
        if (
            parsed &&
            typeof parsed.left === 'number' &&
            Number.isFinite(parsed.left) &&
            typeof parsed.top === 'number' &&
            Number.isFinite(parsed.top)
        ) {
            return parsed;
        }
    } catch {
        // Ignore storage errors (private mode, disabled cookies, etc.)
    }

    return null;
}

function saveStoredPosition(pos) {
    if (typeof window === 'undefined' || !window.localStorage) {
        return;
    }

    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(pos));
    } catch {
        // Ignore quota / privacy errors
    }
}

let activeCleanup = null;

export function initAiAvatar() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    const avatar = document.querySelector('[data-sonex-ai-avatar]');
    if (!avatar) {
        if (activeCleanup) {
            activeCleanup();
            activeCleanup = null;
        }
        return;
    }

    if (avatar.dataset.avatarBound === 'true') {
        return;
    }

    if (activeCleanup) {
        activeCleanup();
        activeCleanup = null;
    }

    avatar.dataset.avatarBound = 'true';

    const reduceMotion = prefersReducedMotion();
    const shell = avatar.querySelector('.sonex-ai-avatar-shell');
    const greeting = avatar.querySelector('[data-sonex-ai-greeting]');
    const liveRegion = document.querySelector('[data-sonex-ai-avatar-live]');

    let announceTimer = null;
    let greetingHideTimer = null;
    let welcomeTimeline = null;

    const announce = (message) => {
        if (!liveRegion) {
            return;
        }
        liveRegion.textContent = message;
        if (announceTimer) {
            clearTimeout(announceTimer);
        }
        announceTimer = setTimeout(() => {
            liveRegion.textContent = '';
        }, 1100);
    };

    const getSize = () => {
        const rect = avatar.getBoundingClientRect();
        return {
            width: rect.width || (window.innerWidth < 640 ? 60 : 68),
            height: rect.height || (window.innerWidth < 640 ? 60 : 68),
        };
    };

    const updateLabelSide = (left, width) => {
        const centerX = left + width / 2;
        avatar.dataset.side = centerX < window.innerWidth * 0.45 ? 'left' : 'right';
    };

    const applyPosition = (left, top, { persist = false } = {}) => {
        const { width, height } = getSize();
        const clamped = clampAvatarPosition({
            left,
            top,
            width,
            height,
            viewportWidth: window.innerWidth,
            viewportHeight: window.innerHeight,
        });

        avatar.style.left = `${clamped.left}px`;
        avatar.style.top = `${clamped.top}px`;
        avatar.style.right = 'auto';
        avatar.style.bottom = 'auto';
        updateLabelSide(clamped.left, width);

        if (persist) {
            saveStoredPosition(clamped);
        }

        return clamped;
    };

    const stored = readStoredPosition();
    if (stored) {
        applyPosition(stored.left, stored.top, { persist: false });
    } else {
        const rect = avatar.getBoundingClientRect();
        if (rect.width > 0 && rect.height > 0) {
            updateLabelSide(rect.left, rect.width);
        }
    }

    // Speech bubble greeting helpers (only shown on post-login welcome)
    if (greeting) {
        gsap.set(greeting, { autoAlpha: 0, scale: 0.84, y: 6 });
    }

    const dismissGreeting = ({ immediate = false } = {}) => {
        if (greetingHideTimer) {
            clearTimeout(greetingHideTimer);
            greetingHideTimer = null;
        }
        if (!greeting) {
            return;
        }
        delete avatar.dataset.greetingOpen;
        if (immediate || reduceMotion) {
            gsap.set(greeting, { autoAlpha: 0, scale: 0.9, y: 4 });
            return;
        }
        gsap.to(greeting, {
            autoAlpha: 0,
            scale: 0.9,
            y: 4,
            duration: 0.26,
            ease: 'power2.in',
            overwrite: 'auto',
        });
    };

    const playWelcomeSequence = () => {
        window.__sonexWelcomeAvatarPending = false;
        if (welcomeTimeline) {
            welcomeTimeline.kill();
            welcomeTimeline = null;
        }

        if (reduceMotion) {
            gsap.set(avatar, { clearProps: 'transform,opacity,visibility' });
            if (greeting) {
                avatar.dataset.greetingOpen = 'true';
                gsap.set(greeting, { autoAlpha: 1, scale: 1, y: 0 });
                greetingHideTimer = setTimeout(() => dismissGreeting({ immediate: true }), 3200);
            }
            return;
        }

        const tl = gsap.timeline({
            onComplete: () => {
                welcomeTimeline = null;
            },
        });
        welcomeTimeline = tl;

        // 5-6. Pop-up from bottom with spring bounce
        tl.fromTo(
            avatar,
            { y: 44, scale: 0.55, autoAlpha: 0 },
            {
                y: 0,
                scale: 1,
                autoAlpha: 1,
                duration: 0.56,
                ease: 'back.out(1.85)',
                clearProps: 'transform,opacity,visibility',
            },
            0,
        );

        // 7-9. Fade & scale in speech bubble, hold briefly, then dismiss smoothly
        if (greeting) {
            tl.call(() => {
                avatar.dataset.greetingOpen = 'true';
            }, [], 0.34);

            tl.fromTo(
                greeting,
                { autoAlpha: 0, scale: 0.82, y: 8 },
                {
                    autoAlpha: 1,
                    scale: 1,
                    y: 0,
                    duration: 0.34,
                    ease: 'back.out(1.65)',
                    onComplete: () => {
                        greetingHideTimer = setTimeout(() => dismissGreeting(), GREETING_DURATION_MS);
                    },
                },
                0.34,
            );
        }
    };

    // Subtle pop-up bounce on normal mount; defer to full choreographed welcome if post-login
    const waitingForWelcome =
        window.__sonexWelcomeAvatarPending === true ||
        document.documentElement.dataset.welcomePending === '1';

    if (window.__sonexWelcomeAvatarPending === true) {
        playWelcomeSequence();
    } else if (!waitingForWelcome && !reduceMotion) {
        gsap.fromTo(
            avatar,
            { y: 14, scale: 0.84, autoAlpha: 0 },
            {
                y: 0,
                scale: 1,
                autoAlpha: 1,
                duration: 0.36,
                ease: 'back.out(1.55)',
                clearProps: 'transform,opacity,visibility',
            },
        );
    }

    const onWelcomeAvatarEvent = () => {
        playWelcomeSequence();
    };
    window.addEventListener('sonex:welcome-avatar', onWelcomeAvatarEvent);

    // Unified GSAP quickTo motion on inner shell (proximity tilt + hover + press squish)
    const shellX = shell && !reduceMotion ? gsap.quickTo(shell, 'x', { duration: 0.28, ease: 'power3.out' }) : null;
    const shellY = shell && !reduceMotion ? gsap.quickTo(shell, 'y', { duration: 0.28, ease: 'power3.out' }) : null;
    const shellRot =
        shell && !reduceMotion ? gsap.quickTo(shell, 'rotation', { duration: 0.28, ease: 'power3.out' }) : null;
    const shellScale =
        shell && !reduceMotion ? gsap.quickTo(shell, 'scale', { duration: 0.22, ease: 'back.out(1.6)' }) : null;

    let pointerId = null;
    let startX = 0;
    let startY = 0;
    let offsetX = 0;
    let offsetY = 0;
    let hasDragged = false;
    let suppressNextClick = false;
    let isHovered = false;
    let proximityActive = false;

    const resetShellTransform = () => {
        if (shellX && shellY && shellRot && shellScale) {
            shellX(0);
            shellY(0);
            shellRot(0);
            shellScale(1);
        }
        proximityActive = false;
    };

    const resetDragState = () => {
        pointerId = null;
        avatar.classList.remove('is-dragging');
        if (shellScale) {
            shellScale(isHovered ? 1.07 : 1);
        }
    };

    const onAvatarPointerEnter = () => {
        isHovered = true;
        if (!hasDragged && shellScale && shellRot) {
            shellScale(1.07);
            shellRot(-4);
        }
    };

    const onAvatarPointerLeave = () => {
        isHovered = false;
        if (!hasDragged) {
            resetShellTransform();
        }
    };

    const onWindowPointerMove = (event) => {
        if (reduceMotion || !shellX || !shellY || !shellRot || hasDragged || pointerId !== null) {
            return;
        }
        if (event.pointerType && event.pointerType !== 'mouse') {
            return;
        }

        const rect = avatar.getBoundingClientRect();
        if (rect.width === 0 || rect.height === 0) {
            return;
        }

        const offset = computeProximityOffset({
            pointerX: event.clientX,
            pointerY: event.clientY,
            centerX: rect.left + rect.width / 2,
            centerY: rect.top + rect.height / 2,
        });

        if (offset.active) {
            proximityActive = true;
            shellX(offset.x);
            shellY(offset.y);
            if (!isHovered) {
                shellRot(offset.rotation);
            }
        } else if (proximityActive) {
            proximityActive = false;
            shellX(0);
            shellY(0);
            if (!isHovered) {
                shellRot(0);
            }
        }
    };

    const onPointerDown = (event) => {
        if (event.button !== 0 && event.pointerType === 'mouse') {
            return;
        }

        const rect = avatar.getBoundingClientRect();
        pointerId = event.pointerId;
        startX = event.clientX;
        startY = event.clientY;
        offsetX = event.clientX - rect.left;
        offsetY = event.clientY - rect.top;
        hasDragged = false;

        if (shellScale) {
            shellScale(0.92);
        }

        if (typeof avatar.setPointerCapture === 'function') {
            try {
                avatar.setPointerCapture(event.pointerId);
            } catch {
                // Ignore unsupported capture states
            }
        }
    };

    const onPointerMove = (event) => {
        if (pointerId === null || event.pointerId !== pointerId) {
            return;
        }

        const dx = event.clientX - startX;
        const dy = event.clientY - startY;

        if (!hasDragged && !shouldTreatAsDrag(dx, dy)) {
            return;
        }

        if (!hasDragged) {
            hasDragged = true;
            avatar.classList.add('is-dragging');
            dismissGreeting();
            if (shellX && shellY && shellRot && shellScale) {
                shellX(0);
                shellY(0);
                shellRot(3);
                shellScale(0.95);
            }
        }

        applyPosition(event.clientX - offsetX, event.clientY - offsetY, { persist: false });
    };

    const finishPointerDrag = (event) => {
        if (pointerId === null || (event && event.pointerId !== undefined && event.pointerId !== pointerId)) {
            return;
        }

        if (hasDragged) {
            suppressNextClick = true;
            const rect = avatar.getBoundingClientRect();
            applyPosition(rect.left, rect.top, { persist: true });
            announce('Avatar Solve dipindahkan');
            setTimeout(() => {
                suppressNextClick = false;
            }, 80);
        } else if (!reduceMotion && shell) {
            // Crisp click bounce reaction before opening Solve drawer
            gsap.fromTo(
                shell,
                { scale: 0.9 },
                { scale: 1, duration: 0.24, ease: 'back.out(2)', overwrite: 'auto' },
            );
        }

        resetDragState();
    };

    const onClickCapture = (event) => {
        if (suppressNextClick) {
            event.preventDefault();
            event.stopPropagation();
            suppressNextClick = false;
            return;
        }

        dismissGreeting();
    };

    const onKeyDown = (event) => {
        if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) {
            return;
        }

        event.preventDefault();
        dismissGreeting();
        const rect = avatar.getBoundingClientRect();
        let nextLeft = rect.left;
        let nextTop = rect.top;
        let dirLabel = '';

        if (event.key === 'ArrowLeft') {
            nextLeft -= KEYBOARD_STEP;
            dirLabel = 'ke kiri';
        } else if (event.key === 'ArrowRight') {
            nextLeft += KEYBOARD_STEP;
            dirLabel = 'ke kanan';
        } else if (event.key === 'ArrowUp') {
            nextTop -= KEYBOARD_STEP;
            dirLabel = 'ke atas';
        } else if (event.key === 'ArrowDown') {
            nextTop += KEYBOARD_STEP;
            dirLabel = 'ke bawah';
        }

        applyPosition(nextLeft, nextTop, { persist: true });
        announce(`Avatar Solve digeser ${dirLabel}`);
    };

    const onResize = () => {
        if (!avatar.style.left || !avatar.style.top) {
            return;
        }
        const left = parseFloat(avatar.style.left);
        const top = parseFloat(avatar.style.top);
        if (Number.isFinite(left) && Number.isFinite(top)) {
            applyPosition(left, top, { persist: false });
        }
    };

    avatar.addEventListener('pointerenter', onAvatarPointerEnter);
    avatar.addEventListener('pointerleave', onAvatarPointerLeave);
    avatar.addEventListener('pointerdown', onPointerDown);
    avatar.addEventListener('pointermove', onPointerMove);
    avatar.addEventListener('pointerup', finishPointerDrag);
    avatar.addEventListener('pointercancel', finishPointerDrag);
    avatar.addEventListener('lostpointercapture', finishPointerDrag);
    avatar.addEventListener('click', onClickCapture, true);
    avatar.addEventListener('keydown', onKeyDown);
    window.addEventListener('pointermove', onWindowPointerMove, { passive: true });
    window.addEventListener('resize', onResize, { passive: true });

    activeCleanup = () => {
        if (announceTimer) {
            clearTimeout(announceTimer);
            announceTimer = null;
        }
        if (greetingHideTimer) {
            clearTimeout(greetingHideTimer);
            greetingHideTimer = null;
        }
        if (welcomeTimeline) {
            welcomeTimeline.kill();
            welcomeTimeline = null;
        }
        window.removeEventListener('sonex:welcome-avatar', onWelcomeAvatarEvent);
        window.removeEventListener('pointermove', onWindowPointerMove);
        window.removeEventListener('resize', onResize);
        avatar.removeEventListener('pointerenter', onAvatarPointerEnter);
        avatar.removeEventListener('pointerleave', onAvatarPointerLeave);
        avatar.removeEventListener('pointerdown', onPointerDown);
        avatar.removeEventListener('pointermove', onPointerMove);
        avatar.removeEventListener('pointerup', finishPointerDrag);
        avatar.removeEventListener('pointercancel', finishPointerDrag);
        avatar.removeEventListener('lostpointercapture', finishPointerDrag);
        avatar.removeEventListener('click', onClickCapture, true);
        avatar.removeEventListener('keydown', onKeyDown);
        delete avatar.dataset.avatarBound;
        delete avatar.dataset.greetingOpen;
    };
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAiAvatar, { once: true });
    } else {
        initAiAvatar();
    }

    document.addEventListener('livewire:navigated', initAiAvatar);
}
