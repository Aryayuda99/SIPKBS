@extends('layouts.admin')

@section('title', 'Laporan Profitabilitas Pekerjaan | Admin Bali Sunaran')
@section('heading', 'Laporan Keuangan')
@section('description', 'Nilai jasa dikurangi total 3 komponen biaya otomatis untuk setiap pekerjaan selesai.')
@section('current', 'Profitabilitas Pekerjaan')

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
                <h2>Laporan Profitabilitas Pekerjaan</h2>
                <p>Pekerjaan berstatus Selesai: Nilai Jasa dikurangi total 3 komponen biaya otomatis = Margin / Sisa Bersih Pekerjaan</p>
                <div class="report-period">Periode tanggal pekerjaan: {{ \Carbon\Carbon::parse($tanggalAwal)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') }}</div>
            </div>
        </header>

        <div class="report-table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>ID Pekerjaan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th class="number">Nilai Jasa</th>
                        <th class="number">Upah Pekerja</th>
                        <th class="number">Uang Makan</th>
                        <th class="number">Pembuangan Limbah</th>
                        <th class="number">Total Biaya Otomatis</th>
                        <th class="number">Margin / Sisa Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($profitabilitasPekerjaan['items'] as $row)
                        <tr>
                            <td class="job-code">{{ $row['kode_pekerjaan'] }}</td>
                            <td>{{ $row['nama_pelanggan'] }}</td>
                            <td>{{ $row['tanggal_pekerjaan']->format('d M Y') }}</td>
                            <td class="number">{{ $rupiah($row['nilai_jasa']) }}</td>
                            <td class="number">{{ $rupiah($row['upah_pekerja']) }}</td>
                            <td class="number">{{ $rupiah($row['uang_makan']) }}</td>
                            <td class="number">{{ $rupiah($row['pembuangan_limbah']) }}</td>
                            <td class="number">{{ $rupiah($row['total_biaya']) }}</td>
                            <td class="number" style="font-weight:700; color:{{ $row['margin_bersih'] < 0 ? '#c3434d' : '#168858' }}">{{ $rupiah($row['margin_bersih']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="report-empty">Belum ada pekerjaan berstatus Selesai pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($profitabilitasPekerjaan['items']->isNotEmpty())
                    <tfoot>
                        <tr class="total-row">
                            <td colspan="3">Total ({{ $profitabilitasPekerjaan['items']->count() }} pekerjaan selesai)</td>
                            <td class="number">{{ $rupiah($profitabilitasPekerjaan['total_nilai_jasa']) }}</td>
                            <td class="number">{{ $rupiah($profitabilitasPekerjaan['total_upah_pekerja']) }}</td>
                            <td class="number">{{ $rupiah($profitabilitasPekerjaan['total_uang_makan']) }}</td>
                            <td class="number">{{ $rupiah($profitabilitasPekerjaan['total_pembuangan_limbah']) }}</td>
                            <td class="number">{{ $rupiah($profitabilitasPekerjaan['total_biaya']) }}</td>
                            <td class="number" style="color:{{ $profitabilitasPekerjaan['total_margin_bersih'] < 0 ? '#c3434d' : '#168858' }}">{{ $rupiah($profitabilitasPekerjaan['total_margin_bersih']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
</div>

@if ($isExport ?? false)<script>window.addEventListener('load', () => window.print());</script>@endif
@endsection
