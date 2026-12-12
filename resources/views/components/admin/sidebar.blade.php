<aside class="admin-sidebar" aria-label="Navigasi utama">
    <a class="admin-brand" href="{{ route('admin.index') }}">
        <img class="admin-brand__mark" src="{{ asset('images/logo.png') }}" alt="" aria-hidden="true">
        <span><strong>Bali Sunaran</strong><small>Pengelolaan Keuangan</small></span>
    </a>

    <p class="sidebar-label">Menu Utama</p>
    <nav class="sidebar-nav">
        <a class="{{ request()->routeIs('admin.index') ? 'is-active' : '' }}" href="{{ route('admin.index') }}"><span class="nav-icon">▦</span>Dashboard</a>
        <a class="{{ request()->routeIs('admin.pekerjaan.*', 'admin.pembayaran.*', 'admin.pengeluaran.*', 'admin.pendanaan.*', 'admin.transfer-kas-bank.*') ? 'is-active' : '' }}" href="{{ route('admin.pekerjaan.index') }}"><span class="nav-icon">⌁</span>Pencatatan Transaksi</a>
        <a class="{{ request()->routeIs('admin.riwayat.*') ? 'is-active' : '' }}" href="{{ route('admin.riwayat.index') }}"><span class="nav-icon">◷</span>Riwayat Transaksi</a>
        <a class="{{ request()->routeIs('admin.jurnal.*') ? 'is-active' : '' }}"href="{{ route('admin.jurnal.index') }}"><span class="nav-icon">▤</span>Jurnal Umum</a>
        <a class="{{ request()->routeIs('admin.laporan.*') ? 'is-active' : '' }}"href="{{ route('admin.laporan.index') }}"><span class="nav-icon">⌁</span>Laporan Keuangan</a>
        <a class="{{ request()->routeIs('admin.pengaturan.*') ? 'is-active' : '' }}" href="{{ route('admin.pengaturan.index') }}"><span class="nav-icon">⚙</span>Pengaturan</a>
    </nav>

    <section class="sidebar-help">
        <span class="help-icon">▤</span>
        <strong>Butuh bantuan?</strong>
        <p>Panduan penggunaan sistem tersedia untuk Anda.</p>
        <a href="{{ route('admin.panduan') }}">Lihat Panduan</a>
    </section>

    <div class="sidebar-user">
        <span class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}</span>
        <span><strong>{{ auth()->user()->name ?? 'Admin' }}</strong><small>Administrator</small></span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button aria-label="Keluar" title="Keluar">⇥</button>
        </form>
    </div>
</aside>
