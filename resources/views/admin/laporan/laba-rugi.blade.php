@extends('layouts.admin')

@section('title', 'Laporan Laba Rugi | Admin Bali Sunaran')
@section('heading', 'Laporan Keuangan')
@section('description', 'Ringkasan pendapatan, beban langsung, laba kotor, beban operasional, dan laba bersih.')
@section('current', 'Laporan Laba Rugi')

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
                <h2>Laporan Laba Rugi</h2>
                <p>Pendapatan Jasa (401) − Beban Langsung (501) = Laba Kotor; Laba Kotor − Beban Operasional (502) = Laba Bersih</p>
                <div class="report-period">Bali Sunaran · Periode {{ \Carbon\Carbon::parse($tanggalAwal)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') }}</div>
            </div>
        </header>

        <div class="report-table-wrap">
            <table class="report-table">
                <tbody>
                    <tr class="section-row"><td colspan="2">PENDAPATAN</td></tr>
                    @forelse ($labaRugi['pendapatan'] as $item)
                        <tr>
                            <td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td>
                            <td class="number">{{ $rupiah($item['nominal']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="report-empty">Belum ada pendapatan pada periode ini.</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>Total Pendapatan Jasa (401)</td>
                        <td class="number">{{ $rupiah($labaRugi['total_pendapatan']) }}</td>
                    </tr>

                    <tr class="section-row"><td colspan="2">BEBAN LANGSUNG</td></tr>
                    @forelse ($labaRugi['beban_langsung'] as $item)
                        <tr>
                            <td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td>
                            <td class="number">{{ $rupiah($item['nominal']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="report-empty">Belum ada beban langsung pada periode ini.</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>Total Beban Langsung (501)</td>
                        <td class="number">{{ $rupiah($labaRugi['total_beban_langsung']) }}</td>
                    </tr>

                    <tr class="subtotal-row">
                        <td>LABA KOTOR (Pendapatan Jasa − Beban Langsung)</td>
                        <td class="number">{{ $rupiah($labaRugi['laba_kotor']) }}</td>
                    </tr>

                    <tr class="section-row"><td colspan="2">BEBAN OPERASIONAL</td></tr>
                    @forelse ($labaRugi['beban_operasional'] as $item)
                        <tr>
                            <td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td>
                            <td class="number">{{ $rupiah($item['nominal']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="report-empty">Belum ada beban operasional pada periode ini.</td></tr>
                    @endforelse
                    <tr class="total-row">
                        <td>Total Beban Operasional (502)</td>
                        <td class="number">{{ $rupiah($labaRugi['total_beban_operasional']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="report-profit {{ $labaRugi['laba_bersih'] < 0 ? 'is-loss' : '' }}">
            <div>
                <span>{{ $labaRugi['laba_bersih'] < 0 ? 'RUGI BERSIH' : 'LABA BERSIH' }}</span>
                <small>Laba Kotor dikurangi Beban Operasional (502)</small>
            </div>
            <strong>{{ $rupiah($labaRugi['laba_bersih']) }}</strong>
        </div>

        <div class="report-note">
            Modal Pemilik (301), Penerimaan/Pokok Pinjaman (201), dan Transfer Dana internal tidak termasuk dalam perhitungan Laba Rugi.
        </div>
    </section>
</div>

@if ($isExport ?? false)<script>window.addEventListener('load', () => window.print());</script>@endif
@endsection
