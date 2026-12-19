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

// In-memory-only plaintext cache per tab & scope (never written to localStorage/server).
// Survives Livewire morphs or project switching within the same tab without losing decrypted bubbles.
const memoryDecryptedCache = new Map();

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

    async encryptMessage(scope, plaintext, storageOverride = null) {
        const cryptoApi = getCrypto();
        const roomKeyBase64 = this.getRoomKeyBase64(scope, storageOverride);
        if (!roomKeyBase64) {
            throw new Error('Kunci ruang chat E2EE belum siap. Tunggu sinkronisasi perangkat selesai.');
        }

        const aesKey = await this.importAesKey(base64ToBytes(roomKeyBase64));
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

    async decryptMessage(scope, ciphertextBase64, ivBase64, storageOverride = null) {
        const cryptoApi = getCrypto();
        const roomKeyBase64 = this.getRoomKeyBase64(scope, storageOverride);
        if (!roomKeyBase64) {
            return null;
        }

        const aesKey = await this.importAesKey(base64ToBytes(roomKeyBase64));
        const plaintextBuffer = await cryptoApi.subtle.decrypt(
            { name: 'AES-GCM', iv: base64ToBytes(ivBase64) },
            aesKey,
            base64ToBytes(ciphertextBase64)
        );

        return decoder.decode(plaintextBuffer);
    },
};

/**
 * Shared Alpine.js controller factory for Freelancer (/chat) and Client (/c/{token}) E2EE rooms.
 * Exported as a standalone function so Node.js tests can exercise SEC-02 recovery & SEC-03 TOFU pinning.
 */
export function createE2eeRoomController(initialState = null, deps = {}) {
    const storage = deps.storage || null;
    const useMemoryCache = !deps.storage;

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
        selectedMessageIds: [],
        analyzingAi: false,
        copiedLink: false,
        lastState: initialState,
        _syncChain: Promise.resolve(),

        async init() {
            const bootState = initialState || this.$wire?.e2eeState || null;
            if (bootState) {
                this.role = bootState.role;
                this.scope = bootState.scope;
                this.projectId = bootState.projectId;
                this.decryptedMap = readCachedMap(bootState.scope);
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

        queueSync(nextState) {
            const snapshot = nextState ? { ...nextState, messages: Array.isArray(nextState.messages) ? [...nextState.messages] : [] } : null;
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

                // 4. Decrypt encrypted messages locally in browser memory (delta-friendly!)
                if (roomKey && Array.isArray(state.messages)) {
                    const nextMap = { ...readCachedMap(this.scope), ...this.decryptedMap };
                    for (const msg of state.messages) {
                        if (!msg || !msg.id || nextMap[msg.id] !== undefined) {
                            continue;
                        }
                        if (msg.sender_role === 'system_invoice') {
                            nextMap[msg.id] = '';
                            continue;
                        }
                        try {
                            const text = await SonexE2EE.decryptMessage(this.scope, msg.ciphertext, msg.iv, storage);
                            if (text !== null) {
                                nextMap[msg.id] = text;
                            }
                        } catch (_) {
                            nextMap[msg.id] = '[Pesan dienkripsi dengan kunci sesi berbeda]';
                        }
                    }
                    this.decryptedMap = nextMap;
                    writeCachedMap(this.scope, nextMap);
                }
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

        displayMessage(msgId) {
            if (this.decryptedMap[msgId] !== undefined) {
                return this.decryptedMap[msgId];
            }
            return this.e2eeReady
                ? 'Mendekripsi pesan...'
                : 'Menunggu sinkronisasi kunci E2EE antar perangkat...';
        },

        renderMessageHtml(msgId) {
            return renderSafeMarkdown(this.displayMessage(msgId));
        },

        fillQuickTemplate(text) {
            this.draft = text;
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

        async sendEncrypted() {
            const text = (this.draft || '').trim();
            if (!text || this.sending || this.peerKeyAlert) {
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

            this.sending = true;
            this.e2eeError = null;

            try {
                const payload = await SonexE2EE.encryptMessage(this.scope, text, storage);
                const savedId = await this.$wire.sendEncryptedMessage(payload.ciphertext, payload.iv);
                if (savedId) {
                    const nextMap = { ...this.decryptedMap, [savedId]: text };
                    this.decryptedMap = nextMap;
                    writeCachedMap(this.scope, nextMap);
                }
                this.draft = '';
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
            } catch (err) {
                this.e2eeError = err?.message || 'Gagal mengenkripsi dan mengirim pesan.';
            } finally {
                this.sending = false;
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
                .map((id) => (this.decryptedMap[id] || '').trim())
                .filter((t) => t.length > 0 && !t.startsWith('[Pesan dienkripsi'));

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
