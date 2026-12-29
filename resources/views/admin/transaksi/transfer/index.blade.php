@extends('layouts.admin')

@section('title', 'Transfer Dana | Pencatatan Transaksi')
@section('heading', 'Transfer Dana')
@section('description', 'Pindahkan saldo internal antara Kas Tunai (101) dan Bank Operasional (102)')
@section('current', 'Transfer Dana')

@section('content')
    <nav class="transaction-tabs" aria-label="Jenis transaksi">
        <a class="transaction-tab" href="{{ route('admin.pekerjaan.index') }}"><x-admin.icon name="clipboard-list" size="sm" />Pekerjaan</a>
        <a class="transaction-tab" href="{{ route('admin.pembayaran.index') }}"><x-admin.icon name="wallet" size="sm" />Pembayaran</a>
        <a class="transaction-tab" href="{{ route('admin.pengeluaran.index') }}"><x-admin.icon name="trending-down" size="sm" />Pengeluaran</a>
        <a class="transaction-tab" href="{{ route('admin.pendanaan.index') }}"><x-admin.icon name="hand-coins" size="sm" />Modal &amp; Pinjaman</a>
        <span class="transaction-tab is-active" aria-current="page"><x-admin.icon name="arrow-left-right" size="sm" class="icon-active-bold" />Transfer Dana</span>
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

    @php
        $kasAccount = $akunKasBank->firstWhere('kode_coa', '101');
        $bankAccount = $akunKasBank->firstWhere('kode_coa', '102');
    @endphp

    <section class="transaction-card payment-card expense-card" aria-labelledby="transfer-heading">
        <header class="payment-section-heading">
            <span class="payment-step" aria-hidden="true"><x-admin.icon name="arrow-left-right" size="lg" /></span>
            <div><h2 id="transfer-heading">Transfer Dana Kas &amp; Bank</h2><p>Pindahkan saldo antara Kas Tunai (101) dan Bank Operasional (102)</p></div>
        </header>

        <div class="transfer-balances" aria-label="Saldo terkini">
            @foreach ($saldoAkun as $kode => $akun)
                <div class="transfer-balance-card" data-transfer-balance="{{ $akun['id_coa'] }}" data-transfer-code="{{ $kode }}" data-balance-cents="{{ $akun['saldo_sen'] }}">
                    <span class="transfer-balance-label"><x-admin.icon :name="(string) $kode === '101' ? 'banknote' : 'landmark'" size="sm" />{{ $kode }} · {{ $akun['nama_akun'] }}</span>
                    <strong>Rp{{ number_format($akun['saldo_sen'] / 100, 0, ',', '.') }}</strong>
                    <small>Saldo berdasarkan jurnal tercatat</small>
                </div>
            @endforeach
        </div>

        <form action="{{ route('admin.transfer.store') }}" method="POST" enctype="multipart/form-data" data-transfer-form>
            @csrf
            <input type="hidden" name="kunci_permohonan" value="{{ $kunciPermohonan }}">
            <div class="payment-fields payment-fields--three expense-fields">
                <label class="transaction-field">Tanggal Transfer
                    <input type="date" name="tanggal_transfer" value="{{ old('tanggal_transfer', now()->toDateString()) }}" required>
                    @error('tanggal_transfer')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Akun Asal
                    <select name="akun_asal_id" data-transfer-source required>
                        @foreach ($akunKasBank as $akun)
                            <option value="{{ $akun->id_coa }}" data-code="{{ $akun->kode_coa }}" data-name="{{ $akun->nama_tampil }}" @selected((string) old('akun_asal_id', $kasAccount?->id_coa) === (string) $akun->id_coa)>{{ $akun->nama_tampil }} ({{ $akun->kode_coa }})</option>
                        @endforeach
                    </select>
                    @error('akun_asal_id')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Akun Tujuan
                    <select name="akun_tujuan_id" data-transfer-destination required>
                        @foreach ($akunKasBank as $akun)
                            <option value="{{ $akun->id_coa }}" data-code="{{ $akun->kode_coa }}" data-name="{{ $akun->nama_tampil }}" @selected((string) old('akun_tujuan_id', $bankAccount?->id_coa) === (string) $akun->id_coa)>{{ $akun->nama_tampil }} ({{ $akun->kode_coa }})</option>
                        @endforeach
                    </select>
                    @error('akun_tujuan_id')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Nominal Transfer
                    <span class="payment-currency-input"><span aria-hidden="true">Rp</span><input type="text" name="nominal" inputmode="numeric" value="{{ old('nominal') }}" placeholder="Masukkan nominal" required autocomplete="off" data-transfer-amount></span>
                    <small class="transaction-field-error" data-transfer-error hidden>Nominal transfer harus lebih besar dari nol dan tidak melebihi saldo akun asal.</small>
                    @error('nominal')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <label class="transaction-field">Keterangan (Opsional)
                    <input type="text" name="keterangan" maxlength="1000" value="{{ old('keterangan') }}" placeholder="Contoh: Setoran kas ke rekening bank">
                    @error('keterangan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </label>
                <div class="transaction-field expense-proof-field">
                    <label for="transfer-proof">Bukti Transaksi (Opsional)</label>
                    <div class="payment-upload">
                        <input class="payment-upload__input" id="transfer-proof" type="file" name="bukti_transaksi" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" data-transfer-proof>
                        <span class="payment-upload__icon" aria-hidden="true"><x-admin.icon name="upload" size="lg" /></span>
                        <span class="payment-upload__copy"><strong>Klik untuk unggah</strong> atau tarik file ke sini<small data-transfer-file-label>PNG, JPG, atau PDF (opsional, maks. 5 MB)</small></span>
                    </div>
                    @error('bukti_transaksi')<small class="transaction-field-error">{{ $message }}</small>@enderror
                </div>
            </div>

            <div class="transfer-preview" role="status" data-transfer-preview>
                <span data-transfer-source-label>101 · Kas Tunai</span><strong class="transfer-preview-arrow" aria-hidden="true"><x-admin.icon name="arrow-right" size="sm" /></strong><span data-transfer-destination-label>102 · Bank Operasional</span>
                <small>Jurnal Transfer mendebit akun tujuan dan mengkredit akun asal. Transfer tidak masuk Laba Rugi.</small>
            </div>

            <div class="payment-actions">
                <a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}">Batal</a>
                <button class="button button-primary" type="submit" data-transfer-submit><x-admin.icon name="save" size="sm" />Simpan Transfer</button>
            </div>
        </form>
    </section>

    <section class="transaction-card transaction-work-card" style="margin-top: 20px;" aria-label="Daftar transfer dana">
        <div class="transaction-toolbar">
            <div><h3 style="margin:0; font-size:15px;">Riwayat Transfer Dana</h3></div>
        </div>
        <div class="transaction-table-wrap">
            <table class="transaction-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nomor Transfer</th>
                        <th>Akun Asal</th>
                        <th>Akun Tujuan</th>
                        <th>Nominal</th>
                        <th>Keterangan</th>
                        <th>Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayatTransfer as $item)
                        <tr>
                            <td>{{ $item->tanggal_transfer->format('d M Y') }}</td>
                            <td><strong>{{ $item->nomor_transfer }}</strong></td>
                            <td>{{ $item->akunAsal?->kode_coa }} · {{ $item->akunAsal?->nama_tampil }}</td>
                            <td>{{ $item->akunTujuan?->kode_coa }} · {{ $item->akunTujuan?->nama_tampil }}</td>
                            <td><strong>Rp{{ number_format((float) $item->nominal, 0, ',', '.') }}</strong></td>
                            <td>{{ $item->keterangan ?: '—' }}</td>
                            <td>
                                @if ($item->bukti_transaksi)
                                    <a href="{{ route('admin.transfer.bukti', $item) }}" target="_blank" rel="noopener">Lihat Bukti</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="transaction-empty">
                                    <strong>Belum ada transfer dana</strong>
                                    <span>Transfer antar Kas Tunai dan Bank Operasional akan tampil di sini.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($riwayatTransfer->hasPages())
            <div class="transaction-pagination">{{ $riwayatTransfer->links() }}</div>
        @endif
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
