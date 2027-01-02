import assert from 'node:assert/strict';
import test from 'node:test';

import {
    MOTION_DURATIONS,
    MOTION_EASE,
    MOTION_EASE_GSAP,
    MOTION_EASE_INOUT,
    MOTION_EASE_POP,
    MOTION_SPRING_BUTTON,
    MOTION_SPRING_CARD,
    MOTION_SPRING_SMOOTH,
    computeCountUpValue,
    cleanupMotionSystem,
    formatStatCounterValue,
    initMotionSystem,
    parseStatCounterText,
    runStatCountUps,
} from '../../resources/js/motion-system.js';

test('motion-system exports canonical GSAP easings, presets, and durations', () => {
    assert.deepEqual(MOTION_EASE, [0.22, 1, 0.36, 1]);
    assert.equal(MOTION_EASE_GSAP, 'power3.out');
    assert.equal(MOTION_EASE_INOUT, 'power3.inOut');
    assert.equal(MOTION_EASE_POP, 'back.out(1.3)');
    assert.equal(MOTION_SPRING_SMOOTH.type, 'gsap');
    assert.equal(MOTION_SPRING_BUTTON.type, 'gsap');
    assert.equal(MOTION_SPRING_CARD.type, 'gsap');
    assert.equal(MOTION_DURATIONS.workspaceTransition, 0.8);
    assert.equal(MOTION_DURATIONS.pageExit, 0.35);
    assert.equal(MOTION_DURATIONS.pageEnter, 0.55);
    assert.ok(MOTION_DURATIONS.modal >= 0.65 && MOTION_DURATIONS.modal <= 0.8);
    assert.ok(MOTION_DURATIONS.drawer >= 0.7 && MOTION_DURATIONS.drawer <= 0.85);
    assert.ok(MOTION_DURATIONS.dropdown >= 0.4 && MOTION_DURATIONS.dropdown <= 0.6);
    assert.ok(MOTION_DURATIONS.tab >= 0.5 && MOTION_DURATIONS.tab <= 0.7);
    assert.ok(MOTION_DURATIONS.scrollReveal >= 0.6 && MOTION_DURATIONS.scrollReveal <= 0.8);
    assert.ok(MOTION_DURATIONS.button >= 0.2 && MOTION_DURATIONS.button <= 0.3);
    assert.ok(MOTION_DURATIONS.icon >= 0.25 && MOTION_DURATIONS.icon <= 0.4);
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
    assert.equal(parseStatCounterText('1 risiko tinggi · 3 perangkat klien'), null);
    assert.equal(parseStatCounterText('Awal Rp6.000.000 · Add-on 0%'), null);
});

test('runStatCountUps restores exact original financial value if cleanup interrupts animation mid-flight', () => {
    const kpiEl = {
        textContent: 'Rp6.000.000',
        children: [],
        closest: () => null,
        hasAttribute: () => false,
        getAttribute: () => null,
    };
    const scope = {
        querySelectorAll: () => [kpiEl],
    };

    runStatCountUps(scope);
    assert.equal(kpiEl.textContent, 'Rp0');

    // Simulating cleanup (e.g. rapid navigation or re-init) mid-animation must never freeze partial value
    cleanupMotionSystem();
    assert.equal(kpiEl.textContent, 'Rp6.000.000');
});

test('initMotionSystem is safe to import and invoke in non-DOM environments', () => {
    assert.doesNotThrow(() => initMotionSystem());
});
