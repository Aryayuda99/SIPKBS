@extends('layouts.admin')

@section('title', 'Modal & Pinjaman | Pencatatan Transaksi')
@section('heading', 'Pencatatan Transaksi')
@section('description', 'Kelola pekerjaan dan transaksi operasional')
@section('current', 'Pencatatan Transaksi')

@section('content')
    <nav class="transaction-tabs" aria-label="Jenis transaksi">
        <a class="transaction-tab" href="{{ route('admin.pekerjaan.index') }}">Pekerjaan</a>
        <a class="transaction-tab" href="{{ route('admin.pembayaran.index') }}">Pembayaran</a>
        <a class="transaction-tab" href="{{ route('admin.pengeluaran.index') }}">Pengeluaran</a>
        <span class="transaction-tab is-active" aria-current="page">Modal &amp; Pinjaman</span>
    </nav>

    <section class="transaction-card payment-card expense-card" aria-labelledby="funding-heading">
        <header class="payment-section-heading">
            <span class="payment-step" aria-hidden="true">⌂</span>
            <div><h2 id="funding-heading">Modal &amp; Pinjaman</h2><p>Catat transaksi pendanaan usaha</p></div>
        </header>

        <form data-funding-form>
            <div class="payment-fields payment-fields--three expense-fields">
                <label class="transaction-field">Tanggal Transaksi
                    <input type="date" name="tanggal_transaksi" required>
                </label>
                <label class="transaction-field">Jenis Transaksi
                    <select name="jenis_transaksi" data-funding-type required>
                        @foreach ($jenisTransaksi as $jenis)
                            <option value="{{ $jenis['kode'] }}" data-name="{{ $jenis['akun'] }}">{{ $jenis['kode'] }} — {{ $jenis['nama'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="transaction-field">Nominal Transaksi
                    <span class="payment-currency-input"><span aria-hidden="true">Rp</span><input type="text" name="nominal_transaksi" inputmode="numeric" placeholder="0" autocomplete="off" required data-funding-amount></span>
                </label>
                <label class="transaction-field">Sumber Dana
                    <select name="kode_akun_sumber" data-funding-source required>
                        <option value="101" data-name="Kas Tunai">Kas Tunai (101)</option>
                        <option value="102" data-name="Bank Operasional">Bank Operasional (102)</option>
                    </select>
                </label>
                <label class="transaction-field">Keterangan
                    <input type="text" name="keterangan" maxlength="1000" placeholder="Tambahkan rincian transaksi">
                </label>
            </div>

            <div class="funding-accounting-note">
                <strong>Perlakuan akuntansi otomatis</strong>
                <p>Modal dan pinjaman tidak dicatat sebagai pendapatan. Pokok pinjaman juga tidak menjadi beban.</p>
            </div>

            <section class="payment-journal expense-journal" aria-labelledby="funding-journal-heading">
                <header class="payment-journal-heading">
                    <div><span class="payment-journal-icon" aria-hidden="true">▤</span><span><strong id="funding-journal-heading">Jurnal terbentuk otomatis</strong><small>Akun debit dan kredit mengikuti jenis transaksi yang dipilih</small></span></div>
                </header>
                <div class="expense-journal-lines">
                    <div><span>Debit</span><strong data-funding-debit>101 · Kas Tunai</strong></div>
                    <div><span>Kredit</span><strong data-funding-credit>301 · Modal Pemilik Bali Sunaran</strong></div>
                </div>
            </section>

            <div class="transaction-field expense-proof-field funding-proof-field">
                <label for="funding-proof">Bukti Transaksi</label>
                <div class="payment-upload">
                    <input class="payment-upload__input" id="funding-proof" type="file" name="bukti_transaksi" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" required data-funding-proof>
                    <span class="payment-upload__icon" aria-hidden="true">↑</span>
                    <span class="payment-upload__copy"><strong>Klik untuk unggah</strong> atau tarik file ke sini<small data-funding-file-label>PNG, JPG, atau PDF (maks. 5 MB)</small></span>
                </div>
            </div>

            <p class="expense-frontend-note">Formulir ini merupakan tampilan frontend. Penyimpanan transaksi belum diaktifkan.</p>
            <div class="payment-actions">
                <a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}">Batal</a>
                <button class="button button-primary" type="button" disabled>Simpan Transaksi</button>
            </div>
        </form>
    </section>
@endsection
