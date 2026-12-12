@component('layouts.guest', ['title' => 'Daftar Akun'])
    <div>
        <h2 class="text-xl font-bold tracking-tight text-zinc-950">Buat akun freelancer</h2>
        <p class="mt-1 text-sm text-zinc-500">Atur tarif dasar Anda untuk membantu agen menghitung biaya add-on secara akurat.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-zinc-700">Nama Lengkap</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-2xs focus:border-zinc-950 focus:outline-none"
                placeholder="Raka Pratama"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-zinc-700">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-2xs focus:border-zinc-950 focus:outline-none"
                placeholder="nama@domain.com"
            >
            @error('email')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="profession" class="block text-sm font-medium text-zinc-700">Profesi / Bidang</label>
                <input
                    id="profession"
                    name="profession"
                    type="text"
                    value="{{ old('profession') }}"
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-2xs focus:border-zinc-950 focus:outline-none"
                    placeholder="UI/UX Designer"
                >
            </div>
            <div>
                <label for="hourly_rate" class="block text-sm font-medium text-zinc-700">Rate / Jam (Rp)</label>
                <input
                    id="hourly_rate"
                    name="hourly_rate"
                    type="number"
                    min="10000"
                    step="10000"
                    value="{{ old('hourly_rate', 150000) }}"
                    required
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 tabular-nums shadow-2xs focus:border-zinc-950 focus:outline-none"
                >
                @error('hourly_rate')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-sm font-medium text-zinc-700">Kata Sandi</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-2xs focus:border-zinc-950 focus:outline-none"
                >
                @error('password')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-zinc-700">Konfirmasi Sandi</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-2xs focus:border-zinc-950 focus:outline-none"
                >
            </div>
        </div>

        <button
            type="submit"
            class="w-full rounded-xl bg-zinc-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800"
        >
            Daftar & Masuk
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-zinc-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-zinc-950 underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-950">
            Masuk di sini
        </a>
    </p>
@endcomponent
