
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_biaya_otomatis', function (Blueprint $table) {
            $table->id('id_pengaturan');

            $table->enum('jenis_biaya', [
                'Upah Pekerja',
                'Pembuangan Limbah',
                'Uang Makan'
            ])->unique();

            $table->enum('jenis_perhitungan', [
                'Persentase',
                'Tetap'
            ]);

            $table->decimal('nilai', 15, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_biaya_otomatis');
    }
};
