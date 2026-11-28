
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');

            $table->foreignId('id_pekerjaan')
                ->unique()
                ->constrained('pekerjaan', 'id_pekerjaan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->dateTime('tanggal_pembayaran')
                ->useCurrent();

            $table->decimal('nominal_pembayaran', 15, 2);

            $table->enum('metode_pembayaran', [
                'Tunai',
                'Transfer'
            ]);

            $table->enum('kode_akun_penerimaan', [
                '101',
                '102'
            ]);

            $table->string('bukti_pembayaran', 255)
                ->nullable();

            $table->text('keterangan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
