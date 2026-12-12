<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Profil Freelancer & Agen</p>
        <h2 class="mt-1 text-2xl font-bold tracking-tight text-zinc-950">Rate Card & Privasi Data</h2>
        <p class="mt-1 text-sm text-zinc-500">
            Nilai tarif per jam Anda digunakan langsung oleh tool <code class="rounded bg-zinc-200/70 px-1.5 py-0.5 font-mono text-xs text-zinc-800">calculate_addon_price()</code> saat agen menghitung estimasi scope creep.
        </p>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6 rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-2xs">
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

        <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4 space-y-3">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-end">
                <div>
                    <label for="hourly_rate" class="block text-sm font-medium text-zinc-700">Tarif Per Jam Dasar (IDR)</label>
                    <input
                        id="hourly_rate"
                        type="number"
                        min="10000"
                        step="10000"
                        wire:model.live="hourly_rate"
                        class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-zinc-950 tabular-nums focus:border-zinc-950 focus:outline-none"
                    >
                    @error('hourly_rate') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="rounded-xl border border-zinc-200 bg-white px-4 py-2.5">
                    <p class="text-[11px] font-medium text-zinc-500">Simulasi Add-On (4 jam × Kompleksitas Medium {{ (float) config('sonex.pricing.complexity_multipliers.medium', 1.25) }}×)</p>
                    <p class="mt-0.5 text-lg font-bold text-zinc-950 tabular-nums">
                        {{ \App\Models\Project::formatRupiah($this->sampleAddonEstimate) }}
                    </p>
                </div>
            </div>
        </div>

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

        <div class="flex items-start justify-between gap-4 rounded-xl border border-zinc-200/80 bg-zinc-50/70 p-4">
            <div>
                <p class="text-sm font-semibold text-zinc-900">Auto-Masking Data Sensitif (PII)</p>
                <p class="mt-1 text-xs leading-relaxed text-zinc-500">
                    Menyamarkan nomor telepon/WA, alamat email, dan nomor rekening sebelum teks brief atau chat dikirim ke Gemini API, lalu memulihkannya secara lokal saat menyusun draf email.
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
