<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Profil Freelancer &amp; Engine Pricing</p>
        <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Pricing &amp; Privasi Data</h2>
        <p class="mt-1 text-sm text-zinc-500">
            SONEX menggunakan <strong>Hybrid Task-Based Pricing</strong> untuk menyusun penawaran <strong>fixed-price</strong> berdasarkan jenis tugas, ruang lingkup, kompleksitas teknis, effort, dan konteks proyek — <em>bukan tagihan per jam (argo)</em>.
        </p>
    </div>

    <x-toast />

    <form wire:submit="save" class="space-y-6 rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-2xs">
        {{-- Profil Dasar --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-medium text-zinc-700">Nama Lengkap / Studio</label>
                <input
                    id="name"
                    type="text"
                    wire:model="name"
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none"
                >
                @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profession" class="block text-sm font-medium text-zinc-700">Profesi / Spesialisasi</label>
                <input
                    id="profession"
                    type="text"
                    wire:model="profession"
                    placeholder="Web Developer / UI Designer / Kreator"
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-zinc-950 focus:outline-none"
                >
                @error('profession') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Hybrid Task-Based Pricing Config --}}
        <div class="space-y-5 rounded-2xl border border-zinc-200/80 bg-zinc-50/70 p-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm font-bold text-zinc-950">Konfigurasi Hybrid Task-Based Pricing</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-zinc-500">
                        Dipakai secara deterministik oleh <code class="rounded bg-zinc-200/70 px-1.5 py-0.5 font-mono text-[11px] text-zinc-800">calculate_addon_price()</code>. Perubahan di sini hanya berlaku untuk analisis baru dan <strong>tidak pernah mengubah</strong> nominal add-on yang sudah disetujui sebelumnya.
                    </p>
                </div>
                <span class="inline-flex shrink-0 items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                    Fixed-Price Offer
                </span>
            </div>

            {{-- Minimum Add-On Fee & Manual Adjustment --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="minimum_addon_fee" class="block text-xs font-semibold text-zinc-700">Minimum Add-On Fee (IDR)</label>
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
                        class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none"
                    >
                    <p class="mt-1 text-[11px] text-zinc-500">Batas bawah penawaran pekerjaan tambahan agar tugas kecil tetap layak dikerjakan.</p>
                    @error('minimum_addon_fee') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-start justify-between gap-3 rounded-xl border border-zinc-200 bg-white p-3.5">
                    <div>
                        <p class="text-xs font-semibold text-zinc-900">Izinkan Penyesuaian Manual di Approval Center</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">
                            Anda selalu memegang kendali akhir untuk menaikkan atau memberi diskon pada penawaran fixed-price sebelum invoice diterbitkan.
                        </p>
                    </div>
                    <label class="relative inline-flex shrink-0 cursor-pointer items-center pt-0.5">
                        <input type="checkbox" wire:model="allow_manual_adjustment" class="peer sr-only">
                        <div class="h-6 w-11 rounded-full bg-zinc-300 transition peer-checked:bg-zinc-950 after:absolute after:top-1 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-5"></div>
                    </label>
                </div>
            </div>

            {{-- Preset Profesi (1-Klik) --}}
            <div class="rounded-xl border border-zinc-200/90 bg-white p-4 space-y-3">
                <div class="flex flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold text-zinc-900">Preset Profesi Kategori Pekerjaan</p>
                        <p class="text-[11px] text-zinc-500">
                            Ganti preset hanya menyesuaikan label &amp; deskripsi kategori—nominal yang sudah Anda isi tetap aman.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="applyPresetRecommendedFees"
                        class="inline-flex shrink-0 items-center self-start rounded-lg border border-zinc-200 bg-zinc-50 px-2.5 py-1.5 text-[11px] font-semibold text-zinc-700 transition hover:border-zinc-950 hover:bg-white hover:text-zinc-950 sm:self-center"
                    >
                        Gunakan nominal saran preset ini
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3" role="radiogroup" aria-label="Preset profesi kategori pekerjaan">
                    @foreach ($presetDefinitions as $presetKey => $presetMeta)
                        @php
                            $isPresetSelected = $activePreset === $presetKey;
                        @endphp
                        <button
                            type="button"
                            role="radio"
                            aria-checked="{{ $isPresetSelected ? 'true' : 'false' }}"
                            wire:click="selectPreset('{{ $presetKey }}')"
                            class="rounded-xl border px-3 py-2.5 text-left transition {{ $isPresetSelected ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200 bg-zinc-50/60 text-zinc-800 hover:border-zinc-300 hover:bg-white' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold">{{ $presetMeta['label'] }}</span>
                                @if ($presetKey === 'developer')
                                    <span class="rounded px-1.5 py-0.5 text-[9px] font-semibold uppercase {{ $isPresetSelected ? 'bg-white/15 text-zinc-100' : 'bg-zinc-200/80 text-zinc-600' }}">
                                        Default
                                    </span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-[10px] leading-relaxed {{ $isPresetSelected ? 'text-zinc-300' : 'text-zinc-500' }}">
                                {{ $presetMeta['short_description'] ?? '' }}
                            </p>
                        </button>
                    @endforeach
                </div>

                @if ($presetNotice)
                    <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-medium text-emerald-800">
                        {{ $presetNotice }}
                    </p>
                @endif
            </div>

            {{-- Nilai Dasar per Kategori Pekerjaan --}}
            <div>
                <div class="flex items-center justify-between gap-2">
                    <label class="block text-xs font-semibold text-zinc-700">Nilai Dasar per Kategori Pekerjaan (IDR)</label>
                    <span class="text-[11px] text-zinc-500">Kosongkan kategori jika ingin selalu input manual</span>
                </div>
                <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($categoryDefinitions as $catKey => $catMeta)
                        <div wire:key="category-card-{{ $catKey }}" class="rounded-xl border border-zinc-200 bg-white p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <label for="cat_{{ $catKey }}" class="text-xs font-semibold text-zinc-900">
                                    {{ $catMeta['label'] }}
                                </label>
                                <span class="shrink-0 rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[10px] text-zinc-500">
                                    baseline ≤ {{ rtrim(rtrim(number_format((float) ($catMeta['included_hours'] ?? 4), 1, '.', ''), '0'), '.') }}j
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">{{ $catMeta['description'] ?? '' }}</p>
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
                                class="mt-2 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none"
                            >
                            @error("category_fees.{$catKey}") <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Complexity Multipliers --}}
            <div>
                <label class="block text-xs font-semibold text-zinc-700">Multiplier Kompleksitas Teknis</label>
                <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-zinc-200 bg-white p-3">
                        <label for="complexity_low" class="block text-xs font-semibold text-zinc-800">Low (Ringan)</label>
                        <input
                            id="complexity_low"
                            type="number"
                            step="0.05"
                            min="0.5"
                            max="3.0"
                            wire:model.live="complexity_low"
                            class="mt-1.5 block w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-xs font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none"
                        >
                        @error('complexity_low') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-white p-3">
                        <label for="complexity_medium" class="block text-xs font-semibold text-zinc-800">Medium (Menengah)</label>
                        <input
                            id="complexity_medium"
                            type="number"
                            step="0.05"
                            min="0.5"
                            max="3.5"
                            wire:model.live="complexity_medium"
                            class="mt-1.5 block w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-xs font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none"
                        >
                        @error('complexity_medium') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-xl border border-zinc-200 bg-white p-3">
                        <label for="complexity_high" class="block text-xs font-semibold text-zinc-800">High (Tinggi)</label>
                        <input
                            id="complexity_high"
                            type="number"
                            step="0.05"
                            min="0.5"
                            max="4.0"
                            wire:model.live="complexity_high"
                            class="mt-1.5 block w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-xs font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none"
                        >
                        @error('complexity_high') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Simulasi Kontekstual Fixed-Price --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 space-y-3">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-bold text-zinc-900">Simulasi Penawaran Fixed-Price (Live Engine)</p>
                        <p class="text-[11px] text-zinc-500">Dua fitur dengan nama mirip bisa menghasilkan estimasi berbeda sesuai scope, kompleksitas, effort, dan konteks proyek.</p>
                    </div>
                    <div class="text-left sm:text-right">
                        @if ($simulation['requires_manual_pricing'] ?? false)
                            <span class="inline-flex rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                Perlu Input Manual
                            </span>
                        @else
                            <p class="text-lg font-bold text-zinc-950 tabular-nums">
                                {{ \App\Models\Project::formatRupiah($this->sampleAddonEstimate) }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-4">
                    <select wire:model.live="sim_task_type" class="rounded-lg border border-zinc-300 bg-white px-2.5 py-2 text-xs text-zinc-900">
                        @foreach ($categoryDefinitions as $catKey => $catMeta)
                            <option value="{{ $catKey }}">{{ $catMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="sim_task_scope" class="rounded-lg border border-zinc-300 bg-white px-2.5 py-2 text-xs text-zinc-900">
                        <option value="narrow">Scope: Terbatas (0.85×)</option>
                        <option value="standard">Scope: Standar (1.0×)</option>
                        <option value="broad">Scope: Luas (1.35×)</option>
                    </select>
                    <select wire:model.live="sim_complexity" class="rounded-lg border border-zinc-300 bg-white px-2.5 py-2 text-xs text-zinc-900">
                        <option value="low">Kompleksitas: Low</option>
                        <option value="medium">Kompleksitas: Medium</option>
                        <option value="high">Kompleksitas: High</option>
                    </select>
                    <select wire:model.live="sim_effort_band" class="rounded-lg border border-zinc-300 bg-white px-2.5 py-2 text-xs text-zinc-900">
                        <option value="xs">Effort: Ringan (≤2 jam)</option>
                        <option value="s">Effort: Kecil (~½ hari)</option>
                        <option value="m">Effort: Menengah (~1 hari)</option>
                        <option value="l">Effort: Besar (~2 hari)</option>
                        <option value="xl">Effort: Multi-hari (4+ hari)</option>
                    </select>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-zinc-600">
                    <input type="checkbox" wire:model.live="sim_tight_deadline" class="rounded border-zinc-300 text-zinc-950 focus:ring-zinc-950">
                    <span>Simulasikan konteks tenggat mendesak (+15%)</span>
                </label>

                <p class="rounded-lg bg-zinc-50 px-3 py-2 font-mono text-[11px] text-zinc-700">
                    {{ $simulation['formula_summary'] ?? '' }}
                </p>
            </div>
        </div>

        {{-- Gaya Bahasa Default --}}
        <div>
            <label class="block text-sm font-medium text-zinc-700">Gaya Bahasa Default Negosiasi</label>
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ($tones as $tone)
                    <label
                        class="cursor-pointer rounded-xl border p-3.5 transition {{ $default_tone === $tone->value ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-zinc-200 bg-white text-zinc-800 hover:border-zinc-300' }}"
                    >
                        <input type="radio" wire:model.live="default_tone" value="{{ $tone->value }}" class="sr-only">
                        <span class="block text-sm font-semibold">{{ $tone->label() }}</span>
                        <span class="mt-1 block text-xs {{ $default_tone === $tone->value ? 'text-zinc-300' : 'text-zinc-500' }}">
                            {{ $tone->description() }}
                        </span>
                    </label>
                @endforeach
            </div>
            @error('default_tone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        {{-- Auto-Masking PII --}}
        <div class="flex items-start justify-between gap-4 rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4">
            <div>
                <p class="text-sm font-semibold text-zinc-900">Auto-Masking Data Sensitif (PII)</p>
                <p class="mt-1 text-xs leading-relaxed text-zinc-500">
                    Menyamarkan nomor telepon/WA, alamat email, dan nomor rekening sebelum teks brief atau chat diproses oleh layanan AI, lalu memulihkannya secara lokal saat menyusun draf email.
                </p>
            </div>
            <label class="relative inline-flex shrink-0 cursor-pointer items-center pt-0.5">
                <input type="checkbox" wire:model="auto_mask_pii" class="peer sr-only">
                <div class="h-6 w-11 rounded-full bg-zinc-300 transition peer-checked:bg-zinc-950 after:absolute after:top-1 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all peer-checked:after:translate-x-5"></div>
            </label>
        </div>

        <div class="flex justify-end border-t border-zinc-100 pt-4">
            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-zinc-950 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800"
            >
                <span wire:loading.remove wire:target="save">Simpan Pengaturan</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</div>
