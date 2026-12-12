<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\Pekerjaan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class PembayaranService
{
    private const COSTS = [
        'Upah Pekerja' => [
            'coa' => '501',
            'submitted' => '501',
        ],
        'Pembuangan Limbah' => [
            'coa' => '503',
            'submitted' => '503',
        ],
        'Uang Makan' => [
            'coa' => '502',
            'submitted' => '502',
        ],
    ];

    private const ALLOWED_SOURCE_ACCOUNTS = ['101', '102'];

    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService,
        private readonly BiayaOtomatisService $biayaOtomatisService
    ) {}

    public function store(array $data, UploadedFile $proof): void
    {
        $path = null;

        try {
            $path = $proof->storeAs(
                'pembayaran/' . now()->format('Y/m'),
                Str::uuid() . '.' . $proof->extension(),
                'public',
            );

            if (! $path) {
                throw new RuntimeException(
                    'Bukti pembayaran gagal disimpan.'
                );
            }

            DB::transaction(function () use ($data, $path): void {

                /*
                 * 1. Kunci pekerjaan dan periksa statusnya.
                 */
                $work = Pekerjaan::query()
                    ->whereKey($data['pekerjaan_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    strtolower($work->status) !== 'dipesan'
                    || $work->pembayaran()->exists()
                ) {
                    throw ValidationException::withMessages([
                        'pekerjaan_id' =>
                            'Pekerjaan ini sudah selesai atau sudah memiliki pembayaran.',
                    ]);
                }

                /*
                 * 2. Validasi akun penerimaan.
                 */
                $sourceAccount = (string) $data['kode_akun_penerimaan'];

                $this->assertActiveCashBankAccount(
                    $sourceAccount,
                    'kode_akun_penerimaan'
                );

                /*
                 * 3. Hitung nominal biaya dari database.
                 *
                 * Nominal dari browser tidak digunakan.
                 */
                $nominalBiaya = $this->biayaOtomatisService->hitung(
                    $work->nilai_jasa
                );

                /*
                 * 4. Siapkan rincian biaya dan akun pengeluaran.
                 */
                $costs = [];

                foreach (self::COSTS as $name => $definition) {

                    $submitted = $data['biaya'][$definition['submitted']] ?? [];

                    $costAccount = (string) ($submitted['akun'] ?? '');

                    $this->assertActiveCashBankAccount(
                        $costAccount,
                        'biaya.' . $definition['submitted'] . '.akun'
                    );

                    $costs[$name] = [
                        'coa' => $definition['coa'],
                        'akun' => $costAccount,
                        'nominal' => $nominalBiaya[$name],
                    ];
                }

                /*
                 * 5. Hitung total biaya berdasarkan hasil backend.
                 */
                $costTotalsByAccount = [];

                foreach ($costs as $cost) {

                    $costCents = SaldoKasBankService::toCents(
                        $cost['nominal']
                    );

                    $costTotalsByAccount[$cost['akun']] =
                        ($costTotalsByAccount[$cost['akun']] ?? 0)
                        + $costCents;
                }

                /*
                 * 6. Kunci saldo kas/bank.
                 */
                $accountCodes = array_values(array_unique([
                    $sourceAccount,
                    ...array_keys($costTotalsByAccount),
                ]));

                $balances = $this->saldoKasBankService
                    ->lockBalances($accountCodes);

                $paymentCents = SaldoKasBankService::toCents(
                    $data['nominal_pembayaran']
                );

                /*
                 * 7. Periksa kecukupan saldo.
                 */
                foreach ($costTotalsByAccount as $costAccount => $costCents) {

                    if ($costCents <= 0) {
                        continue;
                    }

                    $this->saldoKasBankService->assertSufficient(
                        $balances,
                        $costAccount,
                        $costCents,
                        $costAccount === $sourceAccount
                            ? $paymentCents
                            : 0,
                        'biaya'
                    );
                }

                /*
                 * 8. Simpan pembayaran.
                 */
                $payment = $work->pembayaran()->create([
                    'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                    'nominal_pembayaran' => $data['nominal_pembayaran'],
                    'metode_pembayaran' => $sourceAccount === '101'
                        ? 'Tunai'
                        : 'Transfer',
                    'kode_akun_penerimaan' => $sourceAccount,
                    'bukti_pembayaran' => $path,
                    'keterangan' => $data['keterangan'] ?? null,
                ]);

                /*
                 * 9. Siapkan jurnal penerimaan.
                 */
                $journalLines = [
                    [
                        'coa' => $sourceAccount,
                        'debit' => $data['nominal_pembayaran'],
                        'credit' => 0,
                        'keterangan' => 'Penerimaan pembayaran pekerjaan',
                    ],
                    [
                        'coa' => '401',
                        'debit' => 0,
                        'credit' => $data['nominal_pembayaran'],
                        'keterangan' => 'Pendapatan jasa kuras limbah',
                    ],
                ];

                /*
                 * 10. Simpan biaya otomatis dan jurnal beban.
                 */
                foreach ($costs as $name => $cost) {

                    $nominal = $cost['nominal'];

                    $payment->biayaOtomatis()->create([
                        'jenis_biaya' => $name,
                        'nominal_biaya' => $nominal,
                        'kode_akun_pengeluaran' => $cost['akun'],
                    ]);

                    if ($nominal <= 0) {
                        continue;
                    }

                    // Debit akun beban.
                    $journalLines[] = [
                        'coa' => $cost['coa'],
                        'debit' => $nominal,
                        'credit' => 0,
                        'keterangan' => 'Beban ' . $name,
                    ];

                    // Kredit akun kas/bank.
                    $journalLines[] = [
                        'coa' => $cost['akun'],
                        'debit' => 0,
                        'credit' => $nominal,
                        'keterangan' => 'Pengeluaran ' . $name,
                    ];
                }

                /*
                 * 11. Buat satu jurnal untuk satu pembayaran.
                 */
                $this->jurnalService->createBalancedJournal(
                    'id_pembayaran',
                    $payment->id_pembayaran,
                    $data['tanggal_pembayaran'],
                    'Penerimaan dan biaya otomatis pekerjaan '
                        . $work->kode_pekerjaan,
                    $journalLines,
                );

                /*
                 * 12. Tandai pekerjaan selesai.
                 */
                $work->update([
                    'status' => 'Selesai',
                ]);

            }, attempts: 3);

        } catch (Throwable $exception) {

            // Hapus bukti jika transaksi database gagal.
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }
    }

    private function assertActiveCashBankAccount(
        string $accountCode,
        string $field
    ): void {
        $valid = in_array(
            $accountCode,
            self::ALLOWED_SOURCE_ACCOUNTS,
            true
        );

        if ($valid) {
            $valid = Coa::query()
                ->where('kode_coa', $accountCode)
                ->where('is_active', true)
                ->exists();
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                $field =>
                    'Akun Kas Tunai atau Bank Operasional tidak valid atau tidak aktif.',
            ]);
        }
    }
}
