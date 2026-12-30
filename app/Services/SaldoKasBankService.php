<?php

namespace App\Services;

use App\Models\Coa;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SaldoKasBankService
{
    /** @return array<string, array{id_coa: int, nama_akun: string, saldo_sen: int}> */
    public function lockBalances(array $accountCodes): array
    {
        return $this->balances($accountCodes, true);
    }

    /** @return array<string, array{id_coa: int, nama_akun: string, saldo_sen: int}> */
    public function getCurrentBalances(array $accountCodes): array
    {
        return $this->balances($accountCodes, false);
    }

    /** @param array<string, array{id_coa: int, nama_akun: string, saldo_sen: int}> $balances */
    public function assertSufficient(
        array $balances,
        string $accountCode,
        int $requiredCents,
        int $incomingCents = 0,
        string $field = 'nominal'
    ): void {
        $account = $balances[$accountCode] ?? null;
        if ($account === null) {
            throw new RuntimeException('Akun Kas/Bank '.$accountCode.' tidak ditemukan.');
        }

        $availableCents = $account['saldo_sen'] + $incomingCents;
        if ($requiredCents > $availableCents) {
            throw ValidationException::withMessages([
                $field => 'Saldo '.$account['nama_akun'].' tidak mencukupi. Saldo tersedia Rp'.self::formatCents($availableCents).'.',
            ]);
        }
    }

    public static function toCents(float|int|string $amount): int
    {
        $numeric = (float) $amount;
        $sign = $numeric < 0 ? -1 : 1;
        $formatted = number_format(abs($numeric), 2, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $formatted, 2), 2, '00');

        return $sign * (((int) $whole * 100) + (int) $fraction);
    }

    public static function formatCents(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';
        $absolute = abs($amount);

        return $sign.number_format(intdiv($absolute, 100), 0, ',', '.');
    }

    /** @return array<string, array{id_coa: int, nama_akun: string, saldo_sen: int}> */
    private function balances(array $accountCodes, bool $lock): array
    {
        $accountCodes = array_values(array_unique(array_map('strval', $accountCodes)));
        sort($accountCodes, SORT_STRING);

        $query = DB::table('coa')
            ->whereIn('kode_coa', $accountCodes)
            ->orderBy('kode_coa');

        if ($lock) {
            $query->where('is_active', true);
            $query->lockForUpdate();
        }

        $accounts = $query->get(['id_coa', 'kode_coa', 'nama_akun']);
        if ($accounts->count() !== count($accountCodes)) {
            throw ValidationException::withMessages([
                'akun' => 'Akun Kas/Bank yang dipilih tidak tersedia atau tidak aktif.',
            ]);
        }

        $totals = DB::table('jurnal_detail')
            ->whereIn('id_coa', $accounts->pluck('id_coa'))
            ->select('id_coa')
            ->selectRaw('COALESCE(SUM(nominal_debit - nominal_kredit), 0) AS saldo')
            ->groupBy('id_coa')
            ->pluck('saldo', 'id_coa');

        return $accounts->mapWithKeys(fn ($account): array => [
            $account->kode_coa => [
                'id_coa' => (int) $account->id_coa,
                'nama_akun' => Coa::displayNameFor((string) $account->kode_coa, (string) $account->nama_akun),
                'saldo_sen' => self::toCents($totals[$account->id_coa] ?? 0),
            ],
        ])->all();
    }
}
