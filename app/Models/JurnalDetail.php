<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalDetail extends Model
{
    protected $table = 'jurnal_detail';

    protected $primaryKey = 'id_jurnal_detail';

    protected $fillable = ['id_jurnal', 'id_coa', 'nominal_debit', 'nominal_kredit', 'keterangan'];

    public function coa(): BelongsTo
    {
        return $this->belongsTo(Coa::class, 'id_coa', 'id_coa');
    }

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(JurnalUmum::class, 'id_jurnal', 'id_jurnal');
    }
}
