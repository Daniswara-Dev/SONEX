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
@endphp

<div
    class="fixed inset-0 z-[70] overflow-y-auto"
    role="dialog"
    aria-modal="true"
    aria-label="Review aksi agen"
    x-on:keydown.escape.window="$wire.close()"
>
    <button
        type="button"
        wire:click="close"
        class="fixed inset-0 cursor-default bg-zinc-950/50 backdrop-blur-sm"
        aria-label="Tutup modal"
    ></button>

    <div class="relative mx-auto my-4 w-full max-w-7xl px-3 sm:my-8 sm:px-6">
        <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-2xl">
            {{-- Modal Header --}}
            <div class="flex flex-col gap-3 border-b border-zinc-200/80 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-zinc-950 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                            HITL Review
                        </span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $status->badgeClasses() }}">
                            {{ $status->label() }}
                        </span>
                        <span class="text-xs text-zinc-400">{{ $action->created_at->format('d M Y H:i') }}</span>
                    </div>
                    <h2 class="mt-2 truncate text-lg font-bold tracking-tight text-zinc-950">
                        {{ $action->project->title }}
                    </h2>
                    <p class="mt-0.5 text-xs text-zinc-500">
                        Klien: <span class="font-medium text-zinc-700">{{ $action->project->client_name }}</span>
                        · {{ $action->project->client_email }}
                        @if ($action->invoice_number)
                            · <span class="font-mono text-[11px]">{{ $action->invoice_number }}</span>
                        @endif
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="close"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center self-start rounded-xl border border-zinc-200 bg-white text-zinc-500 transition hover:border-zinc-300 hover:bg-zinc-50 hover:text-zinc-900"
                    aria-label="Tutup"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Alerts --}}
            @if (session('status'))
                <div class="mx-5 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($statusMessage)
                <div class="mx-5 mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
                    {{ $statusMessage }}
                </div>
            @endif

            @if ($status === \App\Enums\ActionStatus::FAILED && $action->execution_error)
                <div class="mx-5 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">Eksekusi sebelumnya gagal</p>
                    <p class="mt-1 text-xs leading-relaxed">{{ $action->execution_error }}</p>
                    <p class="mt-1.5 text-xs">Perbaiki konfigurasi SMTP/PDF lalu tekan <strong>Retry</strong>. Data proyek tidak akan terduplikasi.</p>
                </div>
            @endif

            @if ($status === \App\Enums\ActionStatus::REJECTED && $action->rejection_reason)
                <div class="mx-5 mt-4 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-sm text-zinc-700">
                    <p class="font-semibold text-zinc-900">Aksi ditolak oleh manusia</p>
                    <p class="mt-1 text-xs leading-relaxed">{{ $action->rejection_reason }}</p>
                </div>
            @endif

            @error('execution')
                <div class="mx-5 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    {{ $message }}
                </div>
            @enderror

            <div class="grid grid-cols-1 gap-0 lg:grid-cols-[minmax(0,1.02fr)_minmax(0,0.98fr)]">
                {{-- Left: Context + Email Editor --}}
                <div class="min-w-0 space-y-6 border-b border-zinc-200/80 px-5 py-5 lg:border-r lg:border-b-0">
                    {{-- Side-by-side comparison --}}
                    <section>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-zinc-950">Perbandingan Lingkup</h3>
                            @if (is_scalar($verdict) && (string) $verdict !== '')
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                    {{ $verdict }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="min-w-0 break-words rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3.5">
                                <p class="text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">Kesepakatan Awal</p>
                                <div class="mt-1.5 text-xs leading-relaxed text-zinc-700">
                                    @if (is_array($agreedScope) && $agreedScope !== [])
                                        <ul class="list-disc space-y-1 pl-4">
                                            @foreach ($agreedScope as $line)
                                                <li>{{ is_scalar($line) ? $line : json_encode($line, JSON_UNESCAPED_UNICODE) }}</li>
                                            @endforeach
                                        </ul>
                                    @elseif (is_scalar($agreedScope) && (string) $agreedScope !== '')
                                        <p>{{ $agreedScope }}</p>
                                    @else
                                        <p class="text-zinc-400">Tidak tersedia pada payload.</p>
                                    @endif
                                </div>
                            </div>

                            <div class="min-w-0 break-words rounded-xl border border-amber-200/80 bg-amber-50/40 p-3.5">
                                <p class="text-[11px] font-semibold tracking-wider text-amber-700 uppercase">Permintaan Baru</p>
                                <div class="mt-1.5 whitespace-pre-line text-xs leading-relaxed text-amber-950">
                                    {{ trim($newRequestText) !== '' ? $newRequestText : 'Tidak ada detail permintaan pada payload.' }}
                                </div>
                            </div>
                        </div>

                        @if (is_scalar($reasoning) && (string) $reasoning !== '')
                            <p class="mt-3 rounded-xl border border-zinc-200/80 bg-white p-3.5 text-xs leading-relaxed text-zinc-600">
                                <strong class="text-zinc-800">Analisis agen:</strong> {{ $reasoning }}
                            </p>
                        @endif

                        @if ($comparison !== [])
                            <details class="mt-3 min-w-0 overflow-hidden rounded-xl border border-zinc-200/80 bg-white">
                                <summary class="cursor-pointer px-3.5 py-2.5 text-xs font-semibold text-zinc-600 hover:text-zinc-900">
                                    Lihat data perbandingan lengkap
                                </summary>
                                <pre class="max-h-56 w-full max-w-full overflow-auto whitespace-pre-wrap break-words border-t border-zinc-100 bg-zinc-50/70 px-3.5 py-3 font-mono text-[10px] leading-relaxed text-zinc-600">{{ $payload->comparisonJson() }}</pre>
                            </details>
                        @endif
                    </section>

                    {{-- Add-on items --}}
                    <section>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-zinc-950">Rincian Add-On (Fixed-Price)</h3>
                            @if ($payload->pricingModel === 'hybrid_task_based' && is_array($payload->pricingBreakdown))
                                <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[10px] font-semibold text-zinc-700">
                                    {{ $payload->pricingBreakdown['category_label'] ?? 'Hybrid Task-Based' }}
                                    · Scope {{ $payload->pricingBreakdown['scope_label'] ?? 'Standar' }}
                                    · {{ strtoupper((string) ($payload->pricingBreakdown['complexity'] ?? 'medium')) }}
                                </span>
                            @endif
                        </div>

                        @if ($payload->requiresManualPricing)
                            <div class="mt-2.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                                <strong>Nominal perlu ditentukan manual:</strong> Kategori pekerjaan ini belum memiliki nilai dasar di <em>Pricing &amp; Privasi</em>. Masukkan nominal fixed-price akhir pada kolom biaya di bawah sebelum menyetujui.
                            </div>
                        @elseif ($payload->formulaSummary)
                            <div class="mt-2.5 rounded-xl border border-zinc-200/80 bg-zinc-50 px-3.5 py-2 font-mono text-[11px] text-zinc-700">
                                {{ $payload->formulaSummary }}
                            </div>
                        @endif

                        <div class="mt-3 overflow-x-auto rounded-xl border border-zinc-200/80">
                            <table class="min-w-full divide-y divide-zinc-200/80 text-left text-xs">
                                <thead class="bg-zinc-50/80">
                                    <tr class="text-[10px] font-semibold tracking-wider text-zinc-500 uppercase">
                                        <th class="px-3.5 py-2.5">Pekerjaan</th>
                                        <th class="px-3.5 py-2.5 text-right">Indikasi Effort</th>
                                        <th class="px-3.5 py-2.5 text-right">Estimasi Fixed</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-100">
                                    @forelse ($payload->items as $item)
                                        <tr>
                                            <td class="px-3.5 py-3">
                                                <p class="font-semibold text-zinc-900">{{ $item['title'] }}</p>
                                                @if ($item['description'] !== '')
                                                    <p class="mt-0.5 text-[11px] leading-relaxed text-zinc-500">{{ $item['description'] }}</p>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-3 text-right text-zinc-600 tabular-nums">
                                                {{ $item['estimated_hours'] > 0 ? rtrim(rtrim(number_format((float) $item['estimated_hours'], 2, ',', '.'), '0'), ',') : '—' }}
                                            </td>
                                            <td class="px-3.5 py-3 text-right font-semibold text-zinc-900 tabular-nums">
                                                {{ \App\Models\Project::formatRupiah((int) $item['subtotal']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-3.5 py-6 text-center text-zinc-500">Belum ada rincian item.</td>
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
                                <h3 class="text-sm font-semibold text-zinc-950">Gaya Bahasa Negosiasi</h3>
                                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    @foreach ($tones as $toneOption)
                                        <label
                                            class="cursor-pointer rounded-xl border p-3 transition {{ $tone === $toneOption->value ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200 bg-white text-zinc-800 hover:border-zinc-300' }}"
                                        >
                                            <input type="radio" wire:model.live="tone" value="{{ $toneOption->value }}" class="sr-only">
                                            <span class="block text-xs font-semibold">{{ $toneOption->label() }}</span>
                                            <span class="mt-1 block text-[10px] leading-relaxed {{ $tone === $toneOption->value ? 'text-zinc-300' : 'text-zinc-500' }}">
                                                {{ $toneOption->description() }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="rounded-xl border border-sky-200/80 bg-sky-50/50 p-3.5">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                                    <div class="flex-1">
                                        <label for="regeneration-instruction" class="block text-[11px] font-semibold text-sky-900">
                                            Opsi regenerasi via Gemini (opsional)
                                        </label>
                                        <input
                                            id="regeneration-instruction"
                                            type="text"
                                            wire:model="regenerationInstruction"
                                            placeholder="Contoh: lebih singkat, tekankan tenggat, tawarkan pembayaran 2 termin"
                                            class="mt-1.5 block w-full rounded-lg border border-sky-200 bg-white px-3 py-2 text-xs text-zinc-900 focus:border-sky-500 focus:outline-none"
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="regenerate"
                                        wire:loading.attr="disabled"
                                        wire:target="regenerate"
                                        class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-sky-300 bg-white px-3 py-2 text-xs font-semibold text-sky-800 transition hover:bg-sky-100 disabled:opacity-60"
                                    >
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span wire:loading.remove wire:target="regenerate">Regenerate</span>
                                        <span wire:loading wire:target="regenerate">Memproses…</span>
                                    </button>
                                </div>
                                @error('regeneration')
                                    <p class="mt-1.5 text-[11px] font-medium text-rose-700">{{ $message }}</p>
                                @enderror
                                <p class="mt-1.5 text-[10px] leading-relaxed text-sky-700">
                                    Gemini hanya menulis ulang teks email. PDF dan pengiriman email tetap terkunci di balik tombol Approve.
                                </p>
                            </div>

                            <div>
                                <label for="email-subject" class="block text-xs font-semibold text-zinc-700">Subjek Email</label>
                                <input
                                    id="email-subject"
                                    type="text"
                                    wire:model="emailSubject"
                                    maxlength="180"
                                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none"
                                >
                                @error('emailSubject') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <div class="flex items-center justify-between">
                                    <label for="email-body" class="block text-xs font-semibold text-zinc-700">Isi Email ke Klien</label>
                                    <span class="text-[10px] text-zinc-400">{{ strlen($emailBody) }}/10000</span>
                                </div>
                                <textarea
                                    id="email-body"
                                    wire:model="emailBody"
                                    rows="11"
                                    maxlength="10000"
                                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 font-mono text-xs leading-relaxed text-zinc-900 focus:border-zinc-950 focus:outline-none"
                                ></textarea>
                                @error('emailBody') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                                <p class="mt-1 text-[10px] leading-relaxed text-zinc-400">
                                    Email dikirim sebagai teks biasa. Baris baru akan dipertahankan.
                                </p>
                            </div>

                            <div>
                                <label for="final-addon-fee" class="block text-xs font-semibold text-zinc-700">Nominal Add-On Final (IDR)</label>
                                <div class="mt-1.5 flex items-center gap-2">
                                    <span class="text-sm font-semibold text-zinc-500">Rp</span>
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
                                        class="block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-bold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none"
                                    >
                                </div>
                                @error('finalAddonFee') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                                <p class="mt-1 text-[10px] leading-relaxed text-zinc-400">
                                    Mengubah nominal akan memperbarui preview PDF. Total ini juga yang masuk ke nilai proyek setelah approve.
                                </p>
                            </div>

                            @if ($showRejectForm)
                                <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-3.5">
                                    <label for="rejection-reason" class="block text-xs font-semibold text-rose-900">Alasan Penolakan (opsional)</label>
                                    <textarea
                                        id="rejection-reason"
                                        wire:model="rejectionReason"
                                        rows="2"
                                        maxlength="500"
                                        placeholder="Contoh: nominal terlalu rendah, negosiasi ulang secara manual."
                                        class="mt-1.5 block w-full rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs text-zinc-900 focus:border-rose-500 focus:outline-none"
                                    ></textarea>
                                    @error('rejectionReason') <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p> @enderror
                                    <div class="mt-2 flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="reject"
                                            wire:confirm="Tolak aksi ini? Tidak ada invoice atau email yang akan dikirim."
                                            wire:loading.attr="disabled"
                                            wire:target="reject"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-rose-700 disabled:opacity-60"
                                        >
                                            Konfirmasi Tolak
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="toggleRejectForm"
                                            class="rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
                                        >
                                            Batal
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </section>
                    @else
                        {{-- Read-only email snapshot --}}
                        <section class="space-y-3">
                            <h3 class="text-sm font-semibold text-zinc-950">Email yang Dikirim</h3>
                            <div class="min-w-0 break-words rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3.5">
                                <p class="text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">Subjek</p>
                                <p class="mt-1 text-sm font-semibold text-zinc-900">{{ $emailSubject }}</p>
                                <p class="mt-3 text-[11px] font-semibold tracking-wider text-zinc-400 uppercase">Isi</p>
                                <pre class="mt-1 max-h-72 overflow-auto whitespace-pre-wrap break-words font-sans text-xs leading-relaxed text-zinc-700">{{ $emailBody }}</pre>
                            </div>
                        </section>
                    @endif
                </div>

                {{-- Right: PDF Preview + Summary + Actions --}}
                <div class="min-w-0 space-y-5 bg-zinc-50/50 px-5 py-5">
                    <section class="rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
                        <div class="flex items-center justify-between gap-3 border-b border-zinc-200/80 px-4 py-3">
                            <div>
                                <h3 class="text-sm font-semibold text-zinc-950">Live Preview Invoice</h3>
                                <p class="mt-0.5 text-[11px] text-zinc-500">PDF dirender dari data yang sedang Anda edit.</p>
                            </div>
                            @if ($hasValidPreviewFee)
                                <a
                                    href="{{ $previewUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-zinc-600 transition hover:border-zinc-300 hover:bg-zinc-50"
                                >
                                    Buka PDF
                                </a>
                            @endif
                        </div>

                        <div class="bg-zinc-100/70 p-2">
                            @if ($hasValidPreviewFee)
                                <iframe
                                    key="invoice-preview-{{ $previewVersion }}-{{ (int) $finalAddonFee }}"
                                    src="{{ $previewUrl }}"
                                    class="h-[540px] w-full rounded-lg border border-zinc-200 bg-white"
                                    title="Preview PDF Invoice"
                                ></iframe>
                            @else
                                <div class="flex h-[540px] flex-col items-center justify-center rounded-lg border border-dashed border-amber-300 bg-amber-50/70 p-6 text-center">
                                    <p class="text-sm font-semibold text-amber-950">Pratinjau Invoice Menunggu Nominal Valid</p>
                                    <p class="mt-1.5 max-w-xs text-xs leading-relaxed text-amber-800">
                                        Masukkan nominal fixed-price add-on lebih dari Rp0 pada kolom biaya untuk melihat pratinjau PDF dan mengaktifkan persetujuan.
                                    </p>
                                </div>
                            @endif
                        </div>
                    </section>

                    <section class="rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-2xs">
                        <h3 class="text-sm font-semibold text-zinc-950">Ringkasan Nilai</h3>
                        <dl class="mt-3 space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-zinc-500">Subtotal item</dt>
                                <dd class="font-semibold text-zinc-900 tabular-nums">{{ \App\Models\Project::formatRupiah($itemsSubtotal) }}</dd>
                            </div>

                            @if ($adjustment !== 0)
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-zinc-500">{{ $adjustment < 0 ? 'Diskon negosiasi' : 'Penyesuaian tambahan' }}</dt>
                                    <dd class="font-semibold {{ $adjustment < 0 ? 'text-emerald-700' : 'text-zinc-900' }} tabular-nums">
                                        {{ $adjustment < 0 ? '−' : '+' }}{{ \App\Models\Project::formatRupiah(abs($adjustment)) }}
                                    </dd>
                                </div>
                            @endif

                            <div class="flex items-center justify-between gap-3 border-t border-zinc-200/80 pt-2.5">
                                <dt class="font-semibold text-zinc-900">Total Add-On Final</dt>
                                <dd class="text-base font-bold text-zinc-950 tabular-nums">
                                    {{ \App\Models\Project::formatRupiah(max(0, (int) $finalAddonFee)) }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section class="rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-2xs">
                        <div class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-semibold text-zinc-900">Kontrol manusia tetap aktif</p>
                                <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">
                                    Integrasi Gemini tidak pernah menerima akses ke tool PDF atau email. Eksekusi hanya berjalan setelah tombol di bawah ditekan.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-2">
                        @if ($isEditable)
                            @if (in_array($status, [\App\Enums\ActionStatus::FAILED, \App\Enums\ActionStatus::APPROVED], true))
                                <button
                                    type="button"
                                    wire:click="retry"
                                    wire:confirm="Retry eksekusi? Invoice akan dibuat ulang dan email dikirim jika belum pernah sukses."
                                    wire:loading.attr="disabled"
                                    wire:target="retry,approve,reject"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:opacity-60"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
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
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-zinc-950 px-4 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800 disabled:opacity-60"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                    <span wire:loading.remove wire:target="approve">Approve & Execute</span>
                                    <span wire:loading wire:target="approve">Mengeksekusi…</span>
                                </button>
                            @endif

                            @if (! $showRejectForm)
                                <button
                                    type="button"
                                    wire:click="toggleRejectForm"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-xs font-semibold text-zinc-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700"
                                >
                                    Tolak Aksi
                                </button>
                            @endif
                        @elseif ($status === \App\Enums\ActionStatus::EXECUTED)
                            <a
                                href="{{ route('approvals.download-pdf', $action) }}"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Download PDF Invoice
                            </a>
                        @elseif ($status === \App\Enums\ActionStatus::APPROVED)
                            <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs font-medium text-sky-800">
                                Aksi sedang diproses. Tunggu hingga status berubah menjadi Tereksekusi atau Gagal.
                            </div>
                        @else
                            <div class="rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-xs font-medium text-zinc-600">
                                Aksi ini sudah final dan tidak dapat diubah lagi.
                            </div>
                        @endif

                        <button
                            type="button"
                            wire:click="close"
                            class="inline-flex w-full items-center justify-center rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-xs font-semibold text-zinc-500 transition hover:bg-zinc-50 hover:text-zinc-800"
                        >
                            Tutup
                        </button>
                    </section>
                </div>
            </div>
        </div>
    </div>
</div>
