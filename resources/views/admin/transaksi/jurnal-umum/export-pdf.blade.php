<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ekspor Jurnal Umum</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}?v=1">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px; color: #1d2d49; font: 12px Arial, sans-serif; }
        .print-actions { display: flex; justify-content: flex-end; margin-bottom: 18px; }
        .print-actions button { padding: 9px 14px; border: 0; border-radius: 6px; background: #2866df; color: #fff; font-weight: 700; cursor: pointer; }
        header { margin-bottom: 20px; }
        header h1 { margin: 0 0 6px; font-size: 21px; }
        header p { margin: 0; color: #66758d; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border: 1px solid #dfe6ef; text-align: left; vertical-align: top; }
        th { background: #f2f5fa; font-size: 10px; text-transform: uppercase; }
        .number { text-align: right; white-space: nowrap; }
        tfoot th { background: #edf2f9; }
        @page { size: landscape; margin: 12mm; }
        @media print {
            body { padding: 0; }
            .print-actions { display: none; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="print-actions"><button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button></div>
    <header>
        <h1>Jurnal Umum — Bali Sunaran</h1>
        <p>Dicetak {{ now()->format('d/m/Y H:i') }} · {{ $details->count() }} baris jurnal</p>
    </header>
    <table>
        <thead><tr><th>Tanggal</th><th>Nomor Referensi</th><th>Keterangan</th><th>Kode Akun</th><th>Nama Akun</th><th class="number">Debit</th><th class="number">Kredit</th></tr></thead>
        <tbody>
            @forelse ($details as $detail)
                <tr>
                    <td>{{ $detail->tanggal_label }}</td>
                    <td>{{ $detail->referensi }}</td>
                    <td>{{ $detail->keterangan_tampil }}</td>
                    <td>{{ $detail->coa?->kode_coa ?? '—' }}</td>
                    <td>{{ $detail->coa?->nama_tampil ?? $detail->coa?->nama_akun ?? 'Akun tidak ditemukan' }}</td>
                    <td class="number">{{ (float) $detail->nominal_debit > 0 ? 'Rp'.number_format((float) $detail->nominal_debit, 0, ',', '.') : '—' }}</td>
                    <td class="number">{{ (float) $detail->nominal_kredit > 0 ? 'Rp'.number_format((float) $detail->nominal_kredit, 0, ',', '.') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Tidak ada detail jurnal yang sesuai dengan filter.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><th colspan="5">Total</th><th class="number">Rp{{ number_format((float) $totalDebit, 0, ',', '.') }}</th><th class="number">Rp{{ number_format((float) $totalKredit, 0, ',', '.') }}</th></tr></tfoot>
    </table>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
