<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Masuk Admin | {{ config('app.name', 'SIPKBS') }}</title>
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

        <section class="form-panel" aria-labelledby="login-title">
            <div class="login-card">
                <header class="login-heading">
                    <a class="login-brand" href="{{ route('home') }}" aria-label="Bali Sunaran, Jasa Kuras Limbah">
                        <img class="brand-mark" src="{{ asset('images/logo.png') }}" alt="" aria-hidden="true">
                        <span><strong>Bali Sunaran</strong><small>Jasa Kuras Limbah</small></span>
                    </a>
                    <h2 id="login-title">Selamat datang kembali</h2>
                    <p>Masuk untuk mengelola keuangan Bali Sunaran.</p>
                </header>

                @if (session('status'))
                    <div class="login-alert login-alert--success" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->has('login'))
                    <div class="login-alert" role="alert" aria-live="assertive">{{ $errors->first('login') }}</div>
                @endif
                @if ($errors->has('password'))
                    <div class="login-alert" role="alert">{{ $errors->first('password') }}</div>
                @endif

                <form class="login-form" method="POST" action="{{ route('login.store') }}" novalidate>
                    @csrf
                    <div class="login-field">
                        <label class="form-label" for="login">Email atau Username Admin</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true"><x-admin.icon name="user" size="md" /></span>
                            <input class="form-control @error('login') is-invalid @enderror" id="login" name="login" type="text" value="{{ old('login') }}" placeholder="admin@balisunaran.id" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus aria-describedby="login-feedback">
                        </div>
                        <div class="invalid-feedback {{ $errors->has('login') ? 'd-block' : '' }}" id="login-feedback">{{ $errors->first('login') ?: 'Email atau username wajib diisi.' }}</div>
                    </div>

                    <div class="login-field">
                        <label class="form-label" for="password">Kata Sandi</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true"><x-admin.icon name="lock" size="md" /></span>
                            <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required aria-describedby="password-feedback">
                            <button class="password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="password">
                                <x-admin.icon name="eye" size="md" class="eye-open d-none" />
                                <x-admin.icon name="eye-off" size="md" class="eye-closed" />
                            </button>
                        </div>
                        <div class="invalid-feedback {{ $errors->has('password') ? 'd-block' : '' }}" id="password-feedback">{{ $errors->first('password') ?: 'Kata sandi wajib diisi.' }}</div>
                    </div>

                    <div class="login-meta-row">
                        <div class="remember-check">
                            <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">Ingat saya</label>
                        </div>
                        <a class="login-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                    </div>
                    <button class="login-button" type="submit">Masuk ke Sistem <x-admin.icon name="arrow-right" size="sm" /></button>
                </form>

                <div class="access-note"><x-admin.icon name="shield-check" size="sm" /> Akses terbatas untuk Admin Bali Sunaran</div>
            </div>
            <footer class="mobile-footer">© {{ now()->year }} SIPKBS · Bali Sunaran</footer>
        </section>
    </main>
</body>
</html>
