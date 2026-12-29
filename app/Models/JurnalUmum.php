<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JurnalUmum extends Model
{
    protected $table = 'jurnal_umum';

    protected $primaryKey = 'id_jurnal';

    protected $fillable = [
        'nomor_jurnal',
        'tanggal_jurnal',
        'keterangan',
        'sumber_transaksi',
        'sumber_transaksi_id',
        'jenis_jurnal',
        'id_pembayaran',
        'id_biaya_otomatis',
        'id_pengeluaran',
        'id_transaksi_pendanaan',
        'id_transfer_kas_bank',
        'id_transfer_dana',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'id_jurnal', 'id_jurnal');
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function biayaOtomatis(): BelongsTo
    {
        return $this->belongsTo(BiayaOtomatisPembayaran::class, 'id_biaya_otomatis', 'id_biaya_otomatis');
    }

    public function pengeluaran(): BelongsTo
    {
        return $this->belongsTo(Pengeluaran::class, 'id_pengeluaran', 'id_pengeluaran');
    }

    public function transaksiPendanaan(): BelongsTo
    {
        return $this->belongsTo(TransaksiPendanaan::class, 'id_transaksi_pendanaan', 'id_transaksi_pendanaan');
    }

    public function transferKasBank(): BelongsTo
    {
        return $this->belongsTo(TransferKasBank::class, 'id_transfer_kas_bank', 'id_transfer_kas_bank');
    }

    public function transferDana(): BelongsTo
    {
        return $this->belongsTo(TransferDana::class, 'id_transfer_dana', 'id');
    }
}
