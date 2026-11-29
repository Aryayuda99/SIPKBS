<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Masuk Admin | {{ config('app.name', 'SIPKBS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="brand-panel" aria-label="Tentang Bali Sunaran">
            <div class="brand-panel__glow"></div>

            <div class="brand-topline">
                <a class="brand-lockup" href="{{ url('/') }}" aria-label="Bali Sunaran">
                    <span class="brand-mark" aria-hidden="true">BS</span>
                    <span>
                        <strong>Bali Sunaran</strong>
                        <small>Jasa Kuras Limbah</small>
                    </span>
                </a>
                <span class="brand-location"><span class="location-dot"></span>SISTEM KEUANGAN</span>
            </div>

            <div class="brand-copy">
                <span class="eyebrow eyebrow--light"><span></span>SIPKBS · PORTAL ADMIN</span>
                <h1>Keuangan usaha lebih <em>tertata</em> dalam satu sistem.</h1>
                <p>Kelola pekerjaan, transaksi, jurnal, dan laporan keuangan Bali Sunaran secara praktis dan akurat.</p>

                <div class="brand-features" aria-label="Fitur SIPKBS">
                    <div class="feature-card">
                        <span class="feature-icon" aria-hidden="true">✓</span>
                        <span><strong>Pencatatan terintegrasi</strong><small>Transaksi otomatis terhubung ke jurnal</small></span>
                    </div>
                    <div class="feature-card">
                        <span class="feature-icon" aria-hidden="true">✓</span>
                        <span><strong>Laporan selalu terpantau</strong><small>Kas dan bank tersaji terpisah</small></span>
                    </div>
                </div>
            </div>

            <footer class="brand-footer">
                <span>© {{ now()->year }} Bali Sunaran</span>
                <span>Sistem Informasi Pengelolaan Keuangan</span>
            </footer>
        </section>

        <section class="form-panel" aria-labelledby="login-title">
            <div class="mobile-brand">
                <span class="brand-mark" aria-hidden="true">BS</span>
                <span class="brand-lockup">
                    <span><strong>Bali Sunaran</strong><small>SIPKBS · Portal Admin</small></span>
                </span>
            </div>

            <div class="login-card">
                <header class="login-heading">
                    <span class="eyebrow"><span></span>PORTAL ADMIN</span>
                    <h2 id="login-title">Selamat datang kembali</h2>
                    <p>Masuk untuk mengelola keuangan Bali Sunaran.</p>
                </header>

                @if ($errors->has('login'))
                    <div class="login-alert" role="alert" aria-live="assertive">
                        {{ $errors->first('login') }}
                    </div>
                @endif

                @if ($errors->has('password'))
                    <div class="login-alert" role="alert">{{ $errors->first('password') }}</div>
                @endif

                <form class="login-form" method="POST" action="{{ route('login.store') }}" novalidate>
                    @csrf

                    <div class="login-field">
                        <label class="form-label" for="login">Username atau Email</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M4 20h16M6 20V5h9v15M15 10h3v10M9 8h3m-3 4h3m-3 4h3" /></svg>
                            </span>
                            <input
                                class="form-control @error('login') is-invalid @enderror"
                                id="login"
                                name="login"
                                type="text"
                                value="{{ old('login') }}"
                                placeholder="Masukkan username atau email"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                required
                                autofocus
                                aria-describedby="login-feedback"
                            >
                        </div>
                        <div class="invalid-feedback {{ $errors->has('login') ? 'd-block' : '' }}" id="login-feedback">
                            {{ $errors->first('login') ?: 'Username atau email wajib diisi.' }}
                        </div>
                    </div>

                    <div class="login-field">
                        <label class="form-label" for="password">Kata Sandi</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M12 3.5 14 5l2.5-.2.8 2.4 2 1.4-.8 2.4.8 2.4-2 1.4-.8 2.4L14 17.6 12 19l-2-1.4-2.5.2-.8-2.4-2-1.4.8-2.4-.8-2.4 2-1.4.8-2.4 2.5.2L12 3.5Z"/><circle cx="12" cy="11.3" r="2.7"/></svg>
                            </span>
                            <input
                                class="form-control @error('password') is-invalid @enderror"
                                id="password"
                                name="password"
                                type="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                                aria-describedby="password-feedback"
                            >
                            <button class="password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="password">
                                <svg class="eye-open" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                <svg class="eye-closed d-none" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 3 18 18M10.6 6.2A9.8 9.8 0 0 1 12 6c6.1 0 9.5 6 9.5 6a15 15 0 0 1-3.1 3.5M6.2 6.2C3.8 7.8 2.5 12 2.5 12s3.4 6 9.5 6c1 0 2-.2 2.8-.5"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                            </button>
                        </div>
                        <div class="invalid-feedback {{ $errors->has('password') ? 'd-block' : '' }}" id="password-feedback">
                            {{ $errors->first('password') ?: 'Kata sandi wajib diisi.' }}
                        </div>
                    </div>

                    <div class="remember-check">
                        <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))>
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>

                    <button class="login-button" type="submit">Masuk ke Sistem <span aria-hidden="true">›</span></button>
                </form>

                <div class="access-note"><span aria-hidden="true">✓</span> Akses terbatas untuk Admin Bali Sunaran</div>
            </div>

            <footer class="mobile-footer">© {{ now()->year }} SIPKBS · Bali Sunaran</footer>
        </section>
    </main>
</body>
</html>
