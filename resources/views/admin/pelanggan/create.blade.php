@extends('layouts.admin')

@section('title', 'Tambah Pelanggan | SIPKBS')
@section('heading', 'Tambah Pelanggan')
@section('description', 'Catat data pelanggan baru Bali Sunaran.')
@section('current', 'Pelanggan')

@section('content')
    <div class="transaction-heading">
        <div><h2>Tambah Pelanggan</h2><p>Lengkapi identitas dan alamat pelanggan.</p></div>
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
        <form action="{{ route('admin.pelanggan.store') }}" method="POST">
            @csrf
            <div class="transaction-form-grid">
                <label class="transaction-field">Nama Pelanggan
                    <input type="text" name="nama_pelanggan" maxlength="100" value="{{ old('nama_pelanggan') }}" placeholder="Masukkan nama pelanggan" required>
                    @error('nama_pelanggan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Nomor Telepon
                    <input type="text" name="no_telp" maxlength="20" value="{{ old('no_telp') }}" placeholder="08xx xxxx xxxx" required>
                    @error('no_telp')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field transaction-field--wide">Alamat
                    <textarea name="alamat" rows="3" placeholder="Alamat lengkap pelanggan" required>{{ old('alamat') }}</textarea>
                    @error('alamat')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
            </div>
            <div class="transaction-form-actions">
                <a class="button button-quiet" href="{{ route('admin.pelanggan.index') }}">Batal</a>
                <button class="button button-primary" type="submit"><x-admin.icon name="save" size="sm" />Simpan Pelanggan</button>
            </div>
        </form>
    </section>
@endsection
