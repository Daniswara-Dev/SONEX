import { attachDelegatedIdrFormatter } from './currency-input';

attachDelegatedIdrFormatter();

// Reset flag welcome screen saat pengguna masuk/daftar ulang melalui halaman auth
// agar animasi sambutan workspace (workspace-motion.js) selalu sinkron dan tampil 1x.
function resetWorkspaceWelcomeState() {
    try {
        window.sessionStorage.removeItem('sonex_welcome_played');
        window.sessionStorage.removeItem('sonex_pending_welcome');
        window.sessionStorage.removeItem('sonex_workspace_welcomed');
    } catch {
        // Ignore storage errors in private browsing mode
    }
}

resetWorkspaceWelcomeState();
document.addEventListener('submit', resetWorkspaceWelcomeState);

const authPage = document.getElementById('authPage');
const authCard = document.getElementById('authCard');
const authContent = document.getElementById('authContent');
const decorations = [...document.querySelectorAll('[data-space]')];

const decorationPositions = {
    login: {
        star: { x: 0, y: 0, rotate: 0 },
        planet: { x: 0, y: 0, rotate: 0 },
        saturn: { x: 0, y: 0, rotate: 0 },
        voyager: { x: 0, y: 0, rotate: 0 },
        record: { x: 0, y: 0, rotate: 0 },
        rocket: { x: 0, y: 0, rotate: 0 },
        devices: { x: 0, y: 0, rotate: 0 },
        shopping: { x: 0, y: 0, rotate: 0 },
        'star-two': { x: 0, y: 0, rotate: 0 },
        'star-three': { x: 0, y: 0, rotate: 0 },
    },
    register: {
        star: { x: 45, y: 55, rotate: 35 },
        planet: { x: 65, y: 45, rotate: 25 },
        saturn: { x: 30, y: -45, rotate: 35 },
        voyager: { x: -65, y: 55, rotate: -20 },
        record: { x: 60, y: -35, rotate: 35 },
        rocket: { x: -65, y: -50, rotate: -25 },
        devices: { x: 45, y: 40, rotate: -25 },
        shopping: { x: -45, y: 45, rotate: 25 },
        'star-two': { x: -55, y: -35, rotate: 45 },
        'star-three': { x: 50, y: -45, rotate: -35 },
    },
    forgot: {
        star: { x: -25, y: 30, rotate: -20 },
        planet: { x: 35, y: -25, rotate: 18 },
        saturn: { x: -20, y: 35, rotate: -18 },
        voyager: { x: 30, y: 35, rotate: 15 },
        record: { x: -35, y: -20, rotate: -25 },
        rocket: { x: 30, y: -35, rotate: 18 },
        devices: { x: -25, y: -25, rotate: 15 },
        shopping: { x: 25, y: 20, rotate: -15 },
        'star-two': { x: 25, y: -20, rotate: -30 },
        'star-three': { x: -30, y: 25, rotate: 25 },
    },
    reset: {
        star: { x: 20, y: -25, rotate: 20 },
        planet: { x: -30, y: 20, rotate: -15 },
        saturn: { x: 25, y: 25, rotate: 18 },
        voyager: { x: -35, y: -20, rotate: -15 },
        record: { x: 30, y: 25, rotate: 20 },
        rocket: { x: -25, y: 30, rotate: -18 },
        devices: { x: 20, y: 25, rotate: -15 },
        shopping: { x: -25, y: -20, rotate: 15 },
        'star-two': { x: -25, y: 20, rotate: 30 },
        'star-three': { x: 25, y: -20, rotate: -25 },
    },
};

const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function buildTransform({ x = 0, y = 0, rotate = 0, scale = 1 }) {
    const parts = [`translate3d(${x}px, ${y}px, 0)`];
    if (rotate !== 0) {
        parts.push(`rotate(${rotate}deg)`);
    }
    if (scale !== 1) {
        parts.push(`scale(${scale})`);
    }
    return parts.join(' ');
}

function fallbackAnimate(element, keyframes, options) {
    if (typeof element.animate !== 'function') {
        return Promise.resolve();
    }

    const durationMs = Math.max(1, Math.round((options.duration ?? 0.35) * 1000));
    const easing = Array.isArray(options.ease)
        ? `cubic-bezier(${options.ease.join(',')})`
        : options.ease === 'easeIn'
            ? 'ease-in'
            : 'ease-out';

    const hasArrayKeyframes = Object.values(keyframes).some(Array.isArray);

    if (hasArrayKeyframes) {
        const from = {};
        const to = {};

        if (Array.isArray(keyframes.opacity)) {
            from.opacity = keyframes.opacity[0];
            to.opacity = keyframes.opacity[1];
        }

        const fromTransform = buildTransform({
            x: Array.isArray(keyframes.x) ? keyframes.x[0] : 0,
            y: Array.isArray(keyframes.y) ? keyframes.y[0] : 0,
            rotate: Array.isArray(keyframes.rotate) ? keyframes.rotate[0] : 0,
            scale: Array.isArray(keyframes.scale) ? keyframes.scale[0] : 1,
        });
        const toTransform = buildTransform({
            x: Array.isArray(keyframes.x) ? keyframes.x[1] : 0,
            y: Array.isArray(keyframes.y) ? keyframes.y[1] : 0,
            rotate: Array.isArray(keyframes.rotate) ? keyframes.rotate[1] : 0,
            scale: Array.isArray(keyframes.scale) ? keyframes.scale[1] : 1,
        });

        from.transform = fromTransform;
        to.transform = toTransform;

        const animation = element.animate([from, to], {
            duration: durationMs,
            easing,
            fill: 'forwards',
        });

        return animation.finished
            .then(() => {
                if (to.opacity !== undefined) {
                    element.style.opacity = String(to.opacity);
                }
                element.style.transform = toTransform;
                animation.cancel();
            })
            .catch(() => {});
    }

    const targetTransform = buildTransform(keyframes);
    const currentTransform = getComputedStyle(element).transform;
    const fromTransform = currentTransform === 'none' ? 'translate3d(0px, 0px, 0px)' : currentTransform;

    const animation = element.animate(
        [{ transform: fromTransform }, { transform: targetTransform }],
        {
            duration: durationMs,
            easing,
            fill: 'forwards',
        }
    );

    return animation.finished
        .then(() => {
            element.style.transform = targetTransform;
            animation.cancel();
        })
        .catch(() => {});
}

async function runAnimate(element, keyframes, options) {
    return fallbackAnimate(element, keyframes, options);
}

function applyDecorationPositionsImmediately(page) {
    const positions = decorationPositions[page] || decorationPositions.login;

    decorations.forEach((element) => {
        const pos = positions[element.dataset.space] || { x: 0, y: 0, rotate: 0 };
        element.style.transform = buildTransform(pos);
    });
}

const VALID_AUTH_PAGES = new Set(['login', 'register', 'forgot', 'reset']);

function resolveAuthPage(raw) {
    return VALID_AUTH_PAGES.has(raw) ? raw : 'login';
}

let currentPage = resolveAuthPage(authPage?.dataset.authPage);
let isSwitching = false;

if (window.history && typeof window.history.replaceState === 'function') {
    window.history.replaceState({ authPage: currentPage }, '', window.location.href);
}

async function fetchAuthView(url) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'text/html',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!response.ok || response.redirected) {
        return null;
    }

    const html = await response.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const nextContent = doc.getElementById('authContent');
    const nextPageEl = doc.getElementById('authPage');

    if (!nextContent || !nextPageEl) {
        return null;
    }

    const nextCsrf = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    return {
        nodes: [...nextContent.childNodes].map((node) => document.importNode(node, true)),
        title: doc.title,
        page: resolveAuthPage(nextPageEl.dataset.authPage),
        csrfToken: nextCsrf,
    };
}

async function switchAuthPage(targetUrl, targetPage, { pushHistory = true } = {}) {
    if (!authPage || !authCard || !authContent) {
        window.location.assign(targetUrl);
        return;
    }

    const normalizedTargetPage = resolveAuthPage(targetPage);
    let samePath = false;
    try {
        samePath = new URL(targetUrl, window.location.origin).pathname === window.location.pathname;
    } catch {
        samePath = false;
    }

    if (isSwitching || (normalizedTargetPage === currentPage && samePath)) {
        return;
    }

    isSwitching = true;

    try {
        const fetched = await fetchAuthView(targetUrl);
        if (!fetched) {
            window.location.assign(targetUrl);
            return;
        }

        const resolvedPage = fetched.page || targetPage;
        const positions = decorationPositions[resolvedPage] || decorationPositions.login;

        if (prefersReducedMotion()) {
            authContent.replaceChildren(...fetched.nodes);
            if (fetched.title) {
                document.title = fetched.title;
            }
            if (fetched.csrfToken) {
                document
                    .querySelector('meta[name="csrf-token"]')
                    ?.setAttribute('content', fetched.csrfToken);
            }
            currentPage = resolvedPage;
            authPage.dataset.authPage = resolvedPage;
            applyDecorationPositionsImmediately(resolvedPage);

            if (pushHistory && window.history?.pushState) {
                window.history.pushState({ authPage: resolvedPage }, '', targetUrl);
            }

            window.scrollTo({ top: 0, behavior: 'instant' });
            authContent.querySelector('.auth-heading')?.focus({ preventScroll: true });
            return;
        }

        const cardExit = runAnimate(
            authCard,
            {
                opacity: [1, 0],
                y: [0, 18],
                scale: [1, 0.97],
            },
            {
                duration: 0.24,
                ease: 'easeIn',
            }
        );

        const fromPositions = decorationPositions[currentPage] || decorationPositions.login;

        const decorationAnimations = decorations.map((element) => {
            const key = element.dataset.space;
            const fromPos = fromPositions[key] || { x: 0, y: 0, rotate: 0 };
            const toPos = positions[key] || { x: 0, y: 0, rotate: 0 };

            return runAnimate(
                element,
                {
                    x: [fromPos.x, toPos.x],
                    y: [fromPos.y, toPos.y],
                    rotate: [fromPos.rotate, toPos.rotate],
                },
                {
                    duration: 0.75,
                    ease: [0.22, 1, 0.36, 1],
                }
            );
        });

        await cardExit;

        authContent.replaceChildren(...fetched.nodes);
        if (fetched.title) {
            document.title = fetched.title;
        }
        if (fetched.csrfToken) {
            document
                .querySelector('meta[name="csrf-token"]')
                ?.setAttribute('content', fetched.csrfToken);
        }

        currentPage = resolvedPage;
        authPage.dataset.authPage = resolvedPage;

        if (pushHistory && window.history?.pushState) {
            window.history.pushState({ authPage: resolvedPage }, '', targetUrl);
        }

        window.scrollTo({ top: 0, behavior: 'instant' });

        await runAnimate(
            authCard,
            {
                opacity: [0, 1],
                y: [18, 0],
                scale: [0.97, 1],
            },
            {
                duration: 0.48,
                ease: [0.22, 1, 0.36, 1],
            }
        );

        await Promise.all(decorationAnimations);
        authContent.querySelector('.auth-heading')?.focus({ preventScroll: true });
    } catch {
        window.location.assign(targetUrl);
    } finally {
        isSwitching = false;
    }
}

document.addEventListener('click', (event) => {
    const switchLink = event.target.closest('a[data-auth-switch]');
    if (switchLink) {
        if (
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            switchLink.target === '_blank'
        ) {
            return;
        }

        event.preventDefault();
        switchAuthPage(switchLink.href, switchLink.dataset.authSwitch, { pushHistory: true });
        return;
    }

    const toggleButton = event.target.closest('[data-toggle]');
    if (toggleButton) {
        const input = document.getElementById(toggleButton.dataset.toggle);
        const iconEye = toggleButton.querySelector('.icon-eye');
        const iconEyeOff = toggleButton.querySelector('.icon-eye-off');
        if (!input) {
            return;
        }

        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';

        if (iconEye && iconEyeOff) {
            iconEye.hidden = showPassword;
            iconEyeOff.hidden = !showPassword;
        }

        toggleButton.setAttribute(
            'aria-label',
            showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
        );
        toggleButton.setAttribute('aria-pressed', String(showPassword));
    }
});

window.addEventListener('popstate', (event) => {
    const path = window.location.pathname;
    const inferredPage = path.endsWith('/register')
        ? 'register'
        : (path.endsWith('/forgot-password')
            ? 'forgot'
            : (path.includes('/reset-password/') ? 'reset' : 'login'));
    const targetPage = event.state?.authPage || inferredPage;

    if (targetPage !== currentPage) {
        switchAuthPage(window.location.href, targetPage, { pushHistory: false });
    }
});
