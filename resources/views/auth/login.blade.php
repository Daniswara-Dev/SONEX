@component('layouts.guest', ['title' => 'Masuk', 'authPage' => 'login'])
    <h1 class="auth-heading" tabindex="-1">Masuk ke Workspace</h1>
    <p class="auth-description">
        Kelola kontrak proyek, pantau scope creep, dan setujui invoice add-on.
    </p>

    @if (session('status'))
        <div class="auth-alert is-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input
                class="form-input @error('email') is-invalid @enderror"
                id="email"
                name="email"
                type="email"
                value="{{ old('email', app()->isLocal() ? 'demo@sonex.app' : '') }}"
                placeholder="nama@domain.com"
                autocomplete="username"
                spellcheck="false"
                enterkeyhint="next"
                required
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p id="email-error" class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <div class="input-wrap">
                <input
                    class="form-input has-toggle @error('password') is-invalid @enderror"
                    id="password"
                    name="password"
                    type="password"
                    value="{{ app()->isLocal() ? 'password' : '' }}"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    enterkeyhint="done"
                    required
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                >
                <button
                    class="password-toggle"
                    type="button"
                    data-toggle="password"
                    aria-label="Tampilkan kata sandi"
                    aria-pressed="false"
                >
                    <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                </button>
            </div>
            @error('password')
                <p id="password-error" class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-options">
            <label class="remember">
                <input type="checkbox" name="remember" @checked(old('remember'))>
                <span>Ingat saya</span>
            </label>
            <a href="{{ route('password.request') }}" class="forgot-link" data-auth-switch="forgot">
                Lupa kata sandi?
            </a>
        </div>

        <button class="primary-button" type="submit">Masuk</button>
    </form>

    @if (app()->isLocal())
        <div class="demo-box">
            <p class="demo-box-title">Akun Demo Lokal:</p>
            <p class="demo-box-creds">demo@sonex.app / password</p>
        </div>
    @endif

    <p class="switch-text">
        Belum punya akun?
        <a href="{{ route('register') }}" class="switch-button" data-auth-switch="register">
            Daftar sekarang
        </a>
    </p>
@endcomponent
