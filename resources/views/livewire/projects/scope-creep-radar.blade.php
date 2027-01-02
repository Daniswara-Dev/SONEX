@php
    $projectStatusNeoBadge = match ($project->status) {
        \App\Enums\ProjectStatus::ACTIVE => 'bg-[#E5F4F2] text-[#1C1B1B]',
        \App\Enums\ProjectStatus::COMPLETED => 'bg-[#FFF5D6] text-[#1C1B1B]',
        \App\Enums\ProjectStatus::ARCHIVED => 'bg-[#EFEAE0] text-[#4D4844]',
        default => 'bg-white text-[#4D4844]',
    };
    $actionBadgeHelper = fn ($status) => match ($status) {
        \App\Enums\ActionStatus::PENDING_APPROVAL => 'bg-[#FFD56C] text-[#1C1B1B]',
        \App\Enums\ActionStatus::APPROVED => 'bg-[#E5F4F2] text-[#1C1B1B]',
        \App\Enums\ActionStatus::EXECUTED => 'bg-[#60B2AB] text-[#1C1B1B]',
        \App\Enums\ActionStatus::FAILED => 'bg-[#FF7E67] text-[#1C1B1B]',
        default => 'bg-[#EFEAE0] text-[#4D4844]',
    };
@endphp

<div class="{{ $embedded ? 'space-y-6' : 'mx-auto max-w-7xl space-y-6' }}">
    {{-- Standalone Header --}}
    @if (! $embedded)
        <div class="neo-hero-panel flex flex-col gap-3.5 rounded-3xl p-4 sm:flex-row sm:items-end sm:justify-between sm:p-5">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs font-bold text-[#5C5550]">
                    <a href="{{ route('dashboard') }}" class="hover:text-[#1C1B1B] hover:underline decoration-2 decoration-[#FFD56C]">Dashboard</a>
                    <span>/</span>
                    <span class="font-extrabold text-[#1C1B1B]">Scope Creep Radar</span>
                </div>
                <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
                    <h2 class="text-2xl font-black tracking-tight text-[#1C1B1B] sm:text-3xl">{{ $project->title }}</h2>
                    <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2.5 py-0.5 text-xs font-black {{ $projectStatusNeoBadge }}">
                        {{ $project->status->label() }}
                    </span>
                </div>
                <p class="mt-1.5 text-sm font-medium text-[#5C5550]">
                    Klien: <span class="font-extrabold text-[#1C1B1B]">{{ $project->client_name }}</span>
                    · Budget Awal: <span class="font-black text-[#1C1B1B] tabular-nums">{{ \App\Models\Project::formatRupiah($project->base_budget) }}</span>
                    · Revisi: <span class="font-black text-[#1C1B1B] tabular-nums">{{ $project->used_revisions }}/{{ $project->max_revisions }}</span>
                    @if ($project->deadline)
                        · Deadline: <span class="font-bold text-[#1C1B1B]">{{ $project->deadline->format('d M Y') }}</span>
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if ($pendingCount > 0)
                    <a
                        href="{{ route('approvals.index') }}"
                        class="neo-btn inline-flex items-center gap-2 rounded-2xl bg-[#FFD56C] px-3.5 py-2 text-xs font-black text-[#1C1B1B]"
                    >
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full border-2 border-[#1C1B1B] bg-[#FF7E67] px-1.5 text-[11px] font-black text-[#1C1B1B] tabular-nums">{{ $pendingCount }}</span>
                        <span>Buka Approval Center →</span>
                    </a>
                @endif
            </div>
        </div>
    @endif

    {{-- Two-Column Workspace: Left (Radar + Side-by-Side) | Right (Live Agent Trace) --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 xl:items-start">
        {{-- Left / Main Column --}}
        <div data-gsap-card-group="radar-main" class="space-y-6 xl:col-span-8">
            {{-- Input Card --}}
            <section class="neo-card rounded-3xl p-5 sm:p-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-black tracking-tight text-[#1C1B1B]">Scope Creep Radar</h3>
                            <span class="rounded-lg border-2 border-[#1C1B1B] bg-[#1C1B1B] px-2 py-0.5 font-mono text-[10px] font-bold text-[#FFD56C]">
                                AI Function Calling
                            </span>
                        </div>
                        <p class="mt-1 text-xs font-medium text-[#77716C]">
                            Tempel chat permintaan baru dari klien. Agen akan membaca baseline proyek di database, mengecek potensi scope creep, dan menghitung estimasi biaya add-on secara deterministik.
                        </p>
                    </div>
                </div>

                @if (! $geminiConfigured)
                    <div class="neo-card-sm mt-4 rounded-2xl bg-[#FFF5D6] px-4 py-3 text-xs font-medium leading-relaxed text-[#1C1B1B]">
                        <strong class="font-black">Perhatian:</strong> Layanan AI belum dikonfigurasi pada server. Lengkapi kunci API di pengaturan environment agar analisis agen dapat berjalan.
                    </div>
                @endif

                @if ($errorMessage)
                    <div class="neo-card-sm mt-4 rounded-2xl bg-[#FFE8E3] px-4 py-3 text-xs leading-relaxed text-[#1C1B1B]">
                        <p class="font-black text-[#C93A2B]">Gagal menjalankan analisis agen</p>
                        <p class="mt-0.5 font-medium">{{ $errorMessage }}</p>
                    </div>
                @endif

                <form wire:submit="analyze" class="mt-4 space-y-4">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="client-message" class="text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">
                                Pesan / Chat Permintaan Baru Klien
                            </label>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] font-semibold text-[#77716C]">Contoh cepat:</span>
                                <button
                                    type="button"
                                    wire:click="fillSampleMessage('out_of_scope')"
                                    class="neo-btn rounded-xl bg-[#FFE8E3] px-2.5 py-1 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FF7E67]"
                                >
                                    Demo Scope Creep (PRD)
                                </button>
                                <button
                                    type="button"
                                    wire:click="fillSampleMessage('in_scope')"
                                    class="neo-btn rounded-xl bg-[#E5F4F2] px-2.5 py-1 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#60B2AB]"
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
                            class="neo-input mt-2 block w-full rounded-2xl px-4 py-3 text-sm leading-relaxed"
                        ></textarea>
                        @error('clientMessage')
                            <p class="mt-1.5 text-xs font-bold text-[#C93A2B]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-3 border-t-2 border-dashed border-[#1C1B1B]/12 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <label class="inline-flex cursor-pointer items-center gap-2.5 text-xs text-[#4D4844]">
                            <input
                                type="checkbox"
                                wire:model="maskPii"
                                class="h-4 w-4 rounded border-2 border-[#1C1B1B] accent-[#60B2AB]"
                            >
                            <span>
                                <strong class="font-extrabold text-[#1C1B1B]">Auto-Masking PII</strong>
                                (samarkan nomor HP/WA, email &amp; rekening sebelum diproses oleh AI)
                            </span>
                        </label>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="analyze"
                            class="neo-btn inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-[#FF7E67] px-5 py-2.5 text-sm font-black text-[#1C1B1B] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <span wire:loading.inline-flex wire:target="analyze" class="hidden items-center gap-1.5" aria-hidden="true">
                                <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                                <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                                <span class="sonex-apple-pulse-dot h-2 w-2 rounded-full bg-[#1C1B1B]"></span>
                            </span>
                            <span wire:loading.remove wire:target="analyze">Analisis Scope Creep</span>
                            <span wire:loading wire:target="analyze">Agen Memanggil Tools AI...</span>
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

                <section class="neo-card overflow-hidden rounded-3xl">
                    {{-- Verdict Banner --}}
                    <div class="border-b-2 border-[#1C1B1B] px-5 py-4 sm:px-6 {{ $isOutOfScope ? 'bg-[#FFE8E3]' : 'bg-[#E5F4F2]' }}">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($isOutOfScope)
                                        <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-[#FF7E67] px-3 py-0.5 text-[11px] font-black tracking-wide text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
                                            Out-of-Scope · Scope Creep
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-[#60B2AB] px-3 py-0.5 text-[11px] font-black tracking-wide text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
                                            In-Scope · Masuk Kesepakatan
                                        </span>
                                    @endif

                                    @if ($actionStatusEnum)
                                        <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2.5 py-0.5 text-[11px] font-black {{ $actionBadgeHelper($actionStatusEnum) }}">
                                            {{ $actionStatusEnum->label() }}
                                        </span>
                                    @endif

                                    @if (! empty($analysisResult['invoice_number']))
                                        <span class="rounded-md border border-[#1C1B1B]/25 bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-[#1C1B1B]">{{ $analysisResult['invoice_number'] }}</span>
                                    @endif
                                </div>

                                <div class="text-sm text-[#1C1B1B]">
                                    <x-markdown :content="$analysisResult['ai_reasoning']" />
                                </div>
                            </div>

                            @if ($isOutOfScope)
                                <div class="neo-card-sm shrink-0 rounded-2xl px-4 py-3 text-left sm:text-right">
                                    <p class="text-[10px] font-black tracking-wide text-[#77716C] uppercase">Penawaran Add-On (Fixed-Price)</p>
                                    @if (! empty($toolPayload['requires_manual_pricing']))
                                        <p class="mt-0.5 text-sm font-black text-[#B45309]">Perlu Input Manual</p>
                                    @else
                                        <p class="mt-0.5 text-xl font-black tracking-tight text-[#1C1B1B] tabular-nums">
                                            +{{ \App\Models\Project::formatRupiah((int) ($analysisResult['final_addon_fee'] ?? 0)) }}
                                        </p>
                                    @endif
                                    <p class="mt-0.5 font-mono text-[11px] font-semibold text-[#77716C]">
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
                            <div class="neo-card-sm mt-4 flex flex-col gap-3 rounded-2xl bg-[#FFF5D6] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="text-xs text-[#1C1B1B]">
                                    <p class="font-black">Aksi Dikunci di Approval Center (Human-in-the-Loop)</p>
                                    <p class="mt-0.5 font-medium text-[#4D4844]">
                                        Invoice belum diterbitkan dan email belum dikirim ke klien. Tinjau, ubah nominal/nada bahasa, lalu setujui di Approval Center.
                                    </p>
                                </div>
                                <a
                                    href="{{ route('approvals.index', array_filter(['open' => $analysisResult['action_id'] ?? null])) }}"
                                    class="neo-btn inline-flex shrink-0 items-center justify-center rounded-xl bg-[#1C1B1B] px-4 py-2 text-xs font-black text-[#FFD56C]"
                                >
                                    Review &amp; Approve →
                                </a>
                            </div>
                        @endif
                    </div>

                    {{-- Side-by-Side Comparison --}}
                    <div class="grid grid-cols-1 divide-y-2 divide-[#1C1B1B]/12 md:grid-cols-2 md:divide-x-2 md:divide-y-0">
                        {{-- Left Side: Baseline Agreement --}}
                        <div class="p-5 sm:p-6">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-black tracking-wider text-[#4D4844] uppercase">Kesepakatan Awal (Baseline)</p>
                                <span class="rounded-lg border-2 border-[#1C1B1B] bg-[#FFF5D6] px-2 py-0.5 font-mono text-xs font-black text-[#1C1B1B] tabular-nums">
                                    {{ $baselineSummary['base_budget_formatted'] ?? \App\Models\Project::formatRupiah($project->base_budget) }}
                                </span>
                            </div>

                            <ul class="mt-3.5 space-y-2.5">
                                @forelse ($baselineDeliverables as $item)
                                    <li class="rounded-2xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] p-3">
                                        <p class="text-xs font-extrabold text-[#1C1B1B]">{{ $item['title'] ?? '-' }}</p>
                                        @if (! empty($item['description']))
                                            <p class="mt-1 text-xs font-medium leading-relaxed text-[#77716C]">{{ $item['description'] }}</p>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-xs font-medium text-[#77716C]">Belum ada deliverable baseline tercatat.</li>
                                @endforelse
                            </ul>

                            @if (! empty($baselineConflicts))
                                <div class="mt-4 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] p-3.5">
                                    <p class="text-[11px] font-black tracking-wide text-[#1C1B1B] uppercase">Batasan yang Beririsan / Terlanggar</p>
                                    <ul class="mt-1.5 list-disc space-y-1 pl-4 text-xs font-semibold text-[#1C1B1B]">
                                        @foreach ($baselineConflicts as $conflict)
                                            <li>{{ $conflict }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>

                        {{-- Right Side: New Client Request --}}
                        <div class="p-5 sm:p-6">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-black tracking-wider text-[#4D4844] uppercase">Permintaan Baru Klien</p>
                                <span class="text-xs font-extrabold {{ $isOutOfScope ? 'text-[#C93A2B]' : 'text-[#256D67]' }}">
                                    {{ count($requestedItems) }} item teridentifikasi
                                </span>
                            </div>

                            @if (! empty($analysisResult['trigger_message']))
                                <blockquote class="mt-3.5 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] px-3.5 py-2.5 text-xs italic font-medium leading-relaxed text-[#4D4844]">
                                    “{{ $analysisResult['trigger_message'] }}”
                                </blockquote>
                            @endif

                            <ul class="mt-3.5 space-y-2.5">
                                @forelse ($requestedItems as $req)
                                    <li class="rounded-2xl border-2 border-[#1C1B1B] p-3 {{ $isOutOfScope ? 'bg-[#FFE8E3]' : 'bg-[#E5F4F2]' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-xs font-black text-[#1C1B1B]">{{ $req['title'] ?? '-' }}</p>
                                            @if ($isOutOfScope && isset($req['fee']))
                                                <span class="shrink-0 rounded-md border border-[#1C1B1B] bg-white px-1.5 py-0.5 font-mono text-xs font-black text-[#1C1B1B] tabular-nums">
                                                    +{{ \App\Models\Project::formatRupiah((int) $req['fee']) }}
                                                </span>
                                            @endif
                                        </div>
                                        @if (! empty($req['description']))
                                            <p class="mt-1 text-xs font-medium leading-relaxed text-[#4D4844]">{{ $req['description'] }}</p>
                                        @endif
                                        @if (! empty($req['baseline_conflict']))
                                            <p class="mt-1.5 text-[11px] font-extrabold text-[#C93A2B]">
                                                Alasan: {{ $req['baseline_conflict'] }}
                                            </p>
                                        @endif
                                        @if (! empty($req['estimated_hours']))
                                            <p class="mt-1 font-mono text-[11px] font-semibold text-[#4D4844]">
                                                Estimasi effort: {{ $req['estimated_hours'] }} jam (indikator usaha, bukan tagihan argo)
                                            </p>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-xs font-medium text-[#77716C]">Tidak ada item tambahan di luar kesepakatan.</li>
                                @endforelse
                            </ul>

                            @if (! empty($toolPayload['formula_summary']))
                                <div class="mt-4 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-3.5 space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-[11px] font-black tracking-wide text-[#4D4844] uppercase">Kalkulasi Hybrid Task-Based (Deterministik PHP)</p>
                                        <span class="rounded-md border border-[#1C1B1B] bg-[#60B2AB] px-2 py-0.5 text-[10px] font-black text-[#1C1B1B]">Fixed-Price</span>
                                    </div>
                                    <p class="font-mono text-xs font-bold text-[#1C1B1B]">{{ $toolPayload['formula_summary'] }}</p>
                                    @if (! empty($toolPayload['pricing_breakdown']['anti_double_count_notes']))
                                        <ul class="list-disc space-y-0.5 pl-4 text-[11px] font-medium text-[#4D4844]">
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
                        <div class="border-t-2 border-[#1C1B1B] bg-[#FFFBF4] px-5 py-4 sm:px-6">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-black text-[#1C1B1B]">Pratinjau 3 Varian Draf Negosiasi (Siap Review di Approval Center)</p>
                                    <p class="text-[11px] font-medium text-[#77716C]">Subjek: <span class="font-bold text-[#1C1B1B]">{{ $toolPayload['email_subject'] ?? '-' }}</span></p>
                                </div>
                                <div class="inline-flex flex-wrap gap-1.5">
                                    @foreach ($tones as $tone)
                                        <button
                                            type="button"
                                            wire:click="setPreviewTone('{{ $tone->value }}')"
                                            class="neo-btn rounded-xl px-2.5 py-1 text-xs font-black {{ $previewTone === $tone->value ? 'bg-[#1C1B1B] text-[#FFD56C]' : 'bg-white text-[#4D4844] hover:bg-[#FFF5D6]' }}"
                                        >
                                            {{ $tone->label() }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mt-3 rounded-2xl border-2 border-[#1C1B1B] bg-white p-4 text-xs font-medium leading-relaxed whitespace-pre-line text-[#1C1B1B]">{{ $draftsByTone[$previewTone] ?? ($toolPayload['email_body'] ?? '') }}</div>
                        </div>
                    @elseif (! $isOutOfScope && ! empty($analysisResult['suggested_reply']))
                        <div class="border-t-2 border-[#1C1B1B] bg-[#E5F4F2] px-5 py-4 sm:px-6">
                            <p class="text-xs font-black text-[#1C1B1B]">Saran Balasan Cepat (In-Scope — Tanpa Invoice Add-On)</p>
                            <div class="mt-2 rounded-2xl border-2 border-[#1C1B1B] bg-white p-4 text-xs font-medium leading-relaxed whitespace-pre-line text-[#1C1B1B]">{{ $analysisResult['suggested_reply'] }}</div>
                        </div>
                    @endif
                </section>
            @endif

            {{-- History of Scope Creep Actions on This Project --}}
            @if ($recentActions->isNotEmpty())
                <section class="neo-card overflow-hidden rounded-3xl">
                    <div class="border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-5 py-3.5">
                        <h3 class="text-sm font-black text-[#1C1B1B]">Riwayat Deteksi Scope Creep Proyek Ini</h3>
                    </div>
                    <div class="divide-y-2 divide-[#1C1B1B]/10">
                        @foreach ($recentActions as $action)
                            <button
                                type="button"
                                wire:key="history-action-{{ $action->id }}"
                                wire:click="selectAction({{ $action->id }})"
                                class="flex w-full flex-col gap-2 px-5 py-3.5 text-left transition-colors hover:bg-[#FFFBF4] sm:flex-row sm:items-center sm:justify-between {{ ($analysisResult['action_id'] ?? null) === $action->id ? 'bg-[#FFF5D6]/55' : '' }}"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-black text-[#1C1B1B]">{{ $action->invoice_number ?? '#'.$action->id }}</span>
                                        <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2 py-0.5 text-[10px] font-black {{ $actionBadgeHelper($action->status) }}">
                                            {{ $action->status->label() }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-[#77716C]">{{ $action->created_at->format('d M Y H:i') }}</span>
                                    </div>
                                    <p class="mt-1 truncate text-xs font-medium text-[#4D4844]">{{ $action->trigger_message }}</p>
                                </div>

                                <span class="shrink-0 rounded-lg border-2 border-[#1C1B1B] bg-white px-2.5 py-1 font-mono text-xs font-black text-[#1C1B1B] tabular-nums">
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
