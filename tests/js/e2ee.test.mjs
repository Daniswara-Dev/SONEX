import test from 'node:test';
import assert from 'node:assert/strict';
import {
    SonexE2EE,
    createE2eeRoomController,
    decodeEncryptedContent,
    encodeEncryptedContent,
} from '../../resources/js/e2ee.js';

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

test('message context menu supports info, reply, edit re-encryption, IV-based re-decryption, and delete', async () => {
    const storage = createMemoryStorage();
    const scope = 'freelancer_99';
    await SonexE2EE.ensureIdentity(scope, storage);
    SonexE2EE.generateRoomKeyBase64(scope, storage);

    const original = await SonexE2EE.encryptMessage(scope, 'Halo versi awal', storage);
    const edited = await SonexE2EE.encryptMessage(scope, 'Halo versi revisi', storage);

    let sentReplyId = null;
    let editedArgs = null;
    const deletedCalls = [];
    const undoCalls = [];
    const finalizedIds = [];

    const controller = createE2eeRoomController(
        {
            role: 'freelancer',
            scope,
            projectId: 99,
            myStoredPublicKey: null,
            roomInitialized: true,
            pendingDevices: [],
            messages: [
                { id: 10, sender_role: 'freelancer', ciphertext: original.ciphertext, iv: original.iv },
            ],
        },
        { storage, undoDurationMs: 40 }
    );

    controller.$wire = {
        async publishPublicKey() {},
        async sendEncryptedMessage(ct, iv, replyId = null) {
            sentReplyId = replyId;
            return 11;
        },
        async editEncryptedMessage(id, ct, iv) {
            editedArgs = { id, ct, iv };
            return true;
        },
        async deleteMessage(id, scopeChoice) {
            deletedCalls.push({ id, scopeChoice });
            return true;
        },
        async undoDeleteMessage(id, scopeChoice) {
            undoCalls.push({ id, scopeChoice });
            return true;
        },
        async finalizeDeleteForEveryone(id) {
            finalizedIds.push(id);
        },
    };

    await controller.syncCryptoAndDecrypt(controller.lastState);
    assert.equal(controller.decryptedMap[10], 'Halo versi awal');

    // Re-sync with edited message (new IV) must re-decrypt live
    await controller.syncCryptoAndDecrypt({
        ...controller.lastState,
        messages: [
            { id: 10, sender_role: 'freelancer', ciphertext: edited.ciphertext, iv: edited.iv },
        ],
    });
    assert.equal(controller.decryptedMap[10], 'Halo versi revisi');

    // Open context menu -> Info pesan
    const meta = {
        id: 10,
        canModify: true,
        canDelete: true,
        canDeleteForEveryone: true,
        isDeletedForEveryone: false,
        senderName: 'Raka',
        sentAt: '25 Des 2026, 23:20',
        readStatus: 'Terkirim',
        editedAt: null,
    };
    controller.openMessageMenu({ clientX: 500, clientY: 300 }, meta);
    assert.equal(controller.contextMenu.id, 10);
    controller.openMessageInfo();
    assert.equal(controller.contextMenu, null);
    assert.equal(controller.infoModal.preview, 'Halo versi revisi');
    controller.closeMessageInfo();

    // Open context menu -> Balas -> sendEncrypted passes replyToMessageId
    controller.openMessageMenu({ clientX: 500, clientY: 300 }, meta);
    controller.startReply();
    assert.equal(controller.replyingTo.id, 10);
    controller.draft = 'Siap, saya cek ya';
    await controller.sendEncrypted();
    assert.equal(sentReplyId, 10);
    assert.equal(controller.replyingTo, null);

    // Open context menu -> Edit -> sendEncrypted calls editEncryptedMessage with fresh ciphertext/IV
    controller.openMessageMenu({ clientX: 500, clientY: 300 }, meta);
    controller.startEdit();
    assert.equal(controller.editingMessage.id, 10);
    assert.equal(controller.draft, 'Halo versi revisi');
    controller.draft = 'Halo versi final';
    await controller.sendEncrypted();
    assert.equal(editedArgs.id, 10);
    assert.equal(controller.decryptedMap[10], 'Halo versi final');
    assert.equal(controller.editingMessage, null);

    // Open context menu -> Hapus -> opens deleteModal -> choose 'me' -> shows undoToast -> undo restores!
    controller.openMessageMenu({ clientX: 500, clientY: 300 }, meta);
    controller.openDeleteModal();
    assert.equal(controller.deleteModal.id, 10);
    assert.equal(controller.deleteModal.canDeleteForEveryone, true);

    await controller.executeDeleteMessage('me');
    assert.deepEqual(deletedCalls[0], { id: 10, scopeChoice: 'me' });
    assert.equal(controller.decryptedMap[10], undefined);
    assert.equal(controller.undoToast.scope, 'me');
    assert.equal(controller.undoToast.messageId, 10);

    // Undo within window cancels timer and calls undoDeleteMessage
    const undone = await controller.undoDelete();
    assert.equal(undone, true);
    assert.deepEqual(undoCalls[0], { id: 10, scopeChoice: 'me' });
    assert.equal(controller.undoToast, null);

    // Delete for everyone -> wait until undo window expires -> calls finalizeDeleteForEveryone automatically
    controller.openMessageMenu({ clientX: 500, clientY: 300 }, meta);
    controller.openDeleteModal();
    await controller.executeDeleteMessage('everyone');
    assert.deepEqual(deletedCalls[1], { id: 10, scopeChoice: 'everyone' });
    assert.equal(controller.undoToast.scope, 'everyone');

    await new Promise((r) => setTimeout(r, 70));
    assert.equal(controller.undoToast, null);
    assert.deepEqual(finalizedIds, [10]);

    // Peer message only allows 'me' (blocks 'everyone')
    controller.openMessageMenu({ clientX: 500, clientY: 300 }, {
        id: 20,
        canModify: false,
        canDelete: true,
        canDeleteForEveryone: false,
        isDeletedForEveryone: false,
        senderName: 'Klien',
    });
    controller.openDeleteModal();
    assert.equal(controller.deleteModal.canDeleteForEveryone, false);
    const blocked = await controller.executeDeleteMessage('everyone');
    assert.equal(blocked, false);
    controller.closeDeleteModal();
});

test('E2EE binary attachment encryptBytes/decryptBytes round-trip and envelope preserves metadata on caption edit', async () => {
    const storage = createMemoryStorage();
    const scope = 'freelancer_105';
    await SonexE2EE.ensureIdentity(scope, storage);
    SonexE2EE.generateRoomKeyBase64(scope, storage);

    const sampleBytes = new Uint8Array([0x25, 0x50, 0x44, 0x46, 0x2d, 0x31, 0x2e, 0x37, 0x0a]);
    const encrypted = await SonexE2EE.encryptBytes(scope, sampleBytes, storage);
    assert.ok(encrypted.encryptedBytes instanceof Uint8Array);
    assert.ok(encrypted.iv.length > 8);

    const decrypted = await SonexE2EE.decryptBytes(scope, encrypted.encryptedBytes, encrypted.iv, storage);
    assert.deepEqual(decrypted, sampleBytes);

    const attMeta = { name: 'kontrak-awal.pdf', mime: 'application/pdf', size: 204800, kind: 'document' };
    const encoded = encodeEncryptedContent('Berikut draf kontraknya ya', attMeta);
    const decoded = decodeEncryptedContent(encoded);
    assert.equal(decoded.caption, 'Berikut draf kontraknya ya');
    assert.deepEqual(decoded.attachment, attMeta);

    // Plain message without attachment decodes cleanly as caption only
    const plainDecoded = decodeEncryptedContent('Halo biasa');
    assert.equal(plainDecoded.caption, 'Halo biasa');
    assert.equal(plainDecoded.attachment, null);
});

test('optimistic pendingOutgoing bubble appears while network lags and restores draft on send failure', async () => {
    const storage = createMemoryStorage();
    const scope = 'freelancer_106';
    await SonexE2EE.ensureIdentity(scope, storage);
    SonexE2EE.generateRoomKeyBase64(scope, storage);

    let observedPendingDuringRequest = null;
    let shouldFail = true;

    const controller = createE2eeRoomController(
        {
            role: 'freelancer',
            scope,
            projectId: 106,
            myStoredPublicKey: null,
            roomInitialized: true,
            pendingDevices: [],
            messages: [],
        },
        { storage }
    );

    controller.$wire = {
        async publishPublicKey() {},
        async sendEncryptedMessage() {
            observedPendingDuringRequest = controller.pendingOutgoing
                ? { ...controller.pendingOutgoing }
                : null;
            if (shouldFail) {
                throw new Error('Jaringan sedang lambat');
            }
            return 77;
        },
    };

    await controller.syncCryptoAndDecrypt(controller.lastState);

    // 1. Failed send -> shows pendingOutgoing while in flight, then restores draft & clears pendingOutgoing
    controller.draft = 'Pesan saat jaringan ngelag';
    await controller.sendEncrypted();
    assert.equal(observedPendingDuringRequest?.text, 'Pesan saat jaringan ngelag');
    assert.equal(controller.pendingOutgoing, null);
    assert.equal(controller.draft, 'Pesan saat jaringan ngelag');
    assert.match(controller.e2eeError || '', /Jaringan sedang lambat/);

    // 2. Retry succeeds -> clears pendingOutgoing and draft cleanly
    shouldFail = false;
    await controller.sendEncrypted();
    assert.equal(controller.pendingOutgoing, null);
    assert.equal(controller.draft, '');
    assert.equal(controller.decryptedMap[77], 'Pesan saat jaringan ngelag');
});

test('user can keep sending multiple queued messages while previous message is still loading on slow network', async () => {
    const storage = createMemoryStorage();
    const scope = 'freelancer_107';
    await SonexE2EE.ensureIdentity(scope, storage);
    SonexE2EE.generateRoomKeyBase64(scope, storage);

    const resolvers = [];
    const deliveredTexts = [];
    let nextId = 200;

    const controller = createE2eeRoomController(
        {
            role: 'freelancer',
            scope,
            projectId: 107,
            myStoredPublicKey: null,
            roomInitialized: true,
            pendingDevices: [],
            messages: [],
        },
        { storage }
    );

    controller.$wire = {
        async publishPublicKey() {},
        async sendEncryptedMessage(ct, iv) {
            const plain = await SonexE2EE.decryptMessage(scope, ct, iv, storage);
            await new Promise((r) => resolvers.push(r));
            deliveredTexts.push(plain);
            return nextId++;
        },
    };

    await controller.syncCryptoAndDecrypt(controller.lastState);

    // Send 1st message (stays pending on slow network)
    controller.draft = 'Pesan pertama';
    const firstPromise = controller.sendEncrypted();

    // Immediately send 2nd message while 1st is still in-flight!
    controller.draft = 'Pesan kedua';
    const secondPromise = controller.sendEncrypted();

    assert.equal(controller.pendingOutgoingQueue.length, 2);
    assert.equal(controller.pendingOutgoingQueue[0].text, 'Pesan pertama');
    assert.equal(controller.pendingOutgoingQueue[1].text, 'Pesan kedua');
    assert.equal(controller.draft, '');

    // Wait a tick for 1st send to hit wire, then resolve 1st -> 2nd starts -> resolve 2nd
    await new Promise((r) => setTimeout(r, 10));
    resolvers.shift()();
    await firstPromise;
    assert.equal(controller.pendingOutgoingQueue.length, 1);

    await new Promise((r) => setTimeout(r, 10));
    resolvers.shift()();
    await secondPromise;

    assert.equal(controller.pendingOutgoingQueue.length, 0);
    assert.deepEqual(deliveredTexts, ['Pesan pertama', 'Pesan kedua']);
});
