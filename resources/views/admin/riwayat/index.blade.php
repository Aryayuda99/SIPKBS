@extends('layouts.admin')

@section('title', 'Riwayat Transaksi | Admin Bali Sunaran')
@section('heading', 'Riwayat Transaksi')
@section('description', 'Seluruh transaksi keuangan tercatat')
@section('current', 'Riwayat Transaksi')

@section('content')
    <section class="transaction-card history-filter-card" aria-label="Filter riwayat transaksi">
        <form class="history-filters" method="GET" action="{{ route('admin.riwayat.index') }}">
            <label class="history-search">
                <x-admin.icon name="search" size="sm" />
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari transaksi..." aria-label="Cari transaksi">
            </label>
            <select name="akun" aria-label="Filter kategori akun">
                <option value="">Semua Kategori</option>
                @foreach ([
                    '101' => 'Kas Tunai',
                    '102' => 'Bank Operasional',
                    '401' => 'Pendapatan Jasa',
                    '501' => 'Beban Upah Pekerja',
                    '502' => 'Beban Uang Makan',
                    '503' => 'Beban Pembuangan Limbah',
                    '504' => 'Beban BBM (Solar)',
                    '505' => 'Beban Bunga Pinjaman',
                    '506' => 'Beban Perawatan Kendaraan',
                    '507' => 'Beban Operasional Kantor dan Komunikasi',
                    '201' => 'Utang Bank',
                    '301' => 'Modal Pemilik',
                ] as $code => $name)
                    <option value="{{ $code }}" @selected(request('akun') === $code)>{{ $code }} — {{ $name }}</option>
                @endforeach
            </select>
            <select name="jenis" aria-label="Filter jenis transaksi">
                <option value="">Semua Jenis</option>
                @foreach (['Pemasukan', 'Pengeluaran', 'Modal', 'Pinjaman', 'Transfer'] as $type)
                    <option value="{{ $type }}" @selected(request('jenis') === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <select name="sumber" aria-label="Filter sumber dana">
                <option value="">Semua Sumber Dana</option>
                <option value="101" @selected(request('sumber') === '101')>101 — Kas Tunai</option>
                <option value="102" @selected(request('sumber') === '102')>102 — Bank Operasional</option>
            </select>
            <label class="history-date-filter" aria-label="Rentang tanggal">
                <x-admin.icon name="calendar" size="sm" />
                <input type="date" name="dari" value="{{ request('dari') }}" aria-label="Tanggal mulai">
                <span aria-hidden="true">–</span>
                <input type="date" name="sampai" value="{{ request('sampai') }}" aria-label="Tanggal akhir">
            </label>
            <button class="button button-primary history-filter-submit" type="submit"><x-admin.icon name="filter" size="sm" />Terapkan</button>
        </form>
    </section>

    <section class="transaction-card history-table-card" aria-label="Daftar riwayat transaksi">
        <div class="transaction-table-wrap history-table-wrap">
            <table class="transaction-table history-table">
                <thead><tr>
                    <th>Tanggal</th><th>Nomor Referensi</th><th>Keterangan</th><th>Kategori / Akun COA</th><th>Jenis</th><th>Sumber Dana</th><th>Nominal</th><th>Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse ($transaksi as $item)
                        <tr>
                            <td>{{ $item->tanggalLabel }}</td>
                            <td><strong class="history-reference">{{ $item->referensi }}</strong></td>
                            <td><strong>{{ $item->keterangan }}</strong></td>
                            <td>{{ $item->kategori_akun }} · {{ $item->kode_coa }} — {{ $item->nama_akun }}</td>
                            <td><span class="history-type history-type--{{ \Illuminate\Support\Str::slug($item->jenis) }}">{{ $item->jenis }}</span></td>
                            <td>{{ $item->sumber_dana }}</td>
                            <td class="history-amount {{ (float) $item->nominal < 0 ? 'history-amount--out' : 'history-amount--in' }}">{{ (float) $item->nominal < 0 ? '−' : '+' }}Rp{{ number_format(abs((float) $item->nominal), 0, ',', '.') }}</td>
                            <td><a class="history-detail-link" href="{{ route('admin.riwayat.index', array_merge(request()->query(), ['detail' => $item->key])) }}"><x-admin.icon name="eye" size="sm" />Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="transaction-empty"><strong>Tidak ada transaksi yang sesuai</strong><span>Ubah filter atau kata kunci untuk melihat transaksi lainnya.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transaksi instanceof \Illuminate\Contracts\Pagination\Paginator || $transaksi instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <div class="transaction-pagination history-pagination">
                <span>Menampilkan {{ $transaksi->firstItem() ?? 0 }}–{{ $transaksi->lastItem() ?? 0 }} dari {{ $transaksi->total() }} transaksi</span>
                {{ $transaksi->links() }}
            </div>
        @endif
    </section>

    @if ($detail)
        @php($signedAmount = (float) $detail->nominal)
        <div class="transaction-modal-backdrop" id="history-detail-modal" data-modal data-open-on-load="true" hidden>
            <section class="transaction-modal history-detail-modal" role="dialog" aria-modal="true" aria-labelledby="history-detail-title">
                <header class="transaction-modal-header">
                    <div><span class="transaction-eyebrow">BALI SUNARAN</span><h2 id="history-detail-title">Detail Transaksi</h2></div>
                    <a class="transaction-modal-close" href="{{ route('admin.riwayat.index', request()->except('detail')) }}" aria-label="Tutup"><x-admin.icon name="x" size="sm" /></a>
                </header>
                <div class="history-detail-summary">
                    <span class="history-detail-icon {{ $signedAmount < 0 ? 'history-detail-icon--out' : 'history-detail-icon--in' }}"><x-admin.icon :name="$signedAmount < 0 ? 'trending-down' : 'trending-up'" size="lg" /></span>
                    <strong>{{ $detail->keterangan }}</strong>
                    <small>{{ $detail->referensi }}</small>
                    <b class="{{ $signedAmount < 0 ? 'history-amount--out' : 'history-amount--in' }}">{{ $signedAmount < 0 ? '−' : '+' }}Rp{{ number_format(abs($signedAmount), 0, ',', '.') }}</b>
                </div>
                <div class="history-detail-body">
                    <dl>
                        <div><dt>Tanggal</dt><dd>{{ $detail->tanggalLabel }}</dd></div>
                        <div><dt>Jenis Transaksi</dt><dd>{{ $detail->jenis }}</dd></div>
                        <div><dt>Kategori Akun</dt><dd>{{ $detail->kategori_akun }}</dd></div>
                        <div><dt>Akun COA</dt><dd>{{ $detail->kode_coa }} — {{ $detail->nama_akun }}</dd></div>
                        <div><dt>Sumber Dana</dt><dd>{{ $detail->kode_sumber }} — {{ $detail->sumber_dana }}</dd></div>
                        @if ($detail->jenis === 'Transfer')
                            <div><dt>Akun Tujuan</dt><dd>{{ $detail->kode_tujuan }} — {{ $detail->akun_tujuan }}</dd></div>
                        @endif
                        <div><dt>Bukti Transaksi</dt><dd>
                            @if ($detail->bukti)
                                <a href="{{ route('admin.riwayat.proof', ['source' => $detail->sourceType, 'id' => $detail->sourceId]) }}" target="_blank" rel="noopener"><x-admin.icon name="external-link" size="xs" />Lihat bukti transaksi</a>
                            @else
                                —
                            @endif
                        </dd></div>
                    </dl>
                    <h3>Rincian Jurnal</h3>
                    <div class="history-journal-table-wrap"><table class="transaction-table history-journal-table">
                        <thead><tr><th>Akun</th><th>Debit</th><th>Kredit</th></tr></thead>
                        <tbody>
                            @forelse ($detail->journalLines as $line)
                                <tr><td>{{ $line->coa?->kode_coa }} — {{ $line->coa?->nama_akun }}</td><td>Rp{{ number_format((float) $line->nominal_debit, 0, ',', '.') }}</td><td>Rp{{ number_format((float) $line->nominal_kredit, 0, ',', '.') }}</td></tr>
                            @empty
                                <tr><td colspan="3">Jurnal belum tersedia.</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                </div>
                <footer class="transaction-modal-footer"><a class="button button-quiet" href="{{ route('admin.riwayat.index', request()->except('detail')) }}">Tutup</a></footer>
            </section>
        </div>
    @endif
@endsection
