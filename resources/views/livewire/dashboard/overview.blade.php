<div class="mx-auto max-w-7xl space-y-6">
    {{-- Header Summary --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Command Center</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Selamat datang, {{ $user->name }}</h2>
            <p class="mt-1 text-sm text-zinc-500">
                Pantau progres proyek aktif, chat klien terenkripsi, pendapatan terlindungi, dan antrean persetujuan agen dalam satu layar.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('settings.rate-card') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 shadow-2xs transition hover:border-zinc-300 hover:bg-zinc-50"
            >
                <span>Pricing Fixed Add-On · Min.</span>
                <span class="font-mono text-zinc-950">{{ $user->formattedMinimumAddonFee() }}</span>
            </a>
            <a
                href="{{ route('assistant.index') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-800 shadow-2xs transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                </svg>
                <span>Tanya Asisten AI</span>
            </a>
        </div>
    </div>

    @if (! $geminiConfigured)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
            <strong class="font-semibold">Konfigurasi Diperlukan:</strong>
            Isi <code class="rounded bg-amber-100 px-1 py-0.5 font-mono">GEMINI_API_KEY</code> pada file <code class="rounded bg-amber-100 px-1 py-0.5 font-mono">.env</code> untuk mengaktifkan Audit Brief, Scope Creep Radar, dan Asisten AI.
        </div>
    @endif

    {{-- KPI Grid --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-zinc-500">Proyek Aktif</p>
                @if ($highRiskProjectsCount > 0)
                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                        {{ $highRiskProjectsCount }} risiko tinggi
                    </span>
                @endif
            </div>
            <p class="mt-2 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">{{ $activeProjectsCount }}</p>
            <p class="mt-2 text-xs text-zinc-500">Total {{ $projects->count() }} proyek tersimpan</p>
        </div>

        <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
            <p class="text-xs font-medium text-zinc-500">Total Nilai Proyek</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-zinc-950 tabular-nums">
                {{ \App\Models\Project::formatRupiah($totalContractValue) }}
            </p>
            <p class="mt-2 text-xs text-zinc-500">Kontrak awal + add-on disetujui</p>
        </div>

        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-5 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-emerald-800">Pendapatan Terlindungi</p>
                @if ($executedAddonsCount > 0)
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">
                        {{ $executedAddonsCount }} invoice
                    </span>
                @endif
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-950 tabular-nums">
                {{ \App\Models\Project::formatRupiah($protectedRevenue) }}
            </p>
            <p class="mt-2 text-xs text-emerald-700">Akumulasi add-on scope creep tereksekusi</p>
        </div>

        <a
            href="{{ route('approvals.index') }}"
            class="block rounded-2xl border {{ $pendingApprovalsCount > 0 ? 'border-amber-300 bg-amber-50/50 hover:bg-amber-50' : 'border-zinc-200/80 bg-white hover:bg-zinc-50' }} p-5 shadow-2xs transition"
        >
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium {{ $pendingApprovalsCount > 0 ? 'text-amber-800' : 'text-zinc-500' }}">Menunggu Persetujuan</p>
                <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-semibold {{ $pendingApprovalsCount > 0 ? 'bg-amber-200/70 text-amber-900' : 'bg-zinc-100 text-zinc-600' }}">
                    HITL
                </span>
            </div>
            <p class="mt-2 text-3xl font-bold tracking-tight {{ $pendingApprovalsCount > 0 ? 'text-amber-950' : 'text-zinc-950' }} tabular-nums">
                {{ $pendingApprovalsCount }}
            </p>
            <p class="mt-2 text-xs {{ $pendingApprovalsCount > 0 ? 'text-amber-700 font-medium' : 'text-zinc-500' }}">
                {{ $pendingApprovalsCount > 0 ? 'Buka Approval Center untuk review →' : 'Tidak ada antrean tertunda' }}
            </p>
        </a>
    </div>

    {{-- Quick Actions Bar --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <a
            href="{{ route('projects.intake') }}"
            class="group flex items-center gap-3 rounded-2xl border border-zinc-200/80 bg-white p-3.5 shadow-2xs transition hover:border-zinc-950"
        >
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-zinc-950 text-white">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="truncate text-xs font-bold text-zinc-950">Audit Brief Baru</p>
                <p class="truncate text-[11px] text-zinc-500">Scan chat/PDF & red flags</p>
            </div>
        </a>

        <a
            href="{{ route('chat.index') }}"
            class="group flex items-center gap-3 rounded-2xl border border-zinc-200/80 bg-white p-3.5 shadow-2xs transition hover:border-zinc-950"
        >
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m-9 6l3.5-2H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2v2z" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-1">
                    <p class="truncate text-xs font-bold text-zinc-950">Chat Klien E2EE</p>
                    @if ($unreadChatCount > 0)
                        <span class="rounded-full bg-emerald-500 px-1.5 py-0.5 text-[10px] font-bold text-white tabular-nums">{{ $unreadChatCount }}</span>
                    @endif
                </div>
                <p class="truncate text-[11px] text-zinc-500">{{ $activeClientDevicesCount }} perangkat klien aktif</p>
            </div>
        </a>

        <a
            href="{{ route('assistant.index') }}"
            class="group flex items-center gap-3 rounded-2xl border border-zinc-200/80 bg-white p-3.5 shadow-2xs transition hover:border-zinc-950"
        >
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="truncate text-xs font-bold text-zinc-950">Asisten AI Copilot</p>
                <p class="truncate text-[11px] text-zinc-500">Strategi & simulasi tarif</p>
            </div>
        </a>

        <a
            href="{{ route('approvals.index') }}"
            class="group flex items-center gap-3 rounded-2xl border border-zinc-200/80 bg-white p-3.5 shadow-2xs transition hover:border-zinc-950"
        >
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="truncate text-xs font-bold text-zinc-950">Approval Center</p>
                <p class="truncate text-[11px] text-zinc-500">Review PDF & email klien</p>
            </div>
        </a>
    </div>

    {{-- Main Two-Column Operational Workspace --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Column (8 cols): Projects & Live Progress --}}
        <section class="lg:col-span-8 rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
            <div class="flex items-center justify-between border-b border-zinc-200/80 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-950">Proyek & Progres Kesepakatan</h3>
                    <p class="text-xs text-zinc-500">Pantau progres deliverable, kuota revisi, dan akses cepat ke Chat E2EE & Scope Radar.</p>
                </div>
                <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-zinc-700 hover:text-zinc-950">
                    Lihat semua →
                </a>
            </div>

            <div class="divide-y divide-zinc-100">
                @forelse ($projects as $project)
                    @php
                        $totalItems = (int) $project->scope_items_count;
                        $doneItems = (int) $project->completed_scope_items_count;
                        $progress = $totalItems > 0 ? (int) round(($doneItems / $totalItems) * 100) : 0;
                    @endphp
                    <div class="flex flex-col gap-4 px-5 py-4 transition hover:bg-zinc-50/70">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('projects.show', $project) }}" class="truncate text-sm font-semibold text-zinc-950 hover:underline">
                                        {{ $project->title }}
                                    </a>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $project->risk_level->badgeClasses() }}">
                                        {{ $project->risk_level->label() }} ({{ $project->risk_score }})
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium {{ $project->status->badgeClasses() }}">
                                        {{ $project->status->label() }}
                                    </span>
                                    @if ($project->unread_client_messages_count > 0)
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">
                                            {{ $project->unread_client_messages_count }} chat baru
                                        </span>
                                    @endif
                                </div>

                                <p class="text-xs text-zinc-500">
                                    Klien: <span class="font-medium text-zinc-700">{{ $project->client_name }}</span>
                                    · {{ $project->baseline_scope_items_count }} baseline
                                    @if ($project->addon_scope_items_count > 0)
                                        · {{ $project->addon_scope_items_count }} add-on
                                    @endif
                                    · Revisi {{ $project->used_revisions }}/{{ $project->max_revisions }}
                                    @if ($project->deadline)
                                        · Tenggat {{ $project->deadline->format('d M Y') }}
                                    @endif
                                </p>
                            </div>

                            <div class="shrink-0 text-left sm:text-right">
                                <p class="text-sm font-bold text-zinc-950 tabular-nums">
                                    {{ \App\Models\Project::formatRupiah($project->total_budget) }}
                                </p>
                                @if ($project->approved_addon_total > 0)
                                    <p class="text-[11px] font-medium text-emerald-700 tabular-nums">
                                        +{{ \App\Models\Project::formatRupiah($project->approved_addon_total) }} add-on
                                    </p>
                                @else
                                    <p class="text-[11px] text-zinc-400">Belum ada add-on</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex-1 sm:max-w-xs">
                                <div class="flex items-center justify-between text-[11px] text-zinc-500">
                                    <span>Progres Deliverable</span>
                                    <span class="font-semibold text-zinc-800 tabular-nums">{{ $doneItems }}/{{ $totalItems }} ({{ $progress }}%)</span>
                                </div>
                                <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                    <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $progress }}%"></div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <a
                                    href="{{ route('chat.index', ['project' => $project->id]) }}"
                                    class="inline-flex items-center gap-1 rounded-xl border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-zinc-700 transition hover:border-emerald-600 hover:bg-emerald-50 hover:text-emerald-800"
                                >
                                    <span>Chat E2EE</span>
                                </a>
                                <a
                                    href="{{ route('projects.show', $project) }}"
                                    class="rounded-xl border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50 hover:text-zinc-950"
                                >
                                    Detail
                                </a>
                                <a
                                    href="{{ route('projects.radar', $project) }}"
                                    class="inline-flex items-center gap-1 rounded-xl border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-800 shadow-2xs transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white"
                                >
                                    <span>Scope Radar</span>
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-14 text-center">
                        <p class="text-sm font-semibold text-zinc-900">Belum ada proyek terdaftar</p>
                        <p class="mt-1 text-xs text-zinc-500">Mulai dengan mengaudit chat kesepakatan awal atau unggah PDF brief klien.</p>
                        <a
                            href="{{ route('projects.intake') }}"
                            class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-zinc-950 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800"
                        >
                            + Audit Brief Pertama
                        </a>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Right Column (4 cols): Pending HITL Queue + Upcoming Deadlines --}}
        <aside class="lg:col-span-4 space-y-5">
            {{-- Live Pending HITL Queue --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-zinc-950">Antrean Persetujuan HITL</h3>
                    <a href="{{ route('approvals.index') }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">
                        Semua →
                    </a>
                </div>
                <p class="mt-0.5 text-xs text-zinc-500">Aksi agen yang terkunci menunggu review manusia.</p>

                <div class="mt-4 space-y-2.5">
                    @forelse ($pendingActions as $action)
                        <a
                            href="{{ route('approvals.index', ['open' => $action->id]) }}"
                            class="block rounded-xl border border-amber-200/80 bg-amber-50/50 p-3 transition hover:border-amber-300 hover:bg-amber-50"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <p class="truncate text-xs font-semibold text-zinc-950">{{ $action->project?->title ?? 'Proyek' }}</p>
                                <span class="shrink-0 rounded-md bg-amber-500 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                    Review
                                </span>
                            </div>
                            <p class="mt-1 text-xs font-bold text-amber-950 tabular-nums">
                                {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-zinc-500">
                                {{ $action->project?->client_name }} · {{ $action->created_at?->diffForHumans() }}
                            </p>
                        </a>
                    @empty
                        <div class="rounded-xl border border-dashed border-emerald-200 bg-emerald-50/40 px-4 py-5 text-center">
                            <p class="text-xs font-semibold text-emerald-900">Semua antrean bersih</p>
                            <p class="mt-0.5 text-[11px] text-emerald-700">Belum ada addendum invoice yang menunggu persetujuan.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Upcoming Deadlines & Contract Health --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <h3 class="text-sm font-semibold text-zinc-950">Tenggat Terdekat</h3>
                <p class="mt-0.5 text-xs text-zinc-500">Prioritas proyek aktif berdasarkan jadwal deadline.</p>

                <div class="mt-4 space-y-2.5">
                    @forelse ($upcomingDeadlines as $proj)
                        @php
                            $daysLeft = (int) now()->startOfDay()->diffInDays($proj->deadline->startOfDay(), false);
                            $urgencyClass = match (true) {
                                $daysLeft < 0 => 'bg-rose-100 text-rose-800',
                                $daysLeft <= 3 => 'bg-amber-100 text-amber-900',
                                default => 'bg-zinc-100 text-zinc-700',
                            };
                            $daysLabel = match (true) {
                                $daysLeft < 0 => 'Lewat '.abs($daysLeft).' hari',
                                $daysLeft === 0 => 'Hari ini',
                                default => $daysLeft.' hari lagi',
                            };
                        @endphp
                        <a
                            href="{{ route('projects.show', $proj) }}"
                            class="flex items-center justify-between gap-3 rounded-xl border border-zinc-200/80 bg-zinc-50/60 px-3 py-2.5 transition hover:border-zinc-400 hover:bg-white"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-zinc-900">{{ $proj->title }}</p>
                                <p class="mt-0.5 text-[11px] text-zinc-500">{{ $proj->deadline->format('d M Y') }} · {{ $proj->client_name }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold tabular-nums {{ $urgencyClass }}">
                                {{ $daysLabel }}
                            </span>
                        </a>
                    @empty
                        <p class="rounded-xl border border-dashed border-zinc-200 px-4 py-5 text-center text-xs text-zinc-500">
                            Belum ada deadline proyek aktif yang tercatat.
                        </p>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>
</div>
