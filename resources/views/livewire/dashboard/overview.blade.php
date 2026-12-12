<div class="mx-auto max-w-7xl space-y-6">
    {{-- Header Summary --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Ringkasan Bisnis</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Selamat datang, {{ $user->name }}</h2>
            <p class="mt-1 text-sm text-zinc-500">
                Pantau kesehatan kontrak proyek aktif, pendapatan terlindungi dari scope creep, dan antrean persetujuan agen.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a
                href="{{ route('settings.rate-card') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 shadow-2xs transition hover:border-zinc-300 hover:bg-zinc-50"
            >
                <span>Rate Card:</span>
                <span class="font-mono text-zinc-950">{{ $user->formattedHourlyRate() }}/jam</span>
            </a>
        </div>
    </div>

    {{-- KPI Grid --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
            <p class="text-xs font-medium text-zinc-500">Proyek Aktif</p>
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
            <p class="text-xs font-medium text-emerald-800">Pendapatan Terlindungi</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-950 tabular-nums">
                {{ \App\Models\Project::formatRupiah($protectedRevenue) }}
            </p>
            <p class="mt-2 text-xs text-emerald-700">Akumulasi add-on scope creep tereksekusi</p>
        </div>

        <a
            href="{{ route('approvals.index') }}"
            class="block rounded-2xl border {{ $pendingApprovalsCount > 0 ? 'border-amber-300 bg-amber-50/50 hover:bg-amber-50' : 'border-zinc-200/80 bg-white hover:bg-zinc-50' }} p-5 shadow-2xs transition"
        >
            <p class="text-xs font-medium {{ $pendingApprovalsCount > 0 ? 'text-amber-800' : 'text-zinc-500' }}">Menunggu Persetujuan (HITL)</p>
            <p class="mt-2 text-3xl font-bold tracking-tight {{ $pendingApprovalsCount > 0 ? 'text-amber-950' : 'text-zinc-950' }} tabular-nums">
                {{ $pendingApprovalsCount }}
            </p>
            <p class="mt-2 text-xs {{ $pendingApprovalsCount > 0 ? 'text-amber-700 font-medium' : 'text-zinc-500' }}">
                {{ $pendingApprovalsCount > 0 ? 'Buka Approval Center untuk review →' : 'Tidak ada antrean tertunda' }}
            </p>
        </a>
    </div>

    {{-- Main Two-Column Content --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Projects List --}}
        <section class="lg:col-span-2 rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
            <div class="flex items-center justify-between border-b border-zinc-200/80 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-950">Proyek & Baseline Kesepakatan</h3>
                    <p class="text-xs text-zinc-500">Data baseline ini menjadi acuan pembanding Scope Creep Radar.</p>
                </div>
                <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-zinc-700 hover:text-zinc-950">
                    Lihat semua →
                </a>
            </div>

            <div class="divide-y divide-zinc-100">
                @forelse ($projects as $project)
                    <div class="flex flex-col gap-4 px-5 py-4 transition hover:bg-zinc-50/70 sm:flex-row sm:items-center sm:justify-between">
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
                            </div>

                            <p class="text-xs text-zinc-500">
                                Klien: <span class="font-medium text-zinc-700">{{ $project->client_name }}</span>
                                · {{ $project->baseline_scope_items_count }} baseline deliverables
                                · Revisi {{ $project->used_revisions }}/{{ $project->max_revisions }}
                                @if ($project->deadline)
                                    · Tenggat {{ $project->deadline->format('d M Y') }}
                                @endif
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center justify-between gap-3 sm:justify-end">
                            <div class="text-left sm:text-right">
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

                            <div class="flex items-center gap-1.5">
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
                    <div class="px-5 py-12 text-center">
                        <p class="text-sm font-semibold text-zinc-900">Belum ada proyek terdaftar</p>
                        <p class="mt-1 text-xs text-zinc-500">Mulai dengan mengaudit chat kesepakatan awal atau unggah PDF brief klien.</p>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Environment & Readiness Card --}}
        <aside class="space-y-4">
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <h3 class="text-sm font-semibold text-zinc-950">Status Integrasi Sistem</h3>
                <p class="mt-1 text-xs text-zinc-500">Semua komponen disiapkan untuk eksekusi nyata tanpa data mock.</p>

                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex items-center justify-between border-b border-zinc-100 pb-2.5">
                        <dt class="text-zinc-500">Database</dt>
                        <dd class="font-mono font-medium text-emerald-700">MySQL ({{ config('database.connections.mysql.database') }})</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-zinc-100 pb-2.5">
                        <dt class="text-zinc-500">Gemini API Key</dt>
                        <dd class="font-mono font-medium {{ $geminiConfigured ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $geminiConfigured ? 'Terkonfigurasi' : 'Belum diisi (.env)' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-zinc-100 pb-2.5">
                        <dt class="text-zinc-500">Model AI</dt>
                        <dd class="font-mono text-zinc-800">{{ config('sonex.gemini.model') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-zinc-500">Mail Driver</dt>
                        <dd class="font-mono text-zinc-800">{{ $mailer }}</dd>
                    </div>
                </dl>

                @if (! $geminiConfigured)
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-900">
                        Isi <code class="rounded bg-amber-100 px-1 py-0.5 font-mono">GEMINI_API_KEY</code> pada file <code class="rounded bg-amber-100 px-1 py-0.5 font-mono">.env</code> sebelum menjalankan fitur AI (Audit Brief Fase 2, Scope Creep Fase 3, regenerasi draf email Fase 4).
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <h3 class="text-sm font-semibold text-zinc-950">Roadmap Fase Pengerjaan</h3>
                <ol class="mt-3 space-y-2.5 text-xs">
                    <li class="flex items-center gap-2.5 text-emerald-700 font-medium">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-[11px]">✓</span>
                        <span>Fase 1: Setup, Skema DB & Profil Rate Card</span>
                    </li>
                    <li class="flex items-center gap-2.5 text-emerald-700 font-medium">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-[11px]">✓</span>
                        <span>Fase 2: CRUD Proyek & Smart Brief Audit AI</span>
                    </li>
                    <li class="flex items-center gap-2.5 text-emerald-700 font-medium">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-[11px]">✓</span>
                        <span>Fase 3: Scope Creep Radar + Tool Calling</span>
                    </li>
                    <li class="flex items-center gap-2.5 text-emerald-700 font-medium">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-[11px]">✓</span>
                        <span>Fase 4: Approval Center + DomPDF + Mail</span>
                    </li>
                </ol>
            </div>
        </aside>
    </div>
</div>
