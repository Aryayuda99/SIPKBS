<?php

namespace Tests\Feature;

use App\Models\BiayaOtomatisPembayaran;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use App\Models\Pekerjaan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportBukuKasCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $tempCsvPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->tempCsvPath = storage_path('app/test_import_buku_kas_'.uniqid().'.csv');
    }

    protected function tearDown(): void
    {
        if (is_file($this->tempCsvPath)) {
            unlink($this->tempCsvPath);
        }

        parent::tearDown();
    }

    public function test_imports_csv_with_bom_actual_historical_costs_and_balanced_journals(): void
    {
        $csv = "\xEF\xBB\xBF"
            ."tanggal,tipe,nama_pelanggan,alamat,nominal,biaya_pembuangan,uang_makan,upah_pekerja,akun_kas,keterangan\n"
            ."2026-01-02,pengeluaran,SPBU,Operasional,250000,0,0,0,101,Pembelian BBM Solar\n"
            ."2026-01-02,pekerjaan,Waran,Umadui,450000,75000,25000,45000,101,Jasa kuras limbah\n"
            ."2026-01-02,pekerjaan,Waran,Umadui Cabang 2,800000,75000,0,87000,101,Jasa kuras limbah\n"
            ."2026-02-01,pekerjaan,Bloo Lagoon,Jl. Silayukti Padangbay,600000,100000,50000,120000,101,Jasa kuras limbah\n";

        file_put_contents($this->tempCsvPath, $csv);

        $this->artisan('sipkbs:import-kas', ['file' => $this->tempCsvPath])
            ->expectsOutputToContain('SEIMBANG (Selisih Rp0)')
            ->assertSuccessful();

        $admin = User::query()->where('username', 'admin')->firstOrFail();

        // Pelanggan deduplicated via firstOrCreate
        $this->assertSame(2, Pelanggan::query()->count());
        $waran = Pelanggan::query()->where('nama_pelanggan', 'Waran')->firstOrFail();
        $this->assertSame('Umadui', $waran->alamat);
        $this->assertSame('-', $waran->no_telp);

        // Pekerjaan monthly sequence codes PKJ-YYYYMM-XXX
        $codes = Pekerjaan::query()->orderBy('id_pekerjaan')->pluck('kode_pekerjaan')->all();
        $this->assertSame(['PKJ-202601-001', 'PKJ-202601-002', 'PKJ-202602-001'], $codes);
        $this->assertTrue(Pekerjaan::query()->where('status', '!=', 'Selesai')->doesntExist());

        // Pembayaran & created_by
        $this->assertSame(3, Pembayaran::query()->count());
        $firstPayment = Pembayaran::query()->orderBy('id_pembayaran')->firstOrFail();
        $this->assertSame('Tunai', $firstPayment->metode_pembayaran);
        $this->assertSame('101', $firstPayment->kode_akun_penerimaan);
        $this->assertNull($firstPayment->bukti_pembayaran);
        $this->assertSame($admin->id, $firstPayment->created_by);

        // Biaya otomatis uses ACTUAL CSV values (not default 30% / 50k / 150k)
        $firstBiaya = BiayaOtomatisPembayaran::query()
            ->where('id_pembayaran', $firstPayment->id_pembayaran)
            ->pluck('nominal_biaya', 'jenis_biaya')
            ->map(fn ($v): float => (float) $v)
            ->all();

        $this->assertSame([
            'Upah Pekerja' => 45000.0,
            'Uang Makan' => 25000.0,
            'Pembuangan Limbah' => 75000.0,
        ], $firstBiaya);

        // Second payment has uang_makan = 0 stored cleanly
        $secondPayment = Pembayaran::query()->orderBy('id_pembayaran')->skip(1)->firstOrFail();
        $secondUangMakan = BiayaOtomatisPembayaran::query()
            ->where('id_pembayaran', $secondPayment->id_pembayaran)
            ->where('jenis_biaya', 'Uang Makan')
            ->firstOrFail();
        $this->assertSame(0.0, (float) $secondUangMakan->nominal_biaya);

        // Pengeluaran stored even when appearing before pemasukan (no negative balance block)
        $this->assertSame(1, Pengeluaran::query()->count());
        $expense = Pengeluaran::query()->firstOrFail();
        $this->assertSame('501', $expense->kode_coa_beban);
        $this->assertSame('101', $expense->kode_akun_sumber);
        $this->assertSame(250000.0, (float) $expense->nominal_pengeluaran);
        $this->assertSame($admin->id, $expense->created_by);

        // Journals: 3 pendapatan + 3 biaya otomatis + 1 pengeluaran = 7 journals, 14 detail lines
        $this->assertSame(7, JurnalUmum::query()->count());
        $this->assertSame(14, JurnalDetail::query()->count());
        $this->assertTrue(JurnalUmum::query()->where('created_by', '!=', $admin->id)->doesntExist());

        $totalDebit = (float) JurnalDetail::query()->sum('nominal_debit');
        $totalKredit = (float) JurnalDetail::query()->sum('nominal_kredit');
        $this->assertSame($totalDebit, $totalKredit);
        // Pendapatan: 450k + 800k + 600k = 1,850,000
        // Biaya Otomatis: 145k + 162k + 270k = 577,000
        // Pengeluaran: 250,000
        // Total Debit = Total Kredit = 2,677,000
        $this->assertSame(2677000.0, $totalDebit);
    }

    public function test_fresh_option_clears_existing_transactions_before_reimporting(): void
    {
        $csv = "tanggal,tipe,nama_pelanggan,alamat,nominal,biaya_pembuangan,uang_makan,upah_pekerja,akun_kas,keterangan\n"
            ."2026-01-02,pekerjaan,Waran,Umadui,450000,75000,25000,45000,101,Jasa kuras limbah\n"
            ."2026-01-03,pengeluaran,SPBU,Operasional,200000,0,0,0,101,Pembelian BBM Solar\n";

        file_put_contents($this->tempCsvPath, $csv);

        $this->artisan('sipkbs:import-kas', ['file' => $this->tempCsvPath])->assertSuccessful();
        $this->assertSame(1, Pekerjaan::query()->count());
        $this->assertSame(1, Pengeluaran::query()->count());

        $this->artisan('sipkbs:import-kas', ['file' => $this->tempCsvPath, '--fresh' => true])->assertSuccessful();
        $this->assertSame(1, Pekerjaan::query()->count());
        $this->assertSame(1, Pengeluaran::query()->count());
        $this->assertSame('PKJ-202601-001', Pekerjaan::query()->firstOrFail()->kode_pekerjaan);
        $this->assertSame(3, JurnalUmum::query()->count());
    }
}
