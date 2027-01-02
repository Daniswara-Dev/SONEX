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

<div data-sonex-projects="show" class="mx-auto max-w-7xl space-y-6">
    <div class="neo-hero-panel flex flex-col gap-4 rounded-3xl p-4 sm:flex-row sm:items-end sm:justify-between sm:p-5">
        <div class="min-w-0">
            <a data-gsap-hero-item data-projects-reveal href="{{ route('projects.index') }}" class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#4D4844] transition-colors hover:text-[#1C1B1B] hover:underline decoration-2 decoration-[#FFD56C] underline-offset-4">
                ← Kembali ke daftar proyek
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <h2 data-gsap-heading data-projects-reveal class="truncate text-2xl font-black tracking-tight text-[#1C1B1B] sm:text-3xl">{{ $project->title }}</h2>
                <span data-gsap-hero-item data-projects-reveal class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2.5 py-0.5 text-[11px] font-black tabular-nums {{ $riskNeoBadge }}">
                    {{ $project->risk_level->label() }} ({{ $project->risk_score }})
                </span>
                <span data-gsap-hero-item data-projects-reveal class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] px-2.5 py-0.5 text-[11px] font-extrabold {{ $statusNeoBadge }}">
                    {{ $project->status->label() }}
                </span>
            </div>
            <p data-gsap-hero-item data-projects-reveal class="mt-1.5 text-sm font-medium text-[#5C5550]">
                Klien: <span class="font-extrabold text-[#1C1B1B]">{{ $project->client_name }}</span>
                · {{ $project->client_email }}
                @if ($project->deadline)
                    · Tenggat <span class="font-bold text-[#1C1B1B]">{{ $project->deadline->format('d M Y') }}</span>
                @endif
            </p>
        </div>

        <div data-projects-hero-cta data-projects-reveal class="neo-card-sm shrink-0 rounded-2xl bg-[#FFF5D6] px-5 py-3 text-left sm:text-right">
            <p class="text-[10px] font-black tracking-wider text-[#4D4844] uppercase">Total nilai proyek</p>
            <p class="mt-0.5 text-xl font-black text-[#1C1B1B] tabular-nums">{{ \App\Models\Project::formatRupiah($project->total_budget) }}</p>
            @if ($project->approved_addon_total > 0)
                <p class="text-[11px] font-extrabold text-[#256D67] tabular-nums">+{{ \App\Models\Project::formatRupiah($project->approved_addon_total) }} add-on</p>
            @endif
        </div>
    </div>

    <x-toast />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Edit Data Proyek --}}
            <section data-projects-panel="details" data-projects-reveal class="neo-card rounded-3xl p-5 sm:p-6">
                <div class="border-b-2 border-[#1C1B1B]/12 pb-3.5">
                    <h3 class="text-sm font-black text-[#1C1B1B]">Data Proyek</h3>
                    <p class="mt-0.5 text-xs font-medium text-[#77716C]">Perubahan di sini langsung memperbarui baseline proyek.</p>
                </div>

                <form wire:submit="saveProject" class="mt-4 space-y-4">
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
                            <label for="deadline" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Deadline</label>
                            <input id="deadline" type="date" wire:model="deadline" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold">
                            @error('deadline') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="status" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Status proyek</label>
                            <select id="status" wire:model="status" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold">
                                @foreach ($statuses as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="max-revisions" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Batas revisi</label>
                            <input id="max-revisions" type="number" min="0" max="99" wire:model="maxRevisions" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-bold tabular-nums">
                            @error('maxRevisions') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="risk-score" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Skor risiko (0–100)</label>
                            <input id="risk-score" type="number" min="0" max="100" wire:model="riskScore" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-black tabular-nums">
                            @error('riskScore') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="audit-summary" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Ringkasan audit</label>
                            <textarea id="audit-summary" rows="3" wire:model="auditSummary" class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm leading-relaxed"></textarea>
                            @error('auditSummary') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end border-t-2 border-dashed border-[#1C1B1B]/12 pt-4">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveProject" class="neo-btn inline-flex items-center gap-2 rounded-2xl bg-[#FF7E67] px-5 py-2.5 text-sm font-black text-[#1C1B1B] disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveProject">Simpan Perubahan</span>
                            <span wire:loading wire:target="saveProject">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- Baseline Scope Items --}}
            <section data-projects-panel="baseline" data-projects-reveal class="neo-card overflow-hidden rounded-3xl">
                <div class="flex items-center justify-between border-b-2 border-[#1C1B1B] bg-[#E5F4F2] px-5 py-4">
                    <div>
                        <h3 class="text-sm font-black text-[#1C1B1B]">Baseline Deliverables ({{ $project->baselineScopeItems->count() }})</h3>
                        <p class="text-xs font-medium text-[#4D4844]">Acuan pembanding Scope Creep Radar di Fase 3.</p>
                    </div>
                </div>

                <div class="space-y-3 border-b-2 border-[#1C1B1B]/12 bg-[#FFFBF4] p-4">
                    @error('scopeDelete')
                        <p class="rounded-xl border-2 border-[#1C1B1B] bg-[#FFE8E3] px-3 py-2 text-xs font-bold text-[#C93A2B]">{{ $message }}</p>
                    @enderror
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <input type="text" wire:model="scopeForm.title" placeholder="Judul scope item, contoh: Desain halaman About" class="neo-input-sm block w-full rounded-xl px-3.5 py-2 text-sm font-semibold">
                            @error('scopeForm.title') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <input type="text" wire:model="scopeForm.description" placeholder="Deskripsi singkat (opsional)" class="neo-input-sm block w-full rounded-xl px-3.5 py-2 text-xs font-medium">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        @if (! empty($scopeForm['id']))
                            <button type="button" wire:click="cancelScopeEdit" class="neo-btn rounded-xl bg-white px-3 py-1.5 text-xs font-extrabold text-[#4D4844]">
                                Batal
                            </button>
                        @endif
                        <button type="button" wire:click="saveScopeItem" wire:loading.attr="disabled" wire:target="saveScopeItem" class="neo-btn rounded-xl bg-[#1C1B1B] px-3.5 py-1.5 text-xs font-black text-[#FFD56C] disabled:opacity-60">
                            {{ ! empty($scopeForm['id']) ? 'Update Scope Item' : '+ Tambah Scope Item' }}
                        </button>
                    </div>
                </div>

                <div class="divide-y-2 divide-[#1C1B1B]/10">
                    @forelse ($project->baselineScopeItems as $item)
                        @php
                            $isCompleted = $item->status === \App\Enums\ScopeItemStatus::COMPLETED;
                        @endphp
                        <div class="flex items-start justify-between gap-4 px-5 py-3.5 transition-colors hover:bg-[#FFFBF4]">
                            <div class="flex min-w-0 items-start gap-3">
                                <button
                                    type="button"
                                    wire:click="toggleScopeItemStatus({{ $item->id }})"
                                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border-2 border-[#1C1B1B] transition {{ $isCompleted ? 'bg-[#60B2AB] text-[#1C1B1B]' : 'bg-white hover:bg-[#FFF5D6]' }}"
                                    title="Tandai deliverable selesai untuk Portal Klien"
                                >
                                    @if ($isCompleted)
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    @endif
                                </button>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold {{ $isCompleted ? 'line-through text-[#77716C]' : 'text-[#1C1B1B]' }}">{{ $item->title }}</p>
                                    @if ($item->description)
                                        <p class="mt-0.5 text-xs font-medium leading-relaxed text-[#77716C]">{{ $item->description }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-1.5">
                                <button type="button" wire:click="startEditScopeItem({{ $item->id }})" class="neo-btn rounded-lg bg-white px-2.5 py-1 text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]">
                                    Edit
                                </button>
                                <button type="button" wire:click="deleteScopeItem({{ $item->id }})" wire:confirm="Hapus scope item ini dari baseline?" class="neo-btn rounded-lg bg-[#FFE8E3] px-2.5 py-1 text-xs font-extrabold text-[#C93A2B] hover:bg-[#FF7E67] hover:text-[#1C1B1B]">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs font-semibold text-[#77716C]">Belum ada baseline scope item. Tambahkan minimal satu agar radar scope creep bisa bekerja.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            {{-- Ruang Chat E2EE & Portal Klien --}}
            <section data-projects-panel="portal" data-projects-reveal data-projects-hover="card" class="neo-motion-card rounded-3xl p-5" x-data="{ copied: false }">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-black text-[#1C1B1B]">Chat E2EE &amp; Portal Klien</h3>
                    <span class="rounded-lg border-2 border-[#1C1B1B] bg-[#60B2AB] px-2 py-0.5 font-mono text-[10px] font-black text-[#1C1B1B]">
                        AES-256-GCM
                    </span>
                </div>
                <p class="mt-1.5 text-xs font-medium leading-relaxed text-[#77716C]">
                    Ruang chat terenkripsi 2-arah dengan verifikasi 1x OTP ke <span class="font-bold text-[#1C1B1B]">{{ $project->client_email }}</span>.
                </p>

                <div class="mt-3.5 flex flex-col gap-2.5">
                    <a
                        href="{{ route('chat.index', ['project' => $project->id]) }}"
                        class="neo-btn inline-flex items-center justify-center gap-2 rounded-2xl bg-[#1C1B1B] px-4 py-2.5 text-xs font-black text-[#FFD56C]"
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
                            class="neo-btn inline-flex items-center justify-center gap-1.5 rounded-2xl bg-[#FFFBF4] px-3.5 py-2 text-xs font-extrabold text-[#1C1B1B] hover:bg-[#FFF5D6]"
                        >
                            <span x-text="copied ? '✓ Link Portal Tersalin!' : 'Salin Link Portal Klien'"></span>
                        </button>
                    @endif
                </div>
            </section>

            {{-- Revision Counter --}}
            <section data-projects-panel="revisions" data-projects-reveal data-projects-hover="card" class="neo-motion-card rounded-3xl p-5">
                <h3 class="text-sm font-black text-[#1C1B1B]">Kontrol Revisi</h3>
                <p class="mt-1 text-xs font-medium text-[#77716C]">Catat pemakaian revisi klien agar tidak melewati kesepakatan.</p>
                <div class="mt-4 flex items-center justify-between rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] px-4 py-3">
                    <button type="button" wire:click="adjustRevisions(-1)" class="neo-btn flex h-9 w-9 items-center justify-center rounded-xl bg-white text-lg font-black text-[#1C1B1B]" aria-label="Kurangi revisi">−</button>
                    <div class="text-center">
                        <p data-projects-revision-count class="text-2xl font-black text-[#1C1B1B] tabular-nums">{{ $project->used_revisions }}<span class="text-sm font-bold text-[#77716C]">/{{ $project->max_revisions }}</span></p>
                        <p class="text-[11px] font-bold text-[#4D4844]">Revisi terpakai</p>
                    </div>
                    <button type="button" wire:click="adjustRevisions(1)" class="neo-btn flex h-9 w-9 items-center justify-center rounded-xl bg-white text-lg font-black text-[#1C1B1B]" aria-label="Tambah revisi">+</button>
                </div>
            </section>

            {{-- Red Flags --}}
            <section data-projects-panel="red-flags" data-projects-reveal data-projects-hover="card" class="neo-motion-card rounded-3xl p-5">
                <h3 class="text-sm font-black text-[#1C1B1B]">Red Flags ({{ count($project->red_flags ?? []) }})</h3>
                <div class="mt-3 space-y-3">
                    @forelse ($project->red_flags ?? [] as $flag)
                        @php
                            $severity = $flag['severity'] ?? 'medium';
                            $badge = match ($severity) {
                                'high' => 'bg-[#FF7E67] text-[#1C1B1B]',
                                'low' => 'bg-[#E5F4F2] text-[#1C1B1B]',
                                default => 'bg-[#FFD56C] text-[#1C1B1B]',
                            };
                        @endphp
                        <div class="rounded-2xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-3">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-extrabold text-[#1C1B1B]">{{ $flag['title'] ?? 'Red flag' }}</p>
                                <span class="shrink-0 rounded-md border border-[#1C1B1B] px-2 py-0.5 text-[10px] font-black uppercase {{ $badge }}">{{ $severity }}</span>
                            </div>
                            @if (! empty($flag['explanation']))
                                <p class="mt-1.5 text-[11px] font-medium leading-relaxed text-[#4D4844]">{{ $flag['explanation'] }}</p>
                            @endif
                            @if (! empty($flag['recommendation']))
                                <p class="mt-1.5 text-[11px] font-bold leading-relaxed text-[#256D67]"><span>Saran:</span> {{ $flag['recommendation'] }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/20 bg-[#FFFBF4] px-3 py-6 text-center text-xs font-semibold text-[#77716C]">Tidak ada red flag tercatat.</p>
                    @endforelse
                </div>
            </section>

            {{-- Add-ons & Scope Creep Radar --}}
            <section data-projects-panel="addons" data-projects-reveal data-projects-hover="card" class="neo-motion-card rounded-3xl p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-black text-[#1C1B1B]">Add-On Disetujui ({{ $project->addonScopeItems->count() }})</h3>
                    <a
                        href="{{ route('projects.radar', $project) }}"
                        class="neo-btn inline-flex items-center gap-1 rounded-xl bg-[#1C1B1B] px-2.5 py-1 text-[11px] font-black text-[#FFD56C]"
                    >
                        <span>Scope Radar →</span>
                    </a>
                </div>
                <div class="mt-3 space-y-2.5">
                    @forelse ($project->addonScopeItems as $addon)
                        <div class="rounded-2xl border-2 border-[#1C1B1B] bg-[#E5F4F2] px-3.5 py-2.5">
                            <p class="text-xs font-extrabold text-[#1C1B1B]">{{ $addon->title }}</p>
                            <p class="mt-0.5 text-[11px] font-black text-[#256D67] tabular-nums">{{ \App\Models\Project::formatRupiah((int) $addon->addon_fee) }}</p>
                        </div>
                    @empty
                        <p class="rounded-2xl border-2 border-dashed border-[#1C1B1B]/20 bg-[#FFFBF4] px-3 py-5 text-center text-xs font-medium text-[#77716C]">
                            Belum ada add-on disetujui. Gunakan <a href="{{ route('projects.radar', $project) }}" class="font-extrabold text-[#1C1B1B] underline decoration-2 decoration-[#FFD56C]">Scope Creep Radar</a> untuk menganalisis permintaan baru klien.
                        </p>
                    @endforelse
                </div>
            </section>

            {{-- Hapus Proyek & Brief --}}
            <section data-projects-panel="danger" data-projects-reveal class="neo-card rounded-3xl bg-[#FFE8E3] p-5">
                <h3 class="text-sm font-black text-[#1C1B1B]">Hapus Proyek &amp; Brief</h3>
                <p class="mt-1 text-xs font-medium leading-relaxed text-[#4D4844]">
                    Menghapus proyek ini bersifat permanen dan ikut menghapus file brief PDF, baseline, chat E2EE klien, riwayat agen, serta invoice PDF terkait.
                </p>
                <button
                    type="button"
                    wire:click="deleteProject"
                    wire:confirm="Hapus proyek dan brief ini secara permanen beserta seluruh baseline, chat klien, riwayat agen, dan invoice terkait? Tindakan ini tidak dapat dibatalkan."
                    wire:loading.attr="disabled"
                    wire:target="deleteProject"
                    class="neo-btn mt-4 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-[#FF7E67] px-4 py-2.5 text-xs font-black text-[#1C1B1B] disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="deleteProject">Hapus Proyek &amp; Brief</span>
                    <span wire:loading wire:target="deleteProject">Menghapus...</span>
                </button>
            </section>
        </aside>
    </div>
</div>
