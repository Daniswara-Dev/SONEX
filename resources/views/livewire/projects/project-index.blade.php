<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Manajemen Proyek</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Proyek & Baseline Kesepakatan</h2>
            <p class="mt-1 text-sm text-zinc-500">
                Semua proyek beserta skor risiko kontrak dan baseline scope yang menjadi acuan Scope Creep Radar.
            </p>
        </div>
        <a
            href="{{ route('projects.intake') }}"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-zinc-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Audit Brief Baru
        </a>
    </div>

    <x-toast />

    <div class="rounded-2xl border border-zinc-200/80 bg-white p-4 shadow-2xs">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label for="search" class="block text-xs font-medium text-zinc-600">Cari proyek / klien</label>
                <input
                    id="search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Contoh: Landing Page, Kopi Nusantara..."
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none"
                >
            </div>

            <div>
                <label for="status" class="block text-xs font-medium text-zinc-600">Status proyek</label>
                <select
                    id="status"
                    wire:model.live="status"
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none"
                >
                    <option value="">Semua status</option>
                    @foreach ($statuses as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="risk-level" class="block text-xs font-medium text-zinc-600">Tingkat risiko</label>
                <div class="mt-1.5 flex gap-2">
                    <select
                        id="risk-level"
                        wire:model.live="riskLevel"
                        class="block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none"
                    >
                        <option value="">Semua risiko</option>
                        @foreach ($riskLevels as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="shrink-0 rounded-xl border border-zinc-200 bg-white px-3 py-2 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-50 hover:text-zinc-950"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div
        class="overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-2xs transition-opacity duration-150"
        wire:loading.class="opacity-50"
        wire:target="search,status,riskLevel,resetFilters"
    >
        <div class="flex items-center justify-between border-b border-zinc-200/80 px-5 py-4">
            <h3 class="text-sm font-semibold text-zinc-950">Daftar Proyek</h3>
            <span class="flex items-center gap-2 text-xs text-zinc-500">
                <svg wire:loading wire:target="search,status,riskLevel,resetFilters" class="h-3.5 w-3.5 animate-spin text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" d="M21 12a9 9 0 11-6.219-8.56" />
                </svg>
                <span wire:loading.remove wire:target="search,status,riskLevel,resetFilters">{{ $projects->count() }} proyek</span>
                <span wire:loading wire:target="search,status,riskLevel,resetFilters">Memuat…</span>
            </span>
        </div>

        <div class="divide-y divide-zinc-100">
            @forelse ($projects as $project)
                <div
                    wire:key="project-row-{{ $project->id }}"
                    class="flex flex-col gap-4 px-5 py-4 transition hover:bg-zinc-50/70 sm:flex-row sm:items-center sm:justify-between"
                >
                    <a
                        href="{{ route('projects.show', $project) }}"
                        class="min-w-0 flex-1 space-y-1.5"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <h4 class="truncate text-sm font-semibold text-zinc-950">{{ $project->title }}</h4>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $project->risk_level->badgeClasses() }}">
                                {{ $project->risk_level->label() }} ({{ $project->risk_score }})
                            </span>
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium {{ $project->status->badgeClasses() }}">
                                {{ $project->status->label() }}
                            </span>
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
                    </a>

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
                        <div class="flex items-center gap-2">
                            <a
                                href="{{ route('projects.show', $project) }}"
                                class="rounded-lg border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-zinc-700 transition hover:border-zinc-300 hover:bg-zinc-50"
                            >
                                Detail →
                            </a>
                            <button
                                type="button"
                                wire:click="deleteProject({{ $project->id }})"
                                wire:confirm="Hapus proyek dan brief ini secara permanen beserta seluruh baseline, chat klien, riwayat agen, dan invoice terkait? Tindakan ini tidak dapat dibatalkan."
                                wire:loading.attr="disabled"
                                wire:target="deleteProject({{ $project->id }})"
                                class="rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50 disabled:opacity-60"
                            >
                                <span wire:loading.remove wire:target="deleteProject({{ $project->id }})">Hapus</span>
                                <span wire:loading wire:target="deleteProject({{ $project->id }})">Menghapus…</span>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-14 text-center">
                    <p class="text-sm font-semibold text-zinc-900">Tidak ada proyek yang cocok</p>
                    <p class="mt-1 text-xs text-zinc-500">
                        Ubah filter pencarian, atau audit brief baru untuk menambah proyek.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
</div>
