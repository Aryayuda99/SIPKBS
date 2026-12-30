<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\TransferDana;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class TransferDanaService
{
    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService,
        private readonly BuktiTransaksiStorage $buktiStorage
    ) {}

    public function store(array $data, ?UploadedFile $proof = null): TransferDana
    {
        $path = null;
        if ($proof !== null) {
            $path = $this->buktiStorage->store($proof, 'transfer');
        }

        $requestKey = ! empty($data['kunci_permohonan']) ? (string) $data['kunci_permohonan'] : (string) Str::uuid();

        try {
            return DB::transaction(function () use ($data, $path, $requestKey): TransferDana {
                $existing = TransferDana::query()
                    ->where('kunci_permohonan', $requestKey)
                    ->first();

                if ($existing !== null) {
                    $this->buktiStorage->delete($path);

                    return $existing;
                }

                $sourceId = (int) ($data['akun_asal_id'] ?? 0);
                $destinationId = (int) ($data['akun_tujuan_id'] ?? 0);

                if ($sourceId <= 0 || $destinationId <= 0) {
                    throw ValidationException::withMessages([
                        'akun_asal_id' => 'Akun asal dan akun tujuan wajib dipilih.',
                    ]);
                }

                if ($sourceId === $destinationId) {
                    throw ValidationException::withMessages([
                        'akun_tujuan_id' => 'Akun asal dan akun tujuan harus berbeda.',
                    ]);
                }

                $accounts = Coa::query()
                    ->whereIn('id_coa', [$sourceId, $destinationId])
                    ->whereIn('kode_coa', Coa::CASH_BANK_CODES)
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('id_coa');

                $sourceAccount = $accounts->get($sourceId);
                $destinationAccount = $accounts->get($destinationId);

                if (! $sourceAccount || ! $destinationAccount) {
                    throw ValidationException::withMessages([
                        'akun_asal_id' => 'Transfer dana hanya diperbolehkan antar Kas Tunai (101) dan Bank Operasional (102).',
                    ]);
                }

                $amountCents = SaldoKasBankService::toCents($data['nominal']);
                if ($amountCents <= 0) {
                    throw ValidationException::withMessages([
                        'nominal' => 'Nominal transfer harus lebih besar dari nol.',
                    ]);
                }

                $balances = $this->saldoKasBankService->lockBalances([
                    $sourceAccount->kode_coa,
                    $destinationAccount->kode_coa,
                ]);

                $this->saldoKasBankService->assertSufficient(
                    $balances,
                    $sourceAccount->kode_coa,
                    $amountCents,
                    field: 'nominal'
                );

                $transferNumber = 'TRF-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
                $description = trim((string) ($data['keterangan'] ?? ''));
                $journalDescription = $description !== ''
                    ? $description
                    : 'Transfer '.$sourceAccount->nama_tampil.' ke '.$destinationAccount->nama_tampil.' ('.$transferNumber.')';
                $createdBy = $data['created_by'] ?? Auth::id();

                $transfer = TransferDana::query()->create([
                    'nomor_transfer' => $transferNumber,
                    'kunci_permohonan' => $requestKey,
                    'tanggal_transfer' => $data['tanggal_transfer'],
                    'akun_asal_id' => $sourceAccount->id_coa,
                    'akun_tujuan_id' => $destinationAccount->id_coa,
                    'nominal' => $data['nominal'],
                    'keterangan' => $description !== '' ? $description : null,
                    'bukti_transaksi' => $path,
                    'created_by' => $createdBy,
                ]);

                $this->jurnalService->createJournal(
                    sumberTransaksi: 'Transfer',
                    sumberTransaksiId: $transfer->id,
                    date: $data['tanggal_transfer'],
                    description: $journalDescription,
                    lines: [
                        [
                            'coa_id' => $destinationAccount->id_coa,
                            'debit' => $data['nominal'],
                            'credit' => 0,
                            'keterangan' => $journalDescription,
                        ],
                        [
                            'coa_id' => $sourceAccount->id_coa,
                            'debit' => 0,
                            'credit' => $data['nominal'],
                            'keterangan' => $journalDescription,
                        ],
                    ],
                    jenisJurnal: 'Utama',
                    legacyForeignKeys: [
                        'id_transfer_dana' => $transfer->id,
                    ],
                    createdBy: $createdBy,
                );

                return $transfer;
            }, attempts: 3);
        } catch (QueryException $exception) {
            $this->buktiStorage->delete($path);

            $existing = TransferDana::query()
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
     * Menghapus transaksi transfer dana beserta jurnal terkait secara atomik.
     */
    public function delete(TransferDana $transferDana): void
    {
        $proofPath = null;

        DB::transaction(function () use ($transferDana, &$proofPath): void {
            $lockedTransfer = TransferDana::query()
                ->whereKey($transferDana->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->jurnalService->rollbackBySource(
                sumberTransaksi: 'Transfer',
                sumberTransaksiId: (int) $lockedTransfer->id,
                legacyColumnMatches: [
                    'id_transfer_dana' => (int) $lockedTransfer->id,
                ],
                errorField: 'transaksi',
            );

            $proofPath = $lockedTransfer->bukti_transaksi;
            $lockedTransfer->delete();
        }, attempts: 3);

        $this->buktiStorage->delete($proofPath);
    }
}
