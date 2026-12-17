<div class="{{ $embedded ? 'flex h-full min-h-0 min-w-0 flex-col' : 'mx-auto min-w-0 max-w-5xl space-y-5' }}">
    @if (! $embedded)
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Interactive Business Manager</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Asisten AI SONEX</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    Diskusi strategi negosiasi, cek tenggat & risiko proyek, atau hitung simulasi biaya add-on. AI hanya berjalan saat Anda mengirim pesan (hemat token).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select
                    wire:model.live="selectedProjectFilter"
                    class="max-w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-xs font-semibold text-zinc-800 focus:border-zinc-950 focus:outline-none"
                >
                    <option value="">Konteks: Semua Proyek (Global)</option>
                    @foreach ($projects as $proj)
                        <option value="{{ $proj->id }}">Proyek: {{ $proj->title }}</option>
                    @endforeach
                </select>

                @if ($messages->isNotEmpty())
                    <button
                        type="button"
                        wire:click="clearConversation"
                        wire:confirm="Bersihkan riwayat percakapan konteks ini?"
                        class="min-h-11 rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs font-medium text-zinc-600 transition hover:bg-zinc-50 hover:text-rose-700"
                    >
                        Bersihkan Chat
                    </button>
                @endif
            </div>
        </div>
    @endif

    <div
        x-data="sonexChatScroll()"
        x-init="$watch('$wire.prompt', () => $nextTick(() => { if ($refs.copilotInput && window.sonexAutoResize) window.sonexAutoResize($refs.copilotInput); }))"
        x-on:copilot-message-sent.window="jumpToLatest(); $nextTick(() => { if ($refs.copilotInput && window.sonexAutoResize) window.sonexAutoResize($refs.copilotInput); })"
        class="{{ $embedded ? 'flex min-h-0 flex-1 flex-col overflow-hidden' : 'sonex-copilot-panel flex flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs' }}"
    >
        @if ($embedded)
            <div class="flex shrink-0 items-center justify-between gap-2 border-b border-zinc-100 px-4 py-2.5">
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold text-zinc-900">
                        Diskusi Privat dengan SONEX AI
                    </p>
                    <p class="truncate text-[11px] text-zinc-500">
                        Klien tidak pernah melihat obrolan ini · On-demand (0 auto-scan)
                    </p>
                </div>
                @if ($messages->isNotEmpty())
                    <button
                        type="button"
                        wire:click="clearConversation"
                        class="min-h-9 shrink-0 rounded-lg px-2 text-[11px] font-medium text-zinc-400 hover:text-rose-600"
                    >
                        Reset
                    </button>
                @endif
            </div>
        @endif

        @if (! $geminiConfigured)
            <div class="mx-4 mt-3 shrink-0 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs break-words text-amber-900">
                Isi <code class="rounded bg-amber-100 px-1 font-mono">GEMINI_API_KEY</code> di <code class="rounded bg-amber-100 px-1 font-mono">.env</code> untuk mengaktifkan Asisten AI.
            </div>
        @endif

        @if ($errorMessage)
            <div class="mx-4 mt-3 shrink-0 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs break-words text-rose-800">
                {{ $errorMessage }}
            </div>
        @endif

        {{-- Conversation Area with Smart Scroll --}}
        <div class="relative min-h-0 flex-1 overflow-hidden">
            <div
                x-ref="scrollBox"
                @scroll.passive="onScroll()"
                class="h-full space-y-3.5 overflow-y-auto overscroll-contain p-4"
            >
                @forelse ($messages as $msg)
                    <div wire:key="copilot-msg-{{ $msg->id }}" class="flex {{ $msg->role === 'user' ? 'justify-end' : 'justify-start' }}">
                        <div class="{{ $msg->role === 'user' ? 'min-w-0 max-w-[85%] rounded-2xl rounded-tr-sm bg-zinc-950 px-3.5 py-2.5 text-xs leading-relaxed break-words text-white' : 'min-w-0 max-w-[92%] rounded-2xl rounded-tl-sm border border-zinc-200/90 bg-zinc-50/90 px-4 py-3 text-xs break-words text-zinc-800 shadow-2xs' }}">
                            @if ($msg->role === 'assistant' && ! empty($msg->tool_calls))
                                <div class="mb-2 flex flex-wrap items-center gap-1 border-b border-zinc-200/70 pb-2">
                                    @foreach ($msg->tool_calls as $toolName)
                                        <span class="inline-flex max-w-full items-center rounded-md bg-emerald-100 px-1.5 py-0.5 font-mono text-[10px] font-medium break-all text-emerald-800">
                                            ✓ {{ $toolName }}()
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if ($msg->role === 'assistant')
                                <div class="min-w-0">
                                    <x-markdown :content="$msg->content" />
                                </div>
                            @else
                                <div class="whitespace-pre-line break-words">{{ $msg->content }}</div>
                            @endif

                            <div class="mt-2 flex items-center justify-between gap-3">
                                <span class="text-[10px] text-zinc-400">
                                    {{ $msg->created_at?->format('H:i') }}
                                </span>

                                @if ($embedded && $msg->role === 'assistant')
                                    <button
                                        type="button"
                                        x-on:click="window.dispatchEvent(new CustomEvent('sonex-fill-chat-draft', { detail: { text: @js($msg->content) } }))"
                                        class="text-[11px] font-semibold text-zinc-900 underline decoration-zinc-300 underline-offset-2 hover:decoration-zinc-950"
                                    >
                                        Masukkan ke Chat →
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-zinc-200 bg-zinc-50/60 p-5 text-center">
                        <p class="text-xs font-semibold text-zinc-900">
                            {{ $activeProject ? 'Tanya apa saja soal proyek "'.$activeProject->title.'"' : 'Tanya SONEX AI tentang seluruh proyek Anda' }}
                        </p>
                        <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">
                            SONEX AI membaca data nyata dari database proyek & kalkulator tarif Anda saat diminta.
                        </p>

                        <div class="mt-3.5 flex flex-wrap justify-center gap-1.5">
                            @if ($activeProject)
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Buatkan draf chat sopan ke klien untuk mengabarkan progres dan mengingatkan sisa kuota revisi.')"
                                    class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-zinc-700 transition hover:border-zinc-950 hover:text-zinc-950"
                                >
                                    Draf update progres
                                </button>
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Kalau klien minta tambahan fitur sekitar 4 jam kompleksitas medium, berapa harga add-on sesuai rate card saya?')"
                                    class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-zinc-700 transition hover:border-zinc-950 hover:text-zinc-950"
                                >
                                    Hitung simulasi 4 jam
                                </button>
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Jelaskan potensi risiko atau red flag pada kesepakatan awal proyek ini beserta cara mengatasinya.')"
                                    class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-zinc-700 transition hover:border-zinc-950 hover:text-zinc-950"
                                >
                                    Bedah risiko kontrak
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Ringkas seluruh proyek aktif saya, proyek mana yang paling dekat deadline dan paling berisiko tinggi?')"
                                    class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-zinc-700 transition hover:border-zinc-950 hover:text-zinc-950"
                                >
                                    Ringkasan semua proyek
                                </button>
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Kalau klien baru minta tambah modul laporan 6 jam kompleksitas high, berapa estimasi harga wajar sesuai rate card saya?')"
                                    class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-zinc-700 transition hover:border-zinc-950 hover:text-zinc-950"
                                >
                                    Simulasi harga 6 jam
                                </button>
                                <button
                                    type="button"
                                    wire:click="useQuickPrompt('Bagaimana strategi menolak permintaan revisi gratis yang sudah melewati batas kuota tanpa merusak hubungan dengan klien?')"
                                    class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-zinc-700 transition hover:border-zinc-950 hover:text-zinc-950"
                                >
                                    Tips negosiasi revisi
                                </button>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Floating Jump-to-Latest Pill (appears only when user scrolled up & new content arrived) --}}
            <button
                type="button"
                x-show="hasUnseenBelow"
                x-transition
                @click="jumpToLatest()"
                style="display: none;"
                class="absolute right-4 bottom-3 z-10 inline-flex min-h-11 items-center gap-1 rounded-full bg-zinc-950 px-3.5 py-2 text-[11px] font-semibold text-white shadow-md transition hover:bg-zinc-800"
            >
                <span>↓ Pesan terbaru</span>
            </button>
        </div>

        {{-- Stable Bottom Composer with Auto-Resize --}}
        <form wire:submit="send" class="shrink-0 border-t border-zinc-200/80 bg-zinc-50/80 p-3">
            <div class="flex items-end gap-2">
                <textarea
                    x-ref="copilotInput"
                    wire:model="prompt"
                    x-on:input="window.sonexAutoResize && window.sonexAutoResize($el)"
                    x-on:keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); $wire.send(); }"
                    rows="1"
                    placeholder="Tanya strategi balas klien, simulasi tarif, atau ringkasan proyek..."
                    class="block min-h-11 max-h-36 w-full min-w-0 resize-none overflow-y-hidden rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-zinc-950 placeholder:text-zinc-400 focus:border-zinc-950 focus:outline-none"
                ></textarea>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="send"
                    class="inline-flex h-11 shrink-0 items-center justify-center rounded-xl bg-zinc-950 px-4 text-xs font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="send">Tanya</span>
                    <span wire:loading wire:target="send">...</span>
                </button>
            </div>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-[11px] text-zinc-500">
                <label class="inline-flex cursor-pointer items-center gap-1.5">
                    <input type="checkbox" wire:model="maskPii" class="h-3.5 w-3.5 rounded border-zinc-300 text-zinc-950 focus:ring-zinc-950">
                    <span>Auto-Masking PII aktif</span>
                </label>
                <span class="flex flex-wrap items-center gap-1.5 text-[10px] text-zinc-400">
                    <span><kbd class="rounded border border-zinc-200 bg-white px-1 py-0.5 font-mono text-zinc-600">Enter</kbd> kirim</span>
                    <span>·</span>
                    <span><kbd class="rounded border border-zinc-200 bg-white px-1 py-0.5 font-mono text-zinc-600">Shift+Enter</kbd> baris baru</span>
                </span>
            </div>
        </form>
    </div>
</div>
