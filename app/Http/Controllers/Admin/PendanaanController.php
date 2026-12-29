<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePendanaanRequest;
use App\Models\Coa;
use App\Models\TransaksiPendanaan;
use App\Services\PendanaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PendanaanController extends Controller
{
    public function index(): View
    {
        $jenisTransaksi = [
            [
                'value' => PendanaanService::ADD_CAPITAL,
                'kode' => '301',
                'label' => '301 — Modal Pemilik (Tambahan Modal)',
                'akun' => 'Modal Pemilik',
                'direction' => 'in',
            ],
            [
                'value' => PendanaanService::RECEIVE_LOAN,
                'kode' => '201',
                'label' => '201 — Utang Bank (Penerimaan Pinjaman)',
                'akun' => 'Utang Bank',
                'direction' => 'in',
            ],
            [
                'value' => PendanaanService::REPAY_LOAN,
                'kode' => '201',
                'label' => '201 — Utang Bank (Pembayaran Pokok Pinjaman)',
                'akun' => 'Utang Bank',
                'direction' => 'out',
            ],
            [
                'value' => PendanaanService::PAY_INTEREST,
                'kode' => '502',
                'label' => '502 — Beban Operasional (Pembayaran Bunga Pinjaman)',
                'akun' => 'Beban Operasional',
                'direction' => 'out',
            ],
        ];

        $akunKasBank = Coa::query()
            ->whereIn('kode_coa', Coa::CASH_BANK_CODES)
            ->where('is_active', true)
            ->orderBy('kode_coa')
            ->get(['id_coa', 'kode_coa', 'nama_akun']);

        $oldKey = old('kunci_permohonan');
        if ($oldKey && TransaksiPendanaan::query()->where('kunci_permohonan', $oldKey)->exists()) {
            $oldKey = null;
        }

        $kunciPermohonan = $oldKey ?: (string) Str::uuid();

        return view('admin.transaksi.pendanaan.index', compact('jenisTransaksi', 'akunKasBank', 'kunciPermohonan'));
    }

    public function store(StorePendanaanRequest $request, PendanaanService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        $service->store($data, $request->file('bukti_transaksi'));

        return redirect()
            ->route('admin.pendanaan.index')
            ->with('success', 'Transaksi pendanaan berhasil disimpan dan jurnal telah dibuat.');
    }

    public function destroy(TransaksiPendanaan $pendanaan, PendanaanService $service): RedirectResponse
    {
        $service->delete($pendanaan);

        return redirect()
            ->route('admin.riwayat.index')
            ->with('success', 'Transaksi pendanaan berhasil dihapus dan jurnal terkait telah di-rollback.');
    }
}
