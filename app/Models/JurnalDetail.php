<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalDetail extends Model
{
    protected $table = 'jurnal_detail';

    protected $primaryKey = 'id_jurnal_detail';

    protected $fillable = ['id_jurnal', 'id_coa', 'nominal_debit', 'nominal_kredit', 'keterangan'];
}
