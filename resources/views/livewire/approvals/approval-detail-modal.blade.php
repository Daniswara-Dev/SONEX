@php
    $comparison = $payload->comparison;
    $agreedScope = $comparison['agreed_scope'] ?? $comparison['baseline'] ?? $comparison['original_scope'] ?? null;
    $newRequest = $comparison['new_request'] ?? $comparison['request'] ?? $comparison['client_message'] ?? $action->trigger_message;
    $verdict = $comparison['verdict'] ?? $comparison['classification'] ?? $comparison['status'] ?? null;
    $reasoning = $comparison['reasoning'] ?? $comparison['summary'] ?? null;
    $newRequestText = is_array($newRequest)
        ? (json_encode($newRequest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '')
        : (string) $newRequest;
    $status = $action->status;
    $statusNeoBadge = match ($status) {
        \App\Enums\ActionStatus::PENDING_APPROVAL => 'bg-[#FFD56C] text-[#1C1B1B]',
        \App\Enums\ActionStatus::APPROVED => 'bg-[#E5F4F2] text-[#1C1B1B]',
        \App\Enums\ActionStatus::EXECUTED => 'bg-[#60B2AB] text-[#1C1B1B]',
        \App\Enums\ActionStatus::FAILED => 'bg-[#FF7E67] text-[#1C1B1B]',
        default => 'bg-[#EFEAE0] text-[#4D4844]',
    };
@endphp

<div
    x-data="{
        _prevOverflow: '',
        _pdfTimer: null,
        showPdfPreview: false,
        pdfLoaded: false,
        rejectFormOpen: false,
        init() {
            this._prevOverflow = document.documentElement.style.overflow || '';
            document.documentElement.style.overflow = 'hidden';
            // Defer heavy PDF iframe mount on desktop so modal opens immediately at 60fps;
            // on narrow/mobile screens (< 1024px) keep PDF on-demand to prevent lag & blank iframe bugs.
            if (window.innerWidth >= 1024) {
                this._pdfTimer = window.setTimeout(() => {
                    this.showPdfPreview = true;
                }, 260);
            }
        },
        destroy() {
            if (this._pdfTimer !== null) {
                window.clearTimeout(this._pdfTimer);
                this._pdfTimer = null;
            }
            document.documentElement.style.overflow = this._prevOverflow;
        },
        enablePdfPreview() {
            this.pdfLoaded = false;
            this.showPdfPreview = true;
        },
        openRejectForm() {
            this.rejectFormOpen = true;
            this.$nextTick(() => {
                const box = document.getElementById('sonex-reject-confirm-box');
                box?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                document.getElementById('rejection-reason')?.focus();
            });
        }
    }"
    x-on:keydown.escape.window="$wire.close()"
>
    <template x-teleport="body">
        <div
            class="fixed inset-0 z-[70] flex items-center justify-center overflow-hidden p-2 sm:p-4 lg:p-5"
            role="dialog"
            aria-modal="true"
            aria-label="Review aksi agen"
        >
            <button
                type="button"
                wire:click="close"
                data-sonex-modal-backdrop
                class="fixed inset-0 cursor-default bg-[#1C1B1B]/60"
                aria-label="Tutup modal"
            ></button>

            <div class="relative z-10 flex max-h-[calc(100dvh-1rem)] w-full max-w-7xl flex-col overflow-hidden sm:max-h-[calc(100dvh-2rem)] lg:max-h-[calc(100dvh-2.5rem)]">
                <div data-sonex-modal-card class="flex max-h-full min-h-0 flex-col overflow-hidden rounded-2xl border-[3px] border-[#1C1B1B] bg-white shadow-[5px_5px_0_#1C1B1B] sm:rounded-3xl sm:shadow-[8px_8px_0_#1C1B1B]">
                    {{-- Modal Header (pinned with close button always top-right at every viewport & zoom) --}}
                    <div class="flex shrink-0 items-start justify-between gap-3 border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-3.5 py-3 sm:items-center sm:px-5 sm:py-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-[#1C1B1B] px-2 py-0.5 text-[10px] font-black text-[#FFD56C] uppercase sm:px-2.5">
                                    HITL Review
                                </span>
                                <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2 py-0.5 text-[10px] font-black sm:px-2.5 {{ $statusNeoBadge }}">
                                    {{ $status->label() }}
                                </span>
                                <span class="text-[11px] font-bold text-[#4D4844] sm:text-xs">{{ $action->created_at->format('d M Y H:i') }}</span>
                            </div>
                            <h2 class="mt-1.5 truncate text-base font-black tracking-tight text-[#1C1B1B] sm:mt-2 sm:text-xl">
                                {{ $action->project->title }}
                            </h2>
                            <p class="mt-0.5 break-words text-[11px] font-medium text-[#4D4844] sm:text-xs">
                                Klien: <span class="font-extrabold text-[#1C1B1B]">{{ $action->project->client_name }}</span>
                                <span class="break-all">· {{ $action->project->client_email }}</span>
                                @if ($action->invoice_number)
                                    · <span class="font-mono text-[10px] font-bold text-[#1C1B1B] sm:text-[11px]">{{ $action->invoice_number }}</span>
                                @endif
                            </p>
                        </div>

                        <button
                            type="button"
                            wire:click="close"
                            class="neo-btn inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-[#1C1B1B] hover:bg-[#FFE8E3] sm:h-10 sm:w-10"
                            aria-label="Tutup"
                        >
                            <svg class="h-4.5 w-4.5 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Scrollable Modal Body --}}
                    <div data-lenis-prevent class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto overscroll-contain">
                    {{-- Alerts --}}
                    @if (session('status'))
                <div class="neo-card-sm mx-5 mt-4 rounded-2xl bg-[#E5F4F2] px-4 py-3 text-sm font-bold text-[#1C1B1B]">
                    {{ session('status') }}
                </div>
            @endif

            @if ($statusMessage)
                <div class="neo-card-sm mx-5 mt-4 rounded-2xl bg-[#FFF5D6] px-4 py-3 text-sm font-bold text-[#1C1B1B]">
                    {{ $statusMessage }}
                </div>
            @endif

            @if ($status === \App\Enums\ActionStatus::FAILED && $action->execution_error)
                <div class="neo-card-sm mx-5 mt-4 rounded-2xl bg-[#FFE8E3] px-4 py-3 text-sm text-[#1C1B1B]">
                    <p class="font-black text-[#C93A2B]">Eksekusi sebelumnya gagal</p>
                    <p class="mt-1 text-xs font-medium leading-relaxed">{{ $action->execution_error }}</p>
                    <p class="mt-1.5 text-xs font-medium">Perbaiki konfigurasi SMTP/PDF lalu tekan <strong>Retry</strong>. Data proyek tidak akan terduplikasi.</p>
                </div>
            @endif

            @if ($status === \App\Enums\ActionStatus::REJECTED && $action->rejection_reason)
                <div class="neo-card-sm mx-5 mt-4 rounded-2xl bg-[#FFFBF4] px-4 py-3 text-sm text-[#4D4844]">
                    <p class="font-black text-[#1C1B1B]">Aksi ditolak oleh manusia</p>
                    <p class="mt-1 text-xs font-medium leading-relaxed">{{ $action->rejection_reason }}</p>
                </div>
            @endif

            @error('execution')
                <div class="neo-card-sm mx-5 mt-4 rounded-2xl bg-[#FFE8E3] px-4 py-3 text-sm font-bold text-[#C93A2B]">
                    {{ $message }}
                </div>
            @enderror

            <div class="grid grid-cols-1 gap-0 lg:grid-cols-[minmax(0,1.02fr)_minmax(0,0.98fr)]">
                {{-- Left: Context + Email Editor --}}
                <div class="min-w-0 space-y-5 border-b-2 border-[#1C1B1B]/12 px-3.5 py-4 sm:space-y-6 sm:px-5 sm:py-5 lg:border-r-2 lg:border-b-0">
                    {{-- Side-by-side comparison --}}
                    <section>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-black text-[#1C1B1B]">Perbandingan Lingkup</h3>
                            @if (is_scalar($verdict) && (string) $verdict !== '')
                                <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-[#FFD56C] px-2.5 py-0.5 text-[10px] font-black text-[#1C1B1B]">
                                    {{ $verdict }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="min-w-0 break-words rounded-2xl border-2 border-[#1C1B1B]/20 bg-[#FFFBF4] p-3.5">
                                <p class="text-[10px] font-black tracking-wider text-[#77716C] uppercase">Kesepakatan Awal</p>
                                <div class="mt-1.5 text-xs font-medium leading-relaxed text-[#1C1B1B]">
                                    @if (is_array($agreedScope) && $agreedScope !== [])
                                        <ul class="list-disc space-y-1 pl-4">
                                            @foreach ($agreedScope as $line)
                                                <li>{{ is_scalar($line) ? $line : json_encode($line, JSON_UNESCAPED_UNICODE) }}</li>
                                            @endforeach
                                        </ul>
                                    @elseif (is_scalar($agreedScope) && (string) $agreedScope !== '')
                                        <p>{{ $agreedScope }}</p>
                                    @else
                                        <p class="text-[#77716C]">Tidak tersedia pada payload.</p>
                                    @endif
                                </div>
                            </div>

                            <div class="min-w-0 break-words rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] p-3.5">
                                <p class="text-[10px] font-black tracking-wider text-[#1C1B1B] uppercase">Permintaan Baru</p>
                                <div class="mt-1.5 whitespace-pre-line text-xs font-semibold leading-relaxed text-[#1C1B1B]">
                                    {{ trim($newRequestText) !== '' ? $newRequestText : 'Tidak ada detail permintaan pada payload.' }}
                                </div>
                            </div>
                        </div>

                        @if (is_scalar($reasoning) && (string) $reasoning !== '')
                            <p class="mt-3 rounded-2xl border-2 border-[#1C1B1B]/15 bg-white p-3.5 text-xs font-medium leading-relaxed text-[#4D4844]">
                                <strong class="font-black text-[#1C1B1B]">Analisis agen:</strong> {{ $reasoning }}
                            </p>
                        @endif

                        @if ($comparison !== [])
                            <details class="mt-3 min-w-0 overflow-hidden rounded-2xl border-2 border-[#1C1B1B]/20 bg-white">
                                <summary class="cursor-pointer px-3.5 py-2.5 text-xs font-extrabold text-[#4D4844] hover:text-[#1C1B1B]">
                                    Lihat data perbandingan lengkap
                                </summary>
                                <pre class="max-h-56 w-full max-w-full overflow-auto whitespace-pre-wrap break-words border-t-2 border-[#1C1B1B]/12 bg-[#FFFBF4] px-3.5 py-3 font-mono text-[10px] leading-relaxed text-[#4D4844]">{{ $payload->comparisonJson() }}</pre>
                            </details>
                        @endif
                    </section>

                    {{-- Add-on items --}}
                    <section>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-black text-[#1C1B1B]">Rincian Add-On (Fixed-Price)</h3>
                            @if ($payload->pricingModel === 'hybrid_task_based' && is_array($payload->pricingBreakdown))
                                <span class="rounded-lg border-2 border-[#1C1B1B]/20 bg-[#FFFBF4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#1C1B1B]">
                                    {{ $payload->pricingBreakdown['category_label'] ?? 'Hybrid Task-Based' }}
                                    · Scope {{ $payload->pricingBreakdown['scope_label'] ?? 'Standar' }}
                                    · {{ strtoupper((string) ($payload->pricingBreakdown['complexity'] ?? 'medium')) }}
                                </span>
                            @endif
                        </div>

                        @if ($payload->requiresManualPricing)
                            <div class="mt-2.5 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-3.5 py-2.5 text-xs font-medium text-[#1C1B1B]">
                                <strong class="font-black">Nominal perlu ditentukan manual:</strong> Kategori pekerjaan ini belum memiliki nilai dasar di <em>Pricing &amp; Privasi</em>. Masukkan nominal fixed-price akhir pada kolom biaya di bawah sebelum menyetujui.
                            </div>
                        @elseif ($payload->formulaSummary)
                            <div class="mt-2.5 rounded-xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] px-3.5 py-2 font-mono text-[11px] font-bold text-[#1C1B1B]">
                                {{ $payload->formulaSummary }}
                            </div>
                        @endif

                        <div class="mt-3 overflow-x-auto rounded-2xl border-2 border-[#1C1B1B]">
                            <table class="min-w-full divide-y-2 divide-[#1C1B1B]/12 text-left text-xs">
                                <thead class="border-b-2 border-[#1C1B1B] bg-[#FFF5D6]">
                                    <tr class="text-[10px] font-black tracking-wider text-[#1C1B1B] uppercase">
                                        <th class="px-3.5 py-2.5">Pekerjaan</th>
                                        <th class="px-3.5 py-2.5 text-right">Indikasi Effort</th>
                                        <th class="px-3.5 py-2.5 text-right">Estimasi Fixed</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#1C1B1B]/10 bg-white">
                                    @forelse ($payload->items as $item)
                                        <tr>
                                            <td class="px-3.5 py-3">
                                                <p class="font-extrabold text-[#1C1B1B]">{{ $item['title'] }}</p>
                                                @if ($item['description'] !== '')
                                                    <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-[#77716C]">{{ $item['description'] }}</p>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-3 text-right font-semibold text-[#4D4844] tabular-nums">
                                                {{ $item['estimated_hours'] > 0 ? rtrim(rtrim(number_format((float) $item['estimated_hours'], 2, ',', '.'), '0'), ',') : '—' }}
                                            </td>
                                            <td class="px-3.5 py-3 text-right font-black text-[#1C1B1B] tabular-nums">
                                                {{ \App\Models\Project::formatRupiah((int) $item['subtotal']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-3.5 py-6 text-center font-medium text-[#77716C]">Belum ada rincian item.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    @if ($isEditable)
                        {{-- Tone & email editor --}}
                        <section class="space-y-4">
                            <div>
                                <h3 class="text-sm font-black text-[#1C1B1B]">Gaya Bahasa Negosiasi</h3>
                                <div class="mt-2 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                    @foreach ($tones as $toneOption)
                                        <label
                                            class="cursor-pointer rounded-2xl border-2 border-[#1C1B1B] p-3 transition {{ $tone === $toneOption->value ? 'bg-[#1C1B1B] text-[#FFFBF4] shadow-[3px_3px_0_#FFD56C]' : 'bg-white text-[#1C1B1B] hover:bg-[#FFF5D6]' }}"
                                        >
                                            <input type="radio" wire:model.live="tone" value="{{ $toneOption->value }}" class="sr-only">
                                            <span class="block text-xs font-black">{{ $toneOption->label() }}</span>
                                            <span class="mt-1 block text-[10px] font-medium leading-relaxed {{ $tone === $toneOption->value ? 'text-[#FFD56C]' : 'text-[#77716C]' }}">
                                                {{ $toneOption->description() }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="rounded-2xl border-2 border-[#1C1B1B] bg-[#E5F4F2] p-3.5">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                                    <div class="flex-1">
                                        <label for="regeneration-instruction" class="block text-[11px] font-black text-[#1C1B1B]">
                                            Opsi regenerasi via AI (opsional)
                                        </label>
                                        <input
                                            id="regeneration-instruction"
                                            type="text"
                                            wire:model="regenerationInstruction"
                                            placeholder="Contoh: lebih singkat, tekankan tenggat, tawarkan pembayaran 2 termin"
                                            class="neo-input-sm mt-1.5 block w-full rounded-xl px-3 py-2 text-xs font-medium"
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="regenerate"
                                        x-on:click="const el = $el.closest('section')?.querySelector('[data-regen-ai-status]'); if (el) { el.textContent = 'Menyiapkan konteks negosiasi & nada email…'; }"
                                        wire:loading.attr="disabled"
                                        wire:target="regenerate"
                                        class="neo-btn inline-flex items-center justify-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-black text-[#1C1B1B] hover:bg-[#FFF5D6] disabled:opacity-60"
                                    >
                                        <svg wire:loading.remove wire:target="regenerate" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span wire:loading.inline-flex wire:target="regenerate" class="hidden items-center gap-1" aria-hidden="true">
                                            <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-[#1C1B1B]"></span>
                                            <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-[#1C1B1B]"></span>
                                            <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-[#1C1B1B]"></span>
                                        </span>
                                        <span wire:loading.remove wire:target="regenerate">Regenerate</span>
                                        <span wire:loading wire:target="regenerate">Menulis…</span>
                                    </button>
                                </div>
                                <div
                                    wire:loading.flex
                                    wire:target="regenerate"
                                    role="status"
                                    aria-live="polite"
                                    class="mt-2.5 hidden items-center gap-2.5 rounded-xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-3 py-2 text-[11px] text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]"
                                >
                                    <span class="inline-flex shrink-0 items-center gap-1.5" aria-hidden="true">
                                        <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                                        <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                                        <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                                    </span>
                                    <span
                                        data-regen-ai-status
                                        wire:stream.replace="aiStatus"
                                        class="sonex-thinking-shimmer font-bold"
                                    >Menyiapkan konteks negosiasi &amp; nada email…</span>
                                </div>
                                @error('regeneration')
                                    <p class="mt-1.5 text-[11px] font-bold text-[#C93A2B]">{{ $message }}</p>
                                @enderror
                                <p class="mt-1.5 text-[10px] font-semibold leading-relaxed text-[#4D4844]">
                                    AI hanya menulis ulang teks email. PDF dan pengiriman email tetap terkunci di balik tombol Approve.
                                </p>
                            </div>

                            <div>
                                <label for="email-subject" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Subjek Email</label>
                                <input
                                    id="email-subject"
                                    type="text"
                                    wire:model="emailSubject"
                                    maxlength="180"
                                    class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold"
                                >
                                @error('emailSubject') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <div class="flex items-center justify-between">
                                    <label for="email-body" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Isi Email ke Klien</label>
                                    <span class="font-mono text-[10px] font-bold text-[#77716C]">{{ strlen($emailBody) }}/10000</span>
                                </div>
                                <textarea
                                    id="email-body"
                                    wire:model="emailBody"
                                    rows="11"
                                    maxlength="10000"
                                    class="neo-input mt-1.5 block w-full rounded-2xl px-3.5 py-3 font-mono text-xs leading-relaxed"
                                ></textarea>
                                @error('emailBody') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                                <p class="mt-1 text-[10px] font-medium leading-relaxed text-[#77716C]">
                                    Email dikirim sebagai teks biasa. Baris baru akan dipertahankan.
                                </p>
                            </div>

                            <div>
                                <label for="final-addon-fee" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Nominal Add-On Final (IDR)</label>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <span class="rounded-xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-3 py-2.5 text-sm font-black text-[#1C1B1B]">Rp</span>
                                    <input
                                        id="final-addon-fee"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        wire:ignore.self
                                        x-data="sonexCurrencyInput({ model: 'finalAddonFee', live: true, debounce: 500, allowEmpty: false, max: 1000000000 })"
                                        :value="display"
                                        @input="onInput($event)"
                                        @focus="onFocus()"
                                        @blur="onBlur()"
                                        class="neo-input block w-full rounded-xl px-3.5 py-2.5 text-sm font-black tabular-nums"
                                    >
                                </div>
                                @error('finalAddonFee') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                                <p class="mt-1 text-[10px] font-medium leading-relaxed text-[#77716C]">
                                    Mengubah nominal akan memperbarui preview PDF. Total ini juga yang masuk ke nilai proyek setelah approve.
                                </p>
                            </div>
                        </section>
                    @else
                        {{-- Read-only email snapshot --}}
                        <section class="space-y-3">
                            <h3 class="text-sm font-black text-[#1C1B1B]">Email yang Dikirim</h3>
                            <div class="min-w-0 break-words rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-4">
                                <p class="text-[10px] font-black tracking-wider text-[#77716C] uppercase">Subjek</p>
                                <p class="mt-1 text-sm font-extrabold text-[#1C1B1B]">{{ $emailSubject }}</p>
                                <p class="mt-3 text-[10px] font-black tracking-wider text-[#77716C] uppercase">Isi</p>
                                <pre class="mt-1 max-h-72 overflow-auto whitespace-pre-wrap break-words font-sans text-xs font-medium leading-relaxed text-[#4D4844]">{{ $emailBody }}</pre>
                            </div>
                        </section>
                    @endif
                </div>

                {{-- Right: PDF Preview + Summary + Actions --}}
                <div class="min-w-0 space-y-4 bg-[#FFFBF4] px-3.5 py-4 sm:space-y-5 sm:px-5 sm:py-5">
                    <section class="neo-card overflow-hidden rounded-2xl sm:rounded-3xl">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-[#1C1B1B] bg-white px-3.5 py-3 sm:px-4">
                            <div class="min-w-0">
                                <h3 class="text-sm font-black text-[#1C1B1B]">Live Preview Invoice</h3>
                                <p class="mt-0.5 text-[11px] font-medium text-[#77716C]">PDF dirender dari data yang sedang Anda edit.</p>
                            </div>
                            @if ($hasValidPreviewFee)
                                <a
                                    href="{{ $previewUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="neo-btn inline-flex shrink-0 items-center gap-1 rounded-xl bg-[#FFF5D6] px-2.5 py-1.5 text-[11px] font-black text-[#1C1B1B]"
                                >
                                    Buka PDF ↗
                                </a>
                            @endif
                        </div>

                        <div class="bg-[#EFEAE0] p-2 sm:p-2.5">
                            @if ($hasValidPreviewFee)
                                {{-- Deferred / On-Demand PDF Preview: prevents UI freeze on open & iframe glitches on small screens --}}
                                <div
                                    x-show="!showPdfPreview"
                                    class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#1C1B1B]/40 bg-[#FFFBF4] px-4 py-8 text-center lg:h-[380px] xl:h-[460px]"
                                >
                                    <span class="hidden items-center gap-2 lg:inline-flex" aria-hidden="true">
                                        <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                                        <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                                        <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                                    </span>
                                    <p class="mt-2 hidden text-xs font-bold text-[#4D4844] lg:block">Menyiapkan pratinjau PDF invoice…</p>

                                    <div class="space-y-2.5 lg:hidden">
                                        <p class="text-xs font-black text-[#1C1B1B]">Pratinjau PDF siap dilihat</p>
                                        <p class="mx-auto max-w-xs text-[11px] font-medium leading-relaxed text-[#77716C]">
                                            Pada layar kecil, membuka PDF di tab baru jauh lebih ringan dan lancar.
                                        </p>
                                        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                                            <a
                                                href="{{ $previewUrl }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="neo-btn inline-flex items-center gap-1.5 rounded-xl bg-[#FFD56C] px-3 py-1.5 text-xs font-black text-[#1C1B1B]"
                                            >
                                                Buka PDF ↗
                                            </a>
                                            <button
                                                type="button"
                                                @click="enablePdfPreview()"
                                                class="neo-btn inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 text-xs font-extrabold text-[#1C1B1B]"
                                            >
                                                Muat di Sini
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="showPdfPreview" style="display: none;" class="relative">
                                    <div
                                        x-show="!pdfLoaded"
                                        class="pointer-events-none absolute inset-0 z-10 flex flex-col items-center justify-center gap-2 rounded-xl bg-[#FFFBF4]/90"
                                    >
                                        <span class="inline-flex items-center gap-2" aria-hidden="true">
                                            <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                                            <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                                            <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                                        </span>
                                        <span class="text-xs font-bold text-[#4D4844]">Merender PDF invoice…</span>
                                    </div>
                                    <template x-if="showPdfPreview">
                                        <iframe
                                            key="invoice-preview-{{ $previewVersion }}-{{ (int) $finalAddonFee }}"
                                            src="{{ $previewUrl }}"
                                            loading="lazy"
                                            @load="pdfLoaded = true"
                                            class="h-[340px] w-full rounded-xl border-2 border-[#1C1B1B] bg-white sm:h-[400px] xl:h-[460px]"
                                            title="Preview PDF Invoice"
                                        ></iframe>
                                    </template>
                                </div>
                            @else
                                <div class="flex h-[260px] flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#1C1B1B] bg-[#FFF5D6] p-6 text-center sm:h-[340px] xl:h-[460px]">
                                    <p class="text-sm font-black text-[#1C1B1B]">Pratinjau Invoice Menunggu Nominal Valid</p>
                                    <p class="mt-1.5 max-w-xs text-xs font-medium leading-relaxed text-[#4D4844]">
                                        Masukkan nominal fixed-price add-on lebih dari Rp0 pada kolom biaya untuk melihat pratinjau PDF dan mengaktifkan persetujuan.
                                    </p>
                                </div>
                            @endif
                        </div>
                    </section>

                    <section class="neo-card rounded-3xl p-4">
                        <h3 class="text-sm font-black text-[#1C1B1B]">Ringkasan Nilai</h3>
                        <dl class="mt-3 space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="font-medium text-[#77716C]">Subtotal item</dt>
                                <dd class="font-extrabold text-[#1C1B1B] tabular-nums">{{ \App\Models\Project::formatRupiah($itemsSubtotal) }}</dd>
                            </div>

                            @if ($adjustment !== 0)
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="font-medium text-[#77716C]">{{ $adjustment < 0 ? 'Diskon negosiasi' : 'Penyesuaian tambahan' }}</dt>
                                    <dd class="font-extrabold {{ $adjustment < 0 ? 'text-[#256D67]' : 'text-[#1C1B1B]' }} tabular-nums">
                                        {{ $adjustment < 0 ? '−' : '+' }}{{ \App\Models\Project::formatRupiah(abs($adjustment)) }}
                                    </dd>
                                </div>
                            @endif

                            <div class="flex items-center justify-between gap-3 border-t-2 border-dashed border-[#1C1B1B]/15 pt-2.5">
                                <dt class="font-black text-[#1C1B1B]">Total Add-On Final</dt>
                                <dd class="text-base font-black text-[#1C1B1B] tabular-nums">
                                    {{ \App\Models\Project::formatRupiah(max(0, (int) $finalAddonFee)) }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section class="neo-card-sm rounded-2xl bg-[#FFF5D6] p-4">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-black text-[#1C1B1B]">Kontrol manusia tetap aktif</p>
                                <p class="mt-1 text-[11px] font-medium leading-relaxed text-[#4D4844]">
                                    Agen AI tidak pernah menerima akses ke tool PDF atau email. Eksekusi hanya berjalan setelah tombol di bawah ditekan.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-2.5">
                        @if ($isEditable)
                            @if (in_array($status, [\App\Enums\ActionStatus::FAILED, \App\Enums\ActionStatus::APPROVED], true))
                                <button
                                    type="button"
                                    wire:click="retry"
                                    wire:confirm="Retry eksekusi? Invoice akan dibuat ulang dan email dikirim jika belum pernah sukses."
                                    wire:loading.attr="disabled"
                                    wire:target="retry,approve,reject"
                                    class="neo-btn inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-[#60B2AB] px-4 py-3 text-sm font-black text-[#1C1B1B] disabled:opacity-60"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span wire:loading.remove wire:target="retry">Retry Eksekusi</span>
                                    <span wire:loading wire:target="retry">Memproses…</span>
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="approve"
                                    wire:confirm="Approve & Execute? Invoice PDF akan dibuat dan email negosiasi dikirim ke klien."
                                    wire:loading.attr="disabled"
                                    wire:target="approve,retry,reject"
                                    class="neo-btn inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-[#FF7E67] px-4 py-3.5 text-sm font-black text-[#1C1B1B] disabled:opacity-60"
                                >
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                    <span wire:loading.remove wire:target="approve">Approve &amp; Execute</span>
                                    <span wire:loading wire:target="approve">Mengeksekusi…</span>
                                </button>
                            @endif

                            <button
                                type="button"
                                x-show="!rejectFormOpen"
                                @click="openRejectForm()"
                                wire:loading.attr="disabled"
                                wire:target="approve,retry,reject"
                                class="neo-btn inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-xs font-extrabold text-[#C93A2B] hover:bg-[#FFE8E3] disabled:opacity-60"
                            >
                                Tolak Aksi
                            </button>

                            <div
                                id="sonex-reject-confirm-box"
                                x-show="rejectFormOpen"
                                style="display: none;"
                                class="rounded-2xl border-2 border-[#1C1B1B] bg-[#FFE8E3] p-3.5 shadow-[3px_3px_0_#1C1B1B]"
                            >
                                <p class="text-xs font-black text-[#1C1B1B]">Konfirmasi Penolakan Aksi</p>
                                <p class="mt-0.5 text-[11px] font-medium leading-relaxed text-[#4D4844]">
                                    Tidak ada invoice PDF atau email yang akan dikirim ke klien.
                                </p>
                                <label for="rejection-reason" class="mt-2.5 block text-[11px] font-extrabold text-[#1C1B1B]">
                                    Alasan penolakan (opsional)
                                </label>
                                <textarea
                                    id="rejection-reason"
                                    wire:model="rejectionReason"
                                    rows="2"
                                    maxlength="500"
                                    placeholder="Contoh: nominal terlalu rendah, negosiasi ulang manual."
                                    class="neo-input-sm mt-1 block w-full rounded-xl bg-white px-3 py-2 text-xs font-medium"
                                ></textarea>
                                @error('rejectionReason')
                                    <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p>
                                @enderror
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        wire:click="reject"
                                        wire:loading.attr="disabled"
                                        wire:target="reject,approve,retry"
                                        class="neo-btn inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#C93A2B] px-3.5 py-2 text-xs font-black text-white hover:bg-[#A92D20] disabled:opacity-60"
                                    >
                                        <span wire:loading.remove wire:target="reject">Ya, Tolak Aksi</span>
                                        <span wire:loading.inline-flex wire:target="reject" class="hidden items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1" aria-hidden="true">
                                                <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-white"></span>
                                                <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-white"></span>
                                                <span class="sonex-apple-pulse-dot h-1.5 w-1.5 rounded-full bg-white"></span>
                                            </span>
                                            <span>Menolak…</span>
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="rejectFormOpen = false"
                                        wire:loading.attr="disabled"
                                        wire:target="reject"
                                        class="neo-btn rounded-xl bg-white px-3.5 py-2 text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6] disabled:opacity-60"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>
                        @elseif ($status === \App\Enums\ActionStatus::EXECUTED)
                            <a
                                href="{{ route('approvals.download-pdf', $action) }}"
                                class="neo-btn inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-[#60B2AB] px-4 py-3 text-sm font-black text-[#1C1B1B]"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Download PDF Invoice
                            </a>
                        @elseif ($status === \App\Enums\ActionStatus::APPROVED)
                            <div class="neo-card-sm rounded-2xl bg-[#E5F4F2] px-4 py-3 text-xs font-bold text-[#1C1B1B]">
                                Aksi sedang diproses. Tunggu hingga status berubah menjadi Tereksekusi atau Gagal.
                            </div>
                        @else
                            <div class="neo-card-sm rounded-2xl bg-white px-4 py-3 text-xs font-bold text-[#4D4844]">
                                Aksi ini sudah final dan tidak dapat diubah lagi.
                            </div>
                        @endif

                        <button
                            type="button"
                            wire:click="close"
                            class="neo-btn inline-flex w-full items-center justify-center rounded-2xl bg-white px-4 py-2.5 text-xs font-extrabold text-[#4D4844] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
                        >
                            Tutup
                        </button>
                    </section>
                </div>
            </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
