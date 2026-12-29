import test from 'node:test';
import assert from 'node:assert/strict';

import {
    clampAvatarPosition,
    shouldTreatAsDrag,
    computeProximityOffset,
    DRAG_THRESHOLD,
    initAiAvatar,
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
});

test('shouldTreatAsDrag distinguishes intentional drag from click', () => {
    assert.equal(shouldTreatAsDrag(0, 0), false);
    assert.equal(shouldTreatAsDrag(2, 3), false);
    assert.equal(shouldTreatAsDrag(DRAG_THRESHOLD, 0), true);
    assert.equal(shouldTreatAsDrag(5, 5), true);
    assert.doesNotThrow(() => initAiAvatar());
});

test('computeProximityOffset responds gently when pointer approaches and resets outside radius', () => {
    const far = computeProximityOffset({
        pointerX: 100,
        pointerY: 100,
        centerX: 500,
        centerY: 500,
        radius: 150,
    });
    assert.deepEqual(far, { x: 0, y: 0, rotation: 0, active: false });

    const nearRight = computeProximityOffset({
        pointerX: 575,
        pointerY: 500,
        centerX: 500,
        centerY: 500,
        radius: 150,
        maxShift: 4,
        maxRotation: 4,
    });
    assert.equal(nearRight.active, true);
    assert.equal(nearRight.x, 2);
    assert.equal(nearRight.y, 0);
    assert.equal(nearRight.rotation, 2);
});
