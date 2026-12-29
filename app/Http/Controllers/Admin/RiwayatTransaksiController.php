<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\TransaksiPendanaan;
use App\Models\TransferDana;
use App\Services\BuktiTransaksiStorage;
use App\Services\PembayaranService;
use App\Services\PendanaanService;
use App\Services\PengeluaranService;
use App\Services\RiwayatTransaksiService;
use App\Services\TransferDanaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RiwayatTransaksiController extends Controller
{
    public function index(Request $request, RiwayatTransaksiService $service): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'akun' => ['nullable', Rule::in(Coa::SYSTEM_ACCOUNT_CODES)],
            'jenis' => ['nullable', Rule::in(['Pemasukan', 'Pengeluaran', 'Modal', 'Pinjaman', 'Transfer'])],
            'sumber' => ['nullable', Rule::in(Coa::CASH_BANK_CODES)],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'detail' => ['nullable', 'string', 'max:100'],
        ]);

        $transaksi = $service->paginate($filters);
        $detail = ! empty($filters['detail']) ? $service->detail($filters['detail']) : null;
        $accounts = Coa::query()->orderBy('kode_coa')->get(['kode_coa', 'nama_akun']);

        return view('admin.riwayat.index', compact('transaksi', 'detail', 'accounts'));
    }

    public function proof(
        string $source,
        int $id,
        RiwayatTransaksiService $service,
        BuktiTransaksiStorage $buktiStorage
    ): StreamedResponse {
        abort_unless(in_array($source, ['pembayaran', 'biaya', 'pengeluaran', 'pendanaan', 'transfer'], true), 404);

        $path = $service->proofPath($source, $id);
        $allowedPrefix = $source === 'biaya' ? 'pembayaran/' : $source.'/';

        return $buktiStorage->response($path, $allowedPrefix);
    }

    public function destroy(
        Request $request,
        string $source,
        int $id,
        PembayaranService $pembayaranService,
        PengeluaranService $pengeluaranService,
        PendanaanService $pendanaanService,
        TransferDanaService $transferDanaService,
    ): RedirectResponse {
        abort_unless(in_array($source, ['pembayaran', 'biaya', 'pengeluaran', 'pendanaan', 'transfer'], true), 404);

        if ($source === 'biaya') {
            $message = 'Rincian biaya otomatis tidak dapat dihapus terpisah. Batalkan transaksi pembayaran induknya agar seluruh 1 invoice biaya otomatis dan status pekerjaan di-rollback secara atomik.';

            return back()
                ->withErrors(['transaksi' => $message])
                ->with('error', $message);
        }

        try {
            $successMessage = match ($source) {
                'pembayaran' => (function () use ($id, $pembayaranService): string {
                    $pembayaranService->delete(Pembayaran::query()->findOrFail($id));

                    return 'Pembayaran berhasil dibatalkan. Jurnal pendapatan & biaya otomatis telah dihapus, rincian biaya otomatis dibersihkan, dan status pekerjaan dikembalikan ke Dipesan.';
                })(),
                'pengeluaran' => (function () use ($id, $pengeluaranService): string {
                    $pengeluaranService->delete(Pengeluaran::query()->findOrFail($id));

                    return 'Transaksi pengeluaran berhasil dihapus dan jurnal terkait telah di-rollback.';
                })(),
                'pendanaan' => (function () use ($id, $pendanaanService): string {
                    $pendanaanService->delete(TransaksiPendanaan::query()->findOrFail($id));

                    return 'Transaksi pendanaan berhasil dihapus dan jurnal terkait telah di-rollback.';
                })(),
                'transfer' => (function () use ($id, $transferDanaService): string {
                    $transferDanaService->delete(TransferDana::query()->findOrFail($id));

                    return 'Transaksi transfer dana berhasil dihapus dan jurnal terkait telah di-rollback.';
                })(),
            };
        } catch (ValidationException $exception) {
            $firstMessage = collect($exception->errors())->flatten()->first()
                ?? 'Transaksi tidak dapat dibatalkan karena melanggar batas saldo akun.';

            return redirect()
                ->route('admin.riwayat.index', $request->except(['detail', '_token', '_method']))
                ->withErrors($exception->errors())
                ->with('error', $firstMessage);
        }

        return redirect()
            ->route('admin.riwayat.index', $request->except(['detail', '_token', '_method']))
            ->with('success', $successMessage);
    }
}
