@props([
    'user' => null,
])

@php
    $welcomeName = $user && filled(trim((string) $user->name))
        ? trim((string) $user->name)
        : '';
@endphp

@if ($user)
    <div
        data-sonex-welcome-screen
        aria-hidden="true"
        role="status"
        aria-live="polite"
        class="sonex-welcome-overlay"
    >
        <div class="sonex-welcome-bg" aria-hidden="true">
            {{-- Space Doodle Decorations matching Login / guest.blade.php --}}
            <div class="sonex-welcome-deco sonex-welcome-deco--star" data-welcome-deco style="top: 12%; left: 11%;">
                <span class="sonex-welcome-float">
                    <span class="sonex-welcome-twinkle">
                        <span class="sonex-space-star" style="font-size: 42px;">✦</span>
                    </span>
                </span>
            </div>

            <div class="sonex-welcome-deco sonex-welcome-deco--planet" data-welcome-deco style="top: 16%; left: 26%;">
                <span class="sonex-welcome-float-slow">
                    <span class="sonex-space-planet sonex-welcome-planet-lg">
                        <span class="sonex-space-planet-face">:)</span>
                    </span>
                </span>
            </div>

            <div class="sonex-welcome-deco sonex-welcome-deco--saturn" data-welcome-deco style="top: 44%; left: 7%;">
                <span class="sonex-welcome-float">
                    <span class="sonex-space-saturn">
                        <span class="sonex-space-saturn-core"></span>
                        <span class="sonex-space-saturn-ring"></span>
                    </span>
                </span>
            </div>

            <div class="sonex-welcome-deco sonex-welcome-deco--voyager" data-welcome-deco style="top: 11%; right: 11%;">
                <span class="sonex-welcome-float-slow">
                    <span class="sonex-welcome-voyager">
                        <span class="sonex-welcome-voyager-antenna"></span>
                        <span class="sonex-welcome-voyager-panel left"></span>
                        <span class="sonex-welcome-voyager-panel right"></span>
                        <span class="sonex-welcome-voyager-body"></span>
                    </span>
                </span>
            </div>

            <div class="sonex-welcome-deco sonex-welcome-deco--record" data-welcome-deco style="bottom: 13%; left: 15%;">
                <span class="sonex-welcome-float">
                    <span class="sonex-space-record"></span>
                </span>
            </div>

            <div class="sonex-welcome-deco sonex-welcome-deco--rocket" data-welcome-deco style="right: 12%; bottom: 11%;">
                <span class="sonex-welcome-rocket-drift">
                    <span class="sonex-space-rocket">
                        <span class="sonex-space-rocket-body"></span>
                        <span class="sonex-space-rocket-window"></span>
                        <span class="sonex-space-rocket-fin left"></span>
                        <span class="sonex-space-rocket-fin right"></span>
                    </span>
                </span>
            </div>

            <div class="sonex-welcome-deco sonex-welcome-deco--star-two" data-welcome-deco style="right: 25%; bottom: 20%;">
                <span class="sonex-welcome-float">
                    <span class="sonex-welcome-twinkle-delay">
                        <span class="sonex-space-star" style="font-size: 30px;">✧</span>
                    </span>
                </span>
            </div>

            <div class="sonex-welcome-deco sonex-welcome-deco--star-three" data-welcome-deco style="left: 26%; bottom: 23%;">
                <span class="sonex-welcome-float-slow">
                    <span class="sonex-welcome-twinkle">
                        <span class="sonex-space-star" style="font-size: 24px;">✦</span>
                    </span>
                </span>
            </div>
        </div>

        <section class="sonex-welcome-card" data-welcome-card>
            {{-- Brand Lockup matching Login / guest.blade.php --}}
            <div class="sonex-welcome-brand" data-welcome-brand>
                <div class="sonex-welcome-brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                    </svg>
                </div>
                <div class="sonex-welcome-brand-meta">
                    <span class="sonex-welcome-brand-name">{{ config('sonex.product_name', 'SONEX') }}</span>
                    <span class="sonex-welcome-brand-tagline">Agentic Virtual Back-Office</span>
                </div>
            </div>

            <p class="sonex-welcome-heading" data-welcome-heading>
                {{ $welcomeName !== '' ? 'Welcome Back,' : 'Welcome Back!' }}
            </p>

            @if ($welcomeName !== '')
                <p class="sonex-welcome-name-wrap" data-welcome-name>
                    <span class="sonex-welcome-name">{{ $welcomeName }}!</span>
                </p>
            @endif

            <p class="sonex-welcome-subtitle" data-welcome-subtitle>
                Senang melihatmu kembali. Mari lanjutkan aktivitasmu.
            </p>

            <div class="sonex-welcome-progress" aria-hidden="true" data-welcome-progress-wrap>
                <div class="sonex-welcome-progress-fill" data-welcome-progress></div>
            </div>
        </section>
    </div>
@endif
