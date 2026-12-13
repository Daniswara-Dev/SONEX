@component('layouts.guest', ['title' => 'Daftar Akun', 'authPage' => 'register'])
    <h1 class="auth-heading" tabindex="-1">Buat akun freelancer</h1>
    <p class="auth-description">
        Atur tarif dasar Anda untuk membantu agen menghitung biaya add-on secara akurat.
    </p>

    <form method="POST" action="{{ route('register.store') }}">
        @csrf

        <div class="form-group">
            <label class="form-label" for="name">Nama Lengkap</label>
            <input
                class="form-input @error('name') is-invalid @enderror"
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                placeholder="Raka Pratama"
                autocomplete="name"
                enterkeyhint="next"
                required
                autofocus
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <p id="name-error" class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <input
                class="form-input @error('email') is-invalid @enderror"
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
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

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="profession">Profesi / Bidang</label>
                <input
                    class="form-input @error('profession') is-invalid @enderror"
                    id="profession"
                    name="profession"
                    type="text"
                    value="{{ old('profession') }}"
                    placeholder="UI/UX Designer"
                    autocomplete="organization-title"
                    enterkeyhint="next"
                    @error('profession') aria-invalid="true" aria-describedby="profession-error" @enderror
                >
                @error('profession')
                    <p id="profession-error" class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="hourly_rate">Rate / Jam (Rp)</label>
                <input
                    class="form-input is-numeric @error('hourly_rate') is-invalid @enderror"
                    id="hourly_rate"
                    name="hourly_rate"
                    type="number"
                    inputmode="numeric"
                    min="10000"
                    max="50000000"
                    step="10000"
                    value="{{ old('hourly_rate', 150000) }}"
                    enterkeyhint="next"
                    required
                    @error('hourly_rate') aria-invalid="true" aria-describedby="hourly-rate-error" @enderror
                >
                @error('hourly_rate')
                    <p id="hourly-rate-error" class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="password">Kata Sandi</label>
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

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Konfirmasi Sandi</label>
                <div class="input-wrap">
                    <input
                        class="form-input has-toggle"
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        placeholder="Ulangi kata sandi"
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
                        <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                    </button>
                </div>
            </div>
        </div>

        <button class="primary-button" type="submit">Daftar &amp; Masuk</button>
    </form>

    <p class="switch-text">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="switch-button" data-auth-switch="login">
            Masuk di sini
        </a>
    </p>
@endcomponent
