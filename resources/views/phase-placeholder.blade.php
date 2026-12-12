@component('layouts.app', ['title' => $pageTitle])
    <div class="mx-auto max-w-2xl rounded-2xl border border-zinc-200/80 bg-white p-8 text-center shadow-2xs">
        <span class="inline-flex items-center rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700">
            {{ $phaseLabel }}
        </span>
        <h2 class="mt-4 text-xl font-bold tracking-tight text-zinc-950">{{ $pageTitle }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-zinc-500">{{ $description }}</p>
        <div class="mt-6">
            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center rounded-xl bg-zinc-950 px-4 py-2 text-xs font-semibold text-white transition hover:bg-zinc-800"
            >
                ← Kembali ke Dashboard
            </a>
        </div>
    </div>
@endcomponent
