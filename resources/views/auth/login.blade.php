@component('layouts.guest', ['title' => 'Masuk'])
    <div>
        <h2 class="text-xl font-bold tracking-tight text-zinc-950">Masuk ke workspace Anda</h2>
        <p class="mt-1 text-sm text-zinc-500">Kelola kontrak proyek, pantau scope creep, dan setujui invoice add-on.</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-zinc-700">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', app()->isLocal() ? 'demo@sonex.app' : '') }}"
                required
                autofocus
                class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-2xs transition focus:border-zinc-950 focus:outline-none"
                placeholder="nama@domain.com"
            >
            @error('email')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-zinc-700">Kata Sandi</label>
            <input
                id="password"
                name="password"
                type="password"
                value="{{ app()->isLocal() ? 'password' : '' }}"
                required
                class="mt-1.5 block w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-950 shadow-2xs transition focus:border-zinc-950 focus:outline-none"
                placeholder="••••••••"
            >
            @error('password')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between pt-1">
            <label class="inline-flex items-center gap-2 text-sm text-zinc-600">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-zinc-300 text-zinc-950 focus:ring-zinc-950">
                <span>Ingat saya</span>
            </label>
        </div>

        <button
            type="submit"
            class="w-full rounded-xl bg-zinc-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-zinc-800"
        >
            Masuk
        </button>
    </form>

    @if (app()->isLocal())
        <div class="mt-5 rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-3 text-xs text-zinc-600">
            <p class="font-semibold text-zinc-800">Akun Demo Lokal:</p>
            <p class="mt-0.5 font-mono">demo@sonex.app / password</p>
        </div>
    @endif

    <p class="mt-6 text-center text-sm text-zinc-600">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-zinc-950 underline decoration-zinc-300 underline-offset-4 hover:decoration-zinc-950">
            Daftar sekarang
        </a>
    </p>
@endcomponent
