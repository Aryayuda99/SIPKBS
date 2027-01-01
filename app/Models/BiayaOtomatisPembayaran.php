<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BiayaOtomatisPembayaran extends Model
{
    protected $table = 'biaya_otomatis_pembayaran';

    protected $primaryKey = 'id_biaya_otomatis';

    protected $fillable = [
        'id_pembayaran',
        'coa_beban_id',
        'jenis_biaya',
        'nominal_biaya',
        'kode_akun_pengeluaran',
        'tanggal_pembayaran',
    ];

    protected function casts(): array
    {
        return [
            'nominal_biaya' => 'decimal:2',
            'tanggal_pembayaran' => 'date',
        ];
    }

    public function jurnal(): HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_biaya_otomatis', 'id_biaya_otomatis');
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function coaBeban(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_beban_id', 'id_coa');
    }
}
