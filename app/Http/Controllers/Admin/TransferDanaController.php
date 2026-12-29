<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTransferDanaRequest;
use App\Models\Coa;
use App\Models\TransferDana;
use App\Services\SaldoKasBankService;
use App\Services\TransferDanaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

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

    public function showProof(TransferDana $transferDana)
    {
        $path = $transferDana->bukti_transaksi;

        abort_unless(is_string($path) && str_starts_with($path, 'transfer/') && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
