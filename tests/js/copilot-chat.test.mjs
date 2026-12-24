import test from 'node:test';
import assert from 'node:assert/strict';
import { sonexCopilotChat } from '../../resources/js/chat-ux.js';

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
