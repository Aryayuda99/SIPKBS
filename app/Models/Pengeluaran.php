<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';

    protected $primaryKey = 'id_pengeluaran';

    protected $fillable = [
        'tanggal_pengeluaran',
        'kode_coa_beban',
        'nominal_pengeluaran',
        'kode_akun_sumber',
        'keterangan',
        'bukti_pengeluaran',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengeluaran' => 'date',
            'nominal_pengeluaran' => 'decimal:2',
        ];
    }

    public function jurnal(): HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_pengeluaran', 'id_pengeluaran');
    }
}
