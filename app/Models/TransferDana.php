<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TransferDana extends Model
{
    protected $table = 'transfer_dana';

    protected $fillable = [
        'nomor_transfer',
        'kunci_permohonan',
        'tanggal_transfer',
        'akun_asal_id',
        'akun_tujuan_id',
        'nominal',
        'keterangan',
        'bukti_transaksi',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transfer' => 'date',
            'nominal' => 'decimal:2',
        ];
    }

    public function akunAsal(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'akun_asal_id', 'id_coa');
    }

    public function akunTujuan(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'akun_tujuan_id', 'id_coa');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function jurnal(): HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_transfer_dana', 'id');
    }
}
