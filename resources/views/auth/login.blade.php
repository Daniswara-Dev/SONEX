@component('layouts.guest', ['title' => 'Masuk', 'authPage' => 'login'])
    <h1 class="auth-heading" tabindex="-1">Masuk ke Workspace</h1>
    <p class="auth-description">
        Kelola kontrak proyek, pantau scope creep, dan setujui invoice add-on.
    </p>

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
                    <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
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
