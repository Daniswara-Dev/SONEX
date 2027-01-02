@component('layouts.guest', ['title' => 'Atur Ulang Kata Sandi', 'authPage' => 'reset'])
    <h1 class="auth-heading" tabindex="-1">Buat kata sandi baru</h1>
    <p class="auth-description">
        Atur kata sandi baru untuk akun SONEX Anda. Minimal 8 karakter.
    </p>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input
                class="form-input @error('email') is-invalid @enderror"
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $email) }}"
                placeholder="nama@domain.com"
                autocomplete="username"
                spellcheck="false"
                enterkeyhint="next"
                required
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p id="email-error" class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi Baru</label>
            <div class="input-wrap">
                <input
                    class="form-input has-toggle @error('password') is-invalid @enderror"
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Minimal 8 karakter"
                    autocomplete="new-password"
                    minlength="8"
                    enterkeyhint="next"
                    required
                    autofocus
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

        <div class="form-group">
            <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
            <div class="input-wrap">
                <input
                    class="form-input has-toggle"
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    placeholder="Ulangi kata sandi baru"
                    autocomplete="new-password"
                    minlength="8"
                    enterkeyhint="done"
                    required
                >
                <button
                    class="password-toggle"
                    type="button"
                    data-toggle="password_confirmation"
                    aria-label="Tampilkan konfirmasi kata sandi"
                    aria-pressed="false"
                >
                    <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                </button>
            </div>
        </div>

        <button class="primary-button" type="submit">Simpan Kata Sandi Baru</button>
    </form>

    <p class="switch-text">
        Ingat kata sandi lama?
        <a href="{{ route('login') }}" class="switch-button" data-auth-switch="login">
            Kembali ke Masuk
        </a>
    </p>
@endcomponent
