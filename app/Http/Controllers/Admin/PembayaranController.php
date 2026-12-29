<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePembayaranRequest;
use App\Models\Coa;
use App\Models\Pekerjaan;
use App\Models\Pembayaran;
use App\Models\PengaturanBiayaOtomatis;
use App\Services\BuktiTransaksiStorage;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $mealSetting = $settings->get('Uang Makan');
        $disposalSetting = $settings->get('Pembuangan Limbah');

        $biayaDefault = [
            'upah' => (float) ($wageSetting?->nilai ?? 30),
            'upah_jenis' => $wageSetting?->jenis_perhitungan ?? 'Persentase',
            'makan' => (float) ($mealSetting?->nilai ?? 50000),
            'limbah' => (float) ($disposalSetting?->nilai ?? 150000),
        ];

        $biayaDefaultLabel = [
            'upah' => $biayaDefault['upah_jenis'] === 'Persentase'
                ? 'Default '.$biayaDefault['upah'].'% dari nilai jasa'
                : 'Default Rp'.number_format($biayaDefault['upah'], 0, ',', '.').' per pekerjaan',
            'makan' => 'Default Rp'.number_format($biayaDefault['makan'], 0, ',', '.').' per pekerjaan',
            'limbah' => 'Default Rp'.number_format($biayaDefault['limbah'], 0, ',', '.').' per pekerjaan',
        ];

        $akunKasBank = Coa::query()
            ->whereIn('kode_coa', Coa::CASH_BANK_CODES)
            ->where('is_active', true)
            ->orderBy('kode_coa')
            ->get(['id_coa', 'kode_coa', 'nama_akun']);

        return view('admin.transaksi.pembayaran.index', compact(
            'pekerjaanBelumDibayar',
            'biayaDefault',
            'biayaDefaultLabel',
            'akunKasBank'
        ));
    }

    public function showWork(Pekerjaan $pekerjaan): JsonResponse
    {
        abort_unless(strtolower((string) $pekerjaan->status) === 'dipesan' && ! $pekerjaan->pembayaran()->exists(), 404);
        $pekerjaan->load('pelanggan');

        return response()->json([
            'id_pekerjaan' => $pekerjaan->id_pekerjaan,
            'kode_pekerjaan' => $pekerjaan->kode_pekerjaan,
            'nama_pelanggan' => $pekerjaan->pelanggan?->nama_pelanggan,
            'no_telp' => $pekerjaan->pelanggan?->no_telp,
            'alamat_pekerjaan' => $pekerjaan->alamat_pekerjaan,
            'tanggal_pekerjaan' => $pekerjaan->tanggal_pekerjaan?->toDateString(),
            'jenis_layanan' => $pekerjaan->jenis_layanan,
            'nilai_jasa' => $pekerjaan->nilai_jasa,
            'status' => $pekerjaan->status,
        ]);
    }

    public function showProof(Pembayaran $pembayaran, BuktiTransaksiStorage $buktiStorage): StreamedResponse
    {
        return $buktiStorage->response($pembayaran->bukti_pembayaran, 'pembayaran/');
    }

    public function store(StorePembayaranRequest $request, PembayaranService $service): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()?->id;

        $service->store($data, $request->file('bukti_pembayaran'));

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Pembayaran berhasil disimpan. Jurnal pendapatan & 1 invoice biaya otomatis telah dibuat, dan status pekerjaan selesai.');
    }

    public function destroy(Pembayaran $pembayaran, PembayaranService $service): RedirectResponse
    {
        $service->delete($pembayaran);

        return redirect()
            ->route('admin.riwayat.index')
            ->with('success', 'Pembayaran berhasil dibatalkan. Jurnal terkait dan rincian biaya otomatis telah di-rollback, serta status pekerjaan dikembalikan menjadi Dipesan.');
    }
}
