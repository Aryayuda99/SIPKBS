<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $range = $request->query('range') === 'year' ? 'year' : 'month';
        $months = in_array((int) $request->query('months', 6), [6, 12], true)
            ? (int) $request->query('months', 6)
            : 6;
        $now = CarbonImmutable::now();
        $periodStart = $range === 'year' ? $now->startOfYear() : $now->startOfMonth();
        $previousStart = $range === 'year'
            ? $periodStart->subYear()
            : $periodStart->subMonth();
        $previousEnd = $range === 'year'
            ? $now->subYear()->endOfDay()
            : $periodStart->subDay()->endOfDay();

        $totals = $this->financialTotals($periodStart, $now);
        $previousTotals = $this->financialTotals($previousStart, $previousEnd);
        $balances = $this->cashBalances();
        $chart = $this->monthlyChart($now, $months);
        $jobs = $this->jobSummary($periodStart, $now);
        $previousJobCount = $this->jobCount($previousStart, $previousEnd);

        return view('admin.dashboard.index', [
            'range' => $range,
            'months' => $months,
            'periodLabel' => $range === 'year' ? 'tahun ini' : 'bulan ini',
            'monthLabel' => $range === 'year'
                ? 'Tahun '.$now->format('Y')
                : $this->monthName($now).' '.$now->format('Y'),
            'income' => $totals->income,
            'expense' => $totals->expense,
            'netProfit' => $totals->income - $totals->expense,
            'incomeChange' => $this->percentChange($totals->income, $previousTotals->income),
            'expenseChange' => $this->percentChange($totals->expense, $previousTotals->expense),
            'profitChange' => $this->percentChange(
                $totals->income - $totals->expense,
                $previousTotals->income - $previousTotals->expense,
            ),
            'cashBalance' => $balances->get('101', 0),
            'bankBalance' => $balances->get('102', 0),
            'chart' => $chart,
            'jobs' => $jobs,
            'jobChange' => $this->percentChange($jobs->total, $previousJobCount),
            'recentJobs' => $this->recentJobs(),
            'recentTransactions' => $this->recentTransactions(),
        ]);
    }

    private function financialTotals(CarbonImmutable $from, CarbonImmutable $to): object
    {
        return $this->journalDetails()
            ->whereBetween('j.tanggal_jurnal', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("COALESCE(SUM(CASE WHEN c.kategori = 'Pendapatan' THEN d.nominal_kredit - d.nominal_debit ELSE 0 END), 0) as income")
            ->selectRaw("COALESCE(SUM(CASE WHEN c.kategori = 'Beban' THEN d.nominal_debit - d.nominal_kredit ELSE 0 END), 0) as expense")
            ->first();
    }

    private function cashBalances(): Collection
    {
        return DB::table('jurnal_detail as d')
            ->join('coa as c', 'c.id_coa', '=', 'd.id_coa')
            ->whereIn('c.kode_coa', ['101', '102'])
            ->selectRaw('c.kode_coa as account_code')
            ->selectRaw('SUM(d.nominal_debit - d.nominal_kredit) as balance')
            ->groupBy('account_code')
            ->pluck('balance', 'account_code');
    }

    private function monthlyChart(CarbonImmutable $now, int $months): Collection
    {
        $start = $now->startOfMonth()->subMonths($months - 1);
        $dailyTotals = $this->journalDetails()
            ->whereBetween('j.tanggal_jurnal', [$start->toDateString(), $now->toDateString()])
            ->select('j.tanggal_jurnal')
            ->selectRaw("SUM(CASE WHEN c.kategori = 'Pendapatan' THEN d.nominal_kredit - d.nominal_debit ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN c.kategori = 'Beban' THEN d.nominal_debit - d.nominal_kredit ELSE 0 END) as expense")
            ->groupBy('j.tanggal_jurnal')
            ->get()
            ->groupBy(fn (object $row): string => CarbonImmutable::parse($row->tanggal_jurnal)->format('Y-m'))
            ->map(fn (Collection $rows): object => (object) [
                'income' => $rows->sum('income'),
                'expense' => $rows->sum('expense'),
            ]);

        $chart = collect(range($months - 1, 0))
            ->map(function (int $offset) use ($now, $dailyTotals): array {
                $month = $now->startOfMonth()->subMonths($offset);
                $totals = $dailyTotals->get($month->format('Y-m'));

                return [
                    'label' => $this->monthName($month, true),
                    'income' => (float) ($totals->income ?? 0),
                    'expense' => (float) ($totals->expense ?? 0),
                ];
            });

        $maximum = max(1, (float) $chart->max(fn (array $item): float => max($item['income'], $item['expense'])));

        return $chart->map(function (array $item) use ($maximum): array {
            $item['incomeHeight'] = max(0, $item['income'] / $maximum * 100);
            $item['expenseHeight'] = max(0, $item['expense'] / $maximum * 100);

            return $item;
        });
    }

    private function jobSummary(CarbonImmutable $from, CarbonImmutable $to): object
    {
        $counts = DB::table('pekerjaan')
            ->whereBetween('tanggal_pekerjaan', [$from->toDateString(), $to->toDateString()])
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return (object) [
            'total' => (int) $counts->sum(),
            'booked' => (int) $counts->get('Dipesan', 0),
            'completed' => (int) $counts->get('Selesai', 0),
        ];
    }

    private function jobCount(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return DB::table('pekerjaan')
            ->whereBetween('tanggal_pekerjaan', [$from->toDateString(), $to->toDateString()])
            ->count();
    }

    private function recentJobs(): Collection
    {
        return DB::table('pekerjaan as p')
            ->leftJoin('pelanggan as pl', 'pl.id_pelanggan', '=', 'p.id_pelanggan')
            ->select([
                'p.kode_pekerjaan',
                'p.tanggal_pekerjaan',
                'p.nilai_jasa',
                'p.status',
                'pl.nama_pelanggan',
            ])
            ->orderByDesc('p.created_at')
            ->orderByDesc('p.id_pekerjaan')
            ->limit(4)
            ->get();
    }

    private function recentTransactions(): Collection
    {
        $journals = DB::table('jurnal_umum as j')
            ->leftJoin('pembayaran as p', 'p.id_pembayaran', '=', 'j.id_pembayaran')
            ->leftJoin('pekerjaan as pe', 'pe.id_pekerjaan', '=', 'p.id_pekerjaan')
            ->leftJoin('biaya_otomatis_pembayaran as ba', 'ba.id_biaya_otomatis', '=', 'j.id_biaya_otomatis')
            ->leftJoin('pengeluaran as e', 'e.id_pengeluaran', '=', 'j.id_pengeluaran')
            ->leftJoin('transaksi_pendanaan as f', 'f.id_transaksi_pendanaan', '=', 'j.id_transaksi_pendanaan')
            ->select([
                'j.id_jurnal',
                'j.nomor_jurnal',
                'j.tanggal_jurnal',
                'j.keterangan',
                'pe.kode_pekerjaan',
                'ba.jenis_biaya',
                'e.keterangan as keterangan_pengeluaran',
                'e.kode_coa_beban',
                'f.jenis_transaksi',
            ])
            ->orderByDesc('j.tanggal_jurnal')
            ->orderByDesc('j.id_jurnal')
            ->limit(4)
            ->get();

        if ($journals->isEmpty()) {
            return $journals;
        }

        $amounts = DB::table('jurnal_detail as d')
            ->join('coa as c', 'c.id_coa', '=', 'd.id_coa')
            ->whereIn('d.id_jurnal', $journals->pluck('id_jurnal'))
            ->whereIn('c.kode_coa', ['101', '102'])
            ->select('d.id_jurnal', 'c.kode_coa')
            ->selectRaw('SUM(d.nominal_debit - d.nominal_kredit) as amount')
            ->groupBy('d.id_jurnal', 'c.kode_coa')
            ->get()
            ->groupBy('id_jurnal');

        return $journals->map(function (object $journal) use ($amounts): object {
            $sourceAmounts = $amounts->get($journal->id_jurnal, collect());
            $sourceAccount = $sourceAmounts->first(fn (object $row): bool => (float) $row->amount !== 0.0);
            $journal->amount = (float) ($sourceAccount->amount ?? 0);
            $journal->account = match ($sourceAccount->kode_coa ?? null) {
                '101' => 'Kas Tunai',
                '102' => 'Bank Operasional',
                default => 'Sumber dana tidak tersedia',
            };
            $journal->title = match (true) {
                $journal->kode_pekerjaan !== null => 'Pembayaran '.$journal->kode_pekerjaan,
                $journal->jenis_biaya !== null => 'Biaya otomatis: '.$journal->jenis_biaya,
                $journal->jenis_transaksi !== null => $journal->jenis_transaksi,
                $journal->keterangan_pengeluaran !== null => $journal->keterangan_pengeluaran,
                $journal->kode_coa_beban !== null => 'Pengeluaran COA '.$journal->kode_coa_beban,
                default => $journal->keterangan ?: $journal->nomor_jurnal,
            };
            $date = CarbonImmutable::parse($journal->tanggal_jurnal);
            $journal->date_label = $date->format('d').' '.$this->monthName($date, true).' '.$date->format('Y');

            return $journal;
        });
    }

    private function journalDetails(): Builder
    {
        return DB::table('jurnal_detail as d')
            ->join('jurnal_umum as j', 'j.id_jurnal', '=', 'd.id_jurnal')
            ->join('coa as c', 'c.id_coa', '=', 'd.id_coa');
    }

    private function percentChange(float|int|string $current, float|int|string $previous): ?float
    {
        $current = (float) $current;
        $previous = (float) $previous;

        if ($previous === 0.0) {
            return null;
        }

        return round(($current - $previous) / abs($previous) * 100, 1);
    }

    private function monthName(CarbonImmutable $date, bool $short = false): string
    {
        $months = $short
            ? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
            : ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $months[$date->month - 1];
    }
}
