let activeController = null;
let loadingPromise = null;
let listenersBound = false;
let prefetchTimer = null;
let bootDelayTimer = null;
let bootIdleHandle = null;
let bootIdleIsRic = false;

function clearScheduledBoot() {
    if (typeof window === 'undefined') {
        return;
    }
    if (prefetchTimer !== null) {
        window.clearTimeout(prefetchTimer);
        prefetchTimer = null;
    }
    if (bootDelayTimer !== null) {
        window.clearTimeout(bootDelayTimer);
        bootDelayTimer = null;
    }
    if (bootIdleHandle !== null) {
        if (bootIdleIsRic && typeof window.cancelIdleCallback === 'function') {
            window.cancelIdleCallback(bootIdleHandle);
        } else if (typeof window.cancelAnimationFrame === 'function') {
            window.cancelAnimationFrame(bootIdleHandle);
        }
        bootIdleHandle = null;
        bootIdleIsRic = false;
    }
}

export function isWebGLAvailable() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return false;
    }

    try {
        const testCanvas = document.createElement('canvas');
        const gl =
            testCanvas.getContext('webgl2', { failIfMajorPerformanceCaveat: false }) ||
            testCanvas.getContext('webgl') ||
            testCanvas.getContext('experimental-webgl');
        if (!gl) {
            return false;
        }
        gl.getExtension?.('WEBGL_lose_context')?.loseContext?.();
        return true;
    } catch {
        return false;
    }
}

function setThreeBgStatus(status) {
    if (typeof document === 'undefined') {
        return;
    }
    document.documentElement.dataset.threeBg = status;
}

export function destroyThreeBackground() {
    clearScheduledBoot();
    if (activeController) {
        activeController.destroy();
        activeController = null;
    }
    if (typeof window !== 'undefined') {
        delete window.__sonexThreeBg;
    }
}

/**
 * Lazy-loads Three.js ONLY on authenticated workspace pages that mount `[data-sonex-three-bg]`.
 * Maintains ONE persistent WebGLRenderer & canvas across all Livewire SPA workspace switches,
 * falling back cleanly to static decorations only when WebGL is unavailable or fails.
 */
export async function initThreeBackground() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return null;
    }

    const host = document.querySelector('[data-sonex-three-bg]');
    if (!host) {
        // Left workspace shell (e.g. navigated to guest/auth page) -> release GPU resources
        if (activeController) {
            destroyThreeBackground();
            delete document.documentElement.dataset.threeBg;
        }
        return null;
    }

    // Reuse existing single WebGLRenderer & canvas across Livewire SPA navigations
    if (activeController) {
        activeController.reattach(host);
        setThreeBgStatus('active');
        return activeController;
    }

    if (loadingPromise) {
        return loadingPromise;
    }

    if (!isWebGLAvailable()) {
        setThreeBgStatus('fallback');
        return null;
    }

    loadingPromise = import('./three-space-bg.js')
        .then(({ mountThreeSpaceBackground }) => {
            const currentHost = document.querySelector('[data-sonex-three-bg]');
            if (!currentHost) {
                return null;
            }
            const instance = mountThreeSpaceBackground(currentHost);
            if (!instance) {
                setThreeBgStatus('fallback');
                return null;
            }
            activeController = instance;
            window.__sonexThreeBg = instance;
            // Reveal after 1 paint frame so the canvas smoothly crossfades from opacity 0 -> 1
            if (typeof window.requestAnimationFrame === 'function') {
                window.requestAnimationFrame(() => {
                    if (activeController === instance) {
                        setThreeBgStatus('active');
                    }
                });
            } else {
                setThreeBgStatus('active');
            }
            return instance;
        })
        .catch(() => {
            setThreeBgStatus('fallback');
            return null;
        })
        .finally(() => {
            loadingPromise = null;
        });

    return loadingPromise;
}

function scheduleThreeBackgroundBoot({ isNavigation = false } = {}) {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    clearScheduledBoot();

    const host = document.querySelector('[data-sonex-three-bg]');
    if (!host) {
        void initThreeBackground();
        return;
    }

    // SPA route switches reuse the existing WebGLRenderer instantaneously (zero delay, zero blink)
    if (activeController) {
        void initThreeBackground();
        return;
    }

    const reducedMotion =
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reducedMotion) {
        void initThreeBackground();
        return;
    }

    // Preload the lazy chunk off the critical frame-1 entrance path
    prefetchTimer = window.setTimeout(() => {
        prefetchTimer = null;
        import('./three-space-bg.js').catch(() => {});
    }, 140);

    // Defer heavy WebGL context + procedural texture + shader compilation until initial entrance settles
    const isWelcome = document.documentElement.dataset.welcomeScreen === 'active';
    const settleDelayMs = isWelcome ? 1100 : isNavigation ? 600 : 660;

    bootDelayTimer = window.setTimeout(() => {
        bootDelayTimer = null;
        const runMount = () => {
            bootIdleHandle = null;
            bootIdleIsRic = false;
            void initThreeBackground();
        };

        if (typeof window.requestIdleCallback === 'function') {
            bootIdleIsRic = true;
            bootIdleHandle = window.requestIdleCallback(runMount, { timeout: 280 });
        } else if (typeof window.requestAnimationFrame === 'function') {
            bootIdleIsRic = false;
            bootIdleHandle = window.requestAnimationFrame(runMount);
        } else {
            runMount();
        }
    }, settleDelayMs);
}

function bindThreeBackgroundLifecycle() {
    if (listenersBound || typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    listenersBound = true;

    const onInitialBoot = () => {
        scheduleThreeBackgroundBoot({ isNavigation: false });
    };

    const onSpaNavigate = () => {
        scheduleThreeBackgroundBoot({ isNavigation: true });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onInitialBoot, { once: true });
    } else {
        onInitialBoot();
    }

    document.addEventListener('livewire:navigated', onSpaNavigate);
    window.addEventListener('beforeunload', destroyThreeBackground);
}

bindThreeBackgroundLifecycle();
