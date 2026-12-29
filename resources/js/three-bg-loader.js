let activeController = null;
let loadingPromise = null;
let listenersBound = false;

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
        return Boolean(gl);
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
            setThreeBgStatus('active');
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

function bindThreeBackgroundLifecycle() {
    if (listenersBound || typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    listenersBound = true;

    const boot = () => {
        void initThreeBackground();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }

    document.addEventListener('livewire:navigated', boot);
    window.addEventListener('beforeunload', destroyThreeBackground);
}

bindThreeBackgroundLifecycle();
