<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\Pengeluaran;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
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
            throw new RuntimeException('Bukti transaksi gagal disimpan.');
        }

        try {
            return DB::transaction(function () use ($data, $path): Pengeluaran {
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

                $expense = Pengeluaran::query()->create([
                    'tanggal_pengeluaran' => $data['tanggal_pengeluaran'],
                    'coa_beban_id' => $coaBeban->id_coa,
                    'kode_coa_beban' => $coaBeban->kode_coa,
                    'nominal_pengeluaran' => $data['nominal_pengeluaran'],
                    'kode_akun_sumber' => $sourceAccount,
                    'keterangan' => $keterangan,
                    'bukti_pengeluaran' => $path,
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
                );

                return $expense;
            }, attempts: 3);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }
    }
}
