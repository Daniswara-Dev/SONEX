@props([
    'message' => null,
    'variant' => 'success',
    'duration' => 5000,
])

@php
    $resolvedMessage = $message ?? session('status') ?? session('error');
    $isError = $variant === 'error' || ($message === null && filled(session('error')));
@endphp

@if (filled($resolvedMessage))
    <div
        wire:key="toast-{{ md5((string) $resolvedMessage).'-'.bin2hex(random_bytes(4)) }}"
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, {{ (int) $duration }})"
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 -translate-y-2 sm:translate-x-4"
        x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
        x-transition:leave-end="opacity-0 -translate-y-2 sm:translate-x-4"
        class="fixed inset-x-4 top-4 z-[70] flex items-start gap-3 rounded-xl border bg-white p-3.5 shadow-lg sm:inset-x-auto sm:right-6 sm:top-6 sm:max-w-sm {{ $isError ? 'border-rose-200 ring-1 ring-rose-500/10' : 'border-emerald-200 ring-1 ring-emerald-500/10' }}"
        style="display: none;"
        role="status"
        aria-live="polite"
    >
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $isError ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' }}">
            @if ($isError)
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008M10.29 3.86l-8.02 13.88A1.5 1.5 0 003.57 20h16.86a1.5 1.5 0 001.3-2.26l-8.02-13.88a1.5 1.5 0 00-2.58 0z" />
                </svg>
            @else
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            @endif
        </span>

        <p class="flex-1 pt-0.5 text-sm font-medium leading-relaxed text-zinc-800">{{ $resolvedMessage }}</p>

        <button
            type="button"
            @click="show = false"
            class="shrink-0 rounded-lg p-1 text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700"
            aria-label="Tutup notifikasi"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
@endif
