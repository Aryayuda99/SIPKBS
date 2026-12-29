@extends('layouts.admin')

@section('title', 'Laporan Posisi Keuangan (Neraca) | Admin Bali Sunaran')
@section('heading', 'Laporan Keuangan')
@section('description', 'Posisi Aset (101 + 102), Liabilitas (201), dan Ekuitas (301 + Laba Periode Berjalan).')
@section('current', 'Posisi Keuangan')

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
                <h2>Laporan Posisi Keuangan (Neraca)</h2>
                <p>Aset (101 + 102) = Liabilitas (201) + Ekuitas (301 + Laba Periode Berjalan)</p>
                <div class="report-period">Bali Sunaran · Posisi per {{ \Carbon\Carbon::parse($tanggalAkhir)->translatedFormat('d M Y') }}</div>
            </div>
        </header>

        <div class="report-columns">
            <div class="report-account-group">
                <h3>ASET</h3>
                <table class="report-table">
                    <tbody>
                        @foreach ($neraca['aset'] as $item)
                            <tr>
                                <td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td>
                                <td class="number">{{ $rupiah($item['nominal']) }}</td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td>Total Aset</td>
                            <td class="number">{{ $rupiah($neraca['total_aset']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <div class="report-account-group">
                    <h3>LIABILITAS</h3>
                    <table class="report-table">
                        <tbody>
                            @foreach ($neraca['liabilitas'] as $item)
                                <tr>
                                    <td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td>
                                    <td class="number">{{ $rupiah($item['nominal']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="total-row">
                                <td>Total Liabilitas</td>
                                <td class="number">{{ $rupiah($neraca['total_liabilitas']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="report-account-group" style="margin-top:18px">
                    <h3>EKUITAS</h3>
                    <table class="report-table">
                        <tbody>
                            @foreach ($neraca['ekuitas'] as $item)
                                <tr>
                                    <td>{{ $item['kode_coa'] }} · {{ $item['nama_akun'] }}</td>
                                    <td class="number">{{ $rupiah($item['nominal']) }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td>Laba Periode Berjalan</td>
                                <td class="number">{{ $rupiah($neraca['laba_rugi_berjalan']) }}</td>
                            </tr>
                            <tr class="total-row">
                                <td>Total Ekuitas</td>
                                <td class="number">{{ $rupiah($neraca['total_ekuitas']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="report-balance {{ $neraca['seimbang'] ? '' : 'is-unbalanced' }}">
            <span>
                <x-admin.icon :name="$neraca['seimbang'] ? 'circle-check' : 'triangle-alert'" size="sm" />
                {{ $neraca['seimbang'] ? 'Neraca Seimbang' : 'Neraca Belum Seimbang' }} · Total Aset = Liabilitas + Ekuitas
            </span>
            <strong>{{ $rupiah($neraca['total_liabilitas_ekuitas']) }}</strong>
        </div>
    </section>
</div>

@if ($isExport ?? false)<script>window.addEventListener('load', () => window.print());</script>@endif
@endsection
