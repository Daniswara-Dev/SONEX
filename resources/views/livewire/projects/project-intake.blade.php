<div data-sonex-projects="intake" class="mx-auto max-w-5xl space-y-6">
    <div class="neo-hero-panel flex flex-col gap-3.5 rounded-3xl p-4 sm:flex-row sm:items-end sm:justify-between sm:p-5">
        <div class="min-w-0">
            <span data-projects-hero-pill data-projects-reveal class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-[#FFF5D6] px-2.5 py-0.5 text-[10px] font-black tracking-wider text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
                Modul 1 · Smart Brief Audit
            </span>
            <h2 data-gsap-heading data-projects-reveal class="mt-2.5 text-2xl font-black tracking-tight text-[#1C1B1B] sm:text-3xl">Project Intake &amp; Red-Flag Auditor</h2>
            <p data-gsap-hero-item data-projects-reveal class="mt-1.5 text-sm font-medium leading-relaxed text-[#5C5550]">
                Paste chat kesepakatan atau unggah PDF brief. AI SONEX akan mengekstrak struktur proyek, mendeteksi red flags,
                dan menghitung skor risiko. Kamu tetap bisa mengedit semua hasil sebelum menyimpan baseline.
            </p>
        </div>

        <div data-projects-hero-cta data-projects-reveal class="shrink-0 self-start sm:self-end">
            <a
                href="{{ route('projects.index') }}"
                class="neo-btn inline-flex items-center gap-2 rounded-2xl bg-white px-3.5 py-2 text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Proyek</span>
            </a>
        </div>
    </div>

    <x-toast />

    @if ($auditError)
        <div class="neo-card-sm rounded-2xl bg-[#FFE8E3] px-4 py-3 text-sm text-[#1C1B1B]">
            <p class="font-black text-[#C93A2B]">Audit gagal</p>
            <p class="mt-1 font-medium leading-relaxed">{{ $auditError }}</p>
        </div>
    @endif

    @error('audit')
        <div class="neo-card-sm rounded-2xl bg-[#FFF5D6] px-4 py-3 text-sm font-bold text-[#1C1B1B]">
            {{ $message }}
        </div>
    @enderror

    <section data-projects-panel="intake" data-projects-reveal class="neo-card overflow-hidden rounded-3xl">
        <div class="flex flex-wrap gap-2 border-b-2 border-[#1C1B1B] bg-[#FFFBF4] p-3">
            <button
                type="button"
                wire:click="$set('mode', 'paste')"
                class="neo-btn rounded-xl px-4 py-2 text-xs font-black sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1C1B1B] {{ $mode === 'paste' ? 'bg-[#1C1B1B] text-[#FFD56C]' : 'bg-white text-[#4D4844] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
            >
                1. Paste Chat Kesepakatan
            </button>
            <button
                type="button"
                wire:click="$set('mode', 'pdf')"
                class="neo-btn rounded-xl px-4 py-2 text-xs font-black sm:text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1C1B1B] {{ $mode === 'pdf' ? 'bg-[#1C1B1B] text-[#FFD56C]' : 'bg-white text-[#4D4844] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
            >
                2. Unggah PDF Brief
            </button>
        </div>

        <div class="space-y-4 p-5 sm:p-6">
            @if ($mode === 'paste')
                <div wire:key="intake-mode-paste" data-intake-mode-panel>
                    <label for="brief-text" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Teks chat / kesepakatan awal</label>
                    <textarea
                        id="brief-text"
                        rows="8"
                        wire:model="briefText"
                        placeholder="Contoh: Nilai kontrak Rp2.000.000, DP 50% di awal, ruang lingkup 1 landing page statis, revisi maksimal 2x minor, deadline 14 hari..."
                        class="neo-input mt-2 block w-full rounded-2xl px-4 py-3 text-sm leading-relaxed"
                    ></textarea>
                    @error('briefText') <p class="mt-1.5 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>
            @else
                <div wire:key="intake-mode-pdf" data-intake-mode-panel>
                    <label for="brief-pdf" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">File PDF brief / kontrak</label>
                    <div class="mt-2 rounded-2xl border-2 border-dashed border-[#1C1B1B] bg-[#FFFBF4] p-5 transition hover:bg-[#FFF5D6]/55">
                        <div class="flex flex-col items-center justify-center gap-3 py-2 text-center sm:flex-row sm:justify-start sm:text-left">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <input
                                    id="brief-pdf"
                                    type="file"
                                    wire:model="briefPdf"
                                    accept="application/pdf,.pdf"
                                    class="block w-full cursor-pointer text-sm font-medium text-[#4D4844] file:mr-3 file:rounded-xl file:border-2 file:border-[#1C1B1B] file:bg-[#1C1B1B] file:px-3.5 file:py-1.5 file:text-xs file:font-black file:text-[#FFD56C]"
                                >
                                <p class="mt-2 text-xs font-medium text-[#77716C]">Maksimal 10 MB. PDF hasil scan tanpa layer teks tidak dapat dibaca.</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                        <span wire:loading wire:target="briefPdf" class="inline-flex items-center gap-1.5 font-bold text-[#1C1B1B]">
                            <svg class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                            </svg>
                            Mengunggah file...
                        </span>
                        @if ($briefPdf)
                            <span class="inline-flex items-center gap-1.5 rounded-lg border-2 border-[#1C1B1B] bg-[#E5F4F2] px-2.5 py-1 font-bold text-[#1C1B1B]">
                                <svg class="h-3.5 w-3.5 text-[#256D67]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Siap diaudit: {{ $briefPdf->getClientOriginalName() }}
                            </span>
                        @endif
                    </div>
                    @error('briefPdf') <p class="mt-1.5 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="flex items-start justify-between gap-4 rounded-2xl border-2 border-[#1C1B1B] bg-[#E5F4F2] p-4">
                <div>
                    <p class="text-sm font-black text-[#1C1B1B]">Auto-Masking PII sebelum diproses oleh AI</p>
                    <p class="mt-1 text-xs font-medium leading-relaxed text-[#4D4844]">
                        Menyamarkan email, nomor HP/WA, NIK, dan nomor rekening menjadi token, lalu dipulihkan kembali secara lokal
                        saat hasil audit ditampilkan. Teks asli tetap tersimpan utuh di database proyek.
                    </p>
                </div>
                <label class="mt-0.5 inline-flex shrink-0 cursor-pointer items-center">
                    <input type="checkbox" wire:model="maskPii" class="peer sr-only">
                    <div class="relative h-7 w-12 rounded-full border-2 border-[#1C1B1B] bg-white transition-colors peer-checked:bg-[#60B2AB] after:absolute after:top-[2px] after:left-[2px] after:h-5 after:w-5 after:rounded-full after:border-2 after:border-[#1C1B1B] after:bg-[#FFFBF4] after:transition-transform peer-checked:after:translate-x-5"></div>
                </label>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t-2 border-dashed border-[#1C1B1B]/12 pt-4">
                <p class="text-xs font-medium text-[#77716C]">
                    Hasil AI adalah bantuan awal, bukan nasihat hukum. Periksa ulang red flags sebelum dipakai.
                </p>
                <button
                    type="button"
                    wire:click="auditWithAi"
                    x-on:click="const el = $el.closest('section')?.querySelector('[data-intake-ai-status]'); if (el) { el.textContent = $wire.mode === 'pdf' ? 'Mengekstrak teks dari file PDF brief…' : 'Menyiapkan audit brief…'; }"
                    wire:loading.attr="disabled"
                    wire:target="auditWithAi,briefPdf"
                    class="neo-btn inline-flex items-center gap-2 rounded-2xl bg-[#FF7E67] px-5 py-2.5 text-sm font-black text-[#1C1B1B] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg wire:loading.remove wire:target="auditWithAi" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8L12 3z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z" />
                    </svg>
                    <span wire:loading.inline-flex wire:target="auditWithAi" class="hidden items-center gap-1.5" aria-hidden="true">
                        <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                        <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                        <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                    </span>
                    <span wire:loading.remove wire:target="auditWithAi">Audit dengan AI</span>
                    <span wire:loading wire:target="auditWithAi">Menganalisis brief…</span>
                </button>
            </div>

            {{-- Indikator Thinking ApplePulseDots + Live Activity Stream saat AI sedang mengaudit brief --}}
            <div
                wire:loading.flex
                wire:target="auditWithAi"
                role="status"
                aria-live="polite"
                class="hidden items-center gap-3 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-4 py-3 text-xs text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]"
            >
                <span class="inline-flex shrink-0 items-center gap-2" aria-hidden="true">
                    <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                    <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                    <span class="sonex-apple-pulse-dot h-2.5 w-2.5 rounded-full bg-[#1C1B1B]"></span>
                </span>
                <span
                    data-intake-ai-status
                    wire:stream.replace="aiStatus"
                    class="sonex-thinking-shimmer font-bold"
                >Menyiapkan audit brief…</span>
            </div>
        </div>
    </section>

    @if ($audited)
        @php
            $risk = \App\Enums\RiskLevel::tryFrom($riskLevel);
            $riskNeoBadge = match ($risk) {
                \App\Enums\RiskLevel::HIGH_RISK => 'bg-[#FF7E67] text-[#1C1B1B]',
                \App\Enums\RiskLevel::WARNING => 'bg-[#FFD56C] text-[#1C1B1B]',
                default => 'bg-[#60B2AB] text-[#1C1B1B]',
            };
        @endphp

        <section data-intake-audit-result class="neo-card space-y-5 rounded-3xl p-5 sm:p-6">
            <div class="flex flex-col gap-3 border-b-2 border-[#1C1B1B]/12 pb-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <span class="inline-flex rounded-lg border-2 border-[#1C1B1B] bg-[#E5F4F2] px-2 py-0.5 text-[10px] font-black tracking-wider text-[#1C1B1B] uppercase">
                        Hasil Audit AI
                    </span>
                    <h3 class="mt-2 text-lg font-black tracking-tight text-[#1C1B1B]">Preview &amp; Edit Sebelum Disimpan</h3>
                    <p class="mt-1 text-xs font-medium text-[#77716C]">Semua field di bawah bisa kamu ubah manual. Skor risiko menentukan level: 0–34 aman, 35–64 waspada, 65–100 berisiko tinggi.</p>
                </div>
                @if ($risk)
                    <span data-intake-risk-badge class="inline-flex shrink-0 items-center rounded-xl border-2 border-[#1C1B1B] px-3 py-1.5 text-xs font-black tabular-nums shadow-[2px_2px_0_#1C1B1B] {{ $riskNeoBadge }}">
                        {{ $risk->label() }} · {{ $riskScore }}/100
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Nama proyek</label>
                    <input id="title" type="text" wire:model="title" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold">
                    @error('title') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="client-name" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Nama klien</label>
                    <input id="client-name" type="text" wire:model="clientName" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-medium">
                    @error('clientName') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="client-email" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Email klien</label>
                    <input id="client-email" type="email" wire:model="clientEmail" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-medium">
                    @error('clientEmail') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="base-budget" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Nilai kontrak awal (IDR)</label>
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
                        class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-black tabular-nums"
                    >
                    @error('baseBudget') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="max-revisions" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Batas revisi</label>
                    <input id="max-revisions" type="number" min="0" max="99" wire:model="maxRevisions" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-bold tabular-nums">
                    @error('maxRevisions') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="deadline" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Deadline</label>
                    <input id="deadline" type="date" wire:model="deadline" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold">
                    @error('deadline') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="risk-score" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Skor risiko (0–100)</label>
                    <input id="risk-score" type="number" min="0" max="100" wire:model.live="riskScore" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-black tabular-nums">
                    @error('riskScore') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="audit-summary" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Ringkasan audit</label>
                    <textarea id="audit-summary" rows="3" wire:model="auditSummary" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm leading-relaxed"></textarea>
                    @error('auditSummary') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-3 border-t-2 border-dashed border-[#1C1B1B]/12 pt-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-black text-[#1C1B1B]">Baseline Deliverables ({{ count($scopeItems) }})</h4>
                        <p class="text-xs font-medium text-[#77716C]">Daftar pekerjaan yang disepakati di awal.</p>
                    </div>
                    <button type="button" wire:click="addScopeItem" class="neo-btn rounded-xl bg-[#FFF5D6] px-3 py-1.5 text-xs font-black text-[#1C1B1B]">
                        + Tambah Item
                    </button>
                </div>

                @error('scopeItems') <p class="text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror

                <div class="space-y-3">
                    @foreach ($scopeItems as $index => $item)
                        <div data-intake-scope-item class="rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-3.5" wire:key="scope-item-{{ $index }}">
                            <div class="flex items-start gap-3">
                                <span class="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border-2 border-[#1C1B1B] bg-[#FFD56C] text-xs font-black text-[#1C1B1B] tabular-nums">{{ $index + 1 }}</span>
                                <div class="grid flex-1 grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <input type="text" wire:model="scopeItems.{{ $index }}.title" placeholder="Judul deliverable" class="neo-input-sm block w-full rounded-xl px-3 py-2 text-sm font-bold">
                                        @error('scopeItems.'.$index.'.title') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <input type="text" wire:model="scopeItems.{{ $index }}.description" placeholder="Deskripsi singkat (opsional)" class="neo-input-sm block w-full rounded-xl px-3 py-2 text-xs font-medium">
                                    </div>
                                </div>
                                <button type="button" wire:click="removeScopeItem({{ $index }})" class="mt-1 shrink-0 rounded-xl border-2 border-transparent p-1.5 text-[#77716C] transition hover:border-[#1C1B1B] hover:bg-[#FFE8E3] hover:text-[#C93A2B]" title="Hapus item">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-3 border-t-2 border-dashed border-[#1C1B1B]/12 pt-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-black text-[#1C1B1B]">Red Flags ({{ count($redFlags) }})</h4>
                        <p class="text-xs font-medium text-[#77716C]">Risiko kontrak yang terdeteksi agen.</p>
                    </div>
                    <button type="button" wire:click="addRedFlag" class="neo-btn rounded-xl bg-[#FFE8E3] px-3 py-1.5 text-xs font-black text-[#1C1B1B]">
                        + Tambah Flag
                    </button>
                </div>

                @forelse ($redFlags as $index => $flag)
                    <div data-intake-red-flag class="rounded-2xl border-2 border-[#1C1B1B] bg-white p-3.5 shadow-[2px_2px_0_#1C1B1B]" wire:key="red-flag-{{ $index }}">
                        <div class="flex items-start gap-3">
                            <div class="grid flex-1 grid-cols-1 gap-2.5 sm:grid-cols-4">
                                <div class="sm:col-span-3">
                                    <input type="text" wire:model="redFlags.{{ $index }}.title" placeholder="Judul red flag" class="neo-input-sm block w-full rounded-xl px-3 py-2 text-sm font-bold">
                                    @error('redFlags.'.$index.'.title') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <select wire:model="redFlags.{{ $index }}.severity" class="neo-input-sm block w-full rounded-xl px-2.5 py-2 text-xs font-extrabold">
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <textarea rows="2" wire:model="redFlags.{{ $index }}.explanation" placeholder="Penjelasan risiko" class="neo-input-sm block w-full rounded-xl px-3 py-2 text-xs font-medium"></textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <textarea rows="2" wire:model="redFlags.{{ $index }}.recommendation" placeholder="Rekomendasi klausul perbaikan" class="neo-input-sm block w-full rounded-xl px-3 py-2 text-xs font-medium"></textarea>
                                </div>
                            </div>
                            <button type="button" wire:click="removeRedFlag({{ $index }})" class="mt-1 shrink-0 rounded-xl border-2 border-transparent p-1.5 text-[#77716C] transition hover:border-[#1C1B1B] hover:bg-[#FFE8E3] hover:text-[#C93A2B]" title="Hapus flag">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/20 bg-[#FFFBF4] px-3.5 py-6 text-center text-xs font-semibold text-[#77716C]">
                        Tidak ada red flag terdeteksi. Tetap periksa klausul pembayaran dan revisi secara manual.
                    </p>
                @endforelse
            </div>

            <div class="space-y-2 border-t-2 border-dashed border-[#1C1B1B]/12 pt-5">
                <label for="brief-raw" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Teks brief yang disimpan (raw_brief)</label>
                <textarea id="brief-raw" rows="5" wire:model="briefText" class="neo-input block w-full rounded-2xl bg-[#FFFBF4] px-3.5 py-2.5 text-xs leading-relaxed"></textarea>
                @error('briefText') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col gap-3 border-t-2 border-[#1C1B1B]/12 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs font-medium text-[#77716C]">
                    @if ($runId)
                        Trace run: <span class="rounded-md border border-[#1C1B1B]/20 bg-[#FFF5D6] px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#1C1B1B]">{{ $runId }}</span>
                    @endif
                </p>
                <button
                    type="button"
                    wire:click="saveProject"
                    wire:loading.attr="disabled"
                    wire:target="saveProject"
                    class="neo-btn inline-flex items-center justify-center gap-2 rounded-2xl bg-[#60B2AB] px-5 py-2.5 text-sm font-black text-[#1C1B1B] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="saveProject">Simpan Proyek &amp; Baseline</span>
                    <span wire:loading wire:target="saveProject">Menyimpan...</span>
                </button>
            </div>
        </section>
    @endif
</div>
