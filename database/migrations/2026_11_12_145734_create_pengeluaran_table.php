
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->id('id_pengeluaran');

            $table->date('tanggal_pengeluaran');

            $table->enum('kode_coa_beban', [
                '504',
                '505',
                '506',
                '507'
            ]);

            $table->decimal('nominal_pengeluaran', 15, 2);

            $table->enum('kode_akun_sumber', [
                '101',
                '102'
            ]);

            $table->text('keterangan')->nullable();

            $table->string('bukti_pengeluaran', 255)
                ->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran');
    }
};
