@component('layouts.guest', ['title' => 'Lupa Kata Sandi', 'authPage' => 'forgot'])
    <h1 class="auth-heading" tabindex="-1">Lupa kata sandi?</h1>
    <p class="auth-description">
        Masukkan email akun SONEX Anda. Kami akan mengirim tautan atur ulang sekali pakai (hanya mengubah sandi akun SONEX, bukan sandi akun email/Google Anda).
    </p>

    @if (session('status'))
        <div class="auth-alert is-success" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="email">Email Akun SONEX</label>
            <input
                class="form-input @error('email') is-invalid @enderror"
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                placeholder="nama@domain.com"
                autocomplete="username"
                spellcheck="false"
                enterkeyhint="done"
                required
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p id="email-error" class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <button class="primary-button" type="submit">Kirim Tautan Reset</button>
    </form>

    <p class="switch-text">
        Sudah ingat kata sandi?
        <a href="{{ route('login') }}" class="switch-button" data-auth-switch="login">
            Kembali ke Masuk
        </a>
    </p>
@endcomponent
