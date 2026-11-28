
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jurnal_umum', function (Blueprint $table) {
            $table->foreignId('id_pembayaran')
                ->nullable()
                ->unique()
                ->constrained('pembayaran', 'id_pembayaran')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('id_biaya_otomatis')
                ->nullable()
                ->unique()
                ->constrained('biaya_otomatis_pembayaran', 'id_biaya_otomatis')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('id_pengeluaran')
                ->nullable()
                ->unique()
                ->constrained('pengeluaran', 'id_pengeluaran')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('id_transaksi_pendanaan')
                ->nullable()
                ->unique()
                ->constrained('transaksi_pendanaan', 'id_transaksi_pendanaan')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('jurnal_umum', function (Blueprint $table) {
            $table->dropForeign(['id_pembayaran']);
            $table->dropForeign(['id_biaya_otomatis']);
            $table->dropForeign(['id_pengeluaran']);
            $table->dropForeign(['id_transaksi_pendanaan']);

            $table->dropUnique(['id_pembayaran']);
            $table->dropUnique(['id_biaya_otomatis']);
            $table->dropUnique(['id_pengeluaran']);
            $table->dropUnique(['id_transaksi_pendanaan']);

            $table->dropColumn([
                'id_pembayaran',
                'id_biaya_otomatis',
                'id_pengeluaran',
                'id_transaksi_pendanaan',
            ]);
        });
    }
};
