import assert from 'node:assert/strict';
import test from 'node:test';

import {
    AOS_CONFIG,
    CARD_SCROLL_CONFIG,
    LENIS_CONFIG,
    cleanupScrollExperienceForNavigation,
    hasVisibleDialog,
    initAosWorkspace,
    initLenisSingleton,
    initScrollExperience,
    initScrollTriggerCardGroups,
    shouldPreventLenisScroll,
} from '../../resources/js/scroll-experience.js';

test('LENIS_CONFIG matches smooth wheel momentum baseline and valid easing curve', () => {
    assert.equal(LENIS_CONFIG.smoothWheel, true);
    assert.equal(LENIS_CONFIG.duration, 1.1);
    assert.equal(LENIS_CONFIG.syncTouch, false);
    assert.equal(LENIS_CONFIG.allowNestedScroll, true);
    assert.equal(typeof LENIS_CONFIG.easing, 'function');
    assert.ok(LENIS_CONFIG.easing(0) < 0.01);
    assert.ok(LENIS_CONFIG.easing(0.5) > 0.9 && LENIS_CONFIG.easing(0.5) < 1);
    assert.equal(LENIS_CONFIG.easing(1), 1);
});

test('AOS_CONFIG uses 600ms Fade Up ease-out-cubic once without mirroring', () => {
    assert.equal(AOS_CONFIG.duration, 600);
    assert.equal(AOS_CONFIG.easing, 'ease-out-cubic');
    assert.equal(AOS_CONFIG.once, true);
    assert.equal(AOS_CONFIG.offset, 80);
    assert.equal(AOS_CONFIG.mirror, false);
});

test('CARD_SCROLL_CONFIG defines staggered GSAP ScrollTrigger card motion (120ms stagger, top 82%, once)', () => {
    assert.equal(CARD_SCROLL_CONFIG.y, 35);
    assert.equal(CARD_SCROLL_CONFIG.scale, 0.97);
    assert.equal(CARD_SCROLL_CONFIG.opacity, 0);
    assert.equal(CARD_SCROLL_CONFIG.duration, 0.75);
    assert.equal(CARD_SCROLL_CONFIG.stagger, 0.12);
    assert.equal(CARD_SCROLL_CONFIG.ease, 'power3.out');
    assert.equal(CARD_SCROLL_CONFIG.start, 'top 82%');
    assert.equal(CARD_SCROLL_CONFIG.once, true);
});

test('shouldPreventLenisScroll protects internal scroll containers, modals, drawers, textareas, and AI avatar', () => {
    const makeNode = (matchedSelectors = []) => ({
        nodeType: 1,
        closest: (selectorStr) => {
            const parts = selectorStr.split(',').map((s) => s.trim());
            return matchedSelectors.some((sel) => parts.includes(sel)) ? {} : null;
        },
        parentElement: null,
    });

    assert.equal(shouldPreventLenisScroll(makeNode(['[data-lenis-prevent]'])), true);
    assert.equal(shouldPreventLenisScroll(makeNode(['[role="dialog"]'])), true);
    assert.equal(shouldPreventLenisScroll(makeNode(['.sonex-solve-panel'])), true);
    assert.equal(shouldPreventLenisScroll(makeNode(['.sonex-ai-avatar'])), true);
    assert.equal(shouldPreventLenisScroll(makeNode(['textarea'])), true);
    assert.equal(
        shouldPreventLenisScroll({
            nodeType: 1,
            closest: () => ({ tagName: 'SELECT', multiple: false, size: 0 }),
            parentElement: null,
        }),
        false,
    );
    assert.equal(
        shouldPreventLenisScroll({
            nodeType: 1,
            closest: () => ({ tagName: 'SELECT', multiple: true, size: 4 }),
            parentElement: null,
        }),
        true,
    );
    assert.equal(shouldPreventLenisScroll(makeNode([])), false);
    assert.equal(shouldPreventLenisScroll(null), false);
});

test('hasVisibleDialog ignores hidden Alpine x-show dialogs so Asisten AI and Chat stay scrollable', () => {
    const makeDialog = ({ display = '', hidden = false, ariaHidden = null } = {}) => ({
        style: { display },
        hasAttribute: (attr) => attr === 'hidden' && hidden,
        getAttribute: (attr) => (attr === 'aria-hidden' ? ariaHidden : null),
    });

    assert.equal(hasVisibleDialog({ querySelectorAll: () => [] }), false);
    assert.equal(hasVisibleDialog({ querySelectorAll: () => [makeDialog({ display: 'none' })] }), false);
    assert.equal(hasVisibleDialog({ querySelectorAll: () => [makeDialog({ hidden: true })] }), false);
    assert.equal(hasVisibleDialog({ querySelectorAll: () => [makeDialog({ ariaHidden: 'true' })] }), false);
    assert.equal(hasVisibleDialog({ querySelectorAll: () => [makeDialog({ display: 'block' })] }), true);
});

test('scroll-experience lifecycle helpers are safe to import and call without DOM', () => {
    assert.doesNotThrow(() => initLenisSingleton());
    assert.doesNotThrow(() => initAosWorkspace());
    assert.doesNotThrow(() => initScrollTriggerCardGroups(null));
    assert.doesNotThrow(() => initScrollExperience());
    assert.doesNotThrow(() => cleanupScrollExperienceForNavigation());
});
