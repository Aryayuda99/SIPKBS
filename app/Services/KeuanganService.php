<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\Pekerjaan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KeuanganService
{
    private const KAS_BANK = ['101', '102'];

    private const AKUN_PENDAPATAN = ['401'];

    private const AKUN_BEBAN_LANGSUNG = ['501'];

    private const AKUN_BEBAN_OPERASIONAL = ['502'];

    private const AKUN_BEBAN = ['501', '502'];

    private const AKUN_LIABILITAS = ['201'];

    private const AKUN_EKUITAS = ['301'];

    /**
     * Mengambil laporan laba rugi berdasarkan periode.
     *
     * Pendapatan Jasa (401) - Beban Langsung (501) = Laba Kotor
     * Laba Kotor - Beban Operasional (502) = Laba Bersih
     * Modal (301), Pinjaman (201), Pokok Pinjaman, dan Transfer Dana tidak masuk Laba Rugi.
     */
    public function getLabaRugi(string $tanggalAwal, string $tanggalAkhir): array
    {
        $akun = $this->getSaldoAkunPadaPeriode($tanggalAwal, $tanggalAkhir);

        $pendapatan = [];
        $bebanLangsung = [];
        $bebanOperasional = [];

        foreach ($akun as $item) {
            $kode = (string) $item->kode_coa;
            $namaTampil = Coa::displayNameFor($kode, (string) $item->nama_akun);

            if ($item->kategori === 'Pendapatan' && in_array($kode, self::AKUN_PENDAPATAN, true)) {
                $pendapatan[] = [
                    'kode_coa' => $kode,
                    'nama_akun' => $namaTampil,
                    'nominal' => (float) $item->kredit - (float) $item->debit,
                ];
            } elseif ($item->kategori === 'Beban' && in_array($kode, self::AKUN_BEBAN_LANGSUNG, true)) {
                $bebanLangsung[] = [
                    'kode_coa' => $kode,
                    'nama_akun' => $namaTampil,
                    'nominal' => (float) $item->debit - (float) $item->kredit,
                ];
            } elseif ($item->kategori === 'Beban' && in_array($kode, self::AKUN_BEBAN_OPERASIONAL, true)) {
                $bebanOperasional[] = [
                    'kode_coa' => $kode,
                    'nama_akun' => $namaTampil,
                    'nominal' => (float) $item->debit - (float) $item->kredit,
                ];
            }
        }

        $totalPendapatan = array_sum(array_column($pendapatan, 'nominal'));
        $totalBebanLangsung = array_sum(array_column($bebanLangsung, 'nominal'));
        $labaKotor = $totalPendapatan - $totalBebanLangsung;
        $totalBebanOperasional = array_sum(array_column($bebanOperasional, 'nominal'));
        $totalBeban = $totalBebanLangsung + $totalBebanOperasional;
        $labaBersih = $labaKotor - $totalBebanOperasional;

        return [
            'pendapatan' => $pendapatan,
            'beban_langsung' => $bebanLangsung,
            'beban_operasional' => $bebanOperasional,
            'beban' => array_merge($bebanLangsung, $bebanOperasional),
            'total_pendapatan' => $totalPendapatan,
            'total_beban_langsung' => $totalBebanLangsung,
            'laba_kotor' => $labaKotor,
            'total_beban_operasional' => $totalBebanOperasional,
            'total_beban' => $totalBeban,
            'laba_bersih' => $labaBersih,
        ];
    }

    /**
     * Mengambil laporan neraca / posisi keuangan berdasarkan tanggal akhir.
     *
     * Aset (101 + 102) = Liabilitas (201) + Ekuitas (301 + Laba Periode Berjalan).
     */
    public function getNeraca(string $tanggalAkhir): array
    {
        $akun = $this->getSaldoAkunSampaiTanggal($tanggalAkhir);

        $aset = [];
        $liabilitas = [];
        $ekuitas = [];

        foreach ($akun as $item) {
            $kode = (string) $item->kode_coa;
            $nominal = $this->hitungSaldoNormal(
                (string) $item->posisi_normal,
                $item->debit,
                $item->kredit
            );

            $baris = [
                'kode_coa' => $kode,
                'nama_akun' => Coa::displayNameFor($kode, (string) $item->nama_akun),
                'nominal' => $nominal,
            ];

            if ($item->kategori === 'Aset' && in_array($kode, self::KAS_BANK, true)) {
                $aset[] = $baris;
            } elseif ($item->kategori === 'Liabilitas' && in_array($kode, self::AKUN_LIABILITAS, true)) {
                $liabilitas[] = $baris;
            } elseif ($item->kategori === 'Ekuitas' && in_array($kode, self::AKUN_EKUITAS, true)) {
                $ekuitas[] = $baris;
            }
        }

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
     * Mengambil laporan rekap Kas Tunai (101) dan Bank Operasional (102).
     */
    public function getRekapKasBank(string $tanggalAwal, string $tanggalAkhir): array
    {
        $hasil = [];

        foreach (self::KAS_BANK as $kode) {
            $akun = DB::table('coa')
                ->where('kode_coa', $kode)
                ->first();

            if (! $akun) {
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
                ->whereDate('ju.tanggal_jurnal', '>=', $tanggalAwal)
                ->whereDate('ju.tanggal_jurnal', '<=', $tanggalAkhir)
                ->selectRaw('
                    COALESCE(SUM(jd.nominal_debit), 0) as total_debit,
                    COALESCE(SUM(jd.nominal_kredit), 0) as total_kredit
                ')
                ->first();

            $saldoAwalNominal = (float) $saldoAwal->total_debit - (float) $saldoAwal->total_kredit;
            $masuk = (float) $mutasi->total_debit;
            $keluar = (float) $mutasi->total_kredit;
            $saldoAkhirNominal = $saldoAwalNominal + $masuk - $keluar;

            $hasil[] = [
                'kode_coa' => $kode,
                'nama_akun' => Coa::displayNameFor($kode, (string) $akun->nama_akun),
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
     * Saldo akhir identik dengan saldo aktual Kas Tunai (101) + Bank (102).
     */
    public function getArusKas(string $tanggalAwal, string $tanggalAkhir): array
    {
        $rekap = $this->getRekapKasBank($tanggalAwal, $tanggalAkhir);
        $jurnal = DB::table('jurnal_umum as ju')
            ->join('jurnal_detail as jd', 'jd.id_jurnal', '=', 'ju.id_jurnal')
            ->join('coa as c', 'c.id_coa', '=', 'jd.id_coa')
            ->whereDate('ju.tanggal_jurnal', '>=', $tanggalAwal)
            ->whereDate('ju.tanggal_jurnal', '<=', $tanggalAkhir)
            ->select('ju.id_jurnal', 'ju.sumber_transaksi', 'c.kode_coa', 'c.kategori', 'jd.nominal_debit', 'jd.nominal_kredit')
            ->orderBy('ju.id_jurnal')
            ->get()
            ->groupBy('id_jurnal');

        $rincianMasuk = [
            'pendapatan_jasa' => 0.0,
            'tambahan_modal' => 0.0,
            'penerimaan_pinjaman' => 0.0,
        ];

        $rincianKeluar = [
            'beban_langsung' => 0.0,
            'beban_operasional' => 0.0,
            'biaya_operasional' => 0.0,
            'pembayaran_pokok_pinjaman' => 0.0,
        ];

        $transferInternal = 0.0;

        foreach ($jurnal as $barisJurnal) {
            $adaPergerakanKasBank = $barisJurnal->contains(
                fn ($baris) => in_array((string) $baris->kode_coa, self::KAS_BANK, true)
            );

            if (! $adaPergerakanKasBank) {
                continue;
            }

            $semuaKasBank = $barisJurnal->every(
                fn ($baris) => in_array((string) $baris->kode_coa, self::KAS_BANK, true)
            );

            if ($semuaKasBank) {
                $transferInternal += (float) $barisJurnal->sum('nominal_debit');
                continue;
            }

            foreach ($barisJurnal as $baris) {
                $kode = (string) $baris->kode_coa;
                if (in_array($kode, self::KAS_BANK, true)) {
                    continue;
                }

                $debit = (float) $baris->nominal_debit;
                $kredit = (float) $baris->nominal_kredit;

                if ($kredit > 0) {
                    if ($kode === '401') {
                        $rincianMasuk['pendapatan_jasa'] += $kredit;
                    } elseif ($kode === '301') {
                        $rincianMasuk['tambahan_modal'] += $kredit;
                    } elseif ($kode === '201') {
                        $rincianMasuk['penerimaan_pinjaman'] += $kredit;
                    }
                }

                if ($debit > 0) {
                    if ($kode === '201') {
                        $rincianKeluar['pembayaran_pokok_pinjaman'] += $debit;
                    } elseif ($kode === '501') {
                        $rincianKeluar['beban_langsung'] += $debit;
                    } elseif ($kode === '502') {
                        $rincianKeluar['beban_operasional'] += $debit;
                    }
                }
            }
        }

        $rincianKeluar['biaya_operasional'] = $rincianKeluar['beban_langsung'] + $rincianKeluar['beban_operasional'];

        $uangMasuk = array_sum($rincianMasuk);
        $uangKeluar = $rincianKeluar['beban_langsung']
            + $rincianKeluar['beban_operasional']
            + $rincianKeluar['pembayaran_pokok_pinjaman'];

        return [
            'saldo_awal' => $rekap['total_saldo_awal'],
            'uang_masuk' => $uangMasuk,
            'uang_keluar' => $uangKeluar,
            'arus_kas_bersih' => $uangMasuk - $uangKeluar,
            'saldo_akhir' => $rekap['total_saldo_akhir'],
            'transfer_internal' => $transferInternal,
            'rincian_masuk' => $rincianMasuk,
            'rincian_keluar' => $rincianKeluar,
            'kas_bank' => $rekap['akun'],
        ];
    }

    /**
     * Mengambil laporan profitabilitas pekerjaan untuk setiap pekerjaan berstatus Selesai.
     *
     * Nilai Jasa - Total 3 Komponen Biaya Otomatis = Margin / Sisa Bersih Pekerjaan.
     */
    public function getProfitabilitasPekerjaan(string $tanggalAwal, string $tanggalAkhir): array
    {
        $jobs = Pekerjaan::query()
            ->with(['pelanggan', 'pembayaran.biayaOtomatis'])
            ->where('status', 'Selesai')
            ->whereHas('pembayaran')
            ->whereDate('tanggal_pekerjaan', '>=', $tanggalAwal)
            ->whereDate('tanggal_pekerjaan', '<=', $tanggalAkhir)
            ->orderBy('tanggal_pekerjaan')
            ->orderBy('id_pekerjaan')
            ->get();

        $items = $jobs->map(function (Pekerjaan $job): array {
            $costs = $job->pembayaran?->biayaOtomatis->keyBy('jenis_biaya') ?? collect();
            $upah = (float) ($costs->get('Upah Pekerja')?->nominal_biaya ?? 0);
            $makan = (float) ($costs->get('Uang Makan')?->nominal_biaya ?? 0);
            $limbah = (float) ($costs->get('Pembuangan Limbah')?->nominal_biaya ?? 0);
            $totalBiaya = $upah + $makan + $limbah;
            $nilaiJasa = (float) $job->nilai_jasa;

            return [
                'pekerjaan' => $job,
                'kode_pekerjaan' => $job->kode_pekerjaan,
                'tanggal_pekerjaan' => $job->tanggal_pekerjaan,
                'nama_pelanggan' => $job->pelanggan?->nama_pelanggan ?? '-',
                'alamat_pekerjaan' => $job->alamat_pekerjaan,
                'nilai_jasa' => $nilaiJasa,
                'upah_pekerja' => $upah,
                'uang_makan' => $makan,
                'pembuangan_limbah' => $limbah,
                'total_biaya' => $totalBiaya,
                'margin_bersih' => $nilaiJasa - $totalBiaya,
            ];
        })->values();

        return [
            'items' => $items,
            'total_nilai_jasa' => (float) $items->sum('nilai_jasa'),
            'total_upah_pekerja' => (float) $items->sum('upah_pekerja'),
            'total_uang_makan' => (float) $items->sum('uang_makan'),
            'total_pembuangan_limbah' => (float) $items->sum('pembuangan_limbah'),
            'total_biaya' => (float) $items->sum('total_biaya'),
            'total_margin_bersih' => (float) $items->sum('margin_bersih'),
        ];
    }

    private function getSaldoAkunPadaPeriode(string $tanggalAwal, string $tanggalAkhir): Collection
    {
        return DB::table('coa as c')
            ->leftJoin('jurnal_detail as jd', 'jd.id_coa', '=', 'c.id_coa')
            ->leftJoin('jurnal_umum as ju', function ($join) use ($tanggalAwal, $tanggalAkhir): void {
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

    private function getSaldoAkunSampaiTanggal(string $tanggalAkhir): Collection
    {
        return DB::table('coa as c')
            ->leftJoin('jurnal_detail as jd', 'jd.id_coa', '=', 'c.id_coa')
            ->leftJoin('jurnal_umum as ju', function ($join) use ($tanggalAkhir): void {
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

    private function getLabaRugiKumulatif(string $tanggalAkhir): float
    {
        $akun = $this->getSaldoAkunSampaiTanggal($tanggalAkhir);

        $pendapatan = 0.0;
        $beban = 0.0;

        foreach ($akun as $item) {
            $kode = (string) $item->kode_coa;
            if ($item->kategori === 'Pendapatan' && in_array($kode, self::AKUN_PENDAPATAN, true)) {
                $pendapatan += (float) $item->kredit - (float) $item->debit;
            } elseif ($item->kategori === 'Beban' && in_array($kode, self::AKUN_BEBAN, true)) {
                $beban += (float) $item->debit - (float) $item->kredit;
            }
        }

        return $pendapatan - $beban;
    }
}
