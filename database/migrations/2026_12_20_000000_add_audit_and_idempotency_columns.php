<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pembayaran', 'created_by')) {
            Schema::table('pembayaran', function (Blueprint $table): void {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('keterangan')
                    ->constrained('users', 'id')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasColumn('pengeluaran', 'created_by') || ! Schema::hasColumn('pengeluaran', 'kunci_permohonan')) {
            Schema::table('pengeluaran', function (Blueprint $table): void {
                if (! Schema::hasColumn('pengeluaran', 'kunci_permohonan')) {
                    $table->uuid('kunci_permohonan')
                        ->nullable()
                        ->unique()
                        ->after('id_pengeluaran');
                }

                if (! Schema::hasColumn('pengeluaran', 'created_by')) {
                    $table->foreignId('created_by')
                        ->nullable()
                        ->after('bukti_pengeluaran')
                        ->constrained('users', 'id')
                        ->nullOnDelete()
                        ->cascadeOnUpdate();
                }
            });
        }

        if (! Schema::hasColumn('transaksi_pendanaan', 'created_by') || ! Schema::hasColumn('transaksi_pendanaan', 'kunci_permohonan')) {
            Schema::table('transaksi_pendanaan', function (Blueprint $table): void {
                if (! Schema::hasColumn('transaksi_pendanaan', 'kunci_permohonan')) {
                    $table->uuid('kunci_permohonan')
                        ->nullable()
                        ->unique()
                        ->after('id_transaksi_pendanaan');
                }

                if (! Schema::hasColumn('transaksi_pendanaan', 'created_by')) {
                    $table->foreignId('created_by')
                        ->nullable()
                        ->after('bukti_transaksi')
                        ->constrained('users', 'id')
                        ->nullOnDelete()
                        ->cascadeOnUpdate();
                }
            });
        }

        if (! Schema::hasColumn('jurnal_umum', 'created_by')) {
            Schema::table('jurnal_umum', function (Blueprint $table): void {
                $table->foreignId('created_by')
                    ->nullable()
                    ->after('jenis_jurnal')
                    ->constrained('users', 'id')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasColumn('pengaturan_biaya_otomatis', 'is_active') || ! Schema::hasColumn('pengaturan_biaya_otomatis', 'updated_by')) {
            Schema::table('pengaturan_biaya_otomatis', function (Blueprint $table): void {
                if (! Schema::hasColumn('pengaturan_biaya_otomatis', 'is_active')) {
                    $table->boolean('is_active')
                        ->default(true)
                        ->after('nilai');
                }

                if (! Schema::hasColumn('pengaturan_biaya_otomatis', 'updated_by')) {
                    $table->foreignId('updated_by')
                        ->nullable()
                        ->after('is_active')
                        ->constrained('users', 'id')
                        ->nullOnDelete()
                        ->cascadeOnUpdate();
                }
            });
        }

        if (! Schema::hasColumn('biaya_otomatis_pembayaran', 'tanggal_pembayaran')) {
            Schema::table('biaya_otomatis_pembayaran', function (Blueprint $table): void {
                $table->date('tanggal_pembayaran')
                    ->nullable()
                    ->after('kode_akun_pengeluaran');
            });

            $rows = DB::table('biaya_otomatis_pembayaran as b')
                ->join('pembayaran as p', 'p.id_pembayaran', '=', 'b.id_pembayaran')
                ->whereNull('b.tanggal_pembayaran')
                ->get(['b.id_biaya_otomatis', 'p.tanggal_pembayaran']);

            foreach ($rows as $row) {
                if ($row->tanggal_pembayaran !== null) {
                    DB::table('biaya_otomatis_pembayaran')
                        ->where('id_biaya_otomatis', $row->id_biaya_otomatis)
                        ->update([
                            'tanggal_pembayaran' => Carbon::parse($row->tanggal_pembayaran)->toDateString(),
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('biaya_otomatis_pembayaran', 'tanggal_pembayaran')) {
            Schema::table('biaya_otomatis_pembayaran', function (Blueprint $table): void {
                $table->dropColumn('tanggal_pembayaran');
            });
        }

        Schema::table('pengaturan_biaya_otomatis', function (Blueprint $table): void {
            if (Schema::hasColumn('pengaturan_biaya_otomatis', 'updated_by')) {
                $table->dropForeign(['updated_by']);
                $table->dropColumn('updated_by');
            }

            if (Schema::hasColumn('pengaturan_biaya_otomatis', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });

        if (Schema::hasColumn('jurnal_umum', 'created_by')) {
            Schema::table('jurnal_umum', function (Blueprint $table): void {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            });
        }

        Schema::table('transaksi_pendanaan', function (Blueprint $table): void {
            if (Schema::hasColumn('transaksi_pendanaan', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }

            if (Schema::hasColumn('transaksi_pendanaan', 'kunci_permohonan')) {
                $table->dropUnique(['kunci_permohonan']);
                $table->dropColumn('kunci_permohonan');
            }
        });

        Schema::table('pengeluaran', function (Blueprint $table): void {
            if (Schema::hasColumn('pengeluaran', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }

            if (Schema::hasColumn('pengeluaran', 'kunci_permohonan')) {
                $table->dropUnique(['kunci_permohonan']);
                $table->dropColumn('kunci_permohonan');
            }
        });

        if (Schema::hasColumn('pembayaran', 'created_by')) {
            Schema::table('pembayaran', function (Blueprint $table): void {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            });
        }
    }
};
