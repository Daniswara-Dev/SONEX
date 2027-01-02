<div data-sonex-projects="index" class="sonex-space-bg relative isolate mx-auto max-w-7xl rounded-3xl px-2 py-2 sm:px-4 sm:py-3">
    {{-- Fallback dekorasi statis (otomatis disembunyikan saat Three.js 3D WebGL aktif) --}}
    <div data-sonex-bg-fallback aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 hidden overflow-hidden rounded-3xl sm:block">
        <div class="sonex-space-item sonex-float opacity-75" style="top: 6px; right: 240px;">
            <span class="sonex-space-star text-[24px]">✦</span>
        </div>
        <div class="sonex-space-item sonex-float-slow opacity-55 lg:opacity-70" style="bottom: 10px; right: 24px;">
            <div class="sonex-space-record scale-75"></div>
        </div>
    </div>

    <div class="relative z-10 space-y-6">
        <div class="neo-hero-panel flex flex-col gap-3.5 rounded-3xl p-4 sm:flex-row sm:items-end sm:justify-between sm:p-5">
            <div class="min-w-0">
                <span data-projects-hero-pill data-projects-reveal class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-[#FFF5D6] px-2.5 py-0.5 text-[10px] font-black tracking-wider text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
                    Manajemen Proyek
                </span>
                <h2 data-gsap-heading data-projects-reveal class="mt-2.5 text-2xl font-black tracking-tight text-[#1C1B1B] sm:text-3xl">
                    Proyek &amp; Baseline Kesepakatan
                </h2>
                <p data-gsap-hero-item data-projects-reveal class="mt-1.5 text-sm font-medium leading-relaxed text-[#5C5550]">
                    Semua proyek beserta skor risiko kontrak dan baseline scope yang menjadi acuan Scope Creep Radar.
                </p>
            </div>
            <div data-projects-hero-cta data-projects-reveal class="shrink-0">
                <a
                    href="{{ route('projects.intake') }}"
                    class="neo-btn inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-[#FF7E67] px-4 py-2.5 text-sm font-black text-[#1C1B1B] sm:w-auto"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Audit Brief Baru</span>
                </a>
            </div>
        </div>

        <x-toast />

        {{-- Filter Card --}}
        <div data-projects-panel="filter" data-projects-reveal class="neo-card rounded-3xl p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <label for="search" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Cari proyek / klien</label>
                    <input
                        id="search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Contoh: Landing Page, Kopi Nusantara..."
                        class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-medium"
                    >
                </div>

                <div>
                    <label for="status" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Status proyek</label>
                    <select
                        id="status"
                        wire:key="projects-filter-status"
                        wire:model.live="status"
                        class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold"
                    >
                        <option value="" @selected($status === '')>Semua status</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option->value }}" @selected($status === $option->value)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="risk-level" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Tingkat risiko</label>
                    <div class="mt-1.5 flex gap-2">
                        <select
                            id="risk-level"
                            wire:key="projects-filter-risk"
                            wire:model.live="riskLevel"
                            class="neo-input block w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold"
                        >
                            <option value="" @selected($riskLevel === '')>Semua risiko</option>
                            @foreach ($riskLevels as $option)
                                <option value="{{ $option->value }}" @selected($riskLevel === $option->value)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="neo-btn shrink-0 rounded-xl bg-[#FFFBF4] px-3.5 py-2 text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                        >
                            Reset
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- List Card --}}
        <div
            data-projects-panel="list"
            data-projects-list-card
            data-projects-reveal
            class="neo-card overflow-hidden rounded-3xl"
        >
            <div class="flex items-center justify-between border-b-2 border-[#1C1B1B] bg-[#FFF5D6] px-5 py-3.5">
                <h3 class="text-sm font-black text-[#1C1B1B]">Daftar Proyek</h3>
                <span data-projects-count-pill class="flex items-center gap-2 rounded-lg border-2 border-[#1C1B1B] bg-white px-2.5 py-1 text-xs font-black text-[#1C1B1B] tabular-nums shadow-[2px_2px_0_#1C1B1B]">
                    <svg wire:loading wire:target="search,status,riskLevel,resetFilters" class="h-3.5 w-3.5 animate-spin text-[#1C1B1B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                    </svg>
                    <span wire:loading.remove wire:target="search,status,riskLevel,resetFilters">{{ $projects->count() }} proyek</span>
                    <span wire:loading wire:target="search,status,riskLevel,resetFilters">Memuat…</span>
                </span>
            </div>

            <div
                data-projects-rows-container
                class="divide-y-2 divide-[#1C1B1B]/10 transition-opacity duration-150"
                wire:loading.class.delay.shortest="opacity-60"
                wire:target="search,status,riskLevel,resetFilters"
            >
                @forelse ($projects as $project)
                    @php
                        $riskNeoBadge = match ($project->risk_level) {
                            \App\Enums\RiskLevel::HIGH_RISK => 'bg-[#FF7E67] text-[#1C1B1B]',
                            \App\Enums\RiskLevel::WARNING => 'bg-[#FFD56C] text-[#1C1B1B]',
                            default => 'bg-[#60B2AB] text-[#1C1B1B]',
                        };
                        $statusNeoBadge = match ($project->status) {
                            \App\Enums\ProjectStatus::ACTIVE => 'bg-[#E5F4F2] text-[#1C1B1B]',
                            \App\Enums\ProjectStatus::COMPLETED => 'bg-[#FFF5D6] text-[#1C1B1B]',
                            \App\Enums\ProjectStatus::ARCHIVED => 'bg-[#EFEAE0] text-[#4D4844]',
                            default => 'bg-white text-[#4D4844]',
                        };
                    @endphp
                    <div
                        wire:key="project-row-{{ $project->id }}"
                        data-project-id="{{ $project->id }}"
                        data-flip-id="project-row-{{ $project->id }}"
                        data-projects-row
                        class="flex flex-col gap-4 px-5 py-4 transition-colors duration-200 hover:bg-[#FFFBF4] sm:flex-row sm:items-center sm:justify-between"
                    >
                        <a
                            href="{{ route('projects.show', $project) }}"
                            data-projects-row-main
                            class="min-w-0 flex-1 space-y-1.5"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="truncate text-sm font-black tracking-tight text-[#1C1B1B]">{{ $project->title }}</h4>
                                <span data-projects-row-badge class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2 py-0.5 text-[10px] font-black tabular-nums {{ $riskNeoBadge }}">
                                    {{ $project->risk_level->label() }} ({{ $project->risk_score }})
                                </span>
                                <span data-projects-row-badge class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2 py-0.5 text-[10px] font-extrabold {{ $statusNeoBadge }}">
                                    {{ $project->status->label() }}
                                </span>
                            </div>

                            <p class="text-xs font-medium text-[#77716C] tabular-nums">
                                Klien: <span class="font-bold text-[#1C1B1B]">{{ $project->client_name }}</span>
                                · {{ $project->baseline_scope_items_count }} baseline
                                @if ($project->addon_scope_items_count > 0)
                                    · {{ $project->addon_scope_items_count }} add-on
                                @endif
                                · Revisi {{ $project->used_revisions }}/{{ $project->max_revisions }}
                                @if ($project->deadline)
                                    · Tenggat {{ $project->deadline->format('d M Y') }}
                                @endif
                            </p>
                        </a>

                        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 sm:justify-end">
                            <div class="text-left sm:text-right">
                                <p class="text-sm font-black text-[#1C1B1B] tabular-nums">
                                    {{ \App\Models\Project::formatRupiah($project->total_budget) }}
                                </p>
                                @if ($project->approved_addon_total > 0)
                                    <p class="text-[11px] font-extrabold text-[#256D67] tabular-nums">
                                        +{{ \App\Models\Project::formatRupiah($project->approved_addon_total) }} add-on
                                    </p>
                                @else
                                    <p class="text-[11px] font-medium text-[#77716C]">Belum ada add-on</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a
                                    href="{{ route('projects.radar', $project) }}"
                                    data-projects-row-action
                                    class="neo-btn rounded-xl bg-[#1C1B1B] px-3 py-1.5 text-xs font-black text-[#FFD56C] hover:bg-[#2F2D2D]"
                                >
                                    Scope Radar →
                                </a>
                                <a
                                    href="{{ route('projects.show', $project) }}"
                                    data-projects-row-action
                                    class="neo-btn rounded-xl bg-white px-3 py-1.5 text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                                >
                                    Detail
                                </a>
                                <button
                                    type="button"
                                    wire:click="deleteProject({{ $project->id }})"
                                    wire:confirm="Hapus proyek dan brief ini secara permanen beserta seluruh baseline, chat klien, riwayat agen, dan invoice terkait? Tindakan ini tidak dapat dibatalkan."
                                    wire:loading.attr="disabled"
                                    wire:target="deleteProject({{ $project->id }})"
                                    class="neo-btn rounded-xl bg-[#FFE8E3] px-3 py-1.5 text-xs font-extrabold text-[#C93A2B] hover:bg-[#FF7E67] hover:text-[#1C1B1B] disabled:opacity-60"
                                >
                                    <span wire:loading.remove wire:target="deleteProject({{ $project->id }})">Hapus</span>
                                    <span wire:loading wire:target="deleteProject({{ $project->id }})">Menghapus…</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div data-projects-empty class="px-5 py-14 text-center">
                        <p class="text-sm font-black text-[#1C1B1B]">Tidak ada proyek yang cocok</p>
                        <p class="mt-1 text-xs font-medium text-[#77716C]">
                            Ubah filter pencarian, atau audit brief baru untuk menambah proyek.
                        </p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
