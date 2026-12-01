@extends('layouts.admin')

@section('title', 'Pekerjaan | Pencatatan Transaksi')

@section('content')
<div class="transaction-tabs" role="tablist" aria-label="Jenis transaksi">
    <button class="transaction-tab is-active" role="tab" aria-selected="true">Pekerjaan</button>
    <button class="transaction-tab" role="tab" aria-selected="false" disabled>Pembayaran</button>
    <button class="transaction-tab" role="tab" aria-selected="false" disabled>Pengeluaran</button>
    <button class="transaction-tab" role="tab" aria-selected="false" disabled>Modal &amp; Pinjaman</button>
</div>

<section class="jobs-card" aria-label="Daftar pekerjaan">
    <div class="jobs-toolbar">
        <label class="search-box"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg><input id="job-search" type="search" placeholder="Cari ID atau nama pelanggan..." aria-label="Cari ID atau nama pelanggan"></label>
        <div class="toolbar-actions">
            <label class="filter-select"><span class="visually-hidden">Filter status</span><select id="job-filter"><option value="all">Semua Status</option><option value="Dipesan">Dipesan</option><option value="Selesai">Selesai</option></select></label>
            <button class="button button-primary" type="button" data-open-add><span class="plus-icon">+</span>Tambah Pekerjaan</button>
        </div>
    </div>
    <div class="table-scroll"><table class="jobs-table"><thead><tr><th>ID Pekerjaan</th><th>Tanggal</th><th>Pelanggan</th><th>Nilai Jasa</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="jobs-body"></tbody></table></div>
    <div class="jobs-footer"><p id="jobs-count" aria-live="polite"></p><nav id="jobs-pagination" class="pagination" aria-label="Halaman pekerjaan"></nav></div>
</section>

<div class="modal-backdrop" id="job-modal" hidden>
    <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="job-modal-title">
        <header class="modal-header"><div><span class="eyebrow">BALI SUNARAN</span><h2 id="job-modal-title">Tambah Pekerjaan</h2></div><button class="icon-button" type="button" data-close-modal aria-label="Tutup">×</button></header>
        <form id="job-form" novalidate>
            <div class="modal-body"><div class="form-grid">
                <label class="form-field">Kode Pekerjaan<input id="form-code" readonly></label>
                <label class="form-field">Pelanggan<select id="form-customer" required><option value="">Pilih pelanggan</option><option>I Wayan Suardika</option><option>Ni Made Ariani</option><option>Hotel Puri Sanur</option><option>Komang Adnyana</option><option>Warung Mina</option><option>CV Tirta Bali</option><option>Villa Purnama</option></select><small class="field-error">Pelanggan wajib dipilih.</small></label>
                <label class="form-field">Tanggal Pekerjaan<input id="form-date" type="date" required><small class="field-error">Tanggal pekerjaan wajib diisi.</small></label>
                <label class="form-field">Alamat Pekerjaan<input id="form-address" type="text" placeholder="Alamat lengkap pekerjaan" required><small class="field-error">Alamat pekerjaan wajib diisi.</small></label>
                <label class="form-field">Jenis Jasa<input value="Jasa Kuras Limbah" readonly></label>
                <label class="form-field">Harga Jasa<input id="form-price" type="number" min="1" step="1" value="1500000" required><small class="field-error">Harga jasa harus lebih besar dari 0.</small></label>
                <label class="form-field form-field--wide">Catatan (opsional)<textarea id="form-note" rows="2" placeholder="Catatan tambahan"></textarea></label>
            </div><p class="form-notice">Status pekerjaan baru akan tercatat sebagai Dipesan. Pekerjaan akan menjadi Selesai setelah pembayaran diterima dan dicatat.</p></div>
            <footer class="modal-footer"><button class="button button-quiet" type="button" data-close-modal>Batal</button><button class="button button-primary" type="submit">Simpan Pekerjaan</button></footer>
        </form>
    </section>
</div>

<div class="modal-backdrop" id="detail-modal" hidden>
    <section class="modal-card modal-card--detail" role="dialog" aria-modal="true" aria-labelledby="detail-title">
        <header class="modal-header"><div><span class="eyebrow">BALI SUNARAN</span><h2 id="detail-title">Detail Pekerjaan</h2></div><button class="icon-button" type="button" data-close-modal aria-label="Tutup">×</button></header>
        <div class="modal-body"><dl class="detail-grid" id="detail-content"></dl></div>
        <footer class="modal-footer"><button class="button button-quiet" type="button" data-close-modal>Tutup</button></footer>
    </section>
</div>
<div id="jobs-toast" class="jobs-toast" role="status" aria-live="polite"></div>
@endsection
