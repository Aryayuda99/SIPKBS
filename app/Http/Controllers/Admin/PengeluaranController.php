<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePengeluaranRequest;
use App\Models\Coa;
use App\Services\PengeluaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengeluaranController extends Controller
{
    public function index(): View
    {
        $kategoriPengeluaran = Coa::query()
            ->whereIn('kode_coa', ['501', '502', '503', '504', '505', '506', '507'])
            ->where('is_active', true)
            ->orderBy('kode_coa')
            ->get(['kode_coa', 'nama_akun'])
            ->map(fn (Coa $coa): array => [
                'kode' => $coa->kode_coa,
                'nama' => $coa->nama_akun,
            ])
            ->all();

        return view('admin.transaksi.pengeluaran.index', compact('kategoriPengeluaran'));
    }

    public function store(StorePengeluaranRequest $request, PengeluaranService $service): RedirectResponse
    {
        $service->store($request->validated(), $request->file('bukti_pengeluaran'));

        return redirect()->route('admin.pengeluaran.index')->with('success', 'Pengeluaran berhasil disimpan dan jurnal telah dibuat.');
    }
}
