/**
 * SONEX Zero-Knowledge End-to-End Encryption (E2EE) Engine
 * Uses native Web Crypto API:
 *  - ECDH (NIST P-256) for device key agreement (Private Key never leaves browser)
 *  - SHA-256 key derivation for room-key wrapping
 *  - AES-256-GCM (96-bit random IV) for authenticated message encryption
 */

import { renderSafeMarkdown } from './markdown';

const encoder = new TextEncoder();
const decoder = new TextDecoder();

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

const IDENTITY_PREFIX = 'sonex_e2ee_id_v1_';
const ROOM_KEY_PREFIX = 'sonex_e2ee_rk_v1_';

export const SonexE2EE = {
    isSupported() {
        return typeof window !== 'undefined' && Boolean(window.crypto && window.crypto.subtle);
    },

    async ensureIdentity(scope) {
        if (!this.isSupported()) {
            throw new Error('Browser tidak mendukung Web Crypto API (HTTPS/localhost diperlukan).');
        }

        const storageKey = IDENTITY_PREFIX + scope;
        const raw = window.localStorage.getItem(storageKey);

        if (raw) {
            try {
                const parsed = JSON.parse(raw);
                if (parsed && parsed.publicJwk && parsed.privateJwk) {
                    return {
                        publicJwk: parsed.publicJwk,
                        privateJwk: parsed.privateJwk,
                        publicKeyJson: JSON.stringify(parsed.publicJwk),
                    };
                }
            } catch (_) {
                // regenerate below
            }
        }

        const keyPair = await window.crypto.subtle.generateKey(
            { name: 'ECDH', namedCurve: 'P-256' },
            true,
            ['deriveBits']
        );

        const publicJwk = await window.crypto.subtle.exportKey('jwk', keyPair.publicKey);
        const privateJwk = await window.crypto.subtle.exportKey('jwk', keyPair.privateKey);

        window.localStorage.setItem(storageKey, JSON.stringify({ publicJwk, privateJwk }));

        return {
            publicJwk,
            privateJwk,
            publicKeyJson: JSON.stringify(publicJwk),
        };
    },

    getRoomKeyBase64(scope) {
        return window.localStorage.getItem(ROOM_KEY_PREFIX + scope) || null;
    },

    setRoomKeyBase64(scope, base64Key) {
        window.localStorage.setItem(ROOM_KEY_PREFIX + scope, base64Key);
    },

    generateRoomKeyBase64(scope) {
        const existing = this.getRoomKeyBase64(scope);
        if (existing) {
            return existing;
        }
        const bytes = window.crypto.getRandomValues(new Uint8Array(32));
        const b64 = bytesToBase64(bytes);
        this.setRoomKeyBase64(scope, b64);
        return b64;
    },

    async importAesKey(rawBytes) {
        return window.crypto.subtle.importKey(
            'raw',
            rawBytes,
            { name: 'AES-GCM', length: 256 },
            false,
            ['encrypt', 'decrypt']
        );
    },

    async deriveWrappingKey(myPrivateJwk, peerPublicKeyJson) {
        const peerJwk = typeof peerPublicKeyJson === 'string'
            ? JSON.parse(peerPublicKeyJson)
            : peerPublicKeyJson;

        const privKey = await window.crypto.subtle.importKey(
            'jwk',
            myPrivateJwk,
            { name: 'ECDH', namedCurve: 'P-256' },
            false,
            ['deriveBits']
        );

        const pubKey = await window.crypto.subtle.importKey(
            'jwk',
            peerJwk,
            { name: 'ECDH', namedCurve: 'P-256' },
            false,
            []
        );

        const sharedBits = await window.crypto.subtle.deriveBits(
            { name: 'ECDH', public: pubKey },
            privKey,
            256
        );

        const domainBytes = encoder.encode('SONEX-E2EE-ROOM-WRAP-v1');
        const combined = new Uint8Array(sharedBits.byteLength + domainBytes.byteLength);
        combined.set(new Uint8Array(sharedBits), 0);
        combined.set(domainBytes, sharedBits.byteLength);

        const digest = await window.crypto.subtle.digest('SHA-256', combined);
        return this.importAesKey(digest);
    },

    async wrapRoomKeyForPeer(myPrivateJwk, peerPublicKeyJson, roomKeyBase64) {
        const wrappingKey = await this.deriveWrappingKey(myPrivateJwk, peerPublicKeyJson);
        const iv = window.crypto.getRandomValues(new Uint8Array(12));
        const rawRoomKey = base64ToBytes(roomKeyBase64);

        const encrypted = await window.crypto.subtle.encrypt(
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
        const wrappingKey = await this.deriveWrappingKey(myPrivateJwk, senderPublicKeyJson);
        const decrypted = await window.crypto.subtle.decrypt(
            { name: 'AES-GCM', iv: base64ToBytes(ivBase64) },
            wrappingKey,
            base64ToBytes(encryptedRoomKeyBase64)
        );

        return bytesToBase64(decrypted);
    },

    async encryptMessage(scope, plaintext) {
        const roomKeyBase64 = this.getRoomKeyBase64(scope);
        if (!roomKeyBase64) {
            throw new Error('Kunci ruang chat E2EE belum siap. Tunggu sinkronisasi perangkat selesai.');
        }

        const aesKey = await this.importAesKey(base64ToBytes(roomKeyBase64));
        const iv = window.crypto.getRandomValues(new Uint8Array(12));
        const ciphertext = await window.crypto.subtle.encrypt(
            { name: 'AES-GCM', iv },
            aesKey,
            encoder.encode(plaintext)
        );

        return {
            ciphertext: bytesToBase64(ciphertext),
            iv: bytesToBase64(iv),
        };
    },

    async decryptMessage(scope, ciphertextBase64, ivBase64) {
        const roomKeyBase64 = this.getRoomKeyBase64(scope);
        if (!roomKeyBase64) {
            return null;
        }

        const aesKey = await this.importAesKey(base64ToBytes(roomKeyBase64));
        const plaintextBuffer = await window.crypto.subtle.decrypt(
            { name: 'AES-GCM', iv: base64ToBytes(ivBase64) },
            aesKey,
            base64ToBytes(ciphertextBase64)
        );

        return decoder.decode(plaintextBuffer);
    },
};

window.SonexE2EE = SonexE2EE;

/**
 * Shared Alpine.js controller for Freelancer (/chat) and Client (/c/{token}) E2EE rooms.
 */
window.sonexE2eeRoom = function (initialState) {
    return {
        role: initialState.role, // 'freelancer' | 'client'
        scope: initialState.scope,
        projectId: initialState.projectId,
        e2eeReady: false,
        e2eeError: null,
        draft: '',
        sending: false,
        decryptedMap: {},
        selectedMessageIds: [],
        analyzingAi: false,
        copiedLink: false,

        async init() {
            await this.syncCryptoAndDecrypt(initialState);

            this.$watch('$wire.e2eeState', async (nextState) => {
                if (nextState) {
                    await this.syncCryptoAndDecrypt(nextState);
                }
            });
        },

        async syncCryptoAndDecrypt(state) {
            if (!state || !state.projectId) {
                return;
            }

            this.scope = state.scope;
            this.projectId = state.projectId;

            if (!SonexE2EE.isSupported()) {
                this.e2eeError = 'Web Crypto API tidak tersedia di browser ini.';
                return;
            }

            try {
                const identity = await SonexE2EE.ensureIdentity(this.scope);

                if (state.myStoredPublicKey !== identity.publicKeyJson) {
                    await this.$wire.publishPublicKey(identity.publicKeyJson);
                }

                let roomKey = SonexE2EE.getRoomKeyBase64(this.scope);

                // 1. Unwrap incoming room key if we don't have one locally yet
                if (!roomKey && state.incomingWrappedKey && state.incomingWrapIv && state.incomingWrappedByPublicKey) {
                    try {
                        roomKey = await SonexE2EE.unwrapRoomKeyFromPeer(
                            identity.privateJwk,
                            state.incomingWrappedByPublicKey,
                            state.incomingWrappedKey,
                            state.incomingWrapIv
                        );
                        SonexE2EE.setRoomKeyBase64(this.scope, roomKey);
                    } catch (unwrapErr) {
                        console.warn('Gagal membuka kunci ruang E2EE:', unwrapErr);
                    }
                }

                // 2. Initialize room key if room has not been initialized yet
                if (!roomKey && !state.roomInitialized) {
                    roomKey = SonexE2EE.generateRoomKeyBase64(this.scope);
                }

                this.e2eeReady = Boolean(roomKey);

                // 3. Share room key via ECDH to peers waiting for key wrap
                if (roomKey && this.role === 'freelancer' && Array.isArray(state.pendingDevices)) {
                    for (const dev of state.pendingDevices) {
                        if (dev && dev.id && dev.publicKey) {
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

                if (roomKey && this.role === 'client' && state.needsWrapForFreelancer && state.freelancerPublicKey) {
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

                // 4. Decrypt all encrypted messages locally in browser memory
                if (roomKey && Array.isArray(state.messages)) {
                    const nextMap = { ...this.decryptedMap };
                    for (const msg of state.messages) {
                        if (!msg || !msg.id || nextMap[msg.id] !== undefined) {
                            continue;
                        }
                        if (msg.sender_role === 'system_invoice') {
                            nextMap[msg.id] = '';
                            continue;
                        }
                        try {
                            const text = await SonexE2EE.decryptMessage(this.scope, msg.ciphertext, msg.iv);
                            if (text !== null) {
                                nextMap[msg.id] = text;
                            }
                        } catch (_) {
                            nextMap[msg.id] = '[Pesan dienkripsi dengan kunci sesi berbeda]';
                        }
                    }
                    this.decryptedMap = nextMap;
                }
            } catch (err) {
                this.e2eeError = err?.message || 'Gagal menyiapkan enkripsi End-to-End.';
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
            this.$nextTick(() => {
                if (this.$refs.chatInput) {
                    if (window.sonexAutoResize) {
                        window.sonexAutoResize(this.$refs.chatInput);
                    }
                    this.$refs.chatInput.focus();
                }
            });
        },

        async sendEncrypted() {
            const text = (this.draft || '').trim();
            if (!text || this.sending) {
                return;
            }

            if (!this.e2eeReady) {
                // Ensure room key exists if freelancer/client starts first message
                if (!SonexE2EE.getRoomKeyBase64(this.scope)) {
                    SonexE2EE.generateRoomKeyBase64(this.scope);
                    this.e2eeReady = true;
                }
            }

            this.sending = true;
            this.e2eeError = null;

            try {
                const payload = await SonexE2EE.encryptMessage(this.scope, text);
                const savedId = await this.$wire.sendEncryptedMessage(payload.ciphertext, payload.iv);
                if (savedId) {
                    this.decryptedMap = { ...this.decryptedMap, [savedId]: text };
                }
                this.draft = '';
                this.$nextTick(() => {
                    if (this.$refs.chatInput && window.sonexAutoResize) {
                        window.sonexAutoResize(this.$refs.chatInput);
                    }
                });
                this.$dispatch('sonex-force-scroll');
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

        /**
         * On-Demand ONLY: Freelancer explicitly chooses 1 (or several) client bubbles
         * to decrypt locally and send to SONEX Scope Creep Radar (saves tokens & preserves E2EE!).
         */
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
                const identity = await SonexE2EE.ensureIdentity(this.scope);
                await this.$wire.publishPublicKey(identity.publicKeyJson);
                if (!SonexE2EE.getRoomKeyBase64(this.scope)) {
                    SonexE2EE.generateRoomKeyBase64(this.scope);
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
};
