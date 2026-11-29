<aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
    <div class="sidebar-brand">
        <a class="brand-lockup" href="{{ route('admin.index') }}" aria-label="Bali Sunaran — Dashboard">
            <span class="brand-mark">BS</span>
            <span><strong>Bali Sunaran</strong><small>Pengelolaan Keuangan</small></span>
        </a>
        <button class="btn-close btn-close-white d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Tutup menu"></button>
    </div>

    <nav class="sidebar-nav" aria-label="Menu utama">
        <p class="sidebar-label" id="adminSidebarLabel">Menu Utama</p>
        <a class="sidebar-link is-active" href="{{ route('admin.index') }}" aria-current="page"><x-admin.icon name="grid"/><span>Dashboard</span></a>
        <a class="sidebar-link" href="#"><x-admin.icon name="edit"/><span>Pencatatan Transaksi</span></a>
        <a class="sidebar-link" href="#"><x-admin.icon name="history"/><span>Riwayat Transaksi</span></a>
        <a class="sidebar-link" href="#"><x-admin.icon name="journal"/><span>Jurnal Umum</span></a>
        <a class="sidebar-link" href="#"><x-admin.icon name="chart"/><span>Laporan Keuangan</span></a>
        <a class="sidebar-link" href="#"><x-admin.icon name="settings"/><span>Pengaturan</span></a>
    </nav>

    <div class="sidebar-bottom">
        <section class="help-card" aria-label="Bantuan">
            <span class="help-card__icon"><x-admin.icon name="help"/></span>
            <strong>Butuh bantuan?</strong>
            <p>Panduan penggunaan sistem tersedia untuk Anda.</p>
            <a href="#">Lihat Panduan <x-admin.icon name="chevron"/></a>
        </section>
        <div class="sidebar-profile">
            <span class="avatar avatar--sidebar">AS</span>
            <span class="profile-copy"><strong>Admin</strong><small>Administrator</small></span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout-button" type="submit" aria-label="Logout"><x-admin.icon name="logout"/></button>
            </form>
        </div>
    </div>
</aside>
