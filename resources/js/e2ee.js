/**
 * SONEX End-to-End Encryption (E2EE) Engine with TOFU Key Pinning & Recovery
 * Uses native Web Crypto API:
 *  - ECDH (NIST P-256) for device key agreement (Private Key stays in browser localStorage)
 *  - SHA-256 key derivation for room-key wrapping & public-key fingerprints
 *  - AES-256-GCM (96-bit random IV) for authenticated message encryption
 *  - Trust-on-First-Use (TOFU) peer public key pinning: alerts & blocks key wrapping if peer key changes
 */

import { renderSafeMarkdown } from './markdown.js';

const encoder = new TextEncoder();
const decoder = new TextDecoder();

function getCrypto() {
    if (typeof globalThis !== 'undefined' && globalThis.crypto && globalThis.crypto.subtle) {
        return globalThis.crypto;
    }
    return null;
}

function getStorage(storageOverride = null) {
    if (storageOverride) {
        return storageOverride;
    }
    if (typeof window !== 'undefined' && window.localStorage) {
        return window.localStorage;
    }
    return null;
}

function bytesToBase64(bytes) {
    let binary = '';
    const view = bytes instanceof Uint8Array ? bytes : new Uint8Array(bytes);
    for (let i = 0; i < view.byteLength; i++) {
        binary += String.fromCharCode(view[i]);
    }
    return btoa(binary);
}

function base64ToBytes(base64) {
    const binary = atob(base64);
    const out = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
        out[i] = binary.charCodeAt(i);
    }
    return out;
}

function canonicalPublicJwkString(publicKeyJson) {
    const jwk = typeof publicKeyJson === 'string' ? JSON.parse(publicKeyJson) : publicKeyJson;
    if (!jwk || jwk.kty !== 'EC' || jwk.crv !== 'P-256' || !jwk.x || !jwk.y) {
        throw new Error('Format public key ECDH P-256 tidak valid.');
    }
    return JSON.stringify({ crv: jwk.crv, kty: jwk.kty, x: jwk.x, y: jwk.y });
}

const IDENTITY_PREFIX = 'sonex_e2ee_id_v1_';
const ROOM_KEY_PREFIX = 'sonex_e2ee_rk_v1_';
const PIN_PREFIX = 'sonex_e2ee_pin_v1_';
export const ATTACHMENT_ENVELOPE_PREFIX = '__SONEX_ATT_V1__:';
const UPLOAD_CHUNK_BYTES = Math.floor(1.5 * 1024 * 1024); // 1.5 MB per chunk

// In-memory-only plaintext, CryptoKey & blob URL caches per tab & scope (never written to localStorage/server).
// Survives Livewire morphs or project switching within the same tab without losing decrypted bubbles.
const memoryDecryptedCache = new Map();
const memoryIvCache = new Map();
const memoryAttachmentSourceCache = new Map();
const memoryAttachmentStateCache = new Map();
const memoryAesKeyCache = new Map(); // key: `${scope}:${roomKeyBase64}` -> Promise<CryptoKey>

export function encodeEncryptedContent(caption, attachmentMeta = null) {
    const cleanCaption = typeof caption === 'string' ? caption : '';
    if (!attachmentMeta) {
        return cleanCaption;
    }

    return ATTACHMENT_ENVELOPE_PREFIX + JSON.stringify({
        caption: cleanCaption,
        attachment: {
            name: String(attachmentMeta.name || 'lampiran'),
            mime: String(attachmentMeta.mime || 'application/octet-stream'),
            size: Number(attachmentMeta.size || 0),
            kind: String(attachmentMeta.kind || 'document'),
        },
    });
}

export function decodeEncryptedContent(rawText) {
    if (typeof rawText === 'string' && rawText.startsWith(ATTACHMENT_ENVELOPE_PREFIX)) {
        try {
            const parsed = JSON.parse(rawText.slice(ATTACHMENT_ENVELOPE_PREFIX.length));
            if (parsed && typeof parsed === 'object' && parsed.attachment) {
                return {
                    caption: typeof parsed.caption === 'string' ? parsed.caption : '',
                    attachment: {
                        name: String(parsed.attachment.name || 'lampiran'),
                        mime: String(parsed.attachment.mime || 'application/octet-stream'),
                        size: Number(parsed.attachment.size || 0),
                        kind: String(parsed.attachment.kind || 'document'),
                    },
                };
            }
        } catch (_) {
            // Fall back to plain string if malformed.
        }
    }

    return {
        caption: typeof rawText === 'string' ? rawText : '',
        attachment: null,
    };
}

export function formatFileSize(bytes) {
    const num = Number(bytes || 0);
    if (num < 1024) return `${num} B`;
    if (num < 1024 * 1024) return `${(num / 1024).toFixed(1)} KB`;
    return `${(num / (1024 * 1024)).toFixed(1)} MB`;
}

export function detectAttachmentKind(file, requestedCategory = 'document') {
    const mime = String(file?.type || '').toLowerCase();
    if (requestedCategory === 'media') {
        if (mime.startsWith('image/')) return 'image';
        if (mime.startsWith('video/')) return 'video';
        const name = String(file?.name || '').toLowerCase();
        if (/\.(jpe?g|png|webp|gif)$/.test(name)) return 'image';
        if (/\.(mp4|webm|mov)$/.test(name)) return 'video';
    }
    return 'document';
}

export const SonexE2EE = {
    isSupported() {
        return getCrypto() !== null;
    },

    async computeFingerprint(publicKeyJson) {
        const cryptoApi = getCrypto();
        if (!cryptoApi || !publicKeyJson) {
            return null;
        }
        const canonical = canonicalPublicJwkString(publicKeyJson);
        const digest = await cryptoApi.subtle.digest('SHA-256', encoder.encode(canonical));
        const bytes = new Uint8Array(digest).slice(0, 8);
        const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, '0').toUpperCase()).join('');
        return hex.match(/.{1,4}/g).join('-');
    },

    async verifyPinnedPeerKey(pinScope, peerPublicKeyJson, storageOverride = null) {
        const storage = getStorage(storageOverride);
        const canonical = canonicalPublicJwkString(peerPublicKeyJson);
        const fingerprint = await this.computeFingerprint(canonical);

        if (!storage) {
            return { status: 'trusted', fingerprint, expectedFingerprint: fingerprint, receivedFingerprint: fingerprint };
        }

        const storageKey = PIN_PREFIX + pinScope;
        const existingRaw = storage.getItem(storageKey);

        if (!existingRaw) {
            storage.setItem(storageKey, JSON.stringify({ canonical, fingerprint, pinnedAt: Date.now() }));
            return { status: 'pinned', fingerprint, expectedFingerprint: fingerprint, receivedFingerprint: fingerprint };
        }

        try {
            const parsed = JSON.parse(existingRaw);
            if (parsed && parsed.canonical === canonical) {
                return { status: 'trusted', fingerprint, expectedFingerprint: parsed.fingerprint || fingerprint, receivedFingerprint: fingerprint };
            }
            return {
                status: 'changed',
                fingerprint,
                expectedFingerprint: parsed?.fingerprint || 'UNKNOWN',
                receivedFingerprint: fingerprint,
                receivedPublicKeyJson: peerPublicKeyJson,
            };
        } catch (_) {
            storage.setItem(storageKey, JSON.stringify({ canonical, fingerprint, pinnedAt: Date.now() }));
            return { status: 'pinned', fingerprint, expectedFingerprint: fingerprint, receivedFingerprint: fingerprint };
        }
    },

    async acceptPinnedPeerKey(pinScope, peerPublicKeyJson, storageOverride = null) {
        const storage = getStorage(storageOverride);
        const canonical = canonicalPublicJwkString(peerPublicKeyJson);
        const fingerprint = await this.computeFingerprint(canonical);

        if (storage) {
            storage.setItem(PIN_PREFIX + pinScope, JSON.stringify({ canonical, fingerprint, pinnedAt: Date.now() }));
        }

        return { status: 'trusted', fingerprint };
    },

    async ensureIdentity(scope, storageOverride = null) {
        const cryptoApi = getCrypto();
        if (!cryptoApi) {
            throw new Error('Browser tidak mendukung Web Crypto API (HTTPS/localhost diperlukan).');
        }

        const storage = getStorage(storageOverride);
        const storageKey = IDENTITY_PREFIX + scope;
        const raw = storage ? storage.getItem(storageKey) : null;

        if (raw) {
            try {
                const parsed = JSON.parse(raw);
                if (parsed && parsed.publicJwk && parsed.privateJwk) {
                    const publicKeyJson = JSON.stringify(parsed.publicJwk);
                    return {
                        publicJwk: parsed.publicJwk,
                        privateJwk: parsed.privateJwk,
                        publicKeyJson,
                        fingerprint: await this.computeFingerprint(publicKeyJson),
                    };
                }
            } catch (_) {
                // regenerate below
            }
        }

        const keyPair = await cryptoApi.subtle.generateKey(
            { name: 'ECDH', namedCurve: 'P-256' },
            true,
            ['deriveBits']
        );

        const publicJwk = await cryptoApi.subtle.exportKey('jwk', keyPair.publicKey);
        const privateJwk = await cryptoApi.subtle.exportKey('jwk', keyPair.privateKey);
        const publicKeyJson = JSON.stringify(publicJwk);

        if (storage) {
            storage.setItem(storageKey, JSON.stringify({ publicJwk, privateJwk }));
        }

        return {
            publicJwk,
            privateJwk,
            publicKeyJson,
            fingerprint: await this.computeFingerprint(publicKeyJson),
        };
    },

    getRoomKeyBase64(scope, storageOverride = null) {
        const storage = getStorage(storageOverride);
        return storage ? (storage.getItem(ROOM_KEY_PREFIX + scope) || null) : null;
    },

    setRoomKeyBase64(scope, base64Key, storageOverride = null) {
        const storage = getStorage(storageOverride);
        if (storage) {
            storage.setItem(ROOM_KEY_PREFIX + scope, base64Key);
        }
    },

    generateRoomKeyBase64(scope, storageOverride = null) {
        const existing = this.getRoomKeyBase64(scope, storageOverride);
        if (existing) {
            return existing;
        }
        return this.resetRoomKeyBase64(scope, storageOverride);
    },

    resetRoomKeyBase64(scope, storageOverride = null) {
        const cryptoApi = getCrypto();
        if (!cryptoApi) {
            throw new Error('Web Crypto API tidak tersedia.');
        }
        const bytes = cryptoApi.getRandomValues(new Uint8Array(32));
        const b64 = bytesToBase64(bytes);
        this.setRoomKeyBase64(scope, b64, storageOverride);
        return b64;
    },

    async importAesKey(rawBytes) {
        const cryptoApi = getCrypto();
        return cryptoApi.subtle.importKey(
            'raw',
            rawBytes,
            { name: 'AES-GCM', length: 256 },
            false,
            ['encrypt', 'decrypt']
        );
    },

    async deriveWrappingKey(myPrivateJwk, peerPublicKeyJson) {
        const cryptoApi = getCrypto();
        const peerJwk = typeof peerPublicKeyJson === 'string'
            ? JSON.parse(peerPublicKeyJson)
            : peerPublicKeyJson;

        const privKey = await cryptoApi.subtle.importKey(
            'jwk',
            myPrivateJwk,
            { name: 'ECDH', namedCurve: 'P-256' },
            false,
            ['deriveBits']
        );

        const pubKey = await cryptoApi.subtle.importKey(
            'jwk',
            peerJwk,
            { name: 'ECDH', namedCurve: 'P-256' },
            false,
            []
        );

        const sharedBits = await cryptoApi.subtle.deriveBits(
            { name: 'ECDH', public: pubKey },
            privKey,
            256
        );

        const domainBytes = encoder.encode('SONEX-E2EE-ROOM-WRAP-v1');
        const combined = new Uint8Array(sharedBits.byteLength + domainBytes.byteLength);
        combined.set(new Uint8Array(sharedBits), 0);
        combined.set(domainBytes, sharedBits.byteLength);

        const digest = await cryptoApi.subtle.digest('SHA-256', combined);
        return this.importAesKey(digest);
    },

    async wrapRoomKeyForPeer(myPrivateJwk, peerPublicKeyJson, roomKeyBase64) {
        const cryptoApi = getCrypto();
        const wrappingKey = await this.deriveWrappingKey(myPrivateJwk, peerPublicKeyJson);
        const iv = cryptoApi.getRandomValues(new Uint8Array(12));
        const rawRoomKey = base64ToBytes(roomKeyBase64);

        const encrypted = await cryptoApi.subtle.encrypt(
            { name: 'AES-GCM', iv },
            wrappingKey,
            rawRoomKey
        );

        return {
            encryptedRoomKey: bytesToBase64(encrypted),
            iv: bytesToBase64(iv),
        };
    },

    async unwrapRoomKeyFromPeer(myPrivateJwk, senderPublicKeyJson, encryptedRoomKeyBase64, ivBase64) {
        const cryptoApi = getCrypto();
        const wrappingKey = await this.deriveWrappingKey(myPrivateJwk, senderPublicKeyJson);
        const decrypted = await cryptoApi.subtle.decrypt(
            { name: 'AES-GCM', iv: base64ToBytes(ivBase64) },
            wrappingKey,
            base64ToBytes(encryptedRoomKeyBase64)
        );

        return bytesToBase64(decrypted);
    },

    async getCachedRoomAesKey(scope, storageOverride = null) {
        const roomKeyBase64 = this.getRoomKeyBase64(scope, storageOverride);
        if (!roomKeyBase64) {
            return null;
        }
        // Only cache in memory for default browser storage (avoid cross-test leakage on custom mock storage)
        if (storageOverride) {
            return this.importAesKey(base64ToBytes(roomKeyBase64));
        }
        const cacheKey = `${scope}:${roomKeyBase64}`;
        let keyPromise = memoryAesKeyCache.get(cacheKey);
        if (!keyPromise) {
            keyPromise = this.importAesKey(base64ToBytes(roomKeyBase64)).catch((err) => {
                memoryAesKeyCache.delete(cacheKey);
                throw err;
            });
            memoryAesKeyCache.set(cacheKey, keyPromise);
        }
        return keyPromise;
    },

    async encryptMessage(scope, plaintext, storageOverride = null) {
        const cryptoApi = getCrypto();
        const aesKey = await this.getCachedRoomAesKey(scope, storageOverride);
        if (!aesKey) {
            throw new Error('Kunci ruang chat E2EE belum siap. Tunggu sinkronisasi perangkat selesai.');
        }

        const iv = cryptoApi.getRandomValues(new Uint8Array(12));
        const ciphertext = await cryptoApi.subtle.encrypt(
            { name: 'AES-GCM', iv },
            aesKey,
            encoder.encode(plaintext)
        );

        return {
            ciphertext: bytesToBase64(ciphertext),
            iv: bytesToBase64(iv),
        };
    },

    async decryptMessage(scope, ciphertextBase64, ivBase64, storageOverride = null, preimportedAesKey = null) {
        const cryptoApi = getCrypto();
        const aesKey = preimportedAesKey || (await this.getCachedRoomAesKey(scope, storageOverride));
        if (!aesKey) {
            return null;
        }

        const plaintextBuffer = await cryptoApi.subtle.decrypt(
            { name: 'AES-GCM', iv: base64ToBytes(ivBase64) },
            aesKey,
            base64ToBytes(ciphertextBase64)
        );

        return decoder.decode(plaintextBuffer);
    },

    async encryptBytes(scope, rawBytes, storageOverride = null) {
        const cryptoApi = getCrypto();
        const roomKeyBase64 = this.getRoomKeyBase64(scope, storageOverride);
        if (!roomKeyBase64) {
            throw new Error('Kunci ruang chat E2EE belum siap. Tunggu sinkronisasi perangkat selesai.');
        }

        const aesKey = await this.importAesKey(base64ToBytes(roomKeyBase64));
        const iv = cryptoApi.getRandomValues(new Uint8Array(12));
        const input = rawBytes instanceof Uint8Array ? rawBytes : new Uint8Array(rawBytes);
        const encryptedBuffer = await cryptoApi.subtle.encrypt(
            { name: 'AES-GCM', iv },
            aesKey,
            input
        );

        return {
            encryptedBytes: new Uint8Array(encryptedBuffer),
            iv: bytesToBase64(iv),
        };
    },

    async decryptBytes(scope, encryptedBytes, ivBase64, storageOverride = null) {
        const cryptoApi = getCrypto();
        const roomKeyBase64 = this.getRoomKeyBase64(scope, storageOverride);
        if (!roomKeyBase64) {
            return null;
        }

        const aesKey = await this.importAesKey(base64ToBytes(roomKeyBase64));
        const input = encryptedBytes instanceof Uint8Array ? encryptedBytes : new Uint8Array(encryptedBytes);
        const decryptedBuffer = await cryptoApi.subtle.decrypt(
            { name: 'AES-GCM', iv: base64ToBytes(ivBase64) },
            aesKey,
            input
        );

        return new Uint8Array(decryptedBuffer);
    },
};

/**
 * Shared Alpine.js controller factory for Freelancer (/chat) and Client (/c/{token}) E2EE rooms.
 * Exported as a standalone function so Node.js tests can exercise SEC-02 recovery & SEC-03 TOFU pinning.
 */
export function createE2eeRoomController(initialState = null, deps = {}) {
    const storage = deps.storage || null;
    const useMemoryCache = !deps.storage;
    const undoDurationMs = Number(deps.undoDurationMs) > 0 ? Number(deps.undoDurationMs) : 6000;

    const readCachedMap = (scope) => {
        if (!useMemoryCache || !scope) {
            return {};
        }
        return { ...(memoryDecryptedCache.get(scope) || {}) };
    };

    const writeCachedMap = (scope, map) => {
        if (!useMemoryCache || !scope) {
            return;
        }
        memoryDecryptedCache.set(scope, { ...map });
    };

    const readCachedIvMap = (scope) => {
        if (!useMemoryCache || !scope) {
            return {};
        }
        return { ...(memoryIvCache.get(scope) || {}) };
    };

    const writeCachedIvMap = (scope, map) => {
        if (!useMemoryCache || !scope) {
            return;
        }
        memoryIvCache.set(scope, { ...map });
    };

    const readCachedAttachmentSources = (scope) => {
        if (!useMemoryCache || !scope) {
            return {};
        }
        return { ...(memoryAttachmentSourceCache.get(scope) || {}) };
    };

    const writeCachedAttachmentSources = (scope, map) => {
        if (!useMemoryCache || !scope) {
            return;
        }
        memoryAttachmentSourceCache.set(scope, { ...map });
    };

    const readCachedAttachmentStates = (scope) => {
        if (!useMemoryCache || !scope) {
            return {};
        }
        return { ...(memoryAttachmentStateCache.get(scope) || {}) };
    };

    const writeCachedAttachmentStates = (scope, map) => {
        if (!useMemoryCache || !scope) {
            return;
        }
        memoryAttachmentStateCache.set(scope, { ...map });
    };

    return {
        role: initialState?.role || null, // 'freelancer' | 'client'
        scope: initialState?.scope || null,
        projectId: initialState?.projectId || null,
        e2eeReady: false,
        e2eeError: null,
        e2eeWarning: null,
        myFingerprint: null,
        peerFingerprint: null,
        peerKeyAlert: null, // { pinScope, expectedFingerprint, receivedFingerprint, receivedPublicKeyJson, label }
        draft: '',
        sending: false,
        resettingE2ee: false,
        decryptedMap: readCachedMap(initialState?.scope),
        decryptedIvMap: readCachedIvMap(initialState?.scope),
        attachmentSources: readCachedAttachmentSources(initialState?.scope),
        attachmentStates: readCachedAttachmentStates(initialState?.scope),
        attachMenuOpen: false,
        pendingAttachment: null, // { file, name, mime, size, kind, previewUrl }
        pendingOutgoingQueue: [], // [{ clientId, text, attachment, replyTo, stage, progress }]
        uploadProgress: 0,
        lightboxImage: null, // { url, name }
        _lastLightboxImage: null,
        selectedMessageIds: [],
        analyzingAi: false,
        copiedLink: false,
        lastState: initialState,
        contextMenu: null,
        infoModal: null,
        _lastInfoModal: null,
        deleteModal: null, // { id, canDeleteForEveryone, isDeletedForEveryone, senderName }
        _lastDeleteModal: null,
        undoToast: null, // { messageId, scope, label, remainingSeconds }
        _lastUndoToast: null,
        undoingDelete: false,
        replyingTo: null,
        editingMessage: null,
        deletingMessageId: null,
        _longPressTimer: null,
        _longPressStartX: 0,
        _longPressStartY: 0,
        _undoTimer: null,
        _undoTickInterval: null,
        _syncChain: Promise.resolve(),
        _lastSyncSignature: null,
        _decodedCache: new Map(),
        _htmlCache: new Map(),
        _sendQueue: [],
        _drainingQueue: false,
        _nextClientMsgSeq: 1,

        get pendingOutgoing() {
            return this.pendingOutgoingQueue[0] || null;
        },

        async init() {
            const bootState = initialState || this.$wire?.e2eeState || null;
            if (bootState) {
                this.role = bootState.role;
                this.scope = bootState.scope;
                this.projectId = bootState.projectId;
                this.decryptedMap = readCachedMap(bootState.scope);
                this.decryptedIvMap = readCachedIvMap(bootState.scope);
                this.attachmentSources = readCachedAttachmentSources(bootState.scope);
                this.attachmentStates = readCachedAttachmentStates(bootState.scope);
                await this.queueSync(bootState);
            }

            if (typeof this.$watch === 'function') {
                this.$watch('$wire.e2eeState', (nextState) => {
                    if (nextState) {
                        this.queueSync(nextState);
                    }
                });
                this.$watch('$wire.e2eeState.messages', () => {
                    if (this.$wire?.e2eeState) {
                        this.queueSync(this.$wire.e2eeState);
                    }
                });
            }
        },

        onStateEvent(nextState) {
            if (!nextState) {
                return;
            }
            if (this.projectId && nextState.projectId !== this.projectId) {
                return;
            }
            if (this.scope && nextState.scope !== this.scope) {
                return;
            }
            this.queueSync(nextState);
        },

        _computeSyncSignature(state) {
            if (!state || !state.projectId) {
                return '';
            }
            const msgs = Array.isArray(state.messages) ? state.messages : [];
            const lastMsg = msgs.length > 0 ? msgs[msgs.length - 1] : null;
            const pendingCount = Array.isArray(state.pendingDevices) ? state.pendingDevices.length : 0;
            return [
                state.scope || '',
                state.projectId,
                state.roomInitialized ? 1 : 0,
                state.myStoredPublicKey ? state.myStoredPublicKey.length : 0,
                state.incomingWrapIv || '',
                state.needsWrapForFreelancer ? 1 : 0,
                pendingCount,
                msgs.length,
                lastMsg ? `${lastMsg.id}:${lastMsg.iv || ''}:${lastMsg.edited_at || ''}:${lastMsg.is_deleted_for_everyone ? 1 : 0}` : '',
            ].join('|');
        },

        queueSync(nextState) {
            const snapshot = nextState ? { ...nextState, messages: Array.isArray(nextState.messages) ? [...nextState.messages] : [] } : null;
            if (snapshot && this.e2eeReady) {
                const sig = this._computeSyncSignature(snapshot);
                if (sig && sig === this._lastSyncSignature) {
                    return this._syncChain;
                }
            }
            this._syncChain = this._syncChain
                .then(() => this.syncCryptoAndDecrypt(snapshot))
                .catch((err) => {
                    this.e2eeError = err?.message || 'Gagal menyinkronkan enkripsi End-to-End.';
                });
            return this._syncChain;
        },

        async syncCryptoAndDecrypt(state) {
            if (!state || !state.projectId) {
                return;
            }

            this.lastState = state;
            this.role = state.role || this.role;
            this.scope = state.scope;
            this.projectId = state.projectId;

            if (!SonexE2EE.isSupported()) {
                this.e2eeError = 'Web Crypto API tidak tersedia di browser ini.';
                return;
            }

            try {
                const identity = await SonexE2EE.ensureIdentity(this.scope, storage);
                this.myFingerprint = identity.fingerprint;

                if (state.myStoredPublicKey !== identity.publicKeyJson) {
                    await this.$wire.publishPublicKey(identity.publicKeyJson);
                }

                // SEC-03: Verify TOFU pin on freelancer public key when running as client
                if (this.role === 'client' && state.freelancerPublicKey) {
                    const pinScope = `client_peer_freelancer_${this.projectId}`;
                    const pinResult = await SonexE2EE.verifyPinnedPeerKey(pinScope, state.freelancerPublicKey, storage);
                    this.peerFingerprint = pinResult.receivedFingerprint;

                    if (pinResult.status === 'changed') {
                        this.peerKeyAlert = {
                            pinScope,
                            expectedFingerprint: pinResult.expectedFingerprint,
                            receivedFingerprint: pinResult.receivedFingerprint,
                            receivedPublicKeyJson: state.freelancerPublicKey,
                            label: 'Kunci E2EE Freelancer berubah',
                        };
                        this.e2eeReady = Boolean(SonexE2EE.getRoomKeyBase64(this.scope, storage));
                        return;
                    }
                }

                let roomKey = SonexE2EE.getRoomKeyBase64(this.scope, storage);
                let unwrapFailed = false;

                // 1. Unwrap incoming room key if we don't have one locally yet
                if (!roomKey && state.incomingWrappedKey && state.incomingWrapIv && state.incomingWrappedByPublicKey) {
                    // SEC-03: Verify sender public key against TOFU pin before unwrapping
                    const senderPinScope = this.role === 'client'
                        ? `client_peer_freelancer_${this.projectId}`
                        : `freelancer_peer_sender_${this.projectId}`;
                    const senderPin = await SonexE2EE.verifyPinnedPeerKey(senderPinScope, state.incomingWrappedByPublicKey, storage);

                    if (senderPin.status === 'changed') {
                        this.peerKeyAlert = {
                            pinScope: senderPinScope,
                            expectedFingerprint: senderPin.expectedFingerprint,
                            receivedFingerprint: senderPin.receivedFingerprint,
                            receivedPublicKeyJson: state.incomingWrappedByPublicKey,
                            label: this.role === 'client' ? 'Kunci E2EE Freelancer berubah' : 'Kunci perangkat pengirim berubah',
                        };
                        return;
                    }

                    try {
                        roomKey = await SonexE2EE.unwrapRoomKeyFromPeer(
                            identity.privateJwk,
                            state.incomingWrappedByPublicKey,
                            state.incomingWrappedKey,
                            state.incomingWrapIv
                        );
                        SonexE2EE.setRoomKeyBase64(this.scope, roomKey, storage);
                    } catch (unwrapErr) {
                        unwrapFailed = true;
                        console.warn('Gagal membuka kunci ruang E2EE:', unwrapErr);
                    }
                }

                // 2. Initialize or Recover room key (SEC-02)
                if (!roomKey && !state.roomInitialized) {
                    roomKey = SonexE2EE.generateRoomKeyBase64(this.scope, storage);
                } else if (!roomKey && state.roomInitialized) {
                    if (this.role === 'freelancer' && (unwrapFailed || !state.incomingWrappedKey)) {
                        // SEC-02 Recovery: localStorage was cleared or opened on another browser.
                        // Generate a fresh room key, warn that old history cannot be decrypted, and reset server wraps.
                        roomKey = SonexE2EE.resetRoomKeyBase64(this.scope, storage);
                        this.e2eeWarning = 'Kunci E2EE lama tidak ditemukan di browser ini (kemungkinan data browser dibersihkan atau ganti perangkat). Sesi kunci baru dibuat otomatis — pesan lama tidak dapat dibaca, tetapi chat baru siap dikirim.';
                        if (typeof this.$wire.resetE2eeRoomKeys === 'function') {
                            await this.$wire.resetE2eeRoomKeys(identity.publicKeyJson);
                        }
                    } else if (this.role === 'client' && unwrapFailed) {
                        this.e2eeWarning = 'Kunci sesi E2EE perangkat berubah. Meminta sinkronisasi kunci ulang dari freelancer...';
                        if (typeof this.$wire.requestRoomKeyRewrap === 'function') {
                            await this.$wire.requestRoomKeyRewrap(identity.publicKeyJson);
                        }
                    }
                }

                this.e2eeReady = Boolean(roomKey);

                // 3. Share room key via ECDH to peers waiting for key wrap (with TOFU check per peer)
                if (roomKey && this.role === 'freelancer' && Array.isArray(state.pendingDevices)) {
                    for (const dev of state.pendingDevices) {
                        if (dev && dev.id && dev.publicKey) {
                            const devPinScope = `freelancer_peer_device_${this.projectId}_${dev.id}`;
                            const devPin = await SonexE2EE.verifyPinnedPeerKey(devPinScope, dev.publicKey, storage);

                            if (devPin.status === 'changed') {
                                this.peerKeyAlert = {
                                    pinScope: devPinScope,
                                    expectedFingerprint: devPin.expectedFingerprint,
                                    receivedFingerprint: devPin.receivedFingerprint,
                                    receivedPublicKeyJson: dev.publicKey,
                                    label: `Kunci E2EE perangkat klien #${dev.id} berubah`,
                                };
                                continue;
                            }

                            const wrapped = await SonexE2EE.wrapRoomKeyForPeer(
                                identity.privateJwk,
                                dev.publicKey,
                                roomKey
                            );
                            await this.$wire.storeWrappedKeyForDevice(
                                dev.id,
                                wrapped.encryptedRoomKey,
                                wrapped.iv,
                                identity.publicKeyJson
                            );
                        }
                    }
                }

                if (roomKey && this.role === 'client' && state.needsWrapForFreelancer && state.freelancerPublicKey && !this.peerKeyAlert) {
                    const wrapped = await SonexE2EE.wrapRoomKeyForPeer(
                        identity.privateJwk,
                        state.freelancerPublicKey,
                        roomKey
                    );
                    await this.$wire.storeWrappedKeyForFreelancer(
                        wrapped.encryptedRoomKey,
                        wrapped.iv,
                        identity.publicKeyJson
                    );
                }

                // 4. Decrypt encrypted messages locally in browser memory (single AES key import + parallel WebCrypto batch!)
                if (roomKey && Array.isArray(state.messages)) {
                    const nextMap = { ...readCachedMap(this.scope), ...this.decryptedMap };
                    const nextIvMap = { ...readCachedIvMap(this.scope), ...this.decryptedIvMap };
                    const nextSources = { ...readCachedAttachmentSources(this.scope), ...this.attachmentSources };
                    const mediaToAutoLoad = [];
                    const toDecrypt = [];
                    let changed = false;

                    for (const msg of state.messages) {
                        if (!msg || !msg.id) {
                            continue;
                        }
                        if (msg.is_deleted_for_everyone) {
                            if (nextMap[msg.id] !== undefined || nextSources[msg.id] !== undefined) {
                                changed = true;
                            }
                            delete nextMap[msg.id];
                            delete nextIvMap[msg.id];
                            delete nextSources[msg.id];
                            this._decodedCache.delete(msg.id);
                            this._htmlCache.delete(msg.id);
                            if (this.attachmentStates[msg.id]) {
                                const cleanedStates = { ...this.attachmentStates };
                                delete cleanedStates[msg.id];
                                this.attachmentStates = cleanedStates;
                                writeCachedAttachmentStates(this.scope, cleanedStates);
                            }
                            this.selectedMessageIds = this.selectedMessageIds.filter((id) => id !== msg.id);
                            continue;
                        }
                        if (msg.attachment_url && msg.attachment_iv) {
                            const prevSrc = nextSources[msg.id];
                            if (!prevSrc || prevSrc.url !== msg.attachment_url || prevSrc.iv !== msg.attachment_iv) {
                                nextSources[msg.id] = {
                                    url: msg.attachment_url,
                                    iv: msg.attachment_iv,
                                    kind: msg.attachment_kind || 'document',
                                    size: Number(msg.attachment_size || 0),
                                };
                                changed = true;
                            }
                            if (msg.attachment_kind === 'image' || msg.attachment_kind === 'video') {
                                mediaToAutoLoad.push(msg.id);
                            }
                        }

                        const ivUnchanged = nextMap[msg.id] !== undefined && nextIvMap[msg.id] === msg.iv;
                        if (ivUnchanged) {
                            continue;
                        }
                        if (msg.sender_role === 'system_invoice') {
                            nextMap[msg.id] = '';
                            nextIvMap[msg.id] = msg.iv || '';
                            changed = true;
                            continue;
                        }
                        toDecrypt.push(msg);
                    }

                    if (toDecrypt.length > 0) {
                        const aesKey = await SonexE2EE.getCachedRoomAesKey(this.scope, storage);
                        const decryptedBatch = await Promise.all(
                            toDecrypt.map(async (msg) => {
                                try {
                                    const text = await SonexE2EE.decryptMessage(
                                        this.scope,
                                        msg.ciphertext,
                                        msg.iv,
                                        storage,
                                        aesKey
                                    );
                                    return { id: msg.id, iv: msg.iv, text };
                                } catch (_) {
                                    return { id: msg.id, iv: msg.iv, text: '[Pesan dienkripsi dengan kunci sesi berbeda]' };
                                }
                            })
                        );

                        for (const item of decryptedBatch) {
                            if (item.text !== null) {
                                nextMap[item.id] = item.text;
                                nextIvMap[item.id] = item.iv;
                                this._decodedCache.delete(item.id);
                                this._htmlCache.delete(item.id);
                                changed = true;
                            }
                        }
                    }

                    if (changed) {
                        this.decryptedMap = nextMap;
                        this.decryptedIvMap = nextIvMap;
                        this.attachmentSources = nextSources;
                        writeCachedMap(this.scope, nextMap);
                        writeCachedIvMap(this.scope, nextIvMap);
                        writeCachedAttachmentSources(this.scope, nextSources);
                    }

                    for (const mediaId of mediaToAutoLoad) {
                        this.ensureAttachmentLoaded(mediaId);
                    }
                }

                this._lastSyncSignature = this._computeSyncSignature(state);
            } catch (err) {
                this.e2eeError = err?.message || 'Gagal menyiapkan enkripsi End-to-End.';
            }
        },

        async confirmPeerKeyChange() {
            if (!this.peerKeyAlert) {
                return;
            }
            const alert = this.peerKeyAlert;
            await SonexE2EE.acceptPinnedPeerKey(alert.pinScope, alert.receivedPublicKeyJson, storage);
            this.peerKeyAlert = null;
            this.e2eeWarning = null;
            if (this.lastState) {
                await this.syncCryptoAndDecrypt(this.lastState);
            }
        },

        async resetRoomEncryption() {
            if (this.role !== 'freelancer' || this.resettingE2ee) {
                return;
            }
            this.resettingE2ee = true;
            this.e2eeError = null;
            try {
                const identity = await SonexE2EE.ensureIdentity(this.scope, storage);
                SonexE2EE.resetRoomKeyBase64(this.scope, storage);
                this.e2eeReady = true;
                this.e2eeWarning = 'Ruang E2EE berhasil di-reset. Kunci sesi baru telah dibuat dan akan disinkronkan ke perangkat klien aktif (pesan lama tetap terkunci).';
                if (typeof this.$wire.resetE2eeRoomKeys === 'function') {
                    await this.$wire.resetE2eeRoomKeys(identity.publicKeyJson);
                }
            } catch (err) {
                this.e2eeError = err?.message || 'Gagal mereset kunci E2EE.';
            } finally {
                this.resettingE2ee = false;
            }
        },

        _decodedMessage(msgId) {
            const raw = this.decryptedMap[msgId];
            if (raw === undefined) {
                return null;
            }
            const cached = this._decodedCache.get(msgId);
            if (cached && cached.raw === raw) {
                return cached.decoded;
            }
            const decoded = decodeEncryptedContent(raw);
            this._decodedCache.set(msgId, { raw, decoded });
            return decoded;
        },

        displayMessage(msgId) {
            const decoded = this._decodedMessage(msgId);
            if (decoded !== null) {
                return decoded.caption;
            }
            return this.e2eeReady
                ? 'Mendekripsi pesan...'
                : 'Menunggu sinkronisasi kunci E2EE antar perangkat...';
        },

        displaySummary(msgId) {
            const decoded = this._decodedMessage(msgId);
            if (decoded === null) {
                return this.displayMessage(msgId);
            }
            if (!decoded.attachment) {
                return decoded.caption;
            }
            const label = decoded.attachment.kind === 'image'
                ? '📷 Foto'
                : (decoded.attachment.kind === 'video' ? '🎥 Video' : `📄 ${decoded.attachment.name}`);
            return decoded.caption ? `${label} — ${decoded.caption}` : label;
        },

        hasMessageCaption(msgId) {
            const decoded = this._decodedMessage(msgId);
            if (decoded === null) {
                return !this.attachmentSources[msgId];
            }
            return decoded.caption.trim().length > 0;
        },

        renderMessageHtml(msgId) {
            const text = this.displayMessage(msgId);
            if (!text) {
                return '';
            }
            const cached = this._htmlCache.get(msgId);
            if (cached && cached.text === text) {
                return cached.html;
            }
            const html = renderSafeMarkdown(text);
            this._htmlCache.set(msgId, { text, html });
            return html;
        },

        attachmentInfo(msgId) {
            const raw = this.decryptedMap[msgId];
            const decoded = typeof raw === 'string' ? decodeEncryptedContent(raw) : { caption: '', attachment: null };
            const source = this.attachmentSources[msgId] || null;
            const state = this.attachmentStates[msgId] || {};

            if (!decoded.attachment && !source) {
                return null;
            }

            const kind = decoded.attachment?.kind || source?.kind || 'document';
            const size = decoded.attachment?.size || source?.size || 0;

            return {
                kind,
                name: decoded.attachment?.name || (kind === 'image' ? 'foto' : (kind === 'video' ? 'video' : 'dokumen')),
                mime: decoded.attachment?.mime || 'application/octet-stream',
                size,
                formattedSize: formatFileSize(size),
                url: state.url || null,
                loading: Boolean(state.loading),
                error: state.error || null,
            };
        },

        formatSize(bytes) {
            return formatFileSize(bytes);
        },

        toggleAttachMenu() {
            this.attachMenuOpen = !this.attachMenuOpen;
        },

        closeAttachMenu() {
            this.attachMenuOpen = false;
        },

        triggerFilePicker(category) {
            this.attachMenuOpen = false;
            const input = category === 'media' ? this.$refs?.mediaInput : this.$refs?.docInput;
            if (input) {
                input.value = '';
                input.click();
            }
        },

        handleFileSelected(event, category) {
            const file = event?.target?.files?.[0];
            if (!file) {
                return;
            }

            this.e2eeError = null;
            const maxBytes = Number(this.lastState?.attachmentMaxBytes || (15 * 1024 * 1024));
            if (file.size <= 0) {
                this.e2eeError = 'Berkas kosong tidak dapat dikirim.';
                return;
            }
            if (file.size > maxBytes) {
                this.e2eeError = `Ukuran berkas melebihi batas maksimal ${formatFileSize(maxBytes)}.`;
                return;
            }

            this.clearPendingAttachment();
            this.editingMessage = null;

            const kind = detectAttachmentKind(file, category);
            const previewUrl = kind === 'image' && typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function'
                ? URL.createObjectURL(file)
                : null;

            this.pendingAttachment = {
                file,
                name: file.name || 'lampiran',
                mime: file.type || 'application/octet-stream',
                size: file.size,
                kind,
                previewUrl,
            };

            this._focusComposer();
        },

        clearPendingAttachment() {
            if (this.pendingAttachment?.previewUrl && typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
                try {
                    URL.revokeObjectURL(this.pendingAttachment.previewUrl);
                } catch (_) {
                    // ignore
                }
            }
            this.pendingAttachment = null;
            this.uploadProgress = 0;
        },

        async uploadEncryptedAttachmentBytes(encryptedBytes, onProgress = null) {
            const uploadUrl = this.lastState?.attachmentUploadUrl;
            if (!uploadUrl) {
                throw new Error('Endpoint unggahan lampiran belum siap.');
            }

            const csrfToken = typeof document !== 'undefined'
                ? (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
                : '';

            const totalChunks = Math.max(1, Math.ceil(encryptedBytes.byteLength / UPLOAD_CHUNK_BYTES));
            const uploadId = (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function')
                ? crypto.randomUUID()
                : `${Date.now()}-${Math.random().toString(16).slice(2)}`;

            let lastResult = null;
            let activeUploadId = uploadId;

            for (let i = 0; i < totalChunks; i++) {
                const start = i * UPLOAD_CHUNK_BYTES;
                const end = Math.min(encryptedBytes.byteLength, start + UPLOAD_CHUNK_BYTES);
                const slice = encryptedBytes.subarray(start, end);

                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/octet-stream',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Sonex-Upload-Id': activeUploadId,
                        'X-Sonex-Chunk-Index': String(i),
                        'X-Sonex-Total-Chunks': String(totalChunks),
                    },
                    body: slice,
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data?.message || 'Gagal mengunggah lampiran terenkripsi.');
                }

                if (data?.upload_id) {
                    activeUploadId = data.upload_id;
                }
                const pct = Math.round(((i + 1) / totalChunks) * 90);
                this.uploadProgress = pct;
                if (typeof onProgress === 'function') {
                    onProgress(pct);
                }
                lastResult = data;
            }

            if (!lastResult?.attachment_token) {
                throw new Error('Server tidak mengembalikan token lampiran.');
            }

            return lastResult;
        },

        async ensureAttachmentLoaded(msgId) {
            const source = this.attachmentSources[msgId];
            if (!source || !source.url || !source.iv) {
                return null;
            }

            const existing = this.attachmentStates[msgId];
            if (existing?.url) {
                return existing.url;
            }
            if (existing?.loading) {
                return null;
            }

            const nextStates = {
                ...this.attachmentStates,
                [msgId]: { url: null, loading: true, error: null },
            };
            this.attachmentStates = nextStates;
            writeCachedAttachmentStates(this.scope, nextStates);

            try {
                const response = await fetch(source.url, { credentials: 'same-origin' });
                if (!response.ok) {
                    throw new Error('Gagal mengunduh lampiran terenkripsi.');
                }
                const encryptedBuf = await response.arrayBuffer();
                const plainBytes = await SonexE2EE.decryptBytes(this.scope, encryptedBuf, source.iv, storage);
                if (!plainBytes) {
                    throw new Error('Kunci E2EE tidak tersedia untuk mendekripsi lampiran.');
                }

                const meta = this.attachmentInfo(msgId);
                const blob = new Blob([plainBytes], { type: meta?.mime || 'application/octet-stream' });
                const objectUrl = URL.createObjectURL(blob);

                const readyStates = {
                    ...this.attachmentStates,
                    [msgId]: { url: objectUrl, loading: false, error: null },
                };
                this.attachmentStates = readyStates;
                writeCachedAttachmentStates(this.scope, readyStates);

                return objectUrl;
            } catch (err) {
                const errStates = {
                    ...this.attachmentStates,
                    [msgId]: { url: null, loading: false, error: err?.message || 'Lampiran tidak dapat didekripsi.' },
                };
                this.attachmentStates = errStates;
                writeCachedAttachmentStates(this.scope, errStates);
                return null;
            }
        },

        async downloadAttachment(msgId) {
            const url = await this.ensureAttachmentLoaded(msgId);
            if (!url || typeof document === 'undefined') {
                return;
            }
            const meta = this.attachmentInfo(msgId);
            const anchor = document.createElement('a');
            anchor.href = url;
            anchor.download = meta?.name || 'lampiran';
            document.body.appendChild(anchor);
            anchor.click();
            anchor.remove();
        },

        openLightbox(msgId) {
            const info = this.attachmentInfo(msgId);
            if (info?.url) {
                this.lightboxImage = { url: info.url, name: info.name, msgId };
                this._lastLightboxImage = this.lightboxImage;
            }
        },

        closeLightbox() {
            this.lightboxImage = null;
        },

        canEditMessage(msgId) {
            const raw = this.decryptedMap[msgId];
            if (typeof raw !== 'string' || raw.length === 0 || raw.startsWith('[Pesan dienkripsi')) {
                return false;
            }
            const decoded = decodeEncryptedContent(raw);
            return decoded.attachment ? decoded.caption.length > 0 : true;
        },

        replyPreview(msgId) {
            const text = this.displaySummary(msgId);
            const clean = String(text || '').replace(/\s+/g, ' ').trim();
            return clean.length > 90 ? `${clean.slice(0, 90)}…` : clean;
        },

        _focusComposer() {
            if (typeof this.$nextTick === 'function') {
                this.$nextTick(() => {
                    if (this.$refs?.chatInput) {
                        if (typeof window !== 'undefined' && window.sonexAutoResize) {
                            window.sonexAutoResize(this.$refs.chatInput);
                        }
                        this.$refs.chatInput.focus();
                    }
                });
            }
        },

        openMessageMenu(event, meta) {
            if (!meta || !meta.id) {
                return;
            }
            this.cancelLongPress();

            const menuWidth = 192;
            const menuHeight = meta.isDeletedForEveryone
                ? 56
                : (meta.canModify ? 196 : 152);
            const rawX = event?.clientX ?? event?.touches?.[0]?.clientX ?? 120;
            const rawY = event?.clientY ?? event?.touches?.[0]?.clientY ?? 120;
            const viewportW = typeof window !== 'undefined' ? window.innerWidth : 1280;
            const viewportH = typeof window !== 'undefined' ? window.innerHeight : 800;

            const x = Math.max(8, Math.min(rawX, viewportW - menuWidth - 8));
            const y = Math.max(8, Math.min(rawY, viewportH - menuHeight - 8));

            this.contextMenu = {
                ...meta,
                x,
                y,
            };
        },

        closeMessageMenu() {
            this.contextMenu = null;
        },

        startLongPress(event, meta) {
            if (!event?.touches || event.touches.length !== 1) {
                return;
            }
            const touch = event.touches[0];
            this._longPressStartX = touch.clientX;
            this._longPressStartY = touch.clientY;
            this.cancelLongPress();

            this._longPressTimer = setTimeout(() => {
                this._longPressTimer = null;
                this.openMessageMenu({ clientX: touch.clientX, clientY: touch.clientY }, meta);
            }, 450);
        },

        moveLongPress(event) {
            if (!this._longPressTimer || !event?.touches || event.touches.length !== 1) {
                return;
            }
            const touch = event.touches[0];
            if (Math.hypot(touch.clientX - this._longPressStartX, touch.clientY - this._longPressStartY) > 10) {
                this.cancelLongPress();
            }
        },

        cancelLongPress() {
            if (this._longPressTimer) {
                clearTimeout(this._longPressTimer);
                this._longPressTimer = null;
            }
        },

        openMessageInfo() {
            if (!this.contextMenu) {
                return;
            }
            const item = this.contextMenu;
            this.contextMenu = null;
            this.infoModal = {
                ...item,
                preview: this.displaySummary(item.id),
            };
            this._lastInfoModal = this.infoModal;
        },

        closeMessageInfo() {
            this.infoModal = null;
        },

        startReply() {
            if (!this.contextMenu) {
                return;
            }
            const item = this.contextMenu;
            this.contextMenu = null;
            this.editingMessage = null;
            this.replyingTo = {
                id: item.id,
                senderName: item.senderName,
                preview: this.replyPreview(item.id),
            };
            this._focusComposer();
        },

        cancelReply() {
            this.replyingTo = null;
        },

        startEdit() {
            if (!this.contextMenu || !this.contextMenu.canModify || !this.canEditMessage(this.contextMenu.id)) {
                return;
            }
            const item = this.contextMenu;
            const decoded = decodeEncryptedContent(this.decryptedMap[item.id]);
            this.contextMenu = null;
            this.replyingTo = null;
            this.clearPendingAttachment();
            this.editingMessage = {
                id: item.id,
                originalText: decoded.caption,
                attachment: decoded.attachment,
            };
            this.draft = decoded.caption;
            this._focusComposer();
        },

        cancelEdit() {
            this.editingMessage = null;
            this.draft = '';
            this._focusComposer();
        },

        openDeleteModal() {
            if (!this.contextMenu || this.contextMenu.canDelete === false || this.deletingMessageId !== null) {
                return;
            }
            const item = this.contextMenu;
            this.contextMenu = null;
            const allowEveryone = item.canDeleteForEveryone !== undefined
                ? Boolean(item.canDeleteForEveryone)
                : Boolean(item.canModify || item.isOwn);
            this.deleteModal = {
                id: item.id,
                canDeleteForEveryone: allowEveryone && !item.isDeletedForEveryone,
                isDeletedForEveryone: Boolean(item.isDeletedForEveryone),
                senderName: item.senderName || '',
            };
            this._lastDeleteModal = this.deleteModal;
        },

        closeDeleteModal() {
            this.deleteModal = null;
        },

        confirmDeleteMessage() {
            this.openDeleteModal();
        },

        _clearUndoTimers() {
            if (this._undoTimer) {
                clearTimeout(this._undoTimer);
                this._undoTimer = null;
            }
            if (this._undoTickInterval) {
                clearInterval(this._undoTickInterval);
                this._undoTickInterval = null;
            }
        },

        _finalizePendingUndoIfNeeded() {
            const active = this.undoToast;
            this._clearUndoTimers();
            this.undoToast = null;

            if (active && active.scope === 'everyone' && typeof this.$wire?.finalizeDeleteForEveryone === 'function') {
                Promise.resolve(this.$wire.finalizeDeleteForEveryone(active.messageId)).catch(() => {});
            }
        },

        dismissUndoToast() {
            this._finalizePendingUndoIfNeeded();
        },

        async executeDeleteMessage(scope) {
            if (!this.deleteModal || !['me', 'everyone'].includes(scope) || this.deletingMessageId !== null) {
                return false;
            }

            if (scope === 'everyone' && !this.deleteModal.canDeleteForEveryone) {
                return false;
            }

            const targetId = this.deleteModal.id;
            this.deleteModal = null;

            // Selesaikan toast undo sebelumnya jika ada sebelum memulai yang baru
            this._finalizePendingUndoIfNeeded();

            this.deletingMessageId = targetId;
            this.e2eeError = null;
            try {
                const deleted = await this.$wire.deleteMessage(targetId, scope);
                if (deleted) {
                    const nextMap = { ...this.decryptedMap };
                    const nextIvMap = { ...this.decryptedIvMap };
                    const nextSources = { ...this.attachmentSources };
                    delete nextMap[targetId];
                    delete nextIvMap[targetId];
                    delete nextSources[targetId];
                    this.decryptedMap = nextMap;
                    this.decryptedIvMap = nextIvMap;
                    this.attachmentSources = nextSources;
                    writeCachedMap(this.scope, nextMap);
                    writeCachedIvMap(this.scope, nextIvMap);
                    writeCachedAttachmentSources(this.scope, nextSources);

                    if (this.attachmentStates[targetId]) {
                        const nextStates = { ...this.attachmentStates };
                        delete nextStates[targetId];
                        this.attachmentStates = nextStates;
                        writeCachedAttachmentStates(this.scope, nextStates);
                    }

                    this.selectedMessageIds = this.selectedMessageIds.filter((id) => id !== targetId);
                    if (this.replyingTo?.id === targetId) {
                        this.replyingTo = null;
                    }
                    if (this.editingMessage?.id === targetId) {
                        this.editingMessage = null;
                        this.draft = '';
                    }
                    if (this.infoModal?.id === targetId) {
                        this.infoModal = null;
                    }

                    const totalSeconds = Math.max(1, Math.ceil(undoDurationMs / 1000));
                    this.undoToast = {
                        messageId: targetId,
                        scope,
                        label: scope === 'everyone'
                            ? 'Pesan dihapus untuk semua orang'
                            : 'Pesan dihapus untuk saya',
                        remainingSeconds: totalSeconds,
                    };
                    this._lastUndoToast = this.undoToast;

                    const expiresAt = Date.now() + undoDurationMs;
                    this._undoTickInterval = setInterval(() => {
                        if (!this.undoToast) {
                            this._clearUndoTimers();
                            return;
                        }
                        const left = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                        this.undoToast = { ...this.undoToast, remainingSeconds: left };
                        this._lastUndoToast = this.undoToast;
                    }, 250);

                    this._undoTimer = setTimeout(() => {
                        this._finalizePendingUndoIfNeeded();
                    }, undoDurationMs);

                    return true;
                }
                return false;
            } catch (err) {
                this.e2eeError = err?.message || 'Gagal menghapus pesan.';
                return false;
            } finally {
                this.deletingMessageId = null;
            }
        },

        async undoDelete() {
            if (!this.undoToast || this.undoingDelete) {
                return false;
            }

            const toast = { ...this.undoToast };
            this._clearUndoTimers();
            this.undoToast = null;
            this.undoingDelete = true;
            this.e2eeError = null;

            try {
                const restored = await this.$wire.undoDeleteMessage(toast.messageId, toast.scope);
                if (!restored && !this.e2eeError) {
                    this.e2eeError = 'Batas waktu untuk mengurungkan penghapusan pesan sudah berakhir.';
                }
                return Boolean(restored);
            } catch (err) {
                this.e2eeError = err?.message || 'Gagal mengurungkan penghapusan pesan.';
                return false;
            } finally {
                this.undoingDelete = false;
            }
        },

        fillQuickTemplate(text) {
            this.editingMessage = null;
            this.draft = text;
            this._focusComposer();
        },

        _updatePendingItem(clientId, patch) {
            this.pendingOutgoingQueue = this.pendingOutgoingQueue.map((item) =>
                item.clientId === clientId ? { ...item, ...patch } : item
            );
        },

        _removePendingItem(clientId) {
            const existing = this.pendingOutgoingQueue.find((item) => item.clientId === clientId);
            if (existing?.attachment?.previewUrl && typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
                try {
                    URL.revokeObjectURL(existing.attachment.previewUrl);
                } catch (_) {
                    // ignore
                }
            }
            this.pendingOutgoingQueue = this.pendingOutgoingQueue.filter((item) => item.clientId !== clientId);
        },

        async sendEncrypted() {
            const text = (this.draft || '').trim();
            const pending = this.pendingAttachment;

            if ((!text && !pending) || this.peerKeyAlert) {
                return;
            }

            if (!this.e2eeReady) {
                if (this.role === 'client' && this.lastState?.roomInitialized) {
                    this.e2eeError = 'Menunggu sinkronisasi kunci E2EE dari freelancer selesai. Tunggu beberapa detik lalu coba kirim lagi.';
                    return;
                }
                if (!SonexE2EE.getRoomKeyBase64(this.scope, storage)) {
                    SonexE2EE.generateRoomKeyBase64(this.scope, storage);
                    this.e2eeReady = true;
                }
            }

            this.e2eeError = null;

            // Mode Edit (tunggu selesai lalu reset composer)
            if (this.editingMessage) {
                if (this.sending) {
                    return;
                }
                this.sending = true;
                try {
                    const targetId = this.editingMessage.id;
                    const encoded = encodeEncryptedContent(text, this.editingMessage.attachment || null);
                    const payload = await SonexE2EE.encryptMessage(this.scope, encoded, storage);
                    const updated = await this.$wire.editEncryptedMessage(targetId, payload.ciphertext, payload.iv);
                    if (updated) {
                        const nextMap = { ...this.decryptedMap, [targetId]: encoded };
                        const nextIvMap = { ...this.decryptedIvMap, [targetId]: payload.iv };
                        this.decryptedMap = nextMap;
                        this.decryptedIvMap = nextIvMap;
                        writeCachedMap(this.scope, nextMap);
                        writeCachedIvMap(this.scope, nextIvMap);
                        this.editingMessage = null;
                        this.draft = '';
                    }
                    if (typeof this.$nextTick === 'function') {
                        this.$nextTick(() => {
                            if (this.$refs?.chatInput && typeof window !== 'undefined' && window.sonexAutoResize) {
                                window.sonexAutoResize(this.$refs.chatInput);
                            }
                        });
                    }
                } catch (err) {
                    this.e2eeError = err?.message || 'Gagal menyimpan perubahan pesan.';
                } finally {
                    this.sending = false;
                }
                return;
            }

            // Mode Kirim Normal / Lampiran (Antrean FIFO — tetap bisa kirim pesan baru meski pesan sebelumnya masih loading!)
            const savedDraft = this.draft;
            const savedReply = this.replyingTo ? { ...this.replyingTo } : null;
            const clientId = `pending-${Date.now()}-${this._nextClientMsgSeq++}`;

            let pendingThumbUrl = null;
            if (pending?.kind === 'image' && pending.file && typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function') {
                try {
                    pendingThumbUrl = URL.createObjectURL(pending.file);
                } catch (_) {
                    pendingThumbUrl = pending.previewUrl || null;
                }
            }

            const uiItem = {
                clientId,
                text,
                stage: pending ? 'Mengenkripsi berkas...' : 'Mengirim...',
                progress: pending ? 8 : 0,
                replyTo: savedReply ? { senderName: savedReply.senderName, preview: savedReply.preview } : null,
                attachment: pending
                    ? {
                        name: pending.name,
                        size: pending.size,
                        formattedSize: formatFileSize(pending.size),
                        kind: pending.kind,
                        previewUrl: pendingThumbUrl,
                    }
                    : null,
            };

            this.pendingOutgoingQueue = [...this.pendingOutgoingQueue, uiItem];
            this.draft = '';
            this.replyingTo = null;
            this.clearPendingAttachment();

            if (typeof this.$nextTick === 'function') {
                this.$nextTick(() => {
                    if (this.$refs?.chatInput && typeof window !== 'undefined' && window.sonexAutoResize) {
                        window.sonexAutoResize(this.$refs.chatInput);
                    }
                });
            }
            if (typeof this.$dispatch === 'function') {
                this.$dispatch('sonex-force-scroll');
            }

            const jobPromise = new Promise((resolve) => {
                this._sendQueue.push({
                    clientId,
                    text,
                    savedDraft,
                    savedReply,
                    pending,
                    resolve,
                });
            });

            this._drainSendQueue();

            return jobPromise;
        },

        async _drainSendQueue() {
            if (this._drainingQueue) {
                return;
            }

            this._drainingQueue = true;
            this.sending = true;

            try {
                while (this._sendQueue.length > 0) {
                    const job = this._sendQueue.shift();
                    const { clientId, text, savedDraft, savedReply, pending, resolve } = job;

                    try {
                        let attachmentPayload = null;
                        let attachmentMeta = null;
                        let localObjectUrl = null;

                        if (pending) {
                            this._updatePendingItem(clientId, { progress: 12, stage: 'Mengenkripsi berkas...' });
                            const fileBuffer = await pending.file.arrayBuffer();
                            const encryptedFile = await SonexE2EE.encryptBytes(this.scope, fileBuffer, storage);
                            this._updatePendingItem(clientId, { stage: 'Mengunggah terenkripsi...' });

                            const uploadRes = await this.uploadEncryptedAttachmentBytes(
                                encryptedFile.encryptedBytes,
                                (pct) => this._updatePendingItem(clientId, { progress: pct })
                            );

                            attachmentPayload = {
                                token: uploadRes.attachment_token,
                                iv: encryptedFile.iv,
                                kind: pending.kind,
                            };
                            attachmentMeta = {
                                name: pending.name,
                                mime: pending.mime,
                                size: pending.size,
                                kind: pending.kind,
                            };

                            if (typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function') {
                                localObjectUrl = URL.createObjectURL(pending.file);
                            }
                            this._updatePendingItem(clientId, { progress: 95, stage: 'Menyimpan pesan...' });
                        }

                        const encoded = encodeEncryptedContent(text, attachmentMeta);
                        const payload = await SonexE2EE.encryptMessage(this.scope, encoded, storage);
                        const replyId = savedReply?.id ?? null;

                        const savedId = attachmentPayload !== null
                            ? await this.$wire.sendEncryptedMessage(payload.ciphertext, payload.iv, replyId, attachmentPayload)
                            : (replyId !== null
                                ? await this.$wire.sendEncryptedMessage(payload.ciphertext, payload.iv, replyId)
                                : await this.$wire.sendEncryptedMessage(payload.ciphertext, payload.iv));

                        if (savedId) {
                            const nextMap = { ...this.decryptedMap, [savedId]: encoded };
                            const nextIvMap = { ...this.decryptedIvMap, [savedId]: payload.iv };
                            this.decryptedMap = nextMap;
                            this.decryptedIvMap = nextIvMap;
                            writeCachedMap(this.scope, nextMap);
                            writeCachedIvMap(this.scope, nextIvMap);

                            if (localObjectUrl) {
                                const nextStates = {
                                    ...this.attachmentStates,
                                    [savedId]: { url: localObjectUrl, loading: false, error: null },
                                };
                                this.attachmentStates = nextStates;
                                writeCachedAttachmentStates(this.scope, nextStates);
                            }
                        }

                        this._removePendingItem(clientId);
                        if (typeof this.$dispatch === 'function') {
                            this.$dispatch('sonex-force-scroll');
                        }
                    } catch (err) {
                        this._removePendingItem(clientId);
                        this.e2eeError = err?.message || 'Gagal mengenkripsi dan mengirim pesan.';

                        // Restore draft/reply/attachment only if composer is currently idle
                        if (!this.editingMessage) {
                            if (!this.draft) {
                                this.draft = savedDraft;
                            }
                            if (!this.replyingTo && savedReply) {
                                this.replyingTo = savedReply;
                            }
                            if (!this.pendingAttachment && pending) {
                                const restoredPreview = pending.kind === 'image' && pending.file && typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function'
                                    ? URL.createObjectURL(pending.file)
                                    : null;
                                this.pendingAttachment = { ...pending, previewUrl: restoredPreview };
                            }
                        }
                    } finally {
                        this.uploadProgress = 0;
                        resolve();
                    }
                }
            } finally {
                this._drainingQueue = false;
                this.sending = false;
                this.uploadProgress = 0;
            }
        },

        toggleSelectMessage(msgId) {
            if (this.selectedMessageIds.includes(msgId)) {
                this.selectedMessageIds = this.selectedMessageIds.filter((id) => id !== msgId);
            } else {
                this.selectedMessageIds = [...this.selectedMessageIds, msgId];
            }
        },

        async checkScopeOnDemand(singleMsgId = null) {
            const ids = singleMsgId ? [singleMsgId] : this.selectedMessageIds;
            const texts = ids
                .map((id) => {
                    const raw = this.decryptedMap[id];
                    if (typeof raw !== 'string' || raw.startsWith('[Pesan dienkripsi')) {
                        return '';
                    }
                    return decodeEncryptedContent(raw).caption.trim();
                })
                .filter((t) => t.length > 0);

            if (texts.length === 0 || this.analyzingAi) {
                return;
            }

            this.analyzingAi = true;
            try {
                await this.$wire.analyzeSelectedMessagesOnDemand(ids, texts.join('\n\n'));
                if (!singleMsgId) {
                    this.selectedMessageIds = [];
                }
            } finally {
                this.analyzingAi = false;
            }
        },

        async copyPortalUrl(url) {
            try {
                const identity = await SonexE2EE.ensureIdentity(this.scope, storage);
                await this.$wire.publishPublicKey(identity.publicKeyJson);
                if (!SonexE2EE.getRoomKeyBase64(this.scope, storage)) {
                    SonexE2EE.generateRoomKeyBase64(this.scope, storage);
                    this.e2eeReady = true;
                }
                await navigator.clipboard.writeText(url);
                this.copiedLink = true;
                setTimeout(() => {
                    this.copiedLink = false;
                }, 2200);
            } catch (_) {
                window.prompt('Salin link Portal Klien ini:', url);
            }
        },
    };
}

if (typeof window !== 'undefined') {
    window.SonexE2EE = SonexE2EE;
    window.sonexE2eeRoom = function (initialState = null) {
        return createE2eeRoomController(initialState);
    };
}
