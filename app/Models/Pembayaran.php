<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_pekerjaan',
        'tanggal_pembayaran',
        'nominal_pembayaran',
        'metode_pembayaran',
        'kode_akun_penerimaan',
        'bukti_pembayaran',
        'keterangan',
        'created_by',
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

    public function pekerjaan(): BelongsTo
    {
        return $this->belongsTo(Pekerjaan::class, 'id_pekerjaan', 'id_pekerjaan');
    }

    public function jurnal(): HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function jurnalBiayaOtomatis(): HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'sumber_transaksi_id', 'id_pembayaran')
            ->where('sumber_transaksi', 'Pembayaran')
            ->where('jenis_jurnal', 'Biaya Otomatis');
    }

    public function jurnals(): HasMany
    {
        return $this->hasMany(JurnalUmum::class, 'sumber_transaksi_id', 'id_pembayaran')
            ->where('sumber_transaksi', 'Pembayaran');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
