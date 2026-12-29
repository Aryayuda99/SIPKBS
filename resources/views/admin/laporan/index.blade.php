@extends('layouts.admin')

@section('title', 'Rekap Kas & Bank | Laporan Keuangan')
@section('heading', 'Laporan Keuangan')
@section('description', 'Pantau kinerja dan posisi keuangan usaha.')
@section('current', 'Laporan Keuangan')

@section('content')
@php
    $rupiah = fn ($nilai) => ($nilai < 0 ? '−' : '').'Rp'.number_format(abs((float) $nilai), 0, ',', '.');
@endphp

<div class="report-page">
    @include('admin.laporan.partials.toolbar')

    <section class="report-card">
        <h2 class="report-scope">Rekap Kas &amp; Bank<small>Periode {{ $tanggalAwal }} – {{ $tanggalAkhir }}</small></h2>
        <div class="report-cash-cards">
            @foreach ($rekapKasBank['akun'] as $item)
                <section class="report-cash-card">
                    <header class="report-cash-title">
                        <span class="report-mark"><x-admin.icon :name="$item['kode_coa'] === '101' ? 'banknote' : 'landmark'" size="md" /></span>
                        <div><small>AKUN {{ $item['kode_coa'] }}</small><strong>{{ $item['nama_akun'] }}</strong></div>
                    </header>
                    <div class="report-cash-balance">{{ $rupiah($item['saldo_akhir']) }}</div>
                    <div class="report-cash-details">
                        <div><span>Saldo Awal</span><strong>{{ $rupiah($item['saldo_awal']) }}</strong></div>
                        <div><span>Masuk</span><strong class="positive">+{{ $rupiah($item['masuk']) }}</strong></div>
                        <div><span>Keluar</span><strong class="negative">−{{ $rupiah($item['keluar']) }}</strong></div>
                    </div>
                </section>
            @endforeach
        </div>
    </section>
</div>

@if ($isExport ?? false)<script>window.addEventListener('load', () => window.print());</script>@endif
@endsection
