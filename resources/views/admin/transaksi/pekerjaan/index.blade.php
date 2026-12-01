@extends('layouts.admin')

@section('title', 'Pekerjaan | Pencatatan Transaksi')
@section('heading', 'Pencatatan Transaksi')
@section('description', 'Kelola pekerjaan jasa kuras limbah dan pantau status pembayaran.')
@section('current', 'Pekerjaan')

@section('content')
    <div class="transaction-heading">
        <div>
            <h2>Daftar Pekerjaan</h2>
            <p>Kelola data pekerjaan dan pantau status pembayarannya.</p>
        </div>
        <a class="button button-primary" href="{{ route('admin.pekerjaan.create') }}">+ Tambah Pekerjaan</a>
    </div>

    @if (session('success')) <div class="transaction-alert transaction-alert--success" role="status">{{ session('success') }}</div> @endif
    @if (session('error')) <div class="transaction-alert transaction-alert--error" role="alert">{{ session('error') }}</div> @endif

    <section class="transaction-card" aria-label="Daftar pekerjaan">
        <form class="transaction-filters" action="{{ route('admin.pekerjaan.index') }}" method="GET">
            <label class="transaction-filter transaction-filter--search">Cari pekerjaan
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Kode, ID, atau nama pelanggan">
            </label>
            <label class="transaction-filter">Status
                <select name="status">
                    <option value="">Semua status</option>
                    <option value="dipesan" @selected(($filters['status'] ?? '') === 'dipesan')>Dipesan</option>
                    <option value="selesai" @selected(($filters['status'] ?? '') === 'selesai')>Selesai</option>
                </select>
            </label>
            <label class="transaction-filter">Tanggal mulai
                <input type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] ?? '' }}">
            </label>
            <label class="transaction-filter">Tanggal akhir
                <input type="date" name="tanggal_selesai" value="{{ $filters['tanggal_selesai'] ?? '' }}">
            </label>
            <div class="transaction-filter-actions">
                <button class="button button-primary" type="submit">Terapkan</button>
                <a class="button button-quiet" href="{{ route('admin.pekerjaan.index') }}">Reset</a>
            </div>
        </form>

        <div class="transaction-table-wrap">
            <table class="transaction-table">
                <thead><tr>
                    <th>Kode pekerjaan</th><th>Tanggal</th><th>Pelanggan</th><th>Telepon</th>
                    <th>Alamat pekerjaan</th><th>Jenis layanan</th><th>Nilai jasa</th><th>Status</th><th>Aksi</th>
                </tr></thead>
                <tbody>
                @forelse ($pekerjaan as $item)
                    <tr>
                        <td><strong>{{ $item->kode_pekerjaan }}</strong></td>
                        <td>{{ $item->tanggal_pekerjaan->format('d M Y') }}</td>
                        <td>{{ $item->pelanggan?->nama_pelanggan ?? 'Pelanggan tidak tersedia' }}</td>
                        <td>{{ $item->pelanggan?->no_telp ?? '—' }}</td>
                        <td>{{ $item->alamat_lokasi_pekerjaan }}</td>
                        <td>{{ $item->jenis_layanan }}</td>
                        <td>Rp{{ number_format((float) $item->nilai_jasa, 0, ',', '.') }}</td>
                        <td><span class="status-pill {{ strtolower($item->status) === 'selesai' ? 'status-pill--complete' : 'status-pill--pending' }}">{{ $item->status }}</span></td>
                        <td class="transaction-actions">
                            <a href="{{ route('admin.pekerjaan.show', $item) }}">Detail</a>
                            @if (! $item->pembayaran)
                                <a href="{{ route('admin.pekerjaan.edit', $item) }}">Edit</a>
                                <form action="{{ route('admin.pekerjaan.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus pekerjaan ini?')">
                                    @csrf @method('DELETE')
                                    <button class="transaction-link transaction-link--danger" type="submit">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="transaction-empty"><strong>Belum ada pekerjaan</strong><span>Tambahkan pekerjaan pertama untuk mulai mencatat layanan pelanggan.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="transaction-pagination">
            <span>Menampilkan {{ $pekerjaan->firstItem() ?? 0 }}–{{ $pekerjaan->lastItem() ?? 0 }} dari {{ $pekerjaan->total() }} pekerjaan</span>
            {{ $pekerjaan->links() }}
        </div>
    </section>
@endsection
