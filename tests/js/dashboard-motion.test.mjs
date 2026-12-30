import test from 'node:test';
import assert from 'node:assert/strict';

import gsap from 'gsap';
import { Flip } from 'gsap/Flip';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import {
    initDashboardMotion,
    prefersReducedMotion,
    refreshScrollTriggersSafely,
} from '../../resources/js/dashboard-motion.js';
import {
    SIDEBAR_MEDIA_QUERIES,
    SIDEBAR_PILL_DURATION_MS,
    SIDEBAR_PILL_STORAGE_KEY,
    SIDEBAR_STORAGE_KEY,
    SOLVE_DRAWER_MEDIA_QUERIES,
    computePillContinuity,
    initSidebarMotion,
    initSolveDrawerMotion,
    readPersistedSidebarExpanded,
} from '../../resources/js/sidebar-motion.js';

test('dashboard-motion and sidebar-motion register GSAP plugins and expose safe non-DOM helpers', () => {
    assert.ok(gsap.version);
    assert.ok(ScrollTrigger);
    assert.ok(Flip);
    assert.ok(SplitText);
    assert.equal(prefersReducedMotion(), false);
    assert.doesNotThrow(() => initDashboardMotion());
    assert.doesNotThrow(() => initSidebarMotion());
    assert.doesNotThrow(() => initSolveDrawerMotion());
    assert.doesNotThrow(() => refreshScrollTriggersSafely());
});

test('readPersistedSidebarExpanded keeps expanded or collapsed state before Alpine hydrates', () => {
    const createStorage = (val) => ({
        getItem: (key) => (key === SIDEBAR_STORAGE_KEY ? val : null),
    });

    // Expanded persisted in localStorage even when aside dataset is still undefined
    assert.equal(
        readPersistedSidebarExpanded({
            storage: createStorage('1'),
            docExpanded: undefined,
            asideExpanded: undefined,
        }),
        true,
    );

    // Collapsed persisted in localStorage even when aside dataset is still undefined
    assert.equal(
        readPersistedSidebarExpanded({
            storage: createStorage('0'),
            docExpanded: undefined,
            asideExpanded: undefined,
        }),
        false,
    );

    // Falls back to html dataset when localStorage is unavailable
    assert.equal(
        readPersistedSidebarExpanded({
            storage: null,
            docExpanded: '1',
            asideExpanded: undefined,
        }),
        true,
    );
    assert.equal(
        readPersistedSidebarExpanded({
            storage: null,
            docExpanded: '0',
            asideExpanded: 'true',
        }),
        false,
    );

    // Falls back to aside dataset only when neither storage nor html dataset is present
    assert.equal(
        readPersistedSidebarExpanded({
            storage: null,
            docExpanded: undefined,
            asideExpanded: 'true',
        }),
        true,
    );
    assert.equal(
        readPersistedSidebarExpanded({
            storage: null,
            docExpanded: undefined,
            asideExpanded: undefined,
        }),
        false,
    );
});

test('sidebar and Solve drawer gsap.matchMedia queries include complementary viewport ranges so callbacks always run on narrow windows', () => {
    assert.equal(SIDEBAR_MEDIA_QUERIES.isDesktop, '(min-width: 1024px)');
    assert.equal(SIDEBAR_MEDIA_QUERIES.isMobile, '(max-width: 1023.98px)');
    assert.equal(SOLVE_DRAWER_MEDIA_QUERIES.isXl, '(min-width: 1280px)');
    assert.equal(SOLVE_DRAWER_MEDIA_QUERIES.isCompact, '(max-width: 1279.98px)');
});

test('computePillContinuity smoothly resumes sliding sidebar active pill across page navigation without teleporting', () => {
    assert.equal(SIDEBAR_PILL_STORAGE_KEY, 'sonex_sidebar_pill_move');
    assert.ok(SIDEBAR_PILL_DURATION_MS >= 300 && SIDEBAR_PILL_DURATION_MS <= 500);

    // Mid-flight navigation after 120ms: starts partially between fromY and toY, finishes cleanly
    const down = computePillContinuity({ fromY: 16, toY: 116, startedAt: 1000, now: 1120 });
    assert.ok(down);
    assert.ok(down.startY > 16 && down.startY < 116);
    assert.ok(down.remainingSec >= 0.22 && down.remainingSec <= 0.38);
    assert.equal(down.direction, 1);

    // Upward navigation
    const up = computePillContinuity({ fromY: 220, toY: 16, startedAt: 2000, now: 2100 });
    assert.ok(up);
    assert.ok(up.startY < 220 && up.startY > 16);
    assert.equal(up.direction, -1);

    // Stale or zero-distance navigation returns null
    assert.equal(computePillContinuity({ fromY: 16, toY: 116, startedAt: 1000, now: 4000 }), null);
    assert.equal(computePillContinuity({ fromY: 16, toY: 17, startedAt: 1000, now: 1050 }), null);
});
