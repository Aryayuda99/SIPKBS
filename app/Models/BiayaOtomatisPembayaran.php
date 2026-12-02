<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiayaOtomatisPembayaran extends Model
{
    protected $table = 'biaya_otomatis_pembayaran';

    protected $primaryKey = 'id_biaya_otomatis';

    protected $fillable = ['id_pembayaran', 'jenis_biaya', 'nominal_biaya', 'kode_akun_pengeluaran'];

    public function jurnal(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_biaya_otomatis', 'id_biaya_otomatis');
    }
}
