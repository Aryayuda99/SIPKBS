<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class KeuanganService
{
    /**
     * Kode akun yang digunakan dalam laporan.
     */
    private const KAS_BANK = ['101', '102'];

    private const AKUN_PENDAPATAN = ['401'];

    private const AKUN_BEBAN = [
        '501', '502', '503', '504', '505', '506', '507',
    ];

    private const AKUN_LIABILITAS = ['201'];

    private const AKUN_EKUITAS = ['301'];

    /**
     * Mengambil laporan laba rugi berdasarkan periode.
     */
    public function getLabaRugi(string $tanggalAwal, string $tanggalAkhir): array
    {
        $akun = $this->getSaldoAkunPadaPeriode($tanggalAwal, $tanggalAkhir);

        $pendapatan = [];
        $beban = [];

        foreach ($akun as $item) {
            if ($item->kategori === 'Pendapatan' && in_array($item->kode_coa, self::AKUN_PENDAPATAN, true)) {
                $nominal = (float) $item->kredit - (float) $item->debit;

                $pendapatan[] = [
                    'kode_coa' => $item->kode_coa,
                    'nama_akun' => $item->nama_akun,
                    'nominal' => $nominal,
                ];
            }

            if ($item->kategori === 'Beban' && in_array($item->kode_coa, self::AKUN_BEBAN, true)) {
                $nominal = (float) $item->debit - (float) $item->kredit;

                $beban[] = [
                    'kode_coa' => $item->kode_coa,
                    'nama_akun' => $item->nama_akun,
                    'nominal' => $nominal,
                ];
            }
        }

        $totalPendapatan = array_sum(array_column($pendapatan, 'nominal'));
        $totalBeban = array_sum(array_column($beban, 'nominal'));

        return [
            'pendapatan' => $pendapatan,
            'beban' => $beban,
            'total_pendapatan' => $totalPendapatan,
            'total_beban' => $totalBeban,
            'laba_bersih' => $totalPendapatan - $totalBeban,
        ];
    }

    /**
     * Mengambil laporan neraca berdasarkan tanggal akhir.
     *
     * Neraca menggunakan seluruh jurnal sampai tanggal akhir,
     * bukan hanya jurnal dalam rentang tanggal laporan.
     */
    public function getNeraca(string $tanggalAkhir): array
    {
        $akun = $this->getSaldoAkunSampaiTanggal($tanggalAkhir);

        $aset = [];
        $liabilitas = [];
        $ekuitas = [];

        foreach ($akun as $item) {
            $nominal = $this->hitungSaldoNormal(
                $item->posisi_normal,
                $item->debit,
                $item->kredit
            );

            $baris = [
                'kode_coa' => $item->kode_coa,
                'nama_akun' => $item->nama_akun,
                'nominal' => $nominal,
            ];

            if ($item->kategori === 'Aset' && in_array($item->kode_coa, self::KAS_BANK, true)) {
                $aset[] = $baris;
            } elseif ($item->kategori === 'Liabilitas' && in_array($item->kode_coa, self::AKUN_LIABILITAS, true)) {
                $liabilitas[] = $baris;
            } elseif ($item->kategori === 'Ekuitas' && in_array($item->kode_coa, self::AKUN_EKUITAS, true)) {
                $ekuitas[] = $baris;
            }
        }

        /*
         * Laba/rugi berjalan dihitung secara kumulatif
         * sejak awal pencatatan sampai tanggal akhir neraca.
         */
        $labaRugiBerjalan = $this->getLabaRugiKumulatif($tanggalAkhir);

        $totalAset = array_sum(array_column($aset, 'nominal'));
        $totalLiabilitas = array_sum(array_column($liabilitas, 'nominal'));
        $totalEkuitasAkun = array_sum(array_column($ekuitas, 'nominal'));

        $totalEkuitas = $totalEkuitasAkun + $labaRugiBerjalan;
        $totalLiabilitasEkuitas = $totalLiabilitas + $totalEkuitas;

        return [
            'aset' => $aset,
            'liabilitas' => $liabilitas,
            'ekuitas' => $ekuitas,
            'laba_rugi_berjalan' => $labaRugiBerjalan,
            'total_aset' => $totalAset,
            'total_liabilitas' => $totalLiabilitas,
            'total_ekuitas' => $totalEkuitas,
            'total_liabilitas_ekuitas' => $totalLiabilitasEkuitas,
            'selisih' => $totalAset - $totalLiabilitasEkuitas,
            'seimbang' => abs($totalAset - $totalLiabilitasEkuitas) < 0.01,
        ];
    }

    /**
     * Mengambil laporan rekap Kas Tunai dan Bank Operasional.
     */
    public function getRekapKasBank(string $tanggalAwal, string $tanggalAkhir): array
    {
        $hasil = [];

        foreach (self::KAS_BANK as $kode) {
            $akun = DB::table('coa')
                ->where('kode_coa', $kode)
                ->first();

            if (!$akun) {
                continue;
            }

            $saldoAwal = DB::table('jurnal_detail as jd')
                ->join('jurnal_umum as ju', 'ju.id_jurnal', '=', 'jd.id_jurnal')
                ->where('jd.id_coa', $akun->id_coa)
                ->whereDate('ju.tanggal_jurnal', '<', $tanggalAwal)
                ->selectRaw('
                    COALESCE(SUM(jd.nominal_debit), 0) as total_debit,
                    COALESCE(SUM(jd.nominal_kredit), 0) as total_kredit
                ')
                ->first();

            $mutasi = DB::table('jurnal_detail as jd')
                ->join('jurnal_umum as ju', 'ju.id_jurnal', '=', 'jd.id_jurnal')
                ->where('jd.id_coa', $akun->id_coa)
                ->whereBetween('ju.tanggal_jurnal', [$tanggalAwal, $tanggalAkhir])
                ->selectRaw('
                    COALESCE(SUM(jd.nominal_debit), 0) as total_debit,
                    COALESCE(SUM(jd.nominal_kredit), 0) as total_kredit
                ')
                ->first();

            $saldoAwalNominal = (float) $saldoAwal->total_debit
                - (float) $saldoAwal->total_kredit;

            $masuk = (float) $mutasi->total_debit;
            $keluar = (float) $mutasi->total_kredit;
            $saldoAkhirNominal = $saldoAwalNominal + $masuk - $keluar;

            $hasil[] = [
                'kode_coa' => $kode,
                'nama_akun' => $akun->nama_akun,
                'saldo_awal' => $saldoAwalNominal,
                'total_debit' => $masuk,
                'total_kredit' => $keluar,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'saldo_akhir' => $saldoAkhirNominal,
            ];
        }

        return [
            'akun' => $hasil,
            'total_saldo_awal' => array_sum(array_column($hasil, 'saldo_awal')),
            'total_debit' => array_sum(array_column($hasil, 'total_debit')),
            'total_kredit' => array_sum(array_column($hasil, 'total_kredit')),
            'total_saldo_akhir' => array_sum(array_column($hasil, 'saldo_akhir')),
        ];
    }

    /**
     * Mengambil laporan arus kas dari mutasi akun 101 dan 102.
     *
     * Penerimaan modal dan pinjaman tidak digolongkan sebagai pendapatan.
     * Pembayaran pokok pinjaman tidak digolongkan sebagai beban.
     */
    public function getArusKas(string $tanggalAwal, string $tanggalAkhir): array
    {
        $rekap = $this->getRekapKasBank($tanggalAwal, $tanggalAkhir);
        $jurnal = DB::table('jurnal_umum as ju')
            ->join('jurnal_detail as jd', 'jd.id_jurnal', '=', 'ju.id_jurnal')
            ->join('coa as c', 'c.id_coa', '=', 'jd.id_coa')
            ->whereDate('ju.tanggal_jurnal', '>=', $tanggalAwal)
            ->whereDate('ju.tanggal_jurnal', '<=', $tanggalAkhir)
            ->select('ju.id_jurnal', 'c.kode_coa', 'c.kategori', 'jd.nominal_debit', 'jd.nominal_kredit')
            ->orderBy('ju.id_jurnal')
            ->get()
            ->groupBy('id_jurnal');

        $rincianMasuk = ['pendapatan_jasa' => 0, 'tambahan_modal' => 0, 'penerimaan_pinjaman' => 0];
        $rincianKeluar = ['biaya_operasional' => 0, 'pembayaran_pokok_pinjaman' => 0];

        foreach ($jurnal as $barisJurnal) {
            $adaPergerakanKasBank = $barisJurnal->contains(
                fn ($baris) => in_array($baris->kode_coa, self::KAS_BANK, true)
            );

            // Transfer antar akun 101/102 hanya memindahkan saldo internal.
            // Jurnal tanpa Kas/Bank juga bukan arus kas perusahaan.
            if (!$adaPergerakanKasBank) {
                continue;
            }

            foreach ($barisJurnal as $baris) {
                if (in_array($baris->kode_coa, self::KAS_BANK, true)) {
                    continue;
                }

                $debit = (float) $baris->nominal_debit;
                $kredit = (float) $baris->nominal_kredit;

                if ($kredit > 0) {
                    if ($baris->kode_coa === '401') {
                        $rincianMasuk['pendapatan_jasa'] += $kredit;
                    } elseif ($baris->kode_coa === '301') {
                        $rincianMasuk['tambahan_modal'] += $kredit;
                    } elseif ($baris->kode_coa === '201') {
                        $rincianMasuk['penerimaan_pinjaman'] += $kredit;
                    }
                }

                if ($debit > 0) {
                    if ($baris->kode_coa === '201') {
                        $rincianKeluar['pembayaran_pokok_pinjaman'] += $debit;
                    } elseif ($baris->kategori === 'Beban') {
                        $rincianKeluar['biaya_operasional'] += $debit;
                    }
                }
            }
        }

        $uangMasuk = array_sum($rincianMasuk);
        $uangKeluar = array_sum($rincianKeluar);

        return [
            'saldo_awal' => $rekap['total_saldo_awal'],
            'uang_masuk' => $uangMasuk,
            'uang_keluar' => $uangKeluar,
            'arus_kas_bersih' => $uangMasuk - $uangKeluar,
            'saldo_akhir' => $rekap['total_saldo_akhir'],
            'rincian_masuk' => $rincianMasuk,
            'rincian_keluar' => $rincianKeluar,
            'kas_bank' => $rekap['akun'],
        ];
    }

    /**
     * Mengambil total debit dan kredit akun dalam periode.
     */
    private function getSaldoAkunPadaPeriode(
        string $tanggalAwal,
        string $tanggalAkhir
    ) {
        return DB::table('coa as c')
            ->leftJoin('jurnal_detail as jd', 'jd.id_coa', '=', 'c.id_coa')
            ->leftJoin('jurnal_umum as ju', function ($join) use ($tanggalAwal, $tanggalAkhir) {
                $join->on('ju.id_jurnal', '=', 'jd.id_jurnal')
                    ->whereDate('ju.tanggal_jurnal', '>=', $tanggalAwal)
                    ->whereDate('ju.tanggal_jurnal', '<=', $tanggalAkhir);
            })
            ->select(
                'c.kode_coa',
                'c.nama_akun',
                'c.kategori',
                'c.posisi_normal'
            )
            ->selectRaw('COALESCE(SUM(CASE WHEN ju.id_jurnal IS NOT NULL THEN jd.nominal_debit ELSE 0 END), 0) as debit')
            ->selectRaw('COALESCE(SUM(CASE WHEN ju.id_jurnal IS NOT NULL THEN jd.nominal_kredit ELSE 0 END), 0) as kredit')
            ->groupBy(
                'c.id_coa',
                'c.kode_coa',
                'c.nama_akun',
                'c.kategori',
                'c.posisi_normal'
            )
            ->orderBy('c.kode_coa')
            ->get();
    }

    /**
     * Mengambil saldo seluruh akun secara kumulatif sampai tanggal tertentu.
     */
    private function getSaldoAkunSampaiTanggal(string $tanggalAkhir)
    {
        return DB::table('coa as c')
            ->leftJoin('jurnal_detail as jd', 'jd.id_coa', '=', 'c.id_coa')
            ->leftJoin('jurnal_umum as ju', function ($join) use ($tanggalAkhir) {
                $join->on('ju.id_jurnal', '=', 'jd.id_jurnal')
                    ->whereDate('ju.tanggal_jurnal', '<=', $tanggalAkhir);
            })
            ->select(
                'c.kode_coa',
                'c.nama_akun',
                'c.kategori',
                'c.posisi_normal'
            )
            ->selectRaw('COALESCE(SUM(CASE WHEN ju.id_jurnal IS NOT NULL THEN jd.nominal_debit ELSE 0 END), 0) as debit')
            ->selectRaw('COALESCE(SUM(CASE WHEN ju.id_jurnal IS NOT NULL THEN jd.nominal_kredit ELSE 0 END), 0) as kredit')
            ->groupBy(
                'c.id_coa',
                'c.kode_coa',
                'c.nama_akun',
                'c.kategori',
                'c.posisi_normal'
            )
            ->orderBy('c.kode_coa')
            ->get();
    }

    /**
     * Menghitung saldo normal akun.
     */
    private function hitungSaldoNormal(
        string $posisiNormal,
        float|string $debit,
        float|string $kredit
    ): float {
        if ($posisiNormal === 'Kredit') {
            return (float) $kredit - (float) $debit;
        }

        return (float) $debit - (float) $kredit;
    }

    /**
     * Menghitung laba/rugi kumulatif sampai tanggal akhir.
     */
    private function getLabaRugiKumulatif(string $tanggalAkhir): float
    {
        $akun = $this->getSaldoAkunSampaiTanggal($tanggalAkhir);

        $pendapatan = 0;
        $beban = 0;

        foreach ($akun as $item) {
            if ($item->kategori === 'Pendapatan' && in_array($item->kode_coa, self::AKUN_PENDAPATAN, true)) {
                $pendapatan += (float) $item->kredit - (float) $item->debit;
            } elseif ($item->kategori === 'Beban' && in_array($item->kode_coa, self::AKUN_BEBAN, true)) {
                $beban += (float) $item->debit - (float) $item->kredit;
            }
        }

        return $pendapatan - $beban;
    }
}
