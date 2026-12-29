@extends('layouts.admin')

@section('title', 'Pelanggan | Admin Bali Sunaran')
@section('heading', 'Data Pelanggan')
@section('description', 'Kelola daftar pelanggan layanan kuras limbah Bali Sunaran')
@section('current', 'Pelanggan')

@section('content')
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
                <strong>Tindakan tidak dapat diproses.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <section class="transaction-card transaction-work-card" aria-label="Daftar pelanggan">
        <div class="transaction-toolbar">
            <form class="transaction-search" action="{{ route('admin.pelanggan.index') }}" method="GET">
                <x-admin.icon name="search" size="sm" />
                <input id="customer-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, telepon, atau alamat pelanggan..." aria-label="Cari pelanggan">
            </form>

            <div class="transaction-toolbar-actions">
                <a class="button button-primary" href="{{ route('admin.pelanggan.create') }}">
                    <x-admin.icon name="plus" size="sm" />Tambah Pelanggan
                </a>
            </div>
        </div>

        <div class="transaction-table-wrap transaction-work-table-wrap">
            <table class="transaction-table transaction-work-table">
                <thead>
                    <tr>
                        <th>Nama Pelanggan <span class="work-total-count">({{ $pelanggan->total() }})</span></th>
                        <th>Nomor Telepon</th>
                        <th>Alamat</th>
                        <th>Total Pekerjaan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pelanggan as $item)
                        <tr>
                            <td><strong class="work-customer">{{ $item->nama_pelanggan }}</strong></td>
                            <td>{{ $item->no_telp }}</td>
                            <td>{{ $item->alamat }}</td>
                            <td><span class="status-pill {{ $item->pekerjaan_count > 0 ? 'status-pill--complete' : 'status-pill--pending' }}">{{ $item->pekerjaan_count }} pekerjaan</span></td>
                            <td>
                                <div class="transaction-row-actions">
                                    <a class="transaction-detail-trigger" href="{{ route('admin.pelanggan.edit', $item) }}">
                                        <x-admin.icon name="pencil" size="sm" />Edit
                                    </a>
                                    <form class="transaction-delete-form" action="{{ route('admin.pelanggan.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus pelanggan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="transaction-icon-action transaction-icon-action--danger" type="submit" aria-label="Hapus {{ $item->nama_pelanggan }}" title="Hapus pelanggan">
                                            <x-admin.icon name="trash-2" size="sm" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="transaction-empty">
                                    <strong>Belum ada data pelanggan</strong>
                                    <span>Tambahkan pelanggan untuk mulai mencatat pekerjaan layanan.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pelanggan->hasPages())
            <div class="transaction-pagination">
                <span>Menampilkan {{ $pelanggan->firstItem() ?? 0 }}–{{ $pelanggan->lastItem() ?? 0 }} dari {{ $pelanggan->total() }} pelanggan</span>
                {{ $pelanggan->links() }}
            </div>
        @endif
    </section>
@endsection
