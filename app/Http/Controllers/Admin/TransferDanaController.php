<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTransferDanaRequest;
use App\Models\Coa;
use App\Models\TransferDana;
use App\Services\BuktiTransaksiStorage;
use App\Services\SaldoKasBankService;
use App\Services\TransferDanaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransferDanaController extends Controller
{
    public function index(SaldoKasBankService $saldoKasBankService): View
    {
        $akunKasBank = Coa::query()
            ->whereIn('kode_coa', Coa::CASH_BANK_CODES)
            ->where('is_active', true)
            ->orderBy('kode_coa')
            ->get(['id_coa', 'kode_coa', 'nama_akun']);

        $saldoAkun = $saldoKasBankService->getCurrentBalances(Coa::CASH_BANK_CODES);

        $oldKey = old('kunci_permohonan');
        if ($oldKey && TransferDana::query()->where('kunci_permohonan', $oldKey)->exists()) {
            $oldKey = null;
        }

        $riwayatTransfer = TransferDana::query()
            ->with(['akunAsal', 'akunTujuan', 'creator'])
            ->orderByDesc('tanggal_transfer')
            ->orderByDesc('id')
            ->paginate(10);

        return view('admin.transaksi.transfer.index', [
            'akunKasBank' => $akunKasBank,
            'saldoAkun' => $saldoAkun,
            'kunciPermohonan' => $oldKey ?: (string) Str::uuid(),
            'riwayatTransfer' => $riwayatTransfer,
        ]);
    }

    public function store(
        StoreTransferDanaRequest $request,
        TransferDanaService $transferDanaService
    ): RedirectResponse {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        $transfer = $transferDanaService->store($data, $request->file('bukti_transaksi'));

        return redirect()
            ->route('admin.transfer.index')
            ->with('success', 'Transfer '.$transfer->nomor_transfer.' berhasil disimpan dan jurnal telah dibuat.');
    }

    public function showProof(TransferDana $transferDana, BuktiTransaksiStorage $buktiStorage): StreamedResponse
    {
        return $buktiStorage->response($transferDana->bukti_transaksi, 'transfer/');
    }

    public function destroy(TransferDana $transferDana, TransferDanaService $transferDanaService): RedirectResponse
    {
        $transferDanaService->delete($transferDana);

        return redirect()
            ->route('admin.riwayat.index')
            ->with('success', 'Transaksi transfer dana berhasil dihapus dan jurnal terkait telah di-rollback.');
    }
}
