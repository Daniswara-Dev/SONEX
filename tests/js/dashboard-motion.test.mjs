import test from 'node:test';
import assert from 'node:assert/strict';

import gsap from 'gsap';
import { Flip } from 'gsap/Flip';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import { initDashboardMotion, prefersReducedMotion } from '../../resources/js/dashboard-motion.js';
import { initSidebarMotion } from '../../resources/js/sidebar-motion.js';

test('dashboard-motion and sidebar-motion register GSAP plugins and expose safe non-DOM helpers', () => {
    assert.ok(gsap.version);
    assert.ok(ScrollTrigger);
    assert.ok(Flip);
    assert.ok(SplitText);
    assert.equal(prefersReducedMotion(), false);
    assert.doesNotThrow(() => initDashboardMotion());
    assert.doesNotThrow(() => initSidebarMotion());
});
