<?php

namespace App\Services;

use App\Models\PengaturanBiayaOtomatis;
use InvalidArgumentException;

class BiayaOtomatisService
{
    /** @return array<string, string> */
    public function hitung(float|int|string $nilaiJasa): array
    {
        $nilaiJasaSen = SaldoKasBankService::toCents($nilaiJasa);
        if ($nilaiJasaSen < 0) {
            throw new InvalidArgumentException(
                'Nilai jasa tidak boleh negatif.'
            );
        }

        $pengaturan = PengaturanBiayaOtomatis::query()
            ->get()
            ->keyBy('jenis_biaya');

        $upah = $pengaturan->get('Upah Pekerja');
        $limbah = $pengaturan->get('Pembuangan Limbah');
        $makan = $pengaturan->get('Uang Makan');

        $nilaiUpah = (string) ($upah?->nilai ?? '30.00');
        $nilaiLimbah = (string) ($limbah?->nilai ?? '150000.00');
        $nilaiMakan = (string) ($makan?->nilai ?? '50000.00');

        $nominalUpahSen = $upah?->jenis_perhitungan === 'Tetap'
            ? SaldoKasBankService::toCents($nilaiUpah)
            : (int) round($nilaiJasaSen * (float) $nilaiUpah / 100);

        return [
            'Upah Pekerja' => self::fromCents($nominalUpahSen),
            'Pembuangan Limbah' => self::fromCents(SaldoKasBankService::toCents($nilaiLimbah)),
            'Uang Makan' => self::fromCents(SaldoKasBankService::toCents($nilaiMakan)),
        ];
    }

    private static function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
