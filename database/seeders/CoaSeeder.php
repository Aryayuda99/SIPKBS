<?php

namespace Database\Seeders;

use App\Models\Coa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoaSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $accounts = [
            [
                'kode_coa' => '101',
                'nama_akun' => 'Kas Tunai',
                'kategori' => 'Aset',
                'posisi_normal' => 'Debit',
            ],
            [
                'kode_coa' => '102',
                'nama_akun' => 'Bank',
                'kategori' => 'Aset',
                'posisi_normal' => 'Debit',
            ],
            [
                'kode_coa' => '201',
                'nama_akun' => 'Utang Bank',
                'kategori' => 'Liabilitas',
                'posisi_normal' => 'Kredit',
            ],
            [
                'kode_coa' => '301',
                'nama_akun' => 'Modal Pemilik',
                'kategori' => 'Ekuitas',
                'posisi_normal' => 'Kredit',
            ],
            [
                'kode_coa' => '401',
                'nama_akun' => 'Pendapatan Jasa Kuras Limbah',
                'kategori' => 'Pendapatan',
                'posisi_normal' => 'Kredit',
            ],
            [
                'kode_coa' => '501',
                'nama_akun' => 'Beban Langsung',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
            ],
            [
                'kode_coa' => '502',
                'nama_akun' => 'Beban Operasional',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
            ],
        ];

        foreach ($accounts as $account) {
            DB::table('coa')->updateOrInsert(
                ['kode_coa' => $account['kode_coa']],
                [
                    ...$account,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // Nonaktifkan akun legacy di luar 7 COA tetap bila dijalankan pada database lama.
        DB::table('coa')
            ->whereNotIn('kode_coa', Coa::SYSTEM_ACCOUNT_CODES)
            ->update([
                'is_active' => false,
                'updated_at' => $now,
            ]);
    }
}
