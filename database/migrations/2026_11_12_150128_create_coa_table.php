
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coa', function (Blueprint $table) {
            $table->id('id_coa');

            $table->string('kode_coa', 3)->unique();
            $table->string('nama_akun', 100);

            $table->enum('kategori', [
                'Aset',
                'Liabilitas',
                'Ekuitas',
                'Pendapatan',
                'Beban'
            ]);

            $table->enum('posisi_normal', [
                'Debit',
                'Kredit'
            ]);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coa');
    }
};
