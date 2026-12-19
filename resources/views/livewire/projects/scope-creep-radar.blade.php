<div class="{{ $embedded ? 'space-y-6' : 'mx-auto max-w-7xl space-y-6' }}">
    {{-- Standalone Header --}}
    @if (! $embedded)
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-zinc-500">
                    <a href="{{ route('dashboard') }}" class="hover:text-zinc-900">Dashboard</a>
                    <span>/</span>
                    <span class="font-medium text-zinc-800">Scope Creep Radar</span>
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
                    <h2 class="text-2xl font-bold tracking-tight text-zinc-950">{{ $project->title }}</h2>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $project->status->badgeClasses() }}">
                        {{ $project->status->label() }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-zinc-500">
                    Klien: <span class="font-medium text-zinc-800">{{ $project->client_name }}</span>
                    · Budget Awal: <span class="font-semibold text-zinc-900 tabular-nums">{{ \App\Models\Project::formatRupiah($project->base_budget) }}</span>
                    · Revisi: <span class="font-semibold text-zinc-900 tabular-nums">{{ $project->used_revisions }}/{{ $project->max_revisions }}</span>
                    @if ($project->deadline)
                        · Deadline: <span class="font-medium text-zinc-800">{{ $project->deadline->format('d M Y') }}</span>
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if ($pendingCount > 0)
                    <a
                        href="{{ route('approvals.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-900 transition hover:bg-amber-100"
                    >
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-amber-500 px-1.5 text-[11px] text-white tabular-nums">{{ $pendingCount }}</span>
                        <span>Buka Approval Center →</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Two-Column Workspace: Left (Radar + Side-by-Side) | Right (Live Agent Trace) --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 xl:items-start">
        {{-- Left / Main Column --}}
        <div class="space-y-6 xl:col-span-8">
            {{-- Input Card --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs sm:p-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold tracking-tight text-zinc-950">Scope Creep Radar</h3>
                            <span class="rounded-md bg-zinc-100 px-2 py-0.5 font-mono text-[11px] font-medium text-zinc-600">
                                Gemini Function Calling
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-zinc-500">
                            Tempel chat permintaan baru dari klien. Agen akan membaca baseline proyek di database, mengecek potensi scope creep, dan menghitung estimasi biaya add-on secara deterministik.
                        </p>
                    </div>
                </div>

                @if (! $geminiConfigured)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
                        <strong>Perhatian:</strong> <code class="rounded bg-amber-100 px-1 py-0.5 font-mono">GEMINI_API_KEY</code> belum diisi di <code class="rounded bg-amber-100 px-1 py-0.5 font-mono">.env</code>. Isi API key asli dari Google AI Studio agar analisis agen dapat berjalan.
                    </div>
                @endif

                @if ($errorMessage)
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs leading-relaxed text-rose-800">
                        <p class="font-semibold">Gagal menjalankan analisis agen</p>
                        <p class="mt-0.5">{{ $errorMessage }}</p>
                    </div>
                @endif

                <form wire:submit="analyze" class="mt-4 space-y-4">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="client-message" class="text-xs font-semibold text-zinc-700">
                                Pesan / Chat Permintaan Baru Klien
                            </label>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] text-zinc-400">Contoh cepat:</span>
                                <button
                                    type="button"
                                    wire:click="fillSampleMessage('out_of_scope')"
                                    class="rounded-lg border border-rose-200 bg-rose-50/70 px-2.5 py-1 text-[11px] font-medium text-rose-800 transition hover:bg-rose-100"
                                >
                                    Demo Scope Creep (PRD)
                                </button>
                                <button
                                    type="button"
                                    wire:click="fillSampleMessage('in_scope')"
                                    class="rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-1 text-[11px] font-medium text-emerald-800 transition hover:bg-emerald-100"
                                >
                                    Demo Revisi In-Scope
                                </button>
                            </div>
                        </div>

                        <textarea
                            id="client-message"
                            wire:model="clientMessage"
                            rows="4"
                            placeholder="Contoh: Mas, sekalian bikinin dashboard admin buat kelola produk sama ubah semua ilustrasi ya, deadline tetep besok."
                            class="mt-2 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-sm leading-relaxed text-zinc-950 placeholder:text-zinc-400 focus:border-zinc-950 focus:outline-none"
                        ></textarea>
                        @error('clientMessage')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-3 border-t border-zinc-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <label class="inline-flex cursor-pointer items-center gap-2.5 text-xs text-zinc-600">
                            <input
                                type="checkbox"
                                wire:model="maskPii"
                                class="h-4 w-4 rounded border-zinc-300 text-zinc-950 focus:ring-zinc-950"
                            >
                            <span>
                                <strong class="font-semibold text-zinc-800">Auto-Masking PII</strong>
                                (samarkan nomor HP/WA, email & rekening sebelum dikirim ke Gemini)
                            </span>
                        </label>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="analyze"
                            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="analyze" class="h-4 w-4 animate-spin text-white" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="analyze">Analisis Scope Creep</span>
                            <span wire:loading wire:target="analyze">Agen Memanggil Tools Gemini...</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- Analysis Result & Side-by-Side Comparison --}}
            @if ($analysisResult)
                @php
                    $isOutOfScope = (bool) ($analysisResult['is_out_of_scope'] ?? false);
                    $comparison = $analysisResult['comparison_data'] ?? [];
                    $baselineSummary = $comparison['baseline_summary'] ?? [];
                    $baselineDeliverables = $baselineSummary['deliverables'] ?? [];
                    $baselineConflicts = $comparison['baseline_conflicts'] ?? [];
                    $requestedItems = $comparison['requested_items'] ?? [];
                    $toolPayload = $analysisResult['tool_payload'] ?? [];
                    $draftsByTone = $toolPayload['drafts_by_tone'] ?? [];
                    $actionStatusEnum = filled($analysisResult['status'] ?? null)
                        ? \App\Enums\ActionStatus::tryFrom($analysisResult['status'])
                        : null;
                @endphp

                <section class="overflow-hidden rounded-2xl border {{ $isOutOfScope ? 'border-rose-200/90' : 'border-emerald-200/90' }} bg-white shadow-2xs">
                    {{-- Verdict Banner --}}
                    <div class="border-b {{ $isOutOfScope ? 'border-rose-200/80 bg-rose-50/60' : 'border-emerald-200/80 bg-emerald-50/60' }} px-5 py-4 sm:px-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($isOutOfScope)
                                        <span class="inline-flex items-center rounded-full bg-rose-600 px-3 py-0.5 text-xs font-bold tracking-wide text-white uppercase">
                                            Out-of-Scope · Scope Creep
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-emerald-600 px-3 py-0.5 text-xs font-bold tracking-wide text-white uppercase">
                                            In-Scope · Masuk Kesepakatan
                                        </span>
                                    @endif

                                    @if ($actionStatusEnum)
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $actionStatusEnum->badgeClasses() }}">
                                            {{ $actionStatusEnum->label() }}
                                        </span>
                                    @endif

                                    @if (! empty($analysisResult['invoice_number']))
                                        <span class="font-mono text-xs text-zinc-600">{{ $analysisResult['invoice_number'] }}</span>
                                    @endif
                                </div>

                                <div class="text-sm text-zinc-800">
                                    <x-markdown :content="$analysisResult['ai_reasoning']" />
                                </div>
                            </div>

                            @if ($isOutOfScope)
                                <div class="shrink-0 rounded-xl border border-rose-200 bg-white px-4 py-3 text-left sm:text-right">
                                    <p class="text-[11px] font-medium text-zinc-500">Penawaran Add-On (Fixed-Price)</p>
                                    @if (! empty($toolPayload['requires_manual_pricing']))
                                        <p class="mt-0.5 text-sm font-bold text-amber-800">Perlu Input Manual</p>
                                    @else
                                        <p class="mt-0.5 text-xl font-bold tracking-tight text-zinc-950 tabular-nums">
                                            +{{ \App\Models\Project::formatRupiah((int) ($analysisResult['final_addon_fee'] ?? 0)) }}
                                        </p>
                                    @endif
                                    <p class="mt-0.5 font-mono text-[11px] text-zinc-500">
                                        @if (! empty($toolPayload['task_type_label']))
                                            {{ $toolPayload['task_type_label'] }} · {{ strtoupper((string) ($toolPayload['complexity'] ?? 'medium')) }}
                                        @elseif (! empty($toolPayload['estimated_hours']))
                                            Effort {{ $toolPayload['estimated_hours'] }} jam · {{ strtoupper((string) ($toolPayload['complexity'] ?? 'medium')) }}
                                        @endif
                                    </p>
                                </div>
                            @endif
                        </div>

                        @if ($isOutOfScope && $actionStatusEnum === \App\Enums\ActionStatus::PENDING_APPROVAL)
                            <div class="mt-4 flex flex-col gap-3 rounded-xl border border-amber-300/80 bg-amber-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="text-xs text-amber-950">
                                    <p class="font-semibold">Aksi Dikunci di Approval Center (Human-in-the-Loop)</p>
                                    <p class="mt-0.5 text-amber-800">
                                        Invoice belum diterbitkan dan email belum dikirim ke klien. Tinjau, ubah nominal/nada bahasa, lalu setujui di Approval Center.
                                    </p>
                                </div>
                                <a
                                    href="{{ route('approvals.index', array_filter(['open' => $analysisResult['action_id'] ?? null])) }}"
                                    class="inline-flex shrink-0 items-center justify-center rounded-xl bg-zinc-950 px-4 py-2 text-xs font-semibold text-white transition hover:bg-zinc-800"
                                >
                                    Review & Approve →
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- Side-by-Side Comparison --}}
                    <div class="grid grid-cols-1 divide-y divide-zinc-200/80 md:grid-cols-2 md:divide-x md:divide-y-0">
                        {{-- Left Side: Baseline Agreement --}}
                        <div class="p-5 sm:p-6">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold tracking-wider text-zinc-500 uppercase">Kesepakatan Awal (Baseline)</p>
                                <span class="font-mono text-xs font-semibold text-zinc-700 tabular-nums">
                                    {{ $baselineSummary['base_budget_formatted'] ?? \App\Models\Project::formatRupiah($project->base_budget) }}
                                </span>
                            </div>

                            <ul class="mt-3.5 space-y-2.5">
                                @forelse ($baselineDeliverables as $item)
                                    <li class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-3">
                                        <p class="text-xs font-semibold text-zinc-900">{{ $item['title'] ?? '-' }}</p>
                                        @if (! empty($item['description']))
                                            <p class="mt-1 text-xs leading-relaxed text-zinc-500">{{ $item['description'] }}</p>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-xs text-zinc-500">Belum ada deliverable baseline tercatat.</li>
                                @endforelse
                            </ul>

                            @if (! empty($baselineConflicts))
                                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/60 p-3">
                                    <p class="text-[11px] font-semibold tracking-wide text-amber-900 uppercase">Batasan yang Beririsan / Terlanggar</p>
                                    <ul class="mt-1.5 list-disc space-y-1 pl-4 text-xs text-amber-900">
                                        @foreach ($baselineConflicts as $conflict)
                                            <li>{{ $conflict }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>

                        {{-- Right Side: New Client Request --}}
                        <div class="p-5 sm:p-6">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold tracking-wider text-zinc-500 uppercase">Permintaan Baru Klien</p>
                                <span class="text-xs font-medium {{ $isOutOfScope ? 'text-rose-700' : 'text-emerald-700' }}">
                                    {{ count($requestedItems) }} item teridentifikasi
                                </span>
                            </div>

                            @if (! empty($analysisResult['trigger_message']))
                                <blockquote class="mt-3.5 rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-xs italic leading-relaxed text-zinc-700">
                                    “{{ $analysisResult['trigger_message'] }}”
                                </blockquote>
                            @endif

                            <ul class="mt-3.5 space-y-2.5">
                                @forelse ($requestedItems as $req)
                                    <li class="rounded-xl border {{ $isOutOfScope ? 'border-rose-200/80 bg-rose-50/40' : 'border-emerald-200/80 bg-emerald-50/40' }} p-3">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-xs font-semibold text-zinc-950">{{ $req['title'] ?? '-' }}</p>
                                            @if ($isOutOfScope && isset($req['fee']))
                                                <span class="shrink-0 font-mono text-xs font-bold text-rose-800 tabular-nums">
                                                    +{{ \App\Models\Project::formatRupiah((int) $req['fee']) }}
                                                </span>
                                            @endif
                                        </div>
                                        @if (! empty($req['description']))
                                            <p class="mt-1 text-xs leading-relaxed text-zinc-600">{{ $req['description'] }}</p>
                                        @endif
                                        @if (! empty($req['baseline_conflict']))
                                            <p class="mt-1.5 text-[11px] font-medium text-rose-700">
                                                Alasan: {{ $req['baseline_conflict'] }}
                                            </p>
                                        @endif
                                        @if (! empty($req['estimated_hours']))
                                            <p class="mt-1 font-mono text-[11px] text-zinc-500">
                                                Estimasi effort: {{ $req['estimated_hours'] }} jam (indikator usaha, bukan tagihan argo)
                                            </p>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-xs text-zinc-500">Tidak ada item tambahan di luar kesepakatan.</li>
                                @endforelse
                            </ul>

                            @if (! empty($toolPayload['formula_summary']))
                                <div class="mt-4 rounded-xl border border-zinc-200/80 bg-zinc-50 p-3 space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-[11px] font-semibold tracking-wide text-zinc-500 uppercase">Kalkulasi Hybrid Task-Based (Deterministik PHP)</p>
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Fixed-Price</span>
                                    </div>
                                    <p class="font-mono text-xs text-zinc-800">{{ $toolPayload['formula_summary'] }}</p>
                                    @if (! empty($toolPayload['pricing_breakdown']['anti_double_count_notes']))
                                        <ul class="list-disc space-y-0.5 pl-4 text-[11px] text-zinc-500">
                                            @foreach ($toolPayload['pricing_breakdown']['anti_double_count_notes'] as $note)
                                                <li>{{ $note }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Draft Email Preview (Out-of-Scope) or Suggested Reply (In-Scope) --}}
                    @if ($isOutOfScope && ! empty($draftsByTone))
                        <div class="border-t border-zinc-200/80 bg-zinc-50/50 px-5 py-4 sm:px-6">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-semibold text-zinc-900">Pratinjau 3 Varian Draf Negosiasi (Siap Review di Approval Center)</p>
                                    <p class="text-[11px] text-zinc-500">Subjek: <span class="font-medium text-zinc-800">{{ $toolPayload['email_subject'] ?? '-' }}</span></p>
                                </div>
                                <div class="inline-flex rounded-xl border border-zinc-200 bg-white p-1">
                                    @foreach ($tones as $tone)
                                        <button
                                            type="button"
                                            wire:click="setPreviewTone('{{ $tone->value }}')"
                                            class="rounded-lg px-2.5 py-1 text-xs font-semibold transition {{ $previewTone === $tone->value ? 'bg-zinc-950 text-white' : 'text-zinc-600 hover:text-zinc-950' }}"
                                        >
                                            {{ $tone->label() }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-3 rounded-xl border border-zinc-200 bg-white p-4 text-xs leading-relaxed whitespace-pre-line text-zinc-700">{{ $draftsByTone[$previewTone] ?? ($toolPayload['email_body'] ?? '') }}</div>
                        </div>
                    @elseif (! $isOutOfScope && ! empty($analysisResult['suggested_reply']))
                        <div class="border-t border-zinc-200/80 bg-emerald-50/30 px-5 py-4 sm:px-6">
                            <p class="text-xs font-semibold text-emerald-950">Saran Balasan Cepat (In-Scope — Tanpa Invoice Add-On)</p>
                            <div class="mt-2 rounded-xl border border-emerald-200/80 bg-white p-4 text-xs leading-relaxed whitespace-pre-line text-zinc-700">{{ $analysisResult['suggested_reply'] }}</div>
                        </div>
                    @endif
                </section>
            @endif

            {{-- History of Scope Creep Actions on This Project --}}
            @if ($recentActions->isNotEmpty())
                <section class="rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
                    <div class="border-b border-zinc-200/80 px-5 py-3.5">
                        <h3 class="text-sm font-semibold text-zinc-950">Riwayat Deteksi Scope Creep Proyek Ini</h3>
                    </div>
                    <div class="divide-y divide-zinc-100">
                        @foreach ($recentActions as $action)
                            <button
                                type="button"
                                wire:key="history-action-{{ $action->id }}"
                                wire:click="selectAction({{ $action->id }})"
                                class="flex w-full flex-col gap-2 px-5 py-3.5 text-left transition hover:bg-zinc-50 sm:flex-row sm:items-center sm:justify-between {{ ($analysisResult['action_id'] ?? null) === $action->id ? 'bg-zinc-50/90' : '' }}"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-zinc-900">{{ $action->invoice_number ?? '#'.$action->id }}</span>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $action->status->badgeClasses() }}">
                                            {{ $action->status->label() }}
                                        </span>
                                        <span class="text-[11px] text-zinc-400">{{ $action->created_at->format('d M Y H:i') }}</span>
                                    </div>
                                    <p class="mt-1 truncate text-xs text-zinc-600">{{ $action->trigger_message }}</p>
                                </div>

                                <span class="shrink-0 font-mono text-xs font-bold text-zinc-950 tabular-nums">
                                    +{{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Right Column: Sticky Live Agent Trace --}}
        <aside class="xl:sticky xl:top-22 xl:col-span-4">
            <livewire:agent.live-agent-trace :project-id="$project->id" :run-id="$activeRunId" />
        </aside>
    </div>
</div>
