
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biaya_otomatis_pembayaran', function (Blueprint $table) {
            $table->id('id_biaya_otomatis');

            $table->foreignId('id_pembayaran')
                ->constrained('pembayaran', 'id_pembayaran')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->enum('jenis_biaya', [
                'Upah Pekerja',
                'Pembuangan Limbah',
                'Uang Makan'
            ]);

            $table->decimal('nominal_biaya', 15, 2);

            $table->enum('kode_akun_pengeluaran', [
                '101',
                '102'
            ]);

            $table->unique(
                ['id_pembayaran', 'jenis_biaya'],
                'uq_pembayaran_jenis_biaya'
            );

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biaya_otomatis_pembayaran');
    }
};
