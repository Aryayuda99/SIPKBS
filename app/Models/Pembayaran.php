<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
