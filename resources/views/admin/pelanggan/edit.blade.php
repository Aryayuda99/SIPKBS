@extends('layouts.admin')

@section('title', 'Edit Pelanggan | SIPKBS')
@section('heading', 'Edit Pelanggan')
@section('description', 'Perbarui informasi pelanggan terdaftar.')
@section('current', 'Pelanggan')

@section('content')
    <div class="transaction-heading">
        <div><h2>Edit Pelanggan</h2><p>{{ $pelanggan->nama_pelanggan }}</p></div>
        <a class="button button-quiet" href="{{ route('admin.pelanggan.index') }}"><x-admin.icon name="arrow-left" size="sm" />Kembali</a>
    </div>

    @if ($errors->any())
        <div class="transaction-alert transaction-alert--error" role="alert">
            <x-admin.icon name="triangle-alert" size="sm" />
            <div>
                <strong>Periksa kembali data pelanggan.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <section class="transaction-card transaction-form-card">
        <form action="{{ route('admin.pelanggan.update', $pelanggan) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="transaction-form-grid">
                <label class="transaction-field">Nama Pelanggan
                    <input type="text" name="nama_pelanggan" maxlength="100" value="{{ old('nama_pelanggan', $pelanggan->nama_pelanggan) }}" required>
                    @error('nama_pelanggan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Nomor Telepon
                    <input type="text" name="no_telp" maxlength="20" value="{{ old('no_telp', $pelanggan->no_telp) }}" required>
                    @error('no_telp')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field transaction-field--wide">Alamat
                    <textarea name="alamat" rows="3" required>{{ old('alamat', $pelanggan->alamat) }}</textarea>
                    @error('alamat')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
            </div>
            <div class="transaction-form-actions">
                <a class="button button-quiet" href="{{ route('admin.pelanggan.index') }}">Batal</a>
                <button class="button button-primary" type="submit"><x-admin.icon name="save" size="sm" />Simpan Perubahan</button>
            </div>
        </form>
    </section>
@endsection
