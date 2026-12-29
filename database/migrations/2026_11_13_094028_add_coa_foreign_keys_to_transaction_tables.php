
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('
                ALTER TABLE pembayaran
                MODIFY kode_akun_penerimaan VARCHAR(3) NOT NULL
            ');

            DB::statement('
                ALTER TABLE biaya_otomatis_pembayaran
                MODIFY kode_akun_pengeluaran VARCHAR(3) NOT NULL
            ');

            DB::statement('
                ALTER TABLE pengeluaran
                MODIFY kode_coa_beban VARCHAR(3) NOT NULL,
                MODIFY kode_akun_sumber VARCHAR(3) NOT NULL
            ');

            DB::statement('
                ALTER TABLE transaksi_pendanaan
                MODIFY kode_akun_kas_bank VARCHAR(3) NOT NULL
            ');
        }

        // Menambahkan Foreign Key ke tabel COA.

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->foreign('kode_akun_penerimaan')
                ->references('kode_coa')
                ->on('coa')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('biaya_otomatis_pembayaran', function (Blueprint $table) {
            $table->foreign('kode_akun_pengeluaran')
                ->references('kode_coa')
                ->on('coa')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('pengeluaran', function (Blueprint $table) {
            $table->foreign('kode_coa_beban')
                ->references('kode_coa')
                ->on('coa')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('kode_akun_sumber')
                ->references('kode_coa')
                ->on('coa')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('transaksi_pendanaan', function (Blueprint $table) {
            $table->foreign('kode_akun_kas_bank')
                ->references('kode_coa')
                ->on('coa')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropForeign(['kode_akun_penerimaan']);
        });

        Schema::table('biaya_otomatis_pembayaran', function (Blueprint $table) {
            $table->dropForeign(['kode_akun_pengeluaran']);
        });

        Schema::table('pengeluaran', function (Blueprint $table) {
            $table->dropForeign(['kode_coa_beban']);
            $table->dropForeign(['kode_akun_sumber']);
        });

        Schema::table('transaksi_pendanaan', function (Blueprint $table) {
            $table->dropForeign(['kode_akun_kas_bank']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE pembayaran
                MODIFY kode_akun_penerimaan ENUM('101','102') NOT NULL
            ");

            DB::statement("
                ALTER TABLE biaya_otomatis_pembayaran
                MODIFY kode_akun_pengeluaran ENUM('101','102') NOT NULL
            ");

            DB::statement("
                ALTER TABLE pengeluaran
                MODIFY kode_coa_beban ENUM('501','502') NOT NULL,
                MODIFY kode_akun_sumber ENUM('101','102') NOT NULL
            ");

            DB::statement("
                ALTER TABLE transaksi_pendanaan
                MODIFY kode_akun_kas_bank ENUM('101','102') NOT NULL
            ");
        }
    }
};
