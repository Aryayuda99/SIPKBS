@extends('layouts.admin')

@section('title', 'Edit Pekerjaan | SIPKBS')
@section('heading', 'Edit Pekerjaan')
@section('description', 'Perbarui rincian pekerjaan yang belum dibayar.')
@section('current', 'Pekerjaan')
@section('content')
    <div class="transaction-heading">
        <div><h2>Edit Pekerjaan</h2><p>{{ $pekerjaan->kode_pekerjaan }} · {{ $pekerjaan->pelanggan?->nama_pelanggan }}</p></div>
        <a class="button button-quiet" href="{{ route('admin.pekerjaan.show', $pekerjaan) }}"><x-admin.icon name="arrow-left" size="sm" />Kembali ke detail</a>
    </div>
    @if (session('error')) <div class="transaction-alert transaction-alert--error" role="alert"><x-admin.icon name="triangle-alert" size="sm" /><span>{{ session('error') }}</span></div> @endif
    @if ($errors->any())
        <div class="transaction-alert transaction-alert--error" role="alert"><x-admin.icon name="triangle-alert" size="sm" /><div><strong>Periksa kembali data berikut.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
    @endif
    <section class="transaction-card transaction-form-card">
        <form action="{{ route('admin.pekerjaan.update', $pekerjaan) }}" method="POST">
            @csrf @method('PUT')
            <div class="transaction-form-grid">
                <label class="transaction-field">Nama pelanggan<input value="{{ $pekerjaan->pelanggan?->nama_pelanggan }}" readonly></label>
                <label class="transaction-field">Nomor telepon<input value="{{ $pekerjaan->pelanggan?->no_telp }}" readonly></label>
                <label class="transaction-field">Tanggal pekerjaan<input type="date" name="tanggal_pekerjaan" value="{{ old('tanggal_pekerjaan', $pekerjaan->tanggal_pekerjaan->format('Y-m-d')) }}" required></label>
                <label class="transaction-field">Jenis layanan<input value="Jasa Kuras Limbah" readonly></label>
                <label class="transaction-field transaction-field--wide">Alamat lokasi pekerjaan<textarea name="alamat_lokasi_pekerjaan" rows="2" required>{{ old('alamat_lokasi_pekerjaan', $pekerjaan->alamat_lokasi_pekerjaan) }}</textarea></label>
                <label class="transaction-field">Nilai jasa (Rp)<input type="number" name="nilai_jasa" min="1" step="1" value="{{ old('nilai_jasa', (int) $pekerjaan->nilai_jasa) }}" required></label>
                <label class="transaction-field">Status pekerjaan<input value="{{ $pekerjaan->status }}" readonly></label>
                <label class="transaction-field transaction-field--wide">Catatan tambahan<textarea name="keterangan" rows="3">{{ old('keterangan', $pekerjaan->keterangan) }}</textarea></label>
            </div>
            <p class="transaction-form-note">Data pelanggan dan status tidak dapat diubah dari form ini. Perubahan nilai jasa hanya tersedia sebelum pembayaran tercatat.</p>
            <div class="transaction-form-actions"><a class="button button-quiet" href="{{ route('admin.pekerjaan.show', $pekerjaan) }}">Batal</a><button class="button button-primary" type="submit"><x-admin.icon name="save" size="sm" />Simpan Perubahan</button></div>
        </form>
    </section>
@endsection
