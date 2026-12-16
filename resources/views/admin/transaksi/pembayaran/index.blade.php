@extends('layouts.admin')

@section('title', 'Pembayaran | Pencatatan Transaksi')
@section('heading', 'Pencatatan Transaksi')
@section('description', 'Kelola pekerjaan dan transaksi operasional')
@section('current', 'Pencatatan Transaksi')

@section('content')
    <nav class="transaction-tabs" aria-label="Jenis transaksi">
        <a class="transaction-tab" href="{{ route('admin.pekerjaan.index') }}"><x-admin.icon name="clipboard-list" size="sm" />Pekerjaan</a>
        <span class="transaction-tab is-active" aria-current="page"><x-admin.icon name="wallet" size="sm" class="icon-active-bold" />Pembayaran</span>
        <a class="transaction-tab" href="{{ route('admin.pengeluaran.index') }}"><x-admin.icon name="trending-down" size="sm" />Pengeluaran</a>
        <a class="transaction-tab" href="{{ route('admin.pendanaan.index') }}"><x-admin.icon name="hand-coins" size="sm" />Modal &amp; Pinjaman</a>
        <a class="transaction-tab" href="{{ route('admin.transfer-kas-bank.index') }}"><x-admin.icon name="arrow-left-right" size="sm" />Transfer Antar Kas/Bank</a>
    </nav>

    @if ($errors->any())
        <div class="transaction-alert transaction-alert--error" role="alert">
            <x-admin.icon name="triangle-alert" size="sm" />
            <div>
                <strong>Periksa kembali data pembayaran.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    @if (session('success'))<div class="transaction-alert transaction-alert--success" role="status"><x-admin.icon name="circle-check" size="sm" /><span>{{ session('success') }}</span></div>@endif

    <form class="payment-page" id="payment-form" action="{{ Route::has('admin.pembayaran.store') ? route('admin.pembayaran.store') : '#' }}" method="POST" enctype="multipart/form-data" data-payment-form data-store-available="{{ Route::has('admin.pembayaran.store') ? 'true' : 'false' }}">
        @if (Route::has('admin.pembayaran.store')) @csrf @endif
        <section class="transaction-card payment-card" aria-labelledby="payment-work-heading">
            <header class="payment-section-heading">
                <span class="payment-step">1</span>
                <div><h2 id="payment-work-heading">Informasi Pekerjaan</h2><p>Pilih pekerjaan yang belum menerima pembayaran</p></div>
            </header>
            <div class="payment-fields payment-fields--three">
                <label class="transaction-field">ID Pekerjaan
                    <select name="pekerjaan_id" id="payment-work" required @disabled(count($pekerjaanBelumDibayar ?? []) === 0)>
                        <option value="">{{ count($pekerjaanBelumDibayar ?? []) === 0 ? 'Data pekerjaan belum tersedia' : 'Pilih ID pekerjaan' }}</option>
                        @foreach (($pekerjaanBelumDibayar ?? []) as $pekerjaan)
                            <option value="{{ $pekerjaan->id_pekerjaan }}" data-code="{{ $pekerjaan->kode_pekerjaan }}" data-customer="{{ $pekerjaan->pelanggan?->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}" data-value="{{ (float) $pekerjaan->nilai_jasa }}" @selected(old('pekerjaan_id') == $pekerjaan->id_pekerjaan)>{{ $pekerjaan->kode_pekerjaan }} — {{ $pekerjaan->pelanggan?->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}</option>
                        @endforeach
                    </select>
                    @error('pekerjaan_id')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Nama Pelanggan<input id="payment-customer" type="text" value="" placeholder="Otomatis dari pekerjaan" readonly></label>
                <label class="transaction-field">Nilai Jasa<input id="payment-service-value" type="text" value="" placeholder="Otomatis dari pekerjaan" readonly></label>
            </div>
            <div class="payment-notice" role="status"><x-admin.icon name="clock" size="md" /><div><strong>Belum pernah dicatat sebagai pembayaran</strong><p>Sistem memeriksa pekerjaan untuk mencegah transaksi ganda.</p></div></div>
        </section>

        <section class="transaction-card payment-card" aria-labelledby="payment-detail-heading">
            <header class="payment-section-heading">
                <span class="payment-step">2</span>
                <div><h2 id="payment-detail-heading">Detail Penerimaan Pembayaran</h2><p>Catat penerimaan dana dari pelanggan</p></div>
            </header>
            <div class="payment-fields payment-fields--three">
                <label class="transaction-field">Tanggal Pembayaran<input type="date" name="tanggal_pembayaran" value="{{ old('tanggal_pembayaran') }}" required>@error('tanggal_pembayaran')<small class="transaction-field-error">{{ $message }}</small>@enderror</label>
                <label class="transaction-field">Nominal Pembayaran
                    <span class="payment-currency-input"><span aria-hidden="true">Rp</span><input id="payment-amount" type="text" inputmode="numeric" name="nominal_pembayaran" value="{{ old('nominal_pembayaran') }}" placeholder="Masukkan nominal" required aria-describedby="payment-amount-help payment-amount-error" autocomplete="off"></span>
                    <small id="payment-amount-error" class="transaction-field-error" data-amount-error hidden>Nominal pembayaran wajib lebih dari nol.</small>
                    @error('nominal_pembayaran')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Sumber Penerimaan
                    <select name="kode_akun_penerimaan" id="payment-source" required><option value="">Pilih sumber penerimaan</option>@foreach ($akunKasBank as $akun)<option value="{{ $akun->kode_coa }}" @selected(old('kode_akun_penerimaan') === $akun->kode_coa)>{{ $akun->nama_akun }} ({{ $akun->kode_coa }})</option>@endforeach</select>
                    @error('kode_akun_penerimaan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field payment-field--wide">Keterangan<input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" placeholder="Keterangan tambahan (opsional)">@error('keterangan')<small class="transaction-field-error">{{ $message }}</small>@enderror</label>
                <div class="transaction-field payment-field--wide">
                    <label for="payment-proof">Upload Bukti Pembayaran</label>
                    <div class="payment-upload" data-upload-zone>
                        <input class="payment-upload__input" id="payment-proof" type="file" name="bukti_pembayaran" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" required data-proof-input>
                        <span class="payment-upload__icon" aria-hidden="true"><x-admin.icon name="upload" size="lg" /></span>
                        <span class="payment-upload__copy"><strong>Klik untuk unggah</strong> atau tarik file ke sini<small>PNG, JPG, atau PDF (maks. 5 MB)</small></span>
                    </div>
                    <div class="payment-file" data-file-preview hidden><span data-file-name></span><button class="payment-file__replace" type="button" data-replace-file><x-admin.icon name="pencil" size="xs" />Ganti</button><button class="payment-file__remove" type="button" data-remove-file><x-admin.icon name="trash-2" size="xs" />Hapus</button></div>
                    <small class="transaction-field-error" data-file-error hidden>Pilih file PNG, JPG/JPEG, atau PDF maksimal 5 MB.</small>
                    @error('bukti_pembayaran')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </div>
            </div>
        </section>

        <section class="transaction-card payment-card" aria-labelledby="payment-cost-heading">
            <header class="payment-section-heading">
                <span class="payment-step">3</span>
                <div><h2 id="payment-cost-heading">Rincian Biaya Otomatis</h2><p>Nilai dihitung otomatis setelah pekerjaan dipilih</p></div>
            </header>
            <div class="payment-cost-list">
                @foreach ([['501', 'Beban Upah Pekerja', 'wage'], ['503', 'Beban Pembuangan Limbah', 'disposal'], ['502', 'Beban Uang Makan', 'meal']] as [$code, $name, $key])
                    <div class="payment-cost-row" data-cost-row="{{ $key }}">
                        <div class="payment-cost-name"><span class="payment-coa">{{ $code }}</span><span><strong>{{ $name }}</strong><small>{{ $biayaDefaultLabel[$code] }}</small></span></div>
                        <label class="transaction-field">Nominal Biaya<span class="payment-currency-input"><span aria-hidden="true">Rp</span><input type="text" inputmode="numeric" name="biaya[{{ $code }}][nominal]" value="{{ $code === '501' ? '' : (float) $biayaDefault[$code] }}" data-cost-amount="{{ $key }}" data-default-value="{{ $biayaDefault[$code] }}" @if ($code === '501') data-wage-type="{{ $biayaDefault['501_jenis'] }}" @endif readonly required autocomplete="off"></span></label>
                        <label class="transaction-field">Sumber Dana<select name="biaya[{{ $code }}][akun]" data-cost-source required>@foreach ($akunKasBank as $akun)<option value="{{ $akun->kode_coa }}" @selected(old('biaya.'.$code.'.akun', '101') === $akun->kode_coa)>{{ $akun->nama_akun }} ({{ $akun->kode_coa }})</option>@endforeach</select>@error('biaya.'.$code.'.akun')<small class="transaction-field-error">{{ $message }}</small>@enderror</label>
                    </div>
                @endforeach
            </div>
            <div class="payment-totals"><div><small>Total Biaya Otomatis</small><strong data-total-cost>Rp0</strong></div><div><small>Hasil Bersih Pekerjaan</small><strong class="payment-net" data-net-value>Rp0</strong></div></div>
            <p class="payment-cost-note">Nominal dihitung di server dari aturan terbaru dan nilai jasa. BBM dicatat terpisah melalui tab Pengeluaran.</p>
        </section>

        <section class="transaction-card payment-card payment-journal" aria-labelledby="payment-journal-heading">
            <header class="payment-journal-heading"><div><span class="payment-journal-icon" aria-hidden="true"><x-admin.icon name="book-open" size="lg" /></span><span><strong id="payment-journal-heading">Jurnal &amp; Perubahan Saldo</strong><small>Dibentuk otomatis saat pembayaran berhasil disimpan</small></span></div><span class="payment-balanced"><x-admin.icon name="circle-check" size="xs" />Debit = Kredit</span></header>
            <div class="payment-journal-grid">
                <div><strong>PENERIMAAN PEMBAYARAN</strong><b data-receipt-debit>Debit 101 · Kas Tunai</b><span data-receipt-credit>Kredit 401 · Pendapatan Jasa — Rp0</span></div>
                <div><strong>BIAYA OTOMATIS</strong><b>Debit COA 501, 503, dan 502</b><span data-cost-credits>Kredit Kas Tunai sesuai sumber dana biaya</span></div>
            </div>
            <p class="payment-journal-note">Jurnal dibuat otomatis oleh sistem setelah pembayaran berhasil disimpan. Bagian ini hanya pratinjau, bukan input jurnal manual.</p>
            <div class="payment-actions"><a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}" data-cancel-payment>Batal</a><button class="button button-primary" type="submit" data-submit-payment disabled @disabled(! Route::has('admin.pembayaran.store'))><x-admin.icon name="save" size="sm" />Simpan Pembayaran</button></div>
        </section>
    </form>
@endsection
