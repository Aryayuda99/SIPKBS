<?php

namespace App\Console\Commands;

use App\Models\Coa;
use App\Models\Pekerjaan;
use App\Models\Pelanggan;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Services\BiayaOtomatisService;
use App\Services\JurnalService;
use App\Services\SaldoKasBankService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ImportBukuKasCommand extends Command
{
    private const REQUIRED_HEADERS = [
        'tanggal',
        'tipe',
        'nama_pelanggan',
        'alamat',
        'nominal',
        'biaya_pembuangan',
        'uang_makan',
        'upah_pekerja',
        'akun_kas',
        'keterangan',
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipkbs:import-kas
                            {file=storage/app/buku_kas_bali_sunaran_2026.csv : Path file CSV buku kas}
                            {--fresh : Kosongkan data transaksi lama sebelum import}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengimpor data buku kas historis tahun 2026 dari file CSV ke database SIPKBS';

    public function __construct(
        private readonly JurnalService $jurnalService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $filePath = $this->resolveFilePath((string) $this->argument('file'));

        if (! is_file($filePath)) {
            $this->error("File CSV tidak ditemukan: {$filePath}");

            return self::FAILURE;
        }

        try {
            $rows = $this->parseCsv($filePath);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($rows === []) {
            $this->warn('File CSV tidak memiliki baris data untuk diimpor.');

            return self::SUCCESS;
        }

        $adminId = User::query()->where('username', 'admin')->value('id')
            ?? User::query()->orderBy('id')->value('id');
        $adminId = $adminId !== null ? (int) $adminId : null;

        try {
            $result = DB::transaction(function () use ($rows, $adminId): array {
                if ((bool) $this->option('fresh')) {
                    $this->clearTransactionData();
                }

                $coaMap = $this->loadActiveCoaMap();

                foreach (['101', '401', BiayaOtomatisService::COA_BEBAN_LANGSUNG] as $requiredCode) {
                    if (! isset($coaMap[$requiredCode])) {
                        throw new RuntimeException("COA {$requiredCode} tidak ditemukan atau tidak aktif.");
                    }
                }

                $coa501Id = $coaMap[BiayaOtomatisService::COA_BEBAN_LANGSUNG];
                $monthlySequences = [];
                $pelangganCache = [];
                $pekerjaanCount = 0;
                $pengeluaranCount = 0;

                foreach ($rows as $row) {
                    $lineNumber = $row['_line'];
                    $tanggal = $this->parseDate($row['tanggal'], $lineNumber);
                    $tipe = strtolower(trim($row['tipe']));
                    $namaPelanggan = trim($row['nama_pelanggan']);
                    $alamat = trim($row['alamat']);
                    $akunKas = trim($row['akun_kas']) !== '' ? trim($row['akun_kas']) : '101';
                    $keterangan = trim($row['keterangan']);

                    if (! in_array($akunKas, Coa::CASH_BANK_CODES, true) || ! isset($coaMap[$akunKas])) {
                        throw new RuntimeException("Baris {$lineNumber}: akun_kas '{$akunKas}' tidak valid atau tidak aktif.");
                    }

                    $nominalCents = $this->parseNonNegativeCents($row['nominal'], 'nominal', $lineNumber);
                    if ($nominalCents <= 0) {
                        throw new RuntimeException("Baris {$lineNumber}: nominal harus lebih besar dari 0.");
                    }

                    if ($tipe === 'pekerjaan') {
                        $this->importPekerjaan(
                            tanggal: $tanggal,
                            namaPelanggan: $namaPelanggan,
                            alamat: $alamat,
                            nominalCents: $nominalCents,
                            biayaPembuanganCents: $this->parseNonNegativeCents($row['biaya_pembuangan'], 'biaya_pembuangan', $lineNumber),
                            uangMakanCents: $this->parseNonNegativeCents($row['uang_makan'], 'uang_makan', $lineNumber),
                            upahPekerjaCents: $this->parseNonNegativeCents($row['upah_pekerja'], 'upah_pekerja', $lineNumber),
                            akunKas: $akunKas,
                            keterangan: $keterangan,
                            coa501Id: $coa501Id,
                            adminId: $adminId,
                            monthlySequences: $monthlySequences,
                            pelangganCache: $pelangganCache,
                            lineNumber: $lineNumber,
                        );
                        $pekerjaanCount++;
                    } elseif ($tipe === 'pengeluaran') {
                        $this->importPengeluaran(
                            tanggal: $tanggal,
                            nominalCents: $nominalCents,
                            akunKas: $akunKas,
                            keterangan: $keterangan,
                            coa501Id: $coa501Id,
                            adminId: $adminId,
                        );
                        $pengeluaranCount++;
                    } else {
                        throw new RuntimeException("Baris {$lineNumber}: tipe transaksi '{$row['tipe']}' tidak dikenali.");
                    }
                }

                $summary = $this->buildDatabaseSummary();
                if ($summary['selisih_sen'] !== 0) {
                    throw new RuntimeException(
                        'Validasi keseimbangan jurnal gagal! Selisih debit dan kredit: Rp'
                        .SaldoKasBankService::formatCents($summary['selisih_sen'])
                    );
                }

                return [
                    'pekerjaan_count' => $pekerjaanCount,
                    'pengeluaran_count' => $pengeluaranCount,
                    'summary' => $summary,
                ];
            });
        } catch (Throwable $exception) {
            $this->error('Import gagal dan seluruh perubahan telah di-rollback: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->renderSummary(
            filePath: $filePath,
            pekerjaanCount: $result['pekerjaan_count'],
            pengeluaranCount: $result['pengeluaran_count'],
            summary: $result['summary'],
        );

        return self::SUCCESS;
    }

    /**
     * @param  array<string, int>  $monthlySequences
     * @param  array<string, Pelanggan>  $pelangganCache
     */
    private function importPekerjaan(
        string $tanggal,
        string $namaPelanggan,
        string $alamat,
        int $nominalCents,
        int $biayaPembuanganCents,
        int $uangMakanCents,
        int $upahPekerjaCents,
        string $akunKas,
        string $keterangan,
        int $coa501Id,
        ?int $adminId,
        array &$monthlySequences,
        array &$pelangganCache,
        int $lineNumber,
    ): void {
        if ($namaPelanggan === '') {
            throw new RuntimeException("Baris {$lineNumber}: nama_pelanggan wajib diisi untuk tipe pekerjaan.");
        }

        $alamatValue = $alamat !== '' ? $alamat : '-';
        $pelangganKey = mb_strtolower($namaPelanggan);

        if (! isset($pelangganCache[$pelangganKey])) {
            $pelangganCache[$pelangganKey] = Pelanggan::query()->firstOrCreate(
                ['nama_pelanggan' => $namaPelanggan],
                [
                    'alamat' => $alamatValue,
                    'no_telp' => '-',
                ]
            );
        }

        $pelanggan = $pelangganCache[$pelangganKey];
        $kodePekerjaan = $this->nextKodePekerjaan($tanggal, $monthlySequences);
        $nominalFormatted = $this->fromCents($nominalCents);
        $keteranganValue = $keterangan !== '' ? $keterangan : null;

        $pekerjaan = Pekerjaan::query()->create([
            'kode_pekerjaan' => $kodePekerjaan,
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => $tanggal,
            'alamat_pekerjaan' => $alamatValue,
            'nilai_jasa' => $nominalFormatted,
            'status' => 'Selesai',
            'keterangan' => $keteranganValue,
        ]);

        $metodePembayaran = $akunKas === '102' ? 'Transfer' : 'Tunai';

        $pembayaran = $pekerjaan->pembayaran()->create([
            'tanggal_pembayaran' => $tanggal,
            'nominal_pembayaran' => $nominalFormatted,
            'metode_pembayaran' => $metodePembayaran,
            'kode_akun_penerimaan' => $akunKas,
            'bukti_pembayaran' => null,
            'keterangan' => $keteranganValue,
            'created_by' => $adminId,
        ]);

        $komponenBiaya = [
            'Upah Pekerja' => $upahPekerjaCents,
            'Uang Makan' => $uangMakanCents,
            'Pembuangan Limbah' => $biayaPembuanganCents,
        ];

        $firstBiayaId = null;
        foreach ($komponenBiaya as $jenisBiaya => $biayaCents) {
            $biaya = $pembayaran->biayaOtomatis()->create([
                'coa_beban_id' => $coa501Id,
                'jenis_biaya' => $jenisBiaya,
                'nominal_biaya' => $this->fromCents($biayaCents),
                'kode_akun_pengeluaran' => $akunKas,
                'tanggal_pembayaran' => $tanggal,
            ]);

            if ($firstBiayaId === null) {
                $firstBiayaId = (int) $biaya->id_biaya_otomatis;
            }
        }

        // Jurnal 1: Pendapatan Jasa (Debit Kas/Bank, Kredit 401)
        $this->jurnalService->createJournal(
            sumberTransaksi: 'Pembayaran',
            sumberTransaksiId: (int) $pembayaran->id_pembayaran,
            date: $tanggal,
            description: 'Pendapatan jasa pembayaran pekerjaan '.$kodePekerjaan,
            lines: [
                [
                    'coa' => $akunKas,
                    'debit' => $nominalFormatted,
                    'credit' => 0,
                    'keterangan' => 'Penerimaan pembayaran pekerjaan '.$kodePekerjaan,
                ],
                [
                    'coa' => '401',
                    'debit' => 0,
                    'credit' => $nominalFormatted,
                    'keterangan' => 'Pendapatan jasa kuras limbah '.$kodePekerjaan,
                ],
            ],
            jenisJurnal: 'Pendapatan',
            legacyForeignKeys: [
                'id_pembayaran' => (int) $pembayaran->id_pembayaran,
            ],
            createdBy: $adminId,
        );

        // Jurnal 2: 1 Jurnal Invoice Biaya Otomatis (Debit 501, Kredit Kas/Bank)
        $totalBiayaCents = $upahPekerjaCents + $uangMakanCents + $biayaPembuanganCents;
        if ($totalBiayaCents > 0) {
            $totalBiayaFormatted = $this->fromCents($totalBiayaCents);

            $this->jurnalService->createJournal(
                sumberTransaksi: 'Pembayaran',
                sumberTransaksiId: (int) $pembayaran->id_pembayaran,
                date: $tanggal,
                description: 'Invoice biaya otomatis pekerjaan '.$kodePekerjaan.' (Upah Pekerja, Uang Makan, Pembuangan Limbah)',
                lines: [
                    [
                        'coa_id' => $coa501Id,
                        'debit' => $totalBiayaFormatted,
                        'credit' => 0,
                        'keterangan' => 'Beban langsung (1 invoice biaya otomatis) '.$kodePekerjaan,
                    ],
                    [
                        'coa' => $akunKas,
                        'debit' => 0,
                        'credit' => $totalBiayaFormatted,
                        'keterangan' => 'Pembayaran invoice biaya otomatis '.$kodePekerjaan,
                    ],
                ],
                jenisJurnal: 'Biaya Otomatis',
                legacyForeignKeys: [
                    'id_biaya_otomatis' => $firstBiayaId,
                ],
                createdBy: $adminId,
            );
        }
    }

    private function importPengeluaran(
        string $tanggal,
        int $nominalCents,
        string $akunKas,
        string $keterangan,
        int $coa501Id,
        ?int $adminId,
    ): void {
        $nominalFormatted = $this->fromCents($nominalCents);
        $keteranganValue = $keterangan !== '' ? $keterangan : '-';

        $pengeluaran = Pengeluaran::query()->create([
            'kunci_permohonan' => (string) Str::uuid(),
            'tanggal_pengeluaran' => $tanggal,
            'coa_beban_id' => $coa501Id,
            'kode_coa_beban' => BiayaOtomatisService::COA_BEBAN_LANGSUNG,
            'nominal_pengeluaran' => $nominalFormatted,
            'kode_akun_sumber' => $akunKas,
            'keterangan' => $keteranganValue,
            'bukti_pengeluaran' => null,
            'created_by' => $adminId,
        ]);

        $this->jurnalService->createJournal(
            sumberTransaksi: 'Pengeluaran',
            sumberTransaksiId: (int) $pengeluaran->id_pengeluaran,
            date: $tanggal,
            description: $keteranganValue,
            lines: [
                [
                    'coa_id' => $coa501Id,
                    'debit' => $nominalFormatted,
                    'credit' => 0,
                    'keterangan' => $keteranganValue,
                ],
                [
                    'coa' => $akunKas,
                    'debit' => 0,
                    'credit' => $nominalFormatted,
                    'keterangan' => $keteranganValue,
                ],
            ],
            jenisJurnal: 'Utama',
            legacyForeignKeys: [
                'id_pengeluaran' => (int) $pengeluaran->id_pengeluaran,
            ],
            createdBy: $adminId,
        );
    }

    private function clearTransactionData(): void
    {
        $tables = [
            'jurnal_detail',
            'jurnal_umum',
            'biaya_otomatis_pembayaran',
            'pembayaran',
            'pekerjaan',
            'pengeluaran',
            'transaksi_pendanaan',
            'transfer_dana',
            'transaksi_transfer_kas_bank',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }
    }

    /**
     * @return array<string, int>
     */
    private function loadActiveCoaMap(): array
    {
        return Coa::query()
            ->where('is_active', true)
            ->pluck('id_coa', 'kode_coa')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @param  array<string, int>  $monthlySequences
     */
    private function nextKodePekerjaan(string $tanggal, array &$monthlySequences): string
    {
        $prefix = Pekerjaan::kodePekerjaanPrefix($tanggal);

        if (! isset($monthlySequences[$prefix])) {
            $existingCodes = Pekerjaan::query()
                ->where('kode_pekerjaan', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('kode_pekerjaan');

            $maxSequence = 0;
            $pattern = '/^'.preg_quote($prefix, '/').'(\d+)$/';

            foreach ($existingCodes as $code) {
                if (preg_match($pattern, (string) $code, $matches) === 1) {
                    $maxSequence = max($maxSequence, (int) $matches[1]);
                }
            }

            $monthlySequences[$prefix] = $maxSequence;
        }

        $monthlySequences[$prefix]++;

        return sprintf('%s%03d', $prefix, $monthlySequences[$prefix]);
    }

    /**
     * @return array<int, array{
     *     _line: int,
     *     tanggal: string,
     *     tipe: string,
     *     nama_pelanggan: string,
     *     alamat: string,
     *     nominal: string,
     *     biaya_pembuangan: string,
     *     uang_makan: string,
     *     upah_pekerja: string,
     *     akun_kas: string,
     *     keterangan: string
     * }>
     */
    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Gagal membuka file CSV: {$filePath}");
        }

        try {
            $rawHeader = fgetcsv($handle);
            if ($rawHeader === false || $rawHeader === [null]) {
                throw new RuntimeException('File CSV kosong atau tidak memiliki header.');
            }

            $rawHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeader[0]) ?? (string) $rawHeader[0];
            $headers = array_map(static fn ($col): string => trim((string) $col), $rawHeader);

            $missingHeaders = array_diff(self::REQUIRED_HEADERS, $headers);
            if ($missingHeaders !== []) {
                throw new RuntimeException(
                    'Header CSV tidak lengkap. Kolom yang hilang: '.implode(', ', $missingHeaders)
                );
            }

            $headerCount = count($headers);
            $rows = [];
            $lineNumber = 1;

            while (($rawRow = fgetcsv($handle)) !== false) {
                $lineNumber++;

                if ($rawRow === [null]) {
                    continue;
                }

                $nonEmpty = array_filter($rawRow, static fn ($value): bool => trim((string) $value) !== '');
                if ($nonEmpty === []) {
                    continue;
                }

                if (count($rawRow) !== $headerCount) {
                    throw new RuntimeException(
                        "Baris {$lineNumber}: jumlah kolom tidak sesuai header (ditemukan ".count($rawRow).", diharapkan {$headerCount})."
                    );
                }

                $mapped = [];
                foreach ($headers as $index => $columnName) {
                    $mapped[$columnName] = (string) ($rawRow[$index] ?? '');
                }
                $mapped['_line'] = $lineNumber;

                $rows[] = $mapped;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function parseDate(string $rawDate, int $lineNumber): string
    {
        $trimmed = trim($rawDate);
        if ($trimmed === '') {
            throw new RuntimeException("Baris {$lineNumber}: tanggal tidak boleh kosong.");
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);
            if ($parsed === false || $parsed->format('Y-m-d') !== $trimmed) {
                throw new RuntimeException("Baris {$lineNumber}: format tanggal '{$trimmed}' tidak valid (gunakan YYYY-MM-DD).");
            }

            return $parsed->toDateString();
        } catch (Throwable $exception) {
            throw new RuntimeException("Baris {$lineNumber}: format tanggal '{$trimmed}' tidak valid.", 0, $exception);
        }
    }

    private function parseNonNegativeCents(string $rawValue, string $column, int $lineNumber): int
    {
        $trimmed = trim($rawValue);
        if ($trimmed === '') {
            return 0;
        }

        if (! is_numeric($trimmed)) {
            throw new RuntimeException("Baris {$lineNumber}: kolom {$column} ('{$trimmed}') bukan angka yang valid.");
        }

        $cents = SaldoKasBankService::toCents($trimmed);
        if ($cents < 0) {
            throw new RuntimeException("Baris {$lineNumber}: kolom {$column} tidak boleh bernilai negatif.");
        }

        return $cents;
    }

    /**
     * @return array{
     *     pendapatan_401_sen: int,
     *     beban_langsung_501_sen: int,
     *     saldo_kas_101_sen: int,
     *     total_debit_sen: int,
     *     total_kredit_sen: int,
     *     selisih_sen: int,
     *     total_jurnal: int,
     *     total_jurnal_detail: int
     * }
     */
    private function buildDatabaseSummary(): array
    {
        $accountTotals = DB::table('jurnal_detail as jd')
            ->join('coa as c', 'c.id_coa', '=', 'jd.id_coa')
            ->whereIn('c.kode_coa', ['101', '401', '501'])
            ->select('c.kode_coa')
            ->selectRaw('COALESCE(SUM(jd.nominal_debit), 0) AS total_debit')
            ->selectRaw('COALESCE(SUM(jd.nominal_kredit), 0) AS total_kredit')
            ->groupBy('c.kode_coa')
            ->get()
            ->keyBy('kode_coa');

        $pendapatanDebit = SaldoKasBankService::toCents($accountTotals['401']->total_debit ?? 0);
        $pendapatanKredit = SaldoKasBankService::toCents($accountTotals['401']->total_kredit ?? 0);

        $bebanDebit = SaldoKasBankService::toCents($accountTotals['501']->total_debit ?? 0);
        $bebanKredit = SaldoKasBankService::toCents($accountTotals['501']->total_kredit ?? 0);

        $kasDebit = SaldoKasBankService::toCents($accountTotals['101']->total_debit ?? 0);
        $kasKredit = SaldoKasBankService::toCents($accountTotals['101']->total_kredit ?? 0);

        $journalTotals = DB::table('jurnal_detail')
            ->selectRaw('COALESCE(SUM(nominal_debit), 0) AS total_debit')
            ->selectRaw('COALESCE(SUM(nominal_kredit), 0) AS total_kredit')
            ->selectRaw('COUNT(*) AS total_detail')
            ->first();

        $totalDebitSen = SaldoKasBankService::toCents($journalTotals->total_debit ?? 0);
        $totalKreditSen = SaldoKasBankService::toCents($journalTotals->total_kredit ?? 0);

        return [
            'pendapatan_401_sen' => $pendapatanKredit - $pendapatanDebit,
            'beban_langsung_501_sen' => $bebanDebit - $bebanKredit,
            'saldo_kas_101_sen' => $kasDebit - $kasKredit,
            'total_debit_sen' => $totalDebitSen,
            'total_kredit_sen' => $totalKreditSen,
            'selisih_sen' => $totalDebitSen - $totalKreditSen,
            'total_jurnal' => DB::table('jurnal_umum')->count(),
            'total_jurnal_detail' => (int) ($journalTotals->total_detail ?? 0),
        ];
    }

    /**
     * @param  array{
     *     pendapatan_401_sen: int,
     *     beban_langsung_501_sen: int,
     *     saldo_kas_101_sen: int,
     *     total_debit_sen: int,
     *     total_kredit_sen: int,
     *     selisih_sen: int,
     *     total_jurnal: int,
     *     total_jurnal_detail: int
     * }  $summary
     */
    private function renderSummary(
        string $filePath,
        int $pekerjaanCount,
        int $pengeluaranCount,
        array $summary,
    ): void {
        $this->info('Import buku kas SIPKBS berhasil diselesaikan.');
        $this->line("File sumber: {$filePath}");
        $this->newLine();

        $this->table(
            ['Metrik', 'Nilai'],
            [
                ['Total Pekerjaan Diimpor', number_format($pekerjaanCount, 0, ',', '.')],
                ['Total Pengeluaran Diimpor', number_format($pengeluaranCount, 0, ',', '.')],
                ['Total Transaksi Diimpor', number_format($pekerjaanCount + $pengeluaranCount, 0, ',', '.')],
                ['Total Jurnal Umum (DB)', number_format($summary['total_jurnal'], 0, ',', '.')],
                ['Total Baris Jurnal Detail (DB)', number_format($summary['total_jurnal_detail'], 0, ',', '.')],
                ['Total Pendapatan (401)', 'Rp'.SaldoKasBankService::formatCents($summary['pendapatan_401_sen'])],
                ['Total Beban Langsung (501)', 'Rp'.SaldoKasBankService::formatCents($summary['beban_langsung_501_sen'])],
                ['Saldo Akhir Kas Tunai (101)', 'Rp'.SaldoKasBankService::formatCents($summary['saldo_kas_101_sen'])],
                ['Total Debit (jurnal_detail)', 'Rp'.SaldoKasBankService::formatCents($summary['total_debit_sen'])],
                ['Total Kredit (jurnal_detail)', 'Rp'.SaldoKasBankService::formatCents($summary['total_kredit_sen'])],
                [
                    'Status Keseimbangan Jurnal',
                    $summary['selisih_sen'] === 0
                        ? 'SEIMBANG (Selisih Rp0)'
                        : 'TIDAK SEIMBANG (Selisih Rp'.SaldoKasBankService::formatCents($summary['selisih_sen']).')',
                ],
            ]
        );
    }

    private function resolveFilePath(string $inputPath): string
    {
        if (is_file($inputPath)) {
            return realpath($inputPath) ?: $inputPath;
        }

        $baseResolved = base_path($inputPath);

        return is_file($baseResolved) ? (realpath($baseResolved) ?: $baseResolved) : $baseResolved;
    }

    private function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
