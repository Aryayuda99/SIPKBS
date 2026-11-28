<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('coa')->insert([
            [
                'kode_coa' => '101',
                'nama_akun' => 'Kas Tunai',
                'kategori' => 'Aset',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '102',
                'nama_akun' => 'Bank Operasional',
                'kategori' => 'Aset',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '201',
                'nama_akun' => 'Utang Bank',
                'kategori' => 'Liabilitas',
                'posisi_normal' => 'Kredit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '301',
                'nama_akun' => 'Modal Pemilik Bali Sunaran',
                'kategori' => 'Ekuitas',
                'posisi_normal' => 'Kredit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '401',
                'nama_akun' => 'Pendapatan Jasa Kuras Limbah',
                'kategori' => 'Pendapatan',
                'posisi_normal' => 'Kredit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '501',
                'nama_akun' => 'Beban Upah Pekerja',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '502',
                'nama_akun' => 'Beban Uang Makan',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '503',
                'nama_akun' => 'Beban Pembuangan Limbah',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '504',
                'nama_akun' => 'Beban BBM (Solar)',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '505',
                'nama_akun' => 'Beban Bunga Pinjaman',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '506',
                'nama_akun' => 'Beban Perawatan Kendaraan',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_coa' => '507',
                'nama_akun' => 'Beban Operasional Kantor & Komunikasi',
                'kategori' => 'Beban',
                'posisi_normal' => 'Debit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
