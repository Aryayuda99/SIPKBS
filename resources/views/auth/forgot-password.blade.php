<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Lupa Kata Sandi | {{ config('app.name', 'SIPKBS') }}</title>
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

        <section class="form-panel" aria-labelledby="forgot-title">
            <div class="login-card">
                <header class="login-heading">
                    <a class="login-brand" href="{{ route('home') }}" aria-label="Bali Sunaran, Jasa Kuras Limbah">
                        <img class="brand-mark" src="{{ asset('images/logo.png') }}" alt="" aria-hidden="true">
                        <span><strong>Bali Sunaran</strong><small>Jasa Kuras Limbah</small></span>
                    </a>
                    <h2 id="forgot-title">Lupa kata sandi</h2>
                    <p>Masukkan email admin terdaftar untuk menerima tautan reset kata sandi.</p>
                </header>

                @if (session('status'))
                    <div class="login-alert login-alert--success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->has('email'))
                    <div class="login-alert" role="alert" aria-live="assertive">{{ $errors->first('email') }}</div>
                @endif

                <form class="login-form" method="POST" action="{{ route('password.email') }}" novalidate>
                    @csrf
                    <div class="login-field">
                        <label class="form-label" for="email">Email Admin</label>
                        <div class="input-wrap">
                            <span class="input-icon" aria-hidden="true"><x-admin.icon name="user" size="md" /></span>
                            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="admin@balisunaran.id" autocomplete="email" autocapitalize="none" spellcheck="false" required autofocus aria-describedby="email-feedback">
                        </div>
                        <div class="invalid-feedback {{ $errors->has('email') ? 'd-block' : '' }}" id="email-feedback">{{ $errors->first('email') ?: 'Email admin wajib diisi.' }}</div>
                    </div>

                    <button class="login-button" type="submit">Kirim Tautan Reset <x-admin.icon name="arrow-right" size="sm" /></button>
                </form>

                <div class="login-meta-row" style="justify-content:center; margin-top:18px;">
                    <a class="login-link" href="{{ route('login') }}"><x-admin.icon name="arrow-left" size="xs" /> Kembali ke halaman masuk</a>
                </div>

                <div class="access-note"><x-admin.icon name="shield-check" size="sm" /> Tautan reset dikirim melalui layanan email terdaftar</div>
            </div>
            <footer class="mobile-footer">© {{ now()->year }} SIPKBS · Bali Sunaran</footer>
        </section>
    </main>
</body>
</html>
