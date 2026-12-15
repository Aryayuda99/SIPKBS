@extends('layouts.admin')

@section('title', 'Tambah Pekerjaan | SIPKBS')
@section('heading', 'Tambah Pekerjaan')
@section('description', 'Catat pekerjaan pelanggan baru.')
@section('current', 'Pekerjaan')
@section('content')
    <div class="transaction-heading">
        <div><h2>Tambah Pekerjaan</h2><p>Pekerjaan baru akan berstatus Dipesan sampai pembayaran diterima.</p></div>
        <a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}"><x-admin.icon name="arrow-left" size="sm" />Kembali</a>
    </div>
    @if ($errors->any())
        <div class="transaction-alert transaction-alert--error" role="alert"><x-admin.icon name="triangle-alert" size="sm" /><div><strong>Periksa kembali data berikut.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>
    @endif
    <section class="transaction-card transaction-form-card">
        <form action="{{ route('admin.pekerjaan.store') }}" method="POST">
            @csrf
            <div class="transaction-form-grid">
                <label class="transaction-field transaction-field--wide">Pelanggan
                    <select name="pelanggan_id" id="pelanggan-id" required>
                        <option value="">Pilih pelanggan terdaftar</option>
                        @foreach ($pelanggan as $customer)
                            <option value="{{ $customer->id_pelanggan }}" @selected(old('pelanggan_id') == $customer->id_pelanggan)>{{ $customer->nama_pelanggan }} — {{ $customer->no_telp }} — {{ $customer->alamat }}</option>
                        @endforeach
                        <option value="baru" @selected(old('pelanggan_id') === 'baru')>+ Catat pelanggan baru</option>
                    </select>
                </label>
                <div class="transaction-new-customer transaction-form-grid transaction-field--wide" id="new-customer-fields" @if (old('pelanggan_id') !== 'baru') hidden @endif>
                    <label class="transaction-field">Nama pelanggan<input name="nama_pelanggan" maxlength="100" value="{{ old('nama_pelanggan') }}"></label>
                    <label class="transaction-field">Nomor telepon<input name="no_telp" maxlength="20" value="{{ old('no_telp') }}"></label>
                    <label class="transaction-field transaction-field--wide">Alamat pelanggan<textarea name="alamat_pelanggan" rows="2">{{ old('alamat_pelanggan') }}</textarea></label>
                </div>
                <label class="transaction-field">Tanggal pekerjaan<input type="date" name="tanggal_pekerjaan" value="{{ old('tanggal_pekerjaan') }}" required></label>
                <label class="transaction-field">Jenis layanan<input value="Jasa Kuras Limbah" readonly></label>
                <label class="transaction-field transaction-field--wide">Alamat lokasi pekerjaan<textarea name="alamat_lokasi_pekerjaan" rows="2" required>{{ old('alamat_lokasi_pekerjaan') }}</textarea></label>
                <label class="transaction-field">Nilai jasa (Rp)<input type="number" name="nilai_jasa" min="1" step="1" value="{{ old('nilai_jasa') }}" required></label>
                <label class="transaction-field transaction-field--wide">Catatan tambahan (opsional)<textarea name="keterangan" rows="3">{{ old('keterangan') }}</textarea></label>
            </div>
            <div class="transaction-form-note">Status pekerjaan ditetapkan sistem sebagai <strong>Dipesan</strong>. Pencatatan pembayaran dan jurnal dilakukan melalui modul Pembayaran.</div>
            <div class="transaction-form-actions"><a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}">Batal</a><button class="button button-primary" type="submit"><x-admin.icon name="save" size="sm" />Simpan Pekerjaan</button></div>
        </form>
    </section>
    <script>
        document.getElementById('pelanggan-id')?.addEventListener('change', (event) => {
            const fields = document.getElementById('new-customer-fields');
            const isNew = event.target.value === 'baru';
            fields.hidden = !isNew;
            fields.querySelectorAll('input, textarea').forEach((field) => field.required = isNew);
        });
        document.querySelectorAll('#new-customer-fields input, #new-customer-fields textarea').forEach((field) => {
            field.required = document.getElementById('pelanggan-id')?.value === 'baru';
        });
    </script>
@endsection
