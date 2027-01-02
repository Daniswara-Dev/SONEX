import test from 'node:test';
import assert from 'node:assert/strict';
import { resolveMessageEnterClass, sonexCopilotChat, sonexSolveSidebar } from '../../resources/js/chat-ux.js';

test('sonexCopilotChat immediately appends optimistic prompt, shows loading, and prevents double submit', async () => {
    let resolveSend;
    const sendCalls = [];

    const chat = sonexCopilotChat();
    chat.$refs = {
        scrollBox: {
            scrollHeight: 200,
            scrollTop: 0,
            clientHeight: 200,
            scrollTo({ top }) {
                this.scrollTop = top;
            },
        },
        copilotInput: {
            style: {},
            scrollHeight: 64,
        },
    };
    chat.$nextTick = (cb) => cb();
    chat.$watch = () => {};
    chat.$wire = {
        prompt: '',
        errorMessage: null,
        send: (text) => {
            sendCalls.push(text);
            return new Promise((resolve) => {
                resolveSend = resolve;
            });
        },
    };

    chat.init();
    chat.draft = '  Ringkas status proyek minggu ini  ';

    const pendingPromise = chat.submitPrompt();

    // Immediately before server resolves: draft cleared, optimistic bubble + loading visible
    assert.equal(chat.draft, '');
    assert.equal(chat.pendingPrompt, 'Ringkas status proyek minggu ini');
    assert.equal(chat.sending, true);
    assert.match(chat.pendingTime, /^\d{2}:\d{2}$/);
    assert.equal(sendCalls.length, 1);
    assert.equal(sendCalls[0], 'Ringkas status proyek minggu ini');

    // Attempt double submit while waiting for AI reply -> ignored
    chat.draft = 'Pesan kedua';
    await chat.submitPrompt();
    assert.equal(sendCalls.length, 1);

    // Resolve AI reply
    chat.draft = '';
    resolveSend();
    await pendingPromise;

    assert.equal(chat.pendingPrompt, null);
    assert.equal(chat.sending, false);
    chat.destroy();
});

test('sonexCopilotChat restores draft when send throws network error or returns errorMessage', async () => {
    const chat = sonexCopilotChat();
    chat.$refs = {};
    chat.$nextTick = (cb) => cb();
    chat.$watch = () => {};
    chat.$wire = {
        prompt: '',
        errorMessage: null,
        async send() {
            throw new Error('Network error');
        },
    };

    chat.init();
    chat.draft = 'Coba kirim ulang';
    await chat.submitPrompt();

    assert.equal(chat.sending, false);
    assert.equal(chat.pendingPrompt, null);
    assert.equal(chat.draft, 'Coba kirim ulang');

    // Now test server-side validation/API errorMessage restoration
    chat.$wire = {
        prompt: 'Tanya API gagal',
        errorMessage: 'GEMINI_API_KEY belum diisi.',
        async send(text) {
            this.prompt = text;
        },
    };
    chat.draft = 'Tanya API gagal';
    await chat.submitPrompt();

    assert.equal(chat.sending, false);
    assert.equal(chat.pendingPrompt, null);
    assert.equal(chat.draft, 'Tanya API gagal');
    chat.destroy();
});

test('sonexCopilotChat uploads attachment chunks, forwards token to Livewire, and enforces maxBytes', async () => {
    const originalFetch = globalThis.fetch;
    const uploadHeaders = [];
    const sendCalls = [];

    globalThis.fetch = async (url, options) => {
        uploadHeaders.push({ url, headers: options.headers, byteLength: options.body.byteLength });
        return {
            ok: true,
            async json() {
                return {
                    complete: true,
                    attachment_token: '11111111-1111-4111-8111-111111111111',
                };
            },
        };
    };

    try {
        const chat = sonexCopilotChat({
            uploadUrl: '/assistant/attachments',
            maxBytes: 1024,
        });
        chat.$refs = {};
        chat.$nextTick = (cb) => cb();
        chat.$watch = () => {};
        chat.$wire = {
            prompt: '',
            errorMessage: null,
            async send(text, token) {
                sendCalls.push({ text, token });
            },
        };

        // Oversized file rejected cleanly
        chat.selectAttachmentFile({
            name: 'video-besar.mp4',
            type: 'video/mp4',
            size: 2048,
            async arrayBuffer() {
                return new Uint8Array(2048).buffer;
            },
        }, 'media');
        assert.equal(chat.pendingAttachment, null);
        assert.match(chat.clientError, /melebihi batas maksimal/i);

        // Valid document selected and sent with no text caption
        const docBytes = new TextEncoder().encode('Ringkasan brief klien');
        chat.selectAttachmentFile({
            name: 'brief.txt',
            type: 'text/plain',
            size: docBytes.byteLength,
            async arrayBuffer() {
                return docBytes.buffer;
            },
        }, 'doc');

        assert.equal(chat.clientError, null);
        assert.equal(chat.pendingAttachment.kind, 'document');
        assert.equal(chat.pendingAttachment.name, 'brief.txt');

        await chat.submitPrompt();

        assert.equal(uploadHeaders.length, 1);
        assert.equal(uploadHeaders[0].url, '/assistant/attachments');
        assert.equal(uploadHeaders[0].headers['X-Sonex-File-Name'], 'brief.txt');
        assert.deepEqual(sendCalls, [{ text: '', token: '11111111-1111-4111-8111-111111111111' }]);
        assert.equal(chat.pendingAttachment, null);
        assert.equal(chat.pendingOutgoingAttachment, null);
        assert.equal(chat.sending, false);
        chat.destroy();
    } finally {
        globalThis.fetch = originalFetch;
    }
});

test('sonexSolveSidebar collapses, expands on search/section, and submits rename cleanly', async () => {
    const renameCalls = [];
    const sidebar = sonexSolveSidebar();
    sidebar.$nextTick = (cb) => cb();
    sidebar.$refs = {
        searchInput: { focused: false, focus() { this.focused = true; } },
        renameInput: { focus() {}, select() {} },
        recentsSection: { scrolled: false, scrollIntoView() { this.scrolled = true; } },
    };
    sidebar.$wire = {
        async renameConversation(id, title) {
            renameCalls.push({ id, title });
            return true;
        },
    };

    sidebar.collapse();
    assert.equal(sidebar.collapsed, true);

    sidebar.expandAndSearch();
    assert.equal(sidebar.collapsed, false);
    assert.equal(sidebar.searchOpen, true);
    assert.equal(sidebar.$refs.searchInput.focused, true);

    sidebar.collapse();
    sidebar.expandToSection('recents');
    assert.equal(sidebar.collapsed, false);
    assert.equal(sidebar.$refs.recentsSection.scrolled, true);

    sidebar.openConversationMenu({ clientX: 200, clientY: 150 }, { id: 7, title: 'Judul Lama', isPinned: false });
    assert.equal(sidebar.menuConversation.id, 7);

    sidebar.openRenameModal();
    assert.equal(sidebar.menuConversation, null);
    assert.equal(sidebar.renameModal.title, 'Judul Lama');

    sidebar.renameModal.title = '  Judul Baru  ';
    await sidebar.submitRename();
    assert.deepEqual(renameCalls, [{ id: 7, title: 'Judul Baru' }]);
    assert.equal(sidebar.renameModal, null);
});

test('sonexCopilotChat stopGeneration cancels in-flight prompt, restores draft, and posts cancel request', async () => {
    const originalFetch = globalThis.fetch;
    const cancelRequests = [];
    let resolveSend;
    let capturedRequestId = null;

    globalThis.fetch = async (url, options) => {
        cancelRequests.push({ url, method: options.method, body: JSON.parse(options.body) });
        return { ok: true, async json() { return { cancelled: true }; } };
    };

    try {
        const chat = sonexCopilotChat({ cancelUrl: '/assistant/cancel' });
        let inputFocused = false;
        chat.$refs = {
            copilotInput: {
                style: {},
                scrollHeight: 64,
                focus() {
                    inputFocused = true;
                },
            },
        };
        chat.$nextTick = (cb) => cb();
        chat.$watch = () => {};
        chat.$wire = {
            prompt: '',
            errorMessage: null,
            send: (_text, _token, reqId) => {
                capturedRequestId = reqId;
                return new Promise((resolve) => {
                    resolveSend = resolve;
                });
            },
        };

        chat.init();
        chat.draft = 'Salah ketik prompt yg panjang';

        const pending = chat.submitPrompt();
        assert.equal(chat.sending, true);
        assert.equal(chat.draft, '');
        assert.ok(capturedRequestId);

        // User clicks Stop -> immediately unlocks UI, restores draft, notifies server
        chat.stopGeneration();

        assert.equal(chat.sending, false);
        assert.equal(chat.pendingPrompt, null);
        assert.equal(chat.draft, 'Salah ketik prompt yg panjang');
        assert.equal(inputFocused, true);
        assert.match(chat.clientNotice, /dihentikan/i);
        assert.equal(cancelRequests.length, 1);
        assert.equal(cancelRequests[0].url, '/assistant/cancel');
        assert.equal(cancelRequests[0].body.request_id, capturedRequestId);

        // User starts editing restored draft before old server promise settles -> late resolution must NOT overwrite draft
        chat.draft = 'Prompt yang sudah diperbaiki';
        resolveSend();
        await pending;

        assert.equal(chat.draft, 'Prompt yang sudah diperbaiki');
        assert.equal(chat.sending, false);
        chat.destroy();
    } finally {
        globalThis.fetch = originalFetch;
    }
});

test('resolveMessageEnterClass maps incoming, outgoing, and system message directions cleanly', () => {
    assert.equal(resolveMessageEnterClass('left'), 'sonex-chat-msg-enter-left');
    assert.equal(resolveMessageEnterClass('right'), 'sonex-chat-msg-enter-right');
    assert.equal(resolveMessageEnterClass('center'), 'sonex-chat-msg-enter-center');
    assert.equal(resolveMessageEnterClass(''), null);
    assert.equal(resolveMessageEnterClass('unknown'), null);
});
