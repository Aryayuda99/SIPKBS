@extends('layouts.admin')

@section('title', 'Jurnal Umum | SIPKBS')
@section('heading', 'Jurnal Umum')
@section('description', 'Pencatatan akuntansi otomatis berdasarkan transaksi')
@section('current', 'Jurnal Umum')

@section('content')
    @php
        $balanced = round((float) $totalDebit, 2) === round((float) $totalKredit, 2);
        $dateRangeLabel = $filters['tanggal_awal'] || $filters['tanggal_akhir']
            ? ($filters['tanggal_awal'] ? \Carbon\Carbon::parse($filters['tanggal_awal'])->format('d/m/Y') : 'Awal')
                .' – '.($filters['tanggal_akhir'] ? \Carbon\Carbon::parse($filters['tanggal_akhir'])->format('d/m/Y') : 'Sekarang')
            : 'Semua Tanggal';
    @endphp

    <div class="journal-page">
        <section class="journal-summary" aria-label="Ringkasan jurnal">
            <div class="journal-summary-card">
                <span>Total Debit</span>
                <strong>Rp{{ number_format((float) $totalDebit, 0, ',', '.') }}</strong>
            </div>
            <div class="journal-summary-card">
                <span>Total Kredit</span>
                <strong>Rp{{ number_format((float) $totalKredit, 0, ',', '.') }}</strong>
            </div>
            <div class="journal-summary-card {{ $balanced ? 'journal-summary-card--balanced' : 'journal-summary-card--unbalanced' }}">
                <span>Status Jurnal</span>
                <strong><span aria-hidden="true">{{ $balanced ? '✓' : '!' }}</span>{{ $balanced ? 'Jurnal Seimbang' : 'Jurnal Tidak Seimbang' }}</strong>
                <small>{{ $balanced ? 'Total debit dan kredit sesuai' : 'Periksa kembali pencatatan jurnal' }}</small>
            </div>
        </section>

        <section class="journal-toolbar-panel" aria-label="Pencarian dan ekspor jurnal">
            <form class="journal-quick-filter" action="{{ route('admin.jurnal.index') }}" method="GET">
                <label class="journal-search" for="journal-search">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4.2 4.2"/></svg>
                    <input id="journal-search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Cari nomor referensi...">
                </label>
                <select class="journal-account-select" name="akun" aria-label="Filter akun">
                    <option value="">Semua Akun</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->kode_coa }}" @selected($filters['akun'] === $account->kode_coa)>{{ $account->kode_coa }} — {{ $account->nama_akun }}</option>
                    @endforeach
                </select>
                <input type="hidden" name="tanggal_awal" value="{{ $filters['tanggal_awal'] }}">
                <input type="hidden" name="tanggal_akhir" value="{{ $filters['tanggal_akhir'] }}">
                <button class="journal-date-trigger" type="button" data-open-modal="journal-filter-modal" aria-label="Pilih rentang tanggal">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17"/></svg>
                    <span>{{ $dateRangeLabel }}</span>
                </button>
                <button class="button button-primary journal-filter-button" type="button" data-open-modal="journal-filter-modal">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>
                    Filter
                </button>
            </form>

            <div class="journal-export-actions">
                <a class="button button-quiet" href="{{ route('admin.jurnal.export.pdf', request()->query()) }}" target="_blank" rel="noopener">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/></svg>Ekspor PDF
                </a>
                <a class="button button-quiet" href="{{ route('admin.jurnal.export.excel', request()->query()) }}">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/></svg>Ekspor Excel
                </a>
            </div>
        </section>

        <section class="journal-table-panel" aria-labelledby="journal-table-title">
            <div class="journal-table-heading">
                <div><h2 id="journal-table-title">Daftar Jurnal Umum</h2><p>{{ $details->total() }} baris jurnal sesuai filter</p></div>
            </div>
            <div class="journal-table-scroll">
                <table class="journal-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor Referensi</th>
                            <th>Keterangan</th>
                            <th>Kode Akun</th>
                            <th>Nama Akun</th>
                            <th class="text-right">Debit</th>
                            <th class="text-right">Kredit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($details as $detail)
                            <tr>
                                <td>{{ $detail->tanggal_label }}</td>
                                <td><span class="journal-reference">{{ $detail->referensi }}</span></td>
                                <td>{{ $detail->keterangan_tampil }}</td>
                                <td><span class="journal-account-code">{{ $detail->coa?->kode_coa ?? '—' }}</span></td>
                                <td>{{ $detail->coa?->nama_akun ?? 'Akun tidak ditemukan' }}</td>
                                <td class="text-right">{{ (float) $detail->nominal_debit > 0 ? 'Rp'.number_format((float) $detail->nominal_debit, 0, ',', '.') : '—' }}</td>
                                <td class="text-right">{{ (float) $detail->nominal_kredit > 0 ? 'Rp'.number_format((float) $detail->nominal_kredit, 0, ',', '.') : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td class="journal-empty" colspan="7">Tidak ada detail jurnal yang sesuai dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5">Total dari semua hasil filter</th>
                            <th class="text-right">Rp{{ number_format((float) $totalDebit, 0, ',', '.') }}</th>
                            <th class="text-right">Rp{{ number_format((float) $totalKredit, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="journal-pagination">{{ $details->links() }}</div>
        </section>
    </div>

    <div class="transaction-modal-backdrop" id="journal-filter-modal" data-modal hidden>
        <section class="transaction-modal transaction-modal--filter" role="dialog" aria-modal="true" aria-labelledby="journal-filter-title">
            <header class="transaction-modal-header">
                <div><span class="transaction-eyebrow">BALI SUNARAN</span><h2 id="journal-filter-title">Filter Jurnal Umum</h2></div>
                <button class="transaction-modal-close" type="button" data-close-modal aria-label="Tutup">×</button>
            </header>
            <form action="{{ route('admin.jurnal.index') }}" method="GET">
                <div class="transaction-modal-body transaction-filter-modal-body">
                    <label class="transaction-field">Nomor Referensi
                        <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Contoh: TRX-250617-P0001">
                    </label>
                    <label class="transaction-field">Akun
                        <select name="akun"><option value="">Semua Akun</option>@foreach ($accounts as $account)<option value="{{ $account->kode_coa }}" @selected($filters['akun'] === $account->kode_coa)>{{ $account->kode_coa }} — {{ $account->nama_akun }}</option>@endforeach</select>
                    </label>
                    <div class="journal-date-fields">
                        <label class="transaction-field">Tanggal Mulai<input type="date" name="tanggal_awal" value="{{ $filters['tanggal_awal'] }}"></label>
                        <label class="transaction-field">Tanggal Selesai<input type="date" name="tanggal_akhir" value="{{ $filters['tanggal_akhir'] }}"></label>
                    </div>
                </div>
                <footer class="transaction-modal-footer transaction-modal-footer--spread">
                    <a class="transaction-reset-link" href="{{ route('admin.jurnal.index') }}">Atur Ulang</a>
                    <div><button class="button button-quiet" type="button" data-close-modal>Batal</button><button class="button button-primary" type="submit">Terapkan Filter</button></div>
                </footer>
            </form>
        </section>
    </div>
@endsection
