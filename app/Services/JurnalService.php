<?php

namespace App\Services;

use App\Models\JurnalUmum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class JurnalService
{
    public const ALLOWED_SOURCES = [
        'Pembayaran',
        'Pengeluaran',
        'Pendanaan',
        'Transfer',
    ];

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
            $legacyForeignKeys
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
            ], $legacyForeignKeys);

            $journal = JurnalUmum::query()->create($payload);

            foreach ($resolvedLines as $detail) {
                $journal->details()->create($detail);
            }

            return $journal;
        });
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
            'id_transfer_kas_bank' => ['Transfer', 'Utama', ['id_transfer_kas_bank' => $sourceId]],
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

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
