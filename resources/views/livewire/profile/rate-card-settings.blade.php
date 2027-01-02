<div class="mx-auto max-w-4xl space-y-6">
    <div class="neo-hero-panel rounded-3xl p-4 sm:p-5">
        <span class="inline-flex items-center rounded-lg border-2 border-[#1C1B1B] bg-[#FFF5D6] px-2.5 py-0.5 text-[10px] font-black tracking-wider text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
            Profil Freelancer &amp; Engine Pricing
        </span>
        <h2 class="mt-2.5 text-2xl font-black tracking-tight text-[#1C1B1B] sm:text-3xl">Pricing &amp; Privasi Data</h2>
        <p class="mt-1.5 text-sm font-medium leading-relaxed text-[#5C5550]">
            SONEX menggunakan <strong class="font-extrabold text-[#1C1B1B]">Hybrid Task-Based Pricing</strong> untuk menyusun penawaran <strong class="font-extrabold text-[#1C1B1B]">fixed-price</strong> berdasarkan jenis tugas, ruang lingkup, kompleksitas teknis, effort, dan konteks proyek — <em>bukan tagihan per jam (argo)</em>.
        </p>
    </div>

    <x-toast />

    <form wire:submit="save" class="neo-card space-y-6 rounded-3xl p-5 [contain:layout_style] sm:p-7">
        {{-- Profil Dasar --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Nama Lengkap / Studio</label>
                <input
                    id="name"
                    type="text"
                    wire:model="name"
                    class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold"
                >
                @error('name') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profession" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Profesi / Spesialisasi</label>
                <input
                    id="profession"
                    type="text"
                    wire:model="profession"
                    placeholder="Web Developer / UI Designer / Kreator"
                    class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-medium"
                >
                @error('profession') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Hybrid Task-Based Pricing Config --}}
        <div class="space-y-5 rounded-3xl border-2 border-[#1C1B1B] bg-[#FFFBF4] p-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm font-black text-[#1C1B1B]">Konfigurasi Hybrid Task-Based Pricing</p>
                    <p class="mt-0.5 text-xs font-medium leading-relaxed text-[#77716C]">
                        Dipakai secara deterministik oleh <code class="rounded-md border border-[#1C1B1B]/20 bg-[#FFF5D6] px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#1C1B1B]">calculate_addon_price()</code>. Perubahan di sini hanya berlaku untuk analisis baru dan <strong class="font-extrabold text-[#1C1B1B]">tidak pernah mengubah</strong> nominal add-on yang sudah disetujui sebelumnya.
                    </p>
                </div>
                <span class="inline-flex shrink-0 items-center rounded-lg border-2 border-[#1C1B1B] bg-[#60B2AB] px-2.5 py-1 text-[10px] font-black text-[#1C1B1B] uppercase shadow-[2px_2px_0_#1C1B1B]">
                    Fixed-Price Offer
                </span>
            </div>

            {{-- Minimum Add-On Fee & Manual Adjustment --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="minimum_addon_fee" class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Minimum Add-On Fee (IDR)</label>
                    <input
                        id="minimum_addon_fee"
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        wire:ignore.self
                        x-data="sonexCurrencyInput({ model: 'minimum_addon_fee', live: true, debounce: 250, allowEmpty: false, max: 50000000 })"
                        :value="display"
                        @input="onInput($event)"
                        @focus="onFocus()"
                        @blur="onBlur()"
                        class="neo-input mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm font-black tabular-nums"
                    >
                    <p class="mt-1.5 text-[11px] font-medium text-[#77716C]">Batas bawah penawaran pekerjaan tambahan agar tugas kecil tetap layak dikerjakan.</p>
                    @error('minimum_addon_fee') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-start justify-between gap-3 rounded-2xl border-2 border-[#1C1B1B] bg-white p-4">
                    <div>
                        <p class="text-xs font-black text-[#1C1B1B]">Izinkan Penyesuaian Manual di Approval Center</p>
                        <p class="mt-1 text-[11px] font-medium leading-relaxed text-[#77716C]">
                            Anda selalu memegang kendali akhir untuk menaikkan atau memberi diskon pada penawaran fixed-price sebelum invoice diterbitkan.
                        </p>
                    </div>
                    <label class="mt-0.5 inline-flex shrink-0 cursor-pointer items-center">
                        <input type="checkbox" wire:model="allow_manual_adjustment" class="peer sr-only">
                        <div class="relative h-7 w-12 rounded-full border-2 border-[#1C1B1B] bg-white transition-colors peer-checked:bg-[#60B2AB] after:absolute after:top-[2px] after:left-[2px] after:h-5 after:w-5 after:rounded-full after:border-2 after:border-[#1C1B1B] after:bg-[#FFFBF4] after:transition-transform peer-checked:after:translate-x-5"></div>
                    </label>
                </div>
            </div>

            {{-- Preset Profesi (1-Klik) --}}
            <div class="space-y-3 rounded-2xl border-2 border-[#1C1B1B] bg-white p-4 shadow-[3px_3px_0_#1C1B1B]">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-black text-[#1C1B1B]">Preset Profesi Kategori Pekerjaan</p>
                        <p class="text-[11px] font-medium text-[#77716C]">
                            Ganti preset hanya menyesuaikan label &amp; deskripsi kategori—nominal yang sudah Anda isi tetap aman.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="applyPresetRecommendedFees"
                        class="neo-btn inline-flex shrink-0 items-center self-start rounded-xl bg-[#FFF5D6] px-3 py-1.5 text-[11px] font-black text-[#1C1B1B] sm:self-center"
                    >
                        Gunakan nominal saran preset ini
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3" role="radiogroup" aria-label="Preset profesi kategori pekerjaan">
                    @foreach ($presetDefinitions as $presetKey => $presetMeta)
                        @php
                            $isPresetSelected = $activePreset === $presetKey;
                        @endphp
                        <button
                            type="button"
                            role="radio"
                            aria-checked="{{ $isPresetSelected ? 'true' : 'false' }}"
                            wire:click="selectPreset('{{ $presetKey }}')"
                            class="rounded-2xl border-2 border-[#1C1B1B] px-3.5 py-2.5 text-left transition {{ $isPresetSelected ? 'bg-[#1C1B1B] text-[#FFFBF4] shadow-[3px_3px_0_#FFD56C]' : 'bg-[#FFFBF4] text-[#1C1B1B] hover:bg-[#FFF5D6]' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black">{{ $presetMeta['label'] }}</span>
                                @if ($presetKey === 'developer')
                                    <span class="rounded-md px-1.5 py-0.5 text-[9px] font-black uppercase {{ $isPresetSelected ? 'bg-[#FFD56C] text-[#1C1B1B]' : 'border border-[#1C1B1B]/20 bg-white text-[#4D4844]' }}">
                                        Default
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-[10px] font-medium leading-relaxed {{ $isPresetSelected ? 'text-[#FFD56C]' : 'text-[#77716C]' }}">
                                {{ $presetMeta['short_description'] ?? '' }}
                            </p>
                        </button>
                    @endforeach
                </div>

                @if ($presetNotice)
                    <p class="rounded-xl border-2 border-[#1C1B1B] bg-[#E5F4F2] px-3 py-2 text-[11px] font-bold text-[#1C1B1B]">
                        {{ $presetNotice }}
                    </p>
                @endif
            </div>

            {{-- Nilai Dasar per Kategori Pekerjaan --}}
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Nilai Dasar per Kategori Pekerjaan (IDR)</label>
                    <span class="text-[11px] font-semibold text-[#77716C]">Kosongkan kategori jika ingin selalu input manual</span>
                </div>
                <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($categoryDefinitions as $catKey => $catMeta)
                        <div wire:key="category-card-{{ $catKey }}" class="rounded-2xl border-2 border-[#1C1B1B] bg-white p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <label for="cat_{{ $catKey }}" class="text-xs font-black text-[#1C1B1B]">
                                    {{ $catMeta['label'] }}
                                </label>
                                <span class="shrink-0 rounded-md border border-[#1C1B1B]/20 bg-[#FFF5D6] px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#1C1B1B]">
                                    baseline ≤ {{ rtrim(rtrim(number_format((float) ($catMeta['included_hours'] ?? 4), 1, '.', ''), '0'), '.') }}j
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] font-medium leading-relaxed text-[#77716C]">{{ $catMeta['description'] ?? '' }}</p>
                            <input
                                id="cat_{{ $catKey }}"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                wire:ignore.self
                                x-data="sonexCurrencyInput({ model: 'category_fees.{{ $catKey }}', live: true, debounce: 250, allowEmpty: true, max: 50000000 })"
                                :value="display"
                                @input="onInput($event)"
                                @focus="onFocus()"
                                @blur="onBlur()"
                                placeholder="Kosong = tentukan manual"
                                class="neo-input-sm mt-2.5 block w-full rounded-xl px-3 py-2 text-xs font-black tabular-nums"
                            >
                            @error("category_fees.{$catKey}") <p class="mt-1 text-[11px] font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Complexity Multipliers --}}
            <div>
                <label class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Multiplier Kompleksitas Teknis</label>
                <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border-2 border-[#1C1B1B] bg-[#E5F4F2] p-3.5">
                        <label for="complexity_low" class="block text-xs font-black text-[#1C1B1B]">Low (Ringan)</label>
                        <input
                            id="complexity_low"
                            type="number"
                            step="0.05"
                            min="0.5"
                            max="3.0"
                            wire:model.live="complexity_low"
                            class="neo-input-sm mt-1.5 block w-full rounded-xl px-3 py-2 font-mono text-xs font-black tabular-nums"
                        >
                        @error('complexity_low') <p class="mt-1 text-[11px] font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-2xl border-2 border-[#1C1B1B] bg-[#FFF5D6] p-3.5">
                        <label for="complexity_medium" class="block text-xs font-black text-[#1C1B1B]">Medium (Menengah)</label>
                        <input
                            id="complexity_medium"
                            type="number"
                            step="0.05"
                            min="0.5"
                            max="3.5"
                            wire:model.live="complexity_medium"
                            class="neo-input-sm mt-1.5 block w-full rounded-xl px-3 py-2 font-mono text-xs font-black tabular-nums"
                        >
                        @error('complexity_medium') <p class="mt-1 text-[11px] font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-2xl border-2 border-[#1C1B1B] bg-[#FFE8E3] p-3.5">
                        <label for="complexity_high" class="block text-xs font-black text-[#1C1B1B]">High (Tinggi)</label>
                        <input
                            id="complexity_high"
                            type="number"
                            step="0.05"
                            min="0.5"
                            max="4.0"
                            wire:model.live="complexity_high"
                            class="neo-input-sm mt-1.5 block w-full rounded-xl px-3 py-2 font-mono text-xs font-black tabular-nums"
                        >
                        @error('complexity_high') <p class="mt-1 text-[11px] font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Simulasi Kontekstual Fixed-Price --}}
            <div class="space-y-3 rounded-2xl border-2 border-[#1C1B1B] bg-white p-4 shadow-[3px_3px_0_#1C1B1B]">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-black text-[#1C1B1B]">Simulasi Penawaran Fixed-Price (Live Engine)</p>
                        <p class="text-[11px] font-medium text-[#77716C]">Dua fitur dengan nama mirip bisa menghasilkan estimasi berbeda sesuai scope, kompleksitas, effort, dan konteks proyek.</p>
                    </div>
                    <div class="text-left sm:text-right">
                        @if ($simulation['requires_manual_pricing'] ?? false)
                            <span class="inline-flex rounded-xl border-2 border-[#1C1B1B] bg-[#FFD56C] px-2.5 py-1 text-xs font-black text-[#1C1B1B]">
                                Perlu Input Manual
                            </span>
                        @else
                            <p class="text-xl font-black text-[#256D67] tabular-nums">
                                {{ \App\Models\Project::formatRupiah($this->sampleAddonEstimate) }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-4">
                    <select wire:key="sim-task-type-{{ $activePreset }}" wire:model.live="sim_task_type" class="neo-input-sm rounded-xl px-2.5 py-2 text-xs font-bold">
                        @foreach ($categoryDefinitions as $catKey => $catMeta)
                            <option wire:key="sim-cat-{{ $catKey }}" value="{{ $catKey }}" @selected($sim_task_type === $catKey)>{{ $catMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <select wire:key="sim-task-scope" wire:model.live="sim_task_scope" class="neo-input-sm rounded-xl px-2.5 py-2 text-xs font-bold">
                        <option value="narrow" @selected($sim_task_scope === 'narrow')>Scope: Terbatas (0.85×)</option>
                        <option value="standard" @selected($sim_task_scope === 'standard')>Scope: Standar (1.0×)</option>
                        <option value="broad" @selected($sim_task_scope === 'broad')>Scope: Luas (1.35×)</option>
                    </select>
                    <select wire:key="sim-complexity" wire:model.live="sim_complexity" class="neo-input-sm rounded-xl px-2.5 py-2 text-xs font-bold">
                        <option value="low" @selected($sim_complexity === 'low')>Kompleksitas: Low</option>
                        <option value="medium" @selected($sim_complexity === 'medium')>Kompleksitas: Medium</option>
                        <option value="high" @selected($sim_complexity === 'high')>Kompleksitas: High</option>
                    </select>
                    <select wire:key="sim-effort-band" wire:model.live="sim_effort_band" class="neo-input-sm rounded-xl px-2.5 py-2 text-xs font-bold">
                        <option value="xs" @selected($sim_effort_band === 'xs')>Effort: Ringan (≤2 jam)</option>
                        <option value="s" @selected($sim_effort_band === 's')>Effort: Kecil (~½ hari)</option>
                        <option value="m" @selected($sim_effort_band === 'm')>Effort: Menengah (~1 hari)</option>
                        <option value="l" @selected($sim_effort_band === 'l')>Effort: Besar (~2 hari)</option>
                        <option value="xl" @selected($sim_effort_band === 'xl')>Effort: Multi-hari (4+ hari)</option>
                    </select>
                </div>

                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-bold text-[#4D4844]">
                    <input type="checkbox" wire:model.live="sim_tight_deadline" class="h-4 w-4 rounded border-2 border-[#1C1B1B] accent-[#FF7E67]">
                    <span>Simulasikan konteks tenggat mendesak (+15%)</span>
                </label>

                <p class="rounded-xl border-2 border-[#1C1B1B]/15 bg-[#FFFBF4] px-3 py-2 font-mono text-[11px] font-bold text-[#1C1B1B]">
                    {{ $simulation['formula_summary'] ?? '' }}
                </p>
            </div>
        </div>

        {{-- Gaya Bahasa Default --}}
        <div>
            <label class="block text-xs font-extrabold tracking-wide text-[#4D4844] uppercase">Gaya Bahasa Default Negosiasi</label>
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ($tones as $tone)
                    <label
                        class="cursor-pointer rounded-2xl border-2 border-[#1C1B1B] p-4 transition {{ $default_tone === $tone->value ? 'bg-[#1C1B1B] text-[#FFFBF4] shadow-[3px_3px_0_#FFD56C]' : 'bg-white text-[#1C1B1B] hover:bg-[#FFF5D6]' }}"
                    >
                        <input type="radio" wire:model.live="default_tone" value="{{ $tone->value }}" class="sr-only">
                        <span class="block text-sm font-black">{{ $tone->label() }}</span>
                        <span class="mt-1 block text-xs font-medium {{ $default_tone === $tone->value ? 'text-[#FFD56C]' : 'text-[#77716C]' }}">
                            {{ $tone->description() }}
                        </span>
                    </label>
                @endforeach
            </div>
            @error('default_tone') <p class="mt-1 text-xs font-bold text-[#C93A2B]">{{ $message }}</p> @enderror
        </div>

        {{-- Auto-Masking PII --}}
        <div class="flex items-start justify-between gap-4 rounded-2xl border-2 border-[#1C1B1B] bg-[#E5F4F2] p-4">
            <div>
                <p class="text-sm font-black text-[#1C1B1B]">Auto-Masking Data Sensitif (PII)</p>
                <p class="mt-1 text-xs font-medium leading-relaxed text-[#4D4844]">
                    Menyamarkan nomor telepon/WA, alamat email, dan nomor rekening sebelum teks brief atau chat diproses oleh layanan AI, lalu memulihkannya secara lokal saat menyusun draf email.
                </p>
            </div>
            <label class="mt-0.5 inline-flex shrink-0 cursor-pointer items-center">
                <input type="checkbox" wire:model="auto_mask_pii" class="peer sr-only">
                <div class="relative h-7 w-12 rounded-full border-2 border-[#1C1B1B] bg-white transition-colors peer-checked:bg-[#60B2AB] after:absolute after:top-[2px] after:left-[2px] after:h-5 after:w-5 after:rounded-full after:border-2 after:border-[#1C1B1B] after:bg-[#FFFBF4] after:transition-transform peer-checked:after:translate-x-5"></div>
            </label>
        </div>

        <div class="flex justify-end border-t-2 border-dashed border-[#1C1B1B]/12 pt-4">
            <button
                type="submit"
                class="neo-btn inline-flex items-center gap-2 rounded-2xl bg-[#FF7E67] px-6 py-3 text-sm font-black text-[#1C1B1B]"
            >
                <span wire:loading.remove wire:target="save">Simpan Pengaturan</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
