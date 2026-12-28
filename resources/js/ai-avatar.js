const STORAGE_KEY = 'sonex_ai_avatar_pos';
const DEFAULT_MARGIN = 12;
const KEYBOARD_STEP = 15;
export const DRAG_THRESHOLD = 6;

export function clampAvatarPosition({
    left,
    top,
    width = 68,
    height = 68,
    viewportWidth = 1280,
    viewportHeight = 720,
    margin = DEFAULT_MARGIN,
}) {
    const safeMargin = Math.max(0, Number(margin) || 0);
    const maxLeft = Math.max(safeMargin, viewportWidth - width - safeMargin);
    const maxTop = Math.max(safeMargin, viewportHeight - height - safeMargin);

    return {
        left: Math.round(Math.max(safeMargin, Math.min(Number(left) || 0, maxLeft))),
        top: Math.round(Math.max(safeMargin, Math.min(Number(top) || 0, maxTop))),
    };
}

export function shouldTreatAsDrag(deltaX, deltaY, threshold = DRAG_THRESHOLD) {
    return Math.hypot(Number(deltaX) || 0, Number(deltaY) || 0) >= threshold;
}

function readStoredPosition() {
    if (typeof window === 'undefined' || !window.localStorage) {
        return null;
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return null;
        }
        const parsed = JSON.parse(raw);
        if (
            parsed &&
            typeof parsed.left === 'number' &&
            Number.isFinite(parsed.left) &&
            typeof parsed.top === 'number' &&
            Number.isFinite(parsed.top)
        ) {
            return parsed;
        }
    } catch {
        // Ignore storage errors (private mode, disabled cookies, etc.)
    }

    return null;
}

function saveStoredPosition(pos) {
    if (typeof window === 'undefined' || !window.localStorage) {
        return;
    }

    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(pos));
    } catch {
        // Ignore quota / privacy errors
    }
}

let activeCleanup = null;

export function initAiAvatar() {
    if (typeof document === 'undefined' || typeof window === 'undefined') {
        return;
    }

    const avatar = document.querySelector('[data-sonex-ai-avatar]');
    if (!avatar) {
        if (activeCleanup) {
            activeCleanup();
            activeCleanup = null;
        }
        return;
    }

    if (avatar.dataset.avatarBound === 'true') {
        return;
    }

    if (activeCleanup) {
        activeCleanup();
        activeCleanup = null;
    }

    avatar.dataset.avatarBound = 'true';

    const liveRegion = document.querySelector('[data-sonex-ai-avatar-live]');
    let announceTimer = null;

    const announce = (message) => {
        if (!liveRegion) {
            return;
        }
        liveRegion.textContent = message;
        if (announceTimer) {
            clearTimeout(announceTimer);
        }
        announceTimer = setTimeout(() => {
            liveRegion.textContent = '';
        }, 1100);
    };

    const getSize = () => {
        const rect = avatar.getBoundingClientRect();
        return {
            width: rect.width || (window.innerWidth < 640 ? 60 : 68),
            height: rect.height || (window.innerWidth < 640 ? 60 : 68),
        };
    };

    const updateLabelSide = (left, width) => {
        const centerX = left + width / 2;
        avatar.dataset.side = centerX < window.innerWidth * 0.45 ? 'left' : 'right';
    };

    const applyPosition = (left, top, { persist = false } = {}) => {
        const { width, height } = getSize();
        const clamped = clampAvatarPosition({
            left,
            top,
            width,
            height,
            viewportWidth: window.innerWidth,
            viewportHeight: window.innerHeight,
        });

        avatar.style.left = `${clamped.left}px`;
        avatar.style.top = `${clamped.top}px`;
        avatar.style.right = 'auto';
        avatar.style.bottom = 'auto';
        updateLabelSide(clamped.left, width);

        if (persist) {
            saveStoredPosition(clamped);
        }

        return clamped;
    };

    const stored = readStoredPosition();
    if (stored) {
        applyPosition(stored.left, stored.top, { persist: false });
    } else {
        const rect = avatar.getBoundingClientRect();
        if (rect.width > 0 && rect.height > 0) {
            updateLabelSide(rect.left, rect.width);
        }
    }

    let pointerId = null;
    let startX = 0;
    let startY = 0;
    let offsetX = 0;
    let offsetY = 0;
    let hasDragged = false;
    let suppressNextClick = false;

    const resetDragState = () => {
        pointerId = null;
        avatar.classList.remove('is-dragging');
    };

    const onPointerDown = (event) => {
        if (event.button !== 0 && event.pointerType === 'mouse') {
            return;
        }

        const rect = avatar.getBoundingClientRect();
        pointerId = event.pointerId;
        startX = event.clientX;
        startY = event.clientY;
        offsetX = event.clientX - rect.left;
        offsetY = event.clientY - rect.top;
        hasDragged = false;

        if (typeof avatar.setPointerCapture === 'function') {
            try {
                avatar.setPointerCapture(event.pointerId);
            } catch {
                // Ignore unsupported capture states
            }
        }
    };

    const onPointerMove = (event) => {
        if (pointerId === null || event.pointerId !== pointerId) {
            return;
        }

        const dx = event.clientX - startX;
        const dy = event.clientY - startY;

        if (!hasDragged && !shouldTreatAsDrag(dx, dy)) {
            return;
        }

        if (!hasDragged) {
            hasDragged = true;
            avatar.classList.add('is-dragging');
        }

        applyPosition(event.clientX - offsetX, event.clientY - offsetY, { persist: false });
    };

    const finishPointerDrag = (event) => {
        if (pointerId === null || (event && event.pointerId !== undefined && event.pointerId !== pointerId)) {
            return;
        }

        if (hasDragged) {
            suppressNextClick = true;
            const rect = avatar.getBoundingClientRect();
            applyPosition(rect.left, rect.top, { persist: true });
            announce('Avatar Solve dipindahkan');
            // Clear suppression after the click event loop tick in case browser skips click
            setTimeout(() => {
                suppressNextClick = false;
            }, 80);
        }

        resetDragState();
    };

    const onClickCapture = (event) => {
        if (suppressNextClick) {
            event.preventDefault();
            event.stopPropagation();
            suppressNextClick = false;
        }
    };

    const onKeyDown = (event) => {
        if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) {
            return;
        }

        event.preventDefault();
        const rect = avatar.getBoundingClientRect();
        let nextLeft = rect.left;
        let nextTop = rect.top;
        let dirLabel = '';

        if (event.key === 'ArrowLeft') {
            nextLeft -= KEYBOARD_STEP;
            dirLabel = 'ke kiri';
        } else if (event.key === 'ArrowRight') {
            nextLeft += KEYBOARD_STEP;
            dirLabel = 'ke kanan';
        } else if (event.key === 'ArrowUp') {
            nextTop -= KEYBOARD_STEP;
            dirLabel = 'ke atas';
        } else if (event.key === 'ArrowDown') {
            nextTop += KEYBOARD_STEP;
            dirLabel = 'ke bawah';
        }

        applyPosition(nextLeft, nextTop, { persist: true });
        announce(`Avatar Solve digeser ${dirLabel}`);
    };

    const onResize = () => {
        if (!avatar.style.left || !avatar.style.top) {
            return;
        }
        const left = parseFloat(avatar.style.left);
        const top = parseFloat(avatar.style.top);
        if (Number.isFinite(left) && Number.isFinite(top)) {
            applyPosition(left, top, { persist: false });
        }
    };

    avatar.addEventListener('pointerdown', onPointerDown);
    avatar.addEventListener('pointermove', onPointerMove);
    avatar.addEventListener('pointerup', finishPointerDrag);
    avatar.addEventListener('pointercancel', finishPointerDrag);
    avatar.addEventListener('lostpointercapture', finishPointerDrag);
    avatar.addEventListener('click', onClickCapture, true);
    avatar.addEventListener('keydown', onKeyDown);
    window.addEventListener('resize', onResize, { passive: true });

    activeCleanup = () => {
        if (announceTimer) {
            clearTimeout(announceTimer);
            announceTimer = null;
        }
        avatar.removeEventListener('pointerdown', onPointerDown);
        avatar.removeEventListener('pointermove', onPointerMove);
        avatar.removeEventListener('pointerup', finishPointerDrag);
        avatar.removeEventListener('pointercancel', finishPointerDrag);
        avatar.removeEventListener('lostpointercapture', finishPointerDrag);
        avatar.removeEventListener('click', onClickCapture, true);
        avatar.removeEventListener('keydown', onKeyDown);
        window.removeEventListener('resize', onResize);
        delete avatar.dataset.avatarBound;
    };
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAiAvatar, { once: true });
    } else {
        initAiAvatar();
    }

    document.addEventListener('livewire:navigated', initAiAvatar);
}
