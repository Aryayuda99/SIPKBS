<?php

namespace App\Services;

use App\Models\BiayaOtomatisPembayaran;
use App\Models\Coa;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\TransaksiPendanaan;
use App\Models\TransferDana;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RiwayatTransaksiService
{
    public function getAll(array $filters): Collection
    {
        return $this->filteredQuery($filters)
            ->get()
            ->map(fn (object $item): object => $this->transformHistoryItem($item));
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $paginator = $this->filteredQuery($filters)
            ->paginate(10)
            ->withQueryString();

        $paginator->getCollection()->transform(fn (object $item): object => $this->transformHistoryItem($item));

        return $paginator;
    }

    private function filteredQuery(array $filters): Builder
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

        if (! empty($filters['akun'])) {
            $query->where('kode_coa', $filters['akun']);
        }
        if (! empty($filters['jenis'])) {
            $query->where('jenis', $filters['jenis']);
        }
        if (! empty($filters['sumber'])) {
            $query->where('kode_sumber', $filters['sumber']);
        }
        if (! empty($filters['dari'])) {
            $query->whereDate('tanggal', '>=', $filters['dari']);
        }
        if (! empty($filters['sampai'])) {
            $query->whereDate('tanggal', '<=', $filters['sampai']);
        }

        return $query
            ->orderByDesc('tanggal')
            ->orderByDesc('source_type')
            ->orderByDesc('source_id');
    }

    private function transformHistoryItem(object $item): object
    {
        $item->key = $item->source_type.':'.$item->source_id;
        $item->tanggalLabel = Carbon::parse($item->tanggal)->translatedFormat('d M Y');
        $item->referensi = $this->reference($item->tanggal, $item->source_type, (int) $item->source_id);
        $item->sumber_dana = Coa::displayNameFor((string) $item->kode_sumber, (string) $item->sumber_dana);

        if ($item->source_type !== 'transfer') {
            $item->nama_akun = Coa::displayNameFor((string) $item->kode_coa, (string) $item->nama_akun);
        }

        if ($item->source_type === 'pembayaran') {
            $item->keterangan = $item->related_code ? 'Pembayaran pekerjaan '.$item->related_code : $item->keterangan;
        } elseif ($item->source_type === 'biaya') {
            $item->keterangan = 'Biaya '.$item->keterangan.' pekerjaan '.$item->related_code;
        } elseif ($item->source_type === 'transfer') {
            $item->referensi = $item->related_code;
        }

        $item->is_transfer = $item->source_type === 'transfer';
        $item->can_delete = in_array($item->source_type, ['pembayaran', 'pengeluaran', 'pendanaan', 'transfer'], true);

        return $item;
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
            'transfer' => TransferDana::query()->findOrFail($id)->bukti_transaksi,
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
            ->join('coa as account', 'account.id_coa', '=', 'cost.coa_beban_id')
            ->where('cost.nominal_biaya', '>', 0)
            ->selectRaw("'biaya' AS source_type, cost.id_biaya_otomatis AS source_id")
            ->selectRaw('DATE(p.tanggal_pembayaran) AS tanggal, cost.jenis_biaya AS keterangan')
            ->selectRaw("account.kategori AS kategori_akun, account.kode_coa AS kode_coa, account.nama_akun AS nama_akun, 'Pengeluaran' AS jenis")
            ->selectRaw('cost.kode_akun_pengeluaran AS kode_sumber, source.nama_akun AS sumber_dana, -1 * cost.nominal_biaya AS nominal, p.bukti_pembayaran AS bukti')
            ->selectRaw('w.kode_pekerjaan AS related_code');

        $expenses = DB::table('pengeluaran as e')
            ->join('coa as account', 'account.kode_coa', '=', 'e.kode_coa_beban')
            ->join('coa as source', 'source.kode_coa', '=', 'e.kode_akun_sumber')
            ->selectRaw("'pengeluaran' AS source_type, e.id_pengeluaran AS source_id")
            ->selectRaw('e.tanggal_pengeluaran AS tanggal, e.keterangan AS keterangan')
            ->selectRaw("account.kategori AS kategori_akun, account.kode_coa AS kode_coa, account.nama_akun AS nama_akun, 'Pengeluaran' AS jenis")
            ->selectRaw('e.kode_akun_sumber AS kode_sumber, source.nama_akun AS sumber_dana, -1 * e.nominal_pengeluaran AS nominal, e.bukti_pengeluaran AS bukti')
            ->selectRaw('NULL AS related_code');

        $funding = DB::table('transaksi_pendanaan as f')
            ->join('coa as source', 'source.kode_coa', '=', 'f.kode_akun_kas_bank')
            ->join('coa as account', function ($join): void {
                $join->on('account.kode_coa', '=', DB::raw("CASE f.jenis_transaksi WHEN 'Tambahan Modal Pemilik' THEN '301' WHEN 'Pembayaran Bunga Pinjaman' THEN '502' ELSE '201' END"));
            })
            ->selectRaw("'pendanaan' AS source_type, f.id_transaksi_pendanaan AS source_id")
            ->selectRaw("f.tanggal_transaksi AS tanggal, COALESCE(NULLIF(f.keterangan, ''), f.jenis_transaksi) AS keterangan")
            ->selectRaw("account.kategori AS kategori_akun, account.kode_coa AS kode_coa, account.nama_akun AS nama_akun, CASE WHEN f.jenis_transaksi = 'Tambahan Modal Pemilik' THEN 'Modal' ELSE 'Pinjaman' END AS jenis")
            ->selectRaw("f.kode_akun_kas_bank AS kode_sumber, source.nama_akun AS sumber_dana, CASE WHEN f.jenis_transaksi IN ('Pembayaran Pokok Pinjaman', 'Pembayaran Bunga Pinjaman') THEN -1 * f.nominal_transaksi ELSE f.nominal_transaksi END AS nominal, f.bukti_transaksi AS bukti")
            ->selectRaw('NULL AS related_code');

        $transfers = DB::table('transfer_dana as t')
            ->join('coa as source', 'source.id_coa', '=', 't.akun_asal_id')
            ->join('coa as destination', 'destination.id_coa', '=', 't.akun_tujuan_id')
            ->selectRaw("'transfer' AS source_type, t.id AS source_id")
            ->selectRaw("t.tanggal_transfer AS tanggal, COALESCE(NULLIF(t.keterangan, ''), t.nomor_transfer) AS keterangan")
            ->selectRaw("'Perpindahan Aset' AS kategori_akun, source.kode_coa AS kode_coa, (CASE WHEN source.kode_coa = '102' THEN 'Bank Operasional' ELSE source.nama_akun END) || ' → ' || (CASE WHEN destination.kode_coa = '102' THEN 'Bank Operasional' ELSE destination.nama_akun END) AS nama_akun, 'Transfer' AS jenis")
            ->selectRaw('source.kode_coa AS kode_sumber, source.nama_akun AS sumber_dana, t.nominal AS nominal, t.bukti_transaksi AS bukti')
            ->selectRaw('t.nomor_transfer AS related_code');

        if (DB::getDriverName() === 'mysql') {
            $transfers = DB::table('transfer_dana as t')
                ->join('coa as source', 'source.id_coa', '=', 't.akun_asal_id')
                ->join('coa as destination', 'destination.id_coa', '=', 't.akun_tujuan_id')
                ->selectRaw("'transfer' AS source_type, t.id AS source_id")
                ->selectRaw("t.tanggal_transfer AS tanggal, COALESCE(NULLIF(t.keterangan, ''), t.nomor_transfer) AS keterangan")
                ->selectRaw("'Perpindahan Aset' AS kategori_akun, source.kode_coa AS kode_coa, CONCAT(CASE WHEN source.kode_coa = '102' THEN 'Bank Operasional' ELSE source.nama_akun END, ' → ', CASE WHEN destination.kode_coa = '102' THEN 'Bank Operasional' ELSE destination.nama_akun END) AS nama_akun, 'Transfer' AS jenis")
                ->selectRaw('source.kode_coa AS kode_sumber, source.nama_akun AS sumber_dana, t.nominal AS nominal, t.bukti_transaksi AS bukti')
                ->selectRaw('t.nomor_transfer AS related_code');
        }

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
            'sumber_dana' => Coa::displayNameFor((string) $record->kode_akun_penerimaan),
            'nominal' => (float) $record->nominal_pembayaran,
            'bukti' => $record->bukti_pembayaran,
            'journal' => $record->jurnal,
        ];
    }

    private function automaticCostDetail(int $id): object
    {
        $record = BiayaOtomatisPembayaran::query()
            ->with(['coaBeban', 'pembayaran.pekerjaan', 'pembayaran.biayaOtomatis', 'pembayaran.jurnalBiayaOtomatis.details.coa', 'jurnal.details.coa'])
            ->findOrFail($id);

        $invoiceTotal = (float) ($record->pembayaran?->biayaOtomatis->sum('nominal_biaya') ?? $record->nominal_biaya);

        return (object) [
            'tanggal' => $record->tanggal_pembayaran ?? $record->pembayaran?->tanggal_pembayaran,
            'keterangan' => 'Biaya '.$record->jenis_biaya.' pekerjaan '.$record->pembayaran?->pekerjaan?->kode_pekerjaan,
            'jenis' => 'Pengeluaran',
            'kategori_akun' => 'Beban',
            'kode_coa' => $record->coaBeban?->kode_coa ?? '501',
            'nama_akun' => $record->coaBeban?->nama_tampil ?? 'Beban Langsung',
            'kode_sumber' => $record->kode_akun_pengeluaran,
            'sumber_dana' => Coa::displayNameFor((string) $record->kode_akun_pengeluaran),
            'nominal' => -1 * (float) $record->nominal_biaya,
            'bukti' => $record->pembayaran?->bukti_pembayaran,
            'journal' => $record->pembayaran?->jurnalBiayaOtomatis ?? $record->jurnal,
            'is_combined_invoice' => true,
            'invoice_total' => $invoiceTotal,
            'parent_pembayaran_id' => $record->id_pembayaran,
        ];
    }

    private function expenseDetail(int $id): object
    {
        $record = Pengeluaran::query()->with(['coaBeban', 'jurnal.details.coa'])->findOrFail($id);

        return (object) [
            'tanggal' => $record->tanggal_pengeluaran,
            'keterangan' => $record->keterangan,
            'jenis' => 'Pengeluaran',
            'kategori_akun' => 'Beban',
            'kode_coa' => $record->kode_coa_beban,
            'nama_akun' => $record->coaBeban?->nama_tampil ?? Coa::displayNameFor((string) $record->kode_coa_beban),
            'kode_sumber' => $record->kode_akun_sumber,
            'sumber_dana' => Coa::displayNameFor((string) $record->kode_akun_sumber),
            'nominal' => -1 * (float) $record->nominal_pengeluaran,
            'bukti' => $record->bukti_pengeluaran,
            'journal' => $record->jurnal,
        ];
    }

    private function fundingDetail(int $id): object
    {
        $record = TransaksiPendanaan::query()->with(['jurnal.details.coa'])->findOrFail($id);
        $isCapital = $record->jenis_transaksi === PendanaanService::ADD_CAPITAL;
        $isInterest = $record->jenis_transaksi === PendanaanService::PAY_INTEREST;
        $isOutflow = in_array($record->jenis_transaksi, [PendanaanService::REPAY_LOAN, PendanaanService::PAY_INTEREST], true);

        return (object) [
            'tanggal' => $record->tanggal_transaksi,
            'keterangan' => $record->keterangan ?: $record->jenis_transaksi,
            'jenis' => $isCapital ? 'Modal' : 'Pinjaman',
            'kategori_akun' => $isCapital ? 'Ekuitas' : ($isInterest ? 'Beban' : 'Liabilitas'),
            'kode_coa' => $isCapital ? '301' : ($isInterest ? '502' : '201'),
            'nama_akun' => $isCapital ? 'Modal Pemilik' : ($isInterest ? 'Beban Operasional' : 'Utang Bank'),
            'kode_sumber' => $record->kode_akun_kas_bank,
            'sumber_dana' => Coa::displayNameFor((string) $record->kode_akun_kas_bank),
            'nominal' => $isOutflow ? -1 * (float) $record->nominal_transaksi : (float) $record->nominal_transaksi,
            'bukti' => $record->bukti_transaksi,
            'journal' => $record->jurnal,
        ];
    }

    private function transferDetail(int $id): object
    {
        $record = TransferDana::query()->with(['akunAsal', 'akunTujuan', 'jurnal.details.coa'])->findOrFail($id);
        $sourceCode = $record->akunAsal?->kode_coa ?? '101';
        $destinationCode = $record->akunTujuan?->kode_coa ?? '102';
        $sourceName = Coa::displayNameFor($sourceCode, $record->akunAsal?->nama_akun);
        $destinationName = Coa::displayNameFor($destinationCode, $record->akunTujuan?->nama_akun);

        return (object) [
            'tanggal' => $record->tanggal_transfer,
            'nomor_transfer' => $record->nomor_transfer,
            'keterangan' => $record->keterangan ?: 'Transfer '.$sourceName.' ke '.$destinationName,
            'jenis' => 'Transfer',
            'is_transfer' => true,
            'kategori_akun' => 'Perpindahan Aset',
            'kode_coa' => $sourceCode.' → '.$destinationCode,
            'nama_akun' => $sourceName.' → '.$destinationName,
            'kode_sumber' => $sourceCode,
            'sumber_dana' => $sourceName,
            'kode_tujuan' => $destinationCode,
            'akun_tujuan' => $destinationName,
            'nominal' => (float) $record->nominal,
            'bukti' => $record->bukti_transaksi,
            'journal' => $record->jurnal,
        ];
    }

    private function reference(mixed $date, string $type, int $id): string
    {
        $prefix = ['pembayaran' => 'P', 'biaya' => 'C', 'pengeluaran' => 'E', 'pendanaan' => 'F', 'transfer' => 'T'][$type];

        return 'TRX-'.Carbon::parse($date)->format('ymd').'-'.$prefix.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }
}
