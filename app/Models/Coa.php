<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coa extends Model
{
    private const SYSTEM_ACCOUNT_CODES = [
        '101', '102', '201', '301', '401',
        '501', '502', '503', '504', '505', '506', '507',
    ];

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
}
