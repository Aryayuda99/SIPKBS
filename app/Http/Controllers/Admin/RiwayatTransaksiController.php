<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Services\RiwayatTransaksiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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

    public function proof(string $source, int $id, RiwayatTransaksiService $service): StreamedResponse
    {
        abort_unless(in_array($source, ['pembayaran', 'biaya', 'pengeluaran', 'pendanaan', 'transfer'], true), 404);

        $path = $service->proofPath($source, $id);
        $allowedPrefix = $source === 'biaya' ? 'pembayaran/' : $source.'/';
        abort_unless(is_string($path) && str_starts_with($path, $allowedPrefix) && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
