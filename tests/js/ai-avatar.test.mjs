import test from 'node:test';
import assert from 'node:assert/strict';

import {
    AUTO_GESTURES,
    AVATAR_SVG_ORIGINS,
    AVATAR_WELCOME_EASING,
    AVATAR_WELCOME_POP_MS,
    AVATAR_WELCOME_RETURN_MS,
    BLINK_INTERVAL_RANGE_MS,
    BURP_COOLDOWN_MS,
    DEFAULT_AVATAR_GREETING_BODY,
    DRAG_REACTIONS,
    DRAG_THRESHOLD,
    EYE_DART_INTERVAL_RANGE_MS,
    EYE_TRACK_RADIUS,
    GESTURE_COOLDOWNS_MS,
    GREETING_DURATION_MS,
    IDLE_GESTURE_INTERVAL_RANGE_MS,
    IDLE_GESTURE_POOL,
    SLEEPY_IDLE_MS,
    canInterruptGesture,
    canPlayBurp,
    clampAvatarPosition,
    computeBlinkIntervalMs,
    computeCenterPopTransform,
    computeEyeDartIntervalMs,
    computeEyeTrackOffset,
    computeIdleGestureDelayMs,
    formatAvatarWelcomeGreeting,
    initAiAvatar,
    pickDragReaction,
    pickNextAvatarGesture,
    pickWeightedAvatarGesture,
    shouldEnterSleepy,
    shouldTreatAsDrag,
} from '../../resources/js/ai-avatar.js';

test('clampAvatarPosition keeps floating AI avatar inside viewport bounds', () => {
    const clampedTopLeft = clampAvatarPosition({
        left: -50,
        top: -20,
        width: 68,
        height: 68,
        viewportWidth: 1280,
        viewportHeight: 720,
        margin: 12,
    });
    assert.deepEqual(clampedTopLeft, { left: 12, top: 12 });

    const clampedBottomRight = clampAvatarPosition({
        left: 2000,
        top: 1500,
        width: 68,
        height: 68,
        viewportWidth: 1280,
        viewportHeight: 720,
        margin: 12,
    });
    assert.deepEqual(clampedBottomRight, { left: 1200, top: 640 });

    const inside = clampAvatarPosition({
        left: 420,
        top: 310,
        width: 68,
        height: 68,
        viewportWidth: 1280,
        viewportHeight: 720,
        margin: 12,
    });
    assert.deepEqual(inside, { left: 420, top: 310 });

    // Enlarged default desktop (88x88) and mobile (78x78) avatar clamp bounds
    const enlargedDesktop = clampAvatarPosition({
        left: 2000,
        top: 1500,
        viewportWidth: 1280,
        viewportHeight: 720,
        margin: 12,
    });
    assert.deepEqual(enlargedDesktop, { left: 1180, top: 620 });

    const enlargedMobile = clampAvatarPosition({
        left: 500,
        top: 900,
        width: 78,
        height: 78,
        viewportWidth: 390,
        viewportHeight: 844,
        margin: 12,
    });
    assert.deepEqual(enlargedMobile, { left: 300, top: 754 });
});

test('shouldTreatAsDrag distinguishes intentional drag from click', () => {
    assert.equal(shouldTreatAsDrag(0, 0), false);
    assert.equal(shouldTreatAsDrag(2, 3), false);
    assert.equal(shouldTreatAsDrag(DRAG_THRESHOLD, 0), true);
    assert.equal(shouldTreatAsDrag(5, 5), true);
    assert.doesNotThrow(() => initAiAvatar());
});

test('formatAvatarWelcomeGreeting builds personal greeting dynamically with safe fallback', () => {
    assert.deepEqual(formatAvatarWelcomeGreeting('Adrian Pratama'), {
        title: 'Hallo, Adrian!',
        body: DEFAULT_AVATAR_GREETING_BODY,
    });
    assert.deepEqual(formatAvatarWelcomeGreeting('  Siti  '), {
        title: 'Hallo, Siti!',
        body: DEFAULT_AVATAR_GREETING_BODY,
    });
    assert.deepEqual(formatAvatarWelcomeGreeting(''), {
        title: 'Hallo!',
        body: DEFAULT_AVATAR_GREETING_BODY,
    });
    assert.equal(AVATAR_WELCOME_POP_MS, 1300);
    assert.equal(AVATAR_WELCOME_RETURN_MS, 1050);
    assert.equal(AVATAR_WELCOME_EASING, 'cubic-bezier(0.22, 1, 0.36, 1)');
    assert.ok(GREETING_DURATION_MS >= 2000 && GREETING_DURATION_MS <= 3000);
});

test('computeCenterPopTransform moves avatar from any corner to viewport center with responsive scale', () => {
    const desktop = computeCenterPopTransform({
        rectLeft: 1188,
        rectTop: 628,
        rectWidth: 68,
        rectHeight: 68,
        viewportWidth: 1280,
        viewportHeight: 720,
    });
    assert.equal(desktop.deltaX, -582);
    assert.equal(desktop.deltaY, -284);
    assert.equal(desktop.scale, 2.4);

    const mobile = computeCenterPopTransform({
        rectLeft: 294,
        rectTop: 660,
        rectWidth: 60,
        rectHeight: 60,
        viewportWidth: 370,
        viewportHeight: 740,
    });
    assert.equal(mobile.deltaX, -139);
    assert.equal(mobile.deltaY, -302);
    assert.equal(mobile.scale, 2.0);
});

test('computeEyeTrackOffset tracks cursor within wide distance and resets outside range', () => {
    assert.equal(EYE_TRACK_RADIUS, 420);

    const left = computeEyeTrackOffset({ dx: -200, dy: 0 });
    assert.equal(left.active, true);
    assert.ok(left.x < 0);
    assert.equal(left.y, 0);

    const upRight = computeEyeTrackOffset({ dx: 180, dy: -120 });
    assert.equal(upRight.active, true);
    assert.ok(upRight.x > 0);
    assert.ok(upRight.y < 0);

    const far = computeEyeTrackOffset({ dx: 500, dy: 0 });
    assert.deepEqual(far, { x: 0, y: 0, active: false });
});

test('gesture controller includes self-play gestures, avoids repeats, and enforces priority', () => {
    assert.ok(AUTO_GESTURES.includes('doubleBlink'));
    assert.ok(AUTO_GESTURES.includes('smileSelf'));
    assert.ok(AUTO_GESTURES.includes('playfulSpin'));

    for (const prev of AUTO_GESTURES) {
        for (const r of [0, 0.35, 0.72, 0.99]) {
            const next = pickNextAvatarGesture(prev, r);
            assert.notEqual(next, prev);
            assert.ok(AUTO_GESTURES.includes(next));
        }
    }

    assert.equal(canInterruptGesture('idle', 'blink'), true);
    assert.equal(canInterruptGesture('blink', 'wave'), true);
    assert.equal(canInterruptGesture('sleepy', 'yawning'), true);
    assert.equal(canInterruptGesture('yawning', 'startled'), true);
    assert.equal(canInterruptGesture('panic', 'burp'), false);
    assert.equal(canInterruptGesture('dragging', 'playfulSpin'), false);
    assert.equal(canInterruptGesture('welcome', 'attention'), false);
    assert.equal(canInterruptGesture('attention', 'happy'), true);
    assert.equal(canInterruptGesture('happy', 'dragging'), true);
});

test('drag fear reactions vary without consecutive duplicates, burp respects cooldown, and sleepy waits for idle', () => {
    assert.deepEqual(DRAG_REACTIONS, ['startled', 'scared', 'panic', 'dizzy', 'nervous']);
    for (const prev of DRAG_REACTIONS) {
        const next = pickDragReaction(prev, 0.42);
        assert.notEqual(next, prev);
        assert.ok(DRAG_REACTIONS.includes(next));
    }

    const now = 100_000;
    assert.equal(canPlayBurp({ now, lastBurpAt: now - 5_000, currentGesture: 'idle' }), false);
    assert.equal(canPlayBurp({ now, lastBurpAt: now - BURP_COOLDOWN_MS, currentGesture: 'idle' }), true);
    assert.equal(canPlayBurp({ now, lastBurpAt: 0, currentGesture: 'panic' }), false);

    assert.equal(shouldEnterSleepy({ lastInteractionAt: now - 5_000, now, currentGesture: 'idle' }), false);
    assert.equal(shouldEnterSleepy({ lastInteractionAt: now - SLEEPY_IDLE_MS, now, currentGesture: 'idle' }), true);
    assert.equal(shouldEnterSleepy({ lastInteractionAt: now - SLEEPY_IDLE_MS, now, currentGesture: 'scared' }), false);
});

test('AVATAR_SVG_ORIGINS uses exact numeric viewBox 0 0 80 80 coordinates matching avatar geometry', () => {
    assert.deepEqual(AVATAR_SVG_ORIGINS, {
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
    });

    for (const [part, origin] of Object.entries(AVATAR_SVG_ORIGINS)) {
        assert.match(origin, /^\d+(\.\d+)? \d+(\.\d+)?$/, `${part} must use numeric svgOrigin`);
        const [x, y] = origin.split(' ').map(Number);
        assert.ok(x >= 0 && x <= 80 && y >= 0 && y <= 80, `${part} origin must stay inside viewBox 0..80`);
    }

    // Face features must stay inside the visor rect (x: 19..61, y: 29.5..56.5)
    for (const part of ['leftEye', 'rightEye', 'eyesGroup', 'smile', 'leftCheek', 'rightCheek']) {
        const [x, y] = AVATAR_SVG_ORIGINS[part].split(' ').map(Number);
        assert.ok(x >= 19 && x <= 61 && y >= 29.5 && y <= 56.5, `${part} origin must stay inside visor`);
    }
});

test('blink, eye-dart, and idle gesture intervals match active target frequencies and honor per-gesture cooldowns', () => {
    assert.deepEqual(BLINK_INTERVAL_RANGE_MS, { min: 2000, max: 5000 });
    assert.deepEqual(EYE_DART_INTERVAL_RANGE_MS, { min: 3000, max: 7000 });
    assert.deepEqual(IDLE_GESTURE_INTERVAL_RANGE_MS, { min: 2200, max: 4600 });

    const blinkMin = computeBlinkIntervalMs({ isSleepy: false, randomValue: 0 });
    const blinkMax = computeBlinkIntervalMs({ isSleepy: false, randomValue: 0.999 });
    assert.ok(blinkMin >= 2000 && blinkMax <= 5000);

    const dartMin = computeEyeDartIntervalMs(0);
    const dartMax = computeEyeDartIntervalMs(0.999);
    assert.ok(dartMin >= 3000 && dartMax <= 7000);

    const idleMin = computeIdleGestureDelayMs(0);
    const idleMax = computeIdleGestureDelayMs(0.999);
    assert.ok(idleMin >= 2200 && idleMax <= 4600);

    assert.ok(IDLE_GESTURE_POOL.includes('smallNod'));
    assert.ok(IDLE_GESTURE_POOL.includes('bodySway'));
    assert.ok(IDLE_GESTURE_POOL.includes('stretch'));

    const now = 100_000;
    const recentCooldowns = {
        lookAround: now - 1000,
        smallNod: now - 1000,
        bodySway: now - 1000,
        curious: now - 1000,
        wave: now - 1000,
        smileSelf: now - 1000,
        stretch: now - 1000,
        playfulSpin: now - GESTURE_COOLDOWNS_MS.playfulSpin - 50,
    };
    const picked = pickWeightedAvatarGesture({
        previousGesture: 'lookAround',
        now,
        lastPlayedAt: recentCooldowns,
        randomValue: 0.4,
    });
    assert.equal(picked, 'playfulSpin');

    const fallback = pickWeightedAvatarGesture({
        previousGesture: 'wave',
        now,
        lastPlayedAt: Object.fromEntries(IDLE_GESTURE_POOL.map((name) => [name, now - 500])),
        randomValue: 0.25,
    });
    assert.notEqual(fallback, 'wave');
    assert.ok(IDLE_GESTURE_POOL.includes(fallback));
});
