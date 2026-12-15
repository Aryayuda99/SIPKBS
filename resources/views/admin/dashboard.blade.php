@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <section class="dashboard-welcome" aria-labelledby="welcome-title">
        <div>
            <h2 id="welcome-title">Selamat pagi, Admin</h2>
            <p>Berikut ringkasan keuangan usaha Anda hari ini.</p>
        </div>
        <div class="period-switch" role="group" aria-label="Filter periode">
            <button type="button" class="is-selected" aria-pressed="true">Bulan Ini</button>
            <button type="button" aria-pressed="false">Tahun Ini</button>
        </div>
    </section>

    <section class="stat-grid" aria-label="Statistik keuangan">
        <article class="stat-card"><span class="stat-icon stat-icon--green"><x-admin.icon name="trending-up" size="lg" /></span><div class="stat-detail"><p>Total Pemasukan</p><strong>Rp28.750.000</strong><small class="stat-change stat-change--up"><x-admin.icon name="trending-up" size="xs" /> +12,5% <span>dari bulan lalu</span></small></div></article>
        <article class="stat-card"><span class="stat-icon stat-icon--red"><x-admin.icon name="trending-down" size="lg" /></span><div class="stat-detail"><p>Total Pengeluaran</p><strong>Rp12.350.000</strong><small class="stat-change stat-change--down"><x-admin.icon name="trending-up" size="xs" /> +4,2% <span>dari bulan lalu</span></small></div></article>
        <article class="stat-card"><span class="stat-icon stat-icon--blue"><x-admin.icon name="wallet" size="lg" /></span><div class="stat-detail"><p>Laba Bersih</p><strong>Rp16.400.000</strong><small class="stat-change stat-change--up"><x-admin.icon name="trending-up" size="xs" /> +18,3% <span>dari bulan lalu</span></small></div></article>
        <article class="stat-card"><span class="stat-icon stat-icon--orange"><x-admin.icon name="banknote" size="lg" /></span><div class="stat-detail"><p>Saldo Kas Tunai</p><strong>Rp8.950.000</strong><small>Akun 101</small></div></article>
        <article class="stat-card"><span class="stat-icon stat-icon--navy"><x-admin.icon name="landmark" size="lg" /></span><div class="stat-detail"><p>Saldo Bank Operasional</p><strong>Rp24.650.000</strong><small>Akun 102</small></div></article>
    </section>

    <section class="overview-grid" aria-label="Ikhtisar keuangan dan pekerjaan">
        <article class="panel chart-panel">
            <header class="panel-heading">
                <div><h2>Arus Pemasukan &amp; Pengeluaran</h2><p>Perbandingan keuangan 6 bulan terakhir</p></div>
                <label class="visually-hidden" for="chart-period">Periode grafik</label>
                <select class="period-select" id="chart-period"><option>6 Bulan</option><option>12 Bulan</option></select>
            </header>
            <div class="chart-legend"><span><i class="legend-dot legend-dot--blue"></i>Pemasukan</span><span><i class="legend-dot legend-dot--orange"></i>Pengeluaran</span></div>
            <div class="bar-chart" role="img" aria-label="Grafik batang pemasukan dan pengeluaran Januari hingga Juni. Seluruh nilai merupakan data contoh.">
                <div class="chart-y-axis"><span>30 jt</span><span>20 jt</span><span>10 jt</span><span>0</span></div>
                <div class="chart-plot">
                    @foreach ([['Jan', 43, 36], ['Feb', 61, 48], ['Mar', 52, 41], ['Apr', 76, 53], ['Mei', 66, 49], ['Jun', 91, 59]] as [$month, $income, $expense])
                        <div class="chart-month"><div class="bar-pair"><span class="chart-bar chart-bar--income" style="--bar-height: {{ $income }}%"></span><span class="chart-bar chart-bar--expense" style="--bar-height: {{ $expense }}%"></span></div><span>{{ $month }}</span></div>
                    @endforeach
                </div>
            </div>
        </article>

        <article class="panel work-panel">
            <header class="panel-heading"><div><h2>Ringkasan Pekerjaan</h2><p>Juni 2025</p></div><span class="panel-icon"><x-admin.icon name="clipboard-list" size="md" /></span></header>
            <div class="work-summary"><div class="work-total"><strong>24</strong><span>Total</span></div><div class="work-status"><p><i class="legend-dot legend-dot--orange"></i>Dipesan <strong>6</strong></p><p><i class="legend-dot legend-dot--green"></i>Selesai <strong>18</strong></p></div></div>
            <footer class="work-footer"><span><strong>+14%</strong> dari bulan lalu</span><a href="{{ route('admin.pekerjaan.index') }}">Lihat pekerjaan <x-admin.icon name="chevron-right" size="xs" /></a></footer>
        </article>
    </section>

    <section class="activity-grid" aria-label="Aktivitas terbaru">
        <article class="panel activity-panel">
            <header class="panel-heading"><div><h2>Pekerjaan Terbaru</h2><p>Pekerjaan yang baru ditambahkan</p></div><a href="{{ route('admin.pekerjaan.index') }}" class="panel-link">Lihat Semua <x-admin.icon name="chevron-right" size="xs" /></a></header>
            <div class="work-list">
                @foreach ([['I Wayan Suardika', 'PKJ-2025-084', 'Rp1.500.000', 'Dipesan'], ['Ni Made Ariani', 'PKJ-2025-083', 'Rp2.250.000', 'Selesai'], ['Hotel Puri Sanur', 'PKJ-2025-082', 'Rp4.500.000', 'Dipesan'], ['Komang Adnyana', 'PKJ-2025-081', 'Rp1.250.000', 'Selesai']] as [$customer, $code, $amount, $status])
                    <div class="work-row"><span class="row-icon"><x-admin.icon name="clipboard-list" size="sm" /></span><div class="row-description"><strong>{{ $customer }}</strong><small>{{ $code }} · Jasa Kuras Limbah</small></div><div class="row-trailing"><strong>{{ $amount }}</strong><span class="status-pill {{ $status === 'Selesai' ? 'status-pill--done' : 'status-pill--ordered' }}">{{ $status }}</span></div></div>
                @endforeach
            </div>
        </article>

        <article class="panel activity-panel">
            <header class="panel-heading"><div><h2>Transaksi Terbaru</h2><p>Aktivitas keuangan terkini</p></div><a href="{{ route('admin.riwayat.index') }}" class="panel-link">Lihat Semua <x-admin.icon name="chevron-right" size="xs" /></a></header>
            <div class="transaction-list">
                @foreach ([['down', 'Pembelian solar armada', '18 Jun 2025', 'Kas Tunai', '−Rp450.000', 'out'], ['up', 'Pembayaran PKJ-2025-083', '17 Jun 2025', 'Bank Operasional', '+Rp2.250.000', 'in'], ['down', 'Servis berkala armada', '16 Jun 2025', 'Bank Operasional', '−Rp850.000', 'out'], ['up', 'Pembayaran PKJ-2025-081', '15 Jun 2025', 'Kas Tunai', '+Rp1.250.000', 'in']] as [$direction, $name, $date, $account, $amount, $type])
                    <div class="transaction-row"><span class="transaction-icon {{ $type === 'in' ? 'transaction-icon--in' : 'transaction-icon--out' }}"><x-admin.icon :name="$direction === 'up' ? 'trending-up' : 'trending-down'" size="sm" /></span><div class="row-description"><strong>{{ $name }}</strong><small>{{ $date }} · {{ $account }}</small></div><strong class="transaction-amount transaction-amount--{{ $type }}">{{ $amount }}</strong></div>
                @endforeach
            </div>
        </article>
    </section>
    <p class="dashboard-demo-note">Tampilan pratinjau — seluruh angka dan aktivitas pada dashboard ini adalah data contoh.</p>
@endsection
