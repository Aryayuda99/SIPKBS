<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pekerjaan;
use App\Services\KeuanganService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Menampilkan halaman utama laporan keuangan.
     */
    public function index(Request $request, KeuanganService $keuanganService)
    {
        return view('admin.laporan.index', $this->reportData($request, $keuanganService));
    }

    public function exportExcel(Request $request, KeuanganService $keuanganService): StreamedResponse
    {
        $data = $this->reportData($request, $keuanganService);
        $rows = $this->exportRows($data);
        $filename = 'laporan-'.$data['tabAktif'].'-'.$data['tanggalAwal'].'-'.$data['tanggalAkhir'].'.csv';

        return response()->streamDownload(function () use ($rows, $data): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Laporan '.($data['tabs'][$data['tabAktif']]), 'Bali Sunaran']);
            fputcsv($stream, ['Periode', $data['tanggalAwal'].' s.d. '.$data['tanggalAkhir']]);
            fputcsv($stream, []);
            foreach ($rows as $row) {
                fputcsv($stream, $row);
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request, KeuanganService $keuanganService)
    {
        $data = $this->reportData($request, $keuanganService);
        $data['isExport'] = true;

        return view('admin.laporan.index', $data);
    }

    private function reportData(Request $request, KeuanganService $keuanganService): array
    {
        $validated = $request->validate([
            'tanggal_awal' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_awal'],
            'tab' => ['nullable', 'in:laba-rugi,neraca,arus-kas,kas-bank,hasil-pekerjaan'],
        ]);

        $tanggalAwal = $validated['tanggal_awal'] ?? Carbon::now()->startOfMonth()->toDateString();
        $tanggalAkhir = $validated['tanggal_akhir'] ?? Carbon::now()->toDateString();
        $tabAktif = $validated['tab'] ?? 'laba-rugi';

        return [
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'tabAktif' => $tabAktif,
            'tabs' => [
                'laba-rugi' => 'Laba Rugi',
                'neraca' => 'Neraca',
                'arus-kas' => 'Arus Kas',
                'kas-bank' => 'Rekap Kas & Bank',
                'hasil-pekerjaan' => 'Hasil Pekerjaan',
            ],
            'labaRugi' => $keuanganService->getLabaRugi($tanggalAwal, $tanggalAkhir),
            'neraca' => $keuanganService->getNeraca($tanggalAkhir),
            'arusKas' => $keuanganService->getArusKas($tanggalAwal, $tanggalAkhir),
            'rekapKasBank' => $keuanganService->getRekapKasBank($tanggalAwal, $tanggalAkhir),
            'hasilPekerjaan' => Pekerjaan::with(['pelanggan', 'pembayaran.biayaOtomatis'])
                ->whereDate('tanggal_pekerjaan', '>=', $tanggalAwal)
                ->whereDate('tanggal_pekerjaan', '<=', $tanggalAkhir)
                ->orderBy('tanggal_pekerjaan')
                ->get(),
        ];
    }

    private function exportRows(array $data): array
    {
        return match ($data['tabAktif']) {
            'laba-rugi' => [
                ['Bagian', 'Kode Akun', 'Nama Akun', 'Nominal (Rp)'],
                ...array_map(fn ($item) => ['Pendapatan', $item['kode_coa'], $item['nama_akun'], $item['nominal']], $data['labaRugi']['pendapatan']),
                ['Total Pendapatan', '', '', $data['labaRugi']['total_pendapatan']],
                ...array_map(fn ($item) => ['Beban Operasional', $item['kode_coa'], $item['nama_akun'], $item['nominal']], $data['labaRugi']['beban']),
                ['Total Beban', '', '', $data['labaRugi']['total_beban']],
                ['Laba / Rugi Bersih', '', '', $data['labaRugi']['laba_bersih']],
            ],
            'neraca' => [
                ['Bagian', 'Kode Akun', 'Nama Akun', 'Saldo (Rp)'],
                ...$this->accountRows('Aset', $data['neraca']['aset']),
                ['Total Aset', '', '', $data['neraca']['total_aset']],
                ...$this->accountRows('Liabilitas', $data['neraca']['liabilitas']),
                ['Total Liabilitas', '', '', $data['neraca']['total_liabilitas']],
                ...$this->accountRows('Ekuitas', $data['neraca']['ekuitas']),
                ['Laba / Rugi Kumulatif', '', '', $data['neraca']['laba_rugi_berjalan']],
                ['Total Ekuitas', '', '', $data['neraca']['total_ekuitas']],
                ['Total Liabilitas + Ekuitas', '', '', $data['neraca']['total_liabilitas_ekuitas']],
                ['Status', '', '', $data['neraca']['seimbang'] ? 'Seimbang' : 'Belum seimbang'],
            ],
            'arus-kas' => [
                ['Aktivitas', 'Rincian', 'Nominal (Rp)'],
                ['Ringkasan', 'Saldo Awal', $data['arusKas']['saldo_awal']],
                ['Ringkasan', 'Arus Kas Masuk', $data['arusKas']['uang_masuk']],
                ['Ringkasan', 'Arus Kas Keluar', $data['arusKas']['uang_keluar']],
                ['Ringkasan', 'Saldo Akhir', $data['arusKas']['saldo_akhir']],
                ['Operasional', 'Penerimaan Jasa', $data['arusKas']['rincian_masuk']['pendapatan_jasa']],
                ['Pendanaan', 'Tambahan Modal Pemilik', $data['arusKas']['rincian_masuk']['tambahan_modal']],
                ['Pendanaan', 'Penerimaan Pinjaman Bank', $data['arusKas']['rincian_masuk']['penerimaan_pinjaman']],
                ['Operasional', 'Pembayaran Beban Operasional', $data['arusKas']['rincian_keluar']['biaya_operasional']],
                ['Pendanaan', 'Pembayaran Pokok Pinjaman', $data['arusKas']['rincian_keluar']['pembayaran_pokok_pinjaman']],
            ],
            'kas-bank' => [
                ['Kode Akun', 'Nama Akun', 'Saldo Awal (Rp)', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo Akhir (Rp)'],
                ...array_map(fn ($item) => [$item['kode_coa'], $item['nama_akun'], $item['saldo_awal'], $item['total_debit'], $item['total_kredit'], $item['saldo_akhir']], $data['rekapKasBank']['akun']),
            ],
            'hasil-pekerjaan' => [
                ['ID Pekerjaan', 'Pelanggan', 'Tanggal', 'Nilai Jasa (Rp)', 'Total Biaya (Rp)', 'Hasil Pekerjaan (Rp)'],
                ...$data['hasilPekerjaan']->map(function ($job) {
                    $payment = $job->pembayaran;
                    $cost = $payment?->biayaOtomatis->sum('nominal_biaya');
                    return [$job->kode_pekerjaan, $job->pelanggan?->nama_pelanggan ?? '-', $job->tanggal_pekerjaan->format('Y-m-d'), $payment ? (float) $job->nilai_jasa : '', $payment ? (float) $cost : '', $payment ? (float) $job->nilai_jasa - (float) $cost : 'Belum dibayar'];
                })->all(),
            ],
        };
    }

    private function accountRows(string $section, array $accounts): array
    {
        return array_map(fn ($item) => [$section, $item['kode_coa'], $item['nama_akun'], $item['nominal']], $accounts);
    }
}
