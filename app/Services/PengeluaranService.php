<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\Pengeluaran;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PengeluaranService
{
    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService,
        private readonly BuktiTransaksiStorage $buktiStorage
    ) {}

    public function store(array $data, ?UploadedFile $proof = null): Pengeluaran
    {
        $path = null;
        if ($proof !== null) {
            $path = $this->buktiStorage->store($proof, 'pengeluaran');
        }

        $requestKey = ! empty($data['kunci_permohonan']) ? (string) $data['kunci_permohonan'] : (string) Str::uuid();

        try {
            return DB::transaction(function () use ($data, $path, $requestKey): Pengeluaran {
                $existing = Pengeluaran::query()
                    ->where('kunci_permohonan', $requestKey)
                    ->first();

                if ($existing !== null) {
                    $this->buktiStorage->delete($path);

                    return $existing;
                }

                $keterangan = trim((string) ($data['keterangan'] ?? ''));
                if ($keterangan === '') {
                    throw ValidationException::withMessages([
                        'keterangan' => 'Keterangan pengeluaran wajib diisi.',
                    ]);
                }

                $expenseCoaCode = (string) ($data['kode_coa_beban'] ?? '');
                if (! in_array($expenseCoaCode, Coa::EXPENSE_CODES, true)) {
                    throw ValidationException::withMessages([
                        'kode_coa_beban' => 'Akun beban hanya boleh 501 (Beban Langsung) atau 502 (Beban Operasional).',
                    ]);
                }

                $coaBeban = Coa::query()
                    ->where('kode_coa', $expenseCoaCode)
                    ->where('is_active', true)
                    ->first();

                if (! $coaBeban) {
                    throw ValidationException::withMessages([
                        'kode_coa_beban' => 'Akun beban yang dipilih tidak ditemukan atau tidak aktif.',
                    ]);
                }

                $sourceAccount = (string) $data['kode_akun_sumber'];
                if (! in_array($sourceAccount, Coa::CASH_BANK_CODES, true)) {
                    throw ValidationException::withMessages([
                        'kode_akun_sumber' => 'Sumber dana harus Kas Tunai (101) atau Bank Operasional (102).',
                    ]);
                }

                $amountCents = SaldoKasBankService::toCents($data['nominal_pengeluaran']);
                if ($amountCents <= 0) {
                    throw ValidationException::withMessages([
                        'nominal_pengeluaran' => 'Nominal pengeluaran harus lebih besar dari nol.',
                    ]);
                }

                $balances = $this->saldoKasBankService->lockBalances([$sourceAccount]);
                $this->saldoKasBankService->assertSufficient(
                    $balances,
                    $sourceAccount,
                    $amountCents,
                    field: 'nominal_pengeluaran'
                );

                $createdBy = $data['created_by'] ?? Auth::id();

                $expense = Pengeluaran::query()->create([
                    'kunci_permohonan' => $requestKey,
                    'tanggal_pengeluaran' => $data['tanggal_pengeluaran'],
                    'coa_beban_id' => $coaBeban->id_coa,
                    'kode_coa_beban' => $coaBeban->kode_coa,
                    'nominal_pengeluaran' => $data['nominal_pengeluaran'],
                    'kode_akun_sumber' => $sourceAccount,
                    'keterangan' => $keterangan,
                    'bukti_pengeluaran' => $path,
                    'created_by' => $createdBy,
                ]);

                $this->jurnalService->createJournal(
                    sumberTransaksi: 'Pengeluaran',
                    sumberTransaksiId: $expense->id_pengeluaran,
                    date: $data['tanggal_pengeluaran'],
                    description: $keterangan,
                    lines: [
                        ['coa_id' => $coaBeban->id_coa, 'debit' => $data['nominal_pengeluaran'], 'credit' => 0, 'keterangan' => $keterangan],
                        ['coa' => $sourceAccount, 'debit' => 0, 'credit' => $data['nominal_pengeluaran'], 'keterangan' => $keterangan],
                    ],
                    jenisJurnal: 'Utama',
                    legacyForeignKeys: [
                        'id_pengeluaran' => $expense->id_pengeluaran,
                    ],
                    createdBy: $createdBy,
                );

                return $expense;
            }, attempts: 3);
        } catch (QueryException $exception) {
            $this->buktiStorage->delete($path);

            $existing = Pengeluaran::query()
                ->where('kunci_permohonan', $requestKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        } catch (Throwable $exception) {
            $this->buktiStorage->delete($path);

            throw $exception;
        }
    }

    /**
     * Menghapus transaksi pengeluaran beserta jurnal terkait secara atomik.
     */
    public function delete(Pengeluaran $pengeluaran): void
    {
        $proofPath = null;

        DB::transaction(function () use ($pengeluaran, &$proofPath): void {
            $lockedExpense = Pengeluaran::query()
                ->whereKey($pengeluaran->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->jurnalService->rollbackBySource(
                sumberTransaksi: 'Pengeluaran',
                sumberTransaksiId: (int) $lockedExpense->id_pengeluaran,
                legacyColumnMatches: [
                    'id_pengeluaran' => (int) $lockedExpense->id_pengeluaran,
                ],
                errorField: 'transaksi',
            );

            $proofPath = $lockedExpense->bukti_pengeluaran;
            $lockedExpense->delete();
        }, attempts: 3);

        $this->buktiStorage->delete($proofPath);
    }
}
