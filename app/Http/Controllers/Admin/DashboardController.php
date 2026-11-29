<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const REVENUE_ACCOUNT = '401';

    private const EXPENSE_ACCOUNTS = ['501', '502', '503', '504', '505', '506', '507'];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'period' => ['sometimes', 'in:month,year'],
        ]);

        $now = CarbonImmutable::now();
        $period = $validated['period'] ?? 'month';
        $start = $period === 'year' ? $now->startOfYear() : $now->startOfMonth();
        $end = $now->endOfDay();

        $profitLoss = $this->accountTotals($start, $end);
        $accountBalances = $this->accountBalances();
        $chart = $this->monthlyChart($now);

        $jumlahPekerjaan = DB::table('pekerjaan')->count();
        $pekerjaanDipesan = DB::table('pekerjaan')->where('status', 'Dipesan')->count();
        $pekerjaanSelesai = DB::table('pekerjaan')->where('status', 'Selesai')->count();

        $pekerjaanTerbaru = DB::table('pekerjaan')
            ->leftJoin('pelanggan', 'pelanggan.id_pelanggan', '=', 'pekerjaan.id_pelanggan')
            ->orderByDesc('pekerjaan.tanggal_pekerjaan')
            ->orderByDesc('pekerjaan.id_pekerjaan')
            ->limit(4)
            ->get([
                'pekerjaan.kode_pekerjaan',
                'pekerjaan.tanggal_pekerjaan',
                'pekerjaan.nilai_jasa',
                'pekerjaan.status',
                'pelanggan.nama_pelanggan',
            ])
            ->map(fn (object $job): object => (object) array_merge((array) $job, [
                'jenis_jasa' => 'Jasa Kuras Limbah',
            ]));

        return view('admin.dashboard', [
            'totalPemasukan' => $profitLoss['revenue'],
            'totalPengeluaran' => $profitLoss['expenses'],
            'labaBersih' => $profitLoss['revenue'] - $profitLoss['expenses'],
            'saldoKas' => $accountBalances['101'],
            'saldoBank' => $accountBalances['102'],
            'jumlahPekerjaan' => $jumlahPekerjaan,
            'pekerjaanDipesan' => $pekerjaanDipesan,
            'pekerjaanSelesai' => $pekerjaanSelesai,
            'chartLabels' => $chart['labels'],
            'chartPemasukan' => $chart['revenue'],
            'chartPengeluaran' => $chart['expenses'],
            'pekerjaanTerbaru' => $pekerjaanTerbaru,
            'transaksiTerbaru' => $this->latestTransactions(),
            'periode' => $period,
        ]);
    }

    /** @return array{revenue: float, expenses: float} */
    private function accountTotals(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $totals = DB::table('jurnal_detail')
            ->join('jurnal_umum', 'jurnal_umum.id_jurnal', '=', 'jurnal_detail.id_jurnal')
            ->join('coa', 'coa.id_coa', '=', 'jurnal_detail.id_coa')
            ->whereBetween('jurnal_umum.tanggal_jurnal', [$start->toDateString(), $end->toDateString()])
            ->where(function (Builder $query): void {
                $query->where('coa.kode_coa', self::REVENUE_ACCOUNT)
                    ->orWhereIn('coa.kode_coa', self::EXPENSE_ACCOUNTS);
            })
            ->selectRaw(
                'coa.kode_coa, SUM(jurnal_detail.nominal_debit) as debit, SUM(jurnal_detail.nominal_kredit) as kredit'
            )
            ->groupBy('coa.kode_coa')
            ->get()
            ->keyBy('kode_coa');

        $revenue = $totals->get(self::REVENUE_ACCOUNT);
        $revenueTotal = $revenue ? (float) $revenue->kredit - (float) $revenue->debit : 0.0;
        $expenseTotal = 0.0;

        foreach (self::EXPENSE_ACCOUNTS as $code) {
            $account = $totals->get($code);
            $expenseTotal += $account ? (float) $account->debit - (float) $account->kredit : 0.0;
        }

        return ['revenue' => $revenueTotal, 'expenses' => $expenseTotal];
    }

    /** @return array<string, float> */
    private function accountBalances(): array
    {
        $balances = DB::table('jurnal_detail')
            ->join('coa', 'coa.id_coa', '=', 'jurnal_detail.id_coa')
            ->whereIn('coa.kode_coa', ['101', '102'])
            ->selectRaw(
                'coa.kode_coa, SUM(jurnal_detail.nominal_debit) - SUM(jurnal_detail.nominal_kredit) as saldo'
            )
            ->groupBy('coa.kode_coa')
            ->pluck('saldo', 'kode_coa');

        return [
            '101' => (float) ($balances['101'] ?? 0),
            '102' => (float) ($balances['102'] ?? 0),
        ];
    }

    /** @return array{labels: array<int, string>, revenue: array<int, float>, expenses: array<int, float>} */
    private function monthlyChart(CarbonImmutable $now): array
    {
        $labels = [];
        $revenue = [];
        $expenses = [];
        $firstMonth = $now->startOfMonth()->subMonths(5);
        $accounts = DB::table('jurnal_detail')
            ->join('jurnal_umum', 'jurnal_umum.id_jurnal', '=', 'jurnal_detail.id_jurnal')
            ->join('coa', 'coa.id_coa', '=', 'jurnal_detail.id_coa')
            ->whereBetween('jurnal_umum.tanggal_jurnal', [
                $firstMonth->toDateString(),
                $now->endOfMonth()->toDateString(),
            ])
            ->where(function (Builder $query): void {
                $query->where('coa.kode_coa', self::REVENUE_ACCOUNT)
                    ->orWhereIn('coa.kode_coa', self::EXPENSE_ACCOUNTS);
            })
            ->selectRaw(
                'YEAR(jurnal_umum.tanggal_jurnal) as tahun, MONTH(jurnal_umum.tanggal_jurnal) as bulan, coa.kode_coa, SUM(jurnal_detail.nominal_debit) as debit, SUM(jurnal_detail.nominal_kredit) as kredit'
            )
            ->groupByRaw('YEAR(jurnal_umum.tanggal_jurnal), MONTH(jurnal_umum.tanggal_jurnal), coa.kode_coa')
            ->get()
            ->keyBy(fn (object $row): string => sprintf('%04d-%02d-%s', $row->tahun, $row->bulan, $row->kode_coa));

        for ($offset = 0; $offset < 6; $offset++) {
            $month = $firstMonth->addMonths($offset);
            $labels[] = $month->locale('id')->translatedFormat('F Y');

            $incomeRow = $accounts->get($month->format('Y-m') . '-' . self::REVENUE_ACCOUNT);
            $revenue[] = $incomeRow ? (float) $incomeRow->kredit - (float) $incomeRow->debit : 0.0;

            $expenseAmount = 0.0;
            foreach (self::EXPENSE_ACCOUNTS as $code) {
                $expenseRow = $accounts->get($month->format('Y-m') . '-' . $code);
                $expenseAmount += $expenseRow
                    ? (float) $expenseRow->debit - (float) $expenseRow->kredit
                    : 0.0;
            }
            $expenses[] = $expenseAmount;
        }

        return ['labels' => $labels, 'revenue' => $revenue, 'expenses' => $expenses];
    }

    private function latestTransactions(): Collection
    {
        return DB::table('jurnal_umum as j')
            ->leftJoin('pembayaran as p', 'p.id_pembayaran', '=', 'j.id_pembayaran')
            ->leftJoin('biaya_otomatis_pembayaran as ba', 'ba.id_biaya_otomatis', '=', 'j.id_biaya_otomatis')
            ->leftJoin('pengeluaran as e', 'e.id_pengeluaran', '=', 'j.id_pengeluaran')
            ->leftJoin('transaksi_pendanaan as tp', 'tp.id_transaksi_pendanaan', '=', 'j.id_transaksi_pendanaan')
            ->where(function (Builder $query): void {
                $query->whereNotNull('j.id_pembayaran')
                    ->orWhereNotNull('j.id_biaya_otomatis')
                    ->orWhereNotNull('j.id_pengeluaran')
                    ->orWhereNotNull('j.id_transaksi_pendanaan');
            })
            ->orderByDesc('j.tanggal_jurnal')
            ->orderByDesc('j.id_jurnal')
            ->limit(4)
            ->get([
                'j.tanggal_jurnal as tanggal_transaksi',
                'j.keterangan',
                DB::raw("COALESCE(ba.jenis_biaya, e.keterangan, tp.jenis_transaksi, CASE WHEN j.id_pengeluaran IS NOT NULL THEN 'Pengeluaran' ELSE 'Pembayaran pekerjaan' END) as nama_transaksi"),
                DB::raw("CASE COALESCE(p.kode_akun_penerimaan, ba.kode_akun_pengeluaran, e.kode_akun_sumber, tp.kode_akun_kas_bank) WHEN '101' THEN 'Kas Tunai (101)' WHEN '102' THEN 'Bank Operasional (102)' END as sumber_akun"),
                DB::raw('COALESCE(p.nominal_pembayaran, ba.nominal_biaya, e.nominal_pengeluaran, tp.nominal_transaksi, 0) as nominal'),
                DB::raw("CASE WHEN j.id_pembayaran IS NOT NULL OR (j.id_transaksi_pendanaan IS NOT NULL AND tp.jenis_transaksi IN ('Tambahan Modal Pemilik', 'Penerimaan Pinjaman Bank')) THEN 'pemasukan' ELSE 'pengeluaran' END as jenis_transaksi"),
            ]);
    }
}
