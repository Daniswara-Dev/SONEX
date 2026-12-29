import assert from 'node:assert/strict';
import test from 'node:test';

import {
    MOTION_DURATIONS,
    MOTION_EASE,
    MOTION_SPRING_BUTTON,
    MOTION_SPRING_CARD,
    MOTION_SPRING_SMOOTH,
    computeCountUpValue,
    formatStatCounterValue,
    initMotionSystem,
    parseStatCounterText,
} from '../../resources/js/motion-system.js';

test('motion-system exports canonical Framer Motion easing, springs, and durations', () => {
    assert.deepEqual(MOTION_EASE, [0.22, 1, 0.36, 1]);
    assert.equal(MOTION_SPRING_SMOOTH.type, 'spring');
    assert.equal(MOTION_SPRING_SMOOTH.stiffness, 130);
    assert.equal(MOTION_SPRING_SMOOTH.damping, 24);
    assert.equal(MOTION_SPRING_BUTTON.type, 'spring');
    assert.equal(MOTION_SPRING_CARD.type, 'spring');
    assert.equal(MOTION_DURATIONS.pageExit, 0.85);
    assert.equal(MOTION_DURATIONS.pageEnter, 0.85);
    assert.ok(MOTION_DURATIONS.modal >= 0.7 && MOTION_DURATIONS.modal <= 0.85);
    assert.ok(MOTION_DURATIONS.stagger >= 0.05 && MOTION_DURATIONS.stagger <= 0.08);
});

test('parseStatCounterText and formatStatCounterValue preserve real Rupiah and integer metrics without altering ratios/percents', () => {
    const rupiah = parseStatCounterText('Rp 24.500.000');
    assert.ok(rupiah);
    assert.equal(rupiah.value, 24500000);
    assert.equal(rupiah.isRupiah, true);
    assert.equal(formatStatCounterValue(rupiah, 0), 'Rp 0');
    assert.equal(formatStatCounterValue(rupiah, 12250000), 'Rp 12.250.000');
    assert.equal(formatStatCounterValue(rupiah, rupiah.value), 'Rp 24.500.000');

    const count = parseStatCounterText('12');
    assert.ok(count);
    assert.equal(count.value, 12);
    assert.equal(count.isRupiah, false);
    assert.equal(formatStatCounterValue(count, computeCountUpValue(12, 0.5)), '6');

    assert.equal(parseStatCounterText('0'), null);
    assert.equal(parseStatCounterText('45%'), null);
    assert.equal(parseStatCounterText('12/20'), null);
    assert.equal(parseStatCounterText('14:30'), null);
});

test('initMotionSystem is safe to import and invoke in non-DOM environments', () => {
    assert.doesNotThrow(() => initMotionSystem());
});
