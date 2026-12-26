<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Modul 1 · Smart Brief Audit</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Project Intake & Red-Flag Auditor</h2>
            <p class="mt-1 text-sm text-zinc-500">
                Paste chat kesepakatan atau unggah PDF brief. AI SONEX akan mengekstrak struktur proyek, mendeteksi red flags,
                dan menghitung skor risiko. Kamu tetap bisa mengedit semua hasil sebelum menyimpan baseline.
            </p>
        </div>

        <a
            href="{{ route('projects.index') }}"
            class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 shadow-2xs transition hover:border-zinc-300 hover:bg-zinc-50 sm:self-end"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            <span>Kembali ke Proyek</span>
        </a>
    </div>

    <x-toast />

    @if ($auditError)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Audit gagal</p>
            <p class="mt-1 leading-relaxed">{{ $auditError }}</p>
        </div>
    @endif

    @error('audit')
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
            {{ $message }}
        </div>
    @enderror

    <section class="rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
        <div class="flex gap-1 border-b border-zinc-200/80 p-2">
            <button
                type="button"
                wire:click="$set('mode', 'paste')"
                class="rounded-xl px-4 py-2 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 focus-visible:ring-offset-2 {{ $mode === 'paste' ? 'bg-zinc-950 text-white' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}"
            >
                1. Paste Chat Kesepakatan
            </button>
            <button
                type="button"
                wire:click="$set('mode', 'pdf')"
                class="rounded-xl px-4 py-2 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-zinc-950 focus-visible:ring-offset-2 {{ $mode === 'pdf' ? 'bg-zinc-950 text-white' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}"
            >
                2. Unggah PDF Brief
            </button>
        </div>

        <div class="space-y-4 p-5">
            @if ($mode === 'paste')
                <div>
                    <label for="brief-text" class="block text-sm font-medium text-zinc-700">Teks chat / kesepakatan awal</label>
                    <textarea
                        id="brief-text"
                        rows="8"
                        wire:model="briefText"
                        placeholder="Contoh: Nilai kontrak Rp2.000.000, DP 50% di awal, ruang lingkup 1 landing page statis, revisi maksimal 2x minor, deadline 14 hari..."
                        class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed text-zinc-950 focus:border-zinc-950 focus:outline-none"
                    ></textarea>
                    @error('briefText') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            @else
                <div>
                    <label for="brief-pdf" class="block text-sm font-medium text-zinc-700">File PDF brief / kontrak</label>
                    <div class="mt-1.5 rounded-xl border border-dashed border-zinc-300 bg-zinc-50/80 p-4 transition hover:border-zinc-400">
                        <div class="flex flex-col items-center justify-center gap-2 py-2 text-center sm:flex-row sm:justify-start sm:text-left">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-zinc-100 text-zinc-500">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <input
                                    id="brief-pdf"
                                    type="file"
                                    wire:model="briefPdf"
                                    accept="application/pdf,.pdf"
                                    class="block w-full cursor-pointer text-sm text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-950 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                                >
                                <p class="mt-1.5 text-xs text-zinc-500">Maksimal 10 MB. PDF hasil scan tanpa layer teks tidak dapat dibaca.</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                        <span wire:loading wire:target="briefPdf" class="inline-flex items-center gap-1.5 font-medium text-zinc-700">
                            <svg class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                            </svg>
                            Mengunggah file...
                        </span>
                        @if ($briefPdf)
                            <span class="inline-flex items-center gap-1.5 font-medium text-emerald-700">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Siap diaudit: {{ $briefPdf->getClientOriginalName() }}
                            </span>
                        @endif
                    </div>
                    @error('briefPdf') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="flex items-start justify-between gap-4 rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4">
                <div>
                    <p class="text-sm font-semibold text-zinc-900">Auto-Masking PII sebelum diproses oleh AI</p>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-500">
                        Menyamarkan email, nomor HP/WA, NIK, dan nomor rekening menjadi token, lalu dipulihkan kembali secara lokal
                        saat hasil audit ditampilkan. Teks asli tetap tersimpan utuh di database proyek.
                    </p>
                </div>
                <label class="relative inline-flex shrink-0 cursor-pointer items-center pt-0.5">
                    <input type="checkbox" wire:model="maskPii" class="peer sr-only">
                    <div class="h-6 w-11 rounded-full bg-zinc-300 transition peer-checked:bg-zinc-950 after:absolute after:top-1 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-5"></div>
                </label>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-4">
                <p class="text-xs text-zinc-500">
                    Hasil AI adalah bantuan awal, bukan nasihat hukum. Periksa ulang red flags sebelum dipakai.
                </p>
                <button
                    type="button"
                    wire:click="auditWithAi"
                    wire:loading.attr="disabled"
                    wire:target="auditWithAi,briefPdf"
                    class="inline-flex items-center gap-2 rounded-xl bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg wire:loading.remove wire:target="auditWithAi" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8L12 3z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z" />
                    </svg>
                    <span wire:loading.remove wire:target="auditWithAi">Audit dengan AI</span>
                    <span wire:loading wire:target="auditWithAi">Menganalisis brief...</span>
                </button>
            </div>
        </div>
    </section>

    @if ($audited)
        @php
            $risk = \App\Enums\RiskLevel::tryFrom($riskLevel);
        @endphp

        <section class="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
            <div class="flex flex-col gap-3 border-b border-zinc-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Hasil Audit AI</p>
                    <h3 class="mt-1 text-lg font-bold tracking-tight text-zinc-950">Preview & Edit Sebelum Disimpan</h3>
                    <p class="mt-1 text-xs text-zinc-500">Semua field di bawah bisa kamu ubah manual. Skor risiko menentukan level: 0–34 aman, 35–64 waspada, 65–100 berisiko tinggi.</p>
                </div>
                @if ($risk)
                    <span class="inline-flex shrink-0 items-center rounded-full px-3 py-1 text-xs font-semibold {{ $risk->badgeClasses() }}">
                        {{ $risk->label() }} · {{ $riskScore }}/100
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-sm font-medium text-zinc-700">Nama proyek</label>
                    <input id="title" type="text" wire:model="title" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none">
                    @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="client-name" class="block text-sm font-medium text-zinc-700">Nama klien</label>
                    <input id="client-name" type="text" wire:model="clientName" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none">
                    @error('clientName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="client-email" class="block text-sm font-medium text-zinc-700">Email klien</label>
                    <input id="client-email" type="email" wire:model="clientEmail" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none">
                    @error('clientEmail') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="base-budget" class="block text-sm font-medium text-zinc-700">Nilai kontrak awal (IDR)</label>
                    <input
                        id="base-budget"
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        wire:ignore.self
                        x-data="sonexCurrencyInput({ model: 'baseBudget', live: false, allowEmpty: false, max: 1000000000000 })"
                        :value="display"
                        @input="onInput($event)"
                        @focus="onFocus()"
                        @blur="onBlur()"
                        class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none"
                    >
                    @error('baseBudget') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="max-revisions" class="block text-sm font-medium text-zinc-700">Batas revisi</label>
                    <input id="max-revisions" type="number" min="0" max="99" wire:model="maxRevisions" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none">
                    @error('maxRevisions') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="deadline" class="block text-sm font-medium text-zinc-700">Deadline</label>
                    <input id="deadline" type="date" wire:model="deadline" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none">
                    @error('deadline') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="risk-score" class="block text-sm font-medium text-zinc-700">Skor risiko (0–100)</label>
                    <input id="risk-score" type="number" min="0" max="100" wire:model.live="riskScore" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none">
                    @error('riskScore') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="audit-summary" class="block text-sm font-medium text-zinc-700">Ringkasan audit</label>
                    <textarea id="audit-summary" rows="3" wire:model="auditSummary" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed text-zinc-950 focus:border-zinc-950 focus:outline-none"></textarea>
                    @error('auditSummary') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-3 border-t border-zinc-100 pt-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-zinc-950">Baseline Deliverables ({{ count($scopeItems) }})</h4>
                        <p class="text-xs text-zinc-500">Daftar pekerjaan yang disepakati di awal.</p>
                    </div>
                    <button type="button" wire:click="addScopeItem" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50">
                        + Tambah Item
                    </button>
                </div>

                @error('scopeItems') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                <div class="space-y-3">
                    @foreach ($scopeItems as $index => $item)
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50/60 p-3.5" wire:key="scope-item-{{ $index }}">
                            <div class="flex items-start gap-3">
                                <span class="mt-2.5 w-5 shrink-0 text-center text-xs font-bold text-zinc-400 tabular-nums">{{ $index + 1 }}</span>
                                <div class="grid flex-1 grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <input type="text" wire:model="scopeItems.{{ $index }}.title" placeholder="Judul deliverable" class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm font-medium text-zinc-950 focus:border-zinc-950 focus:outline-none">
                                        @error('scopeItems.'.$index.'.title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <input type="text" wire:model="scopeItems.{{ $index }}.description" placeholder="Deskripsi singkat (opsional)" class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs text-zinc-700 focus:border-zinc-950 focus:outline-none">
                                    </div>
                                </div>
                                <button type="button" wire:click="removeScopeItem({{ $index }})" class="mt-1.5 shrink-0 rounded-lg p-1.5 text-zinc-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus item">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-3 border-t border-zinc-100 pt-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-semibold text-zinc-950">Red Flags ({{ count($redFlags) }})</h4>
                        <p class="text-xs text-zinc-500">Risiko kontrak yang terdeteksi agen.</p>
                    </div>
                    <button type="button" wire:click="addRedFlag" class="rounded-lg border border-zinc-200 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50">
                        + Tambah Flag
                    </button>
                </div>

                @forelse ($redFlags as $index => $flag)
                    <div class="rounded-xl border border-zinc-200 bg-white p-3.5" wire:key="red-flag-{{ $index }}">
                        <div class="flex items-start gap-3">
                            <div class="grid flex-1 grid-cols-1 gap-2.5 sm:grid-cols-4">
                                <div class="sm:col-span-3">
                                    <input type="text" wire:model="redFlags.{{ $index }}.title" placeholder="Judul red flag" class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm font-medium text-zinc-950 focus:border-zinc-950 focus:outline-none">
                                    @error('redFlags.'.$index.'.title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <select wire:model="redFlags.{{ $index }}.severity" class="block w-full rounded-lg border border-zinc-300 bg-white px-2.5 py-2 text-xs font-medium text-zinc-800 focus:border-zinc-950 focus:outline-none">
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <textarea rows="2" wire:model="redFlags.{{ $index }}.explanation" placeholder="Penjelasan risiko" class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs text-zinc-700 focus:border-zinc-950 focus:outline-none"></textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <textarea rows="2" wire:model="redFlags.{{ $index }}.recommendation" placeholder="Rekomendasi klausul perbaikan" class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs text-zinc-700 focus:border-zinc-950 focus:outline-none"></textarea>
                                </div>
                            </div>
                            <button type="button" wire:click="removeRedFlag({{ $index }})" class="mt-1.5 shrink-0 rounded-lg p-1.5 text-zinc-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus flag">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-zinc-200 px-3.5 py-6 text-center text-xs text-zinc-500">
                        Tidak ada red flag terdeteksi. Tetap periksa klausul pembayaran dan revisi secara manual.
                    </p>
                @endforelse
            </div>

            <div class="space-y-2 border-t border-zinc-100 pt-4">
                <label for="brief-raw" class="block text-sm font-medium text-zinc-700">Teks brief yang disimpan (raw_brief)</label>
                <textarea id="brief-raw" rows="5" wire:model="briefText" class="block w-full rounded-xl border border-zinc-300 bg-zinc-50 px-3.5 py-2.5 text-xs leading-relaxed text-zinc-700 focus:border-zinc-950 focus:outline-none"></textarea>
                @error('briefText') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col gap-3 border-t border-zinc-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-zinc-500">
                    @if ($runId)
                        Trace run: <span class="font-mono text-[11px] text-zinc-700">{{ $runId }}</span>
                    @endif
                </p>
                <button
                    type="button"
                    wire:click="saveProject"
                    wire:loading.attr="disabled"
                    wire:target="saveProject"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="saveProject">Simpan Proyek & Baseline</span>
                    <span wire:loading wire:target="saveProject">Menyimpan...</span>
                </button>
            </div>
        </section>
    @endif
</div>
