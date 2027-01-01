<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use App\Models\Pekerjaan;
use App\Models\Pelanggan;
use App\Models\User;
use App\Services\JurnalService;
use App\Services\KeuanganService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SipkbsSyncVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_coa_seeder_seeds_exact_seven_fixed_accounts(): void
    {
        $accounts = Coa::query()->orderBy('kode_coa')->get();

        $this->assertCount(7, $accounts);
        $this->assertSame(['101', '102', '201', '301', '401', '501', '502'], $accounts->pluck('kode_coa')->all());

        $bank = $accounts->firstWhere('kode_coa', '102');
        $this->assertSame('Bank', $bank->nama_akun);
        $this->assertSame('Bank Operasional', $bank->nama_tampil);

        $this->assertSame('Beban Langsung', $accounts->firstWhere('kode_coa', '501')->nama_akun);
        $this->assertSame('Beban Operasional', $accounts->firstWhere('kode_coa', '502')->nama_akun);
    }

    public function test_pelanggan_crud_and_delete_protection_when_linked_to_pekerjaan(): void
    {
        $this->get(route('admin.pelanggan.index'))->assertOk();
        $this->get(route('admin.pelanggan.create'))->assertOk();

        $this->post(route('admin.pelanggan.store'), [
            'nama_pelanggan' => 'Hotel Sanur Indah',
            'no_telp' => '081234567890',
            'alamat' => 'Jl. Danau Tamblingan No. 10, Sanur',
        ])->assertRedirect(route('admin.pelanggan.index'));

        $pelanggan = Pelanggan::query()->where('nama_pelanggan', 'Hotel Sanur Indah')->firstOrFail();

        $this->get(route('admin.pelanggan.edit', $pelanggan))->assertOk();
        $this->put(route('admin.pelanggan.update', $pelanggan), [
            'nama_pelanggan' => 'Hotel Sanur Indah Baru',
            'no_telp' => '081299998888',
            'alamat' => 'Jl. Danau Tamblingan No. 12, Sanur',
        ])->assertRedirect(route('admin.pelanggan.index'));

        $this->assertSame('Hotel Sanur Indah Baru', $pelanggan->fresh()->nama_pelanggan);

        // Buat pekerjaan terkait pelanggan ini
        Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202612-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2026-12-10',
            'alamat_pekerjaan' => 'Area Dapur Hotel Sanur',
            'nilai_jasa' => 2000000,
            'status' => 'Dipesan',
        ]);

        // Penghapusan pelanggan yang masih punya pekerjaan harus ditolak dengan pesan jelas
        $this->from(route('admin.pelanggan.index'))
            ->delete(route('admin.pelanggan.destroy', $pelanggan))
            ->assertRedirect(route('admin.pelanggan.index'))
            ->assertSessionHasErrors('pelanggan');

        $this->assertDatabaseHas('pelanggan', ['id_pelanggan' => $pelanggan->id_pelanggan]);

        // Pelanggan tanpa pekerjaan dapat dihapus
        $pelangganBebas = Pelanggan::query()->create([
            'nama_pelanggan' => 'Pelanggan Sementara',
            'no_telp' => '08111111111',
            'alamat' => 'Denpasar',
        ]);

        $this->delete(route('admin.pelanggan.destroy', $pelangganBebas))
            ->assertRedirect(route('admin.pelanggan.index'));

        $this->assertDatabaseMissing('pelanggan', ['id_pelanggan' => $pelangganBebas->id_pelanggan]);
    }

    public function test_pekerjaan_requires_alamat_pekerjaan_and_positive_nilai_jasa(): void
    {
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Villa Ubud',
            'no_telp' => '08123456000',
            'alamat' => 'Ubud',
        ]);

        $this->from(route('admin.pekerjaan.create'))
            ->post(route('admin.pekerjaan.store'), [
                'pelanggan_id' => $pelanggan->id_pelanggan,
                'tanggal_pekerjaan' => '2026-12-12',
                'alamat_pekerjaan' => '',
                'nilai_jasa' => 0,
            ])
            ->assertSessionHasErrors(['alamat_pekerjaan', 'nilai_jasa']);
    }

    public function test_payment_rejects_exe_upload_and_duplicate_payment_and_creates_two_atomic_journals(): void
    {
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Restoran Jimbaran',
            'no_telp' => '08123456111',
            'alamat' => 'Jimbaran',
        ]);

        $work = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202612-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2026-12-05',
            'alamat_pekerjaan' => 'Jl. Pantai Jimbaran',
            'nilai_jasa' => 1000000,
            'status' => 'Dipesan',
        ]);

        // Tolak file .exe
        $this->from(route('admin.pembayaran.index'))
            ->post(route('admin.pembayaran.store'), [
                'pekerjaan_id' => $work->id_pekerjaan,
                'tanggal_pembayaran' => '2026-12-05',
                'nominal_pembayaran' => '1000000',
                'metode_pembayaran' => 'Tunai',
                'kode_akun_penerimaan' => '101',
                'kode_akun_biaya' => '101',
                'bukti_pembayaran' => UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('bukti_pembayaran');

        // Pembayaran penuh berhasil
        $this->post(route('admin.pembayaran.store'), [
            'pekerjaan_id' => $work->id_pekerjaan,
            'tanggal_pembayaran' => '2026-12-05',
            'nominal_pembayaran' => '1000000',
            'metode_pembayaran' => 'Tunai',
            'kode_akun_penerimaan' => '101',
            'kode_akun_biaya' => '101',
            'bukti_pembayaran' => UploadedFile::fake()->create('kwitansi.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.pembayaran.index'));

        $this->assertSame('Selesai', $work->fresh()->status);

        // Tolak pembayaran ganda pada pekerjaan yang sama
        $this->from(route('admin.pembayaran.index'))
            ->post(route('admin.pembayaran.store'), [
                'pekerjaan_id' => $work->id_pekerjaan,
                'tanggal_pembayaran' => '2026-12-05',
                'nominal_pembayaran' => '1000000',
                'metode_pembayaran' => 'Tunai',
                'kode_akun_penerimaan' => '101',
                'kode_akun_biaya' => '101',
                'bukti_pembayaran' => UploadedFile::fake()->create('kwitansi2.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('pekerjaan_id');

        $this->assertDatabaseCount('pembayaran', 1);
        $this->assertDatabaseCount('biaya_otomatis_pembayaran', 3);
        $this->assertDatabaseCount('jurnal_umum', 2);

        $jurnalPendapatan = JurnalUmum::query()->where('jenis_jurnal', 'Pendapatan')->with('details.coa')->firstOrFail();
        $jurnalBiaya = JurnalUmum::query()->where('jenis_jurnal', 'Biaya Otomatis')->with('details.coa')->firstOrFail();

        $this->assertSame('Pembayaran', $jurnalPendapatan->sumber_transaksi);
        $this->assertSame('Pembayaran', $jurnalBiaya->sumber_transaksi);

        // Jurnal 1: Debit 101 = 1.000.000, Kredit 401 = 1.000.000
        $this->assertEquals(1000000.0, (float) $jurnalPendapatan->details->firstWhere('coa.kode_coa', '101')->nominal_debit);
        $this->assertEquals(1000000.0, (float) $jurnalPendapatan->details->firstWhere('coa.kode_coa', '401')->nominal_kredit);

        // Jurnal 2: Debit 501 = 500.000 (300k + 50k + 150k), Kredit 101 = 500.000
        $this->assertEquals(500000.0, (float) $jurnalBiaya->details->firstWhere('coa.kode_coa', '501')->nominal_debit);
        $this->assertEquals(500000.0, (float) $jurnalBiaya->details->firstWhere('coa.kode_coa', '101')->nominal_kredit);
    }

    public function test_jurnal_service_enforces_strict_accounting_validations(): void
    {
        $service = app(JurnalService::class);

        // Kurang dari 2 baris
        try {
            $service->createJournal('Pengeluaran', 901, '2026-12-01', 'Satu baris', [
                ['coa' => '502', 'debit' => 100000, 'credit' => 0],
            ]);
            $this->fail('Should reject journal with fewer than 2 lines.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('minimal dua baris', $e->getMessage());
        }

        // Nilai negatif
        try {
            $service->createJournal('Pengeluaran', 902, '2026-12-01', 'Negatif', [
                ['coa' => '502', 'debit' => -10000, 'credit' => 0],
                ['coa' => '101', 'debit' => 0, 'credit' => -10000],
            ]);
            $this->fail('Should reject negative debit/credit.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('negatif', $e->getMessage());
        }

        // Debit dan kredit terisi sekaligus dalam satu baris
        try {
            $service->createJournal('Pengeluaran', 903, '2026-12-01', 'Ganda satu baris', [
                ['coa' => '502', 'debit' => 10000, 'credit' => 10000],
                ['coa' => '101', 'debit' => 0, 'credit' => 10000],
            ]);
            $this->fail('Should reject line with both debit and credit filled.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tepat salah satu sisi', $e->getMessage());
        }

        // Tidak seimbang
        try {
            $service->createJournal('Pengeluaran', 904, '2026-12-01', 'Tidak seimbang', [
                ['coa' => '502', 'debit' => 100000, 'credit' => 0],
                ['coa' => '101', 'debit' => 0, 'credit' => 90000],
            ]);
            $this->fail('Should reject unbalanced journal.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tidak seimbang', $e->getMessage());
        }

        // Jurnal valid + cegah duplikasi untuk (sumber_transaksi, sumber_transaksi_id) yang sama
        $service->createJournal('Pengeluaran', 905, '2026-12-01', 'Valid pertama', [
            ['coa' => '502', 'debit' => 50000, 'credit' => 0],
            ['coa' => '101', 'debit' => 0, 'credit' => 50000],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Jurnal ganda');

        $service->createJournal('Pengeluaran', 905, '2026-12-01', 'Duplikat', [
            ['coa' => '502', 'debit' => 50000, 'credit' => 0],
            ['coa' => '101', 'debit' => 0, 'credit' => 50000],
        ]);
    }

    public function test_full_financial_cycle_and_all_four_reports_and_exports_are_accurate(): void
    {
        $kas = Coa::query()->where('kode_coa', '101')->firstOrFail();
        $bank = Coa::query()->where('kode_coa', '102')->firstOrFail();

        // 1. Tambahan Modal Rp5.000.000 ke Kas Tunai (101) — tidak boleh masuk Laba Rugi
        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-01',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => '5000000',
            'kode_akun_kas_bank' => '101',
            'keterangan' => 'Modal awal usaha',
            'bukti_transaksi' => UploadedFile::fake()->create('modal.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.pendanaan.index'));

        // 2. Penerimaan Pinjaman Bank Rp3.000.000 ke Bank Operasional (102) — tidak boleh masuk Laba Rugi
        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-02',
            'jenis_transaksi' => 'Penerimaan Pinjaman Bank',
            'nominal_transaksi' => '3000000',
            'kode_akun_kas_bank' => '102',
            'keterangan' => 'Pinjaman modal kerja',
            'bukti_transaksi' => UploadedFile::fake()->create('pinjaman.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.pendanaan.index'));

        // 3. Pekerjaan & Pembayaran Rp2.000.000 ke Bank (102), biaya otomatis 1 invoice Rp800.000 (600k + 50k + 150k) dari Kas (101)
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'PT Bali Bersih',
            'no_telp' => '08123456789',
            'alamat' => 'Denpasar',
        ]);

        $workSelesai = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202612-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2026-12-05',
            'alamat_pekerjaan' => 'Kawasan Industri Denpasar',
            'nilai_jasa' => 2000000,
            'status' => 'Dipesan',
        ]);

        // Pekerjaan Dipesan (belum dibayar) — tidak boleh muncul di Laporan Profitabilitas Pekerjaan
        Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202612-002',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2026-12-06',
            'alamat_pekerjaan' => 'Kuta',
            'nilai_jasa' => 1500000,
            'status' => 'Dipesan',
        ]);

        $this->post(route('admin.pembayaran.store'), [
            'pekerjaan_id' => $workSelesai->id_pekerjaan,
            'tanggal_pembayaran' => '2026-12-05',
            'nominal_pembayaran' => '2000000',
            'metode_pembayaran' => 'Transfer',
            'kode_akun_penerimaan' => '102',
            'kode_akun_biaya' => '101',
            'bukti_pembayaran' => UploadedFile::fake()->create('bayar.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.pembayaran.index'));

        // 4. Pengeluaran Manual: Beban Langsung (501) Rp200.000 & Beban Operasional (502) Rp300.000
        $this->post(route('admin.pengeluaran.store'), [
            'tanggal_pengeluaran' => '2026-12-07',
            'kode_coa_beban' => '501',
            'nominal_pengeluaran' => '200000',
            'kode_akun_sumber' => '101',
            'keterangan' => 'Pembelian selang cadangan armada',
            'bukti_pengeluaran' => UploadedFile::fake()->create('selang.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.pengeluaran.index'));

        $this->post(route('admin.pengeluaran.store'), [
            'tanggal_pengeluaran' => '2026-12-08',
            'kode_coa_beban' => '502',
            'nominal_pengeluaran' => '300000',
            'kode_akun_sumber' => '102',
            'keterangan' => 'Listrik dan internet kantor',
            'bukti_pengeluaran' => UploadedFile::fake()->create('listrik.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.pengeluaran.index'));

        // 5. Pembayaran Pokok Rp1.000.000 (bukan beban) & Bunga Rp100.000 (Beban Operasional 502) dari Bank (102)
        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-09',
            'jenis_transaksi' => 'Pembayaran Pokok Pinjaman',
            'nominal_transaksi' => '1000000',
            'kode_akun_kas_bank' => '102',
            'keterangan' => 'Cicilan pokok bulan Desember',
            'bukti_transaksi' => UploadedFile::fake()->create('pokok.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.pendanaan.index'));

        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-09',
            'jenis_transaksi' => 'Pembayaran Bunga Pinjaman',
            'nominal_transaksi' => '100000',
            'kode_akun_kas_bank' => '102',
            'keterangan' => 'Bunga pinjaman bulan Desember',
            'bukti_transaksi' => UploadedFile::fake()->create('bunga.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.pendanaan.index'));

        // 6. Transfer Dana Rp1.000.000 dari Kas Tunai (101) ke Bank Operasional (102) — tidak masuk Laba Rugi
        $this->post(route('admin.transfer.store'), [
            'tanggal_transfer' => '2026-12-10',
            'akun_asal_id' => $kas->id_coa,
            'akun_tujuan_id' => $bank->id_coa,
            'nominal' => '1000000',
            'keterangan' => 'Setoran kas ke bank',
            'bukti_transaksi' => UploadedFile::fake()->create('setor.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.transfer.index'));

        // Verifikasi semua jurnal seimbang (Total Debit === Total Kredit)
        $totalDebit = (float) JurnalDetail::query()->sum('nominal_debit');
        $totalKredit = (float) JurnalDetail::query()->sum('nominal_kredit');
        $this->assertEquals($totalDebit, $totalKredit);

        $keuangan = app(KeuanganService::class);

        // Verifikasi 1: Laporan Laba Rugi
        // Pendapatan (401) = 2.000.000
        // Beban Langsung (501) = 800.000 (biaya otomatis) + 200.000 (manual) = 1.000.000
        // Laba Kotor = 1.000.000
        // Beban Operasional (502) = 300.000 (manual) + 100.000 (bunga pinjaman) = 400.000
        // Laba Bersih = 600.000
        $labaRugi = $keuangan->getLabaRugi('2026-12-01', '2026-12-31');
        $this->assertEquals(2000000.0, $labaRugi['total_pendapatan']);
        $this->assertEquals(1000000.0, $labaRugi['total_beban_langsung']);
        $this->assertEquals(1000000.0, $labaRugi['laba_kotor']);
        $this->assertEquals(400000.0, $labaRugi['total_beban_operasional']);
        $this->assertEquals(600000.0, $labaRugi['laba_bersih']);

        // Verifikasi 2: Neraca / Posisi Keuangan
        // Kas 101 = 5.000.000 - 800.000 - 200.000 - 1.000.000 = 3.000.000
        // Bank 102 = 3.000.000 + 2.000.000 - 300.000 - 1.000.000 - 100.000 + 1.000.000 = 4.600.000
        // Total Aset = 7.600.000
        // Liabilitas 201 = 3.000.000 - 1.000.000 = 2.000.000
        // Ekuitas = 5.000.000 (Modal 301) + 600.000 (Laba Berjalan) = 5.600.000
        // Liabilitas + Ekuitas = 7.600.000 === Total Aset!
        $neraca = $keuangan->getNeraca('2026-12-31');
        $this->assertEquals(7600000.0, $neraca['total_aset']);
        $this->assertEquals(2000000.0, $neraca['total_liabilitas']);
        $this->assertEquals(5600000.0, $neraca['total_ekuitas']);
        $this->assertEquals(7600000.0, $neraca['total_liabilitas_ekuitas']);
        $this->assertTrue($neraca['seimbang']);

        // Verifikasi 3: Laporan Arus Kas
        $arusKas = $keuangan->getArusKas('2026-12-01', '2026-12-31');
        $this->assertEquals(10000000.0, $arusKas['uang_masuk']); // 5jt modal + 3jt pinjaman + 2jt jasa
        $this->assertEquals(2400000.0, $arusKas['uang_keluar']); // 1jt beban langsung + 400k beban ops + 1jt pokok
        $this->assertEquals(7600000.0, $arusKas['saldo_akhir']); // Sama persis dengan 101 + 102!
        $this->assertEquals($neraca['total_aset'], $arusKas['saldo_akhir']);

        // Verifikasi 4: Laporan Profitabilitas Pekerjaan (hanya pekerjaan Selesai)
        $profitabilitas = $keuangan->getProfitabilitasPekerjaan('2026-12-01', '2026-12-31');
        $this->assertCount(1, $profitabilitas['items']);
        $this->assertSame('PKJ-202612-001', $profitabilitas['items'][0]['kode_pekerjaan']);
        $this->assertEquals(2000000.0, $profitabilitas['items'][0]['nilai_jasa']);
        $this->assertEquals(800000.0, $profitabilitas['items'][0]['total_biaya']);
        $this->assertEquals(1200000.0, $profitabilitas['items'][0]['margin_bersih']);

        // Verifikasi seluruh halaman UI, Dashboard, Riwayat, Jurnal Umum, dan 4 Laporan + PDF & Excel
        $params = ['tanggal_awal' => '2026-12-01', 'tanggal_akhir' => '2026-12-31'];
        $this->get(route('admin.index'))->assertOk();
        $this->get(route('admin.transfer.index'))->assertOk()->assertSee('Setoran kas ke bank');
        $this->get(route('admin.riwayat.index'))->assertOk()->assertSee('Setoran kas ke bank');
        $this->get(route('admin.jurnal.index'))->assertOk()->assertSee('Jurnal Seimbang');

        $this->get(route('admin.laporan.laba-rugi', $params))->assertOk()->assertSee('LABA KOTOR')->assertSee('Rp1.000.000')->assertSee('Rp600.000');
        $this->get(route('admin.laporan.posisi-keuangan', $params))->assertOk()->assertSee('Neraca Seimbang')->assertSee('Rp7.600.000');
        $this->get(route('admin.laporan.arus-kas', $params))->assertOk()->assertSee('Rp7.600.000');
        $this->get(route('admin.laporan.profitabilitas-pekerjaan', $params))->assertOk()->assertSee('PKJ-202612-001')->assertDontSee('PKJ-202612-002')->assertSee('Rp1.200.000');

        foreach (['laba-rugi', 'posisi-keuangan', 'arus-kas', 'profitabilitas-pekerjaan'] as $tab) {
            $pdfResponse = $this->get(route('admin.laporan.export.pdf', array_merge($params, ['tab' => $tab])))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

            $excelResponse = $this->get(route('admin.laporan.export.excel', array_merge($params, ['tab' => $tab])))
                ->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->assertStringStartsWith('PK', $excelResponse->getContent());
        }
    }
}
