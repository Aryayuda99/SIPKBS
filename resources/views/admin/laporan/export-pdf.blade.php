<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $tabs[$tabAktif] ?? 'Laporan Keuangan' }} — Bali Sunaran</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5px; color: #1d2d49; margin: 0; padding: 14px 18px; }
        .header { border-bottom: 2px solid #2866df; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { margin: 0 0 4px; font-size: 16px; color: #122a52; }
        .header .subtitle { margin: 0 0 3px; font-size: 10px; color: #53637c; }
        .header .meta { margin: 0; font-size: 9.5px; color: #6d7b92; }
        h2.section-title { margin: 14px 0 6px; font-size: 11px; color: #2866df; text-transform: uppercase; letter-spacing: 0.04em; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #dce4ef; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f2f6fd; color: #1d2d49; font-size: 9.5px; font-weight: bold; text-transform: uppercase; }
        .num { text-align: right; white-space: nowrap; }
        .section-row td { background: #f7faff; color: #2866df; font-weight: bold; font-size: 9.5px; letter-spacing: 0.04em; }
        .total-row td, .total-row th { background: #f2f6fd; font-weight: bold; color: #122a52; }
        .subtotal-row td { background: #e8f0fe; font-weight: bold; color: #1d458a; }
        .summary-box { margin-top: 10px; padding: 10px 12px; border: 1px solid #b7e4c7; background: #eaf8f0; color: #168858; }
        .summary-box.is-loss { border-color: #f5c2c7; background: #fff1f1; color: #c3434d; }
        .summary-box.is-unbalanced { border-color: #ffd8a8; background: #fff4e8; color: #b86a17; }
        .summary-table td { border: 0; padding: 0; }
        .note { margin-top: 10px; padding: 8px 10px; background: #f5f8fc; border: 1px solid #e5eaf1; font-size: 9.5px; color: #53637c; }
        .in { color: #159768; }
        .out { color: #d84b55; }
        .footer { margin-top: 16px; border-top: 1px solid #e5eaf1; padding-top: 6px; font-size: 8.5px; color: #78869d; text-align: right; }
    </style>
</head>
<body>
@php
    $rupiah = static fn ($nilai): string => ((float) $nilai < 0 ? '-' : '').'Rp'.number_format(abs((float) $nilai), 0, ',', '.');
    $periodText = $tabAktif === 'posisi-keuangan'
        ? 'Posisi per '.\Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y')
        : 'Periode '.\Carbon\Carbon::parse($tanggalAwal)->translatedFormat('d M Y').' s.d. '.\Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y');
@endphp

<div class="header">
    <h1>Laporan {{ $tabs[$tabAktif] ?? $tabAktif }} — Bali Sunaran</h1>
    <p class="subtitle">Sistem Informasi Pengelolaan Keuangan Bali Sunaran (SIPKBS)</p>
    <p class="meta">{{ $periodText }} · Dicetak {{ now()->format('d/m/Y H:i') }}</p>
</div>

@if ($tabAktif === 'laba-rugi')
    <table>
        <thead>
            <tr>
                <th style="width: 16%;">Kode Akun</th>
                <th>Nama Akun</th>
                <th class="num" style="width: 26%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr class="section-row"><td colspan="3">PENDAPATAN</td></tr>
            @forelse ($labaRugi['pendapatan'] as $item)
                <tr>
                    <td>{{ $item['kode_coa'] }}</td>
                    <td>{{ $item['nama_akun'] }}</td>
                    <td class="num">{{ $rupiah($item['nominal']) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada pendapatan pada periode ini.</td></tr>
            @endforelse
            <tr class="total-row">
                <td colspan="2">Total Pendapatan Jasa (401)</td>
                <td class="num">{{ $rupiah($labaRugi['total_pendapatan']) }}</td>
            </tr>

            <tr class="section-row"><td colspan="3">BEBAN LANGSUNG</td></tr>
            @forelse ($labaRugi['beban_langsung'] as $item)
                <tr>
                    <td>{{ $item['kode_coa'] }}</td>
                    <td>{{ $item['nama_akun'] }}</td>
                    <td class="num">{{ $rupiah($item['nominal']) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada beban langsung pada periode ini.</td></tr>
            @endforelse
            <tr class="total-row">
                <td colspan="2">Total Beban Langsung (501)</td>
                <td class="num">{{ $rupiah($labaRugi['total_beban_langsung']) }}</td>
            </tr>

            <tr class="subtotal-row">
                <td colspan="2">LABA KOTOR (Pendapatan Jasa - Beban Langsung)</td>
                <td class="num">{{ $rupiah($labaRugi['laba_kotor']) }}</td>
            </tr>

            <tr class="section-row"><td colspan="3">BEBAN OPERASIONAL</td></tr>
            @forelse ($labaRugi['beban_operasional'] as $item)
                <tr>
                    <td>{{ $item['kode_coa'] }}</td>
                    <td>{{ $item['nama_akun'] }}</td>
                    <td class="num">{{ $rupiah($item['nominal']) }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada beban operasional pada periode ini.</td></tr>
            @endforelse
            <tr class="total-row">
                <td colspan="2">Total Beban Operasional (502)</td>
                <td class="num">{{ $rupiah($labaRugi['total_beban_operasional']) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="summary-box {{ $labaRugi['laba_bersih'] < 0 ? 'is-loss' : '' }}">
        <table class="summary-table">
            <tr>
                <td><strong>{{ $labaRugi['laba_bersih'] < 0 ? 'RUGI BERSIH' : 'LABA BERSIH' }}</strong> (Laba Kotor - Beban Operasional 502)</td>
                <td class="num" style="font-size: 13px;"><strong>{{ $rupiah($labaRugi['laba_bersih']) }}</strong></td>
            </tr>
        </table>
    </div>
    <div class="note">Modal Pemilik (301), Penerimaan/Pokok Pinjaman (201), dan Transfer Dana internal tidak termasuk dalam perhitungan Laba Rugi.</div>

@elseif ($tabAktif === 'posisi-keuangan')
    <h2 class="section-title">Aset</h2>
    <table>
        <thead><tr><th style="width: 16%;">Kode Akun</th><th>Nama Akun</th><th class="num" style="width: 26%;">Saldo</th></tr></thead>
        <tbody>
            @foreach ($neraca['aset'] as $item)
                <tr><td>{{ $item['kode_coa'] }}</td><td>{{ $item['nama_akun'] }}</td><td class="num">{{ $rupiah($item['nominal']) }}</td></tr>
            @endforeach
            <tr class="total-row"><td colspan="2">Total Aset</td><td class="num">{{ $rupiah($neraca['total_aset']) }}</td></tr>
        </tbody>
    </table>

    <h2 class="section-title">Liabilitas</h2>
    <table>
        <thead><tr><th style="width: 16%;">Kode Akun</th><th>Nama Akun</th><th class="num" style="width: 26%;">Saldo</th></tr></thead>
        <tbody>
            @foreach ($neraca['liabilitas'] as $item)
                <tr><td>{{ $item['kode_coa'] }}</td><td>{{ $item['nama_akun'] }}</td><td class="num">{{ $rupiah($item['nominal']) }}</td></tr>
            @endforeach
            <tr class="total-row"><td colspan="2">Total Liabilitas</td><td class="num">{{ $rupiah($neraca['total_liabilitas']) }}</td></tr>
        </tbody>
    </table>

    <h2 class="section-title">Ekuitas</h2>
    <table>
        <thead><tr><th style="width: 16%;">Kode Akun</th><th>Nama Akun</th><th class="num" style="width: 26%;">Saldo</th></tr></thead>
        <tbody>
            @foreach ($neraca['ekuitas'] as $item)
                <tr><td>{{ $item['kode_coa'] }}</td><td>{{ $item['nama_akun'] }}</td><td class="num">{{ $rupiah($item['nominal']) }}</td></tr>
            @endforeach
            <tr><td>—</td><td>Laba Periode Berjalan</td><td class="num">{{ $rupiah($neraca['laba_rugi_berjalan']) }}</td></tr>
            <tr class="total-row"><td colspan="2">Total Ekuitas</td><td class="num">{{ $rupiah($neraca['total_ekuitas']) }}</td></tr>
            <tr class="subtotal-row"><td colspan="2">Total Liabilitas + Ekuitas</td><td class="num">{{ $rupiah($neraca['total_liabilitas_ekuitas']) }}</td></tr>
        </tbody>
    </table>

    <div class="summary-box {{ $neraca['seimbang'] ? '' : 'is-unbalanced' }}">
        <table class="summary-table">
            <tr>
                <td><strong>{{ $neraca['seimbang'] ? 'Neraca Seimbang' : 'Neraca Belum Seimbang' }}</strong> · Total Aset = Liabilitas + Ekuitas</td>
                <td class="num" style="font-size: 13px;"><strong>{{ $rupiah($neraca['total_liabilitas_ekuitas']) }}</strong></td>
            </tr>
        </table>
    </div>

@elseif ($tabAktif === 'arus-kas')
    <h2 class="section-title">Ringkasan Arus Kas</h2>
    <table>
        <tbody>
            <tr><td>Saldo Awal</td><td class="num">{{ $rupiah($arusKas['saldo_awal']) }}</td></tr>
            <tr><td>Arus Kas Masuk</td><td class="num in">+{{ $rupiah($arusKas['uang_masuk']) }}</td></tr>
            <tr><td>Arus Kas Keluar</td><td class="num out">-{{ $rupiah($arusKas['uang_keluar']) }}</td></tr>
            <tr><td>Arus Kas Bersih</td><td class="num">{{ $rupiah($arusKas['arus_kas_bersih']) }}</td></tr>
            <tr class="total-row"><td>Saldo Akhir (101 + 102)</td><td class="num">{{ $rupiah($arusKas['saldo_akhir']) }}</td></tr>
        </tbody>
    </table>

    <h2 class="section-title">Rincian Aktivitas Operasional &amp; Pendanaan</h2>
    <table>
        <thead><tr><th style="width: 22%;">Aktivitas</th><th>Rincian</th><th class="num" style="width: 24%;">Nominal</th></tr></thead>
        <tbody>
            <tr><td>Operasional</td><td>Penerimaan jasa kuras limbah (401)</td><td class="num in">+{{ $rupiah($arusKas['rincian_masuk']['pendapatan_jasa']) }}</td></tr>
            <tr><td>Operasional</td><td>Pengeluaran beban langsung (501)</td><td class="num out">-{{ $rupiah($arusKas['rincian_keluar']['beban_langsung']) }}</td></tr>
            <tr><td>Operasional</td><td>Pengeluaran beban operasional (502)</td><td class="num out">-{{ $rupiah($arusKas['rincian_keluar']['beban_operasional']) }}</td></tr>
            <tr><td>Pendanaan</td><td>Tambahan modal pemilik (301)</td><td class="num in">+{{ $rupiah($arusKas['rincian_masuk']['tambahan_modal']) }}</td></tr>
            <tr><td>Pendanaan</td><td>Penerimaan pinjaman bank (201)</td><td class="num in">+{{ $rupiah($arusKas['rincian_masuk']['penerimaan_pinjaman']) }}</td></tr>
            <tr><td>Pendanaan</td><td>Pembayaran pokok pinjaman (201)</td><td class="num out">-{{ $rupiah($arusKas['rincian_keluar']['pembayaran_pokok_pinjaman']) }}</td></tr>
            <tr><td>Internal</td><td>Transfer Dana Internal (101 &lt;-&gt; 102, netral terhadap saldo gabungan)</td><td class="num">{{ $rupiah($arusKas['transfer_internal']) }}</td></tr>
        </tbody>
    </table>

    <h2 class="section-title">Posisi Saldo Aktual Kas Tunai &amp; Bank Operasional</h2>
    <table>
        <thead>
            <tr>
                <th>Akun</th>
                <th class="num">Saldo Awal</th>
                <th class="num">Masuk</th>
                <th class="num">Keluar</th>
                <th class="num">Saldo Akhir</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($arusKas['kas_bank'] as $item)
                <tr>
                    <td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td>
                    <td class="num">{{ $rupiah($item['saldo_awal']) }}</td>
                    <td class="num in">+{{ $rupiah($item['masuk']) }}</td>
                    <td class="num out">-{{ $rupiah($item['keluar']) }}</td>
                    <td class="num"><strong>{{ $rupiah($item['saldo_akhir']) }}</strong></td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td>Total Kas Tunai + Bank Operasional</td>
                <td class="num">{{ $rupiah($arusKas['saldo_awal']) }}</td>
                <td class="num"></td>
                <td class="num"></td>
                <td class="num">{{ $rupiah($arusKas['saldo_akhir']) }}</td>
            </tr>
        </tbody>
    </table>

@elseif ($tabAktif === 'kas-bank')
    <table>
        <thead>
            <tr>
                <th>Kode Akun</th>
                <th>Nama Akun</th>
                <th class="num">Saldo Awal</th>
                <th class="num">Masuk</th>
                <th class="num">Keluar</th>
                <th class="num">Saldo Akhir</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rekapKasBank['akun'] as $item)
                <tr>
                    <td>{{ $item['kode_coa'] }}</td>
                    <td>{{ $item['nama_akun'] }}</td>
                    <td class="num">{{ $rupiah($item['saldo_awal']) }}</td>
                    <td class="num in">+{{ $rupiah($item['masuk']) }}</td>
                    <td class="num out">-{{ $rupiah($item['keluar']) }}</td>
                    <td class="num"><strong>{{ $rupiah($item['saldo_akhir']) }}</strong></td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2">Total</td>
                <td class="num">{{ $rupiah($rekapKasBank['total_saldo_awal']) }}</td>
                <td class="num">{{ $rupiah($rekapKasBank['total_debit']) }}</td>
                <td class="num">{{ $rupiah($rekapKasBank['total_kredit']) }}</td>
                <td class="num">{{ $rupiah($rekapKasBank['total_saldo_akhir']) }}</td>
            </tr>
        </tbody>
    </table>

@else
    <table>
        <thead>
            <tr>
                <th>ID Pekerjaan</th>
                <th>Pelanggan</th>
                <th>Tanggal</th>
                <th class="num">Nilai Jasa</th>
                <th class="num">Upah Pekerja</th>
                <th class="num">Uang Makan</th>
                <th class="num">Pembuangan Limbah</th>
                <th class="num">Total Biaya</th>
                <th class="num">Margin Bersih</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($profitabilitasPekerjaan['items'] as $row)
                <tr>
                    <td><strong>{{ $row['kode_pekerjaan'] }}</strong></td>
                    <td>{{ $row['nama_pelanggan'] }}</td>
                    <td>{{ $row['tanggal_pekerjaan']->format('d M Y') }}</td>
                    <td class="num">{{ $rupiah($row['nilai_jasa']) }}</td>
                    <td class="num">{{ $rupiah($row['upah_pekerja']) }}</td>
                    <td class="num">{{ $rupiah($row['uang_makan']) }}</td>
                    <td class="num">{{ $rupiah($row['pembuangan_limbah']) }}</td>
                    <td class="num">{{ $rupiah($row['total_biaya']) }}</td>
                    <td class="num {{ $row['margin_bersih'] < 0 ? 'out' : 'in' }}"><strong>{{ $rupiah($row['margin_bersih']) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="9">Belum ada pekerjaan berstatus Selesai pada periode ini.</td></tr>
            @endforelse
        </tbody>
        @if ($profitabilitasPekerjaan['items']->isNotEmpty())
            <tfoot>
                <tr class="total-row">
                    <td colspan="3">Total ({{ $profitabilitasPekerjaan['items']->count() }} pekerjaan selesai)</td>
                    <td class="num">{{ $rupiah($profitabilitasPekerjaan['total_nilai_jasa']) }}</td>
                    <td class="num">{{ $rupiah($profitabilitasPekerjaan['total_upah_pekerja']) }}</td>
                    <td class="num">{{ $rupiah($profitabilitasPekerjaan['total_uang_makan']) }}</td>
                    <td class="num">{{ $rupiah($profitabilitasPekerjaan['total_pembuangan_limbah']) }}</td>
                    <td class="num">{{ $rupiah($profitabilitasPekerjaan['total_biaya']) }}</td>
                    <td class="num {{ $profitabilitasPekerjaan['total_margin_bersih'] < 0 ? 'out' : 'in' }}">{{ $rupiah($profitabilitasPekerjaan['total_margin_bersih']) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
@endif

<div class="footer">SIPKBS — Bali Sunaran · Dihasilkan otomatis dari jurnal tervalidasi</div>
</body>
</html>
