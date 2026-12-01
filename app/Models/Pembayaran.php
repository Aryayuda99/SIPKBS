<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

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
}
