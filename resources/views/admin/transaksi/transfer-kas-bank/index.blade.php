@extends('layouts.admin')

@section('title', 'Transfer Antar Kas/Bank | Pencatatan Transaksi')
@section('heading', 'Pencatatan Transaksi')
@section('description', 'Kelola pekerjaan dan transaksi operasional')
@section('current', 'Pencatatan Transaksi')

@section('content')
    <nav class="transaction-tabs" aria-label="Jenis transaksi">
        <a class="transaction-tab" href="{{ route('admin.pekerjaan.index') }}"><x-admin.icon name="clipboard-list" size="sm" />Pekerjaan</a>
        <a class="transaction-tab" href="{{ route('admin.pembayaran.index') }}"><x-admin.icon name="wallet" size="sm" />Pembayaran</a>
        <a class="transaction-tab" href="{{ route('admin.pengeluaran.index') }}"><x-admin.icon name="trending-down" size="sm" />Pengeluaran</a>
        <a class="transaction-tab" href="{{ route('admin.pendanaan.index') }}"><x-admin.icon name="hand-coins" size="sm" />Modal &amp; Pinjaman</a>
        <span class="transaction-tab is-active" aria-current="page"><x-admin.icon name="arrow-left-right" size="sm" class="icon-active-bold" />Transfer Antar Kas/Bank</span>
    </nav>

    @if (session('success'))<div class="transaction-alert transaction-alert--success" role="status"><x-admin.icon name="circle-check" size="sm" /><span>{{ session('success') }}</span></div>@endif
    @if ($errors->any())
        <div class="transaction-alert transaction-alert--error" role="alert">
            <x-admin.icon name="triangle-alert" size="sm" />
            <div>
                <strong>Transfer belum disimpan. Periksa kembali data berikut.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <section class="transaction-card payment-card expense-card" aria-labelledby="transfer-heading">
        <header class="payment-section-heading">
            <span class="payment-step" aria-hidden="true"><x-admin.icon name="arrow-left-right" size="lg" /></span>
            <div><h2 id="transfer-heading">Transfer Antar Kas/Bank</h2><p>Pindahkan saldo antara Kas Tunai dan Bank Operasional</p></div>
        </header>

        <div class="transfer-balances" aria-label="Saldo terkini">
            @foreach ($saldoAkun as $kode => $akun)
                <div class="transfer-balance-card" data-transfer-balance="{{ $kode }}" data-balance-cents="{{ $akun['saldo_sen'] }}">
                    <span class="transfer-balance-label"><x-admin.icon :name="(string) $kode === '101' ? 'banknote' : 'landmark'" size="sm" />{{ $kode }} · {{ $akun['nama_akun'] }}</span>
                    <strong>Rp{{ number_format($akun['saldo_sen'] / 100, 0, ',', '.') }}</strong>
                    <small>Saldo berdasarkan jurnal tercatat</small>
                </div>
            @endforeach
        </div>

        <form action="{{ route('admin.transfer-kas-bank.store') }}" method="POST" data-transfer-form>
            @csrf
            <input type="hidden" name="kunci_permohonan" value="{{ $kunciPermohonan }}">
            <div class="payment-fields payment-fields--three expense-fields">
                <label class="transaction-field">Tanggal Transfer
                    <input type="date" name="tanggal_transfer" value="{{ old('tanggal_transfer', now()->toDateString()) }}" required>
                    @error('tanggal_transfer')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Akun Sumber
                    <select name="kode_akun_sumber" data-transfer-source required>
                        <option value="101" @selected(old('kode_akun_sumber', '101') === '101')>Kas Tunai (101)</option>
                        <option value="102" @selected(old('kode_akun_sumber') === '102')>Bank Operasional (102)</option>
                    </select>
                    @error('kode_akun_sumber')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Akun Tujuan
                    <select name="kode_akun_tujuan" data-transfer-destination required>
                        <option value="102" @selected(old('kode_akun_tujuan', '102') === '102')>Bank Operasional (102)</option>
                        <option value="101" @selected(old('kode_akun_tujuan') === '101')>Kas Tunai (101)</option>
                    </select>
                    @error('kode_akun_tujuan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Nominal Transfer
                    <span class="payment-currency-input"><span aria-hidden="true">Rp</span><input type="text" name="nominal_transfer" inputmode="numeric" value="{{ old('nominal_transfer') }}" placeholder="Masukkan nominal" required autocomplete="off" data-transfer-amount></span>
                    <small class="transaction-field-error" data-transfer-error hidden>Nominal transfer harus lebih besar dari nol dan tidak melebihi saldo sumber.</small>
                    @error('nominal_transfer')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field payment-field--wide">Keterangan
                    <input type="text" name="keterangan" maxlength="1000" value="{{ old('keterangan') }}" placeholder="Keterangan transfer (opsional)">
                    @error('keterangan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
            </div>

            <div class="transfer-preview" role="status" data-transfer-preview>
                <span data-transfer-source-label>101 · Kas Tunai</span><strong class="transfer-preview-arrow" aria-hidden="true"><x-admin.icon name="arrow-right" size="sm" /></strong><span data-transfer-destination-label>102 · Bank Operasional</span>
                <small>Jurnal transfer mendebit akun tujuan dan mengkredit akun sumber. Transfer tidak dicatat sebagai pendapatan atau beban.</small>
            </div>

            <div class="payment-actions">
                <a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}">Batal</a>
                <button class="button button-primary" type="submit" data-transfer-submit><x-admin.icon name="save" size="sm" />Simpan Transfer</button>
            </div>
        </form>
    </section>

    <style>
        .transfer-balances { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; margin:20px 0; }
        .transfer-balance-card { display:grid; gap:6px; padding:15px 17px; border:1px solid #e5eaf1; border-radius:10px; background:#f8faff; }
        .transfer-balance-card span { color:#718099; font-size:11px; }
        .transfer-balance-label { display:inline-flex; align-items:center; gap:6px; }
        .transfer-balance-label .admin-icon { color:#2866df; }
        .transfer-balance-card strong { color:#1d2d49; font-size:19px; }
        .transfer-balance-card small { color:#95a1b3; font-size:10.5px; }
        .transfer-preview { display:grid; grid-template-columns:auto 24px auto; align-items:center; justify-content:center; gap:10px; margin-top:20px; padding:16px; border-radius:9px; background:#f2f6fd; color:#2866df; font-size:12px; font-weight:700; }
        .transfer-preview strong { display:inline-grid; place-items:center; text-align:center; }
        .transfer-preview small { grid-column:1/-1; color:#718099; font-size:11px; font-weight:400; text-align:center; }
        @media(max-width:600px) { .transfer-balances { grid-template-columns:1fr; } .transfer-preview { grid-template-columns:1fr; text-align:center; } .transfer-preview strong { transform:rotate(90deg); } }
    </style>
@endsection
