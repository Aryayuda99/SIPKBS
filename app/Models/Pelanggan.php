<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    protected $primaryKey = 'id_pelanggan';

    protected $fillable = [
        'nama_pelanggan',
        'no_telp',
        'alamat',
    ];

    public function pekerjaan(): HasMany
    {
        return $this->hasMany(
            Pekerjaan::class,
            'id_pelanggan',
            'id_pelanggan'
        );
    }
}
