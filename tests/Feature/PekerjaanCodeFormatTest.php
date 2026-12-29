<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use App\Models\Pekerjaan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\User;
use Database\Seeders\CoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PekerjaanCodeFormatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['username' => 'admin-test']));
    }

    public function test_store_generates_monthly_sequence_code_and_does_not_create_journals(): void
    {
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Budi Santoso',
            'no_telp' => '08123456789',
            'alamat' => 'Denpasar',
        ]);

        $this->post(route('admin.pekerjaan.store'), [
            'pelanggan_id' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-06-16',
            'alamat_pekerjaan' => 'Jl. Bypass Ngurah Rai',
            'nilai_jasa' => 750000,
        ])->assertRedirect(route('admin.pekerjaan.index'));

        $this->post(route('admin.pekerjaan.store'), [
            'pelanggan_id' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-06-20',
            'alamat_pekerjaan' => 'Jl. Sanur',
            'nilai_jasa' => 850000,
        ])->assertRedirect(route('admin.pekerjaan.index'));

        $this->post(route('admin.pekerjaan.store'), [
            'pelanggan_id' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-04-09',
            'alamat_pekerjaan' => 'Jl. Ubud',
            'nilai_jasa' => 1000000,
        ])->assertRedirect(route('admin.pekerjaan.index'));

        $codes = Pekerjaan::query()
            ->orderBy('id_pekerjaan')
            ->pluck('kode_pekerjaan')
            ->all();

        $this->assertSame([
            'PKJ-202506-001',
            'PKJ-202506-002',
            'PKJ-202504-001',
        ], $codes);

        $this->assertDatabaseCount('jurnal_umum', 0);
        $this->assertDatabaseCount('biaya_otomatis_pembayaran', 0);
    }

    public function test_store_continues_from_highest_monthly_sequence_after_deletion(): void
    {
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Ketut Wijaya',
            'no_telp' => '08123456780',
            'alamat' => 'Badung',
        ]);

        $first = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202506-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-06-16',
            'alamat_pekerjaan' => 'Lokasi 1',
            'nilai_jasa' => 500000,
            'status' => 'Dipesan',
        ]);

        Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202506-002',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-06-18',
            'alamat_pekerjaan' => 'Lokasi 2',
            'nilai_jasa' => 600000,
            'status' => 'Dipesan',
        ]);

        $first->delete();

        $this->post(route('admin.pekerjaan.store'), [
            'pelanggan_id' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-06-25',
            'alamat_pekerjaan' => 'Lokasi 3',
            'nilai_jasa' => 700000,
        ])->assertRedirect(route('admin.pekerjaan.index'));

        $this->assertDatabaseHas('pekerjaan', [
            'kode_pekerjaan' => 'PKJ-202506-003',
            'alamat_pekerjaan' => 'Lokasi 3',
        ]);
    }

    public function test_update_regenerates_code_only_when_month_or_year_changes(): void
    {
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Made Sari',
            'no_telp' => '08123456781',
            'alamat' => 'Gianyar',
        ]);

        $work = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202506-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-06-16',
            'alamat_pekerjaan' => 'Lokasi Awal',
            'nilai_jasa' => 750000,
            'status' => 'Dipesan',
        ]);

        $this->put(route('admin.pekerjaan.update', $work), [
            'tanggal_pekerjaan' => '2025-06-25',
            'alamat_pekerjaan' => 'Lokasi Awal',
            'nilai_jasa' => 900000,
            'keterangan' => 'Penyesuaian jadwal dalam bulan yang sama',
        ])->assertRedirect(route('admin.pekerjaan.index'));

        $this->assertSame('PKJ-202506-001', $work->fresh()->kode_pekerjaan);

        $this->put(route('admin.pekerjaan.update', $work), [
            'tanggal_pekerjaan' => '2025-04-09',
            'alamat_pekerjaan' => 'Lokasi Awal',
            'nilai_jasa' => 900000,
            'keterangan' => 'Reschedule lintas bulan',
        ])->assertRedirect(route('admin.pekerjaan.index'));

        $this->assertSame('PKJ-202504-001', $work->fresh()->kode_pekerjaan);
    }

    public function test_data_migration_reformats_codes_to_monthly_sequence_and_syncs_journals(): void
    {
        $this->seed(CoaSeeder::class);

        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Nyoman Putra',
            'no_telp' => '08123456782',
            'alamat' => 'Tabanan',
        ]);

        $work1 = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-2025-0616001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-06-16',
            'alamat_pekerjaan' => 'Lokasi A',
            'nilai_jasa' => 750000,
            'status' => 'Selesai',
        ]);

        $work2 = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-2025-0620001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-06-20',
            'alamat_pekerjaan' => 'Lokasi B',
            'nilai_jasa' => 800000,
            'status' => 'Dipesan',
        ]);

        $work3 = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-2025-0409001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2025-04-09',
            'alamat_pekerjaan' => 'Lokasi C',
            'nilai_jasa' => 1000000,
            'status' => 'Dipesan',
        ]);

        $pembayaran = Pembayaran::query()->create([
            'id_pekerjaan' => $work1->id_pekerjaan,
            'tanggal_pembayaran' => '2025-06-16 10:00:00',
            'nominal_pembayaran' => 750000,
            'metode_pembayaran' => 'Tunai',
            'kode_akun_penerimaan' => '101',
            'bukti_pembayaran' => 'bukti/test.pdf',
        ]);

        $jurnal = JurnalUmum::query()->create([
            'nomor_jurnal' => 'JRN-20250616-TEST01',
            'tanggal_jurnal' => '2025-06-16',
            'keterangan' => 'Penerimaan dan biaya otomatis pekerjaan PKJ-2025-0616001',
            'sumber_transaksi' => 'Pembayaran',
            'sumber_transaksi_id' => $pembayaran->id_pembayaran,
            'jenis_jurnal' => 'Pendapatan',
            'id_pembayaran' => $pembayaran->id_pembayaran,
        ]);

        $coaKas = Coa::query()->where('kode_coa', '101')->firstOrFail();
        $detail = JurnalDetail::query()->create([
            'id_jurnal' => $jurnal->id_jurnal,
            'id_coa' => $coaKas->id_coa,
            'nominal_debit' => 750000,
            'nominal_kredit' => 0,
            'keterangan' => 'Penerimaan pekerjaan PKJ-2025-0616001',
        ]);

        $migration = require database_path('migrations/2026_12_16_010000_reformat_kode_pekerjaan_to_monthly_sequence.php');
        $migration->up();

        $this->assertSame('PKJ-202506-001', $work1->fresh()->kode_pekerjaan);
        $this->assertSame('PKJ-202506-002', $work2->fresh()->kode_pekerjaan);
        $this->assertSame('PKJ-202504-001', $work3->fresh()->kode_pekerjaan);
        $this->assertSame('Penerimaan dan biaya otomatis pekerjaan PKJ-202506-001', $jurnal->fresh()->keterangan);
        $this->assertSame('Penerimaan pekerjaan PKJ-202506-001', $detail->fresh()->keterangan);
    }
}
