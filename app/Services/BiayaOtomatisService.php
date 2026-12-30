<?php

namespace App\Services;

use App\Models\PengaturanBiayaOtomatis;
use InvalidArgumentException;

class BiayaOtomatisService
{
    public const COA_BEBAN_LANGSUNG = '501';

    /**
     * Menghitung 3 komponen biaya otomatis berdasarkan pengaturan di database.
     *
     * @return array{Upah Pekerja: string, Uang Makan: string, Pembuangan Limbah: string}
     */
    public function hitung(float|int|string $nilaiJasa): array
    {
        $nilaiJasaSen = SaldoKasBankService::toCents($nilaiJasa);
        if ($nilaiJasaSen < 0) {
            throw new InvalidArgumentException('Nilai jasa tidak boleh negatif.');
        }

        $pengaturan = PengaturanBiayaOtomatis::query()
            ->get()
            ->keyBy('jenis_biaya');

        $upah = $pengaturan->get('Upah Pekerja');
        $makan = $pengaturan->get('Uang Makan');
        $limbah = $pengaturan->get('Pembuangan Limbah');

        $nilaiUpah = (string) ($upah?->nilai ?? '30.00');
        $nilaiMakan = (string) ($makan?->nilai ?? '50000.00');
        $nilaiLimbah = (string) ($limbah?->nilai ?? '150000.00');

        $nominalUpahSen = ($upah !== null && $upah->is_active === false)
            ? 0
            : (($upah !== null && $upah->jenis_perhitungan !== 'Persentase')
                ? SaldoKasBankService::toCents($nilaiUpah)
                : (int) round($nilaiJasaSen * (float) $nilaiUpah / 100));

        $nominalMakanSen = ($makan !== null && $makan->is_active === false)
            ? 0
            : SaldoKasBankService::toCents($nilaiMakan);

        $nominalLimbahSen = ($limbah !== null && $limbah->is_active === false)
            ? 0
            : SaldoKasBankService::toCents($nilaiLimbah);

        return [
            'Upah Pekerja' => self::fromCents($nominalUpahSen),
            'Uang Makan' => self::fromCents($nominalMakanSen),
            'Pembuangan Limbah' => self::fromCents($nominalLimbahSen),
        ];
    }

    /**
     * Menghitung 1 invoice biaya pekerjaan gabungan dari 3 komponen biaya otomatis ke COA 501 (Beban Langsung).
     *
     * @return array{coa_kode: string, komponen: array{Upah Pekerja: string, Uang Makan: string, Pembuangan Limbah: string}, total: string, total_sen: int}
     */
    public function hitungInvoice(float|int|string $nilaiJasa): array
    {
        $komponen = $this->hitung($nilaiJasa);
        $totalSen = 0;

        foreach ($komponen as $nominal) {
            $totalSen += SaldoKasBankService::toCents($nominal);
        }

        return [
            'coa_kode' => self::COA_BEBAN_LANGSUNG,
            'komponen' => $komponen,
            'total' => self::fromCents($totalSen),
            'total_sen' => $totalSen,
        ];
    }

    private static function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
