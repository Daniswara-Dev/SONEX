<div data-sonex-dashboard class="sonex-space-bg relative isolate mx-auto max-w-7xl rounded-3xl px-2 py-2 sm:px-4 sm:py-3">
    {{-- Fallback dekorasi statis (otomatis disembunyikan saat Three.js 3D WebGL aktif) --}}
    <div data-sonex-bg-fallback aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 hidden overflow-hidden rounded-3xl sm:block">
        {{-- Bintang kuning kiri atas --}}
        <div class="sonex-space-item sonex-float opacity-85" style="top: 4px; left: 260px;">
            <span class="sonex-space-star text-[26px]">✦</span>
        </div>

        {{-- Saturnus kuning + cincin kanan atas --}}
        <div class="sonex-space-item sonex-float-slow opacity-70 lg:opacity-85" style="top: -8px; right: 295px;">
            <div class="sonex-space-saturn scale-75">
                <div class="sonex-space-saturn-core"></div>
                <div class="sonex-space-saturn-ring"></div>
            </div>
        </div>

        {{-- Bintang kecil kanan tengah --}}
        <div class="sonex-space-item sonex-float opacity-75" style="top: 38%; right: 8px;">
            <span class="sonex-space-star text-[28px]">✧</span>
        </div>

        {{-- Planet teal tersenyum :) kiri tengah --}}
        <div class="sonex-space-item sonex-float-slow opacity-55 xl:opacity-75" style="top: 52%; left: -12px;">
            <div class="sonex-space-planet scale-75">
                <span class="sonex-space-planet-face">:)</span>
            </div>
        </div>

        {{-- Roket coral-teal-kuning kanan bawah --}}
        <div class="sonex-space-item sonex-float-slow opacity-65 xl:opacity-80" style="right: 10px; bottom: 18px;">
            <div class="sonex-space-rocket scale-75">
                <div class="sonex-space-rocket-body"></div>
                <div class="sonex-space-rocket-window"></div>
                <div class="sonex-space-rocket-fin left"></div>
                <div class="sonex-space-rocket-fin right"></div>
            </div>
        </div>

        {{-- Golden record & bintang kecil kiri bawah --}}
        <div class="sonex-space-item sonex-float opacity-55 xl:opacity-75" style="bottom: 12px; left: 16px;">
            <div class="sonex-space-record scale-75"></div>
        </div>

        <div class="sonex-space-item sonex-float opacity-70" style="right: 47%; bottom: 4px;">
            <span class="sonex-space-star text-[20px]">✦</span>
        </div>
    </div>

    <div class="relative z-10 space-y-6">
    {{-- Opening Hero Bar (Selaras Gaya Login + Layout Referensi) --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <h2 data-gsap-heading data-motion-reveal class="text-2xl font-black tracking-tight text-[#1C1B1B] sm:text-3xl">
                    Halo, {{ $user->name }}
                </h2>
                <span data-gsap-hero-item data-motion-reveal class="sonex-space-star inline-block text-xl" aria-hidden="true">✦</span>
            </div>
            <p data-gsap-hero-item data-motion-reveal class="mt-1.5 text-sm font-medium text-[#77716C]">
                <span class="font-extrabold text-[#1C1B1B] tabular-nums">{{ $activeProjectsCount }} proyek aktif</span>@if ($overdueProjectsCount > 0)<span class="font-extrabold text-[#C93A2B] tabular-nums"> ({{ $overdueProjectsCount }} melewati tenggat)</span>@endif
                ·
                @if ($pendingApprovalsCount > 0)
                    <span class="font-extrabold text-[#B45309] tabular-nums">{{ $pendingApprovalsCount }} persetujuan menunggu tinjauan</span>.
                @else
                    semua persetujuan bersih.
                @endif
            </p>
        </div>

        <div data-gsap-hero-item data-motion-reveal class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('settings.rate-card') }}"
                class="neo-btn inline-flex items-center gap-2 rounded-2xl bg-white px-3.5 py-2.5 text-xs font-bold text-[#4D4844] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]"
            >
                <span>Min. Add-On</span>
                <span class="rounded-lg bg-[#FFF5D6] px-1.5 py-0.5 font-black text-[#1C1B1B] tabular-nums">{{ $user->formattedMinimumAddonFee() }}</span>
            </a>
            <a
                href="{{ route('projects.intake') }}"
                class="neo-btn inline-flex items-center gap-1.5 rounded-2xl bg-[#FF7E67] px-4 py-2.5 text-xs font-black text-[#1C1B1B]"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Audit Brief Baru</span>
            </a>
        </div>
    </div>

    @if (! $geminiConfigured)
        <div class="neo-card-sm rounded-2xl bg-[#FFF5D6] px-4 py-3 text-xs font-medium leading-relaxed text-[#1C1B1B]">
            <strong class="font-black">Konfigurasi Diperlukan:</strong>
            Layanan AI belum dikonfigurasi pada server. Lengkapi kunci API pada pengaturan environment untuk mengaktifkan Audit Brief, Scope Creep Radar, dan Solve.
        </div>
    @endif

    {{-- 4 Kartu KPI Utama (Grid 4 Kolom Seperti Video Referensi) --}}
    <section aria-label="Ringkasan operasional" data-aos="fade-up" data-aos-duration="600" data-gsap-card-group="dashboard-kpi" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- KPI 1: Total Nilai Portofolio --}}
        <div data-motion-card="kpi" data-motion-reveal data-motion-hover="card" class="neo-motion-card flex flex-col justify-between rounded-3xl p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold tracking-wide text-[#77716C] uppercase">Total Portofolio</p>
                    <p class="mt-2 text-2xl font-black tracking-tight text-[#1C1B1B] tabular-nums">
                        {{ \App\Models\Project::formatRupiah($totalContractValue) }}
                    </p>
                </div>
                <span data-motion-badge class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>
            </div>

            <div class="mt-4">
                <div class="flex h-2.5 w-full overflow-hidden rounded-full border border-[#1C1B1B] bg-[#FFFBF4]" aria-hidden="true">
                    @if ($totalContractValue > 0)
                        @if ($baseSharePercent > 0)
                            <div data-gsap-bar class="h-full bg-[#1C1B1B]" style="width: {{ $baseSharePercent }}%"></div>
                        @endif
                        @if ($protectedSharePercent > 0)
                            <div data-gsap-bar class="h-full bg-[#60B2AB]" style="width: {{ $protectedSharePercent }}%"></div>
                        @endif
                    @endif
                </div>
                <p class="mt-2 text-[11px] font-semibold text-[#77716C] tabular-nums">
                    Awal {{ \App\Models\Project::formatRupiah($baseBudgetTotal) }} · Add-on {{ $protectedSharePercent }}%
                </p>
            </div>
        </div>

        {{-- KPI 2: Pendapatan Terlindungi --}}
        <div data-motion-card="kpi" data-motion-reveal data-motion-hover="card" class="neo-motion-card flex flex-col justify-between rounded-3xl p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold tracking-wide text-[#77716C] uppercase">Pendapatan Terlindungi</p>
                    <p class="mt-2 text-2xl font-black tracking-tight text-[#256D67] tabular-nums">
                        {{ \App\Models\Project::formatRupiah($protectedRevenue) }}
                    </p>
                </div>
                <span data-motion-badge class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#60B2AB] text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                </span>
            </div>
            <p class="mt-4 text-xs font-bold text-[#4D4844] tabular-nums">
                {{ $executedAddonsCount }} invoice add-on tereksekusi
            </p>
        </div>

        {{-- KPI 3: Persetujuan HITL --}}
        <a
            href="{{ route('approvals.index') }}"
            data-motion-card="kpi"
            data-motion-reveal
            data-motion-hover="card"
            data-motion-press="card"
            class="neo-motion-card flex flex-col justify-between rounded-3xl p-5"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold tracking-wide text-[#77716C] uppercase">Persetujuan HITL</p>
                    <p class="mt-2 text-2xl font-black tracking-tight tabular-nums {{ $pendingApprovalsCount > 0 ? 'text-[#C93A2B]' : 'text-[#1C1B1B]' }}">
                        {{ $pendingApprovalsCount }}
                    </p>
                </div>
                <span data-motion-badge class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B] {{ $pendingApprovalsCount > 0 ? 'bg-[#FF7E67] text-[#1C1B1B]' : 'bg-[#FFF5D6] text-[#1C1B1B]' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <p class="mt-4 text-xs font-extrabold {{ $pendingApprovalsCount > 0 ? 'text-[#C93A2B]' : 'text-[#77716C]' }}">
                {{ $pendingApprovalsCount > 0 ? 'Tinjau antrean sekarang →' : 'Tidak ada antrean' }}
            </p>
        </a>

        {{-- KPI 4: Proyek Aktif --}}
        <div data-motion-card="kpi" data-motion-reveal data-motion-hover="card" class="neo-motion-card flex flex-col justify-between rounded-3xl p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-extrabold tracking-wide text-[#77716C] uppercase">Proyek Aktif</p>
                    <p class="mt-2 text-2xl font-black tracking-tight text-[#1C1B1B] tabular-nums">
                        {{ $activeProjectsCount }}
                    </p>
                </div>
                <span data-motion-badge class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] text-[#1C1B1B] shadow-[2px_2px_0_#1C1B1B]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                    </svg>
                </span>
            </div>
            <p class="mt-4 text-xs font-bold text-[#4D4844] tabular-nums">
                {{ $highRiskProjectsCount }} risiko tinggi · {{ $activeClientDevicesCount }} perangkat klien
            </p>
        </div>
    </section>

    {{-- Bagian Daftar Proyek — Visual Card Grid dengan Progress Ring (Mengikuti Referensi Video) --}}
    <section data-motion-project-section data-aos="fade-up" data-aos-duration="600" class="space-y-4">
        <div data-motion-section-header data-motion-reveal class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h3 class="text-lg font-black tracking-tight text-[#1C1B1B]">Daftar Proyek</h3>
                <p class="text-xs font-medium text-[#77716C]">Diurutkan dari proyek aktif dengan tenggat terdekat.</p>
            </div>

            @php
                $filterOptions = [
                    'all' => 'Semua',
                    'active' => 'Aktif',
                    'high_risk' => 'Risiko Tinggi',
                    'closed' => 'Arsip & Selesai',
                ];

                $filterSummaries = [
                    'all' => [
                        'count' => $projects->count(),
                        'total' => \App\Models\Project::formatRupiah((int) $projects->sum(fn ($p) => $p->total_budget)),
                    ],
                    'active' => [
                        'count' => $projects->where('status', \App\Enums\ProjectStatus::ACTIVE)->count(),
                        'total' => \App\Models\Project::formatRupiah((int) $projects->where('status', \App\Enums\ProjectStatus::ACTIVE)->sum(fn ($p) => $p->total_budget)),
                    ],
                    'high_risk' => [
                        'count' => $projects->where('risk_level', \App\Enums\RiskLevel::HIGH_RISK)->count(),
                        'total' => \App\Models\Project::formatRupiah((int) $projects->where('risk_level', \App\Enums\RiskLevel::HIGH_RISK)->sum(fn ($p) => $p->total_budget)),
                    ],
                    'closed' => [
                        'count' => $projects->filter(fn ($p) => in_array($p->status, [\App\Enums\ProjectStatus::COMPLETED, \App\Enums\ProjectStatus::ARCHIVED], true))->count(),
                        'total' => \App\Models\Project::formatRupiah((int) $projects->filter(fn ($p) => in_array($p->status, [\App\Enums\ProjectStatus::COMPLETED, \App\Enums\ProjectStatus::ARCHIVED], true))->sum(fn ($p) => $p->total_budget)),
                    ],
                ];
            @endphp
            <div
                data-gsap-filter-tablist
                class="relative flex flex-wrap items-center gap-2"
                role="tablist"
                aria-label="Filter daftar proyek"
            >
                <span
                    wire:ignore
                    data-gsap-filter-indicator
                    aria-hidden="true"
                    class="pointer-events-none absolute top-0 left-0 z-0 rounded-xl border-2 border-[#1C1B1B] bg-[#1C1B1B] shadow-[3px_3px_0_#1C1B1B] opacity-0"
                ></span>

                @foreach ($filterOptions as $key => $label)
                    <button
                        type="button"
                        role="tab"
                        data-gsap-filter-btn
                        data-filter-key="{{ $key }}"
                        data-filter-index="{{ $loop->index }}"
                        aria-selected="{{ $activeFilter === $key ? 'true' : 'false' }}"
                        wire:click="setFilter('{{ $key }}')"
                        class="sonex-filter-tab neo-btn relative z-10 inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-extrabold {{ $activeFilter === $key
                            ? 'bg-[#1C1B1B] text-[#FFFBF4]'
                            : 'bg-white text-[#4D4844] hover:bg-[#FFF5D6] hover:text-[#1C1B1B]' }}"
                    >
                        <span>{{ $label }}</span>
                        <span data-gsap-filter-count class="rounded-md px-1.5 py-0.5 text-[10px] font-black tabular-nums transition-colors duration-200 {{ $activeFilter === $key ? 'bg-[#FFD56C] text-[#1C1B1B]' : 'bg-[#FFFBF4] text-[#77716C]' }}">
                            {{ $filterCounts[$key] ?? 0 }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        <div
            data-gsap-project-stage
            data-active-filter="{{ $activeFilter }}"
            data-total-projects="{{ $projects->count() }}"
            data-all-rendered="{{ $activeFilter === 'all' && $projects->isNotEmpty() ? 'true' : 'false' }}"
            data-filter-summaries='@json($filterSummaries)'
            class="relative"
        >
        @if ($filteredProjects->isNotEmpty())
            <div
                data-gsap-project-grid
                class="relative grid grid-cols-1 gap-5 md:grid-cols-2"
                :class="solveDrawerOpen ? 'xl:grid-cols-2 2xl:grid-cols-3' : 'xl:grid-cols-3'"
            >
                @foreach ($filteredProjects as $project)
                    @php
                        $projectFilterTags = ['all'];
                        if ($project->status === \App\Enums\ProjectStatus::ACTIVE) {
                            $projectFilterTags[] = 'active';
                        }
                        if ($project->risk_level === \App\Enums\RiskLevel::HIGH_RISK) {
                            $projectFilterTags[] = 'high_risk';
                        }
                        if (in_array($project->status, [\App\Enums\ProjectStatus::COMPLETED, \App\Enums\ProjectStatus::ARCHIVED], true)) {
                            $projectFilterTags[] = 'closed';
                        }

                        $totalItems = (int) $project->scope_items_count;
                        $doneItems = (int) $project->completed_scope_items_count;
                        $progress = $totalItems > 0 ? (int) round(($doneItems / $totalItems) * 100) : 0;

                        // SVG progress ring geometry (r = 22 -> circumference = 138.23)
                        $ringCircumference = 138.23;
                        $ringOffset = round($ringCircumference * (1 - ($progress / 100)), 2);

                        $bannerBg = match ($project->risk_level) {
                            \App\Enums\RiskLevel::HIGH_RISK => 'bg-[#FFE8E3]',
                            \App\Enums\RiskLevel::WARNING => 'bg-[#FFF5D6]',
                            default => 'bg-[#E5F4F2]',
                        };
                        $riskBadgeBg = match ($project->risk_level) {
                            \App\Enums\RiskLevel::HIGH_RISK => 'bg-[#FF7E67] text-[#1C1B1B]',
                            \App\Enums\RiskLevel::WARNING => 'bg-[#FFD56C] text-[#1C1B1B]',
                            default => 'bg-[#60B2AB] text-[#1C1B1B]',
                        };
                        $ringStroke = match ($project->risk_level) {
                            \App\Enums\RiskLevel::HIGH_RISK => '#FF7E67',
                            \App\Enums\RiskLevel::WARNING => '#E0A100',
                            default => '#60B2AB',
                        };
                        $riskShortLabel = match ($project->risk_level) {
                            \App\Enums\RiskLevel::HIGH_RISK => 'Risiko tinggi',
                            \App\Enums\RiskLevel::WARNING => 'Waspada',
                            default => 'Aman',
                        };
                    @endphp
                    <article
                        wire:key="dashboard-project-{{ $project->id }}"
                        data-flip-id="project-{{ $project->id }}"
                        data-project-filters="{{ implode(' ', $projectFilterTags) }}"
                        data-motion-card="project"
                        data-motion-reveal
                        data-motion-hover="card"
                        data-motion-press="card"
                        class="neo-motion-card flex flex-col overflow-hidden rounded-3xl"
                    >
                        {{-- Top Tinted Strip + Circular Progress Ring --}}
                        <div class="flex items-center justify-between gap-3 border-b-2 border-[#1C1B1B] px-5 py-3.5 {{ $bannerBg }}">
                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-white px-2 py-0.5 text-[10px] font-black text-[#1C1B1B]">
                                        {{ $project->status->label() }}
                                    </span>
                                    <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2 py-0.5 text-[10px] font-black tabular-nums {{ $riskBadgeBg }}">
                                        {{ $riskShortLabel }} · {{ $project->risk_score }}/100
                                    </span>
                                </div>
                                <p class="truncate text-xs font-bold text-[#4D4844]">
                                    Klien: <span class="text-[#1C1B1B]">{{ $project->client_name }}</span>
                                </p>
                            </div>

                            {{-- Progress Ring SVG --}}
                            <div data-motion-badge class="relative flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-2 border-[#1C1B1B] bg-white shadow-[2px_2px_0_#1C1B1B]" title="Progres {{ $doneItems }}/{{ $totalItems }} deliverable">
                                <svg class="h-12 w-12 -rotate-90" viewBox="0 0 52 52" aria-hidden="true">
                                    <circle cx="26" cy="26" r="22" fill="none" stroke="#EFEAE0" stroke-width="5" />
                                    <circle
                                        cx="26"
                                        cy="26"
                                        r="22"
                                        fill="none"
                                        stroke="{{ $ringStroke }}"
                                        stroke-width="5"
                                        stroke-linecap="round"
                                        stroke-dasharray="{{ $ringCircumference }}"
                                        stroke-dashoffset="{{ $ringOffset }}"
                                        data-gsap-ring
                                    />
                                </svg>
                                <span class="absolute text-[11px] font-black text-[#1C1B1B] tabular-nums">{{ $progress }}%</span>
                            </div>
                        </div>

                        {{-- Card Body --}}
                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div>
                                <a
                                    href="{{ route('projects.show', $project) }}"
                                    class="line-clamp-2 text-base font-black tracking-tight text-[#1C1B1B] hover:underline decoration-2 underline-offset-4"
                                >
                                    {{ $project->title }}
                                </a>

                                {{-- Mini 2-Column Financial & Scope Info --}}
                                <div class="mt-4 grid grid-cols-2 gap-2.5 rounded-2xl border-2 border-[#1C1B1B]/12 bg-[#FFFBF4] p-3">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-extrabold tracking-wide text-[#77716C] uppercase">Nilai Proyek</p>
                                        <p class="mt-0.5 truncate text-sm font-black text-[#1C1B1B] tabular-nums">
                                            {{ \App\Models\Project::formatRupiah($project->total_budget) }}
                                        </p>
                                        @if ($project->approved_addon_total > 0)
                                            <p class="truncate text-[10px] font-extrabold text-[#256D67] tabular-nums">
                                                +{{ \App\Models\Project::formatRupiah($project->approved_addon_total) }} add-on
                                            </p>
                                        @else
                                            <p class="text-[10px] font-semibold text-[#77716C]">Kontrak awal</p>
                                        @endif
                                    </div>

                                    <div class="min-w-0 border-l-2 border-[#1C1B1B]/10 pl-2.5">
                                        <p class="text-[10px] font-extrabold tracking-wide text-[#77716C] uppercase">Revisi &amp; Tenggat</p>
                                        <p class="mt-0.5 text-sm font-black text-[#1C1B1B] tabular-nums">
                                            {{ $project->used_revisions }}/{{ $project->max_revisions }} revisi
                                        </p>
                                        <p class="truncate text-[10px] font-semibold text-[#77716C]">
                                            {{ $project->deadline ? $project->deadline->format('d M Y') : 'Tanpa tenggat' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] font-semibold text-[#77716C] tabular-nums">
                                    <span>{{ $doneItems }}/{{ $totalItems }} selesai</span>
                                    <span>·</span>
                                    <span>{{ $project->baseline_scope_items_count }} baseline</span>
                                    @if ($project->addon_scope_items_count > 0)
                                        <span>·</span>
                                        <span>{{ $project->addon_scope_items_count }} add-on</span>
                                    @endif
                                    @if ($project->unread_client_messages_count > 0)
                                        <span class="inline-flex items-center gap-1 rounded-md border border-[#1C1B1B] bg-[#60B2AB] px-1.5 py-0.5 text-[10px] font-black text-[#1C1B1B]">
                                            {{ $project->unread_client_messages_count }} chat baru
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Card Actions --}}
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t-2 border-dashed border-[#1C1B1B]/12 pt-3.5">
                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('chat.index', ['project' => $project->id]) }}"
                                        class="neo-btn rounded-xl bg-[#FFFBF4] px-2.5 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#E5F4F2]"
                                    >
                                        Chat E2EE
                                    </a>
                                    <a
                                        href="{{ route('projects.show', $project) }}"
                                        class="neo-btn rounded-xl bg-white px-2.5 py-1.5 text-[11px] font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                    >
                                        Detail
                                    </a>
                                </div>

                                <a
                                    href="{{ route('projects.radar', $project) }}"
                                    class="neo-btn rounded-xl bg-[#1C1B1B] px-3 py-1.5 text-[11px] font-extrabold text-[#FFD56C] hover:bg-[#2F2D2D]"
                                >
                                    Scope Radar →
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Client-side empty state untuk animasi GSAP Flip 0-hasil tanpa reload Livewire --}}
            <div
                wire:ignore
                data-gsap-client-empty
                class="neo-motion-card hidden rounded-3xl px-6 py-12 text-center"
            >
                <p class="text-sm font-extrabold text-[#1C1B1B]">Tidak ada proyek pada kategori filter ini.</p>
                <button
                    type="button"
                    data-gsap-filter-reset
                    class="neo-btn mt-3 rounded-xl bg-[#FFD56C] px-3.5 py-1.5 text-xs font-black text-[#1C1B1B]"
                >
                    Tampilkan semua proyek
                </button>
            </div>
        @else
            <div data-motion-card="empty" data-motion-reveal class="neo-motion-card rounded-3xl px-6 py-12 text-center">
                @if ($projects->isEmpty())
                    <p class="text-base font-black text-[#1C1B1B]">Belum ada proyek terdaftar</p>
                    <p class="mt-1 text-xs font-medium text-[#77716C]">Mulai dengan mengaudit chat kesepakatan awal atau unggah PDF brief klien.</p>
                    <a
                        href="{{ route('projects.intake') }}"
                        class="neo-btn mt-4 inline-flex items-center gap-1.5 rounded-2xl bg-[#FF7E67] px-4 py-2.5 text-xs font-black text-[#1C1B1B]"
                    >
                        + Audit Brief Pertama
                    </a>
                @else
                    <p class="text-sm font-extrabold text-[#1C1B1B]">Tidak ada proyek pada kategori filter ini.</p>
                    <button
                        type="button"
                        data-gsap-filter-reset
                        wire:click="setFilter('all')"
                        class="neo-btn mt-3 rounded-xl bg-[#FFD56C] px-3.5 py-1.5 text-xs font-black text-[#1C1B1B]"
                    >
                        Tampilkan semua proyek
                    </button>
                @endif
            </div>
        @endif
        </div>

        {{-- Reconciled Totals Strip --}}
        <div data-motion-scroll="strip" data-motion-reveal class="neo-card-sm flex flex-col gap-2 rounded-2xl px-4 py-3 text-xs font-semibold text-[#4D4844] sm:flex-row sm:items-center sm:justify-between">
            <span data-gsap-totals-text data-gsap-totals-count class="tabular-nums">
                Menampilkan {{ $filteredProjects->count() }} dari {{ $projects->count() }} proyek
            </span>
            <div class="flex flex-wrap items-center gap-3">
                <span data-gsap-totals-text>
                    Total tampilan:
                    <strong data-gsap-totals-value class="font-black text-[#1C1B1B] tabular-nums">{{ \App\Models\Project::formatRupiah($filteredTotalValue) }}</strong>
                </span>
                <span class="text-[#1C1B1B]/25" aria-hidden="true">·</span>
                <a href="{{ route('projects.index') }}" class="font-extrabold text-[#1C1B1B] underline decoration-2 decoration-[#FFD56C] underline-offset-4 hover:decoration-[#1C1B1B]">
                    Kelola semua proyek →
                </a>
            </div>
        </div>
    </section>

    {{-- Baris Operasional Bawah: Antrean HITL & Jadwal Tenggat --}}
    <div data-motion-scroll-group="ops" data-aos="fade-up" data-aos-duration="600" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        {{-- HITL Approval Queue --}}
        <section data-motion-scroll="panel" data-motion-reveal data-motion-hover="card" class="neo-motion-card rounded-3xl p-5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span data-motion-badge class="flex h-8 w-8 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#FFD56C] text-[#1C1B1B]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-black text-[#1C1B1B]">Antrean Persetujuan HITL</h3>
                        <p class="text-[11px] font-medium text-[#77716C]">Aksi agen terkunci menunggu persetujuan Anda.</p>
                    </div>
                </div>
                <a href="{{ route('approvals.index') }}" class="text-xs font-extrabold text-[#1C1B1B] hover:underline">
                    Semua →
                </a>
            </div>

            <div class="mt-4 space-y-2.5">
                @forelse ($pendingActions as $action)
                    <a
                        href="{{ route('approvals.index', ['open' => $action->id]) }}"
                        data-motion-hover="row"
                        class="flex items-center justify-between gap-3 rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] px-3.5 py-2.5 transition-colors hover:bg-[#FFF5D6]"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-xs font-extrabold text-[#1C1B1B]">{{ $action->project?->title ?? 'Proyek' }}</p>
                            <p class="mt-0.5 text-[11px] font-medium text-[#77716C]">
                                {{ $action->project?->client_name }} · {{ $action->created_at?->diffForHumans() }}
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-xs font-black text-[#1C1B1B] tabular-nums">
                                {{ \App\Models\Project::formatRupiah((int) $action->final_addon_fee) }}
                            </p>
                            <span class="mt-0.5 inline-block rounded-md border border-[#1C1B1B] bg-[#FF7E67] px-1.5 py-0.5 text-[10px] font-black text-[#1C1B1B]">
                                Tinjau
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="flex items-center justify-between gap-3 rounded-2xl border-2 border-dashed border-[#1C1B1B]/15 bg-[#FFFBF4] px-4 py-3 text-xs">
                        <span class="font-medium text-[#77716C]">Tidak ada invoice menunggu persetujuan.</span>
                        <a href="{{ route('approvals.index') }}" class="shrink-0 font-extrabold text-[#1C1B1B] hover:underline">
                            Lihat riwayat
                        </a>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Active Project Deadlines --}}
        <section data-motion-scroll="panel" data-motion-reveal data-motion-hover="card" class="neo-motion-card rounded-3xl p-5">
            <div class="flex items-center gap-2.5">
                <span data-motion-badge class="flex h-8 w-8 items-center justify-center rounded-xl border-2 border-[#1C1B1B] bg-[#E5F4F2] text-[#1C1B1B]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-black text-[#1C1B1B]">Jadwal Tenggat Aktif</h3>
                    <p class="text-[11px] font-medium text-[#77716C]">Urutan prioritas proyek aktif berdasarkan deadline.</p>
                </div>
            </div>

            <div class="mt-4 space-y-2.5">
                @forelse ($upcomingDeadlines as $proj)
                    @php
                        $daysLeft = (int) now()->startOfDay()->diffInDays($proj->deadline->startOfDay(), false);
                        $badgeStyle = match (true) {
                            $daysLeft < 0 => 'bg-[#FF7E67] text-[#1C1B1B]',
                            $daysLeft <= 3 => 'bg-[#FFD56C] text-[#1C1B1B]',
                            default => 'bg-[#E5F4F2] text-[#1C1B1B]',
                        };
                        $daysLabel = match (true) {
                            $daysLeft < 0 => 'Lewat '.abs($daysLeft).' hari',
                            $daysLeft === 0 => 'Hari ini',
                            default => $daysLeft.' hari lagi',
                        };
                    @endphp
                    <a
                        href="{{ route('projects.show', $proj) }}"
                        data-motion-hover="row"
                        class="flex items-center justify-between gap-3 rounded-2xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] px-3.5 py-2.5 transition-colors hover:border-[#1C1B1B] hover:bg-white"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-xs font-extrabold text-[#1C1B1B]">{{ $proj->title }}</p>
                            <p class="mt-0.5 text-[11px] font-medium text-[#77716C]">{{ $proj->deadline->format('d M Y') }} · {{ $proj->client_name }}</p>
                        </div>
                        <span class="shrink-0 rounded-lg border-2 border-[#1C1B1B] px-2 py-0.5 text-[10px] font-black tabular-nums {{ $badgeStyle }}">
                            {{ $daysLabel }}
                        </span>
                    </a>
                @empty
                    <div class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/15 bg-[#FFFBF4] px-4 py-3 text-xs font-medium text-[#77716C]">
                        Belum ada proyek aktif dengan deadline tercatat.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
    </div>
</div>
