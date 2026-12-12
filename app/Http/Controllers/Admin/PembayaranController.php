<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Pekerjaan;
use App\Models\Coa;
use App\Models\PengaturanBiayaOtomatis;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class PembayaranController extends Controller
{
    public function index(): View
    {
        $pekerjaanBelumDibayar = Pekerjaan::query()
            ->with('pelanggan')
            ->where('status', 'Dipesan')
            ->whereDoesntHave('pembayaran')
            ->orderBy('tanggal_pekerjaan')
            ->get();

        $settings = PengaturanBiayaOtomatis::query()->get()->keyBy('jenis_biaya');
        $wageSetting = $settings->get('Upah Pekerja');
        $disposalSetting = $settings->get('Pembuangan Limbah');
        $mealSetting = $settings->get('Uang Makan');
        $biayaDefault = [
            '501' => $wageSetting?->nilai ?? 30,
            '501_jenis' => $wageSetting?->jenis_perhitungan ?? 'Persentase',
            '503' => $disposalSetting?->nilai ?? 150000,
            '502' => $mealSetting?->nilai ?? 50000,
        ];
        $biayaDefaultLabel = [
            '501' => $biayaDefault['501_jenis'] === 'Persentase'
                ? 'Default '.$biayaDefault['501'].'% dari nilai jasa'
                : 'Default Rp'.number_format((float) $biayaDefault['501'], 0, ',', '.').' per pekerjaan',
            '503' => 'Default Rp'.number_format((float) $biayaDefault['503'], 0, ',', '.').' per pekerjaan',
            '502' => 'Default Rp'.number_format((float) $biayaDefault['502'], 0, ',', '.').' per pekerjaan',
        ];

        $akunKasBank = Coa::query()
            ->whereIn('kode_coa', ['101', '102'])
            ->where('is_active', true)
            ->orderBy('kode_coa')
            ->get(['kode_coa', 'nama_akun']);

        return view('admin.transaksi.pembayaran.index', compact('pekerjaanBelumDibayar', 'biayaDefault', 'biayaDefaultLabel', 'akunKasBank'));
    }

    public function showWork(Pekerjaan $pekerjaan): JsonResponse
    {
        abort_unless(strtolower($pekerjaan->status) === 'dipesan' && ! $pekerjaan->pembayaran()->exists(), 404);
        $pekerjaan->load('pelanggan');

        return response()->json([
            'id_pekerjaan' => $pekerjaan->id_pekerjaan,
            'kode_pekerjaan' => $pekerjaan->kode_pekerjaan,
            'nama_pelanggan' => $pekerjaan->pelanggan?->nama_pelanggan,
            'no_telp' => $pekerjaan->pelanggan?->no_telp,
            'alamat_lokasi_pekerjaan' => $pekerjaan->alamat_lokasi_pekerjaan,
            'tanggal_pekerjaan' => $pekerjaan->tanggal_pekerjaan?->toDateString(),
            'jenis_layanan' => $pekerjaan->jenis_layanan,
            'nilai_jasa' => $pekerjaan->nilai_jasa,
            'status' => $pekerjaan->status,
        ]);
    }

    public function showProof(Pembayaran $pembayaran)
    {
        $path = $pembayaran->bukti_pembayaran;

        abort_unless(is_string($path) && str_starts_with($path, 'pembayaran/') && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(StorePembayaranRequest $request, PembayaranService $service): RedirectResponse
    {
        $service->store($request->validated(), $request->file('bukti_pembayaran'));

        return redirect()->route('admin.pembayaran.index')->with('success', 'Pembayaran berhasil disimpan. Pekerjaan telah ditandai selesai.');
    }
}
