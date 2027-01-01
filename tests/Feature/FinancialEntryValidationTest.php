<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PendanaanService;
use App\Services\PengeluaranService;
use Database\Seeders\CoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;

class FinancialEntryValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoaSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'admin-test']));
    }

    public function test_expense_normalizes_grouped_amount_and_requires_description_and_valid_proof(): void
    {
        $this->mock(PengeluaranService::class, function ($mock): void {
            $mock->shouldReceive('store')
                ->once()
                ->with(
                    Mockery::on(fn (array $data): bool => $data['kode_coa_beban'] === '502'
                        && (float) $data['nominal_pengeluaran'] === 1500000.0
                        && $data['keterangan'] === 'Perawatan berkala truk tangki'),
                    Mockery::type(UploadedFile::class),
                );
        });

        $this->post(route('admin.pengeluaran.store'), [
            'tanggal_pengeluaran' => '2026-12-03',
            'kode_coa_beban' => '502',
            'nominal_pengeluaran' => '1.500.000',
            'kode_akun_sumber' => '102',
            'keterangan' => 'Perawatan berkala truk tangki',
            'bukti_pengeluaran' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.pengeluaran.index'));
    }

    public function test_expense_without_description_or_with_invalid_coa_is_rejected(): void
    {
        $this->from(route('admin.pengeluaran.index'))
            ->post(route('admin.pengeluaran.store'), [
                'tanggal_pengeluaran' => '2026-12-03',
                'kode_coa_beban' => '502',
                'nominal_pengeluaran' => '100000',
                'kode_akun_sumber' => '101',
                'keterangan' => '',
                'bukti_pengeluaran' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('keterangan');

        $this->from(route('admin.pengeluaran.index'))
            ->post(route('admin.pengeluaran.store'), [
                'tanggal_pengeluaran' => '2026-12-03',
                'kode_coa_beban' => '401',
                'nominal_pengeluaran' => '100000',
                'kode_akun_sumber' => '101',
                'keterangan' => 'Akun tidak diizinkan',
                'bukti_pengeluaran' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('kode_coa_beban');
    }

    public function test_principal_and_interest_repayment_are_allowed_funding_types(): void
    {
        $this->mock(PendanaanService::class, function ($mock): void {
            $mock->shouldReceive('store')
                ->once()
                ->with(
                    Mockery::on(fn (array $data): bool => $data['jenis_transaksi'] === 'Pembayaran Pokok Pinjaman'
                        && $data['kode_akun_kas_bank'] === '101'
                        && (float) $data['nominal_transaksi'] === 750000.0),
                    Mockery::type(UploadedFile::class),
                );
            $mock->shouldReceive('store')
                ->once()
                ->with(
                    Mockery::on(fn (array $data): bool => $data['jenis_transaksi'] === 'Pembayaran Bunga Pinjaman'
                        && $data['kode_akun_kas_bank'] === '102'
                        && (float) $data['nominal_transaksi'] === 125000.0),
                    Mockery::type(UploadedFile::class),
                );
        });

        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-03',
            'jenis_transaksi' => 'Pembayaran Pokok Pinjaman',
            'nominal_transaksi' => '750.000',
            'kode_akun_kas_bank' => '101',
            'bukti_transaksi' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.pendanaan.index'));

        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-03',
            'jenis_transaksi' => 'Pembayaran Bunga',
            'nominal_transaksi' => '125.000',
            'kode_akun_kas_bank' => '102',
            'bukti_transaksi' => UploadedFile::fake()->create('bunga.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.pendanaan.index'));
    }

    public function test_funding_and_expense_allow_optional_proof_but_reject_invalid_mime(): void
    {
        $this->mock(PendanaanService::class, function ($mock): void {
            $mock->shouldReceive('store')
                ->once()
                ->with(
                    Mockery::on(fn (array $data): bool => $data['jenis_transaksi'] === 'Tambahan Modal Pemilik'
                        && $data['kode_akun_kas_bank'] === '102'
                        && (float) $data['nominal_transaksi'] === 1000000.0),
                    null,
                );
        });

        $this->from(route('admin.pendanaan.index'))->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-03',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => '1000000',
            'kode_akun_kas_bank' => '102',
        ])->assertRedirect(route('admin.pendanaan.index'));

        $this->from(route('admin.pendanaan.index'))->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-03',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => '1000000',
            'kode_akun_kas_bank' => '102',
            'bukti_transaksi' => UploadedFile::fake()->create('script.exe', 100, 'application/x-msdownload'),
        ])->assertSessionHasErrors('bukti_transaksi');
    }
}
