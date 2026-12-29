<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Jurnal Umum — Bali Sunaran</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 14px 18px; color: #1d2d49; font-family: DejaVu Sans, Arial, sans-serif; font-size: 9.5px; }
        header { border-bottom: 2px solid #2866df; padding-bottom: 8px; margin-bottom: 12px; }
        header h1 { margin: 0 0 4px; font-size: 15px; color: #122a52; }
        header p { margin: 0; color: #66758d; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 7px; border: 1px solid #dfe6ef; text-align: left; vertical-align: top; }
        th { background: #f2f5fa; font-size: 8.5px; text-transform: uppercase; color: #1d2d49; }
        .number { text-align: right; white-space: nowrap; }
        tfoot th { background: #e8f0fe; font-size: 9.5px; }
        .status { margin-top: 10px; font-size: 9.5px; font-weight: bold; }
        .status.balanced { color: #168858; }
        .status.unbalanced { color: #c3434d; }
    </style>
</head>
<body>
    @php
        $balanced = round((float) $totalDebit, 2) === round((float) $totalKredit, 2);
    @endphp
    <header>
        <h1>Jurnal Umum — Bali Sunaran</h1>
        <p>Dicetak {{ now()->format('d/m/Y H:i') }} · {{ $details->count() }} baris jurnal</p>
    </header>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor Jurnal</th>
                <th>Nomor Referensi</th>
                <th>Sumber</th>
                <th>Keterangan</th>
                <th>Kode</th>
                <th>Nama Akun</th>
                <th class="number">Debit</th>
                <th class="number">Kredit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($details as $detail)
                <tr>
                    <td>{{ $detail->tanggal_label }}</td>
                    <td>{{ $detail->nomor_jurnal_tampil }}</td>
                    <td>{{ $detail->referensi }}</td>
                    <td>{{ $detail->jurnal?->sumber_transaksi ?? '-' }}</td>
                    <td>{{ $detail->keterangan_tampil }}</td>
                    <td>{{ $detail->coa?->kode_coa ?? '-' }}</td>
                    <td>{{ $detail->coa?->nama_tampil ?? $detail->coa?->nama_akun ?? 'Akun tidak ditemukan' }}</td>
                    <td class="number">{{ (float) $detail->nominal_debit > 0 ? 'Rp'.number_format((float) $detail->nominal_debit, 0, ',', '.') : '-' }}</td>
                    <td class="number">{{ (float) $detail->nominal_kredit > 0 ? 'Rp'.number_format((float) $detail->nominal_kredit, 0, ',', '.') : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9">Tidak ada detail jurnal yang sesuai dengan filter.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="7">Total</th>
                <th class="number">Rp{{ number_format((float) $totalDebit, 0, ',', '.') }}</th>
                <th class="number">Rp{{ number_format((float) $totalKredit, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>
    <p class="status {{ $balanced ? 'balanced' : 'unbalanced' }}">
        Status: {{ $balanced ? 'Jurnal Seimbang (Total Debit = Total Kredit)' : 'Jurnal Tidak Seimbang' }}
    </p>
</body>
</html>
