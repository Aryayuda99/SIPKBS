<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jurnal_umum', function (Blueprint $table) {
            $table->foreignId('id_transfer_kas_bank')
                ->nullable()
                ->unique()
                ->constrained('transaksi_transfer_kas_bank', 'id_transfer_kas_bank')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('jurnal_umum', function (Blueprint $table) {
            $table->dropForeign(['id_transfer_kas_bank']);
            $table->dropUnique(['id_transfer_kas_bank']);
            $table->dropColumn('id_transfer_kas_bank');
        });
    }
};
