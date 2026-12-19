import test from 'node:test';
import assert from 'node:assert/strict';
import { SonexE2EE, createE2eeRoomController } from '../../resources/js/e2ee.js';

function createMemoryStorage() {
    const store = new Map();
    return {
        getItem(k) {
            return store.has(k) ? store.get(k) : null;
        },
        setItem(k, v) {
            store.set(k, String(v));
        },
        removeItem(k) {
            store.delete(k);
        },
        clear() {
            store.clear();
        },
    };
}

test('SEC-02: freelancer recovers automatically when localStorage is cleared on an already-initialized room', async () => {
    // 1. Original browser creates a room key and wraps it for original freelancer keypair
    const oldStorage = createMemoryStorage();
    const oldFreelancer = await SonexE2EE.ensureIdentity('freelancer_1', oldStorage);
    const clientStorage = createMemoryStorage();
    const clientId = await SonexE2EE.ensureIdentity('client_10', clientStorage);
    const oldRoomKey = SonexE2EE.generateRoomKeyBase64('freelancer_1', oldStorage);
    const staleWrapped = await SonexE2EE.wrapRoomKeyForPeer(
        clientId.privateJwk,
        oldFreelancer.publicKeyJson,
        oldRoomKey
    );

    // 2. Freelancer clears localStorage (new empty storage) while roomInitialized=true & stale wrap exists
    const freshStorage = createMemoryStorage();
    let publishedKey = null;
    let resetKeysCalledWith = null;

    const controller = createE2eeRoomController(
        {
            role: 'freelancer',
            scope: 'freelancer_1',
            projectId: 1,
            myStoredPublicKey: oldFreelancer.publicKeyJson,
            roomInitialized: true,
            incomingWrappedKey: staleWrapped.encryptedRoomKey,
            incomingWrapIv: staleWrapped.iv,
            incomingWrappedByPublicKey: clientId.publicKeyJson,
            pendingDevices: [],
            messages: [],
        },
        { storage: freshStorage }
    );

    controller.$wire = {
        async publishPublicKey(k) {
            publishedKey = k;
        },
        async resetE2eeRoomKeys(k) {
            resetKeysCalledWith = k;
        },
        async storeWrappedKeyForDevice() {},
    };

    await controller.syncCryptoAndDecrypt(controller.lastState);

    // Must recover: e2eeReady=true, fresh room key generated, warning shown, server reset called
    assert.equal(controller.e2eeReady, true);
    assert.ok(SonexE2EE.getRoomKeyBase64('freelancer_1', freshStorage));
    assert.notEqual(SonexE2EE.getRoomKeyBase64('freelancer_1', freshStorage), oldRoomKey);
    assert.ok(publishedKey);
    assert.equal(resetKeysCalledWith, publishedKey);
    assert.match(controller.e2eeWarning || '', /Kunci E2EE lama tidak ditemukan/i);
});

test('SEC-03: client detects and blocks server-side freelancer public key swap via TOFU pinning', async () => {
    const clientStorage = createMemoryStorage();
    const legitFreelancerStorage = createMemoryStorage();
    const attackerStorage = createMemoryStorage();

    const legitFreelancer = await SonexE2EE.ensureIdentity('freelancer_1', legitFreelancerStorage);
    const attacker = await SonexE2EE.ensureIdentity('attacker_1', attackerStorage);

    let wrappedForPeer = null;

    const controller = createE2eeRoomController(
        {
            role: 'client',
            scope: 'client_5',
            projectId: 1,
            myStoredPublicKey: null,
            roomInitialized: false,
            incomingWrappedKey: null,
            incomingWrapIv: null,
            incomingWrappedByPublicKey: null,
            needsWrapForFreelancer: false,
            freelancerPublicKey: legitFreelancer.publicKeyJson,
            messages: [],
        },
        { storage: clientStorage }
    );

    controller.$wire = {
        async publishPublicKey() {},
        async storeWrappedKeyForFreelancer(enc, iv, pub) {
            wrappedForPeer = { enc, iv, pub };
        },
    };

    // First visit: pins legitimate freelancer public key
    await controller.syncCryptoAndDecrypt(controller.lastState);
    assert.equal(controller.peerKeyAlert, null);
    assert.equal(controller.peerFingerprint, legitFreelancer.fingerprint);

    // Second visit: compromised server swaps freelancerPublicKey to attacker's key
    await controller.syncCryptoAndDecrypt({
        ...controller.lastState,
        needsWrapForFreelancer: true,
        freelancerPublicKey: attacker.publicKeyJson,
    });

    // Must raise TOFU alert and refuse to wrap room key to attacker
    assert.ok(controller.peerKeyAlert);
    assert.equal(controller.peerKeyAlert.expectedFingerprint, legitFreelancer.fingerprint);
    assert.equal(controller.peerKeyAlert.receivedFingerprint, attacker.fingerprint);
    assert.equal(wrappedForPeer, null);

    // Only after explicit human confirmation does wrapping proceed
    await controller.confirmPeerKeyChange();
    assert.equal(controller.peerKeyAlert, null);
    assert.ok(wrappedForPeer);
});
