<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\JurnalUmum;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class JurnalService
{
    public const ALLOWED_SOURCES = [
        'Pembayaran',
        'Pengeluaran',
        'Pendanaan',
        'Transfer',
    ];

    public function __construct(
        private readonly SaldoKasBankService $saldoKasBankService
    ) {}

    /**
     * Membuat jurnal umum beserta detail secara atomik dengan validasi akuntansi ketat.
     *
     * @param  array<int, array{coa?: string, coa_id?: int, debit: float|int|string, credit: float|int|string, keterangan?: string|null}>  $lines
     * @param  array<string, int|null>  $legacyForeignKeys
     */
    public function createJournal(
        string $sumberTransaksi,
        int $sumberTransaksiId,
        string $date,
        ?string $description,
        array $lines,
        string $jenisJurnal = 'Utama',
        array $legacyForeignKeys = [],
        ?int $createdBy = null,
    ): JurnalUmum {
        if (! in_array($sumberTransaksi, self::ALLOWED_SOURCES, true)) {
            throw new RuntimeException('Sumber transaksi jurnal tidak valid.');
        }

        if ($sumberTransaksiId <= 0) {
            throw new RuntimeException('ID sumber transaksi jurnal tidak valid.');
        }

        if (count($lines) < 2) {
            throw new RuntimeException('Jurnal harus memiliki minimal dua baris.');
        }

        $debitCents = 0;
        $creditCents = 0;
        $normalizedLines = [];

        foreach ($lines as $line) {
            if ((! isset($line['coa']) && ! isset($line['coa_id'])) || ! array_key_exists('debit', $line) || ! array_key_exists('credit', $line)) {
                throw new RuntimeException('Baris jurnal tidak lengkap.');
            }

            $debitRaw = (float) $line['debit'];
            $creditRaw = (float) $line['credit'];

            if ($debitRaw < 0 || $creditRaw < 0) {
                throw new RuntimeException('Nilai debit atau kredit jurnal tidak boleh negatif.');
            }

            $lineDebitCents = SaldoKasBankService::toCents($debitRaw);
            $lineCreditCents = SaldoKasBankService::toCents($creditRaw);

            if (($lineDebitCents > 0 && $lineCreditCents > 0) || ($lineDebitCents === 0 && $lineCreditCents === 0)) {
                throw new RuntimeException('Setiap baris jurnal harus mengisi tepat salah satu sisi debit atau kredit.');
            }

            $debitCents += $lineDebitCents;
            $creditCents += $lineCreditCents;

            $normalizedLines[] = [
                'coa' => isset($line['coa']) ? (string) $line['coa'] : null,
                'coa_id' => isset($line['coa_id']) ? (int) $line['coa_id'] : null,
                'debit' => $this->fromCents($lineDebitCents),
                'credit' => $this->fromCents($lineCreditCents),
                'keterangan' => $line['keterangan'] ?? $description,
            ];
        }

        if ($debitCents <= 0 || $debitCents !== $creditCents) {
            throw new RuntimeException('Jurnal tidak seimbang antara debit dan kredit.');
        }

        return DB::transaction(function () use (
            $sumberTransaksi,
            $sumberTransaksiId,
            $date,
            $description,
            $normalizedLines,
            $jenisJurnal,
            $legacyForeignKeys,
            $createdBy
        ): JurnalUmum {
            $duplicateQuery = JurnalUmum::query()
                ->where('sumber_transaksi', $sumberTransaksi)
                ->where('sumber_transaksi_id', $sumberTransaksiId)
                ->lockForUpdate();

            if ($jenisJurnal !== 'Utama') {
                $duplicateQuery->where('jenis_jurnal', $jenisJurnal);
            }

            if ($duplicateQuery->exists()) {
                throw new RuntimeException('Jurnal ganda terdeteksi untuk sumber transaksi yang sama.');
            }

            $resolvedLines = [];
            foreach ($normalizedLines as $line) {
                $coaQuery = DB::table('coa')->where('is_active', true);

                if ($line['coa_id'] !== null) {
                    $coaId = $coaQuery->where('id_coa', $line['coa_id'])->value('id_coa');
                    $label = 'ID '.$line['coa_id'];
                } else {
                    $coaId = $coaQuery->where('kode_coa', $line['coa'])->value('id_coa');
                    $label = (string) $line['coa'];
                }

                if (! $coaId) {
                    throw new RuntimeException('COA '.$label.' tidak ditemukan atau tidak aktif.');
                }

                $resolvedLines[] = [
                    'id_coa' => (int) $coaId,
                    'nominal_debit' => $line['debit'],
                    'nominal_kredit' => $line['credit'],
                    'keterangan' => $line['keterangan'],
                ];
            }

            $payload = array_merge([
                'nomor_jurnal' => 'JRN-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'tanggal_jurnal' => $date,
                'keterangan' => $description,
                'sumber_transaksi' => $sumberTransaksi,
                'sumber_transaksi_id' => $sumberTransaksiId,
                'jenis_jurnal' => $jenisJurnal,
                'created_by' => $createdBy ?? Auth::id(),
            ], $legacyForeignKeys);

            $journal = JurnalUmum::query()->create($payload);

            foreach ($resolvedLines as $detail) {
                $journal->details()->create($detail);
            }

            return $journal;
        });
    }

    /**
     * Menghapus seluruh jurnal (beserta detail) terkait sumber transaksi secara atomik
     * setelah memastikan pembatalan tidak membuat saldo Kas/Bank (101/102) maupun Utang Bank (201) negatif.
     *
     * @param  array<string, int|array<int, int>>  $legacyColumnMatches
     */
    public function rollbackBySource(
        string $sumberTransaksi,
        int $sumberTransaksiId,
        array $legacyColumnMatches = [],
        string $errorField = 'transaksi',
    ): int {
        if (! in_array($sumberTransaksi, self::ALLOWED_SOURCES, true)) {
            throw new RuntimeException('Sumber transaksi jurnal tidak valid untuk rollback.');
        }

        $balances = $this->saldoKasBankService->lockBalances([
            ...Coa::CASH_BANK_CODES,
            '201',
        ]);

        /** @var EloquentCollection<int, JurnalUmum> $journals */
        $journals = JurnalUmum::query()
            ->with('details.coa')
            ->where(function ($query) use ($sumberTransaksi, $sumberTransaksiId, $legacyColumnMatches): void {
                $query->where(function ($unified) use ($sumberTransaksi, $sumberTransaksiId): void {
                    $unified->where('sumber_transaksi', $sumberTransaksi)
                        ->where('sumber_transaksi_id', $sumberTransaksiId);
                });

                foreach ($legacyColumnMatches as $column => $value) {
                    if (is_array($value)) {
                        if ($value !== []) {
                            $query->orWhereIn($column, $value);
                        }
                    } elseif ($value > 0) {
                        $query->orWhere($column, $value);
                    }
                }
            })
            ->lockForUpdate()
            ->get();

        if ($journals->isEmpty()) {
            return 0;
        }

        $this->assertRollbackSafe($journals, $balances, $errorField);

        $deletedCount = 0;
        foreach ($journals as $journal) {
            $journal->details()->delete();
            $journal->delete();
            $deletedCount++;
        }

        return $deletedCount;
    }

    /**
     * Wrapper kompatibilitas untuk pemanggilan berbasis nama kolom FK lama.
     *
     * @param  array<int, array{coa?: string, coa_id?: int, debit: float|int|string, credit: float|int|string, keterangan?: string|null}>  $lines
     */
    public function createBalancedJournal(
        string $sourceColumn,
        int $sourceId,
        string $date,
        ?string $description,
        array $lines,
    ): JurnalUmum {
        $mapped = match ($sourceColumn) {
            'id_pembayaran' => ['Pembayaran', 'Pendapatan', ['id_pembayaran' => $sourceId]],
            'id_biaya_otomatis' => ['Pembayaran', 'Biaya Otomatis', ['id_biaya_otomatis' => $sourceId]],
            'id_pengeluaran' => ['Pengeluaran', 'Utama', ['id_pengeluaran' => $sourceId]],
            'id_transaksi_pendanaan' => ['Pendanaan', 'Utama', ['id_transaksi_pendanaan' => $sourceId]],
            'id_transfer_dana' => ['Transfer', 'Utama', ['id_transfer_dana' => $sourceId]],
            default => throw new RuntimeException('Sumber jurnal tidak valid.'),
        };

        return $this->createJournal(
            sumberTransaksi: $mapped[0],
            sumberTransaksiId: $sourceId,
            date: $date,
            description: $description,
            lines: $lines,
            jenisJurnal: $mapped[1],
            legacyForeignKeys: $mapped[2],
        );
    }

    /**
     * Memastikan penghapusan jurnal tidak menyebabkan saldo akun 101, 102, maupun Utang Bank (201) menjadi negatif.
     *
     * @param  EloquentCollection<int, JurnalUmum>  $journals
     * @param  array<string, array{id_coa: int, nama_akun: string, saldo_sen: int}>  $balances
     */
    private function assertRollbackSafe(EloquentCollection $journals, array $balances, string $errorField): void
    {
        $deltaDebitMinusCredit = [];

        foreach ($journals as $journal) {
            foreach ($journal->details as $detail) {
                $code = (string) ($detail->coa?->kode_coa ?? '');
                if ($code === '') {
                    continue;
                }

                $debitSen = SaldoKasBankService::toCents($detail->nominal_debit);
                $creditSen = SaldoKasBankService::toCents($detail->nominal_kredit);

                // Menghapus baris jurnal membalik kontribusi (debit - kredit) menjadi (kredit - debit).
                $deltaDebitMinusCredit[$code] = ($deltaDebitMinusCredit[$code] ?? 0) + ($creditSen - $debitSen);
            }
        }

        foreach (Coa::CASH_BANK_CODES as $cashCode) {
            if (! isset($balances[$cashCode])) {
                continue;
            }

            $projectedSen = $balances[$cashCode]['saldo_sen'] + ($deltaDebitMinusCredit[$cashCode] ?? 0);
            if ($projectedSen < 0) {
                throw ValidationException::withMessages([
                    $errorField => 'Transaksi tidak dapat dibatalkan karena saldo '.$balances[$cashCode]['nama_akun'].' akan menjadi negatif (proyeksi Rp'.SaldoKasBankService::formatCents($projectedSen).').',
                ]);
            }
        }

        if (isset($balances['201'])) {
            $projectedDebitMinusCredit = $balances['201']['saldo_sen'] + ($deltaDebitMinusCredit['201'] ?? 0);
            $projectedLoanSen = -$projectedDebitMinusCredit;

            if ($projectedLoanSen < 0) {
                throw ValidationException::withMessages([
                    $errorField => 'Transaksi tidak dapat dibatalkan karena saldo Utang Bank akan menjadi negatif. Batalkan transaksi pembayaran pokok terkait terlebih dahulu.',
                ]);
            }
        }
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
