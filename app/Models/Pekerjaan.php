<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pekerjaan extends Model
{
    protected $table = 'pekerjaan';

    protected $primaryKey = 'id_pekerjaan';

    protected $fillable = [
        'kode_pekerjaan',
        'id_pelanggan',
        'tanggal_pekerjaan',
        'alamat_lokasi_pekerjaan',
        'nilai_jasa',
        'keterangan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pekerjaan' => 'date',
            'nilai_jasa' => 'decimal:2',
        ];
    }

    // Satu pekerjaan dimiliki satu pelanggan
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_pekerjaan', 'id_pekerjaan');
    }

    public function getJenisLayananAttribute(): string
    {
        return 'Jasa Kuras Limbah';
    }
}
