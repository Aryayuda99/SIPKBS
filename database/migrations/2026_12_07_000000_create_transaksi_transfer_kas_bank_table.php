<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_transfer_kas_bank', function (Blueprint $table) {
            $table->id('id_transfer_kas_bank');
            $table->string('nomor_transfer', 30)->unique();
            $table->uuid('kunci_permohonan')->unique();
            $table->date('tanggal_transfer');
            $table->string('kode_akun_sumber', 3);
            $table->string('kode_akun_tujuan', 3);
            $table->decimal('nominal_transfer', 15, 2);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->foreign('kode_akun_sumber')
                ->references('kode_coa')->on('coa')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('kode_akun_tujuan')
                ->references('kode_coa')->on('coa')
                ->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_transfer_kas_bank');
    }
};
