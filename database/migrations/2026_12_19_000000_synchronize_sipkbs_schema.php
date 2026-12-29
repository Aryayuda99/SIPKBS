<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isMysql = DB::getDriverName() === 'mysql';

        // 1. users: pastikan email VARCHAR(100) UNIQUE NOT NULL
        if ($isMysql) {
            DB::statement('ALTER TABLE users MODIFY email VARCHAR(100) NOT NULL');
        }

        // 2. pekerjaan: pastikan kolom alamat_pekerjaan TEXT NOT NULL
        if (Schema::hasColumn('pekerjaan', 'alamat_lokasi_pekerjaan') && ! Schema::hasColumn('pekerjaan', 'alamat_pekerjaan')) {
            Schema::table('pekerjaan', function (Blueprint $table): void {
                $table->renameColumn('alamat_lokasi_pekerjaan', 'alamat_pekerjaan');
            });
        }

        // 3. biaya_otomatis_pembayaran: tambahkan coa_beban_id mengacu ke COA 501 (Beban Langsung)
        if (! Schema::hasColumn('biaya_otomatis_pembayaran', 'coa_beban_id')) {
            Schema::table('biaya_otomatis_pembayaran', function (Blueprint $table): void {
                $table->foreignId('coa_beban_id')
                    ->nullable()
                    ->after('id_pembayaran')
                    ->constrained('coa', 'id_coa')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            });

            $coa501Id = DB::table('coa')->where('kode_coa', '501')->value('id_coa');
            if ($coa501Id !== null) {
                DB::table('biaya_otomatis_pembayaran')
                    ->whereNull('coa_beban_id')
                    ->update(['coa_beban_id' => $coa501Id]);
            }

            if ($isMysql && ! DB::table('biaya_otomatis_pembayaran')->whereNull('coa_beban_id')->exists()) {
                DB::statement('ALTER TABLE biaya_otomatis_pembayaran MODIFY coa_beban_id BIGINT UNSIGNED NOT NULL');
            }
        }

        // 4. pengeluaran: pastikan keterangan NOT NULL dan tambahkan coa_beban_id (hanya 501 atau 502)
        DB::table('pengeluaran')
            ->whereNull('keterangan')
            ->orWhere('keterangan', '')
            ->update(['keterangan' => '-']);

        if ($isMysql) {
            DB::statement('ALTER TABLE pengeluaran MODIFY keterangan TEXT NOT NULL');
        } else {
            Schema::table('pengeluaran', function (Blueprint $table): void {
                $table->text('keterangan')->nullable(false)->change();
            });
        }

        if (! Schema::hasColumn('pengeluaran', 'coa_beban_id')) {
            Schema::table('pengeluaran', function (Blueprint $table): void {
                $table->foreignId('coa_beban_id')
                    ->nullable()
                    ->after('tanggal_pengeluaran')
                    ->constrained('coa', 'id_coa')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            });

            $coaMap = DB::table('coa')->pluck('id_coa', 'kode_coa');
            $coa502Id = $coaMap['502'] ?? null;
            foreach (DB::table('pengeluaran')->whereNull('coa_beban_id')->get(['id_pengeluaran', 'kode_coa_beban']) as $row) {
                $targetCode = $row->kode_coa_beban === '501' ? '501' : '502';
                $targetId = $coaMap[$targetCode] ?? $coa502Id;
                if ($targetId !== null) {
                    DB::table('pengeluaran')
                        ->where('id_pengeluaran', $row->id_pengeluaran)
                        ->update([
                            'coa_beban_id' => $targetId,
                            'kode_coa_beban' => $targetCode,
                        ]);
                }
            }

            if ($isMysql && ! DB::table('pengeluaran')->whereNull('coa_beban_id')->exists()) {
                DB::statement('ALTER TABLE pengeluaran MODIFY coa_beban_id BIGINT UNSIGNED NOT NULL');
            }
        }

        // 5. transaksi_pendanaan: dukung Pembayaran Bunga Pinjaman
        if ($isMysql) {
            DB::statement("
                ALTER TABLE transaksi_pendanaan
                MODIFY jenis_transaksi ENUM(
                    'Tambahan Modal Pemilik',
                    'Penerimaan Pinjaman Bank',
                    'Pembayaran Pokok Pinjaman',
                    'Pembayaran Bunga Pinjaman'
                ) NOT NULL
            ");
        }

        // 6. transfer_dana: tabel baru sesuai spesifikasi
        if (! Schema::hasTable('transfer_dana')) {
            Schema::create('transfer_dana', function (Blueprint $table): void {
                $table->id();
                $table->string('nomor_transfer', 30)->unique();
                $table->uuid('kunci_permohonan')->nullable()->unique();
                $table->date('tanggal_transfer');
                $table->foreignId('akun_asal_id')
                    ->constrained('coa', 'id_coa')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
                $table->foreignId('akun_tujuan_id')
                    ->constrained('coa', 'id_coa')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
                $table->decimal('nominal', 15, 2);
                $table->text('keterangan')->nullable();
                $table->string('bukti_transaksi', 255)->nullable();
                $table->foreignId('created_by')
                    ->nullable()
                    ->constrained('users', 'id')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
                $table->timestamps();
            });
        }

        // 7. jurnal_umum: tambahkan sumber_transaksi, sumber_transaksi_id, jenis_jurnal, dan id_transfer_dana
        Schema::table('jurnal_umum', function (Blueprint $table): void {
            if (! Schema::hasColumn('jurnal_umum', 'sumber_transaksi')) {
                $table->enum('sumber_transaksi', [
                    'Pembayaran',
                    'Pengeluaran',
                    'Pendanaan',
                    'Transfer',
                ])->nullable()->after('keterangan');
            }

            if (! Schema::hasColumn('jurnal_umum', 'sumber_transaksi_id')) {
                $table->unsignedBigInteger('sumber_transaksi_id')->nullable()->after('sumber_transaksi');
            }

            if (! Schema::hasColumn('jurnal_umum', 'jenis_jurnal')) {
                $table->string('jenis_jurnal', 30)->default('Utama')->after('sumber_transaksi_id');
            }

            if (! Schema::hasColumn('jurnal_umum', 'id_transfer_dana')) {
                $table->foreignId('id_transfer_dana')
                    ->nullable()
                    ->unique()
                    ->constrained('transfer_dana', 'id')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            }

            $table->unique(
                ['sumber_transaksi', 'sumber_transaksi_id', 'jenis_jurnal'],
                'uq_jurnal_sumber_transaksi_jenis'
            );
        });

        // Backfill sumber_transaksi untuk data jurnal lama jika ada
        DB::table('jurnal_umum')->whereNull('sumber_transaksi')->whereNotNull('id_pembayaran')->update([
            'sumber_transaksi' => 'Pembayaran',
            'sumber_transaksi_id' => DB::raw('id_pembayaran'),
            'jenis_jurnal' => 'Pendapatan',
        ]);

        DB::table('jurnal_umum')->whereNull('sumber_transaksi')->whereNotNull('id_pengeluaran')->update([
            'sumber_transaksi' => 'Pengeluaran',
            'sumber_transaksi_id' => DB::raw('id_pengeluaran'),
            'jenis_jurnal' => 'Utama',
        ]);

        DB::table('jurnal_umum')->whereNull('sumber_transaksi')->whereNotNull('id_transaksi_pendanaan')->update([
            'sumber_transaksi' => 'Pendanaan',
            'sumber_transaksi_id' => DB::raw('id_transaksi_pendanaan'),
            'jenis_jurnal' => 'Utama',
        ]);
    }

    public function down(): void
    {
        Schema::table('jurnal_umum', function (Blueprint $table): void {
            $table->dropUnique('uq_jurnal_sumber_transaksi_jenis');

            if (Schema::hasColumn('jurnal_umum', 'id_transfer_dana')) {
                $table->dropForeign(['id_transfer_dana']);
                $table->dropUnique(['id_transfer_dana']);
                $table->dropColumn('id_transfer_dana');
            }

            $dropCols = array_values(array_filter(
                ['sumber_transaksi', 'sumber_transaksi_id', 'jenis_jurnal'],
                fn (string $col): bool => Schema::hasColumn('jurnal_umum', $col)
            ));

            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::dropIfExists('transfer_dana');

        if (Schema::hasColumn('pengeluaran', 'coa_beban_id')) {
            Schema::table('pengeluaran', function (Blueprint $table): void {
                $table->dropForeign(['coa_beban_id']);
                $table->dropColumn('coa_beban_id');
            });
        }

        if (Schema::hasColumn('biaya_otomatis_pembayaran', 'coa_beban_id')) {
            Schema::table('biaya_otomatis_pembayaran', function (Blueprint $table): void {
                $table->dropForeign(['coa_beban_id']);
                $table->dropColumn('coa_beban_id');
            });
        }

        if (Schema::hasColumn('pekerjaan', 'alamat_pekerjaan') && ! Schema::hasColumn('pekerjaan', 'alamat_lokasi_pekerjaan')) {
            Schema::table('pekerjaan', function (Blueprint $table): void {
                $table->renameColumn('alamat_pekerjaan', 'alamat_lokasi_pekerjaan');
            });
        }
    }
};
