
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_pendanaan', function (Blueprint $table) {
            $table->id('id_transaksi_pendanaan');

            $table->date('tanggal_transaksi');

            $table->enum('jenis_transaksi', [
                'Tambahan Modal Pemilik',
                'Penerimaan Pinjaman Bank',
                'Pembayaran Pokok Pinjaman',
                'Pembayaran Bunga Pinjaman',
            ]);

            $table->decimal('nominal_transaksi', 15, 2);

            $table->enum('kode_akun_kas_bank', [
                '101',
                '102'
            ]);

            $table->text('keterangan')->nullable();

            $table->string('bukti_transaksi', 255)
                ->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_pendanaan');
    }
};
