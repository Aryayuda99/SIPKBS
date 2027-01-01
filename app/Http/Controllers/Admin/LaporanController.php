<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ExcelExportService;
use App\Services\KeuanganService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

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

    public function exportExcel(
        Request $request,
        KeuanganService $keuanganService,
        ExcelExportService $excelExportService
    ): Response {
        $data = $this->reportData($request, $keuanganService);
        $title = 'Laporan '.($data['tabs'][$data['tabAktif']] ?? $data['tabAktif']);
        $period = $data['tabAktif'] === 'posisi-keuangan'
            ? 'Posisi per '.$data['tanggalAkhir']
            : $data['tanggalAwal'].' s.d. '.$data['tanggalAkhir'];

        $rows = [
            ['values' => [$title, 'Bali Sunaran'], 'type' => 'title'],
            ['values' => ['Periode', $period], 'type' => 'meta'],
            ['values' => []],
            ...$this->exportRows($data),
        ];

        $filename = 'laporan-'.$data['tabAktif'].'-'.$data['tanggalAwal'].'-'.$data['tanggalAkhir'].'.xlsx';

        return $excelExportService->download(
            $filename,
            $data['tabs'][$data['tabAktif']] ?? 'Laporan',
            $rows,
        );
    }

    public function exportPdf(Request $request, KeuanganService $keuanganService): Response
    {
        $data = $this->reportData($request, $keuanganService);
        $orientation = $data['tabAktif'] === 'profitabilitas-pekerjaan' ? 'landscape' : 'portrait';
        $filename = 'laporan-'.$data['tabAktif'].'-'.$data['tanggalAwal'].'-'.$data['tanggalAkhir'].'.pdf';

        return Pdf::loadView('admin.laporan.export-pdf', $data)
            ->setPaper('a4', $orientation)
            ->download($filename);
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

        $tanggalAkhir = $validated['tanggal_akhir'] ?? Carbon::now()->toDateString();
        $tanggalAwal = $validated['tanggal_awal'] ?? Carbon::parse($tanggalAkhir)->startOfMonth()->toDateString();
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

    /** @return array<int, array{values: array<int, mixed>, type?: string}> */
    private function exportRows(array $data): array
    {
        return match ($data['tabAktif']) {
            'laba-rugi' => [
                ['values' => ['Bagian', 'Kode Akun', 'Nama Akun', 'Nominal (Rp)'], 'type' => 'header'],
                ...array_map(fn ($item) => ['values' => ['Pendapatan', $item['kode_coa'], $item['nama_akun'], (float) $item['nominal']]], $data['labaRugi']['pendapatan']),
                ['values' => ['Total Pendapatan Jasa (401)', '', '', (float) $data['labaRugi']['total_pendapatan']], 'type' => 'total'],
                ...array_map(fn ($item) => ['values' => ['Beban Langsung', $item['kode_coa'], $item['nama_akun'], (float) $item['nominal']]], $data['labaRugi']['beban_langsung']),
                ['values' => ['Total Beban Langsung (501)', '', '', (float) $data['labaRugi']['total_beban_langsung']], 'type' => 'total'],
                ['values' => ['Laba Kotor', '', '', (float) $data['labaRugi']['laba_kotor']], 'type' => 'section'],
                ...array_map(fn ($item) => ['values' => ['Beban Operasional', $item['kode_coa'], $item['nama_akun'], (float) $item['nominal']]], $data['labaRugi']['beban_operasional']),
                ['values' => ['Total Beban Operasional (502)', '', '', (float) $data['labaRugi']['total_beban_operasional']], 'type' => 'total'],
                ['values' => ['Laba / Rugi Bersih', '', '', (float) $data['labaRugi']['laba_bersih']], 'type' => 'total'],
            ],
            'posisi-keuangan' => [
                ['values' => ['Bagian', 'Kode Akun', 'Nama Akun', 'Saldo (Rp)'], 'type' => 'header'],
                ...$this->accountRows('Aset', $data['neraca']['aset']),
                ['values' => ['Total Aset', '', '', (float) $data['neraca']['total_aset']], 'type' => 'total'],
                ...$this->accountRows('Liabilitas', $data['neraca']['liabilitas']),
                ['values' => ['Total Liabilitas', '', '', (float) $data['neraca']['total_liabilitas']], 'type' => 'total'],
                ...$this->accountRows('Ekuitas', $data['neraca']['ekuitas']),
                ['values' => ['Ekuitas', '', 'Laba Periode Berjalan', (float) $data['neraca']['laba_rugi_berjalan']]],
                ['values' => ['Total Ekuitas', '', '', (float) $data['neraca']['total_ekuitas']], 'type' => 'total'],
                ['values' => ['Total Liabilitas + Ekuitas', '', '', (float) $data['neraca']['total_liabilitas_ekuitas']], 'type' => 'total'],
                ['values' => ['Status Neraca', '', '', $data['neraca']['seimbang'] ? 'Seimbang' : 'Belum seimbang'], 'type' => 'section'],
            ],
            'arus-kas' => [
                ['values' => ['Aktivitas', 'Rincian', 'Nominal (Rp)'], 'type' => 'header'],
                ['values' => ['Ringkasan', 'Saldo Awal', (float) $data['arusKas']['saldo_awal']]],
                ['values' => ['Ringkasan', 'Arus Kas Masuk', (float) $data['arusKas']['uang_masuk']]],
                ['values' => ['Ringkasan', 'Arus Kas Keluar', (float) $data['arusKas']['uang_keluar']]],
                ['values' => ['Ringkasan', 'Arus Kas Bersih', (float) $data['arusKas']['arus_kas_bersih']]],
                ['values' => ['Ringkasan', 'Saldo Akhir (101 + 102)', (float) $data['arusKas']['saldo_akhir']], 'type' => 'total'],
                ['values' => ['Operasional', 'Penerimaan Jasa Kuras Limbah (401)', (float) $data['arusKas']['rincian_masuk']['pendapatan_jasa']]],
                ['values' => ['Operasional', 'Pengeluaran Beban Langsung (501)', (float) $data['arusKas']['rincian_keluar']['beban_langsung']]],
                ['values' => ['Operasional', 'Pengeluaran Beban Operasional (502)', (float) $data['arusKas']['rincian_keluar']['beban_operasional']]],
                ['values' => ['Pendanaan', 'Tambahan Modal Pemilik (301)', (float) $data['arusKas']['rincian_masuk']['tambahan_modal']]],
                ['values' => ['Pendanaan', 'Penerimaan Pinjaman Bank (201)', (float) $data['arusKas']['rincian_masuk']['penerimaan_pinjaman']]],
                ['values' => ['Pendanaan', 'Pembayaran Pokok Pinjaman (201)', (float) $data['arusKas']['rincian_keluar']['pembayaran_pokok_pinjaman']]],
                ['values' => ['Internal', 'Transfer Dana Internal (101 <-> 102)', (float) $data['arusKas']['transfer_internal']]],
                ['values' => []],
                ['values' => ['Posisi Saldo Aktual Kas & Bank', '', '', '', ''], 'type' => 'section'],
                ['values' => ['Akun', 'Saldo Awal (Rp)', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo Akhir (Rp)'], 'type' => 'header'],
                ...array_map(fn ($item) => ['values' => [
                    $item['kode_coa'].' · '.$item['nama_akun'],
                    (float) $item['saldo_awal'],
                    (float) $item['masuk'],
                    (float) $item['keluar'],
                    (float) $item['saldo_akhir'],
                ]], $data['arusKas']['kas_bank']),
                ['values' => [
                    'Total Kas Tunai + Bank Operasional',
                    (float) $data['arusKas']['saldo_awal'],
                    '',
                    '',
                    (float) $data['arusKas']['saldo_akhir'],
                ], 'type' => 'total'],
            ],
            'kas-bank' => [
                ['values' => ['Kode Akun', 'Nama Akun', 'Saldo Awal (Rp)', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo Akhir (Rp)'], 'type' => 'header'],
                ...array_map(fn ($item) => ['values' => [
                    $item['kode_coa'],
                    $item['nama_akun'],
                    (float) $item['saldo_awal'],
                    (float) $item['total_debit'],
                    (float) $item['total_kredit'],
                    (float) $item['saldo_akhir'],
                ]], $data['rekapKasBank']['akun']),
                ['values' => [
                    'TOTAL',
                    '',
                    (float) $data['rekapKasBank']['total_saldo_awal'],
                    (float) $data['rekapKasBank']['total_debit'],
                    (float) $data['rekapKasBank']['total_kredit'],
                    (float) $data['rekapKasBank']['total_saldo_akhir'],
                ], 'type' => 'total'],
            ],
            default => [
                ['values' => ['ID Pekerjaan', 'Pelanggan', 'Tanggal', 'Nilai Jasa (Rp)', 'Upah Pekerja (Rp)', 'Uang Makan (Rp)', 'Pembuangan Limbah (Rp)', 'Total Biaya Otomatis (Rp)', 'Margin / Sisa Bersih (Rp)'], 'type' => 'header'],
                ...$data['profitabilitasPekerjaan']['items']->map(fn (array $row): array => ['values' => [
                    $row['kode_pekerjaan'],
                    $row['nama_pelanggan'],
                    $row['tanggal_pekerjaan']->format('Y-m-d'),
                    (float) $row['nilai_jasa'],
                    (float) $row['upah_pekerja'],
                    (float) $row['uang_makan'],
                    (float) $row['pembuangan_limbah'],
                    (float) $row['total_biaya'],
                    (float) $row['margin_bersih'],
                ]])->all(),
                ['values' => [
                    'TOTAL',
                    '',
                    '',
                    (float) $data['profitabilitasPekerjaan']['total_nilai_jasa'],
                    (float) $data['profitabilitasPekerjaan']['total_upah_pekerja'],
                    (float) $data['profitabilitasPekerjaan']['total_uang_makan'],
                    (float) $data['profitabilitasPekerjaan']['total_pembuangan_limbah'],
                    (float) $data['profitabilitasPekerjaan']['total_biaya'],
                    (float) $data['profitabilitasPekerjaan']['total_margin_bersih'],
                ], 'type' => 'total'],
            ],
        };
    }

    /** @return array<int, array{values: array<int, mixed>}> */
    private function accountRows(string $section, array $accounts): array
    {
        return array_map(fn ($item) => ['values' => [$section, $item['kode_coa'], $item['nama_akun'], (float) $item['nominal']]], $accounts);
    }
}
