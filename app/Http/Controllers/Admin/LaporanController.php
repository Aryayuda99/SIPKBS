<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\KeuanganService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request, KeuanganService $keuanganService): View
    {
        $data = $this->reportData($request, $keuanganService);

        return view($this->viewForTab($data['tabAktif']), $data);
    }

    public function labaRugi(Request $request, KeuanganService $keuanganService): View
    {
        return view('admin.laporan.laba-rugi', $this->reportData($request, $keuanganService, 'laba-rugi'));
    }

    public function posisiKeuangan(Request $request, KeuanganService $keuanganService): View
    {
        return view('admin.laporan.posisi-keuangan', $this->reportData($request, $keuanganService, 'posisi-keuangan'));
    }

    public function arusKas(Request $request, KeuanganService $keuanganService): View
    {
        return view('admin.laporan.arus-kas', $this->reportData($request, $keuanganService, 'arus-kas'));
    }

    public function profitabilitasPekerjaan(Request $request, KeuanganService $keuanganService): View
    {
        return view('admin.laporan.profitabilitas-pekerjaan', $this->reportData($request, $keuanganService, 'profitabilitas-pekerjaan'));
    }

    public function exportExcel(Request $request, KeuanganService $keuanganService): StreamedResponse
    {
        $data = $this->reportData($request, $keuanganService);
        $rows = $this->exportRows($data);
        $filename = 'laporan-'.$data['tabAktif'].'-'.$data['tanggalAwal'].'-'.$data['tanggalAkhir'].'.csv';

        return response()->streamDownload(function () use ($rows, $data): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Laporan '.($data['tabs'][$data['tabAktif']] ?? $data['tabAktif']), 'Bali Sunaran']);
            fputcsv($stream, ['Periode', $data['tanggalAwal'].' s.d. '.$data['tanggalAkhir']]);
            fputcsv($stream, []);
            foreach ($rows as $row) {
                fputcsv($stream, $row);
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request, KeuanganService $keuanganService): View
    {
        $data = $this->reportData($request, $keuanganService);
        $data['isExport'] = true;

        return view($this->viewForTab($data['tabAktif']), $data);
    }

    private function viewForTab(string $tabAktif): string
    {
        return match ($tabAktif) {
            'laba-rugi' => 'admin.laporan.laba-rugi',
            'posisi-keuangan' => 'admin.laporan.posisi-keuangan',
            'arus-kas' => 'admin.laporan.arus-kas',
            'profitabilitas-pekerjaan' => 'admin.laporan.profitabilitas-pekerjaan',
            default => 'admin.laporan.index',
        };
    }

    private function reportData(Request $request, KeuanganService $keuanganService, ?string $forcedTab = null): array
    {
        $validated = $request->validate([
            'tanggal_awal' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_awal'],
            'tab' => ['nullable', 'in:laba-rugi,neraca,posisi-keuangan,arus-kas,kas-bank,hasil-pekerjaan,profitabilitas-pekerjaan'],
        ]);

        $tanggalAwal = $validated['tanggal_awal'] ?? Carbon::now()->startOfMonth()->toDateString();
        $tanggalAkhir = $validated['tanggal_akhir'] ?? Carbon::now()->toDateString();
        $rawTab = $forcedTab ?? ($validated['tab'] ?? 'laba-rugi');

        $tabAktif = match ($rawTab) {
            'neraca' => 'posisi-keuangan',
            'hasil-pekerjaan' => 'profitabilitas-pekerjaan',
            default => $rawTab,
        };

        return [
            'tanggalAwal' => $tanggalAwal,
            'tanggalAkhir' => $tanggalAkhir,
            'tabAktif' => $tabAktif,
            'tabs' => [
                'laba-rugi' => 'Laba Rugi',
                'posisi-keuangan' => 'Posisi Keuangan (Neraca)',
                'arus-kas' => 'Arus Kas',
                'profitabilitas-pekerjaan' => 'Profitabilitas Pekerjaan',
                'kas-bank' => 'Rekap Kas & Bank',
            ],
            'labaRugi' => $keuanganService->getLabaRugi($tanggalAwal, $tanggalAkhir),
            'neraca' => $keuanganService->getNeraca($tanggalAkhir),
            'arusKas' => $keuanganService->getArusKas($tanggalAwal, $tanggalAkhir),
            'rekapKasBank' => $keuanganService->getRekapKasBank($tanggalAwal, $tanggalAkhir),
            'profitabilitasPekerjaan' => $keuanganService->getProfitabilitasPekerjaan($tanggalAwal, $tanggalAkhir),
        ];
    }

    /** @return array<int, array<int, mixed>> */
    private function exportRows(array $data): array
    {
        return match ($data['tabAktif']) {
            'laba-rugi' => [
                ['Bagian', 'Kode Akun', 'Nama Akun', 'Nominal (Rp)'],
                ...array_map(fn ($item) => ['Pendapatan', $item['kode_coa'], $item['nama_akun'], $item['nominal']], $data['labaRugi']['pendapatan']),
                ['Total Pendapatan', '', '', $data['labaRugi']['total_pendapatan']],
                ...array_map(fn ($item) => ['Beban Langsung', $item['kode_coa'], $item['nama_akun'], $item['nominal']], $data['labaRugi']['beban_langsung']),
                ['Total Beban Langsung', '', '', $data['labaRugi']['total_beban_langsung']],
                ['Laba Kotor', '', '', $data['labaRugi']['laba_kotor']],
                ...array_map(fn ($item) => ['Beban Operasional', $item['kode_coa'], $item['nama_akun'], $item['nominal']], $data['labaRugi']['beban_operasional']),
                ['Total Beban Operasional', '', '', $data['labaRugi']['total_beban_operasional']],
                ['Laba / Rugi Bersih', '', '', $data['labaRugi']['laba_bersih']],
            ],
            'posisi-keuangan' => [
                ['Bagian', 'Kode Akun', 'Nama Akun', 'Saldo (Rp)'],
                ...$this->accountRows('Aset', $data['neraca']['aset']),
                ['Total Aset', '', '', $data['neraca']['total_aset']],
                ...$this->accountRows('Liabilitas', $data['neraca']['liabilitas']),
                ['Total Liabilitas', '', '', $data['neraca']['total_liabilitas']],
                ...$this->accountRows('Ekuitas', $data['neraca']['ekuitas']),
                ['Laba Periode Berjalan', '', '', $data['neraca']['laba_rugi_berjalan']],
                ['Total Ekuitas', '', '', $data['neraca']['total_ekuitas']],
                ['Total Liabilitas + Ekuitas', '', '', $data['neraca']['total_liabilitas_ekuitas']],
                ['Status', '', '', $data['neraca']['seimbang'] ? 'Seimbang' : 'Belum seimbang'],
            ],
            'arus-kas' => [
                ['Aktivitas', 'Rincian', 'Nominal (Rp)'],
                ['Ringkasan', 'Saldo Awal', $data['arusKas']['saldo_awal']],
                ['Ringkasan', 'Arus Kas Masuk', $data['arusKas']['uang_masuk']],
                ['Ringkasan', 'Arus Kas Keluar', $data['arusKas']['uang_keluar']],
                ['Ringkasan', 'Arus Kas Bersih', $data['arusKas']['arus_kas_bersih']],
                ['Ringkasan', 'Saldo Akhir', $data['arusKas']['saldo_akhir']],
                ['Operasional', 'Penerimaan Jasa (401)', $data['arusKas']['rincian_masuk']['pendapatan_jasa']],
                ['Operasional', 'Pengeluaran Beban Langsung (501)', $data['arusKas']['rincian_keluar']['beban_langsung']],
                ['Operasional', 'Pengeluaran Beban Operasional (502)', $data['arusKas']['rincian_keluar']['beban_operasional']],
                ['Pendanaan', 'Tambahan Modal Pemilik (301)', $data['arusKas']['rincian_masuk']['tambahan_modal']],
                ['Pendanaan', 'Penerimaan Pinjaman Bank (201)', $data['arusKas']['rincian_masuk']['penerimaan_pinjaman']],
                ['Pendanaan', 'Pembayaran Pokok Pinjaman (201)', $data['arusKas']['rincian_keluar']['pembayaran_pokok_pinjaman']],
                ...array_map(fn ($item) => ['Saldo Kas/Bank', $item['kode_coa'].' · '.$item['nama_akun'], $item['saldo_akhir']], $data['arusKas']['kas_bank']),
            ],
            'kas-bank' => [
                ['Kode Akun', 'Nama Akun', 'Saldo Awal (Rp)', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo Akhir (Rp)'],
                ...array_map(fn ($item) => [$item['kode_coa'], $item['nama_akun'], $item['saldo_awal'], $item['total_debit'], $item['total_kredit'], $item['saldo_akhir']], $data['rekapKasBank']['akun']),
            ],
            default => [
                ['ID Pekerjaan', 'Pelanggan', 'Tanggal', 'Nilai Jasa (Rp)', 'Upah Pekerja (Rp)', 'Uang Makan (Rp)', 'Pembuangan Limbah (Rp)', 'Total Biaya Otomatis (Rp)', 'Margin / Sisa Bersih (Rp)'],
                ...$data['profitabilitasPekerjaan']['items']->map(fn (array $row): array => [
                    $row['kode_pekerjaan'],
                    $row['nama_pelanggan'],
                    $row['tanggal_pekerjaan']->format('Y-m-d'),
                    $row['nilai_jasa'],
                    $row['upah_pekerja'],
                    $row['uang_makan'],
                    $row['pembuangan_limbah'],
                    $row['total_biaya'],
                    $row['margin_bersih'],
                ])->all(),
                [
                    'TOTAL',
                    '',
                    '',
                    $data['profitabilitasPekerjaan']['total_nilai_jasa'],
                    $data['profitabilitasPekerjaan']['total_upah_pekerja'],
                    $data['profitabilitasPekerjaan']['total_uang_makan'],
                    $data['profitabilitasPekerjaan']['total_pembuangan_limbah'],
                    $data['profitabilitasPekerjaan']['total_biaya'],
                    $data['profitabilitasPekerjaan']['total_margin_bersih'],
                ],
            ],
        };
    }

    /** @return array<int, array<int, mixed>> */
    private function accountRows(string $section, array $accounts): array
    {
        return array_map(fn ($item) => [$section, $item['kode_coa'], $item['nama_akun'], $item['nominal']], $accounts);
    }
}
