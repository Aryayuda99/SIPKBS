<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\Pekerjaan;
use App\Models\Pembayaran;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PembayaranService
{
    private const ALLOWED_SOURCE_ACCOUNTS = ['101', '102'];

    private const ALLOWED_PAYMENT_METHODS = ['Tunai', 'Transfer'];

    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService,
        private readonly BiayaOtomatisService $biayaOtomatisService,
        private readonly BuktiTransaksiStorage $buktiStorage
    ) {}

    public function store(array $data, ?UploadedFile $proof = null): Pembayaran
    {
        $path = null;

        try {
            if ($proof !== null) {
                $path = $this->buktiStorage->store($proof, 'pembayaran');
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
                 * 3. Validasi metode pembayaran, akun penerimaan pendapatan, dan satu akun sumber pembayaran biaya otomatis.
                 */
                $sourceAccount = (string) $data['kode_akun_penerimaan'];
                $costAccount = (string) ($data['kode_akun_biaya'] ?? $sourceAccount);
                $paymentMethod = (string) ($data['metode_pembayaran'] ?? ($sourceAccount === '101' ? 'Tunai' : 'Transfer'));

                if (! in_array($paymentMethod, self::ALLOWED_PAYMENT_METHODS, true)) {
                    throw ValidationException::withMessages([
                        'metode_pembayaran' => 'Metode pembayaran hanya boleh Tunai atau Transfer.',
                    ]);
                }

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

                $createdBy = $data['created_by'] ?? Auth::id();
                $paymentDate = Carbon::parse($data['tanggal_pembayaran'])->toDateString();

                /*
                 * 6. Simpan data pembayaran.
                 */
                $payment = $work->pembayaran()->create([
                    'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                    'nominal_pembayaran' => $work->nilai_jasa,
                    'metode_pembayaran' => $paymentMethod,
                    'kode_akun_penerimaan' => $sourceAccount,
                    'bukti_pembayaran' => $path,
                    'keterangan' => $data['keterangan'] ?? null,
                    'created_by' => $createdBy,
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
                        'tanggal_pembayaran' => $paymentDate,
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
                    date: $paymentDate,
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
                    createdBy: $createdBy,
                );

                /*
                 * 9. Jurnal 2 — Jurnal Biaya Otomatis (1 Invoice ke COA 501: Debit 501, Kredit 101/102).
                 */
                if ($totalCostCents > 0) {
                    $this->jurnalService->createJournal(
                        sumberTransaksi: 'Pembayaran',
                        sumberTransaksiId: $payment->id_pembayaran,
                        date: $paymentDate,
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
                        createdBy: $createdBy,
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
            $this->buktiStorage->delete($path);

            throw $exception;
        }
    }

    /**
     * Membatalkan transaksi pembayaran secara atomik (rollback):
     * menghapus jurnal pendapatan & biaya otomatis, menghapus rincian biaya otomatis,
     * mengembalikan status pekerjaan menjadi Dipesan, dan menghapus bukti pembayaran.
     */
    public function delete(Pembayaran $pembayaran): void
    {
        $proofPath = null;

        DB::transaction(function () use ($pembayaran, &$proofPath): void {
            $lockedPayment = Pembayaran::query()
                ->whereKey($pembayaran->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedWork = Pekerjaan::query()
                ->whereKey($lockedPayment->id_pekerjaan)
                ->lockForUpdate()
                ->first();

            $biayaIds = $lockedPayment->biayaOtomatis()
                ->lockForUpdate()
                ->pluck('id_biaya_otomatis')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $this->jurnalService->rollbackBySource(
                sumberTransaksi: 'Pembayaran',
                sumberTransaksiId: (int) $lockedPayment->id_pembayaran,
                legacyColumnMatches: [
                    'id_pembayaran' => (int) $lockedPayment->id_pembayaran,
                    'id_biaya_otomatis' => $biayaIds,
                ],
                errorField: 'transaksi',
            );

            $lockedPayment->biayaOtomatis()->delete();
            $proofPath = $lockedPayment->bukti_pembayaran;
            $lockedPayment->delete();

            if ($lockedWork !== null) {
                $lockedWork->update([
                    'status' => 'Dipesan',
                ]);
            }
        }, attempts: 3);

        $this->buktiStorage->delete($proofPath);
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
