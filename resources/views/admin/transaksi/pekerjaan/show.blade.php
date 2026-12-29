@extends('layouts.admin')

@section('title', 'Detail Pekerjaan | SIPKBS')
@section('heading', 'Detail Pekerjaan')
@section('description', 'Rincian pekerjaan dan status pembayaran.')
@section('current', 'Pekerjaan')
@section('content')
    <div class="transaction-heading">
        <div><h2>Detail Pekerjaan</h2><p>{{ $pekerjaan->kode_pekerjaan }}</p></div>
        <div class="transaction-heading-actions">
            @if (! $pekerjaan->pembayaran)<a class="button button-primary" href="{{ route('admin.pekerjaan.edit', $pekerjaan) }}"><x-admin.icon name="pencil" size="sm" />Edit Pekerjaan</a>@endif
            <a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}"><x-admin.icon name="arrow-left" size="sm" />Kembali</a>
        </div>
    </div>
    @if (session('success')) <div class="transaction-alert transaction-alert--success" role="status"><x-admin.icon name="circle-check" size="sm" /><span>{{ session('success') }}</span></div> @endif
    @if (session('error')) <div class="transaction-alert transaction-alert--error" role="alert"><x-admin.icon name="triangle-alert" size="sm" /><span>{{ session('error') }}</span></div> @endif
    <section class="transaction-card transaction-detail-card">
        <div class="transaction-detail-header"><div><span class="transaction-eyebrow">PEKERJAAN</span><h3>{{ $pekerjaan->kode_pekerjaan }}</h3></div><span class="status-pill {{ strtolower($pekerjaan->status) === 'selesai' ? 'status-pill--complete' : 'status-pill--pending' }}">{{ $pekerjaan->status }}</span></div>
        <dl class="transaction-detail-grid">
            <div><dt>Nama pelanggan</dt><dd>{{ $pekerjaan->pelanggan?->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}</dd></div>
            <div><dt>Nomor telepon</dt><dd>{{ $pekerjaan->pelanggan?->no_telp ?? '—' }}</dd></div>
            <div><dt>Alamat pelanggan</dt><dd>{{ $pekerjaan->pelanggan?->alamat ?? '—' }}</dd></div>
            <div><dt>Tanggal pekerjaan</dt><dd>{{ $pekerjaan->tanggal_pekerjaan->format('d M Y') }}</dd></div>
            <div><dt>Alamat pekerjaan</dt><dd>{{ $pekerjaan->alamat_pekerjaan }}</dd></div>
            <div><dt>Jenis layanan</dt><dd>{{ $pekerjaan->jenis_layanan }}</dd></div>
            <div><dt>Nilai jasa</dt><dd>Rp{{ number_format((float) $pekerjaan->nilai_jasa, 0, ',', '.') }}</dd></div>
            <div><dt>Catatan</dt><dd>{{ $pekerjaan->keterangan ?: '—' }}</dd></div>
        </dl>
    </section>
    <section class="transaction-card transaction-payment-card">
        <div><h3>Informasi Pembayaran</h3>
            @if ($pekerjaan->pembayaran)
                <dl class="transaction-detail-grid">
                    <div><dt>Status</dt><dd>Pembayaran telah diterima</dd></div>
                    <div><dt>Tanggal pembayaran</dt><dd>{{ $pekerjaan->pembayaran->tanggal_pembayaran->format('d M Y H:i') }}</dd></div>
                    <div><dt>Nominal</dt><dd>Rp{{ number_format((float) $pekerjaan->pembayaran->nominal_pembayaran, 0, ',', '.') }}</dd></div>
                    <div><dt>Metode</dt><dd>{{ $pekerjaan->pembayaran->metode_pembayaran }}</dd></div>
                    <div><dt>Sumber dana</dt><dd>{{ $pekerjaan->pembayaran->kode_akun_penerimaan === '101' ? 'Kas Tunai' : 'Bank Operasional' }}</dd></div>
                    <div><dt>Bukti pembayaran</dt><dd>@if ($pekerjaan->pembayaran->bukti_pembayaran)<a href="{{ route('admin.pembayaran.bukti', $pekerjaan->pembayaran) }}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:5px"><x-admin.icon name="external-link" size="xs" />Lihat bukti pembayaran</a>@else—@endif</dd></div>
                    <div class="transaction-detail-wide"><dt>Keterangan pembayaran</dt><dd>{{ $pekerjaan->pembayaran->keterangan ?: '—' }}</dd></div>
                </dl>
            @else
                <p class="transaction-empty transaction-empty--left">Pembayaran belum diterima atau dicatat.</p>
            @endif
        </div>
    </section>
@endsection
