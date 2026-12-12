<?php

namespace App\Services;

use App\Models\JurnalUmum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class JurnalService
{
    public function createBalancedJournal(
        string $sourceColumn,
        int $sourceId,
        string $date,
        ?string $description,
        array $lines,
    ): JurnalUmum {
        if (! in_array($sourceColumn, ['id_pembayaran', 'id_biaya_otomatis', 'id_pengeluaran', 'id_transaksi_pendanaan', 'id_transfer_kas_bank'], true)) {
            throw new RuntimeException('Sumber jurnal tidak valid.');
        }

        if (count($lines) < 2) {
            throw new RuntimeException('Jurnal harus memiliki minimal dua baris.');
        }

        $debitCents = 0;
        $creditCents = 0;
        foreach ($lines as $line) {
            if (! isset($line['coa'], $line['debit'], $line['credit'])) {
                throw new RuntimeException('Baris jurnal tidak lengkap.');
            }

            $debit = (float) $line['debit'];
            $credit = (float) $line['credit'];
            if ($debit < 0 || $credit < 0 || (($debit > 0) === ($credit > 0))) {
                throw new RuntimeException('Nilai debit atau kredit jurnal tidak valid.');
            }

            $debitCents += (int) round($debit * 100);
            $creditCents += (int) round($credit * 100);
        }

        if ($debitCents !== $creditCents) {
            throw new RuntimeException('Jurnal tidak seimbang antara debit dan kredit.');
        }

        $journal = JurnalUmum::query()->create([
            'nomor_jurnal' => 'JRN-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
            'tanggal_jurnal' => $date,
            'keterangan' => $description,
            $sourceColumn => $sourceId,
        ]);

        foreach ($lines as $line) {
            $coaId = DB::table('coa')
                ->where('kode_coa', (string) $line['coa'])
                ->where('is_active', true)
                ->value('id_coa');
            if (! $coaId) {
                throw new RuntimeException('COA '.$line['coa'].' tidak ditemukan atau tidak aktif.');
            }

            $journal->details()->create([
                'id_coa' => $coaId,
                'nominal_debit' => $line['debit'],
                'nominal_kredit' => $line['credit'],
                'keterangan' => $line['keterangan'] ?? $description,
            ]);
        }

        return $journal;
    }
}
