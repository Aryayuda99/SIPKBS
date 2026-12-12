<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TransferKasBank extends Model
{
    protected $table = 'transaksi_transfer_kas_bank';

    protected $primaryKey = 'id_transfer_kas_bank';

    protected $fillable = [
        'nomor_transfer',
        'kunci_permohonan',
        'tanggal_transfer',
        'kode_akun_sumber',
        'kode_akun_tujuan',
        'nominal_transfer',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transfer' => 'date',
            'nominal_transfer' => 'decimal:2',
        ];
    }

    public function jurnal(): HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_transfer_kas_bank', 'id_transfer_kas_bank');
    }
}
