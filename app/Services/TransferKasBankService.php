<?php

namespace App\Services;

use App\Models\TransferKasBank;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TransferKasBankService
{
    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService
    ) {}

    public function store(array $data): TransferKasBank
    {
        try {
            return DB::transaction(function () use ($data): TransferKasBank {
                $source = (string) $data['kode_akun_sumber'];
                $destination = (string) $data['kode_akun_tujuan'];
                if (! in_array($source, ['101', '102'], true) || ! in_array($destination, ['101', '102'], true)) {
                    throw ValidationException::withMessages([
                        'kode_akun_sumber' => 'Transfer hanya dapat menggunakan akun Kas Tunai atau Bank Operasional.',
                    ]);
                }

                if ($source === $destination) {
                    throw ValidationException::withMessages([
                        'kode_akun_tujuan' => 'Akun sumber dan tujuan harus berbeda.',
                    ]);
                }

                $balances = $this->saldoKasBankService->lockBalances([$source, $destination]);
                $amountCents = SaldoKasBankService::toCents($data['nominal_transfer']);
                if ($amountCents <= 0) {
                    throw ValidationException::withMessages([
                        'nominal_transfer' => 'Nominal transfer harus lebih besar dari nol.',
                    ]);
                }

                $this->saldoKasBankService->assertSufficient(
                    $balances,
                    $source,
                    $amountCents,
                    field: 'nominal_transfer'
                );

                $transferNumber = 'TRF-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
                $transfer = TransferKasBank::query()->create([
                    'nomor_transfer' => $transferNumber,
                    'kunci_permohonan' => $data['kunci_permohonan'],
                    'tanggal_transfer' => $data['tanggal_transfer'],
                    'kode_akun_sumber' => $source,
                    'kode_akun_tujuan' => $destination,
                    'nominal_transfer' => $data['nominal_transfer'],
                    'keterangan' => $data['keterangan'] ?? null,
                ]);

                $this->jurnalService->createBalancedJournal(
                    'id_transfer_kas_bank',
                    $transfer->id_transfer_kas_bank,
                    $data['tanggal_transfer'],
                    $data['keterangan'] ?: 'Transfer '.$transferNumber,
                    [
                        ['coa' => $destination, 'debit' => $data['nominal_transfer'], 'credit' => 0],
                        ['coa' => $source, 'debit' => 0, 'credit' => $data['nominal_transfer']],
                    ],
                );

                return $transfer;
            }, attempts: 3);
        } catch (QueryException $exception) {
            $existing = TransferKasBank::query()
                ->where('kunci_permohonan', $data['kunci_permohonan'])
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }
    }
}
