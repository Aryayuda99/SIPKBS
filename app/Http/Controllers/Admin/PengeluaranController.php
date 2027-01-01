<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePengeluaranRequest;
use App\Models\Coa;
use App\Models\Pengeluaran;
use App\Services\PengeluaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PengeluaranController extends Controller
{
    public function index(): View
    {
        $kategoriPengeluaran = Coa::query()
            ->whereIn('kode_coa', Coa::EXPENSE_CODES)
            ->where('is_active', true)
            ->orderBy('kode_coa')
            ->get(['id_coa', 'kode_coa', 'nama_akun'])
            ->map(fn (Coa $coa): array => [
                'id' => $coa->id_coa,
                'kode' => $coa->kode_coa,
                'nama' => $coa->nama_tampil,
            ])
            ->all();

        $akunKasBank = Coa::query()
            ->whereIn('kode_coa', Coa::CASH_BANK_CODES)
            ->where('is_active', true)
            ->orderBy('kode_coa')
            ->get(['id_coa', 'kode_coa', 'nama_akun']);

        $oldKey = old('kunci_permohonan');
        if ($oldKey && Pengeluaran::query()->where('kunci_permohonan', $oldKey)->exists()) {
            $oldKey = null;
        }

        $kunciPermohonan = $oldKey ?: (string) Str::uuid();

        return view('admin.transaksi.pengeluaran.index', compact('kategoriPengeluaran', 'akunKasBank', 'kunciPermohonan'));
    }

    public function store(StorePengeluaranRequest $request, PengeluaranService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        $service->store($data, $request->file('bukti_pengeluaran'));

        return redirect()
            ->route('admin.pengeluaran.index')
            ->with('success', 'Pengeluaran berhasil disimpan dan jurnal telah dibuat.');
    }

    public function destroy(Pengeluaran $pengeluaran, PengeluaranService $service): RedirectResponse
    {
        $service->delete($pengeluaran);

        return redirect()
            ->route('admin.riwayat.index')
            ->with('success', 'Transaksi pengeluaran berhasil dihapus dan jurnal terkait telah di-rollback.');
    }
}
