<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TransaksiPendanaan extends Model
{
    protected $table = 'transaksi_pendanaan';

    protected $primaryKey = 'id_transaksi_pendanaan';

    protected $fillable = [
        'kunci_permohonan',
        'tanggal_transaksi',
        'jenis_transaksi',
        'nominal_transaksi',
        'kode_akun_kas_bank',
        'keterangan',
        'bukti_transaksi',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'date',
            'nominal_transaksi' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function jurnal(): HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_transaksi_pendanaan', 'id_transaksi_pendanaan');
    }
}
