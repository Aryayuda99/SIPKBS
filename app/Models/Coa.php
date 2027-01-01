<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coa extends Model
{
    public const SYSTEM_ACCOUNT_CODES = [
        '101', '102', '201', '301', '401', '501', '502',
    ];

    public const CASH_BANK_CODES = ['101', '102'];

    public const EXPENSE_CODES = ['501', '502'];

    protected $table = 'coa';

    protected $primaryKey = 'id_coa';

    protected $fillable = [
        'kode_coa',
        'nama_akun',
        'kategori',
        'posisi_normal',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function isSystemAccount(): bool
    {
        return in_array($this->kode_coa, self::SYSTEM_ACCOUNT_CODES, true);
    }

    public function getNamaTampilAttribute(): string
    {
        return self::displayNameFor($this->kode_coa, $this->nama_akun);
    }

    public static function displayNameFor(string $kodeCoa, ?string $namaAkun = null): string
    {
        if ($kodeCoa === '102') {
            return 'Bank Operasional';
        }

        return $namaAkun ?? match ($kodeCoa) {
            '101' => 'Kas Tunai',
            '201' => 'Utang Bank',
            '301' => 'Modal Pemilik',
            '401' => 'Pendapatan Jasa Kuras Limbah',
            '501' => 'Beban Langsung',
            '502' => 'Beban Operasional',
            default => $kodeCoa,
        };
    }
}
