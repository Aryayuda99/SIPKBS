<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanBiayaOtomatis extends Model
{
    protected $table = 'pengaturan_biaya_otomatis';

    protected $primaryKey = 'id_pengaturan';

    protected $fillable = [
        'jenis_biaya',
        'jenis_perhitungan',
        'nilai',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
        ];
    }
}
