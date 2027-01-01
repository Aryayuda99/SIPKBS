@php
    $tabUrl = fn (string $tab): string => match ($tab) {
        'laba-rugi' => route('admin.laporan.laba-rugi', ['tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir]),
        'posisi-keuangan' => route('admin.laporan.posisi-keuangan', ['tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir]),
        'arus-kas' => route('admin.laporan.arus-kas', ['tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir]),
        'profitabilitas-pekerjaan' => route('admin.laporan.profitabilitas-pekerjaan', ['tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir]),
        default => route('admin.laporan.index', ['tab' => $tab, 'tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir]),
    };
    $exportUrl = fn (string $route): string => route($route, ['tab' => $tabAktif, 'tanggal_awal' => $tanggalAwal, 'tanggal_akhir' => $tanggalAkhir]);
    $tabIcons = [
        'laba-rugi' => ['name' => 'trending-up', 'active' => 'icon-active-bold'],
        'posisi-keuangan' => ['name' => 'file-text', 'active' => 'icon-active-fill'],
        'arus-kas' => ['name' => 'arrow-left-right', 'active' => 'icon-active-bold'],
        'profitabilitas-pekerjaan' => ['name' => 'clipboard-list', 'active' => 'icon-active-fill'],
        'kas-bank' => ['name' => 'banknote', 'active' => 'icon-active-fill'],
    ];
@endphp

<style>
    .report-page { display:grid; gap:18px; color:#243247; }
    .report-toolbar { display:flex; flex-wrap:wrap; align-items:stretch; justify-content:space-between; gap:10px; min-width:0; }
    .report-tabs { display:flex; flex:1 1 auto; flex-wrap:wrap; align-items:center; gap:4px; min-width:0; min-height:48px; padding:5px; border:1px solid #e5eaf1; border-radius:11px; background:#fff; }
    .report-tab { display:inline-flex; flex:1 1 auto; min-height:38px; align-items:center; justify-content:center; gap:6px; padding:9px 10px; border-radius:7px; color:#53637c; font-size:11.5px; font-weight:600; text-decoration:none; white-space:nowrap; }
    .report-tab:hover { background:#f5f8fd; }
    .report-tab.is-active { --icon-cutout-color:#eaf1ff; background:#eaf1ff; color:#2866df; }
    .report-actions { display:flex; flex-wrap:wrap; align-items:stretch; gap:8px; flex:0 0 auto; }
    .report-date { display:flex; align-items:center; gap:6px; min-height:48px; padding:5px 8px; border:1px solid #e5eaf1; border-radius:11px; background:#fff; }
    .report-date input { width:118px; min-height:36px; padding:6px 8px; border:1px solid #e8edf4; border-radius:7px; color:#53637c; font:inherit; font-size:11px; }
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
    .report-table .subtotal-row td { background:#eef4ff; color:#1d458a; font-weight:700; }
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
    .report-note { margin-top:14px; padding:12px 15px; border-radius:9px; background:#f5f8fc; color:#5d6f89; font-size:11.5px; }
    @media(max-width:700px) { .report-card { padding:17px; } .report-columns,.report-activity,.report-cash-cards { grid-template-columns:1fr; } .report-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); } .report-date { flex:1 1 100%; } .report-date input { flex:1; width:auto; min-width:0; } }
    @media print { @page { size:landscape; margin:12mm; } body.admin-page { min-width:0; background:#fff; } .admin-sidebar,.admin-topbar,.report-toolbar { display:none !important; } .admin-main { margin:0 !important; } .admin-content { padding:0 !important; } .report-page { display:block; } .report-card,.report-cash-card { border:0; box-shadow:none; } .report-card { padding:0; } .report-table tr { break-inside:avoid; } }
</style>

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
            @if ($tabAktif === 'posisi-keuangan')
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:11px;color:#53637c;font-weight:600;">
                    <span>Per tanggal</span>
                    <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" required>
                </label>
            @else
                <label><span class="sr-only">Tanggal awal</span><input type="date" name="tanggal_awal" value="{{ $tanggalAwal }}" max="{{ $tanggalAkhir }}" required></label>
                <span aria-hidden="true">–</span>
                <label><span class="sr-only">Tanggal akhir</span><input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" min="{{ $tanggalAwal }}" required></label>
            @endif
            <button class="report-button" type="submit"><x-admin.icon name="filter" size="sm" />Terapkan</button>
        </form>
        <a class="report-button" href="{{ $exportUrl('admin.laporan.export.pdf') }}"><x-admin.icon name="download" size="sm" />Ekspor PDF</a>
        <a class="report-button" href="{{ $exportUrl('admin.laporan.export.excel') }}"><x-admin.icon name="download" size="sm" />Ekspor Excel</a>
    </div>
</div>
@endif
