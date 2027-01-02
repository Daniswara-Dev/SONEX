import gsap from 'gsap';

export const CHAT_EASE_SMOOTH = 'power3.out';
export const CHAT_EASE_POP = 'back.out(1.25)';
export const CHAT_EASE_EXIT = 'power2.in';

export const CHAT_MOTION_DURATIONS = {
    modal: 0.68,
    panel: 0.72,
    drawer: 0.72,
    dropdown: 0.5,
    roomSwitch: 0.68,
    roomEnter: 0.3,
    mobilePush: 0.26,
    mobilePop: 0.22,
    tabSwitch: 0.62,
    message: 0.5,
    stagger: 0.055,
    button: 0.26,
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
            from: { opacity: 0, y: 22, scale: 0.96 },
            to: {
                opacity: 1,
                y: 0,
                scale: 1,
                duration: 0.48,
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
                duration: 0.52,
                ease: CHAT_EASE_SMOOTH,
            },
        };
    }

    if (dir === 'center') {
        return {
            from: { opacity: 0, y: 20, scale: 0.94 },
            to: {
                opacity: 1,
                y: 0,
                scale: 1,
                duration: 0.58,
                ease: CHAT_EASE_POP,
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

    gsap.fromTo(node, config.from, {
        ...config.to,
        overwrite: 'auto',
        clearProps: 'transform,opacity,visibility',
    });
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

    gsap.killTweensOf(list);
    gsap.fromTo(
        list,
        {
            autoAlpha: 0,
            x: fromX,
            y: fromY,
            scale: fromScale,
        },
        {
            autoAlpha: 1,
            x: 0,
            y: 0,
            scale: 1,
            duration,
            delay,
            stagger: staggerStep,
            ease: CHAT_EASE_SMOOTH,
            overwrite: 'auto',
            clearProps: 'transform,opacity,visibility',
        },
    );
}

/**
 * Keamanan drawer: the container is owned by CSS (Alpine x-transition); GSAP only
 * animates the inner items so the two never fight over the same transform.
 * `onDone` lets callers hold the Alpine state change until the exit timeline finishes.
 */
export function animateSecurityPanel(container, items, open, { onDone = null } = {}) {
    if (!container || prefersReducedMotion()) {
        onDone?.();
        return;
    }

    const list = Array.from(items || []);

    gsap.killTweensOf([container, ...list]);

    if (open) {
        gsap.set(container, { autoAlpha: 1, y: 0 });
        if (list.length > 0) {
            gsap.fromTo(
                list,
                { autoAlpha: 0, y: 8 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.28,
                    delay: 0.08,
                    stagger: 0.04,
                    ease: CHAT_EASE_SMOOTH,
                    overwrite: 'auto',
                    clearProps: 'transform,opacity,visibility',
                },
            );
        }
        onDone?.();
        return;
    }

    // Items leave first, then the empty shell fades out so the panel never blinks away.
    gsap.to(container, {
        autoAlpha: 0,
        y: -6,
        duration: 0.22,
        delay: list.length > 0 ? 0.14 : 0,
        ease: CHAT_EASE_EXIT,
        overwrite: 'auto',
        onComplete: () => {
            // Keep it hidden while Alpine writes display:none, so the shell never flashes back in.
            gsap.set(container, { autoAlpha: 0 });
            onDone?.();
            requestAnimationFrame(() => gsap.set(container, { clearProps: 'transform,opacity,visibility' }));
        },
    });

    if (list.length > 0) {
        gsap.to(list, {
            autoAlpha: 0,
            y: -6,
            duration: 0.18,
            stagger: { each: 0.025, from: 'end' },
            ease: CHAT_EASE_EXIT,
            overwrite: 'auto',
        });
    }
}

let lastRoomId = null;
let lastRoomIndex = 0;
let lastRoomSlide = { enterX: 38, exitX: -28 };
let lastTabKey = 'copilot';
let activeRoomTl = null;
let activeTabTl = null;
let chatCtx = null;
let chatMotionCleanup = null;
let securityClosing = false;

function findProjectIndexFromButton(button) {
    if (!button || !button.parentElement) {
        return -1;
    }
    const buttons = Array.from(button.parentElement.querySelectorAll('.sonex-chat-list-item'));
    return buttons.indexOf(button);
}

export function animateMobilePaneTransition(el, direction = 'push') {
    if (!el || prefersReducedMotion()) {
        return false;
    }

    const isPop = direction === 'pop';
    const fromX = isPop ? -18 : 24;
    const duration = isPop ? CHAT_MOTION_DURATIONS.mobilePop : CHAT_MOTION_DURATIONS.mobilePush;

    gsap.killTweensOf(el);
    gsap.fromTo(
        el,
        {
            autoAlpha: 0,
            x: fromX,
        },
        {
            autoAlpha: 1,
            x: 0,
            duration,
            ease: CHAT_EASE_SMOOTH,
            overwrite: 'auto',
            clearProps: 'transform,opacity,visibility',
        },
    );

    return true;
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

    // On mobile inbox view, the newly mounted room may still be hidden via max-lg:hidden
    // until Alpine flips mobilePane to 'chat' (which runs animateMobilePaneTransition).
    // Skipping here prevents double-animation and invisible offscreen tweens.
    if (roomEl.offsetParent === null) {
        return;
    }

    activeRoomTl?.kill();

    const tl = gsap.timeline({
        onComplete: () => {
            if (activeRoomTl === tl) {
                activeRoomTl = null;
            }
        },
    });
    activeRoomTl = tl;

    const dirSign = Math.sign(lastRoomSlide.enterX) || 1;

    tl.fromTo(
        roomEl,
        {
            autoAlpha: 0,
            x: dirSign * 20,
        },
        {
            autoAlpha: 1,
            x: 0,
            duration: CHAT_MOTION_DURATIONS.roomEnter,
            ease: CHAT_EASE_SMOOTH,
            clearProps: 'transform,opacity,visibility',
        },
        0,
    );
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

    activeTabTl?.kill();
    const tl = gsap.timeline({
        onComplete: () => {
            if (activeTabTl === tl) {
                activeTabTl = null;
            }
        },
    });
    activeTabTl = tl;

    tl.fromTo(
        panelEl,
        {
            autoAlpha: 0,
            x: slide.enterX,
        },
        {
            autoAlpha: 1,
            x: 0,
            duration: CHAT_MOTION_DURATIONS.tabSwitch,
            ease: 'power3.inOut',
            clearProps: 'transform,opacity,visibility',
        },
        0,
    );

    const staggerTargets = Array.from(panelEl.querySelectorAll('[data-chat-stagger-item]')).slice(0, 10);
    if (staggerTargets.length > 0) {
        tl.fromTo(
            staggerTargets,
            {
                autoAlpha: 0,
                y: 10,
            },
            {
                autoAlpha: 1,
                y: 0,
                duration: 0.42,
                stagger: 0.045,
                ease: CHAT_EASE_SMOOTH,
                clearProps: 'transform,opacity,visibility',
            },
            0.1,
        );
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
    // (workspace-motion.js already runs the unified page entrance; interactive room/tab switches use GSAP Timelines!)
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

    chatCtx = gsap.context(() => {}, scope);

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

            // Only fade outgoing room when it is actually visible on screen (desktop/tablet).
            // Never fade a hidden mobile room while on the Inbox screen (prevents ghost flash!).
            if (
                activeRoom &&
                activeRoom.offsetParent !== null &&
                clickedRoomId &&
                activeRoom.dataset.chatRoomId !== clickedRoomId
            ) {
                lastRoomSlide = computeDirectionalSlide(lastRoomIndex, nextIdx, 24);
                lastRoomIndex = nextIdx >= 0 ? nextIdx : lastRoomIndex;
                activeRoomTl?.kill();
                gsap.to(activeRoom, {
                    opacity: 0.55,
                    duration: 0.16,
                    ease: CHAT_EASE_EXIT,
                    overwrite: 'auto',
                });
                // Safety fallback: restore opacity if Livewire request cancels/fails
                setTimeout(() => {
                    if (activeRoom.isConnected && activeRoom.dataset.chatRoomId !== clickedRoomId) {
                        gsap.set(activeRoom, { clearProps: 'opacity,transform' });
                    }
                }, 1200);
            }
            return;
        }

        const trigger = event.target?.closest?.('[data-chat-stagger-trigger]');
        if (trigger) {
            const targetName = trigger.dataset.chatStaggerTrigger;

            if (targetName === 'security') {
                const container = scope.querySelector('[data-chat-stagger-container="security"]');
                const items = container?.querySelectorAll('[data-chat-stagger-item]') || [];
                const willClose = container?.dataset.open !== 'false';

                if (securityClosing) {
                    return;
                }

                if (willClose) {
                    // Capture phase runs before Alpine's @click: hold the close until the exit
                    // timeline finishes, then re-fire the click so Alpine hides the panel once.
                    event.preventDefault();
                    event.stopPropagation();
                    securityClosing = true;
                    animateSecurityPanel(container, items, false, {
                        onDone: () => {
                            trigger.click();
                            setTimeout(() => {
                                securityClosing = false;
                                gsap.set(items, { clearProps: 'transform,opacity,visibility' });
                            }, 60);
                        },
                    });
                    return;
                }

                requestAnimationFrame(() => {
                    animateSecurityPanel(container, items, true);
                });
                return;
            }

            const expanded = trigger.getAttribute('aria-expanded') !== 'false';

            requestAnimationFrame(() => {
                const container = scope.querySelector(`[data-chat-stagger-container="${targetName}"]`);
                if (!container) {
                    return;
                }
                const items = container.querySelectorAll('[data-chat-stagger-item]');
                const isClosing = !expanded || container.dataset.open === 'false';

                if (isClosing || container.offsetParent === null) {
                    gsap.killTweensOf(items);
                    gsap.set(items, { clearProps: 'transform,opacity,visibility' });
                    return;
                }

                animateStaggerItems(items, {
                    fromX: targetName === 'security' ? 0 : -8,
                    fromY: targetName === 'security' ? 8 : 6,
                    fromScale: 0.97,
                    duration: 0.22,
                    delay: 0.01,
                    staggerStep: 0.028,
                });
            });
        }
    };

    scope.addEventListener('click', onScopeClick, true);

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

    window.sonexAnimateMobilePane = (el, direction = 'push') => {
        return animateMobilePaneTransition(el, direction);
    };

    window.sonexStaggerChatContainer = (name, { fromX = -6, fromY = 8, delay = 0.02, stagger: st = 0.03 } = {}) => {
        if (prefersReducedMotion()) {
            return;
        }
        requestAnimationFrame(() => {
            const container = document.querySelector(`[data-chat-stagger-container="${name}"]`);
            if (!container) {
                return;
            }
            const items = container.querySelectorAll('[data-chat-stagger-item]');
            animateStaggerItems(items, {
                fromX,
                fromY,
                fromScale: 0.97,
                duration: 0.24,
                delay,
                staggerStep: st,
            });
        });
    };

    chatMotionCleanup = () => {
        activeRoomTl?.kill();
        activeRoomTl = null;
        activeTabTl?.kill();
        activeTabTl = null;
        chatCtx?.revert();
        chatCtx = null;
        scope.removeEventListener('click', onScopeClick, true);
        observer?.disconnect();
        securityClosing = false;
        delete scope.dataset.chatMotionBound;
    };
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initChatMotion, { once: true });
    } else {
        initChatMotion();
    }

    document.addEventListener('livewire:navigating', () => {
        if (chatMotionCleanup) {
            chatMotionCleanup();
            chatMotionCleanup = null;
        }
    });
    document.addEventListener('livewire:navigated', initChatMotion);
}
