<?php

namespace App\Services;

use App\Models\BiayaOtomatisPembayaran;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\TransaksiPendanaan;
use App\Models\TransferKasBank;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RiwayatTransaksiService
{
    private const WAGE_COA = '501';
    private const DISPOSAL_COA = '503';
    private const MEAL_COA = '502';

    public function paginate(array $filters): LengthAwarePaginator
    {
        $history = $this->unionQuery();
        $query = DB::query()->fromSub($history, 'history')->select('history.*');

        if (! empty($filters['search'])) {
            $rawSearch = trim($filters['search']);
            $search = '%'.$rawSearch.'%';
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('keterangan', 'like', $search)
                    ->orWhere('nama_akun', 'like', $search)
                    ->orWhere('sumber_dana', 'like', $search)
                    ->orWhere('related_code', 'like', $search);

                if (preg_match('/^TRX-(\d{6})-([PCEFT])(\d+)$/i', trim($search, '%'), $matches)) {
                    $sourceTypes = ['P' => 'pembayaran', 'C' => 'biaya', 'E' => 'pengeluaran', 'F' => 'pendanaan', 'T' => 'transfer'];
                    try {
                        $parsedDate = Carbon::createFromFormat('ymd', $matches[1]);
                        $searchDate = $parsedDate->format('ymd') === $matches[1] ? $parsedDate->toDateString() : null;
                    } catch (\Throwable) {
                        $searchDate = null;
                    }
                    if ($searchDate !== null) {
                        $builder->orWhere(function (Builder $referenceQuery) use ($matches, $sourceTypes, $searchDate): void {
                            $referenceQuery->where('tanggal', $searchDate)
                                ->where('source_type', $sourceTypes[strtoupper($matches[2])])
                                ->where('source_id', (int) $matches[3]);
                        });
                    }
                }
            });
        }
        if (! empty($filters['akun'])) $query->where('kode_coa', $filters['akun']);
        if (! empty($filters['jenis'])) $query->where('jenis', $filters['jenis']);
        if (! empty($filters['sumber'])) $query->where('kode_sumber', $filters['sumber']);
        if (! empty($filters['dari'])) $query->whereDate('tanggal', '>=', $filters['dari']);
        if (! empty($filters['sampai'])) $query->whereDate('tanggal', '<=', $filters['sampai']);

        $paginator = $query->orderByDesc('tanggal')->orderByDesc('source_type')->orderByDesc('source_id')
            ->paginate(10)->withQueryString();

        $paginator->getCollection()->transform(function (object $item): object {
            $item->key = $item->source_type.':'.$item->source_id;
            $item->tanggalLabel = Carbon::parse($item->tanggal)->translatedFormat('d M Y');
            $item->referensi = $this->reference($item->tanggal, $item->source_type, (int) $item->source_id);
            if ($item->source_type === 'pembayaran') {
                $item->keterangan = $item->related_code ? 'Pembayaran pekerjaan '.$item->related_code : $item->keterangan;
            } elseif ($item->source_type === 'biaya') {
                $item->keterangan = 'Biaya '.$item->nama_akun.' pekerjaan '.$item->related_code;
            } elseif ($item->source_type === 'pengeluaran' && $item->keterangan === 'Pengeluaran') {
                $item->keterangan = 'Pengeluaran '.$item->nama_akun;
            } elseif ($item->source_type === 'transfer') {
                $item->referensi = $item->related_code;
            }

            return $item;
        });

        return $paginator;
    }

    public function detail(string $key): object
    {
        [$type, $rawId] = array_pad(explode(':', $key, 2), 2, null);
        abort_unless(in_array($type, ['pembayaran', 'biaya', 'pengeluaran', 'pendanaan', 'transfer'], true) && ctype_digit((string) $rawId), 404);
        $id = (int) $rawId;

        $detail = match ($type) {
            'pembayaran' => $this->paymentDetail($id),
            'biaya' => $this->automaticCostDetail($id),
            'pengeluaran' => $this->expenseDetail($id),
            'pendanaan' => $this->fundingDetail($id),
            'transfer' => $this->transferDetail($id),
        };

        $detail->key = $key;
        $detail->sourceType = $type;
        $detail->sourceId = $id;
        $detail->referensi = $type === 'transfer'
            ? $detail->nomor_transfer
            : $this->reference($detail->tanggal, $type, $id);
        $detail->tanggalLabel = Carbon::parse($detail->tanggal)->translatedFormat('d M Y');
        $detail->journalLines = $detail->journal?->details ?? collect();

        return $detail;
    }

    public function proofPath(string $type, int $id): ?string
    {
        return match ($type) {
            'pembayaran' => Pembayaran::query()->findOrFail($id)->bukti_pembayaran,
            'biaya' => BiayaOtomatisPembayaran::query()->with('pembayaran')->findOrFail($id)->pembayaran?->bukti_pembayaran,
            'pengeluaran' => Pengeluaran::query()->findOrFail($id)->bukti_pengeluaran,
            'pendanaan' => TransaksiPendanaan::query()->findOrFail($id)->bukti_transaksi,
            default => throw (new ModelNotFoundException)->setModel('Transaksi', [$type, $id]),
        };
    }

    private function unionQuery(): Builder
    {
        $payments = DB::table('pembayaran as p')
            ->join('pekerjaan as w', 'w.id_pekerjaan', '=', 'p.id_pekerjaan')
            ->join('coa as source', 'source.kode_coa', '=', 'p.kode_akun_penerimaan')
            ->join('coa as account', 'account.kode_coa', '=', DB::raw("'401'"))
            ->selectRaw("'pembayaran' AS source_type, p.id_pembayaran AS source_id")
            ->selectRaw("DATE(p.tanggal_pembayaran) AS tanggal, COALESCE(NULLIF(p.keterangan, ''), 'Pembayaran pekerjaan') AS keterangan")
            ->selectRaw("account.kategori AS kategori_akun, '401' AS kode_coa, account.nama_akun AS nama_akun, 'Pemasukan' AS jenis")
            ->selectRaw('p.kode_akun_penerimaan AS kode_sumber, source.nama_akun AS sumber_dana, p.nominal_pembayaran AS nominal, p.bukti_pembayaran AS bukti')
            ->selectRaw('w.kode_pekerjaan AS related_code');

        $automaticCosts = DB::table('biaya_otomatis_pembayaran as cost')
            ->join('pembayaran as p', 'p.id_pembayaran', '=', 'cost.id_pembayaran')
            ->join('pekerjaan as w', 'w.id_pekerjaan', '=', 'p.id_pekerjaan')
            ->join('coa as source', 'source.kode_coa', '=', 'cost.kode_akun_pengeluaran')
            ->join('coa as account', function ($join): void {
                $join->on('account.kode_coa', '=', DB::raw("CASE cost.jenis_biaya WHEN 'Upah Pekerja' THEN '501' WHEN 'Pembuangan Limbah' THEN '503' ELSE '502' END"));
            })
            ->where('cost.nominal_biaya', '>', 0)
            ->selectRaw("'biaya' AS source_type, cost.id_biaya_otomatis AS source_id")
            ->selectRaw("DATE(p.tanggal_pembayaran) AS tanggal, 'Biaya otomatis pekerjaan' AS keterangan")
            ->selectRaw("account.kategori AS kategori_akun, account.kode_coa AS kode_coa, account.nama_akun AS nama_akun, 'Pengeluaran' AS jenis")
            ->selectRaw('cost.kode_akun_pengeluaran AS kode_sumber, source.nama_akun AS sumber_dana, -1 * cost.nominal_biaya AS nominal, p.bukti_pembayaran AS bukti')
            ->selectRaw('w.kode_pekerjaan AS related_code');

        $expenses = DB::table('pengeluaran as e')
            ->join('coa as account', 'account.kode_coa', '=', 'e.kode_coa_beban')
            ->join('coa as source', 'source.kode_coa', '=', 'e.kode_akun_sumber')
            ->selectRaw("'pengeluaran' AS source_type, e.id_pengeluaran AS source_id")
            ->selectRaw("e.tanggal_pengeluaran AS tanggal, COALESCE(NULLIF(e.keterangan, ''), 'Pengeluaran') AS keterangan")
            ->selectRaw("account.kategori AS kategori_akun, account.kode_coa AS kode_coa, account.nama_akun AS nama_akun, 'Pengeluaran' AS jenis")
            ->selectRaw('e.kode_akun_sumber AS kode_sumber, source.nama_akun AS sumber_dana, -1 * e.nominal_pengeluaran AS nominal, e.bukti_pengeluaran AS bukti')
            ->selectRaw('NULL AS related_code');

        $funding = DB::table('transaksi_pendanaan as f')
            ->join('coa as source', 'source.kode_coa', '=', 'f.kode_akun_kas_bank')
            ->join('coa as account', function ($join): void {
                $join->on('account.kode_coa', '=', DB::raw("CASE f.jenis_transaksi WHEN 'Tambahan Modal Pemilik' THEN '301' ELSE '201' END"));
            })
            ->selectRaw("'pendanaan' AS source_type, f.id_transaksi_pendanaan AS source_id")
            ->selectRaw('f.tanggal_transaksi AS tanggal, COALESCE(NULLIF(f.keterangan, \'\'), f.jenis_transaksi) AS keterangan')
            ->selectRaw("account.kategori AS kategori_akun, account.kode_coa AS kode_coa, account.nama_akun AS nama_akun, CASE WHEN f.jenis_transaksi = 'Tambahan Modal Pemilik' THEN 'Modal' ELSE 'Pinjaman' END AS jenis")
            ->selectRaw("f.kode_akun_kas_bank AS kode_sumber, source.nama_akun AS sumber_dana, CASE WHEN f.jenis_transaksi = 'Pembayaran Pokok Pinjaman' THEN -1 * f.nominal_transaksi ELSE f.nominal_transaksi END AS nominal, f.bukti_transaksi AS bukti")
            ->selectRaw('NULL AS related_code');

        $transfers = DB::table('transaksi_transfer_kas_bank as t')
            ->join('coa as source', 'source.kode_coa', '=', 't.kode_akun_sumber')
            ->join('coa as destination', 'destination.kode_coa', '=', 't.kode_akun_tujuan')
            ->selectRaw("'transfer' AS source_type, t.id_transfer_kas_bank AS source_id")
            ->selectRaw('t.tanggal_transfer AS tanggal, COALESCE(NULLIF(t.keterangan, \'\'), t.nomor_transfer) AS keterangan')
            ->selectRaw("'Perpindahan Aset' AS kategori_akun, t.kode_akun_sumber AS kode_coa, CONCAT(source.nama_akun, ' → ', destination.nama_akun) AS nama_akun, 'Transfer' AS jenis")
            ->selectRaw('t.kode_akun_sumber AS kode_sumber, source.nama_akun AS sumber_dana, -1 * t.nominal_transfer AS nominal, NULL AS bukti')
            ->selectRaw('t.nomor_transfer AS related_code');

        $union = $payments->unionAll($automaticCosts)->unionAll($expenses)->unionAll($funding)->unionAll($transfers);

        return DB::query()->fromSub($union, 'transactions')->select('transactions.*');
    }

    private function paymentDetail(int $id): object
    {
        $record = Pembayaran::query()->with(['pekerjaan', 'jurnal.details.coa'])->findOrFail($id);

        return (object) [
            'tanggal' => $record->tanggal_pembayaran,
            'keterangan' => $record->keterangan ?: 'Pembayaran pekerjaan '.$record->pekerjaan?->kode_pekerjaan,
            'jenis' => 'Pemasukan',
            'kategori_akun' => 'Pendapatan',
            'kode_coa' => '401',
            'nama_akun' => 'Pendapatan Jasa Kuras Limbah',
            'kode_sumber' => $record->kode_akun_penerimaan,
            'sumber_dana' => $record->kode_akun_penerimaan === '101' ? 'Kas Tunai' : 'Bank Operasional',
            'nominal' => (float) $record->nominal_pembayaran,
            'bukti' => $record->bukti_pembayaran,
            'journal' => $record->jurnal,
        ];
    }

    private function automaticCostDetail(int $id): object
    {
        $record = BiayaOtomatisPembayaran::query()->with(['pembayaran.pekerjaan', 'pembayaran.jurnal.details.coa', 'jurnal.details.coa'])->findOrFail($id);
        $codes = [self::WAGE_COA => 'Upah Pekerja', self::DISPOSAL_COA => 'Pembuangan Limbah', self::MEAL_COA => 'Uang Makan'];
        $code = match ($record->jenis_biaya) {
            'Upah Pekerja' => self::WAGE_COA,
            'Pembuangan Limbah' => self::DISPOSAL_COA,
            default => self::MEAL_COA,
        };

        return (object) [
            'tanggal' => $record->pembayaran?->tanggal_pembayaran,
            'keterangan' => 'Biaya '.$record->jenis_biaya.' pekerjaan '.$record->pembayaran?->pekerjaan?->kode_pekerjaan,
            'jenis' => 'Pengeluaran',
            'kategori_akun' => 'Beban',
            'kode_coa' => $code,
            'nama_akun' => 'Beban '.$codes[$code],
            'kode_sumber' => $record->kode_akun_pengeluaran,
            'sumber_dana' => $record->kode_akun_pengeluaran === '101' ? 'Kas Tunai' : 'Bank Operasional',
            'nominal' => -1 * (float) $record->nominal_biaya,
            'bukti' => $record->pembayaran?->bukti_pembayaran,
            'journal' => $record->jurnal,
        ];
    }

    private function expenseDetail(int $id): object
    {
        $record = Pengeluaran::query()->with(['jurnal.details.coa'])->findOrFail($id);

        return (object) [
            'tanggal' => $record->tanggal_pengeluaran,
            'keterangan' => $record->keterangan ?: 'Pengeluaran '.$record->kode_coa_beban,
            'jenis' => 'Pengeluaran',
            'kategori_akun' => 'Beban',
            'kode_coa' => $record->kode_coa_beban,
            'nama_akun' => $record->jurnal?->details->firstWhere('coa.kode_coa', $record->kode_coa_beban)?->coa?->nama_akun ?? 'Beban',
            'kode_sumber' => $record->kode_akun_sumber,
            'sumber_dana' => $record->kode_akun_sumber === '101' ? 'Kas Tunai' : 'Bank Operasional',
            'nominal' => -1 * (float) $record->nominal_pengeluaran,
            'bukti' => $record->bukti_pengeluaran,
            'journal' => $record->jurnal,
        ];
    }

    private function fundingDetail(int $id): object
    {
        $record = TransaksiPendanaan::query()->with(['jurnal.details.coa'])->findOrFail($id);
        $isCapital = $record->jenis_transaksi === 'Tambahan Modal Pemilik';
        $isRepayment = $record->jenis_transaksi === 'Pembayaran Pokok Pinjaman';

        return (object) [
            'tanggal' => $record->tanggal_transaksi,
            'keterangan' => $record->keterangan ?: $record->jenis_transaksi,
            'jenis' => $isCapital ? 'Modal' : 'Pinjaman',
            'kategori_akun' => $isCapital ? 'Ekuitas' : 'Liabilitas',
            'kode_coa' => $isCapital ? '301' : '201',
            'nama_akun' => $isCapital ? 'Modal Pemilik Bali Sunaran' : 'Utang Bank',
            'kode_sumber' => $record->kode_akun_kas_bank,
            'sumber_dana' => $record->kode_akun_kas_bank === '101' ? 'Kas Tunai' : 'Bank Operasional',
            'nominal' => $isRepayment ? -1 * (float) $record->nominal_transaksi : (float) $record->nominal_transaksi,
            'bukti' => $record->bukti_transaksi,
            'journal' => $record->jurnal,
        ];
    }

    private function transferDetail(int $id): object
    {
        $record = TransferKasBank::query()->with('jurnal.details.coa')->findOrFail($id);
        $accounts = DB::table('coa')
            ->whereIn('kode_coa', [$record->kode_akun_sumber, $record->kode_akun_tujuan])
            ->pluck('nama_akun', 'kode_coa');
        $sourceName = $accounts[$record->kode_akun_sumber] ?? 'Akun tidak ditemukan';
        $destinationName = $accounts[$record->kode_akun_tujuan] ?? 'Akun tidak ditemukan';

        return (object) [
            'tanggal' => $record->tanggal_transfer,
            'nomor_transfer' => $record->nomor_transfer,
            'keterangan' => $record->keterangan ?: 'Transfer '.$sourceName.' ke '.$destinationName,
            'jenis' => 'Transfer',
            'kategori_akun' => 'Perpindahan Aset',
            'kode_coa' => $record->kode_akun_sumber.' → '.$record->kode_akun_tujuan,
            'nama_akun' => $sourceName.' → '.$destinationName,
            'kode_sumber' => $record->kode_akun_sumber,
            'sumber_dana' => $sourceName,
            'kode_tujuan' => $record->kode_akun_tujuan,
            'akun_tujuan' => $destinationName,
            'nominal' => -1 * (float) $record->nominal_transfer,
            'bukti' => null,
            'journal' => $record->jurnal,
        ];
    }

    private function reference(mixed $date, string $type, int $id): string
    {
        $prefix = ['pembayaran' => 'P', 'biaya' => 'C', 'pengeluaran' => 'E', 'pendanaan' => 'F', 'transfer' => 'T'][$type];

        return 'TRX-'.Carbon::parse($date)->format('ymd').'-'.$prefix.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }
}
