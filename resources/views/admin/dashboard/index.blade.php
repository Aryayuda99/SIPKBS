@extends('layouts.admin')

@section('title', 'Dashboard | Bali Sunaran')

@section('content')
    @php
        $formatRupiah = static fn (float|int|string $value): string => 'Rp'.number_format((float) $value, 0, ',', '.');
        $formatChange = static fn (?float $value): string => $value === null
            ? 'Belum ada data periode lalu'
            : ($value > 0 ? '+' : '').number_format($value, 1, ',', '.').'% dari periode lalu';
        $chartMaximum = max(1, (float) $chart->max(fn (array $item): float => max($item['income'], $item['expense'])));
        $chartScale = collect([1, 0.75, 0.5, 0.25, 0])->map(function (float $part) use ($chartMaximum): string {
            $amount = $chartMaximum * $part;

            return $amount >= 1000000
                ? number_format($amount / 1000000, 0, ',', '.').' jt'
                : number_format($amount / 1000, 0, ',', '.').' rb';
        });
        $bookedPercent = $jobs->total > 0 ? ($jobs->booked / $jobs->total) * 100 : 0;
    @endphp

    <div class="dashboard-heading-row">
        <div>
            <h2>Selamat {{ now()->hour < 11 ? 'pagi' : (now()->hour < 15 ? 'siang' : (now()->hour < 18 ? 'sore' : 'malam')) }}, {{ auth()->user()->name }}</h2>
            <p>Berikut ringkasan keuangan usaha Anda {{ $periodLabel }}.</p>
        </div>
        <div class="dashboard-period-controls">
            <nav class="period-switch" aria-label="Pilih periode ringkasan">
                <a class="{{ $range === 'month' ? 'is-active' : '' }}" href="{{ route('admin.index', ['range' => 'month', 'months' => $months]) }}">Bulan Ini</a>
                <a class="{{ $range === 'year' ? 'is-active' : '' }}" href="{{ route('admin.index', ['range' => 'year', 'months' => $months]) }}">Tahun Ini</a>
            </nav>
            <form class="period-month-form {{ $range === 'custom' ? 'is-active' : '' }}" method="GET" action="{{ route('admin.index') }}">
                <input type="hidden" name="range" value="custom">
                <input type="hidden" name="months" value="{{ $months }}">
                <select id="dashboard-period-month" name="period" aria-label="Pilih bulan tertentu" data-auto-submit>
                    <option value="" disabled @selected($range !== 'custom')>Per Bulan...</option>
                    @foreach ($monthOptions as $option)
                        <option value="{{ $option['value'] }}" @selected($selectedPeriod === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" size="xs" class="period-month-chevron" />
            </form>
        </div>
    </div>

    <section class="dashboard-kpis" aria-label="Ringkasan keuangan {{ $periodLabel }}">
        <article class="kpi-card">
            <span class="kpi-icon kpi-icon--green" aria-hidden="true"><x-admin.icon name="trending-up" size="lg" /></span>
            <div><p>Total Pemasukan</p><strong>{{ $formatRupiah($income) }}</strong><small class="trend {{ $incomeChange !== null && $incomeChange < 0 ? 'trend--down' : 'trend--up' }}">{{ $formatChange($incomeChange) }}</small></div>
        </article>
        <article class="kpi-card">
            <span class="kpi-icon kpi-icon--red" aria-hidden="true"><x-admin.icon name="trending-down" size="lg" /></span>
            <div><p>Total Pengeluaran</p><strong>{{ $formatRupiah($expense) }}</strong><small class="trend {{ $expenseChange !== null && $expenseChange > 0 ? 'trend--down' : 'trend--up' }}">{{ $formatChange($expenseChange) }}</small></div>
        </article>
        <article class="kpi-card">
            <span class="kpi-icon kpi-icon--blue" aria-hidden="true"><x-admin.icon name="wallet" size="lg" /></span>
            <div><p>Laba Bersih</p><strong>{{ $formatRupiah($netProfit) }}</strong><small class="trend {{ $profitChange !== null && $profitChange < 0 ? 'trend--down' : 'trend--up' }}">{{ $formatChange($profitChange) }}</small></div>
        </article>
        <article class="kpi-card">
            <span class="kpi-icon kpi-icon--orange" aria-hidden="true"><x-admin.icon name="banknote" size="lg" /></span>
            <div><p>Saldo Kas Tunai</p><strong>{{ $formatRupiah($cashBalance) }}</strong><small>Akun 101 · {{ $balanceNote }}</small></div>
        </article>
        <article class="kpi-card">
            <span class="kpi-icon kpi-icon--navy" aria-hidden="true"><x-admin.icon name="landmark" size="lg" /></span>
            <div><p>Bank Operasional</p><strong>{{ $formatRupiah($bankBalance) }}</strong><small>Akun 102 · {{ $balanceNote }}</small></div>
        </article>
    </section>

    <section class="dashboard-primary-grid">
        <article class="dashboard-card chart-card">
            <header class="card-heading">
                <div><h3>Arus Pemasukan &amp; Pengeluaran</h3><p>{{ $chartSubtitle }}</p></div>
                <form class="chart-period-form" method="GET" action="{{ route('admin.index') }}">
                    <input type="hidden" name="range" value="{{ $range }}">
                    @if ($selectedPeriod !== null)
                        <input type="hidden" name="period" value="{{ $selectedPeriod }}">
                    @endif
                    <select id="chart-months" name="months" aria-label="Rentang grafik" data-auto-submit>
                        <option value="6" @selected($months === 6)>6 Bulan</option>
                        <option value="12" @selected($months === 12)>12 Bulan</option>
                    </select>
                    <x-admin.icon name="chevron-down" size="xs" class="chart-period-chevron" />
                </form>
            </header>
            <div class="chart-legend"><span><i class="legend-dot legend-dot--income"></i>Pemasukan</span><span><i class="legend-dot legend-dot--expense"></i>Pengeluaran</span></div>
            <div class="chart-area" role="img" aria-label="Grafik perbandingan pemasukan dan pengeluaran {{ strtolower($chartSubtitle) }}">
                <div class="chart-axis">@foreach ($chartScale as $label)<span>{{ $label }}</span>@endforeach</div>
                <div class="chart-plot">
                    <div class="chart-grid-lines" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
                    <div class="chart-columns">
                        @foreach ($chart as $month)
                            <a
                                class="chart-column {{ $month['isSelected'] ? 'is-selected' : '' }}"
                                href="{{ route('admin.index', ['range' => 'custom', 'period' => $month['period'], 'months' => $months]) }}"
                                title="Lihat ringkasan {{ $month['fullLabel'] }} · Pemasukan {{ $formatRupiah($month['income']) }} · Pengeluaran {{ $formatRupiah($month['expense']) }}"
                            >
                                <div class="bar-pair">
                                    <span class="chart-bar chart-bar--income" style="height: {{ $month['incomeHeight'] }}%"></span>
                                    <span class="chart-bar chart-bar--expense" style="height: {{ $month['expenseHeight'] }}%"></span>
                                </div>
                                <span class="chart-month">{{ $month['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </article>

        <article class="dashboard-card work-summary-card">
            <header class="card-heading">
                <div><h3>Ringkasan Pekerjaan</h3><p>{{ $monthLabel }}</p></div>
                <span class="summary-icon" aria-hidden="true"><x-admin.icon name="clipboard-list" size="md" /></span>
            </header>
            <div class="work-summary-content">
                <div class="work-total">
                    <div class="work-total-chart {{ $jobs->total === 0 ? 'work-total-chart--empty' : '' }}" style="--jobs-booked-percent: {{ number_format($bookedPercent, 2, '.', '') }}%" role="img" aria-label="Total {{ number_format($jobs->total, 0, ',', '.') }} pekerjaan: {{ number_format($jobs->booked, 0, ',', '.') }} dipesan dan {{ number_format($jobs->completed, 0, ',', '.') }} selesai">
                        <div class="work-total-chart__value"><strong>{{ number_format($jobs->total, 0, ',', '.') }}</strong><span>Total</span></div>
                    </div>
                </div>
                <div class="work-status-list">
                    <div><span><i class="legend-dot legend-dot--pending"></i>Dipesan</span><strong>{{ number_format($jobs->booked, 0, ',', '.') }}</strong></div>
                    <div><span><i class="legend-dot legend-dot--complete"></i>Selesai</span><strong>{{ number_format($jobs->completed, 0, ',', '.') }}</strong></div>
                </div>
            </div>
            <footer class="summary-footer">
                <span class="trend {{ $jobChange !== null && $jobChange < 0 ? 'trend--down' : 'trend--up' }}">{{ $formatChange($jobChange) }}</span>
                <a href="{{ route('admin.pekerjaan.index') }}">Lihat pekerjaan <x-admin.icon name="chevron-right" size="xs" /></a>
            </footer>
        </article>
    </section>

    <section class="dashboard-secondary-grid">
        <article class="dashboard-card list-card">
            <header class="card-heading">
                <div><h3>Pekerjaan Terbaru</h3><p>{{ $recentJobsSubtitle }}</p></div>
                <a class="card-link" href="{{ route('admin.pekerjaan.index') }}">Lihat Semua <x-admin.icon name="chevron-right" size="xs" /></a>
            </header>
            <div class="dashboard-list">
                @forelse ($recentJobs as $job)
                    <div class="job-list-row">
                        <span class="row-icon row-icon--blue" aria-hidden="true"><x-admin.icon name="clipboard-list" size="sm" /></span>
                        <div class="row-main"><strong>{{ $job->nama_pelanggan ?? 'Pelanggan' }}</strong><small>{{ $job->kode_pekerjaan }} · Jasa Kuras Limbah</small></div>
                        <div class="row-meta"><strong>{{ $formatRupiah($job->nilai_jasa) }}</strong><span class="status-pill {{ $job->status === 'Selesai' ? 'status-pill--complete' : 'status-pill--pending' }}">{{ $job->status }}</span></div>
                    </div>
                @empty
                    <p class="empty-state">Belum ada pekerjaan pada periode ini.</p>
                @endforelse
            </div>
        </article>

        <article class="dashboard-card list-card">
            <header class="card-heading">
                <div><h3>Transaksi Terbaru</h3><p>{{ $recentTransactionsSubtitle }}</p></div>
                <a class="card-link" href="{{ route('admin.riwayat.index') }}">Lihat Semua <x-admin.icon name="chevron-right" size="xs" /></a>
            </header>
            <div class="dashboard-list">
                @forelse ($recentTransactions as $transaction)
                    @php($isTransfer = (bool) ($transaction->is_transfer ?? false))
                    <div class="transaction-list-row">
                        <span class="row-icon {{ $isTransfer ? 'row-icon--blue' : ($transaction->amount < 0 ? 'row-icon--red' : 'row-icon--green') }}" aria-hidden="true"><x-admin.icon :name="$isTransfer ? 'arrow-left-right' : ($transaction->amount < 0 ? 'trending-down' : 'trending-up')" size="sm" /></span>
                        <div class="row-main"><strong>{{ $transaction->title }}</strong><small>{{ $transaction->date_label }} · {{ $transaction->account }}</small></div>
                        <strong class="transaction-amount {{ $isTransfer ? '' : ($transaction->amount < 0 ? 'transaction-amount--negative' : 'transaction-amount--positive') }}" @if ($isTransfer) style="color:#2866df" @endif>{{ $isTransfer ? '⇄ ' : ($transaction->amount < 0 ? '−' : '+') }}{{ $formatRupiah(abs($transaction->amount)) }}</strong>
                    </div>
                @empty
                    <p class="empty-state">Belum ada transaksi yang tercatat di jurnal pada periode ini.</p>
                @endforelse
            </div>
        </article>
    </section>
@endsection
