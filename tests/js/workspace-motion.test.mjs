import test from 'node:test';
import assert from 'node:assert/strict';

import {
    WELCOME_PENDING_KEY,
    WELCOME_DONE_KEY,
    PAGE_TRANSITION_KEY,
    consumeWelcomeFlag,
    consumePageTransitionFlag,
    shouldAnimateLinkNavigation,
    initWorkspaceMotion,
} from '../../resources/js/workspace-motion.js';

function createMemoryStorage(initial = {}) {
    const map = new Map(Object.entries(initial));
    return {
        getItem: (key) => (map.has(key) ? map.get(key) : null),
        setItem: (key, value) => map.set(key, String(value)),
        removeItem: (key) => map.delete(key),
    };
}

test('consumeWelcomeFlag fires once after login and never replays on subsequent page loads', () => {
    const storage = createMemoryStorage({ [WELCOME_PENDING_KEY]: '1' });

    assert.equal(
        consumeWelcomeFlag({
            storage,
            referrer: 'http://localhost:8000/login',
            origin: 'http://localhost:8000',
        }),
        true,
    );
    assert.equal(storage.getItem(WELCOME_PENDING_KEY), null);
    assert.equal(storage.getItem(WELCOME_DONE_KEY), '1');

    // Second call (e.g. switching page or refreshing) must not replay welcome
    assert.equal(
        consumeWelcomeFlag({
            storage,
            referrer: 'http://localhost:8000/login',
            origin: 'http://localhost:8000',
        }),
        false,
    );
});

test('consumeWelcomeFlag detects same-origin login referrer fallback when storage was empty', () => {
    const storage = createMemoryStorage();

    assert.equal(
        consumeWelcomeFlag({
            storage,
            referrer: 'http://localhost:8000/register',
            origin: 'http://localhost:8000',
        }),
        true,
    );
    assert.equal(
        consumeWelcomeFlag({
            storage,
            referrer: 'http://localhost:8000/dashboard',
            origin: 'http://localhost:8000',
        }),
        false,
    );
});

test('consumePageTransitionFlag reads and clears pending page transition state', () => {
    const storage = createMemoryStorage({ [PAGE_TRANSITION_KEY]: '1' });

    assert.equal(consumePageTransitionFlag({ storage }), true);
    assert.equal(consumePageTransitionFlag({ storage }), false);
});

test('shouldAnimateLinkNavigation only animates genuine same-origin workspace page navigations', () => {
    const currentLocation = { href: 'http://localhost:8000/dashboard' };
    const normalClick = {
        defaultPrevented: false,
        button: 0,
        metaKey: false,
        ctrlKey: false,
        shiftKey: false,
        altKey: false,
    };

    const makeAnchor = ({ href, target = '', download = false, noTransition = false, inDialog = false }) => ({
        href,
        target,
        getAttribute: (name) => (name === 'href' ? href : null),
        hasAttribute: (name) =>
            (name === 'download' && download) || (name === 'data-no-transition' && noTransition),
        closest: (selector) => (selector === '[role="dialog"]' && inDialog ? {} : null),
    });

    assert.equal(
        shouldAnimateLinkNavigation(
            makeAnchor({ href: 'http://localhost:8000/projects' }),
            normalClick,
            currentLocation,
        ),
        true,
    );
    assert.equal(
        shouldAnimateLinkNavigation(
            makeAnchor({ href: 'http://localhost:8000/dashboard' }),
            normalClick,
            currentLocation,
        ),
        false,
    );
    assert.equal(
        shouldAnimateLinkNavigation(
            makeAnchor({ href: 'http://localhost:8000/invoices/12/download' }),
            normalClick,
            currentLocation,
        ),
        false,
    );
    assert.equal(
        shouldAnimateLinkNavigation(
            makeAnchor({ href: 'https://example.com/projects' }),
            normalClick,
            currentLocation,
        ),
        false,
    );
    assert.equal(
        shouldAnimateLinkNavigation(
            makeAnchor({ href: 'http://localhost:8000/projects', target: '_blank' }),
            normalClick,
            currentLocation,
        ),
        false,
    );
    assert.equal(
        shouldAnimateLinkNavigation(
            makeAnchor({ href: 'http://localhost:8000/projects' }),
            { ...normalClick, ctrlKey: true },
            currentLocation,
        ),
        false,
    );
    assert.doesNotThrow(() => initWorkspaceMotion());
});
