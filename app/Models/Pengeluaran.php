<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';

    protected $primaryKey = 'id_pengeluaran';

    protected $fillable = [
        'kunci_permohonan',
        'tanggal_pengeluaran',
        'coa_beban_id',
        'kode_coa_beban',
        'nominal_pengeluaran',
        'kode_akun_sumber',
        'keterangan',
        'bukti_pengeluaran',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengeluaran' => 'date',
            'nominal_pengeluaran' => 'decimal:2',
        ];
    }

    public function coaBeban(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'coa_beban_id', 'id_coa');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function jurnal(): HasOne
    {
        return $this->hasOne(JurnalUmum::class, 'id_pengeluaran', 'id_pengeluaran');
    }
}
