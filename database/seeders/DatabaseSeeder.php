<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CoaSeeder::class,
            AdminSeeder::class,
        ]);

        foreach ([
            ['jenis_biaya' => 'Upah Pekerja', 'jenis_perhitungan' => 'Persentase', 'nilai' => 30, 'is_active' => true],
            ['jenis_biaya' => 'Uang Makan', 'jenis_perhitungan' => 'Tetap', 'nilai' => 50000, 'is_active' => true],
            ['jenis_biaya' => 'Pembuangan Limbah', 'jenis_perhitungan' => 'Tetap', 'nilai' => 150000, 'is_active' => true],
        ] as $setting) {
            DB::table('pengaturan_biaya_otomatis')->updateOrInsert(
                ['jenis_biaya' => $setting['jenis_biaya']],
                [...$setting, 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }
}
