import gsap from 'gsap';

const STORAGE_KEY = 'sonex_ai_avatar_pos';
const DEFAULT_MARGIN = 12;
const KEYBOARD_STEP = 15;
export const DRAG_THRESHOLD = 6;
const MAGNET_RADIUS = 155;
const MAGNET_MAX_OFFSET = 6;
export const EYE_TRACK_RADIUS = 420;
export const AVATAR_WELCOME_POP_MS = 1300;
export const AVATAR_WELCOME_RETURN_MS = 1050;
export const AVATAR_WELCOME_EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';
export const GREETING_DURATION_MS = 2400;
export const DEFAULT_AVATAR_GREETING_BODY =
    'Senang melihatmu kembali. Siap melanjutkan aktivitas hari ini?';

export const AUTO_GESTURES = [
    'blink',
    'doubleBlink',
    'lookAround',
    'smallNod',
    'bodySway',
    'wave',
    'curious',
    'smileSelf',
    'stretch',
    'playfulSpin',
];
export const IDLE_GESTURE_POOL = [
    'lookAround',
    'smallNod',
    'bodySway',
    'curious',
    'wave',
    'smileSelf',
    'stretch',
    'playfulSpin',
];
export const DRAG_REACTIONS = ['startled', 'scared', 'panic', 'dizzy', 'nervous'];
export const SLEEPY_IDLE_MS = 28000;
export const BURP_COOLDOWN_MS = 45000;

export const BLINK_INTERVAL_RANGE_MS = { min: 2000, max: 5000 };
export const SLEEPY_BLINK_INTERVAL_RANGE_MS = { min: 4000, max: 7000 };
export const EYE_DART_INTERVAL_RANGE_MS = { min: 3000, max: 7000 };
export const IDLE_GESTURE_INTERVAL_RANGE_MS = { min: 2200, max: 4600 };

export const GESTURE_COOLDOWNS_MS = {
    lookAround: 5500,
    smallNod: 5000,
    bodySway: 4800,
    curious: 11000,
    wave: 14000,
    smileSelf: 10000,
    stretch: 15000,
    playfulSpin: 18000,
    yawning: 26000,
    burp: BURP_COOLDOWN_MS,
};

const IDLE_GESTURE_WEIGHTS = {
    lookAround: 3,
    smallNod: 3,
    bodySway: 3,
    curious: 2,
    smileSelf: 2,
    wave: 1.4,
    stretch: 1.4,
    playfulSpin: 1.2,
};

export const AVATAR_SVG_ORIGINS = {
    leftEye: '31.5 41.5',
    rightEye: '48.5 41.5',
    eyesGroup: '40 41.5',
    smile: '40 48.2',
    leftCheek: '26.5 47.5',
    rightCheek: '53.5 47.5',
    leftEar: '10 49.8',
    rightEar: '70 49.8',
    sparkle: '40 10',
    sweat: '61 34.5',
};

export const GESTURE_PRIORITY = {
    idle: 0,
    sleepy: 0,
    blink: 1,
    doubleBlink: 1,
    lookAround: 2,
    smallNod: 2,
    bodySway: 2,
    wave: 2,
    curious: 2,
    smileSelf: 2,
    stretch: 2,
    playfulSpin: 2,
    yawning: 2,
    burp: 2,
    attention: 3,
    happy: 4,
    dragging: 5,
    startled: 5,
    scared: 5,
    panic: 5,
    dizzy: 5,
    nervous: 5,
    welcome: 6,
};

export function pickDragReaction(previousReaction = null, randomValue = Math.random()) {
    const candidates = DRAG_REACTIONS.filter((name) => name !== previousReaction);
    const pool = candidates.length > 0 ? candidates : DRAG_REACTIONS;
    const clamped = Math.max(0, Math.min(0.999999, Number(randomValue) || 0));
    return pool[Math.floor(clamped * pool.length)];
}

export function canPlayBurp({
    now = Date.now(),
    lastBurpAt = 0,
    cooldownMs = BURP_COOLDOWN_MS,
    currentGesture = 'idle',
} = {}) {
    if (currentGesture !== 'idle') {
        return false;
    }
    return now - lastBurpAt >= cooldownMs;
}

export function shouldEnterSleepy({
    lastInteractionAt = 0,
    now = Date.now(),
    idleThresholdMs = SLEEPY_IDLE_MS,
    currentGesture = 'idle',
} = {}) {
    if (currentGesture !== 'idle') {
        return false;
    }
    return now - lastInteractionAt >= idleThresholdMs;
}

export function computeBlinkIntervalMs({ isSleepy = false, randomValue = Math.random() } = {}) {
    const range = isSleepy ? SLEEPY_BLINK_INTERVAL_RANGE_MS : BLINK_INTERVAL_RANGE_MS;
    const clamped = Math.max(0, Math.min(0.999999, Number(randomValue) || 0));
    return Math.round(range.min + clamped * (range.max - range.min));
}

export function computeEyeDartIntervalMs(randomValue = Math.random()) {
    const clamped = Math.max(0, Math.min(0.999999, Number(randomValue) || 0));
    return Math.round(
        EYE_DART_INTERVAL_RANGE_MS.min +
            clamped * (EYE_DART_INTERVAL_RANGE_MS.max - EYE_DART_INTERVAL_RANGE_MS.min),
    );
}

export function computeIdleGestureDelayMs(randomValue = Math.random()) {
    const clamped = Math.max(0, Math.min(0.999999, Number(randomValue) || 0));
    return Math.round(
        IDLE_GESTURE_INTERVAL_RANGE_MS.min +
            clamped * (IDLE_GESTURE_INTERVAL_RANGE_MS.max - IDLE_GESTURE_INTERVAL_RANGE_MS.min),
    );
}

export function computeEyeTrackOffset({
    dx = 0,
    dy = 0,
    maxRadius = EYE_TRACK_RADIUS,
    maxX = 3.2,
    maxY = 2.2,
} = {}) {
    const dist = Math.hypot(Number(dx) || 0, Number(dy) || 0);
    if (dist <= 0 || dist >= maxRadius) {
        return { x: 0, y: 0, active: false };
    }
    const factor = Math.min(1, dist / (maxRadius * 0.45));
    return {
        x: Number((((Number(dx) || 0) / dist) * maxX * factor).toFixed(2)),
        y: Number((((Number(dy) || 0) / dist) * maxY * factor).toFixed(2)),
        active: true,
    };
}

export function pickNextAvatarGesture(previousGesture = null, randomValue = Math.random()) {
    const candidates = AUTO_GESTURES.filter((name) => name !== previousGesture);
    const pool = candidates.length > 0 ? candidates : AUTO_GESTURES;
    const clamped = Math.max(0, Math.min(0.999999, Number(randomValue) || 0));
    return pool[Math.floor(clamped * pool.length)];
}

export function pickWeightedAvatarGesture({
    previousGesture = null,
    now = Date.now(),
    lastPlayedAt = {},
    randomValue = Math.random(),
} = {}) {
    const ready = IDLE_GESTURE_POOL.filter((name) => {
        if (name === previousGesture) {
            return false;
        }
        const cooldown = GESTURE_COOLDOWNS_MS[name] ?? 5000;
        const prevTime = Number(lastPlayedAt?.[name] ?? 0);
        return prevTime <= 0 || now - prevTime >= cooldown;
    });
    const pool =
        ready.length > 0
            ? ready
            : IDLE_GESTURE_POOL.filter((name) => name !== previousGesture);
    const finalPool = pool.length > 0 ? pool : IDLE_GESTURE_POOL;
    const totalWeight = finalPool.reduce(
        (sum, name) => sum + (IDLE_GESTURE_WEIGHTS[name] ?? 1),
        0,
    );
    const clamped = Math.max(0, Math.min(0.999999, Number(randomValue) || 0));
    let cursor = clamped * totalWeight;
    for (const name of finalPool) {
        cursor -= IDLE_GESTURE_WEIGHTS[name] ?? 1;
        if (cursor <= 0) {
            return name;
        }
    }
    return finalPool[finalPool.length - 1];
}

export function canInterruptGesture(currentGesture = 'idle', nextGesture = 'idle') {
    const currentPriority = GESTURE_PRIORITY[currentGesture] ?? 0;
    const nextPriority = GESTURE_PRIORITY[nextGesture] ?? 0;
    return nextPriority >= currentPriority;
}

export function computeCenterPopTransform({
    rectLeft = 0,
    rectTop = 0,
    rectWidth = 88,
    rectHeight = 88,
    viewportWidth = 1280,
    viewportHeight = 720,
} = {}) {
    const centerX = rectLeft + rectWidth / 2;
    const centerY = rectTop + rectHeight / 2;
    const targetX = viewportWidth / 2;
    const targetY = viewportHeight / 2 + (viewportHeight >= 520 ? 18 : 10);
    const scale = viewportWidth < 640 ? 2.0 : 2.4;

    return {
        deltaX: Math.round(targetX - centerX),
        deltaY: Math.round(targetY - centerY),
        scale,
    };
}

export function formatAvatarWelcomeGreeting(rawName = '') {
    const cleaned = typeof rawName === 'string' ? rawName.trim() : '';
    const firstWord = cleaned ? cleaned.split(/\s+/)[0] : '';

    return {
        title: firstWord ? `Hallo, ${firstWord}!` : 'Hallo!',
        body: DEFAULT_AVATAR_GREETING_BODY,
    };
}

export function clampAvatarPosition({
    left,
    top,
    width = 88,
    height = 88,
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

    const liveRegion = document.querySelector('[data-sonex-ai-avatar-live]');
    let announceTimer = null;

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

    let cachedCenterX = 0;
    let cachedCenterY = 0;
    let cachedVisible = false;
    let lastEyeOutside = true;
    let lastMagnetZero = true;

    const refreshAvatarGeometryCache = () => {
        const display = window.getComputedStyle(avatar).display;
        if (display === 'none') {
            cachedVisible = false;
            return;
        }
        const rect = avatar.getBoundingClientRect();
        if (rect.width === 0 || rect.height === 0) {
            cachedVisible = false;
            return;
        }
        cachedVisible = true;
        cachedCenterX = rect.left + rect.width / 2;
        cachedCenterY = rect.top + rect.height / 2;
    };

    const getSize = () => {
        const rect = avatar.getBoundingClientRect();
        return {
            width: rect.width || (window.innerWidth < 640 ? 78 : 88),
            height: rect.height || (window.innerWidth < 640 ? 78 : 88),
        };
    };

    const updateLabelSide = (left, width, top = null) => {
        const centerX = left + width / 2;
        avatar.dataset.side = centerX < window.innerWidth * 0.45 ? 'left' : 'right';
        if (typeof top === 'number' && Number.isFinite(top)) {
            avatar.dataset.vside = top < 96 ? 'top' : 'bottom';
        }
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
        cachedCenterX = clamped.left + width / 2;
        cachedCenterY = clamped.top + height / 2;
        cachedVisible = true;
        document.documentElement.style.setProperty('--sonex-avatar-left', `${clamped.left}px`);
        document.documentElement.style.setProperty('--sonex-avatar-top', `${clamped.top}px`);
        document.documentElement.dataset.avatarHasPos = '1';
        updateLabelSide(clamped.left, width, clamped.top);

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
            cachedCenterX = rect.left + rect.width / 2;
            cachedCenterY = rect.top + rect.height / 2;
            cachedVisible = true;
            updateLabelSide(rect.left, rect.width, rect.top);
        }
    }

    let pointerId = null;
    let startX = 0;
    let startY = 0;
    let offsetX = 0;
    let offsetY = 0;
    let hasDragged = false;
    let suppressNextClick = false;

    const magnet = avatar.querySelector('[data-sonex-ai-magnet]');
    const greetingBubble = avatar.querySelector('[data-sonex-ai-greeting]');
    const prefersReducedMotion =
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const hasFinePointer =
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(pointer: fine)').matches;

    const greetingTitle = greetingBubble?.querySelector('[data-sonex-ai-greeting-title]') || null;
    const greetingBody = greetingBubble?.querySelector('[data-sonex-ai-greeting-body]') || null;

    let greetingTimer = null;
    let welcomePopActive = false;
    let activeWelcomePopAnim = null;

    const cancelWelcomePopAnim = () => {
        if (activeWelcomePopAnim) {
            try {
                activeWelcomePopAnim.cancel();
            } catch {
                // Ignore already-finished animation
            }
            activeWelcomePopAnim = null;
        }
        welcomePopActive = false;
        avatar.classList.remove('is-center-welcome');
        if (magnet) {
            gsap.set(magnet, { clearProps: 'transform,opacity,visibility' });
        }
    };

    const magnetX =
        magnet && !prefersReducedMotion && hasFinePointer
            ? gsap.quickTo(magnet, 'x', { duration: 0.28, ease: 'power3.out' })
            : null;
    const magnetY =
        magnet && !prefersReducedMotion && hasFinePointer
            ? gsap.quickTo(magnet, 'y', { duration: 0.28, ease: 'power3.out' })
            : null;

    const hideGreeting = ({ immediate = false, onHidden = null } = {}) => {
        if (greetingTimer) {
            clearTimeout(greetingTimer);
            greetingTimer = null;
        }
        if (!greetingBubble) {
            if (typeof onHidden === 'function') {
                onHidden();
            }
            return;
        }
        greetingBubble.classList.remove('is-visible');
        if (immediate || prefersReducedMotion) {
            gsap.killTweensOf(greetingBubble);
            gsap.set(greetingBubble, { autoAlpha: 0, scale: 0.9, y: 6 });
            if (typeof onHidden === 'function') {
                onHidden();
            }
            return;
        }
        gsap.to(greetingBubble, {
            autoAlpha: 0,
            scale: 0.88,
            y: 6,
            duration: 0.26,
            ease: 'power2.inOut',
            overwrite: 'auto',
            onComplete: () => {
                if (typeof onHidden === 'function') {
                    onHidden();
                }
            },
        });
    };

    const showGreeting = (
        greetingPayload = null,
        { reducedMotion = prefersReducedMotion, onAfterHide = null } = {},
    ) => {
        if (!greetingBubble) {
            if (typeof onAfterHide === 'function') {
                onAfterHide();
            }
            return;
        }
        if (greetingTimer) {
            clearTimeout(greetingTimer);
            greetingTimer = null;
        }

        const resolved =
            greetingPayload && typeof greetingPayload === 'object' && greetingPayload.title
                ? {
                      title: String(greetingPayload.title).trim(),
                      body: String(greetingPayload.body || DEFAULT_AVATAR_GREETING_BODY).trim(),
                  }
                : formatAvatarWelcomeGreeting(avatar.dataset.userName || '');

        if (greetingTitle && greetingBody) {
            greetingTitle.textContent = resolved.title;
            greetingBody.textContent = resolved.body;
        } else {
            greetingBubble.textContent = `${resolved.title} ${resolved.body}`.trim();
        }

        greetingBubble.classList.add('is-visible');

        const isTopEdge = !avatar.classList.contains('is-center-welcome') && avatar.dataset.vside === 'top';
        const hiddenOffsetY = isTopEdge ? -10 : 12;

        if (reducedMotion) {
            gsap.set(greetingBubble, { autoAlpha: 1, scale: 1, y: 0 });
        } else {
            gsap.fromTo(
                greetingBubble,
                { autoAlpha: 0, scale: 0.78, y: hiddenOffsetY },
                {
                    autoAlpha: 1,
                    scale: 1,
                    y: 0,
                    duration: 0.42,
                    ease: 'back.out(1.65)',
                    overwrite: 'auto',
                },
            );
        }

        announce(`${resolved.title} ${resolved.body}`);

        greetingTimer = setTimeout(() => {
            greetingTimer = null;
            hideGreeting({ onHidden: onAfterHide });
        }, GREETING_DURATION_MS);
    };

    const onAvatarPrepareWelcome = (event) => {
        if (window.getComputedStyle(avatar).display === 'none' || !magnet) {
            return;
        }
        const reduced = Boolean(event?.detail?.reducedMotion) || prefersReducedMotion;
        if (reduced) {
            return;
        }
        cancelWelcomePopAnim();
        welcomePopActive = true;
        gsap.killTweensOf(magnet);
        gsap.set(magnet, { autoAlpha: 0, scale: 0.2, y: 40 });
    };

    const returnAvatarToCorner = (deltaX, deltaY, scale) => {
        if (!magnet || !welcomePopActive) {
            cancelWelcomePopAnim();
            return;
        }

        if (typeof magnet.animate === 'function') {
            const anim = magnet.animate(
                [
                    {
                        offset: 0,
                        opacity: 1,
                        transform: `translate3d(${deltaX}px, ${deltaY}px, 0) scale(${scale})`,
                    },
                    {
                        offset: 0.78,
                        opacity: 1,
                        transform: 'translate3d(0, 0, 0) scale(0.92)',
                    },
                    {
                        offset: 1,
                        opacity: 1,
                        transform: 'translate3d(0, 0, 0) scale(1)',
                    },
                ],
                {
                    duration: AVATAR_WELCOME_RETURN_MS,
                    easing: AVATAR_WELCOME_EASING,
                    fill: 'forwards',
                },
            );
            activeWelcomePopAnim = anim;
            anim.finished
                .then(() => {
                    if (activeWelcomePopAnim === anim) {
                        anim.cancel();
                        cancelWelcomePopAnim();
                    }
                })
                .catch(() => {
                    if (activeWelcomePopAnim === anim) {
                        cancelWelcomePopAnim();
                    }
                });
        } else {
            gsap.to(magnet, {
                x: 0,
                y: 0,
                scale: 1,
                duration: AVATAR_WELCOME_RETURN_MS / 1000,
                ease: 'power3.inOut',
                onComplete: () => cancelWelcomePopAnim(),
            });
        }
    };

    const onAvatarWelcome = (event) => {
        if (!document.contains(avatar) || window.getComputedStyle(avatar).display === 'none') {
            cancelWelcomePopAnim();
            return;
        }

        const reduced = Boolean(event?.detail?.reducedMotion) || prefersReducedMotion;
        const greetingPayload = formatAvatarWelcomeGreeting(
            typeof event?.detail?.userName === 'string'
                ? event.detail.userName
                : avatar.dataset.userName || '',
        );

        if (!magnet || reduced) {
            cancelWelcomePopAnim();
            showGreeting(greetingPayload, { reducedMotion: true });
            return;
        }

        cancelWelcomePopAnim();
        welcomePopActive = true;
        gsap.killTweensOf(magnet);
        avatar.classList.add('is-center-welcome');

        const rect = avatar.getBoundingClientRect();
        const { deltaX, deltaY, scale } = computeCenterPopTransform({
            rectLeft: rect.left,
            rectTop: rect.top,
            rectWidth: rect.width || (window.innerWidth < 640 ? 78 : 88),
            rectHeight: rect.height || (window.innerWidth < 640 ? 78 : 88),
            viewportWidth: window.innerWidth,
            viewportHeight: window.innerHeight,
        });

        const holdCenterAndGreet = () => {
            if (!welcomePopActive) {
                return;
            }
            gsap.set(magnet, { x: deltaX, y: deltaY, scale, autoAlpha: 1 });
            showGreeting(greetingPayload, {
                reducedMotion: false,
                onAfterHide: () => {
                    returnAvatarToCorner(deltaX, deltaY, scale);
                },
            });
        };

        if (typeof magnet.animate === 'function') {
            const overshootScale = Number((scale * 1.22).toFixed(3));
            const dipScale = Number((scale * 0.92).toFixed(3));
            const reboundScale = Number((scale * 1.06).toFixed(3));

            const anim = magnet.animate(
                [
                    {
                        offset: 0,
                        opacity: 0,
                        transform: `translate3d(${deltaX}px, ${deltaY + 55}px, 0) scale(0.2)`,
                    },
                    {
                        offset: 0.45,
                        opacity: 1,
                        transform: `translate3d(${deltaX}px, ${deltaY - 12}px, 0) scale(${overshootScale})`,
                    },
                    {
                        offset: 0.7,
                        opacity: 1,
                        transform: `translate3d(${deltaX}px, ${deltaY + 5}px, 0) scale(${dipScale})`,
                    },
                    {
                        offset: 0.86,
                        opacity: 1,
                        transform: `translate3d(${deltaX}px, ${deltaY - 3}px, 0) scale(${reboundScale})`,
                    },
                    {
                        offset: 1,
                        opacity: 1,
                        transform: `translate3d(${deltaX}px, ${deltaY}px, 0) scale(${scale})`,
                    },
                ],
                {
                    duration: AVATAR_WELCOME_POP_MS,
                    easing: AVATAR_WELCOME_EASING,
                    fill: 'forwards',
                },
            );
            activeWelcomePopAnim = anim;
            anim.finished
                .then(() => {
                    if (activeWelcomePopAnim === anim) {
                        activeWelcomePopAnim = null;
                        anim.cancel();
                        holdCenterAndGreet();
                    }
                })
                .catch(() => {
                    if (activeWelcomePopAnim === anim) {
                        cancelWelcomePopAnim();
                    }
                });
        } else {
            gsap.fromTo(
                magnet,
                { autoAlpha: 0, x: deltaX, y: deltaY + 55, scale: 0.2 },
                {
                    autoAlpha: 1,
                    x: deltaX,
                    y: deltaY,
                    scale,
                    duration: AVATAR_WELCOME_POP_MS / 1000,
                    ease: 'back.out(1.75)',
                    onComplete: holdCenterAndGreet,
                },
            );
        }
    };

    // =========================================================================
    // Natural Gesture State Controller
    // States: idle, blink, doubleBlink, lookAround, wave, curious, smileSelf,
    //         playfulSpin, happy, attention, sleepy, yawning, burp,
    //         dragging, startled, scared, panic, dizzy, nervous, welcome
    // =========================================================================
    const head = avatar.querySelector('[data-avatar-head]');
    const eyesGroup = avatar.querySelector('[data-avatar-eyes]');
    const eyesPoseGroup = avatar.querySelector('[data-avatar-eyes-pose]') || eyesGroup;
    const leftEye = avatar.querySelector('[data-avatar-eye="left"]');
    const rightEye = avatar.querySelector('[data-avatar-eye="right"]');
    const rightEar = avatar.querySelector('[data-avatar-ear="right"]');
    const leftEar = avatar.querySelector('[data-avatar-ear="left"]');
    const sparkle = avatar.querySelector('[data-avatar-sparkle]');
    const smile = avatar.querySelector('[data-avatar-smile]');
    const leftCheek = avatar.querySelector('[data-avatar-cheek="left"]');
    const rightCheek = avatar.querySelector('[data-avatar-cheek="right"]');
    const sweatDrop = avatar.querySelector('[data-avatar-sweat]');
    const burpBubble = avatar.querySelector('[data-avatar-burp-bubble]');

    const eyePairs = [
        { el: leftEye, origin: AVATAR_SVG_ORIGINS.leftEye },
        { el: rightEye, origin: AVATAR_SVG_ORIGINS.rightEye },
    ].filter((item) => Boolean(item.el));

    const cheekPairs = [
        { el: leftCheek, origin: AVATAR_SVG_ORIGINS.leftCheek },
        { el: rightCheek, origin: AVATAR_SVG_ORIGINS.rightCheek },
    ].filter((item) => Boolean(item.el));

    const tweenEyes = (target, vars, position) => {
        for (const { el, origin } of eyePairs) {
            if (target === gsap) {
                gsap.to(el, { ...vars, svgOrigin: origin });
            } else {
                target.to(el, { ...vars, svgOrigin: origin }, position);
            }
        }
    };

    const tweenCheeks = (target, vars, position) => {
        for (const { el, origin } of cheekPairs) {
            if (target === gsap) {
                gsap.to(el, { ...vars, svgOrigin: origin });
            } else {
                target.to(el, { ...vars, svgOrigin: origin }, position);
            }
        }
    };

    const initPartOrigins = () => {
        for (const { el, origin } of eyePairs) {
            gsap.set(el, { svgOrigin: origin, x: 0, y: 0, rotation: 0, scaleX: 1, scaleY: 1 });
        }
        for (const { el, origin } of cheekPairs) {
            gsap.set(el, { svgOrigin: origin, scale: 1, opacity: 0.8 });
        }
        if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
            gsap.set(eyesPoseGroup, { svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, x: 0, y: 0, rotation: 0, scale: 1 });
        }
        if (smile) {
            gsap.set(smile, { svgOrigin: AVATAR_SVG_ORIGINS.smile, x: 0, y: 0, rotation: 0, scaleX: 1, scaleY: 1 });
        }
        if (leftEar) {
            gsap.set(leftEar, { svgOrigin: AVATAR_SVG_ORIGINS.leftEar, x: 0, y: 0, rotation: 0 });
        }
        if (rightEar) {
            gsap.set(rightEar, { svgOrigin: AVATAR_SVG_ORIGINS.rightEar, x: 0, y: 0, rotation: 0 });
        }
        if (sparkle) {
            gsap.set(sparkle, { svgOrigin: AVATAR_SVG_ORIGINS.sparkle, rotation: 0, scale: 1 });
        }
        if (sweatDrop) {
            gsap.set(sweatDrop, { svgOrigin: AVATAR_SVG_ORIGINS.sweat, opacity: 0, x: 0, y: -2, scale: 0.85 });
        }
    };

    initPartOrigins();

    // eyesGroup ONLY handles cursor eye-tracking so gesture/blink/fear tweens never fight quickTo.
    const eyesXTo =
        eyesGroup && !prefersReducedMotion && hasFinePointer
            ? gsap.quickTo(eyesGroup, 'x', { duration: 0.36, ease: 'power3.out' })
            : null;
    const eyesYTo =
        eyesGroup && !prefersReducedMotion && hasFinePointer
            ? gsap.quickTo(eyesGroup, 'y', { duration: 0.36, ease: 'power3.out' })
            : null;

    let currentGesture = 'idle';
    let lastAutoGesture = null;
    let lastDragReaction = null;
    let activeDragReaction = null;
    let lastBurpAt = Date.now() - Math.floor(BURP_COOLDOWN_MS * 0.65);
    let lastInteractionAt = Date.now();
    let activeGestureTl = null;
    let activeDragTl = null;
    let activeBlinkTl = null;
    let activeReliefTl = null;
    let activeNodTl = null;
    let activeEyeDartTl = null;
    let nextGestureTimer = null;
    let blinkTimer = null;
    let eyeDartTimer = null;
    let sleepyCheckTimer = null;
    let burpBubbleTimer = null;
    let attentionExitTimer = null;
    let lastCursorTrackAt = 0;
    const gestureLastPlayedAt = {};
    let isSleepy = false;

    const killBlinkTl = () => {
        if (activeBlinkTl) {
            activeBlinkTl.kill();
            activeBlinkTl = null;
        }
    };

    const killExpressionTweens = ({ includeHead = true, includeEyesTrack = false } = {}) => {
        for (const { el } of eyePairs) {
            gsap.killTweensOf(el);
        }
        for (const { el } of cheekPairs) {
            gsap.killTweensOf(el);
        }
        if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
            gsap.killTweensOf(eyesPoseGroup);
        }
        if (includeEyesTrack && eyesGroup) {
            gsap.killTweensOf(eyesGroup);
        }
        if (smile) {
            gsap.killTweensOf(smile);
        }
        if (leftEar) {
            gsap.killTweensOf(leftEar);
        }
        if (rightEar) {
            gsap.killTweensOf(rightEar);
        }
        if (sparkle) {
            gsap.killTweensOf(sparkle);
        }
        if (sweatDrop) {
            gsap.killTweensOf(sweatDrop);
        }
        if (includeHead && head) {
            gsap.killTweensOf(head);
        }
    };

    const killAllTimelines = () => {
        if (activeGestureTl) {
            activeGestureTl.kill();
            activeGestureTl = null;
        }
        if (activeDragTl) {
            activeDragTl.kill();
            activeDragTl = null;
        }
        if (activeReliefTl) {
            activeReliefTl.kill();
            activeReliefTl = null;
        }
        if (activeNodTl) {
            activeNodTl.kill();
            activeNodTl = null;
        }
        if (activeEyeDartTl) {
            activeEyeDartTl.kill();
            activeEyeDartTl = null;
        }
        killBlinkTl();
    };

    const snapPartsToIdentity = ({ includeHead = false } = {}) => {
        killExpressionTweens({ includeHead, includeEyesTrack: false });
        if (eyesXTo && eyesYTo) {
            eyesXTo(0);
            eyesYTo(0);
        } else if (eyesGroup) {
            gsap.set(eyesGroup, { x: 0, y: 0 });
        }
        initPartOrigins();
        if (includeHead && head) {
            gsap.set(head, { x: 0, y: 0, rotation: 0, scale: 1, scaleX: 1, scaleY: 1 });
        }
    };

    const clearNextGestureTimer = () => {
        if (nextGestureTimer) {
            clearTimeout(nextGestureTimer);
            nextGestureTimer = null;
        }
    };

    const clearBlinkTimer = () => {
        if (blinkTimer) {
            clearTimeout(blinkTimer);
            blinkTimer = null;
        }
    };

    const clearEyeDartTimer = () => {
        if (eyeDartTimer) {
            clearTimeout(eyeDartTimer);
            eyeDartTimer = null;
        }
    };

    const hideBurpBubble = ({ immediate = false } = {}) => {
        if (burpBubbleTimer) {
            clearTimeout(burpBubbleTimer);
            burpBubbleTimer = null;
        }
        if (!burpBubble) {
            return;
        }
        gsap.killTweensOf(burpBubble);
        if (immediate || prefersReducedMotion) {
            gsap.set(burpBubble, { autoAlpha: 0, scale: 0.72, y: 6 });
            return;
        }
        gsap.to(burpBubble, {
            autoAlpha: 0,
            scale: 0.78,
            y: -6,
            duration: 0.32,
            ease: 'power2.inOut',
        });
    };

    const showBurpBubble = () => {
        if (!burpBubble || prefersReducedMotion) {
            return;
        }
        if (burpBubbleTimer) {
            clearTimeout(burpBubbleTimer);
            burpBubbleTimer = null;
        }
        gsap.killTweensOf(burpBubble);
        gsap.fromTo(
            burpBubble,
            { autoAlpha: 0, scale: 0.45, y: 8 },
            {
                autoAlpha: 1,
                scale: 1,
                y: 0,
                duration: 0.34,
                ease: 'back.out(2.1)',
            },
        );
        burpBubbleTimer = setTimeout(() => {
            burpBubbleTimer = null;
            hideBurpBubble();
        }, 1450);
    };

    const resetGestureParts = () => {
        killExpressionTweens({ includeHead: true, includeEyesTrack: false });
        if (eyesXTo && eyesYTo) {
            eyesXTo(0);
            eyesYTo(0);
        } else if (eyesGroup) {
            gsap.to(eyesGroup, { x: 0, y: 0, duration: 0.28, ease: 'power3.out' });
        }
        if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
            gsap.to(eyesPoseGroup, {
                x: 0,
                y: 0,
                rotation: 0,
                scale: 1,
                svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup,
                duration: 0.28,
                ease: 'power3.out',
            });
        }
        tweenEyes(gsap, { scaleY: 1, scaleX: 1, x: 0, y: 0, duration: 0.22, ease: 'power3.out' });
        if (rightEar) {
            gsap.to(rightEar, { rotation: 0, x: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.28, ease: 'power3.out' });
        }
        if (leftEar) {
            gsap.to(leftEar, { rotation: 0, x: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.28, ease: 'power3.out' });
        }
        if (sparkle) {
            gsap.to(sparkle, { rotation: 0, scale: 1, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.28, ease: 'power3.out' });
        }
        if (head) {
            gsap.to(head, {
                x: 0,
                y: 0,
                rotation: 0,
                scale: 1,
                scaleX: 1,
                scaleY: 1,
                duration: 0.34,
                ease: 'power3.out',
                clearProps: 'transform',
            });
        }
        if (smile) {
            gsap.to(smile, {
                scaleX: 1,
                scaleY: 1,
                rotation: 0,
                x: 0,
                y: 0,
                svgOrigin: AVATAR_SVG_ORIGINS.smile,
                duration: 0.26,
                ease: 'power3.out',
            });
        }
        tweenCheeks(gsap, { opacity: 0.8, scale: 1, duration: 0.26, ease: 'power3.out' });
        if (sweatDrop) {
            gsap.to(sweatDrop, {
                opacity: 0,
                x: 0,
                y: -2,
                scale: 0.85,
                svgOrigin: AVATAR_SVG_ORIGINS.sweat,
                duration: 0.22,
                ease: 'power2.out',
            });
        }
        hideBurpBubble({ immediate: true });
    };

    const setSleepyVisual = (active) => {
        isSleepy = active;
        avatar.classList.toggle('is-sleepy', active);
        if (active) {
            killBlinkTl();
            if (head) {
                gsap.killTweensOf(head);
                gsap.to(head, { rotation: -7, y: 3, scale: 0.98, duration: 0.85, ease: 'power2.inOut' });
            }
            for (const { el } of eyePairs) {
                gsap.killTweensOf(el);
            }
            tweenEyes(gsap, { scaleY: 0.44, scaleX: 1, y: 0, duration: 0.72, ease: 'power2.inOut' });
        }
    };

    const wakeUpFromSleepy = () => {
        if (!isSleepy && currentGesture !== 'sleepy' && currentGesture !== 'yawning') {
            return;
        }
        isSleepy = false;
        avatar.classList.remove('is-sleepy');
        killAllTimelines();
        if (currentGesture === 'sleepy' || currentGesture === 'yawning') {
            currentGesture = 'idle';
            avatar.dataset.gesture = 'idle';
        }
        const wakeTl = gsap.timeline({
            onComplete: () => {
                if (activeGestureTl === wakeTl) {
                    activeGestureTl = null;
                }
            },
        });
        activeGestureTl = wakeTl;
        if (head) {
            gsap.killTweensOf(head);
            wakeTl
                .to(head, { rotation: 0, y: -3, scale: 1.03, duration: 0.28, ease: 'power3.out' }, 0)
                .to(head, { y: 0, scale: 1, duration: 0.34, ease: 'power3.out', clearProps: 'transform' }, 0.28);
        }
        for (const { el } of eyePairs) {
            gsap.killTweensOf(el);
        }
        tweenEyes(wakeTl, { scaleY: 1.1, scaleX: 1, y: 0, duration: 0.18, ease: 'power2.out' }, 0);
        tweenEyes(wakeTl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.24, ease: 'power3.out' }, 0.18);
        if (smile) {
            gsap.killTweensOf(smile);
            wakeTl.to(smile, { scaleX: 1, scaleY: 1, rotation: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.24, ease: 'power3.out' }, 0);
        }
    };

    const recordInteraction = () => {
        lastInteractionAt = Date.now();
        if (isSleepy) {
            wakeUpFromSleepy();
        }
    };

    const stopActiveGesture = ({ reset = true } = {}) => {
        killAllTimelines();
        activeDragReaction = null;
        isSleepy = false;
        avatar.classList.remove('is-sleepy');
        currentGesture = 'idle';
        avatar.dataset.gesture = 'idle';
        if (reset) {
            resetGestureParts();
        }
    };

    const scheduleNaturalBlink = () => {
        clearBlinkTimer();
        if (prefersReducedMotion || document.hidden) {
            return;
        }
        const delay = computeBlinkIntervalMs({ isSleepy });

        blinkTimer = setTimeout(() => {
            blinkTimer = null;
            if (
                document.hidden ||
                welcomePopActive ||
                hasDragged ||
                activeGestureTl ||
                activeDragTl ||
                activeReliefTl
            ) {
                scheduleNaturalBlink();
                return;
            }
            if (
                eyePairs.length > 0 &&
                (currentGesture === 'idle' || currentGesture === 'attention' || currentGesture === 'sleepy')
            ) {
                killBlinkTl();
                const roll = Math.random();
                const restScaleY = isSleepy ? 0.44 : 1;
                const isSlowBlink = isSleepy || (!isSleepy && roll > 0.8);
                const isDouble = !isSleepy && roll <= 0.25;
                const closeDur = isSlowBlink ? 0.16 : 0.075 + Math.random() * 0.025;
                const holdDur = isSlowBlink ? 0.065 : 0.015;
                const openDur = isSlowBlink ? 0.24 : 0.13 + Math.random() * 0.04;

                // Optional subtle eye shift just before blinking while idle
                const canGlanceBeforeBlink =
                    !isSleepy &&
                    currentGesture === 'idle' &&
                    !activeEyeDartTl &&
                    Date.now() - lastCursorTrackAt > 1800 &&
                    eyesPoseGroup &&
                    eyesPoseGroup !== eyesGroup &&
                    Math.random() < 0.35;

                const blinkTl = gsap.timeline({
                    onComplete: () => {
                        if (activeBlinkTl === blinkTl) {
                            activeBlinkTl = null;
                        }
                    },
                });
                activeBlinkTl = blinkTl;

                let blinkStart = 0;
                if (canGlanceBeforeBlink) {
                    const glanceX = (Math.random() > 0.5 ? 1 : -1) * (0.9 + Math.random() * 0.8);
                    const glanceY = (Math.random() - 0.5) * 0.7;
                    blinkTl.to(
                        eyesPoseGroup,
                        { x: glanceX, y: glanceY, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.22, ease: 'power2.out' },
                        0,
                    );
                    blinkStart = 0.22;
                }

                tweenEyes(blinkTl, { scaleY: 0.08, scaleX: 1, y: 0, duration: closeDur, ease: 'power2.in' }, blinkStart);
                tweenEyes(
                    blinkTl,
                    { scaleY: restScaleY, scaleX: 1, y: 0, duration: openDur, ease: 'power2.out' },
                    blinkStart + closeDur + holdDur,
                );
                if (isDouble) {
                    const secondStart = blinkStart + closeDur + holdDur + openDur + (0.11 + Math.random() * 0.045);
                    tweenEyes(blinkTl, { scaleY: 0.1, scaleX: 1, y: 0, duration: 0.075, ease: 'power2.in' }, secondStart);
                    tweenEyes(
                        blinkTl,
                        { scaleY: restScaleY, scaleX: 1, y: 0, duration: 0.135, ease: 'power2.out' },
                        secondStart + 0.085,
                    );
                }
                if (canGlanceBeforeBlink) {
                    blinkTl.to(
                        eyesPoseGroup,
                        { x: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.34, ease: 'power2.inOut' },
                        blinkStart + closeDur + holdDur + openDur + 0.18,
                    );
                }
            }
            scheduleNaturalBlink();
        }, delay);
    };

    const scheduleEyeDart = () => {
        clearEyeDartTimer();
        if (prefersReducedMotion || document.hidden || welcomePopActive || hasDragged) {
            return;
        }
        const delay = computeEyeDartIntervalMs();

        eyeDartTimer = setTimeout(() => {
            eyeDartTimer = null;
            if (
                document.hidden ||
                welcomePopActive ||
                hasDragged ||
                isSleepy ||
                currentGesture !== 'idle' ||
                activeGestureTl ||
                activeDragTl ||
                activeReliefTl ||
                activeBlinkTl ||
                Date.now() - lastCursorTrackAt < 1800 ||
                !eyesPoseGroup ||
                eyesPoseGroup === eyesGroup
            ) {
                scheduleEyeDart();
                return;
            }

            if (activeEyeDartTl) {
                activeEyeDartTl.kill();
                activeEyeDartTl = null;
            }

            const directions = [
                { x: -1.8, y: -0.2 },
                { x: 1.8, y: -0.2 },
                { x: -1.3, y: -0.8 },
                { x: 1.3, y: -0.8 },
                { x: -1.4, y: 0.45 },
                { x: 1.4, y: 0.45 },
            ];
            const dir = directions[Math.floor(Math.random() * directions.length)];
            const hold = 0.65 + Math.random() * 0.7;

            const dartTl = gsap.timeline({
                onComplete: () => {
                    if (activeEyeDartTl === dartTl) {
                        activeEyeDartTl = null;
                    }
                },
            });
            activeEyeDartTl = dartTl;
            dartTl
                .to(
                    eyesPoseGroup,
                    { x: dir.x, y: dir.y, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.28, ease: 'power3.out' },
                    0,
                )
                .to(
                    eyesPoseGroup,
                    { x: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.36, ease: 'power2.inOut' },
                    0.28 + hold,
                );
            if (head && Math.random() > 0.45) {
                // Tiny delayed head echo makes the glance feel truly alive
                dartTl
                    .to(head, { rotation: dir.x * 1.4, duration: 0.38, ease: 'sine.inOut' }, 0.08)
                    .to(head, { rotation: 0, duration: 0.44, ease: 'power2.out', clearProps: 'transform' }, 0.38 + hold);
            }

            scheduleEyeDart();
        }, delay);
    };

    const scheduleNextGesture = (minMs = null, maxMs = null) => {
        clearNextGestureTimer();
        if (prefersReducedMotion || document.hidden || welcomePopActive || hasDragged) {
            return;
        }
        const delay =
            typeof minMs === 'number' && typeof maxMs === 'number'
                ? Math.round(minMs + Math.random() * (maxMs - minMs))
                : computeIdleGestureDelayMs();

        nextGestureTimer = setTimeout(() => {
            nextGestureTimer = null;
            if (document.hidden || welcomePopActive || hasDragged) {
                scheduleNextGesture(1800, 3200);
                return;
            }
            if (window.getComputedStyle(avatar).display === 'none') {
                scheduleNextGesture(2800, 4600);
                return;
            }

            // While sleepy: eyes droop, gentle head nod, then full yawn + stretch to refresh
            if (isSleepy) {
                if (currentGesture === 'sleepy' || currentGesture === 'idle') {
                    if (Math.random() > 0.4) {
                        gestureLastPlayedAt.yawning = Date.now();
                        playGesture('yawning');
                    } else if (head) {
                        if (activeNodTl) {
                            activeNodTl.kill();
                        }
                        activeNodTl = gsap
                            .timeline({
                                onComplete: () => {
                                    activeNodTl = null;
                                },
                            })
                            .to(head, { rotation: -10, y: 4.5, duration: 0.62, ease: 'power2.in' })
                            .to(head, { rotation: -5, y: 1.5, duration: 0.34, ease: 'back.out(1.4)' });
                        if (eyePairs.length > 0) {
                            tweenEyes(activeNodTl, { scaleY: 0.16, scaleX: 1, y: 0, duration: 0.45, ease: 'power2.inOut' }, 0.06);
                            tweenEyes(activeNodTl, { scaleY: 0.44, scaleX: 1, y: 0, duration: 0.42, ease: 'power2.out' }, 0.56);
                        }
                        scheduleNextGesture(3200, 5400);
                    }
                }
                return;
            }

            if (currentGesture !== 'idle') {
                scheduleNextGesture(1800, 3200);
                return;
            }

            const now = Date.now();
            // Occasional playful burp when cooldown allows (~13% chance)
            if (
                canPlayBurp({ now, lastBurpAt, currentGesture }) &&
                Math.random() < 0.13
            ) {
                lastBurpAt = now;
                gestureLastPlayedAt.burp = now;
                lastAutoGesture = 'burp';
                playGesture('burp');
                return;
            }

            const next = pickWeightedAvatarGesture({
                previousGesture: lastAutoGesture,
                now,
                lastPlayedAt: gestureLastPlayedAt,
            });
            gestureLastPlayedAt[next] = now;
            lastAutoGesture = next;
            playGesture(next);
        }, delay);
    };

    const startSleepyMonitor = () => {
        if (sleepyCheckTimer || prefersReducedMotion) {
            return;
        }
        sleepyCheckTimer = setInterval(() => {
            if (document.hidden || welcomePopActive || hasDragged || isSleepy) {
                return;
            }
            if (shouldEnterSleepy({ lastInteractionAt, now: Date.now(), currentGesture })) {
                currentGesture = 'sleepy';
                avatar.dataset.gesture = 'sleepy';
                setSleepyVisual(true);
                scheduleNextGesture(2800, 5200);
            }
        }, 3000);
    };

    const playDragFearReaction = () => {
        if (prefersReducedMotion || !head) {
            return;
        }
        killAllTimelines();
        snapPartsToIdentity({ includeHead: true });

        const reaction = pickDragReaction(lastDragReaction);
        lastDragReaction = reaction;
        activeDragReaction = reaction;
        currentGesture = reaction;
        avatar.dataset.gesture = reaction;

        const tl = gsap.timeline();
        activeDragTl = tl;

        // Instant startled jolt on drag start
        tl.to(head, { scale: 0.92, y: -2, duration: 0.1, ease: 'power2.out' }, 0);

        if (reaction === 'startled') {
            tweenEyes(tl, { scaleY: 1.22, scaleX: 1.12, y: 0, duration: 0.13, ease: 'back.out(2)' }, 0);
            if (smile) {
                tl.to(smile, { scaleY: 1.35, scaleX: 0.72, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.13, ease: 'power2.out' }, 0);
            }
            tl.to(head, { scale: 0.95, rotation: -5, y: 0, duration: 0.2, ease: 'power3.out' }, 0.11);
        } else if (reaction === 'scared') {
            tweenEyes(tl, { scaleY: 0.86, scaleX: 1.04, y: 0, duration: 0.14, ease: 'power2.out' }, 0);
            if (smile) {
                tl.to(smile, { scaleY: -0.65, scaleX: 0.82, y: 0.4, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.14, ease: 'power2.out' }, 0);
            }
            if (sweatDrop) {
                tl.to(sweatDrop, { opacity: 0.88, y: 0, scale: 0.95, svgOrigin: AVATAR_SVG_ORIGINS.sweat, duration: 0.2 }, 0.06);
            }
            tl.to(head, { x: -1.8, rotation: -5, scale: 0.95, y: 0, duration: 0.095, repeat: -1, yoyo: true, ease: 'sine.inOut' }, 0.11);
        } else if (reaction === 'panic') {
            tweenEyes(tl, { scaleY: 1.26, scaleX: 1.14, y: 0, duration: 0.12, ease: 'back.out(2)' }, 0);
            if (smile) {
                tl.to(smile, { scaleY: 1.45, scaleX: 0.68, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.12, ease: 'power2.out' }, 0);
            }
            if (sweatDrop) {
                tl.fromTo(
                    sweatDrop,
                    { opacity: 0.25, y: -2, scale: 0.85, svgOrigin: AVATAR_SVG_ORIGINS.sweat },
                    { opacity: 1, y: 2, scale: 1.08, svgOrigin: AVATAR_SVG_ORIGINS.sweat, duration: 0.42, repeat: -1, yoyo: true, ease: 'sine.inOut' },
                    0.06,
                );
            }
            tl.to(head, { x: 2.2, y: -1.5, rotation: 4.5, scale: 0.95, duration: 0.07, repeat: -1, yoyo: true, ease: 'sine.inOut' }, 0.11);
        } else if (reaction === 'dizzy') {
            if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
                tl.to(eyesPoseGroup, { rotation: 8, scale: 0.95, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.24, repeat: -1, yoyo: true, ease: 'sine.inOut' }, 0.06);
            }
            if (leftEye) {
                tl.to(leftEye, { scaleY: 0.82, scaleX: 1.06, svgOrigin: AVATAR_SVG_ORIGINS.leftEye, duration: 0.22, repeat: -1, yoyo: true, ease: 'sine.inOut' }, 0.06);
            }
            if (rightEye) {
                tl.to(rightEye, { scaleY: 1.12, scaleX: 0.92, svgOrigin: AVATAR_SVG_ORIGINS.rightEye, duration: 0.22, repeat: -1, yoyo: true, ease: 'sine.inOut' }, 0.06);
            }
            if (smile) {
                tl.to(smile, { scaleX: 0.78, scaleY: 0.85, rotation: -9, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.22, repeat: -1, yoyo: true, ease: 'sine.inOut' }, 0.06);
            }
            tl.to(head, { rotation: 10, scale: 0.96, y: 0, duration: 0.34, repeat: -1, yoyo: true, ease: 'sine.inOut' }, 0.1);
        } else {
            // nervous
            if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
                tl.fromTo(
                    eyesPoseGroup,
                    { x: -1.6, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup },
                    { x: 1.6, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.26, repeat: -1, yoyo: true, ease: 'sine.inOut' },
                    0.08,
                );
            }
            if (smile) {
                tl.to(smile, { scaleX: 0.82, scaleY: 0.7, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.16, ease: 'power2.out' }, 0.04);
            }
            if (sweatDrop) {
                tl.to(sweatDrop, { opacity: 0.75, y: 0, scale: 0.95, svgOrigin: AVATAR_SVG_ORIGINS.sweat, duration: 0.24 }, 0.08);
            }
            tl.to(head, { x: 1.2, rotation: -3, scale: 0.96, y: 0, duration: 0.11, repeat: -1, yoyo: true, ease: 'sine.inOut' }, 0.11);
        }
    };

    const playDragRelief = () => {
        const prevReaction = activeDragReaction;
        activeDragReaction = null;
        killAllTimelines();
        if (prefersReducedMotion || !head || welcomePopActive) {
            resetGestureParts();
            return;
        }
        killExpressionTweens({ includeHead: true, includeEyesTrack: false });

        const reliefTl = gsap.timeline({
            onComplete: () => {
                if (activeReliefTl === reliefTl) {
                    activeReliefTl = null;
                }
                if (!hasDragged) {
                    currentGesture = 'idle';
                    avatar.dataset.gesture = 'idle';
                }
            },
        });
        activeReliefTl = reliefTl;

        if (eyesXTo && eyesYTo) {
            eyesXTo(0);
            eyesYTo(0);
        }
        if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
            reliefTl.to(eyesPoseGroup, { x: 0, y: 0, rotation: 0, scale: 1, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.34, ease: 'power3.out' }, 0);
        }
        tweenEyes(reliefTl, { scaleY: 1, scaleX: 1, x: 0, y: 0, duration: 0.3, ease: 'power3.out' }, 0);
        if (smile) {
            reliefTl
                .to(smile, { scaleX: 1.12, scaleY: 1, rotation: 0, x: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.28, ease: 'back.out(1.6)' }, 0)
                .to(smile, { scaleX: 1, scaleY: 1, rotation: 0, x: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.32, ease: 'power3.out' }, 0.4);
        }
        if (sweatDrop) {
            reliefTl.to(sweatDrop, { opacity: 0, y: 3, scale: 0.85, svgOrigin: AVATAR_SVG_ORIGINS.sweat, duration: 0.3, ease: 'power2.out' }, 0);
        }

        if (prevReaction === 'dizzy') {
            reliefTl
                .to(head, { x: 0, y: 0, rotation: -7, scale: 0.96, duration: 0.16, ease: 'power2.out' }, 0)
                .to(head, { rotation: 4, scale: 1.03, duration: 0.18, ease: 'power2.inOut' }, 0.16)
                .to(head, { rotation: 0, scale: 1, duration: 0.36, ease: 'back.out(1.7)', clearProps: 'transform' }, 0.34);
        } else {
            reliefTl
                .to(head, { x: 0, y: 3, scaleY: 0.94, scaleX: 1.04, rotation: 2, duration: 0.16, ease: 'power2.in' }, 0)
                .to(head, { y: -2, scaleY: 1.03, scaleX: 0.98, rotation: 0, duration: 0.24, ease: 'power3.out' }, 0.16)
                .to(head, { y: 0, scaleY: 1, scaleX: 1, rotation: 0, duration: 0.3, ease: 'power3.out', clearProps: 'transform' }, 0.4);
        }
    };

    const playGesture = (name) => {
        if (prefersReducedMotion || document.hidden) {
            return;
        }
        if (welcomePopActive && name !== 'welcome') {
            return;
        }
        if (!canInterruptGesture(currentGesture, name)) {
            return;
        }

        clearNextGestureTimer();
        killAllTimelines();
        killExpressionTweens({ includeHead: true, includeEyesTrack: false });
        // Restore eye/mouth geometry to clean baseline before launching a non-yawn gesture
        if (name !== 'yawning') {
            initPartOrigins();
        } else {
            if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
                gsap.set(eyesPoseGroup, { svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, x: 0, y: 0, rotation: 0, scale: 1 });
            }
            if (smile) {
                gsap.set(smile, { svgOrigin: AVATAR_SVG_ORIGINS.smile, x: 0, y: 0, rotation: 0, scaleX: 1, scaleY: 1 });
            }
        }

        currentGesture = name;
        avatar.dataset.gesture = name;

        const finishToIdle = (minDelay = null, maxDelay = null) => {
            activeGestureTl = null;
            if (currentGesture === name) {
                currentGesture = 'idle';
                avatar.dataset.gesture = 'idle';
            }
            scheduleNextGesture(minDelay, maxDelay);
        };

        const tl = gsap.timeline({
            onComplete: () => finishToIdle(),
        });
        activeGestureTl = tl;

        if (name === 'blink' || name === 'doubleBlink') {
            if (eyePairs.length === 0) {
                finishToIdle();
                return;
            }
            const isDouble = name === 'doubleBlink' || Math.random() > 0.62;
            tweenEyes(tl, { scaleY: 0.08, scaleX: 1, y: 0, duration: 0.085, ease: 'power2.in' }, 0);
            tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.145, ease: 'power2.out' }, 0.095);
            if (isDouble) {
                tweenEyes(tl, { scaleY: 0.1, scaleX: 1, y: 0, duration: 0.08, ease: 'power2.in' }, 0.36);
                tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.14, ease: 'power2.out' }, 0.45);
            }
        } else if (name === 'lookAround') {
            // Head leads, eyes trail slightly, mid-blink across center, staggered return (eyes -> head -> ears/sparkle)
            if (head) {
                tl.to(head, { rotation: -6.5, x: -1.4, y: -0.8, duration: 0.46, ease: 'power2.inOut' }, 0)
                    .to(head, { rotation: 6.2, x: 1.4, y: -0.5, duration: 0.68, ease: 'power2.inOut' }, 0.88)
                    .to(head, { rotation: -1.2, x: -0.3, y: 0, duration: 0.32, ease: 'sine.inOut' }, 1.88)
                    .to(head, { rotation: 0, x: 0, y: 0, duration: 0.34, ease: 'power3.out', clearProps: 'transform' }, 2.2);
            }
            if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
                tl.to(eyesPoseGroup, { x: -2.4, y: -0.3, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.42, ease: 'power3.out' }, 0.06)
                    .to(eyesPoseGroup, { x: 2.3, y: -0.2, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.58, ease: 'power2.inOut' }, 0.94)
                    .to(eyesPoseGroup, { x: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.38, ease: 'power3.out' }, 1.8);
            }
            if (eyePairs.length > 0) {
                tweenEyes(tl, { scaleY: 0.1, scaleX: 1, y: 0, duration: 0.08, ease: 'power2.in' }, 0.98);
                tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.13, ease: 'power2.out' }, 1.07);
            }
            if (leftEar) {
                tl.to(leftEar, { rotation: -7, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.36, ease: 'sine.inOut' }, 0.1)
                    .to(leftEar, { rotation: 6, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.55, ease: 'sine.inOut' }, 1.0)
                    .to(leftEar, { rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.42, ease: 'power3.out' }, 2.02);
            }
            if (rightEar) {
                tl.to(rightEar, { rotation: -5, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.36, ease: 'sine.inOut' }, 0.12)
                    .to(rightEar, { rotation: 8, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.55, ease: 'sine.inOut' }, 1.02)
                    .to(rightEar, { rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.44, ease: 'power3.out' }, 2.05);
            }
            if (sparkle) {
                tl.to(sparkle, { rotation: -12, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.42, ease: 'sine.inOut' }, 0.14)
                    .to(sparkle, { rotation: 10, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.62, ease: 'sine.inOut' }, 1.04)
                    .to(sparkle, { rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.48, ease: 'power3.out' }, 2.1);
            }
        } else if (name === 'smallNod') {
            // Anticipation lift -> soft double nod with damped bounce -> staggered sparkle settle
            if (head) {
                tl.to(head, { y: -2.6, rotation: 1.5, scaleY: 1.03, scaleX: 0.98, duration: 0.18, ease: 'power2.out' }, 0)
                    .to(head, { y: 3.2, rotation: -2, scaleY: 0.96, scaleX: 1.03, duration: 0.22, ease: 'power2.inOut' }, 0.18)
                    .to(head, { y: -1.4, rotation: 1, scaleY: 1.02, scaleX: 0.99, duration: 0.2, ease: 'power2.out' }, 0.4)
                    .to(head, { y: 2.0, rotation: -1.2, scaleY: 0.98, scaleX: 1.01, duration: 0.2, ease: 'power2.inOut' }, 0.6)
                    .to(head, { y: 0, rotation: 0, scaleY: 1, scaleX: 1, duration: 0.34, ease: 'power3.out', clearProps: 'transform' }, 0.8);
            }
            if (eyePairs.length > 0) {
                tweenEyes(tl, { scaleY: 0.56, scaleX: 1, y: 0, duration: 0.18, ease: 'power2.out' }, 0.52);
                tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.28, ease: 'power3.out' }, 0.82);
            }
            if (smile) {
                tl.to(smile, { scaleX: 1.12, scaleY: 1, y: -0.35, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.22, ease: 'power2.out' }, 0.2)
                    .to(smile, { scaleX: 1, scaleY: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.34, ease: 'power3.out' }, 0.92);
            }
            if (sparkle) {
                tl.to(sparkle, { scale: 1.14, rotation: 14, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.24, ease: 'back.out(1.6)' }, 0.26)
                    .to(sparkle, { scale: 1, rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.4, ease: 'power3.out' }, 0.88);
            }
        } else if (name === 'bodySway') {
            // Relaxed breathing sway with trailing ears & calm soft smile
            if (head) {
                tl.to(head, { x: -2.2, y: -1.4, rotation: -4.2, scaleY: 1.02, scaleX: 0.99, duration: 0.62, ease: 'sine.inOut' }, 0)
                    .to(head, { x: 2.2, y: -1.2, rotation: 4.2, scaleY: 1.01, scaleX: 0.99, duration: 0.82, ease: 'sine.inOut' }, 0.62)
                    .to(head, { x: -0.8, y: 0.5, rotation: -1.2, scaleY: 0.99, scaleX: 1.01, duration: 0.52, ease: 'sine.inOut' }, 1.44)
                    .to(head, { x: 0, y: 0, rotation: 0, scaleY: 1, scaleX: 1, duration: 0.44, ease: 'power3.out', clearProps: 'transform' }, 1.96);
            }
            if (leftEar) {
                tl.to(leftEar, { rotation: -8, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.58, ease: 'sine.inOut' }, 0.1)
                    .to(leftEar, { rotation: 8, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.78, ease: 'sine.inOut' }, 0.72)
                    .to(leftEar, { rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.52, ease: 'power3.out' }, 1.96);
            }
            if (rightEar) {
                tl.to(rightEar, { rotation: -7, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.58, ease: 'sine.inOut' }, 0.14)
                    .to(rightEar, { rotation: 9, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.78, ease: 'sine.inOut' }, 0.76)
                    .to(rightEar, { rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.54, ease: 'power3.out' }, 2.0);
            }
            if (smile) {
                tl.to(smile, { scaleX: 1.1, scaleY: 1, y: -0.25, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.45, ease: 'sine.inOut' }, 0.2)
                    .to(smile, { scaleX: 1, scaleY: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.5, ease: 'power3.out' }, 1.78);
            }
            if (sparkle) {
                tl.to(sparkle, { rotation: -10, scale: 1.08, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.6, ease: 'sine.inOut' }, 0.18)
                    .to(sparkle, { rotation: 10, scale: 1.04, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.74, ease: 'sine.inOut' }, 0.8)
                    .to(sparkle, { rotation: 0, scale: 1, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.5, ease: 'power3.out' }, 2.04);
            }
        } else if (name === 'wave') {
            // Anticipation lean left -> lift right -> decaying pendulum ear wave -> staggered settle
            if (head) {
                tl.to(head, { rotation: -3.2, y: 1.6, scaleY: 0.97, scaleX: 1.02, duration: 0.14, ease: 'power2.in' }, 0)
                    .to(head, { rotation: 7.5, y: -4.2, scaleY: 1.03, scaleX: 0.98, duration: 0.34, ease: 'back.out(1.5)' }, 0.14)
                    .to(head, { rotation: 4.5, y: -2.2, scaleY: 1, scaleX: 1, duration: 0.32, ease: 'sine.inOut' }, 0.62)
                    .to(head, { rotation: 0, y: 0, scaleY: 1, scaleX: 1, duration: 0.48, ease: 'power3.out', clearProps: 'transform' }, 1.02);
            }
            if (rightEar) {
                tl.to(rightEar, { rotation: -24, y: -2.4, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.16, ease: 'power2.out' }, 0.14)
                    .to(rightEar, { rotation: 21, y: -2.6, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.17, ease: 'sine.inOut' })
                    .to(rightEar, { rotation: -16, y: -1.8, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.17, ease: 'sine.inOut' })
                    .to(rightEar, { rotation: 11, y: -1.1, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.18, ease: 'sine.inOut' })
                    .to(rightEar, { rotation: -4, y: -0.3, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.16, ease: 'sine.inOut' })
                    .to(rightEar, { rotation: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.28, ease: 'power3.out' });
            }
            if (eyePairs.length > 0) {
                tweenEyes(tl, { scaleY: 0.42, scaleX: 1, y: 0, duration: 0.18, ease: 'power2.out' }, 0.2);
                tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.28, ease: 'power3.out' }, 0.88);
            }
            if (smile) {
                tl.to(smile, { scaleX: 1.2, scaleY: 1, y: -0.5, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.24, ease: 'back.out(1.6)' }, 0.18)
                    .to(smile, { scaleX: 1, scaleY: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.36, ease: 'power3.out' }, 1.12);
            }
            if (sparkle) {
                tl.to(sparkle, { scale: 1.32, rotation: 24, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.28, ease: 'back.out(1.8)' }, 0.24)
                    .to(sparkle, { scale: 1, rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.44, ease: 'power3.out' }, 1.08);
            }
        } else if (name === 'curious') {
            // Head tilts first -> eyes follow -> ear perks -> thoughtful blink -> staggered return
            if (head) {
                tl.to(head, { rotation: -10.5, y: -3.2, x: -0.8, duration: 0.52, ease: 'power2.out' }, 0)
                    .to(head, { rotation: -8.5, y: -2.4, duration: 0.48, ease: 'sine.inOut' }, 0.72)
                    .to(head, { rotation: 0, y: 0, x: 0, duration: 0.56, ease: 'power3.inOut', clearProps: 'transform' }, 1.52);
            }
            if (eyesPoseGroup && eyesPoseGroup !== eyesGroup) {
                tl.to(eyesPoseGroup, { x: 1.8, y: -1.1, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.42, ease: 'power3.out' }, 0.08)
                    .to(eyesPoseGroup, { x: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.eyesGroup, duration: 0.44, ease: 'power3.out' }, 1.44);
            }
            if (eyePairs.length > 0) {
                tweenEyes(tl, { scaleY: 0.1, scaleX: 1, y: 0, duration: 0.09, ease: 'power2.in' }, 0.92);
                tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.15, ease: 'power2.out' }, 1.04);
            }
            if (leftEar) {
                tl.to(leftEar, { rotation: -15, y: -1.7, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.44, ease: 'back.out(1.4)' }, 0.12)
                    .to(leftEar, { rotation: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.5, ease: 'power3.out' }, 1.58);
            }
            if (sparkle) {
                tl.to(sparkle, { rotation: -18, scale: 1.12, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.46, ease: 'sine.inOut' }, 0.16)
                    .to(sparkle, { rotation: 0, scale: 1, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.52, ease: 'power3.out' }, 1.66);
            }
        } else if (name === 'smileSelf') {
            // Smile leads -> cheeks glow -> eyes curve happy -> lazy sway -> staggered relaxation
            if (smile) {
                tl.to(smile, { scaleX: 1.24, scaleY: 1, y: -0.6, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.28, ease: 'back.out(1.8)' }, 0)
                    .to(smile, { scaleX: 1, scaleY: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.44, ease: 'power3.out' }, 1.32);
            }
            tweenCheeks(tl, { opacity: 1, scale: 1.26, duration: 0.3, ease: 'power2.out' }, 0.08);
            tweenCheeks(tl, { opacity: 0.8, scale: 1, duration: 0.48, ease: 'power3.out' }, 1.24);
            tweenEyes(tl, { scaleY: 0.32, scaleX: 1, y: 0, duration: 0.24, ease: 'power2.out' }, 0.1);
            tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.32, ease: 'power3.out' }, 1.12);
            if (head) {
                tl.to(head, { rotation: 6.2, y: -3.2, scale: 1.035, duration: 0.42, ease: 'power2.out' }, 0.04)
                    .to(head, { rotation: -3.8, y: -2.0, duration: 0.48, ease: 'sine.inOut' }, 0.52)
                    .to(head, { rotation: 0, y: 0, scale: 1, duration: 0.48, ease: 'power3.out', clearProps: 'transform' }, 1.08);
            }
            if (sparkle) {
                tl.to(sparkle, { scale: 1.18, rotation: 16, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.32, ease: 'back.out(1.7)' }, 0.16)
                    .to(sparkle, { scale: 1, rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.46, ease: 'power3.out' }, 1.22);
            }
        } else if (name === 'stretch') {
            // Cute mini-stretch: anticipation squash -> tall stretch + flared ears -> relaxed settle
            if (head) {
                tl.to(head, { y: 3.4, scaleY: 0.91, scaleX: 1.06, duration: 0.24, ease: 'power2.in' }, 0)
                    .to(head, { y: -5.2, scaleY: 1.09, scaleX: 0.93, rotation: 2.5, duration: 0.46, ease: 'power2.out' }, 0.24)
                    .to(head, { y: -4.2, scaleY: 1.06, scaleX: 0.95, rotation: -2, duration: 0.34, ease: 'sine.inOut' }, 0.7)
                    .to(head, { y: 1.2, scaleY: 0.97, scaleX: 1.02, rotation: 0, duration: 0.26, ease: 'power2.inOut' }, 1.04)
                    .to(head, { y: 0, scaleY: 1, scaleX: 1, rotation: 0, duration: 0.34, ease: 'power3.out', clearProps: 'transform' }, 1.3);
            }
            if (leftEar) {
                tl.to(leftEar, { rotation: -20, y: -1.8, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.42, ease: 'power2.out' }, 0.26)
                    .to(leftEar, { rotation: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.44, ease: 'power3.out' }, 1.12);
            }
            if (rightEar) {
                tl.to(rightEar, { rotation: 20, y: -1.8, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.42, ease: 'power2.out' }, 0.26)
                    .to(rightEar, { rotation: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.46, ease: 'power3.out' }, 1.16);
            }
            tweenEyes(tl, { scaleY: 0.22, scaleX: 1, y: 0, duration: 0.26, ease: 'power2.inOut' }, 0.24);
            tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.32, ease: 'power3.out' }, 1.12);
            if (smile) {
                tl.to(smile, { scaleX: 1.15, scaleY: 1.1, y: -0.3, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.32, ease: 'sine.inOut' }, 0.28)
                    .to(smile, { scaleX: 1, scaleY: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.4, ease: 'power3.out' }, 1.24);
            }
        } else if (name === 'playfulSpin') {
            // Anticipation crouch -> joyful hop + sparkle 360 -> cushioned landing -> trailing ear/smile settle
            if (head) {
                tl.to(head, { y: 4, scaleY: 0.9, scaleX: 1.06, duration: 0.16, ease: 'power2.in' }, 0)
                    .to(head, { y: -10.5, scaleY: 1.08, scaleX: 0.94, rotation: -8, duration: 0.26, ease: 'power3.out' }, 0.16)
                    .to(head, { y: -5.5, rotation: 8.5, duration: 0.22, ease: 'sine.inOut' }, 0.42)
                    .to(head, { y: 2, scaleY: 0.95, scaleX: 1.04, rotation: -2.8, duration: 0.18, ease: 'power2.in' }, 0.64)
                    .to(head, { y: 0, scaleY: 1, scaleX: 1, rotation: 0, duration: 0.34, ease: 'back.out(1.7)', clearProps: 'transform' }, 0.82);
            }
            if (sparkle) {
                tl.to(sparkle, { rotation: 360, scale: 1.34, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.76, ease: 'back.out(1.3)' }, 0.16)
                    .to(sparkle, { rotation: 0, scale: 1, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.01 }, 0.96);
            }
            if (leftEar) {
                tl.to(leftEar, { rotation: -14, y: -1.5, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.22, ease: 'power2.out' }, 0.2)
                    .to(leftEar, { rotation: 8, y: 0.5, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.2, ease: 'sine.inOut' }, 0.66)
                    .to(leftEar, { rotation: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.3, ease: 'power3.out' }, 0.88);
            }
            if (rightEar) {
                tl.to(rightEar, { rotation: 14, y: -1.5, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.22, ease: 'power2.out' }, 0.22)
                    .to(rightEar, { rotation: -8, y: 0.5, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.2, ease: 'sine.inOut' }, 0.68)
                    .to(rightEar, { rotation: 0, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.32, ease: 'power3.out' }, 0.9);
            }
            if (smile) {
                tl.to(smile, { scaleX: 1.2, scaleY: 1, y: -0.5, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.24, ease: 'back.out(1.7)' }, 0.16)
                    .to(smile, { scaleX: 1, scaleY: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.36, ease: 'power3.out' }, 0.94);
            }
        } else if (name === 'yawning') {
            // Menguap -> mulut menutup -> stretching kecil -> kedip segar -> kembali idle
            const yawnScale = 0.88 + Math.random() * 0.28;
            const mouthCloseAt = 1.2 * yawnScale;
            const stretchAt = 1.72 * yawnScale;

            if (head) {
                tl.to(head, { rotation: 5.5, y: -4.2, scaleY: 1.07, scaleX: 0.95, duration: 0.6 * yawnScale, ease: 'sine.inOut' }, 0)
                    .to(head, { rotation: -2, y: 2.2, scaleY: 0.96, scaleX: 1.03, duration: 0.42, ease: 'power2.inOut' }, mouthCloseAt)
                    // Little refreshing stretch after yawn
                    .to(head, { rotation: 1.8, y: -4.5, scaleY: 1.08, scaleX: 0.94, duration: 0.38, ease: 'power2.out' }, stretchAt)
                    .to(head, { rotation: 0, y: 0, scaleY: 1, scaleX: 1, duration: 0.42, ease: 'power3.out', clearProps: 'transform' }, stretchAt + 0.42);
            }
            tweenEyes(tl, { scaleY: 0.12, scaleX: 1, y: 0, duration: 0.38, ease: 'power2.inOut' }, 0.08);
            tweenEyes(tl, { scaleY: 0.48, scaleX: 1, y: 0, duration: 0.36, ease: 'sine.inOut' }, mouthCloseAt + 0.1);
            tweenEyes(tl, { scaleY: 0.1, scaleX: 1, y: 0, duration: 0.1, ease: 'power2.in' }, stretchAt + 0.18);
            tweenEyes(tl, { scaleY: 1.06, scaleX: 1, y: 0, duration: 0.22, ease: 'power2.out' }, stretchAt + 0.34);
            tweenEyes(tl, { scaleY: 1, scaleX: 1, y: 0, duration: 0.22, ease: 'power3.out' }, stretchAt + 0.56);
            if (smile) {
                tl.to(smile, { scaleY: 1.95, scaleX: 0.68, y: 0.4, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.46 * yawnScale, ease: 'power2.inOut' }, 0.14)
                    .to(smile, { scaleY: 1, scaleX: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.38, ease: 'power3.out' }, mouthCloseAt);
            }
            if (leftEar) {
                tl.to(leftEar, { rotation: -16, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.34, ease: 'power2.out' }, stretchAt)
                    .to(leftEar, { rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.leftEar, duration: 0.44, ease: 'power3.out' }, stretchAt + 0.38);
            }
            if (rightEar) {
                tl.to(rightEar, { rotation: 16, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.34, ease: 'power2.out' }, stretchAt)
                    .to(rightEar, { rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.rightEar, duration: 0.46, ease: 'power3.out' }, stretchAt + 0.4);
            }
            tl.call(() => {
                isSleepy = false;
                avatar.classList.remove('is-sleepy');
                lastInteractionAt = Date.now();
            }, [], stretchAt + 0.34);
        } else if (name === 'burp') {
            // Sendawa ringan & lucu tanpa suara + mini bubble "urp!" + blush malu menyusul
            if (head) {
                tl.to(head, { y: 3, scaleY: 0.93, scaleX: 1.05, duration: 0.18, ease: 'power2.in' }, 0)
                    .to(head, { y: -5.8, rotation: 4.5, scaleY: 1.06, scaleX: 0.96, duration: 0.22, ease: 'back.out(1.8)' }, 0.18)
                    .to(head, { y: 1.2, rotation: -1.8, scaleY: 0.98, scaleX: 1.02, duration: 0.2, ease: 'sine.inOut' }, 0.44)
                    .to(head, { y: 0, rotation: 0, scaleY: 1, scaleX: 1, duration: 0.42, ease: 'power3.out', clearProps: 'transform' }, 0.72);
            }
            if (smile) {
                tl.to(smile, { scaleY: 1.72, scaleX: 0.78, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.16, ease: 'power2.out' }, 0.18)
                    .to(smile, { scaleY: 1, scaleX: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.3, ease: 'power3.out' }, 0.62);
            }
            tweenCheeks(tl, { opacity: 1, scale: 1.24, duration: 0.26, ease: 'power2.out' }, 0.48);
            tweenCheeks(tl, { opacity: 0.8, scale: 1, duration: 0.46, ease: 'power3.out' }, 1.18);
            if (sparkle) {
                tl.to(sparkle, { scale: 1.18, rotation: -14, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.2, ease: 'power2.out' }, 0.22)
                    .to(sparkle, { scale: 1, rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.42, ease: 'power3.out' }, 0.74);
            }
            tl.call(() => showBurpBubble(), [], 0.24);
        } else if (name === 'happy') {
            if (head) {
                tl.to(head, { y: 2.5, scaleY: 0.94, scaleX: 1.04, duration: 0.1, ease: 'power2.in' }, 0)
                    .to(head, { y: -8.5, scale: 1.09, rotation: -4, duration: 0.24, ease: 'power3.out' }, 0.1)
                    .to(head, { y: 2, scale: 0.96, rotation: 3, duration: 0.2, ease: 'power2.inOut' })
                    .to(head, { y: -2.8, scale: 1.03, rotation: -1.4, duration: 0.18, ease: 'power2.out' })
                    .to(head, { y: 0, scale: 1, rotation: 0, duration: 0.32, ease: 'power3.out', clearProps: 'transform' });
            }
            if (smile) {
                tl.to(smile, { scaleX: 1.22, scaleY: 1, y: -0.6, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.24, ease: 'back.out(1.7)' }, 0.1)
                    .to(smile, { scaleX: 1, scaleY: 1, y: 0, svgOrigin: AVATAR_SVG_ORIGINS.smile, duration: 0.38, ease: 'power3.out' }, 0.78);
            }
            tweenCheeks(tl, { opacity: 1, scale: 1.22, duration: 0.24, ease: 'power2.out' }, 0.14);
            tweenCheeks(tl, { opacity: 0.8, scale: 1, duration: 0.42, ease: 'power3.out' }, 0.82);
            if (sparkle) {
                tl.to(sparkle, { scale: 1.35, rotation: 28, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.26, ease: 'back.out(2)' }, 0.12)
                    .to(sparkle, { scale: 1, rotation: 0, svgOrigin: AVATAR_SVG_ORIGINS.sparkle, duration: 0.42, ease: 'power3.out' }, 0.72);
            }
        } else {
            finishToIdle();
        }
    };

    const onGlobalPointerMove = (event) => {
        if (
            hasDragged ||
            pointerId !== null ||
            welcomePopActive ||
            !cachedVisible ||
            window.__sonexIsScrolling
        ) {
            return;
        }
        const dx = event.clientX - cachedCenterX;
        const dy = event.clientY - cachedCenterY;
        const distSq = dx * dx + dy * dy;

        if (distSq >= EYE_TRACK_RADIUS * EYE_TRACK_RADIUS) {
            if (!lastEyeOutside && eyesXTo && eyesYTo && (currentGesture === 'idle' || currentGesture === 'attention')) {
                eyesXTo(0);
                eyesYTo(0);
                lastEyeOutside = true;
            }
            if (!lastMagnetZero && magnetX && magnetY) {
                magnetX(0);
                magnetY(0);
                lastMagnetZero = true;
            }
            if (currentGesture === 'attention' && !attentionExitTimer) {
                attentionExitTimer = setTimeout(() => {
                    attentionExitTimer = null;
                    if (currentGesture === 'attention') {
                        currentGesture = 'idle';
                        avatar.dataset.gesture = 'idle';
                        scheduleNextGesture(1800, 3600);
                    }
                }, 420);
            }
            return;
        }

        const dist = Math.sqrt(distSq);

        // Wide smooth eye tracking (<= 420px), active during BOTH idle & attention!
        const eyeOffset = computeEyeTrackOffset({ dx, dy, maxRadius: EYE_TRACK_RADIUS });
        if (eyeOffset.active) {
            lastCursorTrackAt = Date.now();
            recordInteraction();
            lastEyeOutside = false;
        }
        const canTrackEyes = currentGesture === 'idle' || currentGesture === 'attention';
        if (eyesXTo && eyesYTo && canTrackEyes) {
            eyesXTo(eyeOffset.x);
            eyesYTo(eyeOffset.y);
        }

        if (dist < MAGNET_RADIUS && dist > 0) {
            if (magnetX && magnetY) {
                const strength = (1 - dist / MAGNET_RADIUS) * MAGNET_MAX_OFFSET;
                magnetX((dx / dist) * strength);
                magnetY((dy / dist) * strength);
                lastMagnetZero = false;
            }

            if (canInterruptGesture(currentGesture, 'attention') && currentGesture !== 'attention') {
                clearNextGestureTimer();
                if (attentionExitTimer) {
                    clearTimeout(attentionExitTimer);
                    attentionExitTimer = null;
                }
                currentGesture = 'attention';
                avatar.dataset.gesture = 'attention';
            }
            if (attentionExitTimer) {
                clearTimeout(attentionExitTimer);
                attentionExitTimer = null;
            }
        } else {
            if (!lastMagnetZero && magnetX && magnetY) {
                magnetX(0);
                magnetY(0);
                lastMagnetZero = true;
            }
            if (currentGesture === 'attention' && !attentionExitTimer) {
                attentionExitTimer = setTimeout(() => {
                    attentionExitTimer = null;
                    if (currentGesture === 'attention') {
                        currentGesture = 'idle';
                        avatar.dataset.gesture = 'idle';
                        scheduleNextGesture(1800, 3600);
                    }
                }, 420);
            }
        }
    };

    const onGlobalPointerLeave = () => {
        if (!lastMagnetZero && magnetX && magnetY) {
            magnetX(0);
            magnetY(0);
            lastMagnetZero = true;
        }
        if (!lastEyeOutside && eyesXTo && eyesYTo) {
            eyesXTo(0);
            eyesYTo(0);
            lastEyeOutside = true;
        }
        if (currentGesture === 'attention') {
            currentGesture = 'idle';
            avatar.dataset.gesture = 'idle';
            scheduleNextGesture(1800, 3600);
        }
    };

    const onSolveDrawerToggle = (event) => {
        recordInteraction();
        const isOpen = Boolean(event?.detail?.open);
        if (isOpen) {
            cachedVisible = false;
            cancelWelcomePopAnim();
            hideGreeting({ immediate: true });
            stopActiveGesture({ reset: true });
            clearNextGestureTimer();
            clearBlinkTimer();
            clearEyeDartTimer();
        } else {
            requestAnimationFrame(refreshAvatarGeometryCache);
            scheduleNaturalBlink();
            scheduleEyeDart();
            playGesture('happy');
        }
    };

    const onVisibilityChange = () => {
        if (document.hidden) {
            clearNextGestureTimer();
            clearBlinkTimer();
            clearEyeDartTimer();
            stopActiveGesture({ reset: true });
        } else if (!welcomePopActive && !hasDragged) {
            lastInteractionAt = Date.now();
            scheduleNaturalBlink();
            scheduleEyeDart();
            scheduleNextGesture(1600, 3200);
        }
    };

    const playClickPop = () => {
        if (!magnet || prefersReducedMotion || welcomePopActive) {
            return;
        }
        recordInteraction();
        playGesture('happy');
        gsap.fromTo(
            magnet,
            { scale: 0.9 },
            {
                scale: 1,
                duration: 0.42,
                ease: 'back.out(2)',
                overwrite: 'auto',
                clearProps: 'transform',
            },
        );
    };

    const resetDragState = () => {
        pointerId = null;
        avatar.classList.remove('is-dragging');
        if (currentGesture === 'dragging' || DRAG_REACTIONS.includes(currentGesture)) {
            currentGesture = 'idle';
            avatar.dataset.gesture = 'idle';
        }
    };

    const onPointerDown = (event) => {
        if (event.button !== 0 && event.pointerType === 'mouse') {
            return;
        }

        recordInteraction();
        const rect = avatar.getBoundingClientRect();
        pointerId = event.pointerId;
        startX = event.clientX;
        startY = event.clientY;
        offsetX = event.clientX - rect.left;
        offsetY = event.clientY - rect.top;
        hasDragged = false;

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
            cancelWelcomePopAnim();
            clearNextGestureTimer();
            clearBlinkTimer();
            clearEyeDartTimer();
            stopActiveGesture({ reset: false });
            avatar.classList.add('is-dragging');
            hideGreeting({ immediate: true });
            hideBurpBubble({ immediate: true });
            if (magnetX && magnetY) {
                magnetX(0);
                magnetY(0);
            }
            playDragFearReaction();
        }

        applyPosition(event.clientX - offsetX, event.clientY - offsetY, { persist: false });
    };

    const finishPointerDrag = (event) => {
        if (pointerId === null || (event && event.pointerId !== undefined && event.pointerId !== pointerId)) {
            return;
        }

        const didDrag = hasDragged;
        if (didDrag) {
            suppressNextClick = true;
            const rect = avatar.getBoundingClientRect();
            applyPosition(rect.left, rect.top, { persist: true });
            announce('Avatar Solve dipindahkan');
            // Clear suppression after the click event loop tick in case browser skips click
            setTimeout(() => {
                suppressNextClick = false;
            }, 80);
        }

        resetDragState();

        if (didDrag) {
            recordInteraction();
            playDragRelief();
            scheduleNaturalBlink();
            scheduleEyeDart();
            scheduleNextGesture(2200, 4000);
        }
    };

    const onClickCapture = (event) => {
        if (suppressNextClick) {
            event.preventDefault();
            event.stopPropagation();
            suppressNextClick = false;
            return;
        }
        cancelWelcomePopAnim();
        hideGreeting({ immediate: true });
        playClickPop();
    };

    const onKeyDown = (event) => {
        if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) {
            return;
        }

        event.preventDefault();
        recordInteraction();
        hideGreeting({ immediate: true });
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
            refreshAvatarGeometryCache();
            return;
        }
        const left = parseFloat(avatar.style.left);
        const top = parseFloat(avatar.style.top);
        if (Number.isFinite(left) && Number.isFinite(top)) {
            applyPosition(left, top, { persist: false });
        } else {
            refreshAvatarGeometryCache();
        }
    };

    avatar.addEventListener('pointerdown', onPointerDown);
    avatar.addEventListener('pointermove', onPointerMove);
    avatar.addEventListener('pointerup', finishPointerDrag);
    avatar.addEventListener('pointercancel', finishPointerDrag);
    avatar.addEventListener('lostpointercapture', finishPointerDrag);
    avatar.addEventListener('click', onClickCapture, true);
    avatar.addEventListener('keydown', onKeyDown);
    window.addEventListener('resize', onResize, { passive: true });
    window.addEventListener('sonex:avatar-prepare-welcome', onAvatarPrepareWelcome);
    window.addEventListener('sonex:avatar-welcome', onAvatarWelcome);
    window.addEventListener('sonex:solve-drawer-after-toggle', onSolveDrawerToggle);
    document.addEventListener('visibilitychange', onVisibilityChange);
    if ((magnetX && magnetY) || (eyesXTo && eyesYTo)) {
        window.addEventListener('pointermove', onGlobalPointerMove, { passive: true });
        document.addEventListener('pointerleave', onGlobalPointerLeave, { passive: true });
    }

    // Start natural blinking, micro eye darts, idle gestures, and sleepy monitor gently after mount
    avatar.dataset.gesture = 'idle';
    scheduleNaturalBlink();
    scheduleEyeDart();
    scheduleNextGesture(800, 1400);
    startSleepyMonitor();

    activeCleanup = () => {
        clearNextGestureTimer();
        clearBlinkTimer();
        clearEyeDartTimer();
        if (sleepyCheckTimer) {
            clearInterval(sleepyCheckTimer);
            sleepyCheckTimer = null;
        }
        if (burpBubbleTimer) {
            clearTimeout(burpBubbleTimer);
            burpBubbleTimer = null;
        }
        if (attentionExitTimer) {
            clearTimeout(attentionExitTimer);
            attentionExitTimer = null;
        }
        stopActiveGesture({ reset: false });
        cancelWelcomePopAnim();
        if (announceTimer) {
            clearTimeout(announceTimer);
            announceTimer = null;
        }
        if (greetingTimer) {
            clearTimeout(greetingTimer);
            greetingTimer = null;
        }
        if (magnet) {
            gsap.killTweensOf(magnet);
        }
        if (greetingBubble) {
            gsap.killTweensOf(greetingBubble);
        }
        if (burpBubble) {
            gsap.killTweensOf(burpBubble);
        }
        killExpressionTweens({ includeHead: true, includeEyesTrack: true });
        avatar.removeEventListener('pointerdown', onPointerDown);
        avatar.removeEventListener('pointermove', onPointerMove);
        avatar.removeEventListener('pointerup', finishPointerDrag);
        avatar.removeEventListener('pointercancel', finishPointerDrag);
        avatar.removeEventListener('lostpointercapture', finishPointerDrag);
        avatar.removeEventListener('click', onClickCapture, true);
        avatar.removeEventListener('keydown', onKeyDown);
        window.removeEventListener('resize', onResize);
        window.removeEventListener('sonex:avatar-prepare-welcome', onAvatarPrepareWelcome);
        window.removeEventListener('sonex:avatar-welcome', onAvatarWelcome);
        window.removeEventListener('sonex:solve-drawer-after-toggle', onSolveDrawerToggle);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        window.removeEventListener('pointermove', onGlobalPointerMove);
        document.removeEventListener('pointerleave', onGlobalPointerLeave);
        delete avatar.dataset.avatarBound;
    };
}

if (typeof document !== 'undefined') {
    let avatarNavTimerId = null;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAiAvatar, { once: true });
    } else {
        initAiAvatar();
    }

    document.addEventListener('livewire:navigating', () => {
        if (avatarNavTimerId !== null && typeof window !== 'undefined') {
            window.clearTimeout(avatarNavTimerId);
            avatarNavTimerId = null;
        }
    });

    document.addEventListener('livewire:navigated', () => {
        // Avatar is already positioned pre-paint via --sonex-avatar-left/top; defer GSAP gesture rebind until after SPA slide settles
        if (avatarNavTimerId !== null && typeof window !== 'undefined') {
            window.clearTimeout(avatarNavTimerId);
        }
        if (typeof window !== 'undefined') {
            avatarNavTimerId = window.setTimeout(() => {
                avatarNavTimerId = null;
                initAiAvatar();
            }, 280);
        } else {
            initAiAvatar();
        }
    });
}
