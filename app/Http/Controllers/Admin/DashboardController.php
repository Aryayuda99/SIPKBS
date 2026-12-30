<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Services\KeuanganService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, KeuanganService $keuanganService): View
    {
        $now = CarbonImmutable::now();
        $months = in_array((int) $request->query('months', 6), [6, 12], true)
            ? (int) $request->query('months', 6)
            : 6;

        $rawRange = (string) $request->query('range', 'month');
        $rawPeriod = trim((string) $request->query('period', ''));
        $selectedMonth = $this->parsePeriod($rawPeriod);

        if ($rawRange === 'year') {
            $range = 'year';
            $selectedMonth = null;
        } elseif ($selectedMonth !== null && ($rawRange === 'custom' || ! $request->has('range'))) {
            $range = 'custom';
        } else {
            $range = 'month';
            $selectedMonth = null;
        }

        if ($range === 'year') {
            $periodStart = $now->startOfYear();
            $periodEnd = $now;
            $previousStart = $periodStart->subYear();
            $previousEnd = $now->subYear()->endOfDay();
            $periodLabel = 'tahun ini';
            $monthLabel = 'Tahun '.$now->format('Y');
            $balanceAsOf = null;
            $balanceNote = 'saldo jurnal';
            $selectedPeriod = null;
        } elseif ($range === 'custom' && $selectedMonth !== null) {
            $periodStart = $selectedMonth->startOfMonth();
            $periodEnd = $selectedMonth->isSameMonth($now) ? $now : $selectedMonth->endOfMonth();
            $previousStart = $selectedMonth->subMonth()->startOfMonth();
            $previousEnd = $selectedMonth->subMonth()->endOfMonth()->endOfDay();
            $monthLabel = $this->monthName($selectedMonth).' '.$selectedMonth->format('Y');
            $periodLabel = 'bulan '.$monthLabel;
            $balanceAsOf = $periodEnd;
            $balanceNote = 's.d. '.$this->monthName($selectedMonth, true).' '.$selectedMonth->format('Y');
            $selectedPeriod = $selectedMonth->format('Y-m');
        } else {
            $periodStart = $now->startOfMonth();
            $periodEnd = $now;
            $previousStart = $periodStart->subMonth();
            $previousEnd = $periodStart->subDay()->endOfDay();
            $periodLabel = 'bulan ini';
            $monthLabel = $this->monthName($now).' '.$now->format('Y');
            $balanceAsOf = null;
            $balanceNote = 'saldo jurnal';
            $selectedPeriod = null;
        }

        $labaRugi = $keuanganService->getLabaRugi($periodStart->toDateString(), $periodEnd->toDateString());
        $previousLabaRugi = $keuanganService->getLabaRugi($previousStart->toDateString(), $previousEnd->toDateString());
        $balances = $this->cashBalances($balanceAsOf);

        if ($range === 'custom' && $selectedMonth !== null) {
            $chartAnchor = $months === 12
                ? $selectedMonth->setMonth(12)->endOfMonth()
                : ($selectedMonth->month <= 6
                    ? $selectedMonth->setMonth(6)->endOfMonth()
                    : $selectedMonth->setMonth(12)->endOfMonth());
            $chartSubtitle = $months === 12
                ? 'Perbandingan keuangan tahun '.$selectedMonth->format('Y')
                : ($selectedMonth->month <= 6
                    ? 'Perbandingan keuangan Jan–Jun '.$selectedMonth->format('Y')
                    : 'Perbandingan keuangan Jul–Des '.$selectedMonth->format('Y'));
        } else {
            $chartAnchor = $now;
            $chartSubtitle = 'Perbandingan keuangan '.$months.' bulan terakhir';
        }

        $chart = $this->monthlyChart($chartAnchor, $months, $selectedPeriod);
        $jobs = $this->jobSummary($periodStart, $periodEnd);
        $previousJobCount = $this->jobCount($previousStart, $previousEnd);

        $filterRecent = $range === 'custom' && $selectedMonth !== null;

        return view('admin.dashboard.index', [
            'range' => $range,
            'months' => $months,
            'selectedPeriod' => $selectedPeriod,
            'monthOptions' => $this->availableMonths($now, $selectedMonth),
            'periodLabel' => $periodLabel,
            'monthLabel' => $monthLabel,
            'balanceNote' => $balanceNote,
            'chartSubtitle' => $chartSubtitle,
            'income' => $labaRugi['total_pendapatan'],
            'expense' => $labaRugi['total_beban'],
            'netProfit' => $labaRugi['laba_bersih'],
            'incomeChange' => $this->percentChange($labaRugi['total_pendapatan'], $previousLabaRugi['total_pendapatan']),
            'expenseChange' => $this->percentChange($labaRugi['total_beban'], $previousLabaRugi['total_beban']),
            'profitChange' => $this->percentChange($labaRugi['laba_bersih'], $previousLabaRugi['laba_bersih']),
            'cashBalance' => (float) $balances->get('101', 0),
            'bankBalance' => (float) $balances->get('102', 0),
            'chart' => $chart,
            'jobs' => $jobs,
            'jobChange' => $this->percentChange($jobs->total, $previousJobCount),
            'recentJobs' => $this->recentJobs(
                $filterRecent ? $periodStart : null,
                $filterRecent ? $periodEnd : null,
            ),
            'recentTransactions' => $this->recentTransactions(
                $filterRecent ? $periodStart : null,
                $filterRecent ? $periodEnd : null,
            ),
            'recentJobsSubtitle' => $filterRecent
                ? 'Pekerjaan pada '.$monthLabel
                : 'Pekerjaan yang baru ditambahkan',
            'recentTransactionsSubtitle' => $filterRecent
                ? 'Aktivitas keuangan pada '.$monthLabel
                : 'Aktivitas keuangan terkini',
        ]);
    }

    private function parsePeriod(string $period): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) !== 1) {
            return null;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m', $period);

        return $parsed !== false ? $parsed->startOfMonth() : null;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function availableMonths(CarbonImmutable $now, ?CarbonImmutable $selectedMonth): array
    {
        $yearExpression = DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', %s) AS INTEGER)"
            : 'YEAR(%s)';

        $journalYears = DB::table('jurnal_umum')
            ->selectRaw(sprintf($yearExpression, 'tanggal_jurnal').' as year')
            ->distinct()
            ->pluck('year')
            ->map(fn ($year): int => (int) $year);

        $jobYears = DB::table('pekerjaan')
            ->selectRaw(sprintf($yearExpression, 'tanggal_pekerjaan').' as year')
            ->distinct()
            ->pluck('year')
            ->map(fn ($year): int => (int) $year);

        $years = $journalYears
            ->merge($jobYears)
            ->push($now->year)
            ->when($selectedMonth !== null, fn (Collection $col): Collection => $col->push($selectedMonth->year))
            ->filter(fn (int $year): bool => $year >= 2000 && $year <= 2100)
            ->unique()
            ->sortDesc()
            ->values();

        $options = [];
        foreach ($years as $year) {
            for ($month = 1; $month <= 12; $month++) {
                $date = CarbonImmutable::create($year, $month, 1);
                $options[] = [
                    'value' => $date->format('Y-m'),
                    'label' => $this->monthName($date).' '.$year,
                ];
            }
        }

        return $options;
    }

    private function cashBalances(?CarbonImmutable $asOf = null): Collection
    {
        return DB::table('jurnal_detail as d')
            ->join('jurnal_umum as j', 'j.id_jurnal', '=', 'd.id_jurnal')
            ->join('coa as c', 'c.id_coa', '=', 'd.id_coa')
            ->whereIn('c.kode_coa', Coa::CASH_BANK_CODES)
            ->when($asOf !== null, fn (Builder $query): Builder => $query->whereDate('j.tanggal_jurnal', '<=', $asOf->toDateString()))
            ->selectRaw('c.kode_coa as account_code')
            ->selectRaw('SUM(d.nominal_debit - d.nominal_kredit) as balance')
            ->groupBy('account_code')
            ->pluck('balance', 'account_code');
    }

    private function monthlyChart(CarbonImmutable $anchor, int $months, ?string $selectedPeriod = null): Collection
    {
        $start = $anchor->startOfMonth()->subMonths($months - 1);
        $end = $anchor->endOfMonth();
        $dailyTotals = $this->journalDetails()
            ->whereDate('j.tanggal_jurnal', '>=', $start->toDateString())
            ->whereDate('j.tanggal_jurnal', '<=', $end->toDateString())
            ->select('j.tanggal_jurnal')
            ->selectRaw("SUM(CASE WHEN c.kode_coa = '401' THEN d.nominal_kredit - d.nominal_debit ELSE 0 END) as income")
            ->selectRaw("SUM(CASE WHEN c.kode_coa IN ('501', '502') THEN d.nominal_debit - d.nominal_kredit ELSE 0 END) as expense")
            ->groupBy('j.tanggal_jurnal')
            ->get()
            ->groupBy(fn (object $row): string => CarbonImmutable::parse($row->tanggal_jurnal)->format('Y-m'))
            ->map(fn (Collection $rows): object => (object) [
                'income' => $rows->sum('income'),
                'expense' => $rows->sum('expense'),
            ]);

        $chart = collect(range($months - 1, 0))
            ->map(function (int $offset) use ($anchor, $dailyTotals, $selectedPeriod): array {
                $month = $anchor->startOfMonth()->subMonths($offset);
                $periodKey = $month->format('Y-m');
                $totals = $dailyTotals->get($periodKey);

                return [
                    'period' => $periodKey,
                    'label' => $this->monthName($month, true),
                    'fullLabel' => $this->monthName($month).' '.$month->format('Y'),
                    'isSelected' => $selectedPeriod === $periodKey,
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
            ->whereDate('tanggal_pekerjaan', '>=', $from->toDateString())
            ->whereDate('tanggal_pekerjaan', '<=', $to->toDateString())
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
            ->whereDate('tanggal_pekerjaan', '>=', $from->toDateString())
            ->whereDate('tanggal_pekerjaan', '<=', $to->toDateString())
            ->count();
    }

    private function recentJobs(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): Collection
    {
        return DB::table('pekerjaan as p')
            ->leftJoin('pelanggan as pl', 'pl.id_pelanggan', '=', 'p.id_pelanggan')
            ->when($from !== null, fn (Builder $query): Builder => $query->whereDate('p.tanggal_pekerjaan', '>=', $from->toDateString()))
            ->when($to !== null, fn (Builder $query): Builder => $query->whereDate('p.tanggal_pekerjaan', '<=', $to->toDateString()))
            ->select([
                'p.kode_pekerjaan',
                'p.tanggal_pekerjaan',
                'p.nilai_jasa',
                'p.status',
                'pl.nama_pelanggan',
            ])
            ->orderByDesc('p.tanggal_pekerjaan')
            ->orderByDesc('p.id_pekerjaan')
            ->limit(4)
            ->get();
    }

    private function recentTransactions(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): Collection
    {
        $journals = DB::table('jurnal_umum as j')
            ->leftJoin('pembayaran as p', 'p.id_pembayaran', '=', 'j.id_pembayaran')
            ->leftJoin('pekerjaan as pe', 'pe.id_pekerjaan', '=', 'p.id_pekerjaan')
            ->leftJoin('biaya_otomatis_pembayaran as ba', 'ba.id_biaya_otomatis', '=', 'j.id_biaya_otomatis')
            ->leftJoin('pengeluaran as e', 'e.id_pengeluaran', '=', 'j.id_pengeluaran')
            ->leftJoin('transaksi_pendanaan as f', 'f.id_transaksi_pendanaan', '=', 'j.id_transaksi_pendanaan')
            ->leftJoin('transfer_dana as td', 'td.id', '=', 'j.id_transfer_dana')
            ->when($from !== null, fn (Builder $query): Builder => $query->whereDate('j.tanggal_jurnal', '>=', $from->toDateString()))
            ->when($to !== null, fn (Builder $query): Builder => $query->whereDate('j.tanggal_jurnal', '<=', $to->toDateString()))
            ->select([
                'j.id_jurnal',
                'j.nomor_jurnal',
                'j.tanggal_jurnal',
                'j.keterangan',
                'j.sumber_transaksi',
                'j.jenis_jurnal',
                'pe.kode_pekerjaan',
                'ba.jenis_biaya',
                'e.keterangan as keterangan_pengeluaran',
                'e.kode_coa_beban',
                'f.jenis_transaksi',
                'td.nomor_transfer',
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
            ->whereIn('c.kode_coa', Coa::CASH_BANK_CODES)
            ->select('d.id_jurnal', 'c.kode_coa')
            ->selectRaw('SUM(d.nominal_debit - d.nominal_kredit) as amount')
            ->groupBy('d.id_jurnal', 'c.kode_coa')
            ->get()
            ->groupBy('id_jurnal');

        return $journals->map(function (object $journal) use ($amounts): object {
            $sourceAmounts = $amounts->get($journal->id_jurnal, collect());
            $isTransfer = $journal->sumber_transaksi === 'Transfer' || $journal->nomor_transfer !== null;
            $journal->is_transfer = $isTransfer;

            if ($isTransfer) {
                $fromRow = $sourceAmounts->first(fn (object $row): bool => (float) $row->amount < 0);
                $toRow = $sourceAmounts->first(fn (object $row): bool => (float) $row->amount > 0);
                $fromName = Coa::displayNameFor((string) ($fromRow->kode_coa ?? '101'));
                $toName = Coa::displayNameFor((string) ($toRow->kode_coa ?? '102'));

                $journal->amount = abs((float) ($toRow->amount ?? $fromRow->amount ?? 0));
                $journal->account = $fromName.' ⇄ '.$toName;
            } else {
                $sourceAccount = $sourceAmounts->first(fn (object $row): bool => (float) $row->amount !== 0.0);
                $journal->amount = (float) ($sourceAccount->amount ?? 0);
                $journal->account = match ($sourceAccount->kode_coa ?? null) {
                    '101' => 'Kas Tunai',
                    '102' => 'Bank Operasional',
                    default => 'Sumber dana tidak tersedia',
                };
            }

            $journal->title = match (true) {
                $journal->kode_pekerjaan !== null => 'Pembayaran '.$journal->kode_pekerjaan,
                $journal->jenis_jurnal === 'Biaya Otomatis' => $journal->keterangan ?: 'Invoice Biaya Otomatis',
                $journal->jenis_transaksi !== null => $journal->jenis_transaksi,
                $journal->keterangan_pengeluaran !== null => $journal->keterangan_pengeluaran,
                $journal->nomor_transfer !== null => 'Transfer Dana '.$journal->nomor_transfer,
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
