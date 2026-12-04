<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePendanaanRequest;
use App\Services\PendanaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PendanaanController extends Controller
{
    public function index(): View
    {
        $jenisTransaksi = [
            ['value' => 'Tambahan Modal Pemilik', 'kode' => '301', 'label' => '301 — Modal Pemilik', 'akun' => 'Modal Pemilik Bali Sunaran'],
            ['value' => 'Penerimaan Pinjaman Bank', 'kode' => '201', 'label' => '201 — Utang Bank (Penerimaan Pinjaman Bank)', 'akun' => 'Utang Bank'],
            ['value' => 'Pembayaran Pokok Pinjaman', 'kode' => '201', 'label' => '201 — Utang Bank (Pembayaran Pokok Pinjaman)', 'akun' => 'Utang Bank'],
        ];

        return view('admin.transaksi.pendanaan.index', compact('jenisTransaksi'));
    }

    public function store(StorePendanaanRequest $request, PendanaanService $service): RedirectResponse
    {
        $service->store($request->validated(), $request->file('bukti_transaksi'));

        return redirect()->route('admin.pendanaan.index')->with('success', 'Transaksi pendanaan berhasil disimpan dan jurnal telah dibuat.');
    }
}
