<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTransferKasBankRequest;
use App\Models\TransferKasBank;
use App\Services\SaldoKasBankService;
use App\Services\TransferKasBankService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransferKasBankController extends Controller
{
    public function index(SaldoKasBankService $saldoKasBankService): View
    {
        $saldoAkun = $saldoKasBankService->getCurrentBalances(['101', '102']);
        $oldKey = old('kunci_permohonan');
        if ($oldKey && TransferKasBank::query()->where('kunci_permohonan', $oldKey)->exists()) {
            $oldKey = null;
        }

        return view('admin.transaksi.transfer-kas-bank.index', [
            'saldoAkun' => $saldoAkun,
            'kunciPermohonan' => $oldKey ?: (string) Str::uuid(),
        ]);
    }

    public function store(
        StoreTransferKasBankRequest $request,
        TransferKasBankService $transferKasBankService
    ): RedirectResponse {
        $transfer = $transferKasBankService->store($request->validated());

        return redirect()->route('admin.transfer-kas-bank.index')->with(
            'success',
            'Transfer '.$transfer->nomor_transfer.' berhasil disimpan dan jurnal telah dibuat.'
        );
    }
}
