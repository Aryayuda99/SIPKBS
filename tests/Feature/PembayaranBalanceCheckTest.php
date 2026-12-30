<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\Pekerjaan;
use App\Models\Pelanggan;
use App\Models\PengaturanBiayaOtomatis;
use App\Services\PembayaranService;
use App\Services\SaldoKasBankService;
use Database\Seeders\CoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PembayaranBalanceCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->seed(CoaSeeder::class);

        PengaturanBiayaOtomatis::query()->create([
            'jenis_biaya' => 'Upah Pekerja',
            'jenis_perhitungan' => 'Persentase',
            'nilai' => 30,
        ]);
        PengaturanBiayaOtomatis::query()->create([
            'jenis_biaya' => 'Pembuangan Limbah',
            'jenis_perhitungan' => 'Tetap',
            'nilai' => 150000,
        ]);
        PengaturanBiayaOtomatis::query()->create([
            'jenis_biaya' => 'Uang Makan',
            'jenis_perhitungan' => 'Tetap',
            'nilai' => 50000,
        ]);
    }

    public function test_payment_from_zero_balance_succeeds_when_receipt_and_auto_costs_use_same_account(): void
    {
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Budi',
            'no_telp' => '08123456789',
            'alamat' => 'Denpasar',
        ]);

        $work = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202611-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2026-11-20',
            'alamat_pekerjaan' => 'Jl. Raya Denpasar',
            'nilai_jasa' => 1000000,
            'status' => 'Dipesan',
        ]);

        $payment = app(PembayaranService::class)->store([
            'pekerjaan_id' => $work->id_pekerjaan,
            'tanggal_pembayaran' => '2026-11-20',
            'nominal_pembayaran' => '1000000',
            'kode_akun_penerimaan' => '101',
            'kode_akun_biaya' => '101',
            'keterangan' => 'Pembayaran tunai',
        ], UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'));

        $this->assertSame('Selesai', $work->fresh()->status);

        // Semua 3 komponen biaya otomatis mengacu ke COA 501 (Beban Langsung)
        $coa501Id = Coa::query()->where('kode_coa', '501')->value('id_coa');
        $this->assertCount(3, $payment->biayaOtomatis);
        $this->assertTrue($payment->biayaOtomatis->every(fn ($row): bool => (int) $row->coa_beban_id === (int) $coa501Id));

        // 2 jurnal atomik: Jurnal Pendapatan + Jurnal Biaya Otomatis (1 invoice 500.000 ke 501)
        $this->assertCount(2, $payment->jurnals);

        $balances = app(SaldoKasBankService::class)->getCurrentBalances(['101']);
        // 1.000.000 masuk - (300.000 + 50.000 + 150.000) biaya otomatis = 500.000 (50.000.000 sen)
        $this->assertSame(50000000, $balances['101']['saldo_sen']);
    }

    public function test_payment_still_fails_when_auto_costs_use_different_empty_account(): void
    {
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Budi',
            'no_telp' => '08123456789',
            'alamat' => 'Denpasar',
        ]);

        $work = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202611-002',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2026-11-20',
            'alamat_pekerjaan' => 'Jl. Raya Denpasar',
            'nilai_jasa' => 1000000,
            'status' => 'Dipesan',
        ]);

        $this->expectException(ValidationException::class);

        app(PembayaranService::class)->store([
            'pekerjaan_id' => $work->id_pekerjaan,
            'tanggal_pembayaran' => '2026-11-20',
            'nominal_pembayaran' => '1000000',
            'kode_akun_penerimaan' => '102',
            'kode_akun_biaya' => '101',
            'keterangan' => 'Masuk ke bank, biaya dari kas kosong',
        ], UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'));
    }
}
