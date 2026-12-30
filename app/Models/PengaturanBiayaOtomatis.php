<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanBiayaOtomatis extends Model
{
    protected $table = 'pengaturan_biaya_otomatis';

    protected $primaryKey = 'id_pengaturan';

    protected $fillable = [
        'jenis_biaya',
        'jenis_perhitungan',
        'nilai',
        'is_active',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }
}
