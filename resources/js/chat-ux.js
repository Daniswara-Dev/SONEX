import { animateChatMessageNode } from './chat-motion.js';

/**
 * SONEX Chat Input & Smart Scroll UX Helpers
 *
 * - sonexAutoResize(el, maxHeight): smoothly grows textarea height as user types, resets cleanly on clear.
 * - sonexChatScroll(): follows newest messages only when user is near bottom; never hijacks scroll when reading history.
 */

export function sonexAutoResize(el, maxHeight = 144) {
    if (!el) {
        return;
    }

    el.style.height = 'auto';
    const nextHeight = Math.min(el.scrollHeight, maxHeight);
    el.style.height = `${Math.max(nextHeight, 42)}px`;
    el.style.overflowY = el.scrollHeight > maxHeight ? 'auto' : 'hidden';
}

export function resolveMessageEnterClass(dir = '') {
    if (dir === 'left') {
        return 'sonex-chat-msg-enter-left';
    }
    if (dir === 'right') {
        return 'sonex-chat-msg-enter-right';
    }
    if (dir === 'center') {
        return 'sonex-chat-msg-enter-center';
    }
    return null;
}

export function sonexChatScroll() {
    return {
        nearBottom: true,
        hasUnseenBelow: false,
        lastScrollHeight: 0,
        readyForMsgAnim: false,
        animReadyTimer: null,
        observer: null,
        _scrollMeasureRaf: null,

        init() {
            this.destroy();

            this.$nextTick(() => {
                this.scrollToBottom(false);
                if (this.$refs.scrollBox) {
                    this.lastScrollHeight = this.$refs.scrollBox.scrollHeight;
                }
                // Wait past initial hydration so existing history never replays entrance animations
                this.animReadyTimer = setTimeout(() => {
                    this.animReadyTimer = null;
                    this.readyForMsgAnim = true;
                }, 140);
            });

            const box = this.$refs.scrollBox;
            if (box && typeof MutationObserver !== 'undefined') {
                this.observer = new MutationObserver((mutations) => {
                    if (this.readyForMsgAnim && Array.isArray(mutations)) {
                        for (const mutation of mutations) {
                            if (mutation.type !== 'childList' || !mutation.addedNodes) {
                                continue;
                            }
                            for (const node of mutation.addedNodes) {
                                if (!node || node.nodeType !== 1 || !node.dataset) {
                                    continue;
                                }
                                if (node.dataset.chatMsgDir) {
                                    animateChatMessageNode(node);
                                }
                            }
                        }
                    }

                    if (this._scrollMeasureRaf !== null) {
                        return;
                    }
                    const flushMeasure = () => {
                        this._scrollMeasureRaf = null;
                        if (!box || !box.isConnected) {
                            return;
                        }
                        const currentHeight = box.scrollHeight;
                        const contentGrew = currentHeight > this.lastScrollHeight + 4;
                        this.lastScrollHeight = currentHeight;

                        if (!contentGrew) {
                            return;
                        }

                        if (this.nearBottom) {
                            this.scrollToBottom(this.readyForMsgAnim);
                        } else {
                            this.hasUnseenBelow = true;
                        }
                    };
                    if (typeof requestAnimationFrame === 'function') {
                        this._scrollMeasureRaf = requestAnimationFrame(flushMeasure);
                    } else {
                        flushMeasure();
                    }
                });

                this.observer.observe(box, {
                    childList: true,
                    subtree: true,
                    characterData: true,
                });
            }
        },

        destroy() {
            if (this.animReadyTimer) {
                clearTimeout(this.animReadyTimer);
                this.animReadyTimer = null;
            }
            if (this._scrollMeasureRaf !== null && typeof cancelAnimationFrame === 'function') {
                cancelAnimationFrame(this._scrollMeasureRaf);
                this._scrollMeasureRaf = null;
            }
            this.readyForMsgAnim = false;
            if (this.observer) {
                this.observer.disconnect();
                this.observer = null;
            }
        },

        onScroll() {
            const box = this.$refs.scrollBox;
            if (!box) {
                return;
            }

            const distance = box.scrollHeight - box.scrollTop - box.clientHeight;
            this.nearBottom = distance < 80;

            if (this.nearBottom) {
                this.hasUnseenBelow = false;
            }
        },

        scrollToBottom(smooth = false) {
            const box = this.$refs.scrollBox;
            if (!box) {
                return;
            }

            if (smooth && typeof box.scrollTo === 'function') {
                box.scrollTo({ top: box.scrollHeight, behavior: 'smooth' });
            } else {
                box.scrollTop = box.scrollHeight;
            }
        },

        jumpToLatest() {
            this.nearBottom = true;
            this.hasUnseenBelow = false;
            this.scrollToBottom(true);
        },

        snapToBottom() {
            const run = () => {
                const box = this.$refs.scrollBox;
                if (!box) {
                    return;
                }
                this.nearBottom = true;
                this.hasUnseenBelow = false;
                box.scrollTop = box.scrollHeight;
                this.lastScrollHeight = box.scrollHeight;
            };
            if (typeof this.$nextTick === 'function') {
                this.$nextTick(run);
            } else {
                run();
            }
        },
    };
}

const COPILOT_UPLOAD_CHUNK_BYTES = 1500 * 1024; // 1.5 MB per chunk (aman di bawah post_max_size 8M)

function formatCopilotFileSize(bytes) {
    const n = Number(bytes) || 0;
    if (n < 1024) {
        return `${n} B`;
    }
    if (n < 1024 * 1024) {
        return `${(n / 1024).toFixed(1)} KB`;
    }
    return `${(n / (1024 * 1024)).toFixed(1)} MB`;
}

function detectCopilotAttachmentKind(file, category = '') {
    const mime = (file?.type || '').toLowerCase();
    const name = (file?.name || '').toLowerCase();
    if (mime.startsWith('image/') || /\.(png|jpe?g|webp|gif)$/.test(name)) {
        return 'image';
    }
    if (mime.startsWith('video/') || /\.(mp4|webm|mov)$/.test(name)) {
        return 'video';
    }
    if (category === 'media') {
        return 'image';
    }
    return 'document';
}

export function sonexCopilotChat(config = {}) {
    const scroller = sonexChatScroll();
    const uploadUrl = config?.uploadUrl || '/assistant/attachments';
    const cancelUrl = config?.cancelUrl || '/assistant/cancel';
    const maxBytes = Number(config?.maxBytes) > 0 ? Number(config.maxBytes) : 12 * 1024 * 1024;

    return {
        ...scroller,
        draft: '',
        pendingPrompt: null,
        pendingOutgoingAttachment: null,
        pendingTime: '',
        sending: false,
        attachMenuOpen: false,
        pendingAttachment: null, // { file, name, mime, size, formattedSize, kind, previewUrl }
        uploadProgress: 0,
        uploadStage: '',
        clientError: null,
        clientNotice: null,
        lightboxImage: null,
        copiedMessageId: null,
        _copiedTimer: null,
        _noticeTimer: null,
        _activeRequestId: null,
        _activeUploadController: null,
        _activePendingThumbUrl: null,
        _activeSubmittedText: '',
        _activeSubmittedAttachment: null,

        init() {
            scroller.init.call(this);

            const runNextTick = (cb) => (typeof this.$nextTick === 'function' ? this.$nextTick(cb) : cb());

            if (this.$wire && typeof this.$wire.prompt === 'string' && this.$wire.prompt !== '') {
                this.draft = this.$wire.prompt;
                runNextTick(() => this.resizeInput());
            }

            if (typeof this.$watch === 'function') {
                this.$watch('$wire.prompt', (val) => {
                    if (!this.sending && typeof val === 'string' && val !== '' && val !== this.draft) {
                        this.draft = val;
                        runNextTick(() => this.resizeInput());
                    }
                });
            }
        },

        destroy() {
            if (this._activeUploadController) {
                try {
                    this._activeUploadController.abort();
                } catch (_) {
                    // ignore
                }
                this._activeUploadController = null;
            }
            this._revokePendingThumb();
            if (this._noticeTimer) {
                clearTimeout(this._noticeTimer);
                this._noticeTimer = null;
            }
            if (this._copiedTimer) {
                clearTimeout(this._copiedTimer);
                this._copiedTimer = null;
            }
            this.clearPendingAttachment();
            scroller.destroy.call(this);
        },

        _revokePendingThumb() {
            if (this._activePendingThumbUrl && typeof URL !== 'undefined' && typeof URL.revokeObjectURL === 'function') {
                try {
                    URL.revokeObjectURL(this._activePendingThumbUrl);
                } catch (_) {
                    // ignore
                }
            }
            this._activePendingThumbUrl = null;
        },

        _showNotice(message, durationMs = 4000) {
            this.clientNotice = message;
            if (this._noticeTimer) {
                clearTimeout(this._noticeTimer);
            }
            this._noticeTimer = setTimeout(() => {
                this.clientNotice = null;
                this._noticeTimer = null;
            }, durationMs);
        },

        _generateRequestId() {
            if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
                return crypto.randomUUID();
            }
            return `req_${Date.now()}_${Math.random().toString(16).slice(2, 10)}`;
        },

        resizeInput() {
            if (this.$refs?.copilotInput) {
                sonexAutoResize(this.$refs.copilotInput);
            }
        },

        formatNowTime() {
            const now = new Date();
            return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
        },

        toggleAttachMenu() {
            if (this.sending) {
                return;
            }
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

        selectAttachmentFile(file, category = '') {
            if (!file) {
                return;
            }

            this.clientError = null;
            if (file.size <= 0) {
                this.clientError = 'Berkas kosong tidak dapat dikirim.';
                return;
            }
            if (file.size > maxBytes) {
                this.clientError = `Ukuran berkas melebihi batas maksimal ${formatCopilotFileSize(maxBytes)}.`;
                return;
            }

            this.clearPendingAttachment();

            const kind = detectCopilotAttachmentKind(file, category);
            const previewUrl = kind === 'image' && typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function'
                ? URL.createObjectURL(file)
                : null;

            this.pendingAttachment = {
                file,
                name: file.name || (kind === 'image' ? 'screenshot.png' : 'lampiran'),
                mime: file.type || 'application/octet-stream',
                size: file.size,
                formattedSize: formatCopilotFileSize(file.size),
                kind,
                previewUrl,
            };

            if (typeof this.$nextTick === 'function') {
                this.$nextTick(() => this.$refs?.copilotInput?.focus());
            }
        },

        handleFileSelected(event, category) {
            const file = event?.target?.files?.[0];
            this.selectAttachmentFile(file, category);
        },

        handlePaste(event) {
            const items = event?.clipboardData?.items;
            if (!items || this.sending) {
                return;
            }
            for (const item of items) {
                if (item.kind === 'file' && item.type.startsWith('image/')) {
                    const file = item.getAsFile();
                    if (file) {
                        event.preventDefault();
                        this.selectAttachmentFile(file, 'media');
                        return;
                    }
                }
            }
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

        openLightbox(url, name) {
            if (url) {
                this.lightboxImage = { url, name: name || 'Foto lampiran' };
            }
        },

        closeLightbox() {
            this.lightboxImage = null;
        },

        async copyReply(msgId, text) {
            const content = String(text ?? '');
            if (!content) {
                return;
            }
            try {
                if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(content);
                } else if (typeof document !== 'undefined') {
                    const ta = document.createElement('textarea');
                    ta.value = content;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    ta.remove();
                }
                this.copiedMessageId = msgId;
                if (this._copiedTimer) {
                    clearTimeout(this._copiedTimer);
                }
                this._copiedTimer = setTimeout(() => {
                    this.copiedMessageId = null;
                    this._copiedTimer = null;
                }, 1800);
            } catch (_) {
                this.clientError = 'Gagal menyalin teks ke clipboard.';
            }
        },

        async uploadAttachment(file, signal = undefined) {
            const buffer = await file.arrayBuffer();
            const bytes = new Uint8Array(buffer);
            const totalChunks = Math.max(1, Math.ceil(bytes.byteLength / COPILOT_UPLOAD_CHUNK_BYTES));
            const csrfToken = typeof document !== 'undefined'
                ? (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
                : '';

            let uploadId = (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function')
                ? crypto.randomUUID()
                : `${Date.now()}-${Math.random().toString(16).slice(2)}`;
            let lastData = null;

            for (let i = 0; i < totalChunks; i++) {
                if (signal?.aborted) {
                    const abortErr = new Error('Unggahan dihentikan.');
                    abortErr.name = 'AbortError';
                    throw abortErr;
                }

                const start = i * COPILOT_UPLOAD_CHUNK_BYTES;
                const end = Math.min(bytes.byteLength, start + COPILOT_UPLOAD_CHUNK_BYTES);
                const slice = bytes.subarray(start, end);

                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    signal,
                    headers: {
                        'Content-Type': 'application/octet-stream',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Sonex-Upload-Id': uploadId,
                        'X-Sonex-Chunk-Index': String(i),
                        'X-Sonex-Total-Chunks': String(totalChunks),
                        'X-Sonex-File-Name': encodeURIComponent(file.name || 'lampiran'),
                    },
                    body: slice,
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(data?.message || 'Gagal mengunggah berkas ke Solve.');
                }

                if (data?.upload_id) {
                    uploadId = data.upload_id;
                }
                this.uploadProgress = Math.round(((i + 1) / totalChunks) * 100);
                lastData = data;
            }

            if (!lastData?.attachment_token) {
                throw new Error('Server tidak mengembalikan token unggahan lampiran.');
            }

            return lastData.attachment_token;
        },

        stopGeneration() {
            if (!this.sending) {
                return;
            }

            const cancelledId = this._activeRequestId;
            const restoredText = this._activeSubmittedText;
            const restoredAttachment = this._activeSubmittedAttachment;

            this._activeRequestId = null;
            this._activeSubmittedText = '';
            this._activeSubmittedAttachment = null;

            if (this._activeUploadController) {
                try {
                    this._activeUploadController.abort();
                } catch (_) {
                    // ignore
                }
                this._activeUploadController = null;
            }

            this._revokePendingThumb();

            this.sending = false;
            this.pendingPrompt = null;
            this.pendingOutgoingAttachment = null;
            this.uploadProgress = 0;
            this.uploadStage = '';
            this.clientError = null;

            // Restore the user's prompt & attachment immediately so they can edit a typo and resend
            if (!String(this.draft ?? '').trim() && restoredText) {
                this.draft = restoredText;
            }
            if (!this.pendingAttachment && restoredAttachment) {
                const restoredPreview = restoredAttachment.kind === 'image'
                    && restoredAttachment.file
                    && typeof URL !== 'undefined'
                    && typeof URL.createObjectURL === 'function'
                    ? URL.createObjectURL(restoredAttachment.file)
                    : null;
                this.pendingAttachment = { ...restoredAttachment, previewUrl: restoredPreview };
            }

            this._showNotice('Respons dihentikan. Anda dapat mengedit prompt lalu kirim ulang.');

            const runNextTick = (cb) => (typeof this.$nextTick === 'function' ? this.$nextTick(cb) : cb());
            runNextTick(() => {
                this.resizeInput();
                this.$refs?.copilotInput?.focus?.();
            });

            if (cancelledId && typeof fetch === 'function') {
                const csrfToken = typeof document !== 'undefined'
                    ? (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '')
                    : '';

                fetch(cancelUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ request_id: cancelledId }),
                }).catch(() => {
                    // Best-effort server-side cancel
                });
            }
        },

        async submitPrompt() {
            const text = String(this.draft ?? '').trim();
            const attached = this.pendingAttachment;

            if ((!text && !attached) || this.sending) {
                return;
            }

            const runNextTick = (cb) => (typeof this.$nextTick === 'function' ? this.$nextTick(cb) : cb());
            const requestId = this._generateRequestId();
            const uploadController = typeof AbortController !== 'undefined' ? new AbortController() : null;

            this._activeRequestId = requestId;
            this._activeUploadController = uploadController;
            this._activeSubmittedText = text;
            this._activeSubmittedAttachment = attached;

            this.clientError = null;
            this.clientNotice = null;
            if (this._noticeTimer) {
                clearTimeout(this._noticeTimer);
                this._noticeTimer = null;
            }
            this.attachMenuOpen = false;
            this.pendingPrompt = text;
            this.pendingTime = this.formatNowTime();
            this.sending = true;
            this.uploadProgress = 0;
            this.uploadStage = attached ? 'Mengunggah lampiran…' : '';
            if (this.$refs?.aiStatusEl) {
                this.$refs.aiStatusEl.textContent = attached ? 'Memproses lampiran…' : 'Memahami pertanyaan…';
            }

            let pendingThumbUrl = null;
            if (attached?.kind === 'image' && attached.file && typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function') {
                try {
                    pendingThumbUrl = URL.createObjectURL(attached.file);
                } catch (_) {
                    pendingThumbUrl = attached.previewUrl || null;
                }
            }
            this._activePendingThumbUrl = pendingThumbUrl;

            this.pendingOutgoingAttachment = attached
                ? {
                    name: attached.name,
                    formattedSize: attached.formattedSize,
                    kind: attached.kind,
                    previewUrl: pendingThumbUrl,
                }
                : null;

            this.draft = '';
            this.clearPendingAttachment();

            runNextTick(() => {
                this.resizeInput();
                this.jumpToLatest();
            });

            let requestFailed = false;
            try {
                let attachmentToken = null;
                if (attached) {
                    attachmentToken = await this.uploadAttachment(attached.file, uploadController?.signal);
                    if (this._activeRequestId !== requestId) {
                        return;
                    }
                    this.uploadStage = '';
                    if (this.$refs?.aiStatusEl) {
                        this.$refs.aiStatusEl.textContent = 'Memproses lampiran…';
                    }
                }

                if (this._activeRequestId !== requestId) {
                    return;
                }

                if (this.$wire && typeof this.$wire.send === 'function') {
                    await this.$wire.send(text, attachmentToken, requestId);
                }
            } catch (err) {
                // Ignore abort errors triggered intentionally by stopGeneration()
                if (err?.name === 'AbortError' || this._activeRequestId !== requestId) {
                    return;
                }
                requestFailed = true;
                this.draft = text;
                if (attached) {
                    const restoredPreview = attached.kind === 'image' && attached.file && typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function'
                        ? URL.createObjectURL(attached.file)
                        : null;
                    this.pendingAttachment = { ...attached, previewUrl: restoredPreview };
                }
                if (err?.message && err.message !== 'Network error') {
                    this.clientError = err.message;
                }
            } finally {
                // If user stopped or started a newer request, do NOT clobber their current composer state
                if (this._activeRequestId !== requestId) {
                    return;
                }

                this._activeRequestId = null;
                this._activeUploadController = null;
                this._activeSubmittedText = '';
                this._activeSubmittedAttachment = null;
                this._revokePendingThumb();

                this.pendingPrompt = null;
                this.pendingOutgoingAttachment = null;
                this.sending = false;
                this.uploadProgress = 0;
                this.uploadStage = '';

                if (!requestFailed && this.$wire?.errorMessage && !this.draft) {
                    this.draft = typeof this.$wire.prompt === 'string' && this.$wire.prompt !== ''
                        ? this.$wire.prompt
                        : text;
                }

                runNextTick(() => {
                    this.resizeInput();
                    this.jumpToLatest();
                });
            }
        },
    };
}

export function sonexSolveSidebar() {
    const STORAGE_KEY = 'sonex_solve_sidebar_collapsed';
    const initialCollapsed = (() => {
        if (typeof document !== 'undefined' && document.documentElement?.dataset?.solveSidebarCollapsed === '1') {
            return true;
        }
        try {
            if (typeof localStorage !== 'undefined') {
                return localStorage.getItem(STORAGE_KEY) === '1';
            }
        } catch (_) {
            // ignore
        }
        return false;
    })();

    return {
        collapsed: initialCollapsed,
        ready: false,
        railHovered: false,
        searchOpen: false,
        mobileOpen: false,
        menuConversation: null, // { id, title, isPinned, x, y }
        renameModal: null, // { id, title }
        savingRename: false,

        init() {
            try {
                if (typeof localStorage !== 'undefined') {
                    this.collapsed = localStorage.getItem(STORAGE_KEY) === '1';
                }
            } catch (_) {
                this.collapsed = false;
            }
            if (typeof document !== 'undefined' && document.documentElement) {
                if (this.collapsed) {
                    document.documentElement.dataset.solveSidebarCollapsed = '1';
                } else {
                    delete document.documentElement.dataset.solveSidebarCollapsed;
                }
            }
            if (typeof requestAnimationFrame === 'function') {
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        this.ready = true;
                    });
                });
            } else {
                this.ready = true;
            }
        },

        _persist() {
            try {
                if (typeof localStorage !== 'undefined') {
                    localStorage.setItem(STORAGE_KEY, this.collapsed ? '1' : '0');
                }
            } catch (_) {
                // ignore
            }
            if (typeof document !== 'undefined' && document.documentElement) {
                if (this.collapsed) {
                    document.documentElement.dataset.solveSidebarCollapsed = '1';
                } else {
                    delete document.documentElement.dataset.solveSidebarCollapsed;
                }
            }
        },

        collapse() {
            this.collapsed = true;
            this.railHovered = false;
            this.searchOpen = false;
            this.menuConversation = null;
            this._persist();
        },

        expand() {
            this.collapsed = false;
            this.railHovered = false;
            this._persist();
        },

        toggleSearch() {
            if (this.collapsed) {
                this.expand();
            }
            this.searchOpen = !this.searchOpen;
            if (this.searchOpen && typeof this.$nextTick === 'function') {
                this.$nextTick(() => this.$refs?.searchInput?.focus());
            }
        },

        expandAndSearch() {
            this.expand();
            this.searchOpen = true;
            if (typeof this.$nextTick === 'function') {
                this.$nextTick(() => this.$refs?.searchInput?.focus());
            }
        },

        expandToSection(section) {
            this.expand();
            if (typeof this.$nextTick === 'function') {
                this.$nextTick(() => {
                    const target = section === 'pinned' ? this.$refs?.pinnedSection : this.$refs?.recentsSection;
                    if (target && typeof target.scrollIntoView === 'function') {
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            }
        },

        openConversationMenu(event, item) {
            const rect = event?.currentTarget?.getBoundingClientRect?.();
            const menuWidth = 176;
            const menuHeight = 132;
            const viewportW = typeof window !== 'undefined' ? window.innerWidth : 1280;
            const viewportH = typeof window !== 'undefined' ? window.innerHeight : 800;

            const isNarrow = viewportW < 1024;
            const rawX = rect
                ? (isNarrow ? rect.right - menuWidth : rect.right + 6)
                : (event?.clientX ?? 220);
            const rawY = rect
                ? (isNarrow ? rect.bottom + 6 : rect.top)
                : (event?.clientY ?? 200);

            this.menuConversation = {
                id: item.id,
                title: item.title,
                isPinned: Boolean(item.isPinned),
                x: Math.max(8, Math.min(rawX, viewportW - menuWidth - 8)),
                y: Math.max(8, Math.min(rawY, viewportH - menuHeight - 8)),
            };
        },

        closeConversationMenu() {
            this.menuConversation = null;
        },

        openRenameModal() {
            if (!this.menuConversation) {
                return;
            }
            this.renameModal = {
                id: this.menuConversation.id,
                title: this.menuConversation.title,
            };
            this.menuConversation = null;
            this.mobileOpen = false;
            if (typeof this.$nextTick === 'function') {
                this.$nextTick(() => {
                    this.$refs?.renameInput?.focus();
                    this.$refs?.renameInput?.select();
                });
            }
        },

        closeRenameModal() {
            this.renameModal = null;
            this.savingRename = false;
        },

        async submitRename() {
            if (!this.renameModal || this.savingRename) {
                return;
            }
            const nextTitle = String(this.renameModal.title ?? '').trim();
            if (!nextTitle) {
                return;
            }
            this.savingRename = true;
            try {
                if (this.$wire && typeof this.$wire.renameConversation === 'function') {
                    await this.$wire.renameConversation(this.renameModal.id, nextTitle);
                }
                this.closeRenameModal();
            } finally {
                this.savingRename = false;
            }
        },
    };
}

if (typeof window !== 'undefined') {
    window.sonexAutoResize = sonexAutoResize;
    window.sonexChatScroll = sonexChatScroll;
    window.sonexCopilotChat = sonexCopilotChat;
    window.sonexSolveSidebar = sonexSolveSidebar;
}
