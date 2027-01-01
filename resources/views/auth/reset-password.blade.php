<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Reset Kata Sandi | {{ config('app.name', 'SIPKBS') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}?v=1">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="brand-panel" aria-label="Tentang Bali Sunaran">
            <img class="brand-panel__image" src="{{ asset('images/barong.png') }}" alt="Barong Bali" fetchpriority="high">
            <div class="brand-panel__glow"></div>
            <div class="brand-copy">
                <h1>Keuangan usaha lebih <em>tertata</em> dalam satu sistem.</h1>
            </div>

            <footer class="brand-footer">
                <span>© {{ now()->year }} Bali Sunaran</span>
                <span class="brand-footer__credit">Dibuat dengan <x-admin.icon name="heart" size="xs" class="brand-footer__heart" /> oleh Kelompok 3.</span>
            </footer>
        </section>

        <section class="form-panel" aria-labelledby="reset-title">
            <div class="login-card">
                <header class="login-heading">
                    <a class="login-brand" href="{{ route('home') }}" aria-label="Bali Sunaran, Jasa Kuras Limbah">
                        <img class="brand-mark" src="{{ asset('images/logo.png') }}" alt="" aria-hidden="true">
                        <span><strong>Bali Sunaran</strong><small>Jasa Kuras Limbah</small></span>
                    </a>
                    <h2 id="reset-title">Buat kata sandi baru</h2>
                    <p>Masukkan kata sandi baru minimal 8 karakter untuk akun admin Anda.</p>
                </header>

                @if ($errors->any())
                    <div class="login-alert" role="alert" aria-live="assertive">{{ $errors->first() }}</div>
                @endif

                <form class="login-form" method="POST" action="{{ route('password.update') }}" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="login-field">
                        <label class="form-label" for="email">Email Admin</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true"><x-admin.icon name="user" size="md" /></span>
                            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $email) }}" placeholder="admin@balisunaran.id" autocomplete="email" required aria-describedby="email-feedback">
                        </div>
                        <div class="invalid-feedback {{ $errors->has('email') ? 'd-block' : '' }}" id="email-feedback">{{ $errors->first('email') ?: 'Email admin wajib diisi.' }}</div>
                    </div>

                    <div class="login-field">
                        <label class="form-label" for="password">Kata Sandi Baru</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true"><x-admin.icon name="lock" size="md" /></span>
                            <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required aria-describedby="password-feedback">
                            <button class="password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="password">
                                <x-admin.icon name="eye" size="md" class="eye-open d-none" />
                                <x-admin.icon name="eye-off" size="md" class="eye-closed" />
                            </button>
                        </div>
                        <div class="invalid-feedback {{ $errors->has('password') ? 'd-block' : '' }}" id="password-feedback">{{ $errors->first('password') ?: 'Kata sandi baru wajib diisi.' }}</div>
                    </div>

                    <div class="login-field">
                        <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true"><x-admin.icon name="lock" size="md" /></span>
                            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi baru" autocomplete="new-password" required>
                        </div>
                    </div>

                    <button class="login-button" type="submit">Simpan Kata Sandi Baru <x-admin.icon name="arrow-right" size="sm" /></button>
                </form>

                <div class="login-meta-row" style="justify-content:center; margin-top:18px;">
                    <a class="login-link" href="{{ route('login') }}"><x-admin.icon name="arrow-left" size="xs" /> Kembali ke halaman masuk</a>
                </div>
            </div>
            <footer class="mobile-footer">© {{ now()->year }} SIPKBS · Bali Sunaran</footer>
        </section>
    </main>
</body>
</html>
