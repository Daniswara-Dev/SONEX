@component('layouts.guest', ['title' => 'Daftar Akun', 'authPage' => 'register'])
    <h1 class="auth-heading" tabindex="-1">Buat akun freelancer</h1>
    <p class="auth-description">
        Atur minimum biaya add-on fixed-price Anda; detail kategori pricing bisa disesuaikan kapan saja di Pricing &amp; Privasi.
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
                @php
                    $oldMinimumAddon = old('minimum_addon_fee', 250000);
                    $formattedMinimumAddon = is_numeric($oldMinimumAddon)
                        ? number_format(max(0, (int) $oldMinimumAddon), 0, ',', '.')
                        : (string) $oldMinimumAddon;
                @endphp
                <label class="form-label" for="minimum_addon_fee">Minimum Add-On (Rp)</label>
                <input
                    class="form-input is-numeric @error('minimum_addon_fee') is-invalid @enderror"
                    id="minimum_addon_fee"
                    name="minimum_addon_fee"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    data-idr-input
                    data-idr-max="50000000"
                    value="{{ $formattedMinimumAddon }}"
                    enterkeyhint="next"
                    @error('minimum_addon_fee') aria-invalid="true" aria-describedby="minimum-addon-fee-error" @enderror
                >
                @error('minimum_addon_fee')
                    <p id="minimum-addon-fee-error" class="form-error">{{ $message }}</p>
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
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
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
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg><svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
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
