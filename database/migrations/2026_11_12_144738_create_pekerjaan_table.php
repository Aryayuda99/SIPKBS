
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pekerjaan', function (Blueprint $table) {
            $table->id('id_pekerjaan');
            $table->string('kode_pekerjaan', 20)->unique();

            $table->foreignId('id_pelanggan')
                ->constrained('pelanggan', 'id_pelanggan')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->dateTime('tanggal_pemesanan')
                ->useCurrent();

            $table->date('tanggal_pekerjaan');
            $table->text('alamat_lokasi_pekerjaan');
            $table->decimal('nilai_jasa', 15, 2);

            $table->enum('status', ['Dipesan', 'Selesai'])
                ->default('Dipesan');

            $table->text('keterangan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pekerjaan');
    }
};
