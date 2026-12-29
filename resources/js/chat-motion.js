import { animate, stagger } from 'motion';

export const CHAT_EASE_SMOOTH = [0.22, 1, 0.36, 1];
export const CHAT_SPRING_SMOOTH = { type: 'spring', stiffness: 170, damping: 22, mass: 0.95 };
export const CHAT_SPRING_SNAP = { type: 'spring', stiffness: 230, damping: 20, mass: 0.85 };

export const CHAT_MOTION_DURATIONS = {
    modal: 0.68,
    panel: 0.72,
    drawer: 0.7,
    dropdown: 0.5,
    roomSwitch: 0.68,
    tabSwitch: 0.58,
    message: 0.52,
    stagger: 0.055,
    button: 0.28,
};

const TAB_ORDER = {
    copilot: 0,
    radar: 1,
    baseline: 2,
};

function prefersReducedMotion() {
    return (
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

function clearInlineStyles(el, props = ['transform', 'opacity']) {
    if (!el || !el.style) {
        return;
    }
    props.forEach((p) => el.style.removeProperty(p));
}

/**
 * Computes consistent horizontal slide offsets when switching between
 * ordered items (tabs or conversations).
 */
export function computeDirectionalSlide(prevIndex = 0, nextIndex = 0, distance = 34) {
    const safePrev = Number(prevIndex);
    const safeNext = Number(nextIndex);
    const safeDist = Math.max(12, Math.min(80, Number(distance) || 34));

    if (!Number.isFinite(safePrev) || !Number.isFinite(safeNext) || safeNext === safePrev) {
        return { enterX: safeDist, exitX: -Math.round(safeDist * 0.72) };
    }

    const forward = safeNext > safePrev;
    return {
        enterX: forward ? safeDist : -safeDist,
        exitX: forward ? -Math.round(safeDist * 0.72) : Math.round(safeDist * 0.72),
    };
}

export function computeTabSlideDirection(prevTab = 'copilot', nextTab = 'copilot') {
    const prevIdx = TAB_ORDER[prevTab] ?? 0;
    const nextIdx = TAB_ORDER[nextTab] ?? 0;
    return computeDirectionalSlide(prevIdx, nextIdx, 30);
}

export function getChatMessageMotionConfig(dir = '') {
    if (dir === 'right') {
        return {
            from: { opacity: 0, y: 24, scale: 0.95 },
            to: {
                opacity: 1,
                y: 0,
                scale: 1,
                duration: 0.52,
                ease: CHAT_EASE_SMOOTH,
            },
        };
    }

    if (dir === 'left') {
        return {
            from: { opacity: 0, x: -24, y: 6, scale: 0.96 },
            to: {
                opacity: 1,
                x: 0,
                y: 0,
                scale: 1,
                duration: 0.54,
                ease: CHAT_EASE_SMOOTH,
            },
        };
    }

    if (dir === 'center') {
        return {
            from: { opacity: 0, y: 22, scale: 0.93 },
            to: {
                opacity: 1,
                y: 0,
                scale: 1,
                duration: 0.62,
                ease: CHAT_EASE_SMOOTH,
            },
        };
    }

    return null;
}

export function animateChatMessageNode(node) {
    if (!node || !node.dataset || node.dataset.sonexMsgAnimated === '1') {
        return false;
    }
    const config = getChatMessageMotionConfig(node.dataset.chatMsgDir);
    if (!config) {
        return false;
    }
    node.dataset.sonexMsgAnimated = '1';

    if (prefersReducedMotion()) {
        return true;
    }

    const keyframes = {
        opacity: [config.from.opacity, config.to.opacity],
        scale: [config.from.scale, config.to.scale],
    };
    if (typeof config.from.x === 'number') {
        keyframes.x = [config.from.x, config.to.x ?? 0];
    }
    if (typeof config.from.y === 'number') {
        keyframes.y = [config.from.y, config.to.y ?? 0];
    }

    animate(node, keyframes, {
        duration: config.to.duration,
        ease: config.to.ease,
    }).finished?.finally?.(() => clearInlineStyles(node));
    return true;
}

export function animateStaggerItems(
    items,
    {
        fromY = 12,
        fromX = 0,
        fromScale = 0.97,
        staggerStep = CHAT_MOTION_DURATIONS.stagger,
        duration = 0.44,
        delay = 0.04,
        maxItems = 12,
    } = {},
) {
    if (prefersReducedMotion() || !items) {
        return;
    }
    const list = Array.from(items).slice(0, maxItems);
    if (list.length === 0) {
        return;
    }

    animate(
        list,
        {
            opacity: [0, 1],
            x: [fromX, 0],
            y: [fromY, 0],
            scale: [fromScale, 1],
        },
        {
            duration,
            delay: stagger(staggerStep, { startDelay: delay }),
            ease: CHAT_EASE_SMOOTH,
        },
    ).finished?.finally?.(() => list.forEach((el) => clearInlineStyles(el)));
}

let lastRoomId = null;
let lastRoomIndex = 0;
let lastRoomSlide = { enterX: 38, exitX: -28 };
let lastTabKey = 'copilot';
let activeRoomAnim = null;
let chatMotionCleanup = null;

function findProjectIndexFromButton(button) {
    if (!button || !button.parentElement) {
        return -1;
    }
    const buttons = Array.from(button.parentElement.querySelectorAll('.sonex-chat-list-item'));
    return buttons.indexOf(button);
}

function animateNewRoom(roomEl) {
    if (!roomEl || prefersReducedMotion()) {
        return;
    }
    const roomId = roomEl.dataset.chatRoomId || roomEl.getAttribute('wire:key') || '';
    if (!roomId || roomId === lastRoomId) {
        return;
    }

    lastRoomId = roomId;
    activeRoomAnim?.stop?.();

    activeRoomAnim = animate(
        roomEl,
        {
            opacity: [0, 1],
            x: [lastRoomSlide.enterX, 0],
            scale: [0.982, 1],
        },
        {
            duration: CHAT_MOTION_DURATIONS.roomSwitch,
            ease: CHAT_EASE_SMOOTH,
        },
    );
    activeRoomAnim.finished?.finally?.(() => clearInlineStyles(roomEl));

    const headerItems = roomEl.querySelectorAll('[data-chat-header-item]');
    if (headerItems.length > 0) {
        animateStaggerItems(headerItems, {
            fromX: Math.sign(lastRoomSlide.enterX) * 14,
            fromY: 0,
            fromScale: 0.98,
            duration: 0.46,
            delay: 0.08,
            staggerStep: 0.05,
        });
    }
}

function animateNewTabPanel(panelEl) {
    if (!panelEl || prefersReducedMotion()) {
        return;
    }
    if (panelEl.dataset.sonexTabAnimated === '1') {
        return;
    }
    panelEl.dataset.sonexTabAnimated = '1';

    const tabName = panelEl.dataset.chatTabName || 'copilot';
    const slide = computeTabSlideDirection(lastTabKey, tabName);
    lastTabKey = tabName;

    animate(
        panelEl,
        {
            opacity: [0, 1],
            x: [slide.enterX, 0],
            scale: [0.988, 1],
        },
        {
            duration: CHAT_MOTION_DURATIONS.tabSwitch,
            ease: CHAT_EASE_SMOOTH,
        },
    ).finished?.finally?.(() => clearInlineStyles(panelEl));

    const staggerTargets = panelEl.querySelectorAll('[data-chat-stagger-item]');
    if (staggerTargets.length > 0) {
        animateStaggerItems(staggerTargets, {
            fromX: Math.sign(slide.enterX) * 12,
            fromY: 10,
            fromScale: 0.975,
            duration: 0.44,
            delay: 0.07,
            staggerStep: 0.048,
        });
    }
}

export function initChatMotion() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    const scope = document.querySelector('.sonex-chat-scope');
    if (!scope) {
        if (chatMotionCleanup) {
            chatMotionCleanup();
            chatMotionCleanup = null;
        }
        lastRoomId = null;
        return;
    }

    if (scope.dataset.chatMotionBound === '1') {
        return;
    }

    if (chatMotionCleanup) {
        chatMotionCleanup();
        chatMotionCleanup = null;
    }

    scope.dataset.chatMotionBound = '1';

    // Capture initial active room id & index WITHOUT snapping visible elements to opacity: 0
    // (workspace-motion.js already runs the unified page entrance; interactive room/tab switches animate with motion v15!)
    lastRoomId = null;
    lastRoomIndex = 0;
    const listItems = Array.from(scope.querySelectorAll('.sonex-chat-list-item'));
    const initialRoom = scope.querySelector('[data-chat-room-id]');
    if (initialRoom) {
        const roomId = initialRoom.dataset.chatRoomId || initialRoom.getAttribute('wire:key') || '';
        if (roomId) {
            lastRoomId = roomId;
            const activeIdx = listItems.findIndex((btn) => btn.dataset.chatProjectId === roomId);
            if (activeIdx >= 0) {
                lastRoomIndex = activeIdx;
            }
        }
    }

    // Click interceptor (non-blocking!) to animate outgoing room exit BEFORE Livewire swaps DOM
    const onScopeClick = (event) => {
        if (prefersReducedMotion()) {
            return;
        }
        const projectBtn = event.target?.closest?.('.sonex-chat-list-item');
        if (projectBtn) {
            const nextIdx = findProjectIndexFromButton(projectBtn);
            const activeRoom = scope.querySelector('[data-chat-room-id]');
            const clickedRoomId = projectBtn.dataset.chatProjectId || '';

            if (activeRoom && clickedRoomId && activeRoom.dataset.chatRoomId !== clickedRoomId) {
                lastRoomSlide = computeDirectionalSlide(lastRoomIndex, nextIdx, 40);
                lastRoomIndex = nextIdx >= 0 ? nextIdx : lastRoomIndex;
                activeRoomAnim?.stop?.();
                activeRoomAnim = animate(
                    activeRoom,
                    {
                        opacity: 0.28,
                        x: lastRoomSlide.exitX,
                        scale: 0.982,
                    },
                    {
                        duration: 0.22,
                        ease: [0.4, 0, 1, 1],
                    },
                );
            }
            return;
        }

        const trigger = event.target?.closest?.('[data-chat-stagger-trigger]');
        if (trigger) {
            const targetName = trigger.dataset.chatStaggerTrigger;
            requestAnimationFrame(() => {
                setTimeout(() => {
                    const container = scope.querySelector(`[data-chat-stagger-container="${targetName}"]`);
                    if (container && container.offsetParent !== null) {
                        const items = container.querySelectorAll('[data-chat-stagger-item]');
                        animateStaggerItems(items, {
                            fromX: targetName === 'security' ? 0 : -10,
                            fromY: targetName === 'security' ? 10 : 8,
                            fromScale: 0.96,
                            duration: 0.38,
                            delay: 0.06,
                            staggerStep: 0.048,
                        });
                    }
                }, 40);
            });
        }
    };

    scope.addEventListener('click', onScopeClick);

    const observer =
        typeof MutationObserver !== 'undefined'
            ? new MutationObserver((mutations) => {
                  for (const mutation of mutations) {
                      if (mutation.type === 'childList' && mutation.addedNodes) {
                          for (const node of mutation.addedNodes) {
                              if (!node || node.nodeType !== 1) {
                                  continue;
                              }
                              if (node.dataset?.chatRoomId) {
                                  animateNewRoom(node);
                              } else {
                                  const nestedRoom = node.querySelector?.('[data-chat-room-id]');
                                  if (nestedRoom) {
                                      animateNewRoom(nestedRoom);
                                  }
                              }

                              if (node.dataset?.chatTabName) {
                                  animateNewTabPanel(node);
                              } else {
                                  const nestedTab = node.querySelector?.('[data-chat-tab-name]');
                                  if (nestedTab) {
                                      animateNewTabPanel(nestedTab);
                                  }
                              }
                          }
                      }
                  }
              })
            : null;

    if (observer) {
        observer.observe(scope, {
            childList: true,
            subtree: true,
        });
    }

    window.sonexStaggerChatContainer = (name, { fromX = -8, fromY = 10, delay = 0.08, stagger: st = 0.048 } = {}) => {
        if (prefersReducedMotion()) {
            return;
        }
        requestAnimationFrame(() => {
            setTimeout(() => {
                const container = document.querySelector(`[data-chat-stagger-container="${name}"]`);
                if (!container) {
                    return;
                }
                const items = container.querySelectorAll('[data-chat-stagger-item]');
                animateStaggerItems(items, {
                    fromX,
                    fromY,
                    fromScale: 0.96,
                    duration: 0.42,
                    delay,
                    staggerStep: st,
                });
            }, 32);
        });
    };

    chatMotionCleanup = () => {
        activeRoomAnim?.stop?.();
        activeRoomAnim = null;
        scope.removeEventListener('click', onScopeClick);
        observer?.disconnect();
        delete scope.dataset.chatMotionBound;
    };
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initChatMotion, { once: true });
    } else {
        initChatMotion();
    }

    document.addEventListener('livewire:navigated', initChatMotion);
}
