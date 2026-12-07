<?php

namespace App\Services;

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

    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService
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

                // Sumber akun yang dipilih Admin.
                $sourceAccount = $data['kode_akun_penerimaan'];
                $costTotalsByAccount = [];
                foreach (self::COSTS as $definition) {
                    $submitted = $data['biaya'][$definition['submitted']];
                    $costAccount = (string) $submitted['akun'];
                    $costTotalsByAccount[$costAccount] = ($costTotalsByAccount[$costAccount] ?? 0)
                        + SaldoKasBankService::toCents($submitted['nominal']);
                }

                $accountCodes = array_values(array_unique([$sourceAccount, ...array_keys($costTotalsByAccount)]));
                $balances = $this->saldoKasBankService->lockBalances($accountCodes);
                $paymentCents = SaldoKasBankService::toCents($data['nominal_pembayaran']);
                foreach ($costTotalsByAccount as $costAccount => $costCents) {
                    if ($costCents === 0) {
                        continue;
                    }

                    $this->saldoKasBankService->assertSufficient(
                        $balances,
                        $costAccount,
                        $costCents,
                        $costAccount === $sourceAccount ? $paymentCents : 0,
                        'biaya'
                    );
                }

                // Simpan pembayaran.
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

                // Baris pertama: penerimaan pembayaran.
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

                // Simpan biaya otomatis sekaligus menyiapkan
                // baris beban dan pengurangan kas/bank.
                foreach (self::COSTS as $name => $definition) {

                    $submitted = $data['biaya'][$definition['submitted']];
                    $nominal = $submitted['nominal'];

                    $payment->biayaOtomatis()->create([
                        'jenis_biaya' => $name,
                        'nominal_biaya' => $nominal,

                        'kode_akun_pengeluaran' => $submitted['akun'],
                    ]);

                    if ((float) $nominal <= 0) {
                        continue;
                    }

                    // Debit beban.
                    $journalLines[] = [
                        'coa' => $definition['coa'],
                        'debit' => $nominal,
                        'credit' => 0,
                        'keterangan' => 'Beban ' . $name,
                    ];

                    // Kredit kas/bank untuk pembayaran biaya.
                    $journalLines[] = [
                        'coa' => $submitted['akun'],
                        'debit' => 0,
                        'credit' => $nominal,
                        'keterangan' => 'Pengeluaran ' . $name,
                    ];
                }

                // Buat SATU jurnal untuk satu pembayaran.
                $this->jurnalService->createBalancedJournal(
                    'id_pembayaran',
                    $payment->id_pembayaran,
                    $data['tanggal_pembayaran'],
                    'Penerimaan dan biaya otomatis pekerjaan '
                        . $work->kode_pekerjaan,
                    $journalLines,
                );

                // Tandai pekerjaan selesai setelah jurnal berhasil dibuat.
                $work->update([
                    'status' => 'Selesai',
                ]);

            }, attempts: 3);

        } catch (Throwable $exception) {

            // Hapus bukti pembayaran jika transaksi database gagal.
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }
    }
}
