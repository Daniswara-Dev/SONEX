<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-zinc-500 transition hover:text-zinc-950">← Kembali ke daftar proyek</a>
            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                <h2 class="truncate text-2xl font-bold tracking-tight text-zinc-950">{{ $project->title }}</h2>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $project->risk_level->badgeClasses() }}">
                    {{ $project->risk_level->label() }} ({{ $project->risk_score }})
                </span>
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium {{ $project->status->badgeClasses() }}">
                    {{ $project->status->label() }}
                </span>
            </div>
            <p class="mt-1 text-sm text-zinc-500">
                Klien: <span class="font-medium text-zinc-700">{{ $project->client_name }}</span>
                · {{ $project->client_email }}
                @if ($project->deadline)
                    · Tenggat {{ $project->deadline->format('d M Y') }}
                @endif
            </p>
        </div>
        <div class="rounded-2xl border border-zinc-200/80 bg-white px-5 py-3 text-right shadow-2xs">
            <p class="text-[11px] font-medium text-zinc-500">Total nilai proyek</p>
            <p class="text-xl font-bold text-zinc-950 tabular-nums">{{ \App\Models\Project::formatRupiah($project->total_budget) }}</p>
            @if ($project->approved_addon_total > 0)
                <p class="text-[11px] font-medium text-emerald-700 tabular-nums">+{{ \App\Models\Project::formatRupiah($project->approved_addon_total) }} add-on</p>
            @endif
        </div>
    </div>

    <x-toast />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Edit Data Proyek --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <div class="border-b border-zinc-100 pb-3">
                    <h3 class="text-sm font-semibold text-zinc-950">Data Proyek</h3>
                    <p class="mt-0.5 text-xs text-zinc-500">Perubahan di sini langsung memperbarui baseline proyek.</p>
                </div>

                <form wire:submit="saveProject" class="mt-4 space-y-4">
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
                            <label for="deadline" class="block text-sm font-medium text-zinc-700">Deadline</label>
                            <input id="deadline" type="date" wire:model="deadline" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none">
                            @error('deadline') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="status" class="block text-sm font-medium text-zinc-700">Status proyek</label>
                            <select id="status" wire:model="status" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none">
                                @foreach ($statuses as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="max-revisions" class="block text-sm font-medium text-zinc-700">Batas revisi</label>
                            <input id="max-revisions" type="number" min="0" max="99" wire:model="maxRevisions" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none">
                            @error('maxRevisions') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="risk-score" class="block text-sm font-medium text-zinc-700">Skor risiko (0–100)</label>
                            <input id="risk-score" type="number" min="0" max="100" wire:model="riskScore" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none">
                            @error('riskScore') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="audit-summary" class="block text-sm font-medium text-zinc-700">Ringkasan audit</label>
                            <textarea id="audit-summary" rows="3" wire:model="auditSummary" class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm leading-relaxed text-zinc-950 focus:border-zinc-950 focus:outline-none"></textarea>
                            @error('auditSummary') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-zinc-100 pt-4">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveProject" class="inline-flex items-center gap-2 rounded-xl bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800 disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveProject">Simpan Perubahan</span>
                            <span wire:loading wire:target="saveProject">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- Baseline Scope Items --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white shadow-2xs">
                <div class="flex items-center justify-between border-b border-zinc-200/80 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-semibold text-zinc-950">Baseline Deliverables ({{ $project->baselineScopeItems->count() }})</h3>
                        <p class="text-xs text-zinc-500">Acuan pembanding Scope Creep Radar di Fase 3.</p>
                    </div>
                </div>

                <div class="space-y-3 border-b border-zinc-100 bg-zinc-50/60 p-4">
                    @error('scopeDelete')
                        <p class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <input type="text" wire:model="scopeForm.title" placeholder="Judul scope item, contoh: Desain halaman About" class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none">
                            @error('scopeForm.title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <input type="text" wire:model="scopeForm.description" placeholder="Deskripsi singkat (opsional)" class="block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs text-zinc-700 focus:border-zinc-950 focus:outline-none">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        @if (! empty($scopeForm['id']))
                            <button type="button" wire:click="cancelScopeEdit" class="rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-100">
                                Batal
                            </button>
                        @endif
                        <button type="button" wire:click="saveScopeItem" wire:loading.attr="disabled" wire:target="saveScopeItem" class="rounded-lg bg-zinc-950 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-60">
                            {{ ! empty($scopeForm['id']) ? 'Update Scope Item' : '+ Tambah Scope Item' }}
                        </button>
                    </div>
                </div>

                <div class="divide-y divide-zinc-100">
                    @forelse ($project->baselineScopeItems as $item)
                        @php
                            $isCompleted = $item->status === \App\Enums\ScopeItemStatus::COMPLETED;
                        @endphp
                        <div class="flex items-start justify-between gap-4 px-5 py-3.5">
                            <div class="flex min-w-0 items-start gap-3">
                                <button
                                    type="button"
                                    wire:click="toggleScopeItemStatus({{ $item->id }})"
                                    class="mt-0.5 flex h-4.5 w-4.5 shrink-0 items-center justify-center rounded border transition {{ $isCompleted ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-zinc-300 bg-white hover:border-zinc-950' }}"
                                    title="Tandai deliverable selesai untuk Portal Klien"
                                >
                                    @if ($isCompleted)
                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    @endif
                                </button>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium {{ $isCompleted ? 'line-through text-zinc-400' : 'text-zinc-950' }}">{{ $item->title }}</p>
                                    @if ($item->description)
                                        <p class="mt-0.5 text-xs leading-relaxed text-zinc-500">{{ $item->description }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <button type="button" wire:click="startEditScopeItem({{ $item->id }})" class="rounded-lg border border-zinc-200 px-2.5 py-1 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-50 hover:text-zinc-950">
                                    Edit
                                </button>
                                <button type="button" wire:click="deleteScopeItem({{ $item->id }})" wire:confirm="Hapus scope item ini dari baseline?" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-zinc-500">Belum ada baseline scope item. Tambahkan minimal satu agar radar scope creep bisa bekerja.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            {{-- Ruang Chat E2EE & Portal Klien --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs" x-data="{ copied: false }">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-zinc-950">Chat E2EE & Portal Klien</h3>
                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                        AES-256-GCM
                    </span>
                </div>
                <p class="mt-1 text-xs leading-relaxed text-zinc-500">
                    Ruang chat terenkripsi 2-arah dengan verifikasi 1x OTP ke <span class="font-medium text-zinc-700">{{ $project->client_email }}</span>.
                </p>

                <div class="mt-3 flex flex-col gap-2">
                    <a
                        href="{{ route('chat.index', ['project' => $project->id]) }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-zinc-950 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-zinc-800"
                    >
                        <span>Buka Ruang Chat &amp; Solve →</span>
                    </a>

                    @if ($project->chat_room_token)
                        @php
                            $clientPortalUrl = route('client.portal', ['token' => $project->chat_room_token]);
                        @endphp
                        <button
                            type="button"
                            @click="navigator.clipboard.writeText(@js($clientPortalUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2 text-xs font-semibold text-zinc-800 transition hover:border-zinc-950 hover:bg-white"
                        >
                            <span x-text="copied ? '✓ Link Portal Tersalin!' : 'Salin Link Portal Klien'"></span>
                        </button>
                    @endif
                </div>
            </section>

            {{-- Revision Counter --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <h3 class="text-sm font-semibold text-zinc-950">Kontrol Revisi</h3>
                <p class="mt-1 text-xs text-zinc-500">Catat pemakaian revisi klien agar tidak melewati kesepakatan.</p>
                <div class="mt-4 flex items-center justify-between rounded-xl border border-zinc-200 bg-zinc-50/70 px-4 py-3">
                    <button type="button" wire:click="adjustRevisions(-1)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-lg font-bold text-zinc-700 transition hover:bg-zinc-100" aria-label="Kurangi revisi">−</button>
                    <div class="text-center">
                        <p class="text-2xl font-bold text-zinc-950 tabular-nums">{{ $project->used_revisions }}<span class="text-sm font-medium text-zinc-400">/{{ $project->max_revisions }}</span></p>
                        <p class="text-[11px] font-medium text-zinc-500">Revisi terpakai</p>
                    </div>
                    <button type="button" wire:click="adjustRevisions(1)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-lg font-bold text-zinc-700 transition hover:bg-zinc-100" aria-label="Tambah revisi">+</button>
                </div>
            </section>

            {{-- Red Flags --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <h3 class="text-sm font-semibold text-zinc-950">Red Flags ({{ count($project->red_flags ?? []) }})</h3>
                <div class="mt-3 space-y-3">
                    @forelse ($project->red_flags ?? [] as $flag)
                        @php
                            $severity = $flag['severity'] ?? 'medium';
                            $badge = match ($severity) {
                                'high' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                                'low' => 'bg-zinc-100 text-zinc-600 ring-zinc-500/20',
                                default => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                            };
                        @endphp
                        <div class="rounded-xl border border-zinc-200 bg-zinc-50/50 p-3">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-zinc-900">{{ $flag['title'] ?? 'Red flag' }}</p>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase ring-1 ring-inset {{ $badge }}">{{ $severity }}</span>
                            </div>
                            @if (! empty($flag['explanation']))
                                <p class="mt-1.5 text-[11px] leading-relaxed text-zinc-600">{{ $flag['explanation'] }}</p>
                            @endif
                            @if (! empty($flag['recommendation']))
                                <p class="mt-1.5 text-[11px] leading-relaxed text-emerald-800"><span class="font-semibold">Saran:</span> {{ $flag['recommendation'] }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-zinc-200 px-3 py-6 text-center text-xs text-zinc-500">Tidak ada red flag tercatat.</p>
                    @endforelse
                </div>
            </section>

            {{-- Add-ons & Scope Creep Radar --}}
            <section class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-zinc-950">Add-On Disetujui ({{ $project->addonScopeItems->count() }})</h3>
                    <a
                        href="{{ route('projects.radar', $project) }}"
                        class="inline-flex items-center gap-1 rounded-lg bg-zinc-950 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-zinc-800"
                    >
                        <span>Scope Radar →</span>
                    </a>
                </div>
                <div class="mt-3 space-y-2.5">
                    @forelse ($project->addonScopeItems as $addon)
                        <div class="rounded-xl border border-emerald-200/70 bg-emerald-50/40 px-3 py-2.5">
                            <p class="text-xs font-medium text-emerald-950">{{ $addon->title }}</p>
                            <p class="mt-0.5 text-[11px] font-semibold text-emerald-700 tabular-nums">{{ \App\Models\Project::formatRupiah((int) $addon->addon_fee) }}</p>
                        </div>
                    @empty
                        <p class="rounded-xl border border-dashed border-zinc-200 px-3 py-5 text-center text-xs text-zinc-500">
                            Belum ada add-on disetujui. Gunakan <a href="{{ route('projects.radar', $project) }}" class="font-semibold text-zinc-900 underline">Scope Creep Radar</a> untuk menganalisis permintaan baru klien.
                        </p>
                    @endforelse
                </div>
            </section>

            {{-- Hapus Proyek & Brief --}}
            <section class="rounded-2xl border border-rose-200/80 bg-rose-50/30 p-5 shadow-2xs">
                <h3 class="text-sm font-semibold text-rose-950">Hapus Proyek &amp; Brief</h3>
                <p class="mt-1 text-xs leading-relaxed text-rose-800/90">
                    Menghapus proyek ini bersifat permanen dan ikut menghapus file brief PDF, baseline, chat E2EE klien, riwayat agen, serta invoice PDF terkait.
                </p>
                <button
                    type="button"
                    wire:click="deleteProject"
                    wire:confirm="Hapus proyek dan brief ini secara permanen beserta seluruh baseline, chat klien, riwayat agen, dan invoice terkait? Tindakan ini tidak dapat dibatalkan."
                    wire:loading.attr="disabled"
                    wire:target="deleteProject"
                    class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-rose-700 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="deleteProject">Hapus Proyek &amp; Brief</span>
                    <span wire:loading wire:target="deleteProject">Menghapus...</span>
                </button>
            </section>
        </aside>
    </div>
</div>
