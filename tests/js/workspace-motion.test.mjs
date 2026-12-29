import assert from 'node:assert/strict';
import test from 'node:test';

import {
    PAGE_EASING_BEZIER,
    PAGE_ENTER_MS,
    PAGE_ENTER_OFFSET_PX,
    PAGE_EXIT_MS,
    PAGE_EXIT_OFFSET_PX,
    PAGE_TRANSITION_MODE,
    PAGE_TRANSITION_MS,
    PAGE_TRANSITION_OPACITY,
    PAGE_TRANSITION_SCALE,
    SIDEBAR_TRANSITION_DIR_KEY,
    SIDEBAR_TRANSITION_KEY,
    WELCOME_ENTER_MS,
    WELCOME_EXIT_MS,
    WELCOME_HOLD_MS,
    WELCOME_STORAGE_KEY,
    buildPageVariants,
    clearSidebarTransitionFlag,
    clearWelcomePlayed,
    computeGhostContinuation,
    computePageTransitionDirection,
    consumeSidebarTransitionFlag,
    extractPathname,
    initWorkspaceMotion,
    isAuthPath,
    markSidebarTransition,
    markWelcomePlayed,
    readSidebarTransitionDir,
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

test('page transition uses simultaneous sync mode (850ms overlap, zero artificial delay) with custom cubic-bezier', () => {
    assert.equal(PAGE_TRANSITION_MODE, 'sync');
    assert.equal(PAGE_TRANSITION_MS, 850);
    assert.equal(PAGE_EXIT_MS, 850);
    assert.equal(PAGE_ENTER_MS, 850);
    assert.equal(PAGE_EXIT_OFFSET_PX, 60);
    assert.equal(PAGE_ENTER_OFFSET_PX, 72);
    assert.equal(PAGE_TRANSITION_OPACITY, 0.72);
    assert.equal(PAGE_TRANSITION_SCALE, 0.985);
    assert.deepEqual(PAGE_EASING_BEZIER, [0.22, 1, 0.36, 1]);

    const fwd = buildPageVariants(1);
    assert.equal(fwd.initial.x, 72);
    assert.equal(fwd.exit.x, -60);
    assert.equal(fwd.animate.x, 0);
    assert.equal(fwd.initial.opacity, 0.72);
    assert.equal(fwd.exit.opacity, 0.72);

    const bwd = buildPageVariants(-1);
    assert.equal(bwd.initial.x, -72);
    assert.equal(bwd.exit.x, 60);

    const cont = computeGhostContinuation(120, 850, -60);
    assert.ok(cont.remainingSec >= 0.28 && cont.remainingSec <= 0.85);
    assert.ok(cont.startX < 0 && cont.startX > -60);
    assert.ok(cont.startOpacity > 0 && cont.startOpacity < 1);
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

test('welcome screen runs 800ms entrance + 2400ms hold + 800ms exit (4000ms total)', () => {
    assert.equal(WELCOME_ENTER_MS, 800);
    assert.equal(WELCOME_HOLD_MS - WELCOME_ENTER_MS, 2400);
    assert.equal(WELCOME_EXIT_MS, 800);
    assert.equal(WELCOME_HOLD_MS + WELCOME_EXIT_MS, 4000);
});

test('initWorkspaceMotion is safe to import and call without DOM', () => {
    assert.doesNotThrow(() => initWorkspaceMotion());
});

test('computePageTransitionDirection derives forward/backward horizontal slide and persists direction', () => {
    const forward = computePageTransitionDirection('/dashboard', '/chat');
    assert.equal(forward.direction, 1);
    assert.equal(forward.exitX, -60);
    assert.equal(forward.enterX, 72);

    const backward = computePageTransitionDirection('/settings/rate-card', '/projects');
    assert.equal(backward.direction, -1);
    assert.equal(backward.exitX, 60);
    assert.equal(backward.enterX, -72);

    const storage = createMemoryStorage();
    markSidebarTransition(storage, 1_700_000_000_000, -1);
    assert.equal(storage.getItem(SIDEBAR_TRANSITION_DIR_KEY), '-1');
    assert.equal(readSidebarTransitionDir(storage), -1);
    clearSidebarTransitionFlag(storage);
    assert.equal(storage.getItem(SIDEBAR_TRANSITION_DIR_KEY), null);
    assert.equal(readSidebarTransitionDir(storage), 1);
});
