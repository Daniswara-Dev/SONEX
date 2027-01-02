@php
    $authPage = $authPage ?? match (true) {
        request()->routeIs('register*') => 'register',
        request()->routeIs('password.request') => 'forgot',
        request()->routeIs('password.reset') => 'reset',
        default => 'login',
    };
    $isRegister = $authPage === 'register';
    $canSwitchToLogin = $authPage !== 'login';

    $registerTransforms = [
        'star' => 'transform: translate3d(45px, 55px, 0) rotate(35deg);',
        'planet' => 'transform: translate3d(65px, 45px, 0) rotate(25deg);',
        'saturn' => 'transform: translate3d(30px, -45px, 0) rotate(35deg);',
        'voyager' => 'transform: translate3d(-65px, 55px, 0) rotate(-20deg);',
        'record' => 'transform: translate3d(60px, -35px, 0) rotate(35deg);',
        'rocket' => 'transform: translate3d(-65px, -50px, 0) rotate(-25deg);',
        'devices' => 'transform: translate3d(45px, 40px, 0) rotate(-25deg);',
        'shopping' => 'transform: translate3d(-45px, 45px, 0) rotate(25deg);',
        'star-two' => 'transform: translate3d(-55px, -35px, 0) rotate(45deg);',
        'star-three' => 'transform: translate3d(50px, -45px, 0) rotate(-35deg);',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#FFFBF4">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — {{ config('sonex.product_name', 'SONEX') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/auth.css', 'resources/js/auth.js'])
</head>
<body class="auth-body">
    <main class="auth-page" id="authPage" data-auth-page="{{ $authPage }}">

        <!-- SPACE DECORATIONS -->

        <div class="space-decoration space-float" data-space="star" aria-hidden="true" style="top: 12%; left: 12%; {{ $isRegister ? $registerTransforms['star'] : '' }}">
            <span class="star">✦</span>
        </div>

        <div class="space-decoration space-float-slow" data-space="planet" aria-hidden="true" style="top: 17%; left: 27%; {{ $isRegister ? $registerTransforms['planet'] : '' }}">
            <div class="planet">
                <span class="planet-face">:)</span>
            </div>
        </div>

        <div class="space-decoration space-float" data-space="saturn" aria-hidden="true" style="top: 42%; left: 7%; {{ $isRegister ? $registerTransforms['saturn'] : '' }}">
            <div class="saturn">
                <div class="saturn-core"></div>
                <div class="saturn-ring"></div>
            </div>
        </div>

        <div class="space-decoration space-float-slow" data-space="voyager" aria-hidden="true" style="top: 10%; right: 12%; {{ $isRegister ? $registerTransforms['voyager'] : '' }}">
            <div class="voyager">
                <div class="voyager-antenna"></div>
                <div class="voyager-panel left"></div>
                <div class="voyager-panel right"></div>
                <div class="voyager-body"></div>
            </div>
        </div>

        <div class="space-decoration space-float" data-space="record" aria-hidden="true" style="bottom: 12%; left: 16%; {{ $isRegister ? $registerTransforms['record'] : '' }}">
            <div class="golden-record"></div>
        </div>

        <div class="space-decoration space-float-slow" data-space="rocket" aria-hidden="true" style="right: 12%; bottom: 10%; {{ $isRegister ? $registerTransforms['rocket'] : '' }}">
            <div class="rocket">
                <div class="rocket-body"></div>
                <div class="rocket-window"></div>
                <div class="rocket-fin left"></div>
                <div class="rocket-fin right"></div>
            </div>
        </div>

        <div class="space-decoration space-float" data-space="devices" aria-hidden="true" style="top: 49%; left: 17%; {{ $isRegister ? $registerTransforms['devices'] : '' }}">
            <div class="doodle-circle">
                <span class="doodle-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="13" height="10" rx="2"/><rect x="17" y="10" width="5" height="11" rx="1.5"/><path d="M5.5 20h6"/></svg></span>
            </div>
        </div>

        <div class="space-decoration space-float-slow" data-space="shopping" aria-hidden="true" style="top: 48%; right: 15%; {{ $isRegister ? $registerTransforms['shopping'] : '' }}">
            <div class="doodle-circle" style="background: var(--yellow);">
                <span class="doodle-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg></span>
            </div>
        </div>

        <div class="space-decoration space-float" data-space="star-two" aria-hidden="true" style="right: 25%; bottom: 18%; {{ $isRegister ? $registerTransforms['star-two'] : '' }}">
            <span class="star" style="font-size: 32px;">✧</span>
        </div>

        <div class="space-decoration space-float-slow" data-space="star-three" aria-hidden="true" style="left: 25%; bottom: 23%; {{ $isRegister ? $registerTransforms['star-three'] : '' }}">
            <span class="star" style="font-size: 25px;">✦</span>
        </div>

        <!-- AUTH CARD -->

        <section class="auth-card" id="authCard">
            <div id="authContent">
                <div class="brand-wrap">
                    <a href="{{ route('login') }}" class="brand" @if ($canSwitchToLogin) data-auth-switch="login" @endif>
                        <div class="brand-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v6c0 5-3.5 7.5-8 8-4.5-.5-8-3-8-8V7l8-4z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l2 2 4-4.5" />
                            </svg>
                        </div>
                        <div class="brand-meta">
                            <span class="brand-name">{{ config('sonex.product_name', 'SONEX') }}</span>
                            <span class="brand-tagline">Agentic Virtual Back-Office</span>
                        </div>
                    </a>
                </div>

                {{ $slot }}

                <p class="terms">
                    SONEX membantu freelancer &amp; kreator mengaudit brief, mendeteksi scope creep, dan menerbitkan addendum invoice dengan kendali penuh manusia (Human-in-the-Loop).
                </p>
            </div>
        </section>
    </main>
</body>
</html>
