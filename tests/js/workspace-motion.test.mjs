import assert from 'node:assert/strict';
import test from 'node:test';

import {
    PAGE_EASE,
    PAGE_EASING_BEZIER,
    PAGE_ENTER_MS,
    PAGE_ENTER_OFFSET_PX,
    PAGE_EXIT_HANDOFF_MS,
    PAGE_EXIT_MS,
    PAGE_EXIT_OFFSET_PX,
    PAGE_TRANSITION_MODE,
    PAGE_TRANSITION_MS,
    PAGE_TRANSITION_OPACITY,
    PAGE_TRANSITION_SCALE,
    ROUTE_SKELETON_DELAY_MS,
    SIDEBAR_TRANSITION_DIR_KEY,
    SIDEBAR_TRANSITION_KEY,
    WELCOME_ENTER_MS,
    WELCOME_EXIT_MS,
    WELCOME_HOLD_MS,
    WELCOME_STORAGE_KEY,
    buildPageVariants,
    captureHtmlRuntimeState,
    clearSidebarTransitionFlag,
    clearWelcomePlayed,
    computePageTransitionDirection,
    consumeSidebarTransitionFlag,
    createTransitionController,
    extractPathname,
    initWorkspaceMotion,
    isAuthPath,
    isSamePageWorkspaceLink,
    markSidebarTransition,
    markWelcomePlayed,
    readSidebarTransitionDir,
    resolveRouteSkeletonVariant,
    restoreHtmlRuntimeState,
    shouldInterceptSidebarLink,
    shouldInterceptWorkspaceLink,
    shouldPlayWelcome,
} from '../../resources/js/workspace-motion.js';

function createMemoryStorage() {
    const map = new Map();
    return {
        getItem: (key) => (map.has(key) ? map.get(key) : null),
        setItem: (key, value) => map.set(key, String(value)),
        removeItem: (key) => map.delete(key),
    };
}

test('extractPathname normalizes full URLs, query strings, and trailing slashes', () => {
    assert.equal(extractPathname('https://sonex.app/login'), '/login');
    assert.equal(extractPathname('https://sonex.app/register/?next=dashboard'), '/register');
    assert.equal(extractPathname('http://localhost:8000/dashboard/'), '/dashboard');
    assert.equal(extractPathname(''), '');
    assert.equal(extractPathname('   '), '');
});

test('isAuthPath only matches login and register routes', () => {
    assert.equal(isAuthPath('/login'), true);
    assert.equal(isAuthPath('/login/'), true);
    assert.equal(isAuthPath('/register'), true);
    assert.equal(isAuthPath('/dashboard'), false);
    assert.equal(isAuthPath('/projects'), false);
    assert.equal(isAuthPath(''), false);
});

test('shouldPlayWelcome plays once when arriving from login or register', () => {
    const storage = createMemoryStorage();

    assert.equal(
        shouldPlayWelcome({ referrer: 'https://sonex.app/login', storage }),
        true,
    );
    assert.equal(
        shouldPlayWelcome({ referrer: 'https://sonex.app/register?plan=free', storage }),
        true,
    );

    markWelcomePlayed(storage);
    assert.equal(storage.getItem(WELCOME_STORAGE_KEY), '1');

    assert.equal(
        shouldPlayWelcome({ referrer: 'https://sonex.app/login', storage }),
        false,
    );

    clearWelcomePlayed(storage);
    assert.equal(
        shouldPlayWelcome({ referrer: 'https://sonex.app/login', storage }),
        true,
    );
});

test('shouldPlayWelcome skips internal navigation and direct page reloads', () => {
    const storage = createMemoryStorage();

    assert.equal(
        shouldPlayWelcome({ referrer: 'https://sonex.app/dashboard', storage }),
        false,
    );
    assert.equal(
        shouldPlayWelcome({ referrer: 'https://sonex.app/projects', storage }),
        false,
    );
    assert.equal(
        shouldPlayWelcome({ referrer: '', storage }),
        false,
    );
});

test('page transition uses clean single-movement GSAP directional slide (800ms total, zero overlap/scale)', () => {
    assert.equal(PAGE_TRANSITION_MODE, 'gsap-clean-directional');
    assert.equal(PAGE_TRANSITION_MS, 800);
    assert.equal(PAGE_EXIT_MS, 350);
    assert.equal(PAGE_EXIT_HANDOFF_MS, 250);
    assert.equal(PAGE_ENTER_MS, 550);
    assert.equal(PAGE_EXIT_HANDOFF_MS + PAGE_ENTER_MS, 800);
    assert.equal(PAGE_EASE, 'power3.inOut');
    assert.equal(PAGE_EXIT_OFFSET_PX, 56);
    assert.equal(PAGE_ENTER_OFFSET_PX, 56);
    assert.equal(PAGE_TRANSITION_OPACITY, 0);
    assert.equal(PAGE_TRANSITION_SCALE, 1);
    assert.deepEqual(PAGE_EASING_BEZIER, [0.22, 1, 0.36, 1]);

    const fwd = buildPageVariants(1);
    assert.equal(fwd.initial.x, 56);
    assert.equal(fwd.initial.y, 0);
    assert.equal(fwd.exit.x, -56);
    assert.equal(fwd.animate.x, 0);
    assert.equal(fwd.initial.scale, 1);
    assert.equal(fwd.exit.scale, 1);

    const bwd = buildPageVariants(-1);
    assert.equal(bwd.initial.x, -56);
    assert.equal(bwd.exit.x, 56);
});

test('WorkspaceTransitionController enforces strict Idle -> Exit -> Enter -> Idle lifecycle and supersedes stale runs', () => {
    const ctrl = createTransitionController();
    let killedFirst = false;
    let killedSecond = false;

    assert.equal(ctrl.getState(), 'idle');
    assert.equal(ctrl.isTransitioning(), false);

    // First navigation begins Exit
    const run1 = ctrl.beginExit({ direction: 1, exitX: -56, enterX: 56 });
    ctrl.setTimeline({ kill: () => { killedFirst = true; } });
    assert.equal(ctrl.getState(), 'exiting');
    assert.equal(ctrl.isTransitioning(), true);

    // Rapid second click supersedes first exit immediately (kills timeline, never queues)
    const run2 = ctrl.beginExit({ direction: -1, exitX: 56, enterX: -56 });
    ctrl.setTimeline({ kill: () => { killedSecond = true; } });
    assert.equal(killedFirst, true);
    assert.ok(run2 > run1);
    assert.equal(ctrl.getPendingMeta().direction, -1);

    // Enter consumes pending meta and kills outgoing exit timeline
    const enter = ctrl.beginEnter();
    assert.equal(killedSecond, true);
    assert.equal(ctrl.getState(), 'entering');
    assert.equal(enter.meta.direction, -1);
    assert.equal(ctrl.getPendingMeta(), null);

    // Stale run completion is rejected
    assert.equal(ctrl.complete(run1), false);
    assert.equal(ctrl.getState(), 'entering');

    // Current run completion returns cleanly to idle
    assert.equal(ctrl.complete(enter.runId), true);
    assert.equal(ctrl.getState(), 'idle');
    assert.equal(ctrl.isTransitioning(), false);
});

test('consumeSidebarTransitionFlag consumes fresh flags once and rejects stale flags', () => {
    const storage = createMemoryStorage();
    const baseNow = 1_700_000_000_000;

    markSidebarTransition(storage, baseNow);
    assert.equal(storage.getItem(SIDEBAR_TRANSITION_KEY), String(baseNow));
    assert.equal(consumeSidebarTransitionFlag(storage, baseNow + 1200), true);
    assert.equal(storage.getItem(SIDEBAR_TRANSITION_KEY), null);
    assert.equal(consumeSidebarTransitionFlag(storage, baseNow + 1300), false);

    markSidebarTransition(storage, baseNow);
    assert.equal(consumeSidebarTransitionFlag(storage, baseNow + 15000), false);

    markSidebarTransition(storage, baseNow);
    clearSidebarTransitionFlag(storage);
    assert.equal(consumeSidebarTransitionFlag(storage, baseNow + 100), false);
});

test('shouldInterceptSidebarLink only intercepts normal same-origin navigation to another page', () => {
    const currentUrl = 'https://sonex.app/dashboard';

    assert.equal(shouldInterceptSidebarLink({ href: '/projects', currentUrl }), true);
    assert.equal(shouldInterceptSidebarLink({ href: 'https://sonex.app/approvals', currentUrl }), true);
    assert.equal(shouldInterceptSidebarLink({ href: '/dashboard', currentUrl }), false);
    assert.equal(shouldInterceptSidebarLink({ href: '/projects', currentUrl, metaKey: true }), false);
    assert.equal(shouldInterceptSidebarLink({ href: '/projects', currentUrl, ctrlKey: true }), false);
    assert.equal(shouldInterceptSidebarLink({ href: '/projects', currentUrl, shiftKey: true }), false);
    assert.equal(shouldInterceptSidebarLink({ href: '/projects', currentUrl, altKey: true }), false);
    assert.equal(shouldInterceptSidebarLink({ href: '/projects', currentUrl, button: 1 }), false);
    assert.equal(shouldInterceptSidebarLink({ href: '/projects', currentUrl, target: '_blank' }), false);
    assert.equal(shouldInterceptSidebarLink({ href: '/projects', currentUrl, hasDownload: true }), false);
    assert.equal(shouldInterceptSidebarLink({ href: 'https://example.com/other', currentUrl }), false);
    assert.equal(shouldInterceptSidebarLink({ href: '#section', currentUrl }), false);
    assert.equal(shouldInterceptSidebarLink({ href: 'mailto:hi@sonex.app', currentUrl }), false);
});

test('shouldInterceptWorkspaceLink excludes auth, logout, portal, PDF downloads, and Livewire actions', () => {
    const currentUrl = 'https://sonex.app/dashboard';

    assert.equal(shouldInterceptWorkspaceLink({ href: '/projects/12', currentUrl }), true);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/projects/12/radar', currentUrl }), true);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/login', currentUrl }), false);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/register', currentUrl }), false);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/logout', currentUrl }), false);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/c/abc-token', currentUrl }), false);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/projects/12/invoices/4/pdf', currentUrl }), false);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/files/brief.pdf', currentUrl }), false);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/projects/12', currentUrl, hasLivewireAction: true }), false);
    assert.equal(shouldInterceptWorkspaceLink({ href: '/projects/12', currentUrl, noTransition: true }), false);
});

test('isSamePageWorkspaceLink detects active-route clicks so navbar does not full-reload the app', () => {
    assert.equal(
        isSamePageWorkspaceLink({ href: '/dashboard', currentUrl: 'http://localhost:8000/dashboard' }),
        true,
    );
    assert.equal(
        isSamePageWorkspaceLink({ href: 'http://localhost:8000/dashboard/', currentUrl: 'http://localhost:8000/dashboard' }),
        true,
    );
    assert.equal(
        isSamePageWorkspaceLink({ href: '/projects', currentUrl: 'http://localhost:8000/dashboard' }),
        false,
    );
    assert.equal(
        isSamePageWorkspaceLink({ href: '/approvals?tab=history', currentUrl: 'http://localhost:8000/approvals' }),
        false,
    );
    assert.equal(
        isSamePageWorkspaceLink({ href: '/dashboard', currentUrl: 'http://localhost:8000/dashboard', ctrlKey: true }),
        false,
    );
    assert.equal(
        isSamePageWorkspaceLink({ href: '/dashboard', currentUrl: 'http://localhost:8000/dashboard', target: '_blank' }),
        false,
    );
    assert.equal(
        isSamePageWorkspaceLink({ href: '/dashboard', currentUrl: 'http://localhost:8000/dashboard', hasLivewireAction: true }),
        false,
    );
});

test('captureHtmlRuntimeState and restoreHtmlRuntimeState survive Livewire replaceHtmlAttributes swap without 3D/sidebar/cloak blink', () => {
    const classSet = new Set(['h-full', 'sonex-js', 'lenis', 'lenis-smooth']);
    const props = new Map([
        ['--sonex-chat-right-width', '34%'],
        ['--sonex-avatar-left', '920px'],
        ['--sonex-avatar-top', '640px'],
    ]);
    const docEl = {
        classList: {
            contains: (c) => classSet.has(c),
            add: (c) => classSet.add(c),
        },
        dataset: {
            threeBg: 'active',
            sidebarExpanded: '1',
            solveSidebarCollapsed: '1',
            avatarHasPos: '1',
            dashboardReady: 'true',
            projectsReady: 'true',
        },
        style: {
            getPropertyValue: (k) => props.get(k) || '',
            setProperty: (k, v) => props.set(k, v),
        },
    };

    const snapshot = captureHtmlRuntimeState(docEl);

    // Simulate Livewire 4 replaceHtmlAttributes(newHtml) wiping all runtime classes, dataset, and style
    classSet.clear();
    classSet.add('h-full');
    docEl.dataset = {};
    props.clear();

    restoreHtmlRuntimeState(docEl, snapshot, {
        enterX: 56,
        sidebarPillPending: true,
        applyEnterCloak: true,
    });

    assert.equal(classSet.has('sonex-js'), true);
    assert.equal(classSet.has('lenis'), true);
    assert.equal(classSet.has('lenis-smooth'), true);
    assert.equal(docEl.dataset.threeBg, 'active');
    assert.equal(docEl.dataset.sidebarExpanded, '1');
    assert.equal(docEl.dataset.solveSidebarCollapsed, '1');
    assert.equal(docEl.dataset.avatarHasPos, '1');
    assert.equal(docEl.dataset.sidebarTransition, 'in');
    assert.equal(docEl.dataset.sidebarPillPending, '1');
    assert.equal(docEl.dataset.dashboardReady, undefined);
    assert.equal(docEl.dataset.projectsReady, undefined);
    assert.equal(props.get('--sonex-page-enter-x'), '56px');
    assert.equal(props.get('--sonex-chat-right-width'), '34%');
    assert.equal(props.get('--sonex-avatar-left'), '920px');
    assert.equal(props.get('--sonex-avatar-top'), '640px');
});

test('welcome screen runs 800ms entrance + 2400ms hold + 800ms exit (4000ms total)', () => {
    assert.equal(WELCOME_ENTER_MS, 800);
    assert.equal(WELCOME_HOLD_MS - WELCOME_ENTER_MS, 2400);
    assert.equal(WELCOME_EXIT_MS, 800);
    assert.equal(WELCOME_HOLD_MS + WELCOME_EXIT_MS, 4000);
});

test('initWorkspaceMotion is safe to import and call without DOM', () => {
    assert.doesNotThrow(() => initWorkspaceMotion());
});

test('computePageTransitionDirection derives deterministic horizontal direction matching sidebar order', () => {
    const forward = computePageTransitionDirection('/dashboard', '/chat');
    assert.equal(forward.direction, 1);
    assert.equal(forward.exitX, -56);
    assert.equal(forward.enterX, 56);

    const downToApprovals = computePageTransitionDirection('/assistant', '/approvals');
    assert.equal(downToApprovals.direction, 1);
    assert.equal(downToApprovals.exitX, -56);
    assert.equal(downToApprovals.enterX, 56);

    const backward = computePageTransitionDirection('/settings/rate-card', '/projects');
    assert.equal(backward.direction, -1);
    assert.equal(backward.exitX, 56);
    assert.equal(backward.enterX, -56);

    const sameContext = computePageTransitionDirection('/projects', '/projects/42');
    assert.equal(sameContext.direction, 1);
    assert.equal(sameContext.exitX, -36);
    assert.equal(sameContext.enterX, 36);

    const storage = createMemoryStorage();
    markSidebarTransition(storage, 1_700_000_000_000, -1);
    assert.equal(storage.getItem(SIDEBAR_TRANSITION_DIR_KEY), '-1');
    assert.equal(readSidebarTransitionDir(storage), -1);
    clearSidebarTransitionFlag(storage);
    assert.equal(storage.getItem(SIDEBAR_TRANSITION_DIR_KEY), null);
    assert.equal(readSidebarTransitionDir(storage), 1);
});

test('smart delayed route skeleton maps workspace URLs to matching layout variants and enforces delay threshold', () => {
    assert.ok(ROUTE_SKELETON_DELAY_MS >= 180 && ROUTE_SKELETON_DELAY_MS <= 300);

    assert.equal(resolveRouteSkeletonVariant('/dashboard'), 'dashboard');
    assert.equal(resolveRouteSkeletonVariant('/'), 'dashboard');
    assert.equal(resolveRouteSkeletonVariant('http://localhost:8000/dashboard/?filter=active'), 'dashboard');

    assert.equal(resolveRouteSkeletonVariant('/projects'), 'projects');
    assert.equal(resolveRouteSkeletonVariant('http://localhost:8000/projects/'), 'projects');

    assert.equal(resolveRouteSkeletonVariant('/chat'), 'chat');
    assert.equal(resolveRouteSkeletonVariant('/chat/12?tab=solve'), 'chat');

    assert.equal(resolveRouteSkeletonVariant('/assistant'), 'assistant');
    assert.equal(resolveRouteSkeletonVariant('/assistant/sessions'), 'assistant');

    assert.equal(resolveRouteSkeletonVariant('/approvals'), 'approvals');
    assert.equal(resolveRouteSkeletonVariant('/approvals?tab=history'), 'approvals');

    assert.equal(resolveRouteSkeletonVariant('/projects/intake'), 'generic');
    assert.equal(resolveRouteSkeletonVariant('/projects/12'), 'generic');
    assert.equal(resolveRouteSkeletonVariant('/projects/12/radar'), 'generic');
    assert.equal(resolveRouteSkeletonVariant('/settings/rate-card'), 'generic');
});
