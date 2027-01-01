@extends('layouts.admin')

@section('title', 'Modal & Pinjaman | Pencatatan Transaksi')
@section('heading', 'Pencatatan Transaksi')
@section('description', 'Kelola pekerjaan dan transaksi operasional')
@section('current', 'Pencatatan Transaksi')

@section('content')
    <nav class="transaction-tabs" aria-label="Jenis transaksi">
        <a class="transaction-tab" href="{{ route('admin.pekerjaan.index') }}"><x-admin.icon name="clipboard-list" size="sm" />Pekerjaan</a>
        <a class="transaction-tab" href="{{ route('admin.pembayaran.index') }}"><x-admin.icon name="wallet" size="sm" />Pembayaran</a>
        <a class="transaction-tab" href="{{ route('admin.pengeluaran.index') }}"><x-admin.icon name="trending-down" size="sm" />Pengeluaran</a>
        <span class="transaction-tab is-active" aria-current="page"><x-admin.icon name="hand-coins" size="sm" class="icon-active-fill" />Modal &amp; Pinjaman</span>
        <a class="transaction-tab" href="{{ route('admin.transfer.index') }}"><x-admin.icon name="arrow-left-right" size="sm" />Transfer Dana</a>
    </nav>

    @if (session('success'))<div class="transaction-alert transaction-alert--success" role="status"><x-admin.icon name="circle-check" size="sm" /><span>{{ session('success') }}</span></div>@endif
    @if ($errors->any())<div class="transaction-alert transaction-alert--error" role="alert"><x-admin.icon name="triangle-alert" size="sm" /><div><strong>Periksa kembali data transaksi.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif

    <section class="transaction-card payment-card expense-card" aria-labelledby="funding-heading">
        <header class="payment-section-heading">
            <span class="payment-step" aria-hidden="true"><x-admin.icon name="hand-coins" size="lg" /></span>
            <div><h2 id="funding-heading">Modal &amp; Pinjaman</h2><p>Catat tambahan modal, pinjaman, pelunasan pokok, dan pembayaran bunga satu pintu</p></div>
        </header>

        <form data-funding-form action="{{ route('admin.pendanaan.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="kunci_permohonan" value="{{ $kunciPermohonan }}">
            <div class="payment-fields payment-fields--three expense-fields">
                <label class="transaction-field">Tanggal Transaksi
                    <input type="date" name="tanggal_transaksi" value="{{ old('tanggal_transaksi', now()->toDateString()) }}" required>
                </label>
                <label class="transaction-field">Jenis Transaksi
                    <select name="jenis_transaksi" data-funding-type required>
                        @foreach ($jenisTransaksi as $jenis)
                            <option value="{{ $jenis['value'] }}" data-code="{{ $jenis['kode'] }}" data-name="{{ $jenis['akun'] }}" data-direction="{{ $jenis['direction'] }}" @selected(old('jenis_transaksi', 'Tambahan Modal Pemilik') === $jenis['value'])>{{ $jenis['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="transaction-field">Nominal Transaksi
                    <span class="payment-currency-input"><span aria-hidden="true">Rp</span><input type="text" name="nominal_transaksi" inputmode="numeric" pattern="[0-9.]+" value="{{ old('nominal_transaksi') }}" placeholder="0" autocomplete="off" required data-funding-amount></span>
                </label>
                <label class="transaction-field">Sumber Dana
                    <select name="kode_akun_kas_bank" data-funding-source required>
                        @foreach ($akunKasBank as $akun)
                            <option value="{{ $akun->kode_coa }}" data-name="{{ $akun->nama_tampil }}" @selected(old('kode_akun_kas_bank', '101') === $akun->kode_coa)>{{ $akun->nama_tampil }} ({{ $akun->kode_coa }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="transaction-field">Keterangan
                    <input type="text" name="keterangan" maxlength="1000" value="{{ old('keterangan') }}" placeholder="Tambahkan rincian transaksi">
                </label>
            </div>

            <div class="funding-accounting-note">
                <x-admin.icon name="info" size="md" />
                <div>
                    <strong>Perlakuan akuntansi otomatis</strong>
                    <p>Tambahan Modal (301) dan Penerimaan Pinjaman (201) bukan pendapatan. Pembayaran Pokok (201) bukan beban. Pembayaran Bunga dicatat satu pintu ke 502 · Beban Operasional.</p>
                </div>
            </div>

            <section class="payment-journal expense-journal" aria-labelledby="funding-journal-heading">
                <header class="payment-journal-heading">
                    <div><span class="payment-journal-icon" aria-hidden="true"><x-admin.icon name="book-open" size="lg" /></span><span><strong id="funding-journal-heading">Jurnal terbentuk otomatis</strong><small>Akun debit dan kredit mengikuti jenis transaksi yang dipilih</small></span></div>
                </header>
                <div class="expense-journal-lines">
                    <div><span>Debit</span><strong data-funding-debit>101 · Kas Tunai</strong></div>
                    <div><span>Kredit</span><strong data-funding-credit>301 · Modal Pemilik</strong></div>
                </div>
            </section>

            <div class="transaction-field expense-proof-field funding-proof-field">
                <label for="funding-proof">Bukti Transaksi (Opsional)</label>
                <div class="payment-upload">
                    <input class="payment-upload__input" id="funding-proof" type="file" name="bukti_transaksi" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" data-funding-proof>
                    <span class="payment-upload__icon" aria-hidden="true"><x-admin.icon name="upload" size="lg" /></span>
                    <span class="payment-upload__copy"><strong>Klik untuk unggah</strong> atau tarik file ke sini<small data-funding-file-label>PNG, JPG, atau PDF (opsional, maks. 5 MB)</small></span>
                </div>
            </div>

            <div class="payment-actions">
                <a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}">Batal</a>
                <button class="button button-primary" type="submit"><x-admin.icon name="save" size="sm" />Simpan Transaksi</button>
            </div>
        </form>
    </section>
@endsection
