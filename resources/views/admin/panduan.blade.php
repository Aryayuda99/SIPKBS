@extends('layouts.admin')

@section('title', 'Panduan Penggunaan | Admin Bali Sunaran')
@section('heading', 'Panduan Penggunaan')
@section('description', 'Ringkasan menu dan fungsi utama SIPKBS.')
@section('current', 'Panduan')

@section('content')
<style>
    .guide-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .guide-card { display: flex; align-items: flex-start; gap: 14px; padding: 20px; border: 1px solid #e5eaf1; border-radius: 12px; background: #fff; }
    .guide-card__icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 10px; background: #edf3ff; color: #2864dc; font-size: 17px; }
    .guide-card h2 { margin: 1px 0 6px; color: #263750; font-size: 14.5px; }
    .guide-card p { margin: 0; color: #667085; font-size: 12.5px; line-height: 1.6; }
    .guide-card a { display: inline-flex; align-items: center; gap: 5px; margin-top: 11px; color: #2864dc; font-size: 11.5px; font-weight: 700; text-decoration: none; }
    .guide-card a:hover { text-decoration: underline; }
    @media (max-width: 760px) { .guide-grid { grid-template-columns: 1fr; } }
</style>

<div class="guide-grid">
    <article class="guide-card">
        <span class="guide-card__icon" aria-hidden="true"><x-admin.icon name="layout-dashboard" size="lg" /></span>
        <div><h2>Dashboard</h2><p>Lihat ringkasan kondisi keuangan dan aktivitas usaha.</p><a href="{{ route('admin.index') }}">Buka Dashboard <x-admin.icon name="arrow-right" size="xs" /></a></div>
    </article>
    <article class="guide-card">
        <span class="guide-card__icon" aria-hidden="true"><x-admin.icon name="clipboard-list" size="lg" /></span>
        <div><h2>Pencatatan Transaksi</h2><p>Kelola pencatatan pekerjaan, pembayaran, pengeluaran, pendanaan, dan transfer kas atau bank.</p><a href="{{ route('admin.pekerjaan.index') }}">Buka Pencatatan Transaksi <x-admin.icon name="arrow-right" size="xs" /></a></div>
    </article>
    <article class="guide-card">
        <span class="guide-card__icon" aria-hidden="true"><x-admin.icon name="history" size="lg" /></span>
        <div><h2>Riwayat Transaksi</h2><p>Tinjau kembali transaksi yang sudah tercatat.</p><a href="{{ route('admin.riwayat.index') }}">Buka Riwayat Transaksi <x-admin.icon name="arrow-right" size="xs" /></a></div>
    </article>
    <article class="guide-card">
        <span class="guide-card__icon" aria-hidden="true"><x-admin.icon name="book-open" size="lg" /></span>
        <div><h2>Jurnal Umum</h2><p>Lihat jurnal yang terbentuk dari pencatatan keuangan.</p><a href="{{ route('admin.jurnal.index') }}">Buka Jurnal Umum <x-admin.icon name="arrow-right" size="xs" /></a></div>
    </article>
    <article class="guide-card">
        <span class="guide-card__icon" aria-hidden="true"><x-admin.icon name="chart-no-axes-combined" size="lg" /></span>
        <div><h2>Laporan Keuangan</h2><p>Tinjau laporan keuangan dan gunakan pilihan ekspor yang tersedia.</p><a href="{{ route('admin.laporan.index') }}">Buka Laporan Keuangan <x-admin.icon name="arrow-right" size="xs" /></a></div>
    </article>
    <article class="guide-card">
        <span class="guide-card__icon" aria-hidden="true"><x-admin.icon name="settings" size="lg" /></span>
        <div><h2>Pengaturan</h2><p>Kelola informasi akun admin dan nilai default biaya otomatis.</p><a href="{{ route('admin.pengaturan.index') }}">Buka Pengaturan <x-admin.icon name="arrow-right" size="xs" /></a></div>
    </article>
</div>
@endsection
