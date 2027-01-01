@extends('layouts.admin')

@section('title', 'Laporan Arus Kas | Admin Bali Sunaran')
@section('heading', 'Laporan Keuangan')
@section('description', 'Pergerakan kas masuk dan keluar pada Kas Tunai (101) dan Bank Operasional (102).')
@section('current', 'Laporan Arus Kas')

@section('content')
@php
    $rupiah = fn ($nilai) => ($nilai < 0 ? '−' : '').'Rp'.number_format(abs((float) $nilai), 0, ',', '.');
@endphp

<div class="report-page">
    @include('admin.laporan.partials.toolbar')

    <section class="report-card">
        <header class="report-card-heading">
            <span class="report-mark">BS</span>
            <div>
                <h2>Laporan Arus Kas</h2>
                <p>Pergerakan kas masuk dan kas keluar pada Kas Tunai (101) dan Bank Operasional (102)</p>
                <div class="report-period">Bali Sunaran · Periode {{ \Carbon\Carbon::parse($tanggalAwal)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') }}</div>
            </div>
        </header>

        <div class="report-metrics">
            <div class="report-metric"><span>Saldo Awal</span><strong>{{ $rupiah($arusKas['saldo_awal']) }}</strong></div>
            <div class="report-metric is-in"><span>Arus Kas Masuk</span><strong>+{{ $rupiah($arusKas['uang_masuk']) }}</strong></div>
            <div class="report-metric is-out"><span>Arus Kas Keluar</span><strong>−{{ $rupiah($arusKas['uang_keluar']) }}</strong></div>
            <div class="report-metric"><span>Saldo Akhir (101 + 102)</span><strong>{{ $rupiah($arusKas['saldo_akhir']) }}</strong></div>
        </div>

        <div class="report-activity">
            <div class="report-account-group">
                <h3>AKTIVITAS OPERASIONAL</h3>
                <table class="report-table">
                    <tbody>
                        <tr>
                            <td>Penerimaan jasa kuras limbah (401)</td>
                            <td class="number" style="color:#159768">+{{ $rupiah($arusKas['rincian_masuk']['pendapatan_jasa']) }}</td>
                        </tr>
                        <tr>
                            <td>Pengeluaran beban langsung (501)</td>
                            <td class="number" style="color:#d84b55">−{{ $rupiah($arusKas['rincian_keluar']['beban_langsung']) }}</td>
                        </tr>
                        <tr>
                            <td>Pengeluaran beban operasional (502)</td>
                            <td class="number" style="color:#d84b55">−{{ $rupiah($arusKas['rincian_keluar']['beban_operasional']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="report-account-group">
                <h3>AKTIVITAS PENDANAAN</h3>
                <table class="report-table">
                    <tbody>
                        <tr>
                            <td>Tambahan modal pemilik (301)</td>
                            <td class="number" style="color:#159768">+{{ $rupiah($arusKas['rincian_masuk']['tambahan_modal']) }}</td>
                        </tr>
                        <tr>
                            <td>Penerimaan pinjaman bank (201)</td>
                            <td class="number" style="color:#159768">+{{ $rupiah($arusKas['rincian_masuk']['penerimaan_pinjaman']) }}</td>
                        </tr>
                        <tr>
                            <td>Pembayaran pokok pinjaman (201)</td>
                            <td class="number" style="color:#d84b55">−{{ $rupiah($arusKas['rincian_keluar']['pembayaran_pokok_pinjaman']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="report-account-group" style="margin-top:22px">
            <h3>POSISI SALDO AKTUAL KAS TUNAI &amp; BANK OPERASIONAL</h3>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Akun</th>
                        <th class="number">Saldo Awal</th>
                        <th class="number">Masuk</th>
                        <th class="number">Keluar</th>
                        <th class="number">Saldo Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($arusKas['kas_bank'] as $item)
                        <tr>
                            <td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td>
                            <td class="number">{{ $rupiah($item['saldo_awal']) }}</td>
                            <td class="number" style="color:#159768">+{{ $rupiah($item['masuk']) }}</td>
                            <td class="number" style="color:#d84b55">−{{ $rupiah($item['keluar']) }}</td>
                            <td class="number"><strong>{{ $rupiah($item['saldo_akhir']) }}</strong></td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td>Total Kas Tunai + Bank Operasional</td>
                        <td class="number">{{ $rupiah($arusKas['saldo_awal']) }}</td>
                        <td class="number"></td>
                        <td class="number"></td>
                        <td class="number">{{ $rupiah($arusKas['saldo_akhir']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if (($arusKas['transfer_internal'] ?? 0) > 0)
            <div class="report-note">
                Transfer Dana internal antar Kas Tunai (101) dan Bank Operasional (102) pada periode ini sebesar <strong>{{ $rupiah($arusKas['transfer_internal']) }}</strong> tidak mengubah total saldo gabungan Kas &amp; Bank.
            </div>
        @endif
    </section>
</div>

@if ($isExport ?? false)<script>window.addEventListener('load', () => window.print());</script>@endif
@endsection
