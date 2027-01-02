import test from 'node:test';
import assert from 'node:assert/strict';

import {
    animateMobilePaneTransition,
    CHAT_MOTION_DURATIONS,
    computeDirectionalSlide,
    computeTabSlideDirection,
    getChatMessageMotionConfig,
    initChatMotion,
} from '../../resources/js/chat-motion.js';

test('computeDirectionalSlide produces consistent forward and backward room slide offsets', () => {
    const forward = computeDirectionalSlide(0, 2, 40);
    assert.equal(forward.enterX, 40);
    assert.ok(forward.exitX < 0);

    const backward = computeDirectionalSlide(3, 1, 40);
    assert.equal(backward.enterX, -40);
    assert.ok(backward.exitX > 0);
});

test('computeTabSlideDirection maps right-panel tabs to directional horizontal motion', () => {
    const forward = computeTabSlideDirection('copilot', 'radar');
    assert.equal(forward.enterX, 30);
    assert.ok(forward.exitX < 0);

    const backward = computeTabSlideDirection('baseline', 'copilot');
    assert.equal(backward.enterX, -30);
    assert.ok(backward.exitX > 0);
});

test('getChatMessageMotionConfig uses real directional x/y/scale motion for sent, received, and invoice messages', () => {
    const sent = getChatMessageMotionConfig('right');
    assert.ok(sent.from.y > 0);
    assert.ok(sent.from.scale < 1);
    assert.equal(sent.to.y, 0);
    assert.equal(sent.to.scale, 1);

    const received = getChatMessageMotionConfig('left');
    assert.ok(received.from.x < 0);
    assert.ok(received.from.scale < 1);
    assert.equal(received.to.x, 0);
    assert.equal(received.to.scale, 1);

    const invoice = getChatMessageMotionConfig('center');
    assert.ok(invoice.from.y > 0);
    assert.ok(invoice.from.scale < 1);

    assert.equal(getChatMessageMotionConfig(''), null);
    assert.ok(CHAT_MOTION_DURATIONS.stagger >= 0.04 && CHAT_MOTION_DURATIONS.stagger <= 0.08);
    assert.ok(CHAT_MOTION_DURATIONS.modal >= 0.65 && CHAT_MOTION_DURATIONS.modal <= 0.8);
    assert.ok(CHAT_MOTION_DURATIONS.roomSwitch >= 0.6 && CHAT_MOTION_DURATIONS.roomSwitch <= 0.8);
    assert.ok(CHAT_MOTION_DURATIONS.mobilePush > 0 && CHAT_MOTION_DURATIONS.mobilePush <= 0.35);
    assert.ok(CHAT_MOTION_DURATIONS.mobilePop > 0 && CHAT_MOTION_DURATIONS.mobilePop <= 0.3);
    assert.equal(animateMobilePaneTransition(null, 'push'), false);
    assert.doesNotThrow(() => initChatMotion());
});
