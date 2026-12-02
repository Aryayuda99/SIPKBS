<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_pekerjaan', 'tanggal_pembayaran', 'nominal_pembayaran',
        'metode_pembayaran', 'kode_akun_penerimaan', 'bukti_pembayaran', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pembayaran' => 'datetime',
            'nominal_pembayaran' => 'decimal:2',
        ];
    }

    public function biayaOtomatis(): HasMany
    {
        return $this->hasMany(BiayaOtomatisPembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function jurnal(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_pembayaran', 'id_pembayaran');
    }
}
