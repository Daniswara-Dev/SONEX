<div class="{{ $embedded ? 'flex h-full min-h-0 flex-col' : 'mx-auto max-w-5xl space-y-5' }}">
    @if (! $embedded)
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Interactive Business Manager</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Asisten AI SONEX</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    Diskusi strategi negosiasi, cek tenggat & risiko proyek, atau hitung simulasi biaya add-on. AI hanya berjalan saat Anda mengirim pesan (hemat token).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select
                    wire:model.live="selectedProjectFilter"
                    class="rounded-xl border border-zinc-300 bg-white px-3 py-2 text-xs font-semibold text-zinc-800 focus:border-zinc-950 focus:outline-none"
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
                        class="rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs font-medium text-zinc-600 transition hover:bg-zinc-50 hover:text-rose-700"
                    >
                        Bersihkan Chat
                    </button>
                @endif
            </div>
        </div>
    @endif

    <div
        x-data="sonexCopilotChat()"
        x-on:copilot-message-sent.window="jumpToLatest(); $nextTick(() => resizeInput())"
        class="{{ $embedded ? 'flex min-h-0 flex-1 flex-col overflow-hidden' : 'flex h-[calc(100vh-14.5rem)] min-h-[540px] max-h-[760px] flex-col overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs' }}"
    >
        @if ($embedded)
            <div class="flex shrink-0 items-center justify-between border-b border-zinc-100 px-4 py-2.5">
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
                        class="shrink-0 text-[11px] font-medium text-zinc-400 hover:text-rose-600"
                    >
                        Reset
                    </button>
                @endif
            </div>
        @endif

        @if (! $geminiConfigured)
            <div class="mx-4 mt-3 shrink-0 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                Isi <code class="rounded bg-amber-100 px-1 font-mono">GEMINI_API_KEY</code> di <code class="rounded bg-amber-100 px-1 font-mono">.env</code> untuk mengaktifkan Asisten AI.
            </div>
        @endif

        @if ($errorMessage)
            <div class="mx-4 mt-3 shrink-0 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800">
                {{ $errorMessage }}
            </div>
        @endif

        {{-- Conversation Area with Smart Scroll --}}
        <div class="relative min-h-0 flex-1">
            <div
                x-ref="scrollBox"
                @scroll.passive="onScroll()"
                class="h-full space-y-3.5 overflow-y-auto p-4"
            >
                @forelse ($messages as $msg)
                    <div wire:key="copilot-msg-{{ $msg->id }}" class="flex {{ $msg->role === 'user' ? 'justify-end' : 'justify-start' }}">
                        <div class="{{ $msg->role === 'user' ? 'max-w-[85%] rounded-2xl rounded-tr-sm bg-zinc-950 px-3.5 py-2.5 text-xs leading-relaxed text-white' : 'max-w-[92%] rounded-2xl rounded-tl-sm border border-zinc-200/90 bg-zinc-50/90 px-4 py-3 text-xs text-zinc-800 shadow-2xs' }}">
                            @if ($msg->role === 'assistant' && ! empty($msg->tool_calls))
                                <div class="mb-2 flex flex-wrap items-center gap-1 border-b border-zinc-200/70 pb-2">
                                    @foreach ($msg->tool_calls as $toolName)
                                        <span class="inline-flex items-center rounded-md bg-emerald-100 px-1.5 py-0.5 font-mono text-[10px] font-medium text-emerald-800">
                                            ✓ {{ $toolName }}()
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if ($msg->role === 'assistant')
                                <x-markdown :content="$msg->content" />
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
                    <div x-show="!sending && !pendingPrompt" class="rounded-xl border border-dashed border-zinc-200 bg-zinc-50/60 p-5 text-center">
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

                {{-- Optimistic User Bubble saat menunggu respons AI --}}
                <template x-if="pendingPrompt">
                    <div class="flex justify-end">
                        <div class="max-w-[85%] rounded-2xl rounded-tr-sm bg-zinc-950 px-3.5 py-2.5 text-xs leading-relaxed text-white">
                            <div class="whitespace-pre-line break-words" x-text="pendingPrompt"></div>
                            <div class="mt-2 flex items-center justify-end gap-1.5">
                                <span class="text-[10px] text-zinc-400" x-text="pendingTime"></span>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Animasi Thinking / Loading AI saat Gemini memproses --}}
                <template x-if="sending">
                    <div class="flex justify-start" role="status" aria-live="polite">
                        <div class="inline-flex max-w-[92%] items-center gap-2.5 rounded-2xl rounded-tl-sm border border-zinc-200/90 bg-zinc-50/90 px-4 py-3 text-xs text-zinc-600 shadow-2xs">
                            <span class="inline-flex items-center gap-1" aria-hidden="true">
                                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-zinc-500" style="animation-delay: -0.3s"></span>
                                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-zinc-500" style="animation-delay: -0.15s"></span>
                                <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-zinc-500"></span>
                            </span>
                            <span class="font-medium text-zinc-600">SONEX AI sedang menyiapkan jawaban…</span>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Floating Jump-to-Latest Pill (appears only when user scrolled up & new content arrived) --}}
            <button
                type="button"
                x-show="hasUnseenBelow"
                x-transition
                @click="jumpToLatest()"
                style="display: none;"
                class="absolute right-4 bottom-3 inline-flex items-center gap-1 rounded-full bg-zinc-950 px-3 py-1.5 text-[11px] font-semibold text-white shadow-md transition hover:bg-zinc-800"
            >
                <span>↓ Pesan terbaru</span>
            </button>
        </div>

        {{-- Stable Bottom Composer with Auto-Resize --}}
        <form @submit.prevent="submitPrompt()" class="shrink-0 border-t border-zinc-200/80 bg-zinc-50/80 p-3">
            <div class="flex items-end gap-2">
                <textarea
                    x-ref="copilotInput"
                    x-model="draft"
                    x-on:input="window.sonexAutoResize && window.sonexAutoResize($el)"
                    x-on:keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); submitPrompt(); }"
                    rows="1"
                    placeholder="Tanya strategi balas klien, simulasi tarif, atau ringkasan proyek..."
                    class="block min-h-[42px] max-h-36 w-full resize-none overflow-y-hidden rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-zinc-950 placeholder:text-zinc-400 focus:border-zinc-950 focus:outline-none"
                ></textarea>
                <button
                    type="submit"
                    :disabled="sending || !draft.trim()"
                    class="inline-flex h-[42px] shrink-0 items-center justify-center rounded-xl bg-zinc-950 px-4 text-xs font-semibold text-white transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span x-show="!sending">Tanya</span>
                    <span x-show="sending" style="display: none;" class="inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 animate-spin text-white" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                        </svg>
                        <span class="sr-only">Mengirim…</span>
                    </span>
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
