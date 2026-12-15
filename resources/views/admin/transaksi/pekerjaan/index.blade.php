@extends('layouts.admin')

@section('title', 'Pekerjaan | Pencatatan Transaksi')
@section('heading', 'Pencatatan Transaksi')
@section('description', 'Kelola pekerjaan dan transaksi operasional')
@section('current', 'Pencatatan Transaksi')

@section('content')
    <nav class="transaction-tabs" aria-label="Jenis transaksi">
        <span class="transaction-tab is-active" aria-current="page"><x-admin.icon name="clipboard-list" size="sm" class="icon-active-fill" />Pekerjaan</span>
        @if (Route::has('admin.pembayaran.index'))
            <a class="transaction-tab" href="{{ route('admin.pembayaran.index') }}"><x-admin.icon name="wallet" size="sm" />Pembayaran</a>
        @else
            <span class="transaction-tab is-disabled" aria-disabled="true"><x-admin.icon name="wallet" size="sm" />Pembayaran</span>
        @endif
        <a class="transaction-tab" href="{{ route('admin.pengeluaran.index') }}"><x-admin.icon name="trending-down" size="sm" />Pengeluaran</a>
        <a class="transaction-tab" href="{{ route('admin.pendanaan.index') }}"><x-admin.icon name="hand-coins" size="sm" />Modal &amp; Pinjaman</a>
        <a class="transaction-tab" href="{{ route('admin.transfer-kas-bank.index') }}"><x-admin.icon name="arrow-left-right" size="sm" />Transfer Antar Kas/Bank</a>
    </nav>

    @if (session('success'))
        <div class="transaction-alert transaction-alert--success" role="status"><x-admin.icon name="circle-check" size="sm" /><span>{{ session('success') }}</span></div>
    @endif
    @if (session('error'))
        <div class="transaction-alert transaction-alert--error" role="alert"><x-admin.icon name="triangle-alert" size="sm" /><span>{{ session('error') }}</span></div>
    @endif

    @if ($errors->any())
        <div class="transaction-alert transaction-alert--error" role="alert">
            <x-admin.icon name="triangle-alert" size="sm" />
            <div>
                <strong>Periksa kembali data pekerjaan.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <section class="transaction-card transaction-work-card" aria-label="Daftar pekerjaan">
        <div class="transaction-toolbar">
            <form class="transaction-search" action="{{ route('admin.pekerjaan.index') }}" method="GET">
                <x-admin.icon name="search" size="sm" />
                <input id="work-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari ID atau nama pelanggan..." aria-label="Cari kode pekerjaan atau nama pelanggan">
                @foreach (['status', 'tanggal_mulai', 'tanggal_selesai'] as $filterName)
                    @if (! empty($filters[$filterName])) <input type="hidden" name="{{ $filterName }}" value="{{ $filters[$filterName] }}"> @endif
                @endforeach
            </form>

            <div class="transaction-toolbar-actions">
                <button class="button button-quiet transaction-filter-button" type="button" data-open-modal="work-filter-modal">
                    <x-admin.icon name="filter" size="sm" />
                    Filter
                    @if (($filters['status'] ?? '') !== '' || ($filters['tanggal_mulai'] ?? '') !== '' || ($filters['tanggal_selesai'] ?? '') !== '')
                        <span class="filter-active-dot" aria-label="Filter aktif"></span>
                    @endif
                    <x-admin.icon name="chevron-down" size="xs" class="transaction-chevron" />
                </button>
                <button class="button button-primary" type="button" data-open-modal="work-create-modal">
                    <x-admin.icon name="plus" size="sm" />Tambah Pekerjaan
                </button>
            </div>
        </div>

        <div class="transaction-table-wrap transaction-work-table-wrap">
            <table class="transaction-table transaction-work-table">
                <thead><tr>
                    <th>ID Pekerjaan <span class="work-total-count">({{ $pekerjaan->count() }})</span></th><th>Tanggal</th><th>Pelanggan</th><th>Nilai Jasa</th><th>Status</th><th>Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse ($pekerjaan as $item)
                        <tr>
                            <td><strong class="work-code">{{ $item->kode_pekerjaan }}</strong></td>
                            <td>{{ $item->tanggal_pekerjaan->format('d M Y') }}</td>
                            <td><strong class="work-customer">{{ $item->pelanggan?->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}</strong></td>
                            <td class="work-value">Rp{{ number_format((float) $item->nilai_jasa, 0, ',', '.') }}</td>
                            <td><span class="status-pill {{ strtolower($item->status) === 'selesai' ? 'status-pill--complete' : 'status-pill--pending' }}">{{ $item->status }}</span></td>
                            <td>
                                <div class="transaction-row-actions">
                                    <button class="transaction-detail-trigger" type="button" data-open-detail
                                        data-code="{{ $item->kode_pekerjaan }}"
                                        data-edit-url="{{ route('admin.pekerjaan.edit', $item) }}"
                                        data-date="{{ $item->tanggal_pekerjaan->format('d M Y') }}"
                                        data-customer="{{ $item->pelanggan?->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}"
                                        data-phone="{{ $item->pelanggan?->no_telp ?? '—' }}"
                                        data-work-address="{{ $item->alamat_lokasi_pekerjaan }}"
                                        data-service="{{ $item->jenis_layanan }}"
                                        data-value="Rp{{ number_format((float) $item->nilai_jasa, 0, ',', '.') }}"
                                        data-status="{{ $item->status }}"
                                        data-paid="{{ $item->pembayaran ? 'true' : 'false' }}"
                                        data-proof-url="{{ $item->pembayaran?->bukti_pembayaran ? route('admin.pembayaran.bukti', $item->pembayaran) : '' }}"
                                        data-costs="{{ $item->pembayaran?->biayaOtomatis->map(fn ($cost) => ['jenis' => $cost->jenis_biaya, 'nominal' => (float) $cost->nominal_biaya])->values()->toJson() ?? '[]' }}"
                                        aria-label="Lihat detail {{ $item->kode_pekerjaan }}">
                                        <x-admin.icon name="eye" size="sm" />
                                        Detail
                                    </button>
                                    @if (! $item->pembayaran)
                                        <form class="transaction-delete-form" action="{{ route('admin.pekerjaan.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus pekerjaan ini?')">
                                            @csrf @method('DELETE')
                                            <button class="transaction-icon-action transaction-icon-action--danger" type="submit" aria-label="Hapus {{ $item->kode_pekerjaan }}" title="Hapus pekerjaan">
                                                <x-admin.icon name="trash-2" size="sm" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="transaction-empty"><strong>Belum ada pekerjaan</strong><span>Tambahkan pekerjaan pertama untuk mulai mencatat layanan pelanggan.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </section>

    <div class="transaction-modal-backdrop" id="work-create-modal" data-modal hidden @if ($errors->hasAny(['pelanggan_id', 'nama_pelanggan', 'no_telp', 'alamat_pelanggan', 'tanggal_pekerjaan', 'alamat_lokasi_pekerjaan', 'nilai_jasa', 'keterangan'])) data-open-on-load="true" @endif>
        <section class="transaction-modal transaction-modal--create" role="dialog" aria-modal="true" aria-labelledby="work-create-title">
            <header class="transaction-modal-header">
                <div><span class="transaction-eyebrow">BALI SUNARAN</span><h2 id="work-create-title">Tambah Pekerjaan</h2></div>
                <button class="transaction-modal-close" type="button" data-close-modal aria-label="Tutup"><x-admin.icon name="x" size="sm" /></button>
            </header>
            <form action="{{ route('admin.pekerjaan.store') }}" method="POST">
                @csrf
                <div class="transaction-modal-body">
                    <div class="transaction-modal-grid">
                        <input type="hidden" name="pelanggan_id" id="pelanggan-id" value="{{ old('pelanggan_id', 'baru') }}">
                        <label class="transaction-field transaction-field--wide">Pilih pelanggan
                            <select id="customer-select" aria-label="Pilih pelanggan">
                                <option value="baru" @selected(old('pelanggan_id', 'baru') === 'baru')>+ Catat pelanggan baru (termasuk nama yang sama)</option>
                            @foreach ($pelanggan as $customer)
                                    <option value="{{ $customer->id_pelanggan }}" data-name="{{ $customer->nama_pelanggan }}" data-phone="{{ $customer->no_telp }}" data-address="{{ $customer->alamat }}" @selected((string) old('pelanggan_id') === (string) $customer->id_pelanggan)>{{ $customer->nama_pelanggan }} — {{ $customer->no_telp }} — {{ $customer->alamat }}</option>
                            @endforeach
                            </select>
                        </label>
                        <label class="transaction-field">Nama Pelanggan
                            <input name="nama_pelanggan" id="customer-name" maxlength="100" value="{{ old('nama_pelanggan', $pelanggan->firstWhere('id_pelanggan', old('pelanggan_id'))?->nama_pelanggan) }}" placeholder="Masukkan nama pelanggan" autocomplete="off" required>
                            @error('pelanggan_id')<small class="transaction-field-error">{{ $message }}</small>@enderror
                            @error('nama_pelanggan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="transaction-field">Nomor Telepon
                            <input name="no_telp" id="customer-phone" maxlength="20" value="{{ old('no_telp', $pelanggan->firstWhere('id_pelanggan', old('pelanggan_id'))?->no_telp) }}" placeholder="08xx xxxx xxxx" required>
                            @error('no_telp')<small class="transaction-field-error">{{ $message }}</small>@enderror
                        </label>
                        <div class="transaction-field">
                            <label for="customer-address">Alamat</label>
                            <input name="alamat_pelanggan" id="customer-address" value="{{ old('alamat_pelanggan', $pelanggan->firstWhere('id_pelanggan', old('pelanggan_id'))?->alamat) }}" placeholder="Alamat lengkap pelanggan" required>
                            @error('alamat_pelanggan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                            <label class="transaction-address-toggle"><input id="different-work-address" type="checkbox" @checked($errors->has('alamat_lokasi_pekerjaan') || (old('alamat_lokasi_pekerjaan') && old('alamat_lokasi_pekerjaan') !== old('alamat_pelanggan')))> Lokasi pekerjaan berbeda</label>
                            <div class="transaction-work-address-field" id="work-address-field" @if (! old('alamat_lokasi_pekerjaan') || old('alamat_lokasi_pekerjaan') === old('alamat_pelanggan')) hidden @endif>
                                <span>Alamat lokasi pekerjaan</span>
                                <input name="alamat_lokasi_pekerjaan" id="work-address" value="{{ old('alamat_lokasi_pekerjaan', old('alamat_pelanggan', $pelanggan->firstWhere('id_pelanggan', old('pelanggan_id'))?->alamat)) }}" placeholder="Alamat lokasi pekerjaan" required>
                                @error('alamat_lokasi_pekerjaan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <label class="transaction-field">Tanggal pekerjaan
                            <input type="date" name="tanggal_pekerjaan" value="{{ old('tanggal_pekerjaan') }}" required>
                            @error('tanggal_pekerjaan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="transaction-field">Jenis layanan
                            <input value="Jasa Kuras Limbah" readonly>
                        </label>
                        <label class="transaction-field">Nilai jasa (Rp)
                            <input id="nilai-jasa-display" type="text" inputmode="numeric" autocomplete="off" value="{{ old('nilai_jasa') ? number_format((float) old('nilai_jasa'), 0, ',', '.') : '' }}" placeholder="Contoh: 1.500.000" aria-describedby="nilai-jasa-error" required>
                            <input id="nilai-jasa-value" type="hidden" name="nilai_jasa" value="{{ old('nilai_jasa') }}">
                            @error('nilai_jasa')<small class="transaction-field-error" id="nilai-jasa-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="transaction-field">Keterangan
                            <input name="keterangan" value="{{ old('keterangan') }}" placeholder="Catatan tambahan">
                            @error('keterangan')<small class="transaction-field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                </div>
                <footer class="transaction-modal-footer">
                    <button class="button button-quiet" type="button" data-close-modal>Batal</button>
                    <button class="button button-primary" type="submit"><x-admin.icon name="save" size="sm" />Simpan Pekerjaan</button>
                </footer>
            </form>
        </section>
    </div>

    <div class="transaction-modal-backdrop" id="work-filter-modal" data-modal hidden>
        <section class="transaction-modal transaction-modal--filter" role="dialog" aria-modal="true" aria-labelledby="work-filter-title">
            <header class="transaction-modal-header">
                <div><span class="transaction-eyebrow">BALI SUNARAN</span><h2 id="work-filter-title">Filter Pekerjaan</h2></div>
                <button class="transaction-modal-close" type="button" data-close-modal aria-label="Tutup"><x-admin.icon name="x" size="sm" /></button>
            </header>
            <form action="{{ route('admin.pekerjaan.index') }}" method="GET">
                @if (! empty($filters['search']))<input type="hidden" name="search" value="{{ $filters['search'] }}">@endif
                <div class="transaction-modal-body transaction-filter-modal-body">
                    <label class="transaction-field">Status pekerjaan
                        <select name="status">
                            <option value="">Semua status</option>
                            <option value="dipesan" @selected(($filters['status'] ?? '') === 'dipesan')>Dipesan</option>
                            <option value="selesai" @selected(($filters['status'] ?? '') === 'selesai')>Selesai</option>
                        </select>
                    </label>
                    <div class="transaction-modal-grid">
                        <label class="transaction-field">Tanggal mulai<input type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] ?? '' }}"></label>
                        <label class="transaction-field">Tanggal selesai<input type="date" name="tanggal_selesai" value="{{ $filters['tanggal_selesai'] ?? '' }}"></label>
                    </div>
                </div>
                <footer class="transaction-modal-footer transaction-modal-footer--spread">
                    <a class="transaction-reset-link" href="{{ route('admin.pekerjaan.index', array_filter(['search' => $filters['search'] ?? null])) }}">Atur Ulang</a>
                    <div><button class="button button-quiet" type="button" data-close-modal>Batal</button><button class="button button-primary" type="submit">Terapkan Filter</button></div>
                </footer>
            </form>
        </section>
    </div>

    <div class="transaction-modal-backdrop" id="work-detail-modal" data-modal hidden>
        <section class="transaction-modal transaction-modal--detail" role="dialog" aria-modal="true" aria-labelledby="work-detail-title">
            <header class="transaction-modal-header">
                <div><span class="transaction-eyebrow">BALI SUNARAN</span><h2 id="work-detail-title">Detail Pekerjaan</h2></div>
                <button class="transaction-modal-close" type="button" data-close-modal aria-label="Tutup"><x-admin.icon name="x" size="sm" /></button>
            </header>
            <div class="transaction-detail-hero">
                <div><span id="detail-status" class="status-pill status-pill--pending">Dipesan</span><h3 id="detail-code">—</h3><p id="detail-customer">—</p></div>
                <div class="transaction-detail-value"><small>Nilai jasa</small><strong id="detail-value">—</strong></div>
            </div>
            <div class="transaction-modal-body transaction-detail-modal-body">
                <div class="transaction-detail-columns">
                    <section><h3>Informasi Pekerjaan</h3><dl class="transaction-modal-detail-grid">
                        <div><dt>Tanggal pekerjaan</dt><dd id="detail-date">—</dd></div>
                        <div><dt>Nomor telepon</dt><dd id="detail-phone">—</dd></div>
                        <div><dt>Alamat</dt><dd id="detail-work-address">—</dd></div>
                    </dl></section>
                    <section class="transaction-modal-costs"><h3>Rincian Biaya Otomatis</h3>
                        <div class="transaction-cost-list" id="detail-cost-list"><p>Biaya belum tercatat.</p></div>
                        <div class="transaction-cost-total"><span>Total Biaya</span><strong id="detail-cost-total">Rp0</strong></div>
                        <div class="transaction-work-net"><span>Hasil Pekerjaan</span><strong id="detail-work-net">—</strong></div>
                        <small>Biaya dapat disesuaikan khusus untuk pekerjaan ini.</small>
                    </section>
                </div>
            </div>
            <footer class="transaction-modal-footer">
                <button class="button button-quiet" type="button" data-close-modal>Tutup</button>
                <a class="button button-quiet" id="detail-proof-link" href="#" target="_blank" rel="noopener" hidden><x-admin.icon name="external-link" size="sm" />Lihat Bukti Pembayaran</a>
                <a class="button button-primary" id="detail-edit-link" href="#"><x-admin.icon name="pencil" size="sm" />Ubah Pekerjaan</a>
            </footer>
        </section>
    </div>
@endsection
