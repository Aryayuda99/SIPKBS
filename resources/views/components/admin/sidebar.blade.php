<aside class="admin-sidebar" aria-label="Navigasi utama">
    <a class="admin-brand" href="{{ route('admin.index') }}">
        <img class="admin-brand__mark" src="{{ asset('images/logo.png') }}" alt="" aria-hidden="true">
        <span><strong>Bali Sunaran</strong><small>Pengelolaan Keuangan</small></span>
    </a>

    <p class="sidebar-label">Menu Utama</p>
    @php
        $isDashboard = request()->routeIs('admin.index');
        $isPelanggan = request()->routeIs('admin.pelanggan.*');
        $isTransaksi = request()->routeIs('admin.pekerjaan.*', 'admin.pembayaran.*', 'admin.pengeluaran.*', 'admin.pendanaan.*');
        $isTransfer = request()->routeIs('admin.transfer.*', 'admin.transfer-kas-bank.*');
        $isRiwayat = request()->routeIs('admin.riwayat.*');
        $isJurnal = request()->routeIs('admin.jurnal.*');
        $isLaporan = request()->routeIs('admin.laporan.*');
        $isPengaturan = request()->routeIs('admin.pengaturan.*');
    @endphp
    <nav class="sidebar-nav">
        <a class="{{ $isDashboard ? 'is-active' : '' }}" href="{{ route('admin.index') }}"><span class="nav-icon"><x-admin.icon name="layout-dashboard" size="nav" :class="$isDashboard ? 'icon-active-fill' : ''" /></span>Dashboard</a>
        <a class="{{ $isPelanggan ? 'is-active' : '' }}" href="{{ route('admin.pelanggan.index') }}"><span class="nav-icon"><x-admin.icon name="users" size="nav" :class="$isPelanggan ? 'icon-active-bold' : ''" /></span>Pelanggan</a>
        <a class="{{ $isTransaksi ? 'is-active' : '' }}" href="{{ route('admin.pekerjaan.index') }}"><span class="nav-icon"><x-admin.icon name="clipboard-list" size="nav" :class="$isTransaksi ? 'icon-active-fill' : ''" /></span>Pencatatan Transaksi</a>
        <a class="{{ $isTransfer ? 'is-active' : '' }}" href="{{ route('admin.transfer.index') }}"><span class="nav-icon"><x-admin.icon name="arrow-left-right" size="nav" :class="$isTransfer ? 'icon-active-bold' : ''" /></span>Transfer Dana</a>
        <a class="{{ $isRiwayat ? 'is-active' : '' }}" href="{{ route('admin.riwayat.index') }}"><span class="nav-icon"><x-admin.icon name="history" size="nav" :class="$isRiwayat ? 'icon-active-fill' : ''" /></span>Riwayat Transaksi</a>
        <a class="{{ $isJurnal ? 'is-active' : '' }}" href="{{ route('admin.jurnal.index') }}"><span class="nav-icon"><x-admin.icon name="book-open" size="nav" :class="$isJurnal ? 'icon-active-fill' : ''" /></span>Jurnal Umum</a>
        <a class="{{ $isLaporan ? 'is-active' : '' }}" href="{{ route('admin.laporan.index') }}"><span class="nav-icon"><x-admin.icon name="chart-no-axes-combined" size="nav" :class="$isLaporan ? 'icon-active-bold' : ''" /></span>Laporan Keuangan</a>
        <a class="{{ $isPengaturan ? 'is-active' : '' }}" href="{{ route('admin.pengaturan.index') }}"><span class="nav-icon"><x-admin.icon name="settings" size="nav" :class="$isPengaturan ? 'icon-active-fill' : ''" /></span>Pengaturan</a>
    </nav>

    <div class="sidebar-user">
        <span class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}</span>
        <span><strong>{{ auth()->user()->name ?? 'Admin' }}</strong><small>Administrator</small></span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button aria-label="Keluar" title="Keluar"><x-admin.icon name="log-out" size="md" /></button>
        </form>
    </div>
</aside>
