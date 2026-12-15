@extends('layouts.admin')

@section('title', 'Laporan Keuangan')
@section('heading', 'Laporan Keuangan')
@section('description', 'Pantau kinerja dan posisi keuangan usaha.')
@section('current', 'Laporan Keuangan')

@section('content')
@php
    $rupiah = fn ($nilai) => 'Rp'.number_format((float) $nilai, 0, ',', '.');
    $tabUrl = fn ($tab) => route('admin.laporan.index', ['tab' => $tab, 'tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir]);
    $exportUrl = fn ($route) => route($route, ['tab' => $tabAktif, 'tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir]);
    $tabIcons = [
        'laba-rugi' => ['name' => 'trending-up', 'active' => 'icon-active-bold'],
        'neraca' => ['name' => 'file-text', 'active' => 'icon-active-fill'],
        'arus-kas' => ['name' => 'arrow-left-right', 'active' => 'icon-active-bold'],
        'kas-bank' => ['name' => 'banknote', 'active' => 'icon-active-fill'],
        'hasil-pekerjaan' => ['name' => 'clipboard-list', 'active' => 'icon-active-fill'],
    ];
@endphp

<style>
    .report-page { display:grid; gap:18px; color:#243247; }
    .report-toolbar { display:flex; flex-wrap:nowrap; align-items:stretch; gap:10px; min-width:0; }
    .report-tabs { display:flex; flex:1 1 auto; flex-wrap:nowrap; align-items:center; gap:4px; min-width:0; min-height:48px; padding:5px; border:1px solid #e5eaf1; border-radius:11px; background:#fff; }
    .report-tab { display:inline-flex; flex:1 1 auto; min-height:38px; align-items:center; justify-content:center; gap:6px; padding:9px 10px; border-radius:7px; color:#53637c; font-size:11.5px; font-weight:600; text-decoration:none; white-space:nowrap; }
    .report-tab:hover { background:#f5f8fd; }
    .report-tab.is-active { --icon-cutout-color:#eaf1ff; background:#eaf1ff; color:#2866df; }
    .report-actions { display:flex; flex-wrap:nowrap; align-items:stretch; gap:8px; flex:0 0 auto; }
    .report-date { display:flex; align-items:center; gap:6px; min-height:48px; padding:5px 8px; border:1px solid #e5eaf1; border-radius:11px; background:#fff; }
    .report-date input { width:114px; min-height:36px; padding:6px 8px; border:1px solid #e8edf4; border-radius:7px; color:#53637c; font:inherit; font-size:11px; }
    .report-button { display:inline-flex; min-height:48px; align-items:center; justify-content:center; gap:6px; padding:0 13px; border:1px solid #e5eaf1; border-radius:11px; background:#fff; color:#34445f; font:inherit; font-size:11px; font-weight:700; text-decoration:none; white-space:nowrap; cursor:pointer; }
    .report-date .report-button { min-height:36px; padding:0 12px; border-radius:7px; }
    .report-button:hover { border-color:#b8c9ea; background:#f8faff; }
    .report-card { padding:24px 28px; border:1px solid #e5eaf1; border-radius:13px; background:#fff; box-shadow:0 5px 18px rgba(24,49,84,.035); }
    .report-card-heading { display:flex; align-items:center; gap:14px; margin-bottom:20px; padding-bottom:18px; border-bottom:1px solid #edf1f6; }
    .report-mark { display:grid; width:44px; height:44px; flex:0 0 44px; place-items:center; border-radius:11px; background:#eaf1ff; color:#2866df; font-size:15px; font-weight:800; }
    .report-card-heading h2 { margin:0; color:#1d2d49; font-size:18px; font-weight:650; }
    .report-card-heading p { margin:4px 0 0; color:#6d7b92; font-size:12px; }
    .report-period { margin-top:5px; color:#8492aa; font-size:11px; }
    .report-table-wrap { overflow-x:auto; }
    .report-table { width:100%; border-collapse:collapse; font-size:13px; }
    .report-table th,.report-table td { padding:13px 12px; border-bottom:1px solid #edf1f6; text-align:left; }
    .report-table th { background:#f8faff; color:#66758d; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
    .report-table .number { text-align:right; white-space:nowrap; }
    .report-table .section-row td { padding-top:18px; color:#2866df; font-size:11px; font-weight:800; letter-spacing:.08em; }
    .report-table .total-row td { background:#f5f8fc; color:#273750; font-weight:700; }
    .report-table .job-code { color:#2866df; font-weight:700; }
    .report-empty { padding:30px !important; color:#8492aa; text-align:center !important; }
    .report-profit { display:flex; align-items:center; justify-content:space-between; gap:14px; margin-top:18px; padding:18px 20px; border-radius:10px; background:#eaf8f0; }
    .report-profit span,.report-profit small { display:block; color:#248457; }
    .report-profit span { font-size:12px; font-weight:800; letter-spacing:.05em; }
    .report-profit small { margin-top:4px; font-size:11px; }
    .report-profit strong { color:#168858; font-size:22px; }
    .report-profit.is-loss { background:#fff1f1; }
    .report-profit.is-loss span,.report-profit.is-loss small,.report-profit.is-loss strong { color:#c3434d; }
    .report-columns { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:24px; }
    .report-account-group h3 { margin:0 0 12px; color:#2866df; font-size:11px; letter-spacing:.08em; }
    .report-balance { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:18px; padding:16px 18px; border-radius:10px; background:#eaf8f0; color:#168858; font-size:12px; font-weight:700; }
    .report-balance > span { display:inline-flex; align-items:center; gap:7px; }
    .report-balance strong { font-size:18px; }
    .report-balance.is-unbalanced { background:#fff4e8; color:#b86a17; }
    .report-metrics { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:20px; }
    .report-metric { padding:16px 18px; border-radius:10px; background:#f5f8fc; }
    .report-metric span,.report-metric strong { display:block; }
    .report-metric span { margin-bottom:7px; color:#77869e; font-size:11px; }
    .report-metric strong { color:#243247; font-size:18px; }
    .report-metric.is-in strong { color:#159768; }
    .report-metric.is-out strong { color:#d84b55; }
    .report-activity { display:grid; grid-template-columns:1fr 1fr; gap:24px; }
    .report-cash-cards { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
    .report-scope { margin:0 0 16px; color:#273750; font-size:16px; font-weight:700; }
    .report-scope small { display:block; margin-top:4px; color:#8492aa; font-size:11px; font-weight:400; }
    .report-cash-card { padding:22px 24px; border:1px solid #e5eaf1; border-radius:12px; background:#fff; box-shadow:0 5px 18px rgba(24,49,84,.035); }
    .report-cash-title { display:flex; align-items:center; gap:12px; }
    .report-cash-title .report-mark { width:42px; height:42px; flex-basis:42px; }
    .report-cash-title small,.report-cash-title strong { display:block; }
    .report-cash-title small { color:#8492aa; font-size:10px; }
    .report-cash-title strong { margin-top:3px; color:#263750; font-size:14px; }
    .report-cash-balance { margin:20px 0; color:#1d293b; font-size:24px; font-weight:750; }
    .report-cash-details { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; padding-top:15px; border-top:1px solid #edf1f6; }
    .report-cash-details span,.report-cash-details strong { display:block; }
    .report-cash-details span { margin-bottom:4px; color:#8492aa; font-size:10px; }
    .report-cash-details strong { font-size:12px; }
    .report-cash-details .positive { color:#159768; }
    .report-cash-details .negative { color:#d84b55; }
    @media(max-width:1024px) { .report-toolbar { align-items:flex-start; flex-direction:column; } .report-tabs { flex-wrap:wrap; max-width:100%; } .report-actions { width:100%; justify-content:flex-start; flex-wrap:wrap; } }
    @media(max-width:700px) { .report-card { padding:17px; } .report-columns,.report-activity,.report-cash-cards { grid-template-columns:1fr; } .report-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); } .report-date { flex:1 1 100%; } .report-date input { flex:1; width:auto; min-width:0; } }
    @media(max-width:420px) { .report-actions { justify-content:stretch; } .report-actions > * { flex:1 1 100%; } .report-date { flex-wrap:wrap; } .report-date label { width:calc(50% - 4px); } .report-date input { width:100%; } .report-button { min-height:39px; } }
    @media print { @page { size:landscape; margin:12mm; } body.admin-page { min-width:0; background:#fff; } .admin-sidebar,.admin-topbar,.report-toolbar { display:none !important; } .admin-main { margin:0 !important; } .admin-content { padding:0 !important; } .report-page { display:block; } .report-card,.report-cash-card { border:0; box-shadow:none; } .report-card { padding:0; } .report-table tr { break-inside:avoid; } }
</style>

<div class="report-page">
    @if (!($isExport ?? false))
    <div class="report-toolbar">
        <nav class="report-tabs" aria-label="Jenis laporan">
            @foreach ($tabs as $key => $label)
                <a href="{{ $tabUrl($key) }}" class="report-tab {{ $tabAktif === $key ? 'is-active' : '' }}" @if ($tabAktif === $key) aria-current="page" @endif>
                    <x-admin.icon :name="$tabIcons[$key]['name'] ?? 'file-text'" size="sm" :class="$tabAktif === $key ? ($tabIcons[$key]['active'] ?? 'icon-active-fill') : ''" />{{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="report-actions">
            <form class="report-date" action="{{ route('admin.laporan.index') }}" method="GET">
                <input type="hidden" name="tab" value="{{ $tabAktif }}">
                <label><span class="sr-only">Tanggal awal</span><input type="date" name="tanggal_awal" value="{{ $tanggalAwal }}" max="{{ $tanggalAkhir }}" required></label>
                <span aria-hidden="true">–</span>
                <label><span class="sr-only">Tanggal akhir</span><input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" min="{{ $tanggalAwal }}" required></label>
                <button class="report-button" type="submit"><x-admin.icon name="filter" size="sm" />Terapkan</button>
            </form>
            <a class="report-button" href="{{ $exportUrl('admin.laporan.export.pdf') }}"><x-admin.icon name="download" size="sm" />Ekspor PDF</a>
            <a class="report-button" href="{{ $exportUrl('admin.laporan.export.excel') }}"><x-admin.icon name="download" size="sm" />Ekspor Excel</a>
        </div>
    </div>
    @endif

    @if ($tabAktif === 'laba-rugi')
        <section class="report-card">
            <header class="report-card-heading"><span class="report-mark">BS</span><div><h2>Laporan Laba Rugi</h2><p>Ringkasan pendapatan dan beban usaha</p><div class="report-period">Bali Sunaran · Periode {{ \Carbon\Carbon::parse($tanggalAwal)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') }}</div></div></header>
            <div class="report-table-wrap"><table class="report-table"><tbody>
                <tr class="section-row"><td colspan="2">PENDAPATAN</td></tr>
                @forelse ($labaRugi['pendapatan'] as $item)<tr><td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td><td class="number">{{ $rupiah($item['nominal']) }}</td></tr>@empty<tr><td colspan="2" class="report-empty">Belum ada pendapatan pada periode ini.</td></tr>@endforelse
                <tr class="total-row"><td>Total Pendapatan</td><td class="number">{{ $rupiah($labaRugi['total_pendapatan']) }}</td></tr>
                <tr class="section-row"><td colspan="2">BEBAN OPERASIONAL</td></tr>
                @forelse ($labaRugi['beban'] as $item)<tr><td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td><td class="number">{{ $rupiah($item['nominal']) }}</td></tr>@empty<tr><td colspan="2" class="report-empty">Belum ada beban pada periode ini.</td></tr>@endforelse
                <tr class="total-row"><td>Total Beban</td><td class="number">{{ $rupiah($labaRugi['total_beban']) }}</td></tr>
            </tbody></table></div>
            <div class="report-profit {{ $labaRugi['laba_bersih'] < 0 ? 'is-loss' : '' }}"><div><span>{{ $labaRugi['laba_bersih'] < 0 ? 'RUGI BERSIH' : 'LABA BERSIH' }}</span><small>Pendapatan dikurangi total beban</small></div><strong>{{ $rupiah(abs($labaRugi['laba_bersih'])) }}</strong></div>
        </section>
    @elseif ($tabAktif === 'neraca')
        <section class="report-card">
            <header class="report-card-heading"><span class="report-mark">BS</span><div><h2>Neraca</h2><p>Posisi aset, liabilitas, dan ekuitas</p><div class="report-period">Bali Sunaran · Posisi per {{ \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') }}</div></div></header>
            <div class="report-columns">
                <div class="report-account-group"><h3>ASET</h3><table class="report-table"><tbody>@foreach ($neraca['aset'] as $item)<tr><td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td><td class="number">{{ $rupiah($item['nominal']) }}</td></tr>@endforeach<tr class="total-row"><td>Total Aset</td><td class="number">{{ $rupiah($neraca['total_aset']) }}</td></tr></tbody></table></div>
                <div><div class="report-account-group"><h3>LIABILITAS</h3><table class="report-table"><tbody>@foreach ($neraca['liabilitas'] as $item)<tr><td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td><td class="number">{{ $rupiah($item['nominal']) }}</td></tr>@endforeach<tr class="total-row"><td>Total Liabilitas</td><td class="number">{{ $rupiah($neraca['total_liabilitas']) }}</td></tr></tbody></table></div>
                <div class="report-account-group" style="margin-top:18px"><h3>EKUITAS</h3><table class="report-table"><tbody>@foreach ($neraca['ekuitas'] as $item)<tr><td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td><td class="number">{{ $rupiah($item['nominal']) }}</td></tr>@endforeach<tr><td>Laba / Rugi Kumulatif</td><td class="number">{{ $rupiah($neraca['laba_rugi_berjalan']) }}</td></tr><tr class="total-row"><td>Total Ekuitas</td><td class="number">{{ $rupiah($neraca['total_ekuitas']) }}</td></tr></tbody></table></div></div>
            </div>
            <div class="report-balance {{ $neraca['seimbang'] ? '' : 'is-unbalanced' }}"><span><x-admin.icon :name="$neraca['seimbang'] ? 'circle-check' : 'triangle-alert'" size="sm" />{{ $neraca['seimbang'] ? 'Neraca Seimbang' : 'Neraca Belum Seimbang' }} · Total Aset = Liabilitas + Ekuitas</span><strong>{{ $rupiah($neraca['total_liabilitas_ekuitas']) }}</strong></div>
        </section>
    @elseif ($tabAktif === 'arus-kas')
        <section class="report-card">
            <header class="report-card-heading"><span class="report-mark">BS</span><div><h2>Laporan Arus Kas</h2><p>Pergerakan kas dan bank selama periode</p><div class="report-period">Bali Sunaran · Periode {{ \Carbon\Carbon::parse($tanggalAwal)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') }}</div></div></header>
            <div class="report-metrics"><div class="report-metric"><span>Saldo Awal</span><strong>{{ $rupiah($arusKas['saldo_awal']) }}</strong></div><div class="report-metric is-in"><span>Arus Kas Masuk</span><strong>+{{ $rupiah($arusKas['uang_masuk']) }}</strong></div><div class="report-metric is-out"><span>Arus Kas Keluar</span><strong>−{{ $rupiah($arusKas['uang_keluar']) }}</strong></div><div class="report-metric"><span>Saldo Akhir</span><strong>{{ $rupiah($arusKas['saldo_akhir']) }}</strong></div></div>
            <div class="report-activity"><div class="report-account-group"><h3>AKTIVITAS OPERASIONAL</h3><table class="report-table"><tbody><tr><td>Penerimaan jasa</td><td class="number" style="color:#159768">+{{ $rupiah($arusKas['rincian_masuk']['pendapatan_jasa']) }}</td></tr><tr><td>Pembayaran beban operasional</td><td class="number" style="color:#d84b55">−{{ $rupiah($arusKas['rincian_keluar']['biaya_operasional']) }}</td></tr></tbody></table></div><div class="report-account-group"><h3>AKTIVITAS PENDANAAN</h3><table class="report-table"><tbody><tr><td>Tambahan modal pemilik</td><td class="number" style="color:#159768">+{{ $rupiah($arusKas['rincian_masuk']['tambahan_modal']) }}</td></tr><tr><td>Penerimaan pinjaman bank</td><td class="number" style="color:#159768">+{{ $rupiah($arusKas['rincian_masuk']['penerimaan_pinjaman']) }}</td></tr><tr><td>Pembayaran pokok pinjaman</td><td class="number" style="color:#d84b55">−{{ $rupiah($arusKas['rincian_keluar']['pembayaran_pokok_pinjaman']) }}</td></tr></tbody></table></div></div>
        </section>
    @elseif ($tabAktif === 'kas-bank')
        <section class="report-card"><h2 class="report-scope">Rekap Kas &amp; Bank<small>Periode {{ $tanggalAwal }} – {{ $tanggalAkhir }}</small></h2><div class="report-cash-cards">@foreach ($rekapKasBank['akun'] as $item)<section class="report-cash-card"><header class="report-cash-title"><span class="report-mark"><x-admin.icon :name="$item['kode_coa'] === '101' ? 'banknote' : 'landmark'" size="md" /></span><div><small>AKUN {{ $item['kode_coa'] }}</small><strong>{{ $item['nama_akun'] }}</strong></div></header><div class="report-cash-balance">{{ $rupiah($item['saldo_akhir']) }}</div><div class="report-cash-details"><div><span>Saldo Awal</span><strong>{{ $rupiah($item['saldo_awal']) }}</strong></div><div><span>Masuk</span><strong class="positive">+{{ $rupiah($item['masuk']) }}</strong></div><div><span>Keluar</span><strong class="negative">−{{ $rupiah($item['keluar']) }}</strong></div></div></section>@endforeach</div></section>
    @else
        <section class="report-card">
            <header class="report-card-heading"><span class="report-mark">BS</span><div><h2>Laporan Hasil Pekerjaan</h2><p>Profitabilitas pekerjaan yang telah dibayar</p><div class="report-period">Periode tanggal pekerjaan: {{ \Carbon\Carbon::parse($tanggalAwal)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') }}</div></div></header>
            <div class="report-table-wrap"><table class="report-table"><thead><tr><th>ID Pekerjaan</th><th>Pelanggan</th><th>Tanggal</th><th class="number">Nilai Jasa</th><th class="number">Total Biaya</th><th class="number">Hasil Pekerjaan</th></tr></thead><tbody>
                @forelse ($hasilPekerjaan as $pekerjaan)
                    @php $pembayaran = $pekerjaan->pembayaran; $totalBiaya = $pembayaran?->biayaOtomatis->sum('nominal_biaya') ?? 0; @endphp
                    <tr><td class="job-code">{{ $pekerjaan->kode_pekerjaan }}</td><td>{{ $pekerjaan->pelanggan?->nama_pelanggan ?? '—' }}</td><td>{{ $pekerjaan->tanggal_pekerjaan->format('d M Y') }}</td><td class="number">{{ $pembayaran ? $rupiah($pekerjaan->nilai_jasa) : '—' }}</td><td class="number">{{ $pembayaran ? $rupiah($totalBiaya) : '—' }}</td><td class="number" style="color:{{ $pembayaran ? '#168858' : '#8492aa' }}">{{ $pembayaran ? $rupiah((float) $pekerjaan->nilai_jasa - (float) $totalBiaya) : 'Belum dibayar' }}</td></tr>
                @empty<tr><td colspan="6" class="report-empty">Tidak ada pekerjaan pada periode ini.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    @endif
</div>
@if ($isExport ?? false)<script>window.addEventListener('load', () => window.print());</script>@endif
@endsection
