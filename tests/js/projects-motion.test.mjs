import assert from 'node:assert/strict';
import test from 'node:test';

import gsap from 'gsap';
import { Flip } from 'gsap/Flip';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import {
    PROJECTS_MEDIA_QUERIES,
    PROJECT_MOTION_CONFIG,
    cleanupProjectsMotion,
    initProjectsMotion,
    prefersReducedMotion,
    refreshProjectsScrollTriggersSafely,
} from '../../resources/js/projects-motion.js';

test('projects-motion registers GSAP plugins, exposes canonical timings, and is safe without DOM', () => {
    assert.ok(gsap.version);
    assert.ok(Flip);
    assert.ok(ScrollTrigger);
    assert.ok(SplitText);
    assert.equal(prefersReducedMotion(), false);
    assert.equal(PROJECT_MOTION_CONFIG.ease, 'power3.out');
    assert.equal(PROJECT_MOTION_CONFIG.spaEntryDelay, 0.02);
    assert.ok(PROJECT_MOTION_CONFIG.maxStaggerRows >= 8 && PROJECT_MOTION_CONFIG.maxStaggerRows <= 16);
    assert.ok(PROJECT_MOTION_CONFIG.panelDuration >= 0.4 && PROJECT_MOTION_CONFIG.panelDuration <= 0.65);
    assert.ok(PROJECT_MOTION_CONFIG.rowStagger >= 0.03 && PROJECT_MOTION_CONFIG.rowStagger <= 0.07);
    assert.ok(PROJECT_MOTION_CONFIG.filterDuration >= 0.35 && PROJECT_MOTION_CONFIG.filterDuration <= 0.55);
    assert.doesNotThrow(() => initProjectsMotion());
    assert.doesNotThrow(() => cleanupProjectsMotion());
    assert.doesNotThrow(() => refreshProjectsScrollTriggersSafely());
});

test('projects-motion uses complementary reduced-motion queries so gsap.matchMedia always runs', () => {
    assert.equal(PROJECTS_MEDIA_QUERIES.reduceMotion, '(prefers-reduced-motion: reduce)');
    assert.equal(PROJECTS_MEDIA_QUERIES.allowMotion, '(prefers-reduced-motion: no-preference)');
});
