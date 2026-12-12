<?php

namespace App\Services;

use App\Models\Pengeluaran;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PengeluaranService
{
    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly SaldoKasBankService $saldoKasBankService
    ) {}

    public function store(array $data, UploadedFile $proof): Pengeluaran
    {
        $path = $proof->storeAs(
            'pengeluaran/'.now()->format('Y/m'),
            Str::uuid().'.'.$proof->extension(),
            'public',
        );
        if (! $path) {
            throw new \RuntimeException('Bukti transaksi gagal disimpan.');
        }

        try {
            return DB::transaction(function () use ($data, $path): Pengeluaran {
                $sourceAccount = (string) $data['kode_akun_sumber'];
                $balances = $this->saldoKasBankService->lockBalances([$sourceAccount]);
                $this->saldoKasBankService->assertSufficient(
                    $balances,
                    $sourceAccount,
                    SaldoKasBankService::toCents($data['nominal_pengeluaran']),
                    field: 'nominal_pengeluaran'
                );

                $expense = Pengeluaran::query()->create([
                    'tanggal_pengeluaran' => $data['tanggal_pengeluaran'],
                    'kode_coa_beban' => $data['kode_coa_beban'],
                    'nominal_pengeluaran' => $data['nominal_pengeluaran'],
                    'kode_akun_sumber' => $data['kode_akun_sumber'],
                    'keterangan' => $data['keterangan'] ?? null,
                    'bukti_pengeluaran' => $path,
                ]);

                $description = $data['keterangan'] ?: 'Pengeluaran '.$data['kode_coa_beban'];
                $this->jurnalService->createBalancedJournal(
                    'id_pengeluaran',
                    $expense->id_pengeluaran,
                    $data['tanggal_pengeluaran'],
                    $description,
                    [
                        ['coa' => $data['kode_coa_beban'], 'debit' => $data['nominal_pengeluaran'], 'credit' => 0],
                        ['coa' => $data['kode_akun_sumber'], 'debit' => 0, 'credit' => $data['nominal_pengeluaran']],
                    ],
                );

                return $expense;
            }, attempts: 3);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
    }
}
