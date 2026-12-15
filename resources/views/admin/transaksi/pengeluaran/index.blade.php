@extends('layouts.admin')

@section('title', 'Pengeluaran | Pencatatan Transaksi')
@section('heading', 'Pencatatan Transaksi')
@section('description', 'Kelola pekerjaan dan transaksi operasional')
@section('current', 'Pencatatan Transaksi')

@section('content')
    <nav class="transaction-tabs" aria-label="Jenis transaksi">
        <a class="transaction-tab" href="{{ route('admin.pekerjaan.index') }}"><x-admin.icon name="clipboard-list" size="sm" />Pekerjaan</a>
        <a class="transaction-tab" href="{{ route('admin.pembayaran.index') }}"><x-admin.icon name="wallet" size="sm" />Pembayaran</a>
        <span class="transaction-tab is-active" aria-current="page"><x-admin.icon name="trending-down" size="sm" class="icon-active-bold" />Pengeluaran</span>
        <a class="transaction-tab" href="{{ route('admin.pendanaan.index') }}"><x-admin.icon name="hand-coins" size="sm" />Modal &amp; Pinjaman</a>
        <a class="transaction-tab" href="{{ route('admin.transfer-kas-bank.index') }}"><x-admin.icon name="arrow-left-right" size="sm" />Transfer Antar Kas/Bank</a>
    </nav>

    @if (session('success'))<div class="transaction-alert transaction-alert--success" role="status"><x-admin.icon name="circle-check" size="sm" /><span>{{ session('success') }}</span></div>@endif
    @if ($errors->any())<div class="transaction-alert transaction-alert--error" role="alert"><x-admin.icon name="triangle-alert" size="sm" /><div><strong>Periksa kembali data pengeluaran.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif

    <section class="transaction-card payment-card expense-card" aria-labelledby="expense-heading">
        <header class="payment-section-heading">
            <span class="payment-step" aria-hidden="true"><x-admin.icon name="trending-down" size="lg" /></span>
            <div><h2 id="expense-heading">Tambah Pengeluaran</h2><p>Catat biaya operasional sesuai akun COA</p></div>
        </header>

        <form data-expense-form action="{{ route('admin.pengeluaran.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="payment-fields payment-fields--three expense-fields">
                <label class="transaction-field">Tanggal Transaksi
                    <input type="date" name="tanggal_pengeluaran" value="{{ old('tanggal_pengeluaran') }}" required>
                </label>
                <label class="transaction-field">Kategori Pengeluaran
                    <select name="kode_coa_beban" data-expense-category required>
                        @foreach ($kategoriPengeluaran as $kategori)
                            <option value="{{ $kategori['kode'] }}" data-name="{{ $kategori['nama'] }}" @selected(old('kode_coa_beban', '504') === $kategori['kode'])>{{ $kategori['kode'] }} — {{ $kategori['nama'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="transaction-field">Nominal Pengeluaran
                    <span class="payment-currency-input"><span aria-hidden="true">Rp</span><input type="text" name="nominal_pengeluaran" inputmode="numeric" pattern="[0-9.]+" value="{{ old('nominal_pengeluaran') }}" placeholder="0" autocomplete="off" required data-expense-amount></span>
                </label>
                <label class="transaction-field">Sumber Dana
                    <select name="kode_akun_sumber" data-expense-source required>
                        <option value="101" data-name="Kas Tunai" @selected(old('kode_akun_sumber', '101') === '101')>Kas Tunai (101)</option>
                        <option value="102" data-name="Bank Operasional" @selected(old('kode_akun_sumber') === '102')>Bank Operasional (102)</option>
                    </select>
                </label>
                <label class="transaction-field">Keterangan
                    <input type="text" name="keterangan" maxlength="1000" value="{{ old('keterangan') }}" placeholder="Tambahkan tujuan dan rincian pengeluaran">
                </label>
                <div class="transaction-field expense-proof-field">
                    <label for="expense-proof">Bukti Transaksi</label>
                    <div class="payment-upload">
                        <input class="payment-upload__input" id="expense-proof" type="file" name="bukti_pengeluaran" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" required data-expense-proof>
                        <span class="payment-upload__icon" aria-hidden="true"><x-admin.icon name="upload" size="lg" /></span>
                        <span class="payment-upload__copy"><strong>Klik untuk unggah</strong> atau tarik file ke sini<small data-expense-file-label>PNG, JPG, atau PDF (maks. 5 MB)</small></span>
                    </div>
                </div>
            </div>

            <div class="expense-account-preview" aria-live="polite">
                <span>Akun COA</span>
                <strong data-expense-account>504 — Beban BBM (Solar)</strong>
                <small>Kategori ditampilkan terpisah di riwayat dan laporan.</small>
            </div>

            <section class="payment-journal expense-journal" aria-labelledby="expense-journal-heading">
                <header class="payment-journal-heading">
                    <div><span class="payment-journal-icon" aria-hidden="true"><x-admin.icon name="book-open" size="lg" /></span><span><strong id="expense-journal-heading">Jurnal terbentuk otomatis</strong><small>Pratinjau akun debit dan kredit berdasarkan kategori dan sumber dana</small></span></div>
                </header>
                <div class="expense-journal-lines">
                    <div><span>Debit</span><strong data-expense-debit>504 · Beban BBM (Solar)</strong></div>
                    <div><span>Kredit</span><strong data-expense-credit>101 · Kas Tunai</strong></div>
                </div>
            </section>

            <div class="payment-actions">
                <a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}">Batal</a>
                <button class="button button-primary" type="submit"><x-admin.icon name="save" size="sm" />Simpan Pengeluaran</button>
            </div>
        </form>
    </section>
@endsection
