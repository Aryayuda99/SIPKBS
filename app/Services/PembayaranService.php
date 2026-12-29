<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\Pekerjaan;
use App\Models\Pembayaran;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PembayaranService
{
    private const ALLOWED_SOURCE_ACCOUNTS = ['101', '102'];

    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService,
        private readonly BiayaOtomatisService $biayaOtomatisService
    ) {}

    public function store(array $data, UploadedFile $proof): Pembayaran
    {
        $path = null;

        try {
            $path = $proof->storeAs(
                'pembayaran/'.now()->format('Y/m'),
                Str::uuid().'.'.$proof->extension(),
                'public',
            );

            if (! $path) {
                throw new RuntimeException('Bukti pembayaran gagal disimpan.');
            }

            return DB::transaction(function () use ($data, $path): Pembayaran {
                /*
                 * 1. Kunci pekerjaan dan pastikan berstatus Dipesan serta belum memiliki pembayaran.
                 */
                $work = Pekerjaan::query()
                    ->whereKey($data['pekerjaan_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    strtolower((string) $work->status) !== 'dipesan'
                    || $work->pembayaran()->exists()
                ) {
                    throw ValidationException::withMessages([
                        'pekerjaan_id' => 'Pekerjaan ini sudah selesai atau sudah memiliki pembayaran.',
                    ]);
                }

                /*
                 * 2. Pastikan pembayaran dilakukan penuh sesuai nilai jasa pekerjaan.
                 */
                $paymentCents = SaldoKasBankService::toCents($data['nominal_pembayaran']);
                $serviceValueCents = SaldoKasBankService::toCents($work->nilai_jasa);

                if ($paymentCents !== $serviceValueCents) {
                    throw ValidationException::withMessages([
                        'nominal_pembayaran' => 'Nominal pembayaran harus dibayar penuh sesuai nilai jasa (Rp'.SaldoKasBankService::formatCents($serviceValueCents).').',
                    ]);
                }

                /*
                 * 3. Validasi akun penerimaan pendapatan dan satu akun sumber pembayaran biaya otomatis.
                 */
                $sourceAccount = (string) $data['kode_akun_penerimaan'];
                $costAccount = (string) ($data['kode_akun_biaya'] ?? $sourceAccount);

                $this->assertActiveCashBankAccount($sourceAccount, 'kode_akun_penerimaan');
                $this->assertActiveCashBankAccount($costAccount, 'kode_akun_biaya');

                $coaBebanLangsung = Coa::query()
                    ->where('kode_coa', BiayaOtomatisService::COA_BEBAN_LANGSUNG)
                    ->where('is_active', true)
                    ->first();

                if (! $coaBebanLangsung) {
                    throw new RuntimeException('COA 501 (Beban Langsung) tidak ditemukan atau tidak aktif.');
                }

                /*
                 * 4. Hitung 3 komponen biaya otomatis dan gabungkan menjadi 1 invoice biaya pekerjaan (COA 501).
                 */
                $invoice = $this->biayaOtomatisService->hitungInvoice($work->nilai_jasa);
                $totalCostCents = $invoice['total_sen'];

                /*
                 * 5. Kunci saldo kas/bank dan periksa kecukupan saldo sumber biaya otomatis.
                 */
                $accountCodes = array_values(array_unique([$sourceAccount, $costAccount]));
                $balances = $this->saldoKasBankService->lockBalances($accountCodes);

                if ($totalCostCents > 0) {
                    $this->saldoKasBankService->assertSufficient(
                        $balances,
                        $costAccount,
                        $totalCostCents,
                        $costAccount === $sourceAccount ? $paymentCents : 0,
                        'kode_akun_biaya'
                    );
                }

                /*
                 * 6. Simpan data pembayaran.
                 */
                $payment = $work->pembayaran()->create([
                    'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                    'nominal_pembayaran' => $work->nilai_jasa,
                    'metode_pembayaran' => $sourceAccount === '101' ? 'Tunai' : 'Transfer',
                    'kode_akun_penerimaan' => $sourceAccount,
                    'bukti_pembayaran' => $path,
                    'keterangan' => $data['keterangan'] ?? null,
                ]);

                /*
                 * 7. Simpan 3 komponen biaya otomatis (semuanya mengacu ke COA 501 dan 1 akun sumber).
                 */
                $firstBiayaId = null;
                foreach ($invoice['komponen'] as $jenisBiaya => $nominalBiaya) {
                    $biaya = $payment->biayaOtomatis()->create([
                        'coa_beban_id' => $coaBebanLangsung->id_coa,
                        'jenis_biaya' => $jenisBiaya,
                        'nominal_biaya' => $nominalBiaya,
                        'kode_akun_pengeluaran' => $costAccount,
                    ]);

                    if ($firstBiayaId === null) {
                        $firstBiayaId = $biaya->id_biaya_otomatis;
                    }
                }

                /*
                 * 8. Jurnal 1 — Jurnal Pendapatan (Debit 101/102, Kredit 401).
                 */
                $this->jurnalService->createJournal(
                    sumberTransaksi: 'Pembayaran',
                    sumberTransaksiId: $payment->id_pembayaran,
                    date: $data['tanggal_pembayaran'],
                    description: 'Pendapatan jasa pembayaran pekerjaan '.$work->kode_pekerjaan,
                    lines: [
                        [
                            'coa' => $sourceAccount,
                            'debit' => $work->nilai_jasa,
                            'credit' => 0,
                            'keterangan' => 'Penerimaan pembayaran pekerjaan '.$work->kode_pekerjaan,
                        ],
                        [
                            'coa' => '401',
                            'debit' => 0,
                            'credit' => $work->nilai_jasa,
                            'keterangan' => 'Pendapatan jasa kuras limbah '.$work->kode_pekerjaan,
                        ],
                    ],
                    jenisJurnal: 'Pendapatan',
                    legacyForeignKeys: [
                        'id_pembayaran' => $payment->id_pembayaran,
                    ],
                );

                /*
                 * 9. Jurnal 2 — Jurnal Biaya Otomatis (1 Invoice ke COA 501: Debit 501, Kredit 101/102).
                 */
                if ($totalCostCents > 0) {
                    $this->jurnalService->createJournal(
                        sumberTransaksi: 'Pembayaran',
                        sumberTransaksiId: $payment->id_pembayaran,
                        date: $data['tanggal_pembayaran'],
                        description: 'Invoice biaya otomatis pekerjaan '.$work->kode_pekerjaan.' (Upah Pekerja, Uang Makan, Pembuangan Limbah)',
                        lines: [
                            [
                                'coa' => BiayaOtomatisService::COA_BEBAN_LANGSUNG,
                                'debit' => $invoice['total'],
                                'credit' => 0,
                                'keterangan' => 'Beban langsung (1 invoice biaya otomatis) '.$work->kode_pekerjaan,
                            ],
                            [
                                'coa' => $costAccount,
                                'debit' => 0,
                                'credit' => $invoice['total'],
                                'keterangan' => 'Pembayaran invoice biaya otomatis '.$work->kode_pekerjaan,
                            ],
                        ],
                        jenisJurnal: 'Biaya Otomatis',
                        legacyForeignKeys: [
                            'id_biaya_otomatis' => $firstBiayaId,
                        ],
                    );
                }

                /*
                 * 10. Ubah status pekerjaan menjadi Selesai.
                 */
                $work->update([
                    'status' => 'Selesai',
                ]);

                return $payment;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }
    }

    private function assertActiveCashBankAccount(string $accountCode, string $field): void
    {
        $valid = in_array($accountCode, self::ALLOWED_SOURCE_ACCOUNTS, true)
            && Coa::query()
                ->where('kode_coa', $accountCode)
                ->where('is_active', true)
                ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                $field => 'Akun Kas Tunai atau Bank Operasional tidak valid atau tidak aktif.',
            ]);
        }
    }
}
