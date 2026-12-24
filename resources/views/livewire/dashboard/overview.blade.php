<div class="mx-auto max-w-7xl space-y-6">
    {{-- Opening Bar --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h2 class="text-2xl font-bold tracking-tight text-zinc-950">Halo, {{ $user->name }}</h2>
            <p class="mt-1 text-sm text-zinc-600">
                <span class="font-medium text-zinc-900 tabular-nums">{{ $activeProjectsCount }} proyek aktif</span>@if ($overdueProjectsCount > 0)<span class="font-medium text-rose-700 tabular-nums"> ({{ $overdueProjectsCount }} melewati tenggat)</span>@endif
                ·
                @if ($pendingApprovalsCount > 0)
                    <span class="font-medium text-amber-800 tabular-nums">{{ $pendingApprovalsCount }} persetujuan menunggu tinjauan</span>.
                @else
                    semua persetujuan bersih.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('settings.rate-card') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-medium text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-50"
            >
                <span>Min. Add-On</span>
                <span class="font-semibold text-zinc-950 tabular-nums">{{ $user->formattedMinimumAddonFee() }}</span>
            </a>
            <a
                href="{{ route('projects.intake') }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 px-4 py-2 text-xs font-semibold text-white transition hover:bg-zinc-800"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Audit Brief Baru</span>
            </a>
        </div>
    </div>

    @if (! $geminiConfigured)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
            <strong class="font-semibold">Konfigurasi Diperlukan:</strong>
            Isi <code class="rounded bg-amber-100 px-1 py-0.5 font-mono">GEMINI_API_KEY</code> pada file <code class="rounded bg-amber-100 px-1 py-0.5 font-mono">.env</code> untuk mengaktifkan Audit Brief, Scope Creep Radar, dan Asisten AI.
        </div>
    @endif

    {{-- Unified Operational Ledger Strip --}}
    <section class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white">
        <div class="grid grid-cols-1 divide-y divide-zinc-200/80 lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            {{-- Focal Point: Total Portfolio Value + Composition Bar --}}
            <div class="p-5 sm:p-6 lg:col-span-5">
                <p class="text-xs font-medium text-zinc-500">Total Nilai Portofolio</p>
                <p class="mt-2 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">
                    {{ \App\Models\Project::formatRupiah($totalContractValue) }}
                </p>

                <div class="mt-4">
                    <div class="flex h-2 w-full overflow-hidden rounded-full bg-zinc-100" aria-hidden="true">
                        @if ($totalContractValue > 0)
                            @if ($baseSharePercent > 0)
                                <div class="h-full bg-zinc-900 transition-all" style="width: {{ $baseSharePercent }}%"></div>
                            @endif
                            @if ($protectedSharePercent > 0)
                                <div class="h-full bg-emerald-500 transition-all" style="width: {{ $protectedSharePercent }}%"></div>
                            @endif
                        @endif
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-600">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-xs bg-zinc-900"></span>
                            <span>Kontrak awal</span>
                            <span class="font-semibold text-zinc-900 tabular-nums">{{ \App\Models\Project::formatRupiah($baseBudgetTotal) }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-xs bg-emerald-500"></span>
                            <span>Add-on terlindungi</span>
                            <span class="font-semibold text-emerald-700 tabular-nums">{{ \App\Models\Project::formatRupiah($protectedRevenue) }} ({{ $protectedSharePercent }}%)</span>
                        </span>
                    </div>
                </div>
            </div>

            {{-- 3 Supporting Operational Metrics --}}
            <div class="grid grid-cols-1 divide-y divide-zinc-200/80 sm:grid-cols-3 sm:divide-x sm:divide-y-0 lg:col-span-7">
                <div class="flex flex-col justify-between p-5">
                    <div>
                        <p class="text-xs font-medium text-zinc-500">Pendapatan Terlindungi</p>
                        <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-700 tabular-nums">
                            {{ \App\Models\Project::formatRupiah($protectedRevenue) }}
                        </p>
                    </div>
                    <p class="mt-3 text-xs text-zinc-500 tabular-nums">
                        {{ $executedAddonsCount }} invoice tereksekusi
                    </p>
                </div>

                <a
                    href="{{ route('approvals.index') }}"
                    class="flex flex-col justify-between p-5 transition hover:bg-zinc-50/80"
                >
                    <div>
                        <p class="text-xs font-medium text-zinc-500">Persetujuan HITL</p>
                        <p class="mt-2 text-2xl font-bold tracking-tight tabular-nums {{ $pendingApprovalsCount > 0 ? 'text-amber-700' : 'text-zinc-950' }}">
                            {{ $pendingApprovalsCount }}
                        </p>
                    </div>
                    <p class="mt-3 text-xs {{ $pendingApprovalsCount > 0 ? 'font-semibold text-amber-800' : 'text-zinc-500' }}">
                        {{ $pendingApprovalsCount > 0 ? 'Tinjau sekarang →' : 'Tidak ada antrean' }}
                    </p>
                </a>

                <div class="flex flex-col justify-between p-5">
                    <div>
                        <p class="text-xs font-medium text-zinc-500">Proyek Aktif</p>
                        <p class="mt-2 text-2xl font-bold tracking-tight text-zinc-950 tabular-nums">
                            {{ $activeProjectsCount }}
                        </p>
                    </div>
                    <p class="mt-3 text-xs text-zinc-500 tabular-nums">
                        {{ $highRiskProjectsCount }} risiko tinggi · {{ $activeClientDevicesCount }} perangkat klien
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Asymmetric Operational Workspace --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Column (8 cols): Filterable Project Ledger with Reconciled Totals --}}
        <section class="overflow-hidden rounded-2xl border border-zinc-200/90 bg-white lg:col-span-8">
            <div class="flex flex-col gap-3 border-b border-zinc-200/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-950">Daftar Proyek</h3>
                    <p class="text-xs text-zinc-500">Diurutkan dari proyek aktif dengan tenggat terdekat.</p>
                </div>

                @php
                    $filterOptions = [
                        'all' => 'Semua',
                        'active' => 'Aktif',
                        'high_risk' => 'Risiko Tinggi',
                        'closed' => 'Arsip & Selesai',
                    ];
                @endphp
                <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filter daftar proyek">
                    @foreach ($filterOptions as $key => $label)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $activeFilter === $key ? 'true' : 'false' }}"
                            wire:click="setFilter('{{ $key }}')"
                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ $activeFilter === $key ? 'bg-zinc-950 text-white' : 'bg-zinc-100/80 text-zinc-600 hover:bg-zinc-200/70 hover:text-zinc-950' }}"
                        >
                            <span>{{ $label }}</span>
                            <span class="tabular-nums {{ $activeFilter === $key ? 'text-zinc-300' : 'text-zinc-400' }}">
                                {{ $filterCounts[$key] ?? 0 }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="divide-y divide-zinc-100">
                @forelse ($filteredProjects as $project)
                    @php
                        $totalItems = (int) $project->scope_items_count;
                        $doneItems = (int) $project->completed_scope_items_count;
                        $progress = $totalItems > 0 ? (int) round(($doneItems / $totalItems) * 100) : 0;

                        $riskDotClass = match ($project->risk_level) {
                            \App\Enums\RiskLevel::HIGH_RISK => 'bg-rose-500',
                            \App\Enums\RiskLevel::WARNING => 'bg-amber-500',
                            default => 'bg-emerald-500',
                        };
                        $riskTextClass = match ($project->risk_level) {
                            \App\Enums\RiskLevel::HIGH_RISK => 'text-rose-700',
                            \App\Enums\RiskLevel::WARNING => 'text-amber-800',
                            default => 'text-emerald-700',
                        };
                        $riskShortLabel = match ($project->risk_level) {
                            \App\Enums\RiskLevel::HIGH_RISK => 'Risiko tinggi',
                            \App\Enums\RiskLevel::WARNING => 'Waspada',
                            default => 'Aman',
                        };
                        $statusTextClass = match ($project->status) {
                            \App\Enums\ProjectStatus::ACTIVE => 'text-zinc-700',
                            \App\Enums\ProjectStatus::COMPLETED => 'text-emerald-700',
                            default => 'text-zinc-400',
                        };
                    @endphp
                    <div wire:key="dashboard-project-{{ $project->id }}" class="px-5 py-4 transition hover:bg-zinc-50/60">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                    <a href="{{ route('projects.show', $project) }}" class="truncate text-sm font-semibold text-zinc-950 hover:underline">
                                        {{ $project->title }}
                                    </a>
                                    <span class="text-xs font-medium {{ $statusTextClass }}">
                                        {{ $project->status->label() }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium tabular-nums {{ $riskTextClass }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $riskDotClass }}"></span>
                                        {{ $riskShortLabel }} · {{ $project->risk_score }}/100
                                    </span>
                                </div>

                                <p class="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-zinc-500">
                                    <span>Klien: <span class="font-medium text-zinc-700">{{ $project->client_name }}</span></span>
                                    <span>·</span>
                                    <span class="tabular-nums">{{ $project->baseline_scope_items_count }} baseline</span>
                                    @if ($project->addon_scope_items_count > 0)
                                        <span>·</span>
                                        <span class="tabular-nums">{{ $project->addon_scope_items_count }} add-on</span>
                                    @endif
                                    <span>·</span>
                                    <span class="tabular-nums">Revisi {{ $project->used_revisions }}/{{ $project->max_revisions }}</span>
                                    @if ($project->deadline)
                                        <span>·</span>
                                        <span>Tenggat {{ $project->deadline->format('d M Y') }}</span>
                                    @endif
                                    @if ($project->unread_client_messages_count > 0)
                                        <span>·</span>
                                        <span class="font-semibold text-emerald-700 tabular-nums">{{ $project->unread_client_messages_count }} chat baru</span>
                                    @endif
                                </p>
                            </div>

                            <div class="shrink-0 text-left sm:text-right">
                                <p class="text-sm font-bold text-zinc-950 tabular-nums">
                                    {{ \App\Models\Project::formatRupiah($project->total_budget) }}
                                </p>
                                @if ($project->approved_addon_total > 0)
                                    <p class="mt-0.5 text-[11px] font-medium text-emerald-700 tabular-nums">
                                        +{{ \App\Models\Project::formatRupiah($project->approved_addon_total) }} add-on
                                    </p>
                                @else
                                    <p class="mt-0.5 text-[11px] text-zinc-400">Kontrak awal</p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-3 sm:w-64">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-zinc-100" aria-hidden="true">
                                    <div
                                        class="h-full rounded-full transition-all {{ $progress === 100 && $totalItems > 0 ? 'bg-emerald-600' : 'bg-zinc-900' }}"
                                        style="width: {{ $progress }}%"
                                    ></div>
                                </div>
                                <span class="shrink-0 text-[11px] text-zinc-500 tabular-nums">
                                    Progres {{ $doneItems }}/{{ $totalItems }} · {{ $progress }}%
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 text-xs font-semibold">
                                <a
                                    href="{{ route('chat.index', ['project' => $project->id]) }}"
                                    class="text-zinc-600 transition hover:text-zinc-950"
                                >
                                    Chat E2EE
                                </a>
                                <a
                                    href="{{ route('projects.show', $project) }}"
                                    class="text-zinc-600 transition hover:text-zinc-950"
                                >
                                    Detail
                                </a>
                                <a
                                    href="{{ route('projects.radar', $project) }}"
                                    class="text-zinc-950 underline decoration-zinc-300 underline-offset-4 transition hover:decoration-zinc-950"
                                >
                                    Scope Radar →
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    @if ($projects->isEmpty())
                        <div class="px-5 py-14 text-center">
                            <p class="text-sm font-semibold text-zinc-900">Belum ada proyek terdaftar</p>
                            <p class="mt-1 text-xs text-zinc-500">Mulai dengan mengaudit chat kesepakatan awal atau unggah PDF brief klien.</p>
                            <a
                                href="{{ route('projects.intake') }}"
                                class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 px-4 py-2 text-xs font-semibold text-white transition hover:bg-zinc-800"
                            >
                                + Audit Brief Pertama
                            </a>
                        </div>
                    @else
                        <div class="px-5 py-10 text-center">
                            <p class="text-sm font-medium text-zinc-800">Tidak ada proyek pada kategori filter ini.</p>
                            <button
                                type="button"
                                wire:click="setFilter('all')"
                                class="mt-3 text-xs font-semibold text-zinc-950 underline underline-offset-4 hover:text-zinc-700"
                            >
                                Tampilkan semua proyek
                            </button>
                        </div>
                    @endif
                @endforelse
            </div>

            {{-- Reconciled Totals Footer --}}
            <div class="flex flex-col gap-2 border-t border-zinc-200/80 bg-zinc-50/70 px-5 py-3 text-xs text-zinc-600 sm:flex-row sm:items-center sm:justify-between">
                <span class="tabular-nums">
                    Menampilkan {{ $filteredProjects->count() }} dari {{ $projects->count() }} proyek
                </span>
                <div class="flex flex-wrap items-center gap-3">
                    <span>
                        Total tampilan:
                        <strong class="font-semibold text-zinc-950 tabular-nums">{{ \App\Models\Project::formatRupiah($filteredTotalValue) }}</strong>
                    </span>
                    <span class="text-zinc-300" aria-hidden="true">·</span>
                    <a href="{{ route('projects.index') }}" class="font-semibold text-zinc-800 hover:text-zinc-950">
                        Kelola semua proyek →
                    </a>
                </div>
            </div>
        </section>

        {{-- Right Column (4 cols): Focused Action Rail --}}
        <aside class="space-y-5 lg:col-span-4">
            {{-- HITL Approval Queue --}}
            <section class="rounded-2xl border border-zinc-200/90 bg-white p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-zinc-950">Antrean Persetujuan HITL</h3>
                    <a href="{{ route('approvals.index') }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">
                        Semua →
                    </a>
                </div>
                <p class="mt-0.5 text-xs text-zinc-500">Aksi agen yang terkunci menunggu persetujuan manusia.</p>

                <div class="mt-4 space-y-3">
                    @forelse ($pendingActions as $action)
                        <a
                            href="{{ route('approvals.index', ['open' => $action->id]) }}"
                            class="block border-l-2 border-amber-500 py-1 pl-3 transition hover:bg-zinc-50/80"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <p class="truncate text-xs font-semibold text-zinc-950">{{ $action->project?->title ?? 'Proyek' }}</p>
                                <span class="shrink-0 text-[11px] font-semibold text-amber-800">Tinjau</span>
                            </div>
                            <p class="mt-0.5 text-xs font-bold text-zinc-950 tabular-nums">
                                {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-zinc-500">
                                {{ $action->project?->client_name }} · {{ $action->created_at?->diffForHumans() }}
                            </p>
                        </a>
                    @empty
                        <div class="flex items-center justify-between gap-3 pt-1 text-xs">
                            <span class="text-zinc-500">Tidak ada invoice menunggu persetujuan.</span>
                            <a href="{{ route('approvals.index') }}" class="shrink-0 font-semibold text-zinc-800 hover:text-zinc-950">
                                Lihat riwayat
                            </a>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Active Project Deadlines --}}
            <section class="rounded-2xl border border-zinc-200/90 bg-white p-5">
                <h3 class="text-sm font-semibold text-zinc-950">Jadwal Tenggat Aktif</h3>
                <p class="mt-0.5 text-xs text-zinc-500">Urutan prioritas proyek aktif berdasarkan deadline.</p>

                <div class="mt-4 space-y-3">
                    @forelse ($upcomingDeadlines as $proj)
                        @php
                            $daysLeft = (int) now()->startOfDay()->diffInDays($proj->deadline->startOfDay(), false);
                            $borderClass = match (true) {
                                $daysLeft < 0 => 'border-rose-500',
                                $daysLeft <= 3 => 'border-amber-500',
                                default => 'border-zinc-300',
                            };
                            $urgencyTextClass = match (true) {
                                $daysLeft < 0 => 'text-rose-700 font-semibold',
                                $daysLeft <= 3 => 'text-amber-800 font-semibold',
                                default => 'text-zinc-500 font-medium',
                            };
                            $daysLabel = match (true) {
                                $daysLeft < 0 => 'Lewat '.abs($daysLeft).' hari',
                                $daysLeft === 0 => 'Hari ini',
                                default => $daysLeft.' hari lagi',
                            };
                        @endphp
                        <a
                            href="{{ route('projects.show', $proj) }}"
                            class="flex items-start justify-between gap-3 border-l-2 py-1 pl-3 transition hover:bg-zinc-50/80 {{ $borderClass }}"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-zinc-900">{{ $proj->title }}</p>
                                <p class="mt-0.5 text-[11px] text-zinc-500">{{ $proj->deadline->format('d M Y') }} · {{ $proj->client_name }}</p>
                            </div>
                            <span class="shrink-0 text-[11px] tabular-nums {{ $urgencyTextClass }}">
                                {{ $daysLabel }}
                            </span>
                        </a>
                    @empty
                        <p class="pt-1 text-xs text-zinc-500">
                            Belum ada proyek aktif dengan deadline tercatat.
                        </p>
                    @endforelse
                </div>
            </section>

            {{-- Compact Channel Shortcuts (Monochrome Icons) --}}
            <section class="divide-y divide-zinc-100 overflow-hidden rounded-2xl border border-zinc-200/90 bg-white">
                <a
                    href="{{ route('chat.index') }}"
                    class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-zinc-50/80"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <svg class="h-4 w-4 shrink-0 text-zinc-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m-9 6l3.5-2H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2v2z" />
                        </svg>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-zinc-950">Chat Klien E2EE</p>
                            <p class="truncate text-[11px] text-zinc-500 tabular-nums">
                                {{ $unreadChatCount > 0 ? $unreadChatCount.' pesan belum dibaca' : $activeClientDevicesCount.' perangkat terverifikasi' }}
                            </p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold text-zinc-400" aria-hidden="true">→</span>
                </a>

                <a
                    href="{{ route('assistant.index') }}"
                    class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-zinc-50/80"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <svg class="h-4 w-4 shrink-0 text-zinc-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-zinc-950">Asisten AI SONEX</p>
                            <p class="truncate text-[11px] text-zinc-500">Diskusi kontrak & simulasi harga</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold text-zinc-400" aria-hidden="true">→</span>
                </a>
            </section>
        </aside>
    </div>
</div>
