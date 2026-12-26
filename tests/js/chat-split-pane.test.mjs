import test from 'node:test';
import assert from 'node:assert/strict';

import {
    clampChatRightWidth,
    computeChatRightBounds,
    createChatSplitPaneController,
    DEFAULT_RIGHT_RATIO,
    HANDLE_WIDTH_PX,
    KEYBOARD_STEP_PX,
    MIN_CHAT_PX,
    MIN_RIGHT_PX,
    PROJECTS_GAP_PX,
    STORAGE_KEY,
} from '../../resources/js/chat-split-pane.js';

function makeGlobalTarget(innerWidth = 1440) {
    const listeners = new Map();

    return {
        innerWidth,
        addEventListener(type, fn) {
            if (!listeners.has(type)) {
                listeners.set(type, new Set());
            }
            listeners.get(type).add(fn);
        },
        removeEventListener(type, fn) {
            listeners.get(type)?.delete(fn);
        },
        emit(type, event) {
            for (const fn of listeners.get(type) ?? []) {
                fn(event);
            }
        },
        listenerCount(type) {
            return listeners.get(type)?.size ?? 0;
        },
    };
}

function makeMemoryStorage() {
    const map = new Map();
    return {
        getItem: (k) => (map.has(k) ? map.get(k) : null),
        setItem: (k, v) => map.set(k, String(v)),
    };
}

test('computeChatRightBounds guarantees Chat E2EE keeps >= MIN_CHAT_PX and right panel stays >= MIN_RIGHT_PX', () => {
    const containerWidth = 1400;
    const projectsWidth = 320;
    const bounds = computeChatRightBounds(containerWidth, projectsWidth);

    assert.equal(bounds.minRight, MIN_RIGHT_PX);
    assert.ok(bounds.maxRight <= containerWidth - (projectsWidth + PROJECTS_GAP_PX) - HANDLE_WIDTH_PX - MIN_CHAT_PX);

    // Clamping extreme narrow and extreme wide drag attempts
    const narrow = clampChatRightWidth(120, containerWidth, projectsWidth);
    assert.equal(narrow.widthPx, MIN_RIGHT_PX);

    const wide = clampChatRightWidth(1100, containerWidth, projectsWidth);
    assert.equal(wide.widthPx, Math.round(bounds.maxRight));
    assert.ok(containerWidth - (projectsWidth + PROJECTS_GAP_PX) - HANDLE_WIDTH_PX - wide.widthPx >= MIN_CHAT_PX);
});

test('dragging divider updates direct grid width smoothly, persists ratio, collapses cleanly, and resets', () => {
    const globalTarget = makeGlobalTarget();
    const storage = makeMemoryStorage();
    const controller = createChatSplitPaneController({ globalTarget, storage });

    const containerWidth = 1440;
    const projectsWidth = 330;
    controller.$refs = {
        chatGrid: { getBoundingClientRect: () => ({ width: containerWidth }) },
        projectsCol: { getBoundingClientRect: () => ({ width: projectsWidth }) },
    };

    controller.init();
    const initialPx = controller.rightWidthPx;
    assert.equal(initialPx, Math.round(containerWidth * DEFAULT_RIGHT_RATIO));

    // Drag divider right by 90px -> shrinks right panel by 90px so chat widens
    controller.startResize({ pointerType: 'mouse', button: 0, pointerId: 1, clientX: 900, preventDefault() {} });
    assert.equal(controller.isResizing, true);
    assert.equal(globalTarget.listenerCount('pointermove'), 1);

    globalTarget.emit('pointermove', { pointerId: 1, clientX: 990, preventDefault() {} });
    assert.equal(controller.rightWidthPx, initialPx - 90);

    // Drag far right -> clamps at MIN_RIGHT_PX
    globalTarget.emit('pointermove', { pointerId: 1, clientX: 2000, preventDefault() {} });
    assert.equal(controller.rightWidthPx, MIN_RIGHT_PX);

    // Drag far left -> clamps at maxRight
    const { maxRight } = computeChatRightBounds(containerWidth, projectsWidth);
    globalTarget.emit('pointermove', { pointerId: 1, clientX: -200, preventDefault() {} });
    assert.equal(controller.rightWidthPx, Math.round(maxRight));

    globalTarget.emit('pointerup', { pointerId: 1 });
    assert.equal(controller.isResizing, false);
    assert.equal(globalTarget.listenerCount('pointermove'), 0);
    assert.ok(storage.getItem(STORAGE_KEY) !== null);

    // Collapse clears gridStyle override so CSS closed grid fills 100%
    controller.closeRightPanel();
    assert.equal(controller.rightPanelOpen, false);
    assert.equal(controller.gridStyle, '');

    // Reopen restores previous user width
    controller.openRightPanel();
    assert.equal(controller.rightPanelOpen, true);
    assert.equal(controller.rightWidthPx, Math.round(maxRight));

    // Double-click reset restores default ratio
    controller.resetWidth();
    assert.equal(controller.rightWidthPx, initialPx);
});

test('touch drag and keyboard arrows work on 1366px laptop (grid < 1280px) and disable below xl viewport', () => {
    const globalTarget = makeGlobalTarget(1366);
    const storage = makeMemoryStorage();
    const controller = createChatSplitPaneController({ globalTarget, storage });

    // On 1366px laptop minus 272px sidebar & padding, chat grid is ~1030px (< 1280px)
    let containerWidth = 1030;
    controller.$refs = {
        chatGrid: { getBoundingClientRect: () => ({ width: containerWidth }) },
        projectsCol: { getBoundingClientRect: () => ({ width: 240 }) },
    };

    controller.init();
    const startPx = controller.rightWidthPx;
    assert.ok(startPx >= MIN_RIGHT_PX);

    controller.startResize({ pointerType: 'touch', button: 0, pointerId: 5, clientX: 800, preventDefault() {} });
    globalTarget.emit('pointermove', { pointerId: 5, clientX: 760, preventDefault() {} });
    globalTarget.emit('pointerup', { pointerId: 5 });
    assert.equal(controller.rightWidthPx, startPx + 40);

    controller.onKeyDown({ key: 'ArrowRight', preventDefault() {} });
    assert.equal(controller.rightWidthPx, startPx + 40 - KEYBOARD_STEP_PX);

    // Below xl viewport (< 1280px), rightWidthPx clears so vertical stack is untouched
    globalTarget.innerWidth = 1024;
    containerWidth = 700;
    controller.syncLayout();
    assert.equal(controller.rightWidthPx, null);
});
