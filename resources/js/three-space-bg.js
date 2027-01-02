import gsap from 'gsap';
import * as THREE from 'three';

export const THREE_BG_CONFIG = {
    palette: {
        cream: 0xfffbf4,
        ink: 0x1c1b1b,
        yellow: 0xffd56c,
        teal: 0x60b2ab,
        coral: 0xff7e67,
        sand: 0xfff5d6,
        mint: 0xe5f4f2,
        deepTeal: 0x256d67,
    },
    cameraFov: 44,
    cameraZ: 27,
    maxPixelRatio: 1.25,
    desktopAsteroidCount: 68,
    mobileAsteroidCount: 32,
    desktopBeltCount: 96,
    mobileBeltCount: 44,
    parallaxStrengthX: 1.1,
    parallaxStrengthY: 0.6,
    scrollDampingRate: 6.5,
    pixelsPerScrollUnit: 480,
};

/**
 * Three distinct depth layers for scroll-responsive Cosmic Dust parallax.
 * Each layer's `wrapHeight` and `spreadX` include generous offscreen buffer margins
 * strictly larger than the perspective camera frustum at `zMax` so particles NEVER
 * disappear, clip, or leave blank gaps at scroll top, scroll bottom, or on wide/tall screens.
 */
export const COSMIC_DUST_LAYERS = {
    foreground: {
        name: 'foreground-dust',
        desktopCount: 300,
        mobileCount: 130,
        zMin: -2.5,
        zMax: -11.0,
        sizeMin: 5.2,
        sizeMax: 10.0,
        opacity: 0.76,
        parallaxSpeed: 5.6,
        wrapHeight: 52,
        spreadX: 76,
        driftSpeed: 0.32,
        seed: 91011,
    },
    midground: {
        name: 'midground-dust',
        desktopCount: 720,
        mobileCount: 320,
        zMin: -12.0,
        zMax: -28.0,
        sizeMin: 3.1,
        sizeMax: 6.0,
        opacity: 0.66,
        parallaxSpeed: 2.6,
        wrapHeight: 76,
        spreadX: 118,
        driftSpeed: 0.2,
        seed: 92022,
    },
    background: {
        name: 'background-dust',
        desktopCount: 920,
        mobileCount: 400,
        zMin: -29.0,
        zMax: -56.0,
        sizeMin: 1.8,
        sizeMax: 3.6,
        opacity: 0.54,
        parallaxSpeed: 0.85,
        wrapHeight: 114,
        spreadX: 174,
        driftSpeed: 0.12,
        seed: 93033,
    },
};

export const SCENE_OBJECT_CATALOG = [
    'saturn',
    'earth',
    'moon',
    'mars',
    'jupiter',
    'mini-solar-system',
    'voyager-spacecraft',
    'artificial-satellite',
    'space-station',
    'rocket',
    'meteors',
    'asteroids',
    'asteroid-belt',
    'foreground-dust',
    'midground-dust',
    'background-dust',
    'nebula-clouds',
];

export function computeStarfieldCount(viewportWidth = 1280) {
    const key = viewportWidth < 768 ? 'mobileCount' : 'desktopCount';
    return (
        COSMIC_DUST_LAYERS.foreground[key] +
        COSMIC_DUST_LAYERS.midground[key] +
        COSMIC_DUST_LAYERS.background[key]
    );
}

export function computeParticleCount(viewportWidth = 1280) {
    return viewportWidth < 768 ? THREE_BG_CONFIG.mobileAsteroidCount : THREE_BG_CONFIG.desktopAsteroidCount;
}

/**
 * Computes exact visible perspective frustum half-width and half-height at world depth `z`.
 * Used to guarantee moving objects (Voyager, Rocket, Meteors) ALWAYS enter & exit completely
 * outside the visible viewport before recycling — eliminating mid-screen popping/disappearing.
 */
export function computeVisibleFrustumAtZ(
    z = -15,
    {
        cameraZ = THREE_BG_CONFIG.cameraZ,
        fovDeg = THREE_BG_CONFIG.cameraFov,
        aspect = 16 / 9,
    } = {},
) {
    const distance = Math.max(1, cameraZ - z);
    const halfH = distance * Math.tan(((fovDeg * Math.PI) / 180) * 0.5);
    const halfW = halfH * Math.max(0.4, aspect);
    return {
        halfW: Number(halfW.toFixed(3)),
        halfH: Number(halfH.toFixed(3)),
    };
}

/**
 * Pure deterministic scroll parallax offset per cosmic dust layer.
 * Derived directly from continuous scroll progress (never cumulative), so scrolling down moves forward
 * and scrolling up cleanly reverses back to exact resting positions with zero drift.
 */
export function computeDustLayerOffset(scrollProgress = 0, layerKey = 'midground') {
    const safeProgress = Math.max(0, Number(scrollProgress) || 0);
    const layer = COSMIC_DUST_LAYERS[layerKey] || COSMIC_DUST_LAYERS.midground;
    return Number((safeProgress * layer.parallaxSpeed).toFixed(4));
}

export function computeCameraParallaxTarget(nx = 0, ny = 0, scrollProgress = 0) {
    const clampedX = Math.max(-1, Math.min(1, Number(nx) || 0));
    const clampedY = Math.max(-1, Math.min(1, Number(ny) || 0));
    const clampedScroll = Math.max(0, Math.min(1, Number(scrollProgress) || 0));

    return {
        x: Number((clampedX * THREE_BG_CONFIG.parallaxStrengthX).toFixed(3)),
        y: Number((-clampedY * THREE_BG_CONFIG.parallaxStrengthY - clampedScroll * 1.15).toFixed(3)),
    };
}

function seededRandom(seed) {
    let s = seed >>> 0;
    return () => {
        s = (s * 1664525 + 1013904223) >>> 0;
        return s / 4294967296;
    };
}

function makeCanvasTexture(width, height, drawFn) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        drawFn(ctx, width, height);
    }
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.ClampToEdgeWrapping;
    texture.needsUpdate = true;
    return texture;
}

function createEarthTexture() {
    return makeCanvasTexture(512, 256, (ctx, w, h) => {
        const rand = seededRandom(10101);
        const oceanGrad = ctx.createLinearGradient(0, 0, 0, h);
        oceanGrad.addColorStop(0, '#4FA49D');
        oceanGrad.addColorStop(0.5, '#2E837D');
        oceanGrad.addColorStop(1, '#3E938C');
        ctx.fillStyle = oceanGrad;
        ctx.fillRect(0, 0, w, h);

        const continents = [
            { x: 96, y: 108, rx: 52, ry: 34, rot: -0.25 },
            { x: 145, y: 158, rx: 34, ry: 44, rot: 0.2 },
            { x: 268, y: 92, rx: 64, ry: 36, rot: 0.12 },
            { x: 288, y: 152, rx: 42, ry: 38, rot: -0.1 },
            { x: 386, y: 104, rx: 68, ry: 34, rot: 0.08 },
            { x: 424, y: 174, rx: 32, ry: 22, rot: -0.2 },
        ];

        continents.forEach((c) => {
            ctx.save();
            ctx.translate(c.x, c.y);
            ctx.rotate(c.rot);
            ctx.beginPath();
            for (let a = 0; a < Math.PI * 2; a += 0.35) {
                const wobble = 0.78 + rand() * 0.42;
                const px = Math.cos(a) * c.rx * wobble;
                const py = Math.sin(a) * c.ry * wobble;
                if (a === 0) ctx.moveTo(px, py);
                else ctx.lineTo(px, py);
            }
            ctx.closePath();
            ctx.fillStyle = '#97C983';
            ctx.fill();
            ctx.lineWidth = 3;
            ctx.strokeStyle = 'rgba(28, 27, 27, 0.35)';
            ctx.stroke();

            ctx.beginPath();
            ctx.ellipse(c.rx * 0.12, -c.ry * 0.08, c.rx * 0.45, c.ry * 0.35, 0, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(255, 213, 108, 0.55)';
            ctx.fill();
            ctx.restore();
        });

        ctx.fillStyle = '#FFFBF4';
        ctx.fillRect(0, 0, w, 16);
        ctx.fillRect(0, h - 14, w, 14);
    });
}

function createEarthCloudsTexture() {
    return makeCanvasTexture(512, 256, (ctx, w, h) => {
        const rand = seededRandom(20202);
        ctx.clearRect(0, 0, w, h);
        ctx.fillStyle = 'rgba(255, 251, 244, 0.62)';
        for (let i = 0; i < 42; i++) {
            const x = rand() * w;
            const y = 20 + rand() * (h - 40);
            const rx = 18 + rand() * 44;
            const ry = 4 + rand() * 10;
            ctx.beginPath();
            ctx.ellipse(x, y, rx, ry, (rand() - 0.5) * 0.2, 0, Math.PI * 2);
            ctx.fill();
        }
    });
}

function createSaturnTexture() {
    return makeCanvasTexture(512, 256, (ctx, w, h) => {
        const bands = [
            { stop: 0.0, color: '#E8B85C' },
            { stop: 0.14, color: '#FFF5D6' },
            { stop: 0.28, color: '#FFD56C' },
            { stop: 0.42, color: '#F0AE5A' },
            { stop: 0.52, color: '#FFF5D6' },
            { stop: 0.66, color: '#FFD56C' },
            { stop: 0.78, color: '#E99B58' },
            { stop: 0.9, color: '#F6CA64' },
            { stop: 1.0, color: '#D99E4E' },
        ];
        const grad = ctx.createLinearGradient(0, 0, 0, h);
        bands.forEach((b) => grad.addColorStop(b.stop, b.color));
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);

        ctx.fillStyle = 'rgba(28, 27, 27, 0.08)';
        for (let y = 18; y < h; y += 22) {
            ctx.fillRect(0, y, w, 3);
        }
    });
}

function createSaturnRingTexture() {
    return makeCanvasTexture(256, 32, (ctx, w, h) => {
        ctx.clearRect(0, 0, w, h);
        const stops = [
            [0.0, 'rgba(255, 245, 214, 0.0)'],
            [0.08, 'rgba(255, 245, 214, 0.55)'],
            [0.24, 'rgba(255, 213, 108, 0.9)'],
            [0.44, 'rgba(255, 126, 103, 0.85)'],
            [0.54, 'rgba(28, 27, 27, 0.15)'],
            [0.6, 'rgba(255, 213, 108, 0.88)'],
            [0.78, 'rgba(255, 245, 214, 0.78)'],
            [0.92, 'rgba(255, 126, 103, 0.65)'],
            [0.97, 'rgba(28, 27, 27, 0.75)'],
            [1.0, 'rgba(28, 27, 27, 0.0)'],
        ];
        const grad = ctx.createLinearGradient(0, 0, w, 0);
        stops.forEach(([pos, col]) => grad.addColorStop(pos, col));
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);
    });
}

function createMarsTexture() {
    return makeCanvasTexture(256, 128, (ctx, w, h) => {
        const rand = seededRandom(30303);
        const grad = ctx.createLinearGradient(0, 0, 0, h);
        grad.addColorStop(0, '#F5A58E');
        grad.addColorStop(0.5, '#FF7E67');
        grad.addColorStop(1, '#D85A44');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);

        for (let i = 0; i < 24; i++) {
            const x = rand() * w;
            const y = 14 + rand() * (h - 28);
            const r = 5 + rand() * 14;
            ctx.beginPath();
            ctx.arc(x, y, r, 0, Math.PI * 2);
            ctx.fillStyle = i % 2 === 0 ? 'rgba(166, 56, 38, 0.35)' : 'rgba(255, 213, 108, 0.22)';
            ctx.fill();
        }
        ctx.fillStyle = 'rgba(255, 251, 244, 0.85)';
        ctx.fillRect(0, 0, w, 8);
    });
}

function createJupiterTexture() {
    return makeCanvasTexture(512, 256, (ctx, w, h) => {
        const grad = ctx.createLinearGradient(0, 0, 0, h);
        grad.addColorStop(0, '#E6B87A');
        grad.addColorStop(0.18, '#FFF5D6');
        grad.addColorStop(0.32, '#FF7E67');
        grad.addColorStop(0.46, '#FFD56C');
        grad.addColorStop(0.58, '#FFF5D6');
        grad.addColorStop(0.72, '#D96D52');
        grad.addColorStop(0.86, '#FFD56C');
        grad.addColorStop(1, '#C48A5A');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);

        ctx.save();
        ctx.translate(w * 0.62, h * 0.64);
        ctx.beginPath();
        ctx.ellipse(0, 0, 34, 20, -0.08, 0, Math.PI * 2);
        ctx.fillStyle = '#FF7E67';
        ctx.fill();
        ctx.lineWidth = 4;
        ctx.strokeStyle = '#1C1B1B';
        ctx.stroke();
        ctx.beginPath();
        ctx.ellipse(0, 0, 18, 10, -0.08, 0, Math.PI * 2);
        ctx.fillStyle = '#FFD56C';
        ctx.fill();
        ctx.restore();
    });
}

function createMoonTexture() {
    return makeCanvasTexture(256, 128, (ctx, w, h) => {
        const rand = seededRandom(40404);
        ctx.fillStyle = '#EFEAE0';
        ctx.fillRect(0, 0, w, h);

        for (let i = 0; i < 36; i++) {
            const x = rand() * w;
            const y = 10 + rand() * (h - 20);
            const r = 3 + rand() * 11;
            ctx.beginPath();
            ctx.arc(x, y, r, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(155, 146, 134, 0.45)';
            ctx.fill();
            ctx.lineWidth = 1.5;
            ctx.strokeStyle = 'rgba(28, 27, 27, 0.28)';
            ctx.stroke();
        }
    });
}

function addNeubrutalistOutline(geometry, { outlineScale = 1.06, addEdges = false, edgeThreshold = 15 } = {}) {
    const group = new THREE.Group();
    const hullMat = new THREE.MeshBasicMaterial({
        color: THREE_BG_CONFIG.palette.ink,
        side: THREE.BackSide,
    });
    const hull = new THREE.Mesh(geometry, hullMat);
    hull.scale.setScalar(outlineScale);
    group.add(hull);

    if (addEdges) {
        const edgesGeo = new THREE.EdgesGeometry(geometry, edgeThreshold);
        const edgesMat = new THREE.LineBasicMaterial({
            color: THREE_BG_CONFIG.palette.ink,
            transparent: true,
            opacity: 0.65,
        });
        group.add(new THREE.LineSegments(edgesGeo, edgesMat));
    }
    return group;
}

function createAtmosphereHalo(radius, colorHex, opacity = 0.42) {
    const geo = new THREE.SphereGeometry(radius, 28, 28);
    const mat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        side: THREE.BackSide,
        uniforms: {
            uColor: { value: new THREE.Color(colorHex) },
            uOpacity: { value: opacity },
        },
        vertexShader: /* glsl */ `
            varying vec3 vNormal;
            varying vec3 vViewDir;
            void main() {
                vec4 mvPos = modelViewMatrix * vec4(position, 1.0);
                vNormal = normalize(normalMatrix * normal);
                vViewDir = normalize(-mvPos.xyz);
                gl_Position = projectionMatrix * mvPos;
            }
        `,
        fragmentShader: /* glsl */ `
            uniform vec3 uColor;
            uniform float uOpacity;
            varying vec3 vNormal;
            varying vec3 vViewDir;
            void main() {
                float rim = pow(clamp(1.0 - abs(dot(vNormal, vViewDir)), 0.0, 1.0), 2.2);
                gl_FragColor = vec4(uColor, rim * uOpacity);
            }
        `,
    });
    return new THREE.Mesh(geo, mat);
}

/**
 * 3-LAYER SCROLL-RESPONSIVE COSMIC DUST PARALLAX SYSTEM
 * Uses generous offscreen wrap buffers (`wrapHeight` / `spreadX` >> camera frustum) and
 * `frustumCulled = false` so NO dust layer ever disappears, clips, or fades inside the viewport
 * at scroll top (0), scroll middle, or scroll bottom (1).
 */
function createSingleDustLayer(layerCfg, isCompact, pixelRatio) {
    const count = isCompact ? layerCfg.mobileCount : layerCfg.desktopCount;
    const rand = seededRandom(layerCfg.seed);

    const positions = new Float32Array(count * 3);
    const sizes = new Float32Array(count);
    const phases = new Float32Array(count);
    const speedFactors = new Float32Array(count);
    const colors = new Float32Array(count * 3);

    const paletteColors = [
        new THREE.Color(THREE_BG_CONFIG.palette.ink),
        new THREE.Color(THREE_BG_CONFIG.palette.yellow),
        new THREE.Color(THREE_BG_CONFIG.palette.teal),
        new THREE.Color(THREE_BG_CONFIG.palette.coral),
    ];

    for (let i = 0; i < count; i++) {
        let x = (rand() - 0.5) * layerCfg.spreadX;
        const y = (rand() - 0.5) * layerCfg.wrapHeight;
        if (layerCfg.name === 'foreground-dust' && Math.abs(x) < 7.5 && rand() < 0.5) {
            x += x >= 0 ? 8.5 : -8.5;
        }
        const z = layerCfg.zMin + rand() * (layerCfg.zMax - layerCfg.zMin);

        positions[i * 3] = x;
        positions[i * 3 + 1] = y;
        positions[i * 3 + 2] = z;

        sizes[i] = layerCfg.sizeMin + rand() * (layerCfg.sizeMax - layerCfg.sizeMin);
        phases[i] = rand() * Math.PI * 2;
        speedFactors[i] = 0.84 + rand() * 0.32;

        const pick = rand();
        const col =
            pick < 0.38
                ? paletteColors[0]
                : pick < 0.68
                  ? paletteColors[1]
                  : pick < 0.87
                    ? paletteColors[2]
                    : paletteColors[3];

        colors[i * 3] = col.r;
        colors[i * 3 + 1] = col.g;
        colors[i * 3 + 2] = col.b;
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('aSize', new THREE.BufferAttribute(sizes, 1));
    geometry.setAttribute('aPhase', new THREE.BufferAttribute(phases, 1));
    geometry.setAttribute('aSpeedFactor', new THREE.BufferAttribute(speedFactors, 1));
    geometry.setAttribute('aColor', new THREE.BufferAttribute(colors, 3));

    const material = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        uniforms: {
            uTime: { value: 0 },
            uPixelRatio: { value: pixelRatio },
            uScrollOffset: { value: 0 },
            uScrollVelocity: { value: 0 },
            uParallaxSpeed: { value: layerCfg.parallaxSpeed },
            uWrapHeight: { value: layerCfg.wrapHeight },
            uDriftSpeed: { value: layerCfg.driftSpeed },
            uLayerOpacity: { value: layerCfg.opacity },
        },
        vertexShader: /* glsl */ `
            attribute float aSize;
            attribute float aPhase;
            attribute float aSpeedFactor;
            attribute vec3 aColor;

            uniform float uTime;
            uniform float uPixelRatio;
            uniform float uScrollOffset;
            uniform float uScrollVelocity;
            uniform float uParallaxSpeed;
            uniform float uWrapHeight;
            uniform float uDriftSpeed;
            uniform float uLayerOpacity;

            varying vec3 vColor;
            varying float vAlpha;

            void main() {
                vColor = aColor;
                vec3 pos = position;

                // Continuous, cleanly reversible vertical parallax wrapped strictly in offscreen buffer
                float scrollDelta = uScrollOffset * uParallaxSpeed * aSpeedFactor;
                float ambientY = sin(uTime * uDriftSpeed + aPhase) * 0.26;
                float rawY = pos.y + scrollDelta + ambientY;
                float halfH = uWrapHeight * 0.5;
                pos.y = mod(rawY + halfH, uWrapHeight) - halfH;

                // Subtle lateral organic float + bounded Z depth inertia on scroll
                pos.x += cos(uTime * uDriftSpeed * 0.75 + aPhase * 1.3) * 0.22;
                pos.z += clamp(uScrollVelocity * uParallaxSpeed * 0.05, -0.75, 0.75);

                vec4 mvPosition = modelViewMatrix * vec4(pos, 1.0);
                gl_Position = projectionMatrix * mvPosition;
                gl_PointSize = aSize * uPixelRatio * (27.0 / max(6.0, -mvPosition.z));

                // Edge fade strictly in the far offscreen wrap buffer (92%..100%) so visible screen is 100% full
                float edgeFade = smoothstep(halfH, halfH * 0.92, abs(pos.y));
                float twinkle = 0.68 + 0.32 * sin(uTime * 1.4 + aPhase);
                vAlpha = twinkle * edgeFade * uLayerOpacity;
            }
        `,
        fragmentShader: /* glsl */ `
            varying vec3 vColor;
            varying float vAlpha;

            void main() {
                vec2 uv = gl_PointCoord - vec2(0.5);
                float dCircle = length(uv);
                float dDiamond = abs(uv.x) + abs(uv.y);
                float shape = mix(dCircle, dDiamond * 0.76, 0.45);
                if (shape > 0.48) discard;
                float edge = smoothstep(0.48, 0.18, shape);
                gl_FragColor = vec4(vColor, vAlpha * edge);
            }
        `,
    });

    const points = new THREE.Points(geometry, material);
    points.name = layerCfg.name;
    // Shader-displaced particles must never be prematurely frustum-culled by Three.js
    points.frustumCulled = false;
    return { points, material };
}

function createMultiLayerCosmicDust(isCompact, pixelRatio) {
    const group = new THREE.Group();
    group.name = 'cosmic-dust-parallax';

    const foreground = createSingleDustLayer(COSMIC_DUST_LAYERS.foreground, isCompact, pixelRatio);
    const midground = createSingleDustLayer(COSMIC_DUST_LAYERS.midground, isCompact, pixelRatio);
    const background = createSingleDustLayer(COSMIC_DUST_LAYERS.background, isCompact, pixelRatio);

    group.add(background.points);
    group.add(midground.points);
    group.add(foreground.points);

    const layers = [background, midground, foreground];

    return {
        group,
        setPixelRatio(pr) {
            for (let i = 0; i < layers.length; i++) {
                layers[i].material.uniforms.uPixelRatio.value = pr;
            }
        },
        update(elapsed, scrollUnits, scrollVelocity) {
            for (let i = 0; i < layers.length; i++) {
                const u = layers[i].material.uniforms;
                u.uTime.value = elapsed;
                u.uScrollOffset.value = scrollUnits;
                u.uScrollVelocity.value = scrollVelocity;
            }
        },
    };
}

function createSaturn(scaleMul) {
    const anchor = new THREE.Group();
    const bodyGroup = new THREE.Group();
    anchor.name = 'saturn';
    anchor.add(bodyGroup);

    const planetGeo = new THREE.SphereGeometry(1.7 * scaleMul, 32, 32);
    const planetMat = new THREE.MeshStandardMaterial({
        map: createSaturnTexture(),
        roughness: 0.52,
        metalness: 0.04,
    });
    const planetMesh = new THREE.Mesh(planetGeo, planetMat);
    bodyGroup.add(planetMesh);
    bodyGroup.add(addNeubrutalistOutline(planetGeo, { outlineScale: 1.055 }));

    const innerR = 2.25 * scaleMul;
    const outerR = 3.85 * scaleMul;
    const ringGeo = new THREE.RingGeometry(innerR, outerR, 64);
    const posAttr = ringGeo.attributes.position;
    const uvAttr = ringGeo.attributes.uv;
    const v3 = new THREE.Vector3();
    for (let i = 0; i < posAttr.count; i++) {
        v3.fromBufferAttribute(posAttr, i);
        const r = v3.length();
        uvAttr.setXY(i, (r - innerR) / (outerR - innerR), 0.5);
    }
    const ringMat = new THREE.MeshBasicMaterial({
        map: createSaturnRingTexture(),
        side: THREE.DoubleSide,
        transparent: true,
        opacity: 0.9,
        depthWrite: false,
    });
    const ringMesh = new THREE.Mesh(ringGeo, ringMat);
    ringMesh.rotation.x = Math.PI * 0.48;
    bodyGroup.add(ringMesh);

    const borderGeo = new THREE.TorusGeometry(outerR * 0.96, 0.03 * scaleMul, 8, 64);
    const borderMat = new THREE.MeshBasicMaterial({
        color: THREE_BG_CONFIG.palette.ink,
        transparent: true,
        opacity: 0.55,
    });
    const borderRing = new THREE.Mesh(borderGeo, borderMat);
    borderRing.rotation.x = Math.PI * 0.48;
    bodyGroup.add(borderRing);

    bodyGroup.rotation.set(0.28, -0.2, -0.34);

    return {
        anchor,
        bobTarget: bodyGroup,
        update(dt) {
            planetMesh.rotation.y += dt * 0.14;
            ringMesh.rotation.z -= dt * 0.05;
        },
    };
}

function createEarthWithMoon(scaleMul) {
    const anchor = new THREE.Group();
    const bodyGroup = new THREE.Group();
    anchor.name = 'earth';
    anchor.add(bodyGroup);

    const earthGeo = new THREE.SphereGeometry(1.75 * scaleMul, 32, 32);
    const earthMat = new THREE.MeshStandardMaterial({
        map: createEarthTexture(),
        roughness: 0.56,
        metalness: 0.05,
    });
    const earthMesh = new THREE.Mesh(earthGeo, earthMat);
    earthMesh.rotation.z = 0.41;
    bodyGroup.add(earthMesh);
    bodyGroup.add(addNeubrutalistOutline(earthGeo, { outlineScale: 1.05 }));

    const cloudGeo = new THREE.SphereGeometry(1.79 * scaleMul, 28, 28);
    const cloudMat = new THREE.MeshStandardMaterial({
        map: createEarthCloudsTexture(),
        transparent: true,
        opacity: 0.72,
        depthWrite: false,
        roughness: 0.85,
    });
    const cloudMesh = new THREE.Mesh(cloudGeo, cloudMat);
    bodyGroup.add(cloudMesh);

    bodyGroup.add(createAtmosphereHalo(2.04 * scaleMul, THREE_BG_CONFIG.palette.teal, 0.45));

    const moonOrbitRadius = 3.25 * scaleMul;
    const moonTrackGeo = new THREE.TorusGeometry(moonOrbitRadius, 0.022 * scaleMul, 8, 64);
    const moonTrackMat = new THREE.MeshBasicMaterial({
        color: THREE_BG_CONFIG.palette.ink,
        transparent: true,
        opacity: 0.22,
    });
    const moonTrack = new THREE.Mesh(moonTrackGeo, moonTrackMat);
    moonTrack.rotation.x = Math.PI * 0.44;
    moonTrack.rotation.y = 0.24;
    bodyGroup.add(moonTrack);

    const moonPivot = new THREE.Group();
    moonPivot.rotation.set(0.18, 0, 0.22);
    const moonGeo = new THREE.SphereGeometry(0.46 * scaleMul, 20, 20);
    const moonMat = new THREE.MeshStandardMaterial({
        map: createMoonTexture(),
        roughness: 0.82,
    });
    const moonMesh = new THREE.Mesh(moonGeo, moonMat);
    moonMesh.name = 'moon';
    moonMesh.position.set(moonOrbitRadius, 0, 0);
    moonMesh.add(addNeubrutalistOutline(moonGeo, { outlineScale: 1.08 }));
    moonPivot.add(moonMesh);
    bodyGroup.add(moonPivot);

    return {
        anchor,
        bobTarget: bodyGroup,
        update(dt) {
            earthMesh.rotation.y += dt * 0.16;
            cloudMesh.rotation.y += dt * 0.22;
            moonPivot.rotation.y += dt * 0.34;
            moonMesh.rotation.y += dt * 0.25;
        },
    };
}

function createOtherPlanets(scaleMul) {
    const marsAnchor = new THREE.Group();
    const marsBody = new THREE.Group();
    marsAnchor.name = 'mars';
    marsAnchor.add(marsBody);
    const marsGeo = new THREE.SphereGeometry(1.12 * scaleMul, 28, 28);
    const marsMat = new THREE.MeshStandardMaterial({
        map: createMarsTexture(),
        roughness: 0.72,
    });
    const marsMesh = new THREE.Mesh(marsGeo, marsMat);
    marsBody.add(marsMesh);
    marsBody.add(addNeubrutalistOutline(marsGeo, { outlineScale: 1.06 }));

    const jupiterAnchor = new THREE.Group();
    const jupiterBody = new THREE.Group();
    jupiterAnchor.name = 'jupiter';
    jupiterAnchor.add(jupiterBody);
    const jupGeo = new THREE.SphereGeometry(2.3 * scaleMul, 32, 32);
    const jupMat = new THREE.MeshStandardMaterial({
        map: createJupiterTexture(),
        roughness: 0.5,
    });
    const jupMesh = new THREE.Mesh(jupGeo, jupMat);
    jupiterBody.add(jupMesh);
    jupiterBody.add(addNeubrutalistOutline(jupGeo, { outlineScale: 1.045 }));
    jupiterBody.add(createAtmosphereHalo(2.52 * scaleMul, THREE_BG_CONFIG.palette.yellow, 0.28));

    return {
        marsAnchor,
        marsBob: marsBody,
        jupiterAnchor,
        update(dt) {
            marsMesh.rotation.y += dt * 0.18;
            jupMesh.rotation.y += dt * 0.11;
        },
    };
}

function createMiniSolarSystem(scaleMul) {
    const anchor = new THREE.Group();
    const bodyGroup = new THREE.Group();
    anchor.name = 'mini-solar-system';
    anchor.add(bodyGroup);
    bodyGroup.rotation.set(0.68, -0.22, 0.16);

    const sunGeo = new THREE.SphereGeometry(0.88 * scaleMul, 24, 24);
    const sunMat = new THREE.MeshBasicMaterial({
        color: THREE_BG_CONFIG.palette.yellow,
    });
    const sunMesh = new THREE.Mesh(sunGeo, sunMat);
    bodyGroup.add(sunMesh);
    bodyGroup.add(addNeubrutalistOutline(sunGeo, { outlineScale: 1.07 }));
    bodyGroup.add(createAtmosphereHalo(1.32 * scaleMul, THREE_BG_CONFIG.palette.coral, 0.42));

    const planetSpecs = [
        { orbitR: 1.65, radius: 0.2, color: 0xefeae0, speed: 0.62, phase: 0.4 },
        { orbitR: 2.45, radius: 0.28, color: THREE_BG_CONFIG.palette.yellow, speed: 0.44, phase: 2.1 },
        { orbitR: 3.35, radius: 0.32, color: THREE_BG_CONFIG.palette.teal, speed: 0.31, phase: 4.0 },
        { orbitR: 4.25, radius: 0.25, color: THREE_BG_CONFIG.palette.coral, speed: 0.22, phase: 5.2 },
    ];

    const orbits = [];

    planetSpecs.forEach((spec) => {
        const r = spec.orbitR * scaleMul;
        const trackGeo = new THREE.TorusGeometry(r, 0.02 * scaleMul, 8, 64);
        const trackMat = new THREE.MeshBasicMaterial({
            color: THREE_BG_CONFIG.palette.ink,
            transparent: true,
            opacity: 0.24,
        });
        const track = new THREE.Mesh(trackGeo, trackMat);
        track.rotation.x = Math.PI / 2;
        bodyGroup.add(track);

        const pivot = new THREE.Group();
        pivot.rotation.y = spec.phase;

        const pGeo = new THREE.SphereGeometry(spec.radius * scaleMul, 16, 16);
        const pMat = new THREE.MeshStandardMaterial({
            color: spec.color,
            roughness: 0.45,
        });
        const planet = new THREE.Mesh(pGeo, pMat);
        planet.position.set(r, 0, 0);
        planet.add(addNeubrutalistOutline(pGeo, { outlineScale: 1.12 }));
        pivot.add(planet);

        bodyGroup.add(pivot);
        orbits.push({ pivot, speed: spec.speed });
    });

    return {
        anchor,
        bobTarget: bodyGroup,
        update(dt) {
            for (let i = 0; i < orbits.length; i++) {
                orbits[i].pivot.rotation.y += dt * orbits[i].speed;
            }
        },
    };
}

/**
 * VOYAGER SPACECRAFT — Offscreen-Guaranteed Smooth Recycling Loop
 * Cruises completely past the right frustum boundary + margin before re-entering from
 * completely outside the left frustum boundary (ZERO mid-screen popping or disappearing!).
 */
function createVoyagerSpacecraft(scaleMul) {
    const group = new THREE.Group();
    group.name = 'voyager-spacecraft';
    const s = scaleMul * 0.92;

    const inkMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.ink,
        roughness: 0.45,
        metalness: 0.35,
    });
    const dishMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.cream,
        roughness: 0.4,
        metalness: 0.1,
        side: THREE.DoubleSide,
    });
    const goldMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.yellow,
        roughness: 0.3,
        metalness: 0.45,
    });
    const accentMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.teal,
        roughness: 0.4,
        metalness: 0.2,
    });

    const dishPoints = [];
    for (let i = 0; i <= 10; i++) {
        const t = i / 10;
        dishPoints.push(new THREE.Vector2(t * 1.35 * s, t * t * 0.42 * s));
    }
    const dishGeo = new THREE.LatheGeometry(dishPoints, 28);
    const dish = new THREE.Mesh(dishGeo, dishMat);
    dish.position.y = 0.28 * s;
    group.add(dish);
    group.add(addNeubrutalistOutline(dishGeo, { outlineScale: 1.03 }));

    const rimGeo = new THREE.TorusGeometry(1.35 * s, 0.045 * s, 8, 32);
    const rim = new THREE.Mesh(rimGeo, inkMat);
    rim.rotation.x = Math.PI / 2;
    rim.position.y = 0.7 * s;
    group.add(rim);

    const hornGeo = new THREE.CylinderGeometry(0.11 * s, 0.16 * s, 0.24 * s, 12);
    const horn = new THREE.Mesh(hornGeo, goldMat);
    horn.position.y = 1.02 * s;
    group.add(horn);

    for (let i = 0; i < 3; i++) {
        const angle = (i * Math.PI * 2) / 3;
        const strutGeo = new THREE.CylinderGeometry(0.022 * s, 0.022 * s, 0.92 * s, 6);
        const strut = new THREE.Mesh(strutGeo, inkMat);
        strut.position.set(Math.cos(angle) * 0.42 * s, 0.72 * s, Math.sin(angle) * 0.42 * s);
        strut.rotation.z = Math.cos(angle) * 0.56;
        strut.rotation.x = -Math.sin(angle) * 0.56;
        group.add(strut);
    }

    const busGeo = new THREE.CylinderGeometry(0.62 * s, 0.62 * s, 0.44 * s, 10);
    const bus = new THREE.Mesh(busGeo, inkMat);
    bus.position.y = -0.05 * s;
    group.add(bus);

    const recordGeo = new THREE.CylinderGeometry(0.22 * s, 0.22 * s, 0.04 * s, 20);
    const record = new THREE.Mesh(recordGeo, goldMat);
    record.rotation.z = Math.PI / 2;
    record.position.set(0.63 * s, -0.05 * s, 0);
    group.add(record);

    const rtgBoomGeo = new THREE.CylinderGeometry(0.04 * s, 0.04 * s, 1.85 * s, 8);
    const rtgBoom = new THREE.Mesh(rtgBoomGeo, inkMat);
    rtgBoom.rotation.z = Math.PI * 0.38;
    rtgBoom.position.set(-1.15 * s, -0.42 * s, 0.12 * s);
    group.add(rtgBoom);

    for (let i = 0; i < 3; i++) {
        const canGeo = new THREE.CylinderGeometry(0.11 * s, 0.11 * s, 0.34 * s, 10);
        const can = new THREE.Mesh(canGeo, accentMat);
        can.rotation.z = Math.PI * 0.38;
        can.position.set((-1.15 - i * 0.36) * s, (-0.42 - i * 0.14) * s, 0.12 * s);
        group.add(can);
    }

    const sciBoomGeo = new THREE.CylinderGeometry(0.032 * s, 0.032 * s, 1.65 * s, 8);
    const sciBoom = new THREE.Mesh(sciBoomGeo, inkMat);
    sciBoom.rotation.z = -Math.PI * 0.44;
    sciBoom.position.set(1.12 * s, -0.24 * s, -0.1 * s);
    group.add(sciBoom);

    const scanBoxGeo = new THREE.BoxGeometry(0.36 * s, 0.24 * s, 0.26 * s);
    const scanBox = new THREE.Mesh(scanBoxGeo, goldMat);
    scanBox.position.set(1.92 * s, -0.38 * s, -0.1 * s);
    scanBox.add(addNeubrutalistOutline(scanBoxGeo, { outlineScale: 1.09 }));
    group.add(scanBox);

    const magGeo = new THREE.CylinderGeometry(0.018 * s, 0.025 * s, 2.55 * s, 6);
    const mag = new THREE.Mesh(magGeo, inkMat);
    mag.rotation.x = Math.PI * 0.42;
    mag.position.set(0, -0.35 * s, -1.35 * s);
    group.add(mag);

    [-0.45, 0.45].forEach((spread) => {
        const whipGeo = new THREE.CylinderGeometry(0.012 * s, 0.016 * s, 1.95 * s, 6);
        const whip = new THREE.Mesh(whipGeo, inkMat);
        whip.rotation.z = spread;
        whip.rotation.x = -0.35;
        whip.position.set(spread * 0.9 * s, -1.05 * s, 0.48 * s);
        group.add(whip);
    });

    group.rotation.set(0.32, 0.45, -0.24);

    // Start comfortably visible on first paint, then cruise continuously past offscreen frustum edge
    const depthZ = -14.5;
    let progress = 0.36; // 0 = offscreen left, 1 = offscreen right

    return {
        group,
        update(dt, elapsed, camera) {
            const { halfW, halfH } = computeVisibleFrustumAtZ(depthZ, {
                cameraZ: camera.position.z,
                fovDeg: camera.fov,
                aspect: camera.aspect,
            });
            const margin = 6.5;
            const span = (halfW + margin) * 2;
            const unitsPerSec = 2.6;
            progress = (progress + (unitsPerSec * dt) / Math.max(20, span)) % 1;

            const x = -(halfW + margin) + progress * span;
            const y = halfH * 0.22 + Math.sin(elapsed * 0.35) * 1.25;
            const z = depthZ + Math.cos(elapsed * 0.28) * 1.4;
            group.position.set(x, y, z);
            group.rotation.y = 0.45 + Math.sin(elapsed * 0.42) * 0.25;
            group.rotation.z = -0.22 + Math.cos(elapsed * 0.34) * 0.08;
        },
    };
}

function createArtificialSatellite(scaleMul) {
    const anchor = new THREE.Group();
    const body = new THREE.Group();
    anchor.name = 'artificial-satellite';
    anchor.add(body);
    const s = scaleMul * 0.72;

    const busGeo = new THREE.CylinderGeometry(0.42 * s, 0.42 * s, 0.62 * s, 8);
    const busMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.yellow,
        roughness: 0.32,
        metalness: 0.38,
    });
    const bus = new THREE.Mesh(busGeo, busMat);
    bus.add(addNeubrutalistOutline(busGeo, { outlineScale: 1.08 }));
    body.add(bus);

    const dishGeo = new THREE.ConeGeometry(0.36 * s, 0.22 * s, 16, 1, true);
    const dishMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.cream,
        side: THREE.DoubleSide,
        roughness: 0.4,
    });
    const dish = new THREE.Mesh(dishGeo, dishMat);
    dish.position.set(0, 0.46 * s, 0);
    dish.rotation.x = Math.PI;
    body.add(dish);

    const panelGeo = new THREE.BoxGeometry(1.15 * s, 0.56 * s, 0.04 * s);
    const panelMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.teal,
        roughness: 0.28,
        metalness: 0.24,
    });
    [-1.02, 1.02].forEach((offsetX) => {
        const panel = new THREE.Mesh(panelGeo, panelMat);
        panel.position.set(offsetX * s, 0, 0);
        panel.add(addNeubrutalistOutline(panelGeo, { outlineScale: 1.06, addEdges: true }));
        body.add(panel);
    });

    const beaconGeo = new THREE.SphereGeometry(0.09 * s, 12, 12);
    const beaconMat = new THREE.MeshBasicMaterial({ color: THREE_BG_CONFIG.palette.coral });
    const beacon = new THREE.Mesh(beaconGeo, beaconMat);
    beacon.position.set(0, -0.44 * s, 0);
    body.add(beacon);

    body.rotation.set(0.36, -0.4, 0.28);

    return {
        anchor,
        update(elapsed) {
            body.position.x = Math.sin(elapsed * 0.22) * 1.1;
            body.position.y = Math.cos(elapsed * 0.35) * 0.48;
            body.rotation.y = -0.4 + Math.sin(elapsed * 0.4) * 0.35;
            const pulse = 0.65 + Math.sin(elapsed * 5.2) * 0.35;
            beacon.scale.setScalar(pulse);
        },
    };
}

/**
 * 3D ROCKET — Offscreen-Guaranteed Diagonal Cruise + Particle Exhaust
 * Always enters from completely outside the left frustum edge and exits completely past
 * the right frustum edge before recycling offscreen (ZERO mid-screen disappearing!).
 */
function createRocket(scaleMul) {
    const group = new THREE.Group();
    group.name = 'rocket';
    const s = scaleMul * 0.88;

    const bodyGeo = new THREE.CylinderGeometry(0.38 * s, 0.44 * s, 1.45 * s, 20);
    const bodyMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.cream,
        roughness: 0.35,
    });
    const body = new THREE.Mesh(bodyGeo, bodyMat);
    group.add(body);
    group.add(addNeubrutalistOutline(bodyGeo, { outlineScale: 1.07 }));

    const bandGeo = new THREE.CylinderGeometry(0.415 * s, 0.425 * s, 0.22 * s, 20);
    const bandMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.yellow,
        roughness: 0.35,
    });
    const band = new THREE.Mesh(bandGeo, bandMat);
    band.position.y = -0.32 * s;
    group.add(band);

    const noseGeo = new THREE.ConeGeometry(0.385 * s, 0.85 * s, 20);
    const noseMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.coral,
        roughness: 0.35,
    });
    const nose = new THREE.Mesh(noseGeo, noseMat);
    nose.position.y = 1.15 * s;
    nose.add(addNeubrutalistOutline(noseGeo, { outlineScale: 1.07 }));
    group.add(nose);

    const bezelGeo = new THREE.TorusGeometry(0.18 * s, 0.045 * s, 10, 20);
    const bezelMat = new THREE.MeshBasicMaterial({ color: THREE_BG_CONFIG.palette.ink });
    const bezel = new THREE.Mesh(bezelGeo, bezelMat);
    bezel.position.set(0, 0.22 * s, 0.39 * s);
    group.add(bezel);

    const glassGeo = new THREE.CircleGeometry(0.16 * s, 20);
    const glassMat = new THREE.MeshBasicMaterial({ color: THREE_BG_CONFIG.palette.teal });
    const glass = new THREE.Mesh(glassGeo, glassMat);
    glass.position.set(0, 0.22 * s, 0.4 * s);
    group.add(glass);

    const finShape = new THREE.Shape();
    finShape.moveTo(0, 0);
    finShape.lineTo(0.48 * s, -0.42 * s);
    finShape.lineTo(0.48 * s, -0.78 * s);
    finShape.lineTo(0, -0.58 * s);
    finShape.closePath();

    const finGeo = new THREE.ExtrudeGeometry(finShape, {
        depth: 0.06 * s,
        bevelEnabled: false,
    });
    const finMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.coral,
        roughness: 0.4,
    });

    for (let i = 0; i < 3; i++) {
        const finPivot = new THREE.Group();
        finPivot.rotation.y = (i * Math.PI * 2) / 3;
        const fin = new THREE.Mesh(finGeo, finMat);
        fin.position.set(0.36 * s, -0.18 * s, -0.03 * s);
        fin.add(addNeubrutalistOutline(finGeo, { outlineScale: 1.08, addEdges: true }));
        finPivot.add(fin);
        group.add(finPivot);
    }

    const nozzleGeo = new THREE.CylinderGeometry(0.24 * s, 0.32 * s, 0.26 * s, 16);
    const nozzleMat = new THREE.MeshStandardMaterial({ color: THREE_BG_CONFIG.palette.ink, roughness: 0.5 });
    const nozzle = new THREE.Mesh(nozzleGeo, nozzleMat);
    nozzle.position.y = -0.84 * s;
    group.add(nozzle);

    const flameGeo = new THREE.ConeGeometry(0.24 * s, 0.95 * s, 14);
    const flameMat = new THREE.MeshBasicMaterial({
        color: THREE_BG_CONFIG.palette.yellow,
        transparent: true,
        opacity: 0.9,
    });
    const flame = new THREE.Mesh(flameGeo, flameMat);
    flame.rotation.x = Math.PI;
    flame.position.y = -1.4 * s;
    group.add(flame);

    const trailCount = 26;
    const trailPositions = new Float32Array(trailCount * 3);
    const trailGeo = new THREE.BufferGeometry();
    trailGeo.setAttribute('position', new THREE.BufferAttribute(trailPositions, 3));
    const trailMat = new THREE.PointsMaterial({
        color: THREE_BG_CONFIG.palette.coral,
        size: 0.24 * s,
        transparent: true,
        opacity: 0.68,
        depthWrite: false,
    });
    const trailPoints = new THREE.Points(trailGeo, trailMat);
    trailPoints.frustumCulled = false;
    group.add(trailPoints);

    const depthZ = -15.5;
    let cycleTime = 4.2;
    const activePassDuration = 14.5;
    const offscreenWaitDuration = 6.5;
    const cycleDuration = activePassDuration + offscreenWaitDuration;

    return {
        group,
        update(dt, elapsed, camera) {
            const { halfW, halfH } = computeVisibleFrustumAtZ(depthZ, {
                cameraZ: camera.position.z,
                fovDeg: camera.fov,
                aspect: camera.aspect,
            });
            const marginX = 7.5;
            const marginY = 4.5;

            cycleTime = (cycleTime + dt) % cycleDuration;
            // Clamp p at 1 during offscreen cooldown so rocket parks completely OUTSIDE frustum
            const p = Math.min(1, cycleTime / activePassDuration);

            const startX = -(halfW + marginX);
            const endX = halfW + marginX;
            const startY = -(halfH * 0.68 + marginY);
            const endY = halfH * 0.68 + marginY;

            const x = THREE.MathUtils.lerp(startX, endX, p);
            const y = THREE.MathUtils.lerp(startY, endY, p) + Math.sin(p * Math.PI * 2) * 0.7;
            const z = depthZ + Math.sin(p * Math.PI) * 2.4;

            group.position.set(x, y, z);
            // Align rocket nose cleanly along its actual travel vector
            const angle = Math.atan2(endY - startY, endX - startX) - Math.PI / 2;
            group.rotation.set(0.1, 0.22, angle);

            const pulse = 0.85 + Math.sin(elapsed * 22) * 0.2;
            flame.scale.set(1, pulse, 1);

            for (let i = 0; i < trailCount; i++) {
                const frac = i / trailCount;
                const spread = frac * 0.45 * s;
                trailPositions[i * 3] = Math.sin(elapsed * 14 + i * 1.7) * spread;
                trailPositions[i * 3 + 1] = (-1.35 - frac * 3.2) * s;
                trailPositions[i * 3 + 2] = Math.cos(elapsed * 12 + i * 2.1) * spread;
            }
            trailGeo.attributes.position.needsUpdate = true;
        },
    };
}

function createSpaceStation(scaleMul) {
    const anchor = new THREE.Group();
    const body = new THREE.Group();
    anchor.name = 'space-station';
    anchor.add(body);
    const s = scaleMul * 0.78;

    const moduleMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.cream,
        roughness: 0.4,
    });
    const inkMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.ink,
        roughness: 0.5,
    });
    const solarMat = new THREE.MeshStandardMaterial({
        color: THREE_BG_CONFIG.palette.teal,
        roughness: 0.3,
        metalness: 0.25,
    });

    const coreGeo = new THREE.CylinderGeometry(0.28 * s, 0.28 * s, 1.6 * s, 14);
    const core = new THREE.Mesh(coreGeo, moduleMat);
    core.rotation.z = Math.PI / 2;
    core.add(addNeubrutalistOutline(coreGeo, { outlineScale: 1.08 }));
    body.add(core);

    const nodeGeo = new THREE.SphereGeometry(0.36 * s, 16, 16);
    const node = new THREE.Mesh(
        nodeGeo,
        new THREE.MeshStandardMaterial({ color: THREE_BG_CONFIG.palette.yellow, roughness: 0.35 }),
    );
    node.add(addNeubrutalistOutline(nodeGeo, { outlineScale: 1.09 }));
    body.add(node);

    const trussGeo = new THREE.BoxGeometry(3.4 * s, 0.08 * s, 0.08 * s);
    body.add(new THREE.Mesh(trussGeo, inkMat));

    const wingGeo = new THREE.BoxGeometry(0.75 * s, 1.45 * s, 0.04 * s);
    [-1.25, -0.58, 0.58, 1.25].forEach((offsetX) => {
        const wing = new THREE.Mesh(wingGeo, solarMat);
        wing.position.set(offsetX * s, 0, 0);
        wing.add(addNeubrutalistOutline(wingGeo, { outlineScale: 1.05, addEdges: true }));
        body.add(wing);
    });

    body.rotation.set(0.45, -0.35, 0.22);

    return {
        anchor,
        update(elapsed) {
            body.rotation.y = -0.35 + Math.sin(elapsed * 0.28) * 0.24;
            body.position.y = Math.sin(elapsed * 0.55) * 0.42;
        },
    };
}

function createDisplacedRockGeometry(radius, seed) {
    const rand = seededRandom(seed);
    const geo = new THREE.DodecahedronGeometry(radius, 0);
    const pos = geo.attributes.position;
    const v = new THREE.Vector3();
    for (let i = 0; i < pos.count; i++) {
        v.fromBufferAttribute(pos, i);
        v.multiplyScalar(0.78 + rand() * 0.42);
        pos.setXYZ(i, v.x, v.y, v.z);
    }
    geo.computeVertexNormals();
    return geo;
}

function createAsteroidBelt(isCompact, scaleMul) {
    const count = isCompact ? THREE_BG_CONFIG.mobileBeltCount : THREE_BG_CONFIG.desktopBeltCount;
    const rand = seededRandom(77319);
    const beltGroup = new THREE.Group();
    beltGroup.name = 'asteroid-belt';

    const rockGeo = createDisplacedRockGeometry(0.16 * scaleMul, 1217);
    const rockMat = new THREE.MeshStandardMaterial({
        color: 0xffffff,
        roughness: 0.8,
        flatShading: true,
    });
    const mesh = new THREE.InstancedMesh(rockGeo, rockMat, count);
    mesh.frustumCulled = false;
    const dummy = new THREE.Object3D();
    const beltPalette = [
        new THREE.Color(0xcbc4b8),
        new THREE.Color(0xa69e92),
        new THREE.Color(THREE_BG_CONFIG.palette.yellow),
        new THREE.Color(THREE_BG_CONFIG.palette.coral),
    ];

    const baseR = (isCompact ? 13 : 19.5) * scaleMul;
    for (let i = 0; i < count; i++) {
        const angle = (i / count) * Math.PI * 2 + (rand() - 0.5) * 0.22;
        const r = baseR + (rand() - 0.5) * 3.6;
        const y = (rand() - 0.5) * 1.4;
        dummy.position.set(Math.cos(angle) * r, y, Math.sin(angle) * r);
        dummy.rotation.set(rand() * Math.PI, rand() * Math.PI, rand() * Math.PI);
        dummy.scale.setScalar(0.5 + rand() * 1.1);
        dummy.updateMatrix();
        mesh.setMatrixAt(i, dummy.matrix);
        mesh.setColorAt(i, beltPalette[i % beltPalette.length]);
    }
    mesh.instanceMatrix.needsUpdate = true;
    if (mesh.instanceColor) {
        mesh.instanceColor.needsUpdate = true;
    }
    beltGroup.add(mesh);

    const guideGeo = new THREE.TorusGeometry(baseR, 0.025, 8, 96);
    const guideMat = new THREE.MeshBasicMaterial({
        color: THREE_BG_CONFIG.palette.ink,
        transparent: true,
        opacity: 0.12,
    });
    const guide = new THREE.Mesh(guideGeo, guideMat);
    guide.rotation.x = Math.PI / 2;
    beltGroup.add(guide);

    beltGroup.position.set(0, -0.5, -24);
    beltGroup.rotation.set(0.46, 0.12, -0.24);

    return {
        group: beltGroup,
        update(dt) {
            beltGroup.rotation.y += dt * 0.045;
        },
    };
}

/**
 * 3D METEORS (Offscreen-Guaranteed Diagonal Entry & Exit) + INSTANCED ASTEROIDS
 */
function createMeteorsAndAsteroids(asteroidCount, scaleMul) {
    const group = new THREE.Group();
    group.name = 'meteors-and-asteroids';

    const meteors = [];
    const meteorSpecs = [
        { interval: 12.5, duration: 4.2, delay: 1.5, dirX: -1, zStart: -18, zEnd: -16 },
        { interval: 16.0, duration: 4.6, delay: 7.5, dirX: 1, zStart: -22, zEnd: -20 },
    ];

    meteorSpecs.forEach((spec, idx) => {
        const mGroup = new THREE.Group();
        mGroup.name = `meteor-${idx}`;

        const rockGeo = createDisplacedRockGeometry(0.32 * scaleMul, 700 + idx * 17);
        const rockMat = new THREE.MeshStandardMaterial({
            color: THREE_BG_CONFIG.palette.coral,
            emissive: THREE_BG_CONFIG.palette.yellow,
            emissiveIntensity: 0.35,
            roughness: 0.7,
            flatShading: true,
        });
        const rock = new THREE.Mesh(rockGeo, rockMat);
        rock.add(addNeubrutalistOutline(rockGeo, { outlineScale: 1.12 }));
        mGroup.add(rock);

        const tailCount = 24;
        const tailPositions = new Float32Array(tailCount * 3);
        const tailColors = new Float32Array(tailCount * 3);
        const colHead = new THREE.Color(THREE_BG_CONFIG.palette.yellow);
        const colTail = new THREE.Color(THREE_BG_CONFIG.palette.coral);
        const tmpCol = new THREE.Color();

        const tailDir = new THREE.Vector3(-spec.dirX * 0.84, 0.54, 0).normalize();
        for (let i = 0; i < tailCount; i++) {
            const frac = i / tailCount;
            tailPositions[i * 3] = tailDir.x * frac * 4.4;
            tailPositions[i * 3 + 1] = tailDir.y * frac * 4.4;
            tailPositions[i * 3 + 2] = 0;
            tmpCol.lerpColors(colHead, colTail, frac);
            tailColors[i * 3] = tmpCol.r;
            tailColors[i * 3 + 1] = tmpCol.g;
            tailColors[i * 3 + 2] = tmpCol.b;
        }

        const tailGeo = new THREE.BufferGeometry();
        tailGeo.setAttribute('position', new THREE.BufferAttribute(tailPositions, 3));
        tailGeo.setAttribute('color', new THREE.BufferAttribute(tailColors, 3));
        const tailMat = new THREE.PointsMaterial({
            size: 0.24 * scaleMul,
            vertexColors: true,
            transparent: true,
            opacity: 0.82,
            depthWrite: false,
        });
        const tailPoints = new THREE.Points(tailGeo, tailMat);
        tailPoints.frustumCulled = false;
        mGroup.add(tailPoints);

        group.add(mGroup);
        meteors.push({ mGroup, rock, spec, timer: spec.delay });
    });

    const rand = seededRandom(55123);
    const astGeo = createDisplacedRockGeometry(0.24 * scaleMul, 909);
    const astMat = new THREE.MeshStandardMaterial({
        color: 0xffffff,
        roughness: 0.78,
        flatShading: true,
    });
    const instancedAsteroids = new THREE.InstancedMesh(astGeo, astMat, asteroidCount);
    instancedAsteroids.name = 'asteroids';
    instancedAsteroids.frustumCulled = false;

    const astPalette = [
        new THREE.Color(0xd5cec2),
        new THREE.Color(0xb8afa2),
        new THREE.Color(THREE_BG_CONFIG.palette.yellow),
        new THREE.Color(THREE_BG_CONFIG.palette.coral),
        new THREE.Color(THREE_BG_CONFIG.palette.teal),
    ];

    const astData = [];
    const dummy = new THREE.Object3D();

    for (let i = 0; i < asteroidCount; i++) {
        let x = (rand() - 0.5) * 62;
        let y = (rand() - 0.5) * 38;
        if (Math.abs(x) < 9 && Math.abs(y) < 6 && rand() < 0.65) {
            x += x >= 0 ? 10 : -10;
        }
        const z = -6 - rand() * 32;
        const scale = 0.45 + rand() * 1.15;

        astData.push({
            x,
            y,
            z,
            scale,
            speed: 0.15 + rand() * 0.35,
            amp: 0.2 + rand() * 0.55,
            phase: rand() * Math.PI * 2,
            rotX: (rand() - 0.5) * 0.9,
            rotY: (rand() - 0.5) * 0.9,
        });

        dummy.position.set(x, y, z);
        dummy.scale.setScalar(scale);
        dummy.updateMatrix();
        instancedAsteroids.setMatrixAt(i, dummy.matrix);
        instancedAsteroids.setColorAt(i, astPalette[i % astPalette.length]);
    }
    instancedAsteroids.instanceMatrix.needsUpdate = true;
    if (instancedAsteroids.instanceColor) {
        instancedAsteroids.instanceColor.needsUpdate = true;
    }
    group.add(instancedAsteroids);

    let asteroidAcc = 0;
    let cachedAspect = -1;
    const cachedMeteorFrustums = meteors.map(() => ({ halfW: 20, halfH: 12 }));

    return {
        group,
        update(dt, elapsed, camera) {
            const aspectChanged = Math.abs(camera.aspect - cachedAspect) > 0.001;
            if (aspectChanged) {
                cachedAspect = camera.aspect;
            }

            for (let i = 0; i < meteors.length; i++) {
                const m = meteors[i];
                if (aspectChanged) {
                    cachedMeteorFrustums[i] = computeVisibleFrustumAtZ(m.spec.zStart, {
                        cameraZ: camera.position.z,
                        fovDeg: camera.fov,
                        aspect: camera.aspect,
                    });
                }
                const { halfW, halfH } = cachedMeteorFrustums[i];
                const marginX = 9;
                const marginY = 6;
                const startX = -m.spec.dirX * (halfW + marginX);
                const endX = m.spec.dirX * (halfW + marginX);
                const startY = halfH + marginY;
                const endY = -(halfH + marginY);

                m.timer = (m.timer + dt) % m.spec.interval;
                // Park smoothly at offscreen endpoint during cooldown (never pops inside viewport!)
                const t = Math.min(1, m.timer / m.spec.duration);
                m.mGroup.position.set(
                    THREE.MathUtils.lerp(startX, endX, t),
                    THREE.MathUtils.lerp(startY, endY, t),
                    THREE.MathUtils.lerp(m.spec.zStart, m.spec.zEnd, t),
                );
                m.rock.rotation.x += dt * 4.2;
                m.rock.rotation.y += dt * 3.1;
            }

            // Throttle 68 instanced asteroid matrix uploads to ~30Hz (indistinguishable for slow drift, halves CPU+GPU bus load)
            asteroidAcc += dt;
            if (elapsed > 0 && asteroidAcc < 0.033) {
                return;
            }
            asteroidAcc = 0;

            for (let i = 0; i < astData.length; i++) {
                const a = astData[i];
                dummy.position.set(
                    a.x + Math.sin(elapsed * a.speed + a.phase) * a.amp,
                    a.y + Math.cos(elapsed * a.speed * 0.8 + a.phase) * a.amp,
                    a.z,
                );
                dummy.rotation.set(elapsed * a.rotX + a.phase, elapsed * a.rotY, 0);
                dummy.scale.setScalar(a.scale);
                dummy.updateMatrix();
                instancedAsteroids.setMatrixAt(i, dummy.matrix);
            }
            instancedAsteroids.instanceMatrix.needsUpdate = true;
        },
    };
}

function createNebulaCloudTexture(colorAHex, colorBHex, seed) {
    return makeCanvasTexture(256, 256, (ctx, w, h) => {
        const rand = seededRandom(Math.round(seed * 10000));
        const colA = new THREE.Color(colorAHex);
        const colB = new THREE.Color(colorBHex);
        const rgba = (col, alpha) =>
            `rgba(${Math.round(col.r * 255)}, ${Math.round(col.g * 255)}, ${Math.round(col.b * 255)}, ${alpha})`;

        ctx.clearRect(0, 0, w, h);

        // Pre-bake layered soft nebula puffs ONCE on CPU instead of running 8-octave FBM noise per pixel at 60fps
        for (let i = 0; i < 14; i++) {
            const cx = w * (0.24 + rand() * 0.52);
            const cy = h * (0.24 + rand() * 0.52);
            const radius = w * (0.16 + rand() * 0.24);
            const pick = i % 2 === 0 ? colA : colB;
            const grad = ctx.createRadialGradient(cx, cy, radius * 0.08, cx, cy, radius);
            grad.addColorStop(0, rgba(pick, 0.34));
            grad.addColorStop(0.5, rgba(pick, 0.14));
            grad.addColorStop(1, rgba(pick, 0));
            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.arc(cx, cy, radius, 0, Math.PI * 2);
            ctx.fill();
        }
    });
}

function createNebulaClouds() {
    const group = new THREE.Group();
    group.name = 'nebula-clouds';

    const specs = [
        { pos: [16, 7.5, -34], size: [34, 26], a: THREE_BG_CONFIG.palette.yellow, b: THREE_BG_CONFIG.palette.coral, opacity: 0.24, seed: 1.3 },
        { pos: [-17, -3.5, -38], size: [36, 28], a: THREE_BG_CONFIG.palette.teal, b: THREE_BG_CONFIG.palette.mint, opacity: 0.25, seed: 4.9 },
        { pos: [4, -12, -42], size: [38, 24], a: THREE_BG_CONFIG.palette.coral, b: THREE_BG_CONFIG.palette.yellow, opacity: 0.18, seed: 8.6 },
    ];

    const clouds = [];
    specs.forEach((s) => {
        const geo = new THREE.PlaneGeometry(s.size[0], s.size[1], 1, 1);
        const mat = new THREE.MeshBasicMaterial({
            map: createNebulaCloudTexture(s.a, s.b, s.seed),
            transparent: true,
            opacity: s.opacity,
            depthWrite: false,
        });
        const mesh = new THREE.Mesh(geo, mat);
        mesh.position.set(s.pos[0], s.pos[1], s.pos[2]);
        mesh.frustumCulled = false;
        group.add(mesh);
        clouds.push({ mesh, baseX: s.pos[0], baseY: s.pos[1], seed: s.seed });
    });

    return {
        group,
        update(elapsed, scrollProgress) {
            group.position.y = scrollProgress * 0.75;
            for (let i = 0; i < clouds.length; i++) {
                const c = clouds[i];
                c.mesh.position.x = c.baseX + Math.sin(elapsed * 0.08 + c.seed) * 0.85;
                c.mesh.position.y = c.baseY + Math.cos(elapsed * 0.06 + c.seed) * 0.55;
            }
        },
    };
}

export function disposeThreeScene(scene, renderer) {
    if (scene) {
        scene.traverse((obj) => {
            if (obj.geometry && typeof obj.geometry.dispose === 'function') {
                obj.geometry.dispose();
            }
            if (obj.material) {
                const materials = Array.isArray(obj.material) ? obj.material : [obj.material];
                materials.forEach((mat) => {
                    if (!mat) {
                        return;
                    }
                    Object.values(mat).forEach((val) => {
                        if (val && typeof val.dispose === 'function' && val.isTexture) {
                            val.dispose();
                        }
                    });
                    if (typeof mat.dispose === 'function') {
                        mat.dispose();
                    }
                });
            }
        });
        scene.clear();
    }

    if (renderer) {
        renderer.dispose();
        if (renderer.domElement?.parentNode) {
            renderer.domElement.parentNode.removeChild(renderer.domElement);
        }
    }
}

export function mountThreeSpaceBackground(container) {
    if (!container || typeof window === 'undefined' || typeof document === 'undefined') {
        return null;
    }

    const reducedMotion =
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const initialWidth = Math.max(container.clientWidth || window.innerWidth || 1280, 320);
    const initialHeight = Math.max(container.clientHeight || window.innerHeight || 720, 320);
    const isCompact = initialWidth < 768;
    const scaleMul = isCompact ? 0.72 : 1;

    const scene = new THREE.Scene();

    const camera = new THREE.PerspectiveCamera(
        THREE_BG_CONFIG.cameraFov,
        initialWidth / initialHeight,
        0.1,
        200,
    );
    camera.position.set(0, 0, THREE_BG_CONFIG.cameraZ);

    const rawDpr = window.devicePixelRatio || 1;
    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            // Skip heavy 4x MSAA on HiDPI/scaled laptop displays & compact screens to prevent iGPU frame drops
            antialias: !isCompact && rawDpr < 1.2,
            alpha: true,
            powerPreference: 'high-performance',
            stencil: false,
        });
    } catch {
        return null;
    }

    const pixelRatio = Math.min(rawDpr, THREE_BG_CONFIG.maxPixelRatio);
    renderer.setPixelRatio(pixelRatio);
    renderer.setSize(initialWidth, initialHeight, false);
    renderer.setClearColor(0x000000, 0);
    renderer.outputColorSpace = THREE.SRGBColorSpace;

    const canvas = renderer.domElement;
    canvas.dataset.sonexThreeCanvas = '1';
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.width = '100%';
    canvas.style.height = '100%';
    canvas.style.display = 'block';
    canvas.style.pointerEvents = 'none';

    container.querySelectorAll('canvas[data-sonex-three-canvas]').forEach((el) => el.remove());
    container.appendChild(canvas);

    const ambientLight = new THREE.AmbientLight(THREE_BG_CONFIG.palette.cream, 0.92);
    scene.add(ambientLight);

    const sunLight = new THREE.DirectionalLight(0xfff6dd, 1.75);
    sunLight.position.set(22, 16, 20);
    scene.add(sunLight);

    const rimLight = new THREE.DirectionalLight(THREE_BG_CONFIG.palette.teal, 0.72);
    rimLight.position.set(-20, -12, 10);
    scene.add(rimLight);

    const coralAccentLight = new THREE.PointLight(THREE_BG_CONFIG.palette.coral, 0.7, 70);
    coralAccentLight.position.set(14, -10, 12);
    scene.add(coralAccentLight);

    // 3-Layer Scroll-Responsive Cosmic Dust
    const cosmicDust = createMultiLayerCosmicDust(isCompact, pixelRatio);
    scene.add(cosmicDust.group);

    // Background Nebula + Asteroid Belt
    const nebulaClouds = createNebulaClouds();
    scene.add(nebulaClouds.group);

    const asteroidBelt = createAsteroidBelt(isCompact, scaleMul);
    scene.add(asteroidBelt.group);

    // Hero Celestial Bodies & Spacecraft
    const saturn = createSaturn(scaleMul);
    scene.add(saturn.anchor);

    const earth = createEarthWithMoon(scaleMul);
    scene.add(earth.anchor);

    const otherPlanets = createOtherPlanets(scaleMul);
    scene.add(otherPlanets.marsAnchor);
    scene.add(otherPlanets.jupiterAnchor);

    const miniSolarSystem = createMiniSolarSystem(scaleMul);
    scene.add(miniSolarSystem.anchor);

    const voyager = createVoyagerSpacecraft(scaleMul);
    scene.add(voyager.group);

    const artificialSatellite = createArtificialSatellite(scaleMul);
    scene.add(artificialSatellite.anchor);

    const rocket = createRocket(scaleMul);
    scene.add(rocket.group);

    const spaceStation = createSpaceStation(scaleMul);
    scene.add(spaceStation.anchor);

    const meteorsAndAsteroids = createMeteorsAndAsteroids(computeParticleCount(initialWidth), scaleMul);
    scene.add(meteorsAndAsteroids.group);

    /**
     * Positions all celestial anchors proportionally within the live camera frustum
     * so no planet or station ever gets clipped offscreen on resize or narrow viewports.
     */
    const positionCelestialAnchors = () => {
        const opts = { cameraZ: camera.position.z, fovDeg: camera.fov, aspect: camera.aspect };

        const fSaturn = computeVisibleFrustumAtZ(-11, opts);
        saturn.anchor.position.set(fSaturn.halfW * 0.68, fSaturn.halfH * 0.48, -11);

        const fEarth = computeVisibleFrustumAtZ(-10.5, opts);
        earth.anchor.position.set(-fEarth.halfW * 0.72, fEarth.halfH * 0.1, -10.5);

        const fMars = computeVisibleFrustumAtZ(-8.5, opts);
        otherPlanets.marsAnchor.position.set(-fMars.halfW * 0.72, -fMars.halfH * 0.52, -8.5);

        const fJupiter = computeVisibleFrustumAtZ(-22, opts);
        otherPlanets.jupiterAnchor.position.set(-fJupiter.halfW * 0.64, fJupiter.halfH * 0.56, -22);

        const fSolar = computeVisibleFrustumAtZ(-15.5, opts);
        miniSolarSystem.anchor.position.set(fSolar.halfW * 0.58, -fSolar.halfH * 0.48, -15.5);

        const fSat = computeVisibleFrustumAtZ(-16, opts);
        artificialSatellite.anchor.position.set(fSat.halfW * 0.34, fSat.halfH * 0.56, -16);

        const fStation = computeVisibleFrustumAtZ(-16.5, opts);
        spaceStation.anchor.position.set(-fStation.halfW * 0.34, fStation.halfH * 0.54, -16.5);
    };

    positionCelestialAnchors();

    // GSAP floating bob strictly on inner bobTarget groups (never fights responsive anchor positioning!)
    const gsapCtx = !reducedMotion
        ? gsap.context(() => {
              gsap.to(saturn.bobTarget.position, {
                  y: 0.55,
                  duration: 5.2,
                  repeat: -1,
                  yoyo: true,
                  ease: 'sine.inOut',
              });
              gsap.to(earth.bobTarget.position, {
                  y: -0.5,
                  duration: 6.0,
                  repeat: -1,
                  yoyo: true,
                  ease: 'sine.inOut',
              });
              gsap.to(otherPlanets.marsBob.position, {
                  y: 0.45,
                  duration: 4.8,
                  repeat: -1,
                  yoyo: true,
                  ease: 'sine.inOut',
              });
              gsap.to(miniSolarSystem.bobTarget.position, {
                  y: 0.4,
                  duration: 5.8,
                  repeat: -1,
                  yoyo: true,
                  ease: 'sine.inOut',
              });
          })
        : null;

    // Authoritative main-workspace scroll state:
    // - scrollUnits (scrollY / pixelsPerScrollUnit) drives smooth, continuous dust wrap-around
    // - scrollProgress [0..1] drives safe bounded camera/nebula depth shift (never extreme at top/bottom)
    let targetScrollUnits = 0;
    let smoothedScrollUnits = 0;
    let targetScrollProgress = 0;
    let smoothedScrollProgress = 0;
    let scrollVelocity = 0;
    let hasExternalScrollFeed = false;

    let pointerNx = 0;
    let pointerNy = 0;
    let currentCamX = 0;
    let currentCamY = 0;
    let isTabHidden = document.hidden;
    let destroyed = false;
    let elapsed = 0;
    let pausedUntil = 0;
    let lowPowerMode = Boolean(document.querySelector('[data-sonex-main][data-viewport-chat="1"]'));
    let lowPowerFrameAcc = 0;
    let activeContainer = container;
    let lastWidth = initialWidth;
    let lastHeight = initialHeight;
    let lastPixelRatio = pixelRatio;

    const onPointerMove = (event) => {
        if (reducedMotion || isTabHidden || lowPowerMode) {
            return;
        }
        const vw = window.innerWidth || 1;
        const vh = window.innerHeight || 1;
        pointerNx = (event.clientX / vw - 0.5) * 2;
        pointerNy = (event.clientY / vh - 0.5) * 2;
    };

    const onPointerLeave = () => {
        pointerNx = 0;
        pointerNy = 0;
    };

    const onVisibilityChange = () => {
        isTabHidden = document.hidden;
    };

    window.addEventListener('pointermove', onPointerMove, { passive: true });
    document.addEventListener('pointerleave', onPointerLeave, { passive: true });
    document.addEventListener('visibilitychange', onVisibilityChange);

    let resizeObserver = null;
    const handleResize = () => {
        if (destroyed) {
            return;
        }
        const host = activeContainer || container;
        const w = Math.max(host?.clientWidth || window.innerWidth || 1280, 320);
        const h = Math.max(host?.clientHeight || window.innerHeight || 720, 320);
        const pr = Math.min(window.devicePixelRatio || 1, THREE_BG_CONFIG.maxPixelRatio);
        // Avoid expensive GPU framebuffer reallocation when dimensions & DPR have not changed (e.g. SPA reattach)
        if (w === lastWidth && h === lastHeight && pr === lastPixelRatio) {
            return;
        }
        lastWidth = w;
        lastHeight = h;
        lastPixelRatio = pr;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setPixelRatio(pr);
        renderer.setSize(w, h, false);
        cosmicDust.setPixelRatio(pr);
        positionCelestialAnchors();
        if (reducedMotion) {
            renderer.render(scene, camera);
        }
    };

    if (typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(handleResize);
        resizeObserver.observe(container);
    } else {
        window.addEventListener('resize', handleResize, { passive: true });
    }

    // Position moving actors cleanly before initial render
    voyager.update(0, 0, camera);
    rocket.update(0, 0, camera);
    meteorsAndAsteroids.update(0, 0, camera);
    renderer.render(scene, camera);

    const onTicker = (_time, deltaTime) => {
        if (destroyed || isTabHidden) {
            return;
        }
        if (pausedUntil > 0) {
            const now =
                typeof performance !== 'undefined' && typeof performance.now === 'function'
                    ? performance.now()
                    : Date.now();
            if (now < pausedUntil) {
                return;
            }
            pausedUntil = 0;
        }

        const rawDt = Math.min(0.05, Math.max(0.001, (deltaTime || 16.67) / 1000));
        if (lowPowerMode) {
            // On full-viewport chat pages (/chat, /assistant), cap background WebGL to ~15fps to keep GPU 100% free for chat scroll
            lowPowerFrameAcc += rawDt;
            if (lowPowerFrameAcc < 0.066) {
                return;
            }
            const dt = Math.min(0.08, lowPowerFrameAcc);
            lowPowerFrameAcc = 0;
            elapsed += dt;
            cosmicDust.update(elapsed, 0, 0);
            nebulaClouds.update(elapsed, 0);
            asteroidBelt.update(dt);
            saturn.update(dt);
            earth.update(dt);
            otherPlanets.update(dt);
            miniSolarSystem.update(dt);
            voyager.update(dt, elapsed, camera);
            artificialSatellite.update(elapsed);
            rocket.update(dt, elapsed, camera);
            spaceStation.update(elapsed);
            meteorsAndAsteroids.update(dt, elapsed, camera);
            renderer.render(scene, camera);
            return;
        }

        const dt = rawDt;
        elapsed += dt;

        if (!hasExternalScrollFeed) {
            const rawScroll = Math.max(0, window.scrollY || 0);
            const maxScroll = Math.max(0, (document.documentElement.scrollHeight || 0) - (window.innerHeight || 1));
            targetScrollUnits = rawScroll / THREE_BG_CONFIG.pixelsPerScrollUnit;
            targetScrollProgress = maxScroll > 4 ? Math.min(1, rawScroll / maxScroll) : 0;
        }

        const prevUnits = smoothedScrollUnits;
        const alpha = 1 - Math.exp(-dt * THREE_BG_CONFIG.scrollDampingRate);
        smoothedScrollUnits += (targetScrollUnits - smoothedScrollUnits) * alpha;
        smoothedScrollProgress += (targetScrollProgress - smoothedScrollProgress) * alpha;

        const instantVel = (smoothedScrollUnits - prevUnits) / dt;
        scrollVelocity += (instantVel - scrollVelocity) * Math.min(1, dt * 8);

        cosmicDust.update(elapsed, smoothedScrollUnits, scrollVelocity);
        nebulaClouds.update(elapsed, smoothedScrollProgress);
        asteroidBelt.update(dt);
        saturn.update(dt);
        earth.update(dt);
        otherPlanets.update(dt);
        miniSolarSystem.update(dt);
        voyager.update(dt, elapsed, camera);
        artificialSatellite.update(elapsed);
        rocket.update(dt, elapsed, camera);
        spaceStation.update(elapsed);
        meteorsAndAsteroids.update(dt, elapsed, camera);

        const target = computeCameraParallaxTarget(pointerNx, pointerNy, smoothedScrollProgress);
        currentCamX += (target.x - currentCamX) * 0.045;
        currentCamY += (target.y - currentCamY) * 0.045;

        camera.position.x = currentCamX;
        camera.position.y = currentCamY;
        camera.lookAt(0, -smoothedScrollProgress * 0.58, -14);

        renderer.render(scene, camera);
    };

    if (!reducedMotion) {
        gsap.ticker.add(onTicker);
    }

    return {
        canvas,
        scene,
        camera,
        renderer,
        setScrollState({ progress = undefined, scroll = 0, limit = 0 } = {}) {
            if (destroyed) {
                return;
            }
            hasExternalScrollFeed = true;
            const safeScroll = Math.max(0, Number(scroll) || 0);
            const safeLimit = Math.max(0, Number(limit) || 0);
            targetScrollUnits = safeScroll / THREE_BG_CONFIG.pixelsPerScrollUnit;
            targetScrollProgress =
                safeLimit <= 4
                    ? 0
                    : typeof progress === 'number' && Number.isFinite(progress)
                      ? Math.min(1, Math.max(0, progress))
                      : Math.min(1, safeScroll / safeLimit);

            if (reducedMotion) {
                smoothedScrollUnits = targetScrollUnits;
                smoothedScrollProgress = targetScrollProgress;
                cosmicDust.update(elapsed, smoothedScrollUnits, 0);
                renderer.render(scene, camera);
            }
        },
        resetScrollState() {
            // Smoothly damp back toward 0 on route change (never snaps/blinks)
            targetScrollUnits = 0;
            targetScrollProgress = 0;
            if (reducedMotion) {
                smoothedScrollUnits = 0;
                smoothedScrollProgress = 0;
                cosmicDust.update(elapsed, 0, 0);
                renderer.render(scene, camera);
            }
        },
        pauseFor(durationMs = 450) {
            if (destroyed || reducedMotion) {
                return;
            }
            const ms = Math.max(0, Math.min(2000, Number(durationMs) || 0));
            const now =
                typeof performance !== 'undefined' && typeof performance.now === 'function'
                    ? performance.now()
                    : Date.now();
            pausedUntil = Math.max(pausedUntil, now + ms);
        },
        resume() {
            pausedUntil = 0;
        },
        setLowPowerMode(enabled) {
            lowPowerMode = Boolean(enabled);
            lowPowerFrameAcc = 0;
            if (lowPowerMode) {
                pointerNx = 0;
                pointerNy = 0;
            }
        },
        reattach(nextContainer) {
            if (destroyed || !nextContainer || canvas.parentNode === nextContainer) {
                return;
            }
            activeContainer = nextContainer;
            nextContainer.querySelectorAll('canvas[data-sonex-three-canvas]').forEach((el) => {
                if (el !== canvas) {
                    el.remove();
                }
            });
            nextContainer.appendChild(canvas);
            if (resizeObserver) {
                resizeObserver.disconnect();
                resizeObserver.observe(nextContainer);
            }
            handleResize();
        },
        destroy() {
            if (destroyed) {
                return;
            }
            destroyed = true;
            gsap.ticker.remove(onTicker);
            gsapCtx?.revert();
            resizeObserver?.disconnect();
            window.removeEventListener('resize', handleResize);
            window.removeEventListener('pointermove', onPointerMove);
            document.removeEventListener('pointerleave', onPointerLeave);
            document.removeEventListener('visibilitychange', onVisibilityChange);
            disposeThreeScene(scene, renderer);
        },
    };
}
