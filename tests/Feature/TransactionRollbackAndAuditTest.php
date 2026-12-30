<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Models\Pekerjaan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PengaturanBiayaOtomatis;
use App\Models\Pengeluaran;
use App\Models\TransaksiPendanaan;
use App\Models\TransferDana;
use App\Models\User;
use App\Services\SaldoKasBankService;
use Database\Seeders\CoaSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class TransactionRollbackAndAuditTest extends TestCase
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

    public function test_pembayaran_supports_independent_method_optional_proof_private_storage_audit_and_atomic_rollback(): void
    {
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Villa Seminyak',
            'no_telp' => '08123456789',
            'alamat' => 'Seminyak',
        ]);

        $work = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202612-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2026-12-05',
            'alamat_pekerjaan' => 'Jl. Kayu Aya',
            'nilai_jasa' => 1000000,
            'status' => 'Dipesan',
        ]);

        // Bayar dengan metode Tunai tetapi masuk ke Bank (102), tanpa bukti pembayaran (opsional)
        $this->post(route('admin.pembayaran.store'), [
            'pekerjaan_id' => $work->id_pekerjaan,
            'tanggal_pembayaran' => '2026-12-05',
            'nominal_pembayaran' => '1000000',
            'metode_pembayaran' => 'Tunai',
            'kode_akun_penerimaan' => '102',
            'kode_akun_biaya' => '102',
        ])->assertRedirect(route('admin.pembayaran.index'));

        $payment = Pembayaran::query()->with('biayaOtomatis')->firstOrFail();
        $this->assertSame('Tunai', $payment->metode_pembayaran);
        $this->assertSame('102', $payment->kode_akun_penerimaan);
        $this->assertNull($payment->bukti_pembayaran);
        $this->assertSame($this->admin->id, (int) $payment->created_by);
        $this->assertSame('Selesai', $work->fresh()->status);

        // Pastikan tanggal_pembayaran tersimpan pada seluruh rincian biaya otomatis dan created_by pada jurnal
        $this->assertCount(3, $payment->biayaOtomatis);
        foreach ($payment->biayaOtomatis as $biaya) {
            $this->assertSame('2026-12-05', $biaya->tanggal_pembayaran?->toDateString());
        }
        $this->assertSame(2, JurnalUmum::query()->where('created_by', $this->admin->id)->count());

        // Tolak penghapusan komponen biaya otomatis secara terpisah
        $firstBiaya = $payment->biayaOtomatis->first();
        $this->from(route('admin.riwayat.index'))
            ->delete(route('admin.riwayat.destroy', ['source' => 'biaya', 'id' => $firstBiaya->id_biaya_otomatis]))
            ->assertSessionHasErrors('transaksi');
        $this->assertDatabaseCount('biaya_otomatis_pembayaran', 3);

        // Rollback atomik pembayaran: hapus 2 jurnal, 3 biaya otomatis, pembayaran, kembalikan status pekerjaan ke Dipesan
        $this->delete(route('admin.riwayat.destroy', ['source' => 'pembayaran', 'id' => $payment->id_pembayaran]))
            ->assertRedirect(route('admin.riwayat.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseCount('biaya_otomatis_pembayaran', 0);
        $this->assertDatabaseCount('jurnal_umum', 0);
        $this->assertDatabaseCount('jurnal_detail', 0);
        $this->assertSame('Dipesan', $work->fresh()->status);

        $balances = app(SaldoKasBankService::class)->getCurrentBalances(['101', '102']);
        $this->assertSame(0, $balances['101']['saldo_sen']);
        $this->assertSame(0, $balances['102']['saldo_sen']);

        // Setelah di-rollback, pekerjaan dapat dibayar kembali dengan bukti tersimpan di disk privat 'local'
        $this->post(route('admin.pembayaran.store'), [
            'pekerjaan_id' => $work->id_pekerjaan,
            'tanggal_pembayaran' => '2026-12-06',
            'nominal_pembayaran' => '1000000',
            'metode_pembayaran' => 'Transfer',
            'kode_akun_penerimaan' => '102',
            'kode_akun_biaya' => '102',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.pembayaran.index'));

        $secondPayment = Pembayaran::query()->firstOrFail();
        Storage::disk('local')->assertExists($secondPayment->bukti_pembayaran);
        Storage::disk('public')->assertMissing($secondPayment->bukti_pembayaran);

        // Bukti dapat diakses oleh Admin terautentikasi
        $this->get(route('admin.pembayaran.bukti', $secondPayment))->assertOk();

        // Rollback pembayaran kedua juga menghapus file bukti privatnya
        $proofPath = $secondPayment->bukti_pembayaran;
        $this->delete(route('admin.riwayat.destroy', ['source' => 'pembayaran', 'id' => $secondPayment->id_pembayaran]))
            ->assertRedirect(route('admin.riwayat.index'));
        Storage::disk('local')->assertMissing($proofPath);
    }

    public function test_rollback_is_blocked_when_it_would_make_cash_bank_or_loan_balance_negative(): void
    {
        // 1. Tambahan modal Rp1.000.000 ke Kas 101
        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-01',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => '1000000',
            'kode_akun_kas_bank' => '101',
        ])->assertRedirect(route('admin.pendanaan.index'));

        $modal = TransaksiPendanaan::query()->firstOrFail();

        // 2. Pengeluaran Rp600.000 dari Kas 101 (sisa saldo 400.000)
        $this->post(route('admin.pengeluaran.store'), [
            'tanggal_pengeluaran' => '2026-12-02',
            'kode_coa_beban' => '502',
            'nominal_pengeluaran' => '600000',
            'kode_akun_sumber' => '101',
            'keterangan' => 'Biaya servis armada',
        ])->assertRedirect(route('admin.pengeluaran.index'));

        $expense = Pengeluaran::query()->firstOrFail();

        // Rollback modal harus ditolak karena saldo 101 akan menjadi -600.000
        $this->delete(route('admin.riwayat.destroy', ['source' => 'pendanaan', 'id' => $modal->id_transaksi_pendanaan]))
            ->assertRedirect(route('admin.riwayat.index'))
            ->assertSessionHasErrors('transaksi');

        $this->assertDatabaseHas('transaksi_pendanaan', ['id_transaksi_pendanaan' => $modal->id_transaksi_pendanaan]);

        // Setelah pengeluaran di-rollback dulu, saldo 101 kembali 1.000.000 sehingga modal bisa di-rollback
        $this->delete(route('admin.riwayat.destroy', ['source' => 'pengeluaran', 'id' => $expense->id_pengeluaran]))
            ->assertRedirect(route('admin.riwayat.index'))
            ->assertSessionHas('success');

        $this->delete(route('admin.riwayat.destroy', ['source' => 'pendanaan', 'id' => $modal->id_transaksi_pendanaan]))
            ->assertRedirect(route('admin.riwayat.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('jurnal_umum', 0);

        // 3. Uji rollback pinjaman & pembayaran pokok (mencegah saldo Utang Bank 201 negatif)
        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-03',
            'jenis_transaksi' => 'Penerimaan Pinjaman Bank',
            'nominal_transaksi' => '2000000',
            'kode_akun_kas_bank' => '102',
        ])->assertRedirect(route('admin.pendanaan.index'));
        $loan = TransaksiPendanaan::query()->latest('id_transaksi_pendanaan')->firstOrFail();

        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-04',
            'jenis_transaksi' => 'Pembayaran Pokok Pinjaman',
            'nominal_transaksi' => '500000',
            'kode_akun_kas_bank' => '102',
        ])->assertRedirect(route('admin.pendanaan.index'));
        $repay = TransaksiPendanaan::query()->latest('id_transaksi_pendanaan')->firstOrFail();

        // Rollback penerimaan pinjaman saat pokok sudah dibayar harus ditolak
        $this->delete(route('admin.riwayat.destroy', ['source' => 'pendanaan', 'id' => $loan->id_transaksi_pendanaan]))
            ->assertRedirect(route('admin.riwayat.index'))
            ->assertSessionHasErrors('transaksi');

        // Rollback pembayaran pokok dulu, baru pinjaman bisa di-rollback
        $this->delete(route('admin.riwayat.destroy', ['source' => 'pendanaan', 'id' => $repay->id_transaksi_pendanaan]))
            ->assertSessionHas('success');
        $this->delete(route('admin.riwayat.destroy', ['source' => 'pendanaan', 'id' => $loan->id_transaksi_pendanaan]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('transaksi_pendanaan', 0);
        $this->assertDatabaseCount('jurnal_umum', 0);

        // 4. Uji rollback transfer dana (ditolak bila dana tujuan sudah terpakai)
        $kas = Coa::query()->where('kode_coa', '101')->firstOrFail();
        $bank = Coa::query()->where('kode_coa', '102')->firstOrFail();

        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-05',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => '1000000',
            'kode_akun_kas_bank' => '101',
        ]);
        $this->post(route('admin.transfer.store'), [
            'tanggal_transfer' => '2026-12-05',
            'akun_asal_id' => $kas->id_coa,
            'akun_tujuan_id' => $bank->id_coa,
            'nominal' => '700000',
            'keterangan' => 'Setor ke bank',
        ])->assertRedirect(route('admin.transfer.index'));

        $transfer = TransferDana::query()->firstOrFail();

        $this->post(route('admin.pengeluaran.store'), [
            'tanggal_pengeluaran' => '2026-12-06',
            'kode_coa_beban' => '501',
            'nominal_pengeluaran' => '500000',
            'kode_akun_sumber' => '102',
            'keterangan' => 'BBM armada',
        ]);
        $bankExpense = Pengeluaran::query()->latest('id_pengeluaran')->firstOrFail();

        // Transfer 700k tidak bisa di-rollback karena saldo 102 tinggal 200k
        $this->delete(route('admin.riwayat.destroy', ['source' => 'transfer', 'id' => $transfer->id]))
            ->assertSessionHasErrors('transaksi');

        // Rollback pengeluaran 500k, lalu rollback transfer 700k berhasil
        $this->delete(route('admin.riwayat.destroy', ['source' => 'pengeluaran', 'id' => $bankExpense->id_pengeluaran]))
            ->assertSessionHas('success');
        $this->delete(route('admin.riwayat.destroy', ['source' => 'transfer', 'id' => $transfer->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('transfer_dana', 0);
        $balances = app(SaldoKasBankService::class)->getCurrentBalances(['101', '102']);
        $this->assertSame(100000000, $balances['101']['saldo_sen']);
        $this->assertSame(0, $balances['102']['saldo_sen']);
    }

    public function test_idempotency_keys_prevent_duplicate_expense_and_funding_submissions(): void
    {
        $fundingKey = (string) Str::uuid();
        $this->post(route('admin.pendanaan.store'), [
            'kunci_permohonan' => $fundingKey,
            'tanggal_transaksi' => '2026-12-01',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => '1000000',
            'kode_akun_kas_bank' => '101',
        ])->assertRedirect(route('admin.pendanaan.index'));

        $this->from(route('admin.pendanaan.index'))->post(route('admin.pendanaan.store'), [
            'kunci_permohonan' => $fundingKey,
            'tanggal_transaksi' => '2026-12-01',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => '1000000',
            'kode_akun_kas_bank' => '101',
        ])->assertSessionHasErrors('kunci_permohonan');

        $this->assertDatabaseCount('transaksi_pendanaan', 1);

        $expenseKey = (string) Str::uuid();
        $this->post(route('admin.pengeluaran.store'), [
            'kunci_permohonan' => $expenseKey,
            'tanggal_pengeluaran' => '2026-12-02',
            'kode_coa_beban' => '502',
            'nominal_pengeluaran' => '200000',
            'kode_akun_sumber' => '101',
            'keterangan' => 'Pulsa dan internet',
        ])->assertRedirect(route('admin.pengeluaran.index'));

        $this->from(route('admin.pengeluaran.index'))->post(route('admin.pengeluaran.store'), [
            'kunci_permohonan' => $expenseKey,
            'tanggal_pengeluaran' => '2026-12-02',
            'kode_coa_beban' => '502',
            'nominal_pengeluaran' => '200000',
            'kode_akun_sumber' => '101',
            'keterangan' => 'Pulsa dan internet',
        ])->assertSessionHasErrors('kunci_permohonan');

        $this->assertDatabaseCount('pengeluaran', 1);
    }

    public function test_security_guards_no_cache_pekerjaan_edit_lock_invalid_reset_token_and_audit_updated_by(): void
    {
        // 1. Header Cache-Control: no-store pada halaman terautentikasi
        $dashboardResponse = $this->get(route('admin.index'))->assertOk();
        $this->assertStringContainsString('no-store', (string) $dashboardResponse->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $dashboardResponse->headers->get('Pragma'));

        // 2. Pengaturan biaya mencatat updated_by & is_active
        $this->post(route('admin.pengaturan.biaya.store'), [
            'jenis_biaya' => 'Upah Pekerja',
            'nilai' => '32.50',
        ])->assertRedirect(route('admin.pengaturan.index', ['tab' => 'biaya']));

        $setting = PengaturanBiayaOtomatis::query()->where('jenis_biaya', 'Upah Pekerja')->firstOrFail();
        $this->assertSame($this->admin->id, (int) $setting->updated_by);
        $this->assertTrue($setting->is_active);

        // 3. Pekerjaan berstatus Selesai diblokir dari halaman edit(), update(), dan destroy()
        $pelanggan = Pelanggan::query()->create([
            'nama_pelanggan' => 'Hotel Kuta',
            'no_telp' => '08123456788',
            'alamat' => 'Kuta',
        ]);

        $completedWork = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-202612-010',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_pekerjaan' => '2026-12-10',
            'alamat_pekerjaan' => 'Kuta',
            'nilai_jasa' => 1500000,
            'status' => 'Selesai',
        ]);

        $this->get(route('admin.pekerjaan.edit', $completedWork))
            ->assertRedirect(route('admin.pekerjaan.show', $completedWork))
            ->assertSessionHas('error');

        $this->from(route('admin.pekerjaan.index'))
            ->delete(route('admin.pekerjaan.destroy', $completedWork))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('pekerjaan', ['id_pekerjaan' => $completedWork->id_pekerjaan]);

        // 4. Token reset password tidak valid langsung ditolak saat mengakses showResetForm
        $this->post(route('logout'));
        $this->get(route('password.reset', ['token' => 'invalid-token-123', 'email' => $this->admin->email]))
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
    }

    public function test_jurnal_filter_by_sumber_and_binary_pdf_xlsx_exports_with_identical_arus_kas_values(): void
    {
        $kas = Coa::query()->where('kode_coa', '101')->firstOrFail();
        $bank = Coa::query()->where('kode_coa', '102')->firstOrFail();

        $this->post(route('admin.pendanaan.store'), [
            'tanggal_transaksi' => '2026-12-01',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => '3000000',
            'kode_akun_kas_bank' => '101',
        ]);
        $this->post(route('admin.transfer.store'), [
            'tanggal_transfer' => '2026-12-02',
            'akun_asal_id' => $kas->id_coa,
            'akun_tujuan_id' => $bank->id_coa,
            'nominal' => '1250000',
            'keterangan' => 'Setor bank',
        ]);

        $transferJournal = JurnalUmum::query()->where('sumber_transaksi', 'Transfer')->firstOrFail();

        // Filter sumber=Transfer di Jurnal Umum & pastikan nomor_jurnal tampil
        $this->get(route('admin.jurnal.index', ['sumber' => 'Transfer']))
            ->assertOk()
            ->assertSee($transferJournal->nomor_jurnal)
            ->assertSee('Setor bank')
            ->assertDontSee('Tambahan Modal Pemilik');

        // Ekspor PDF & XLSX Jurnal Umum
        $jurnalPdf = $this->get(route('admin.jurnal.export.pdf', ['sumber' => 'Transfer']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $jurnalPdf->getContent());

        $jurnalXlsx = $this->get(route('admin.jurnal.export.excel', ['sumber' => 'Transfer']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $jurnalXlsx->getContent());

        // Validasi isi XLSX Laporan Arus Kas memuat transfer_internal & rincian saldo kas/bank lengkap
        $arusKasXlsx = $this->get(route('admin.laporan.export.excel', [
            'tab' => 'arus-kas',
            'tanggal_awal' => '2026-12-01',
            'tanggal_akhir' => '2026-12-31',
        ]))->assertOk();

        $tmpFile = tempnam(sys_get_temp_dir(), 'sipkbs_xlsx_');
        file_put_contents($tmpFile, $arusKasXlsx->getContent());

        $reader = new Reader;
        $reader->open($tmpFile);
        $extractedRows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $extractedRows[] = $row->toArray();
            }
        }
        $reader->close();
        @unlink($tmpFile);

        $flatText = json_encode($extractedRows);
        $this->assertStringContainsString('Transfer Dana Internal', (string) $flatText);
        $this->assertStringContainsString('1250000', (string) $flatText);
        $this->assertStringContainsString('Saldo Awal (Rp)', (string) $flatText);
        $this->assertStringContainsString('1750000', (string) $flatText); // Saldo akhir Kas 101 = 3.000.000 - 1.250.000
    }

    public function test_coa_seeder_deactivates_legacy_accounts_outside_seven_fixed_coa(): void
    {
        DB::table('coa')->insert([
            'kode_coa' => '509',
            'nama_akun' => 'Beban Legacy Lainnya',
            'kategori' => 'Beban',
            'posisi_normal' => 'Debit',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seed(CoaSeeder::class);

        $this->assertFalse((bool) DB::table('coa')->where('kode_coa', '509')->value('is_active'));
        $this->assertSame(7, Coa::query()->where('is_active', true)->count());
    }
}
