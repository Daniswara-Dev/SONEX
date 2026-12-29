import assert from 'node:assert/strict';
import test from 'node:test';
import * as THREE from 'three';

import {
    destroyThreeBackground,
    initThreeBackground,
    isWebGLAvailable,
} from '../../resources/js/three-bg-loader.js';
import {
    COSMIC_DUST_LAYERS,
    SCENE_OBJECT_CATALOG,
    THREE_BG_CONFIG,
    computeCameraParallaxTarget,
    computeDustLayerOffset,
    computeParticleCount,
    computeStarfieldCount,
    computeVisibleFrustumAtZ,
    disposeThreeScene,
    mountThreeSpaceBackground,
} from '../../resources/js/three-space-bg.js';

test('THREE_BG_CONFIG preserves SONEX Space x Neubrutalism palette and caps GPU pixel ratio', () => {
    assert.equal(THREE_BG_CONFIG.palette.cream, 0xfffbf4);
    assert.equal(THREE_BG_CONFIG.palette.ink, 0x1c1b1b);
    assert.equal(THREE_BG_CONFIG.palette.yellow, 0xffd56c);
    assert.equal(THREE_BG_CONFIG.palette.teal, 0x60b2ab);
    assert.equal(THREE_BG_CONFIG.palette.coral, 0xff7e67);
    assert.ok(THREE_BG_CONFIG.maxPixelRatio > 1 && THREE_BG_CONFIG.maxPixelRatio <= 2);
});

test('SCENE_OBJECT_CATALOG registers all required Outer Space Exploration 3D elements and 3 cosmic dust layers', () => {
    const required = [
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
    required.forEach((name) => {
        assert.ok(SCENE_OBJECT_CATALOG.includes(name), `Missing required 3D object: ${name}`);
    });
});

test('3-layer cosmic dust enforces distinct depths, sizes, scroll-based parallax speeds, and full offscreen frustum buffers', () => {
    const { foreground, midground, background } = COSMIC_DUST_LAYERS;

    // Strict depth ordering (foreground closest to camera, background farthest)
    assert.ok(foreground.zMax > midground.zMin);
    assert.ok(midground.zMax > background.zMin);

    // Distinct particle sizes (foreground largest, background smallest)
    assert.ok(foreground.sizeMax > midground.sizeMax);
    assert.ok(midground.sizeMax > background.sizeMax);

    // Distinct scroll parallax speeds
    assert.ok(foreground.parallaxSpeed > midground.parallaxSpeed);
    assert.ok(midground.parallaxSpeed > background.parallaxSpeed);

    // Scroll down & reverse scroll up are deterministic and reversible (zero cumulative drift)
    const fgMid = computeDustLayerOffset(0.5, 'foreground');
    const mgMid = computeDustLayerOffset(0.5, 'midground');
    const bgMid = computeDustLayerOffset(0.5, 'background');
    assert.ok(fgMid > mgMid && mgMid > bgMid);

    assert.equal(computeDustLayerOffset(0, 'foreground'), 0);
    assert.equal(computeDustLayerOffset(0, 'midground'), 0);
    assert.equal(computeDustLayerOffset(0, 'background'), 0);
    assert.equal(computeDustLayerOffset(1, 'foreground'), foreground.parallaxSpeed);
    assert.equal(computeDustLayerOffset(0.5, 'foreground'), fgMid);

    // Every dust layer wrapHeight and spreadX must strictly exceed the visible frustum at its farthest depth
    // across standard 16:9 and ultrawide 21:9 aspect ratios so particles NEVER pop or vanish inside viewport.
    for (const aspect of [16 / 9, 21 / 9]) {
        for (const [layerName, layer] of Object.entries(COSMIC_DUST_LAYERS)) {
            const frustum = computeVisibleFrustumAtZ(layer.zMin, {
                cameraZ: THREE_BG_CONFIG.cameraZ,
                fovDeg: THREE_BG_CONFIG.cameraFov,
                aspect,
            });
            const visibleHeight = frustum.halfH * 2;
            const visibleWidth = frustum.halfW * 2;
            assert.ok(
                layer.wrapHeight > visibleHeight * 1.15,
                `${layerName} wrapHeight (${layer.wrapHeight}) must exceed visible frustum height (${visibleHeight.toFixed(1)}) with offscreen buffer`,
            );
            assert.ok(
                layer.spreadX > visibleWidth * 1.05,
                `${layerName} spreadX (${layer.spreadX}) must cover visible frustum width (${visibleWidth.toFixed(1)}) at aspect ${aspect.toFixed(2)}`,
            );
        }
    }
});

test('starfield/cosmic dust and instanced asteroid counts scale down cleanly for mobile viewports', () => {
    assert.equal(computeStarfieldCount(1440), 1940);
    assert.equal(computeStarfieldCount(390), 850);
    assert.equal(computeParticleCount(1440), 68);
    assert.equal(computeParticleCount(390), 32);
});

test('computeCameraParallaxTarget clamps pointer and scroll inputs to comfortable subtle bounds', () => {
    const center = computeCameraParallaxTarget(0, 0, 0);
    assert.deepEqual(center, { x: 0, y: 0 });

    const extreme = computeCameraParallaxTarget(10, -10, 5);
    assert.equal(extreme.x, THREE_BG_CONFIG.parallaxStrengthX);
    assert.ok(Math.abs(extreme.y) <= THREE_BG_CONFIG.parallaxStrengthY + 1.45);
});

test('disposeThreeScene releases all geometries, materials, textures, and renderer GPU resources', () => {
    const scene = new THREE.Scene();
    const geo = new THREE.SphereGeometry(1, 12, 12);
    const fakeTex = { isTexture: true, disposed: false, dispose() { this.disposed = true; } };
    const mat = new THREE.MeshBasicMaterial({ color: 0xffd56c });
    mat.map = fakeTex;
    let geoDisposed = false;
    let matDisposed = false;
    let rendererDisposed = false;

    const origGeoDispose = geo.dispose.bind(geo);
    geo.dispose = () => {
        geoDisposed = true;
        origGeoDispose();
    };
    const origMatDispose = mat.dispose.bind(mat);
    mat.dispose = () => {
        matDisposed = true;
        origMatDispose();
    };

    scene.add(new THREE.Mesh(geo, mat));

    const fakeRenderer = {
        dispose: () => {
            rendererDisposed = true;
        },
        domElement: null,
    };

    disposeThreeScene(scene, fakeRenderer);

    assert.equal(geoDisposed, true);
    assert.equal(matDisposed, true);
    assert.equal(fakeTex.disposed, true);
    assert.equal(rendererDisposed, true);
    assert.equal(scene.children.length, 0);
});

test('three-bg-loader and mountThreeSpaceBackground are safe to call in non-DOM environments', async () => {
    assert.equal(isWebGLAvailable(), false);
    assert.equal(mountThreeSpaceBackground(null), null);
    assert.equal(await initThreeBackground(), null);
    assert.doesNotThrow(() => destroyThreeBackground());
});
