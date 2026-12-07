<?php

namespace Tests\Feature;

use App\Models\Pekerjaan;
use App\Models\Pelanggan;
use App\Models\PengaturanBiayaOtomatis;
use App\Services\KeuanganService;
use App\Services\PembayaranService;
use App\Services\PendanaanService;
use App\Services\PengeluaranService;
use App\Services\SaldoKasBankService;
use App\Services\TransferKasBankService;
use Database\Seeders\CoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CashBankTransferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(CoaSeeder::class);
    }

    public function test_transfer_updates_both_accounts_without_changing_profit_or_total_assets(): void
    {
        $this->seedFunds('101', '5000000');
        $finance = app(KeuanganService::class);
        $beforeProfit = $finance->getLabaRugi('2026-12-01', '2026-12-31')['laba_bersih'];
        $beforeAssets = $finance->getNeraca('2026-12-31')['total_aset'];

        $transfer = app(TransferKasBankService::class)->store($this->transferData('101', '102', '1000000'));
        $transfer->load('jurnal.details.coa');

        $balances = app(SaldoKasBankService::class)->getCurrentBalances(['101', '102']);
        $this->assertSame(400000000, $balances['101']['saldo_sen']);
        $this->assertSame(100000000, $balances['102']['saldo_sen']);
        $this->assertSame(1000000.0, (float) $transfer->nominal_transfer);
        $this->assertSame('101', $transfer->kode_akun_sumber);
        $this->assertSame('102', $transfer->kode_akun_tujuan);
        $this->assertEquals(
            $transfer->jurnal->details->sum(fn ($line) => (float) $line->nominal_debit),
            $transfer->jurnal->details->sum(fn ($line) => (float) $line->nominal_kredit)
        );
        $this->assertEquals($beforeProfit, $finance->getLabaRugi('2026-12-01', '2026-12-31')['laba_bersih']);
        $this->assertEquals($beforeAssets, $finance->getNeraca('2026-12-31')['total_aset']);
    }

    public function test_transfer_can_move_money_from_bank_back_to_cash(): void
    {
        $this->seedFunds('102', '2500000');

        app(TransferKasBankService::class)->store($this->transferData('102', '101', '750000'));
        $balances = app(SaldoKasBankService::class)->getCurrentBalances(['101', '102']);

        $this->assertSame(75000000, $balances['101']['saldo_sen']);
        $this->assertSame(175000000, $balances['102']['saldo_sen']);
    }

    public function test_transfer_rejects_same_account_or_amount_above_available_balance(): void
    {
        $this->seedFunds('101', '500000');
        $service = app(TransferKasBankService::class);

        try {
            $service->store($this->transferData('101', '101', '100000'));
            $this->fail('A transfer to the same account should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('kode_akun_tujuan', $exception->errors());
        }

        try {
            $service->store($this->transferData('101', '102', '600000'));
            $this->fail('A transfer above the available balance should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('nominal_transfer', $exception->errors());
        }

        $this->assertDatabaseCount('transaksi_transfer_kas_bank', 0);
    }

    public function test_duplicate_transfer_submission_key_does_not_create_another_transfer(): void
    {
        $this->seedFunds('101', '2000000');
        $data = $this->transferData('101', '102', '1000000');
        $first = app(TransferKasBankService::class)->store($data);
        $replayed = app(TransferKasBankService::class)->store($data);

        $this->assertSame($first->id_transfer_kas_bank, $replayed->id_transfer_kas_bank);
        $this->assertDatabaseCount('transaksi_transfer_kas_bank', 1);
        $this->assertDatabaseCount('jurnal_umum', 2);
    }

    public function test_expense_cannot_make_cash_or_bank_negative(): void
    {
        $this->seedFunds('101', '100000');

        try {
            app(PengeluaranService::class)->store([
                'tanggal_pengeluaran' => '2026-12-02',
                'kode_coa_beban' => '504',
                'nominal_pengeluaran' => '150000',
                'kode_akun_sumber' => '101',
                'keterangan' => 'Uji saldo kas',
            ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));
            $this->fail('An expense above the cash balance should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('nominal_pengeluaran', $exception->errors());
        }

        $this->assertDatabaseCount('pengeluaran', 0);
    }

    public function test_expense_within_available_balance_is_recorded(): void
    {
        $this->seedFunds('101', '100000');

        app(PengeluaranService::class)->store([
            'tanggal_pengeluaran' => '2026-12-02',
            'kode_coa_beban' => '504',
            'nominal_pengeluaran' => '50000',
            'kode_akun_sumber' => '101',
            'keterangan' => 'Uji pengeluaran valid',
        ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));

        $balances = app(SaldoKasBankService::class)->getCurrentBalances(['101']);
        $this->assertSame(5000000, $balances['101']['saldo_sen']);
        $this->assertDatabaseCount('pengeluaran', 1);
    }

    public function test_payment_costs_use_their_selected_account_and_cannot_overdraw_it(): void
    {
        $customer = Pelanggan::query()->create(['nama_pelanggan' => 'Pelanggan Uji']);
        $work = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-TEST-001',
            'id_pelanggan' => $customer->id_pelanggan,
            'tanggal_pekerjaan' => '2026-12-02',
            'alamat_lokasi_pekerjaan' => 'Lokasi Uji',
            'nilai_jasa' => '1000000',
            'status' => 'Dipesan',
        ]);

        try {
            app(PembayaranService::class)->store([
                'pekerjaan_id' => $work->id_pekerjaan,
                'tanggal_pembayaran' => '2026-12-02',
                'nominal_pembayaran' => '1000000',
                'kode_akun_penerimaan' => '102',
                'biaya' => [
                    '501' => ['nominal' => '0', 'akun' => '101'],
                    '503' => ['nominal' => '0', 'akun' => '101'],
                    '502' => ['nominal' => '100000', 'akun' => '101'],
                ],
            ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));
            $this->fail('An automatic cost cannot overdraw its selected cash account.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('biaya', $exception->errors());
        }

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseCount('jurnal_umum', 0);
    }

    public function test_payment_cost_can_use_a_different_funded_account(): void
    {
        PengaturanBiayaOtomatis::query()->create([
            'jenis_biaya' => 'Upah Pekerja',
            'jenis_perhitungan' => 'Persentase',
            'nilai' => '35.00',
        ]);
        PengaturanBiayaOtomatis::query()->create([
            'jenis_biaya' => 'Pembuangan Limbah',
            'jenis_perhitungan' => 'Tetap',
            'nilai' => '175000.00',
        ]);
        PengaturanBiayaOtomatis::query()->create([
            'jenis_biaya' => 'Uang Makan',
            'jenis_perhitungan' => 'Tetap',
            'nilai' => '60000.00',
        ]);

        $this->seedFunds('101', '585000');
        $customer = Pelanggan::query()->create(['nama_pelanggan' => 'Pelanggan Uji']);
        $work = Pekerjaan::query()->create([
            'kode_pekerjaan' => 'PKJ-TEST-002',
            'id_pelanggan' => $customer->id_pelanggan,
            'tanggal_pekerjaan' => '2026-12-02',
            'alamat_lokasi_pekerjaan' => 'Lokasi Uji',
            'nilai_jasa' => '1000000',
            'status' => 'Dipesan',
        ]);

        app(PembayaranService::class)->store([
            'pekerjaan_id' => $work->id_pekerjaan,
            'tanggal_pembayaran' => '2026-12-02',
            'nominal_pembayaran' => '1000000',
            'kode_akun_penerimaan' => '102',
            'biaya' => [
                '501' => ['nominal' => '0', 'akun' => '101'],
                '503' => ['nominal' => '0', 'akun' => '101'],
                '502' => ['nominal' => '100000', 'akun' => '101'],
            ],
        ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));

        $balances = app(SaldoKasBankService::class)->getCurrentBalances(['101', '102']);
        $this->assertSame(0, $balances['101']['saldo_sen']);
        $this->assertSame(100000000, $balances['102']['saldo_sen']);

        $costs = $work->pembayaran->biayaOtomatis->keyBy('jenis_biaya');
        $this->assertSame('350000.00', $costs->get('Upah Pekerja')->nominal_biaya);
        $this->assertSame('175000.00', $costs->get('Pembuangan Limbah')->nominal_biaya);
        $this->assertSame('60000.00', $costs->get('Uang Makan')->nominal_biaya);
        $this->assertSame('101', $costs->get('Uang Makan')->kode_akun_pengeluaran);

        $journal = $work->pembayaran->jurnal->load('details');
        $this->assertSame(
            (float) $journal->details->sum('nominal_debit'),
            (float) $journal->details->sum('nominal_kredit')
        );
        $profitAndLoss = app(KeuanganService::class)->getLabaRugi('2026-12-01', '2026-12-31');
        $this->assertSame(585000.0, $profitAndLoss['total_beban']);
        $this->assertSame(415000.0, $profitAndLoss['laba_bersih']);
    }

    public function test_principal_repayment_cannot_exceed_loan_or_cash_balance(): void
    {
        $funding = app(PendanaanService::class);
        $funding->store([
            'tanggal_transaksi' => '2026-12-01',
            'jenis_transaksi' => 'Penerimaan Pinjaman Bank',
            'nominal_transaksi' => '500000',
            'kode_akun_kas_bank' => '102',
        ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));

        try {
            $funding->store([
                'tanggal_transaksi' => '2026-12-02',
                'jenis_transaksi' => 'Pembayaran Pokok Pinjaman',
                'nominal_transaksi' => '600000',
                'kode_akun_kas_bank' => '102',
            ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));
            $this->fail('Principal repayment above the loan balance should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('nominal_transaksi', $exception->errors());
        }

        $this->assertDatabaseCount('transaksi_pendanaan', 1);
        $this->assertDatabaseCount('jurnal_umum', 1);
    }

    public function test_principal_repayment_within_loan_and_cash_balances_is_recorded(): void
    {
        $funding = app(PendanaanService::class);
        $funding->store([
            'tanggal_transaksi' => '2026-12-01',
            'jenis_transaksi' => 'Penerimaan Pinjaman Bank',
            'nominal_transaksi' => '500000',
            'kode_akun_kas_bank' => '102',
        ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));

        $funding->store([
            'tanggal_transaksi' => '2026-12-02',
            'jenis_transaksi' => 'Pembayaran Pokok Pinjaman',
            'nominal_transaksi' => '250000',
            'kode_akun_kas_bank' => '102',
        ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));

        $balances = app(SaldoKasBankService::class)->getCurrentBalances(['102', '201']);
        $this->assertSame(25000000, $balances['102']['saldo_sen']);
        $this->assertSame(-25000000, $balances['201']['saldo_sen']);
        $this->assertDatabaseCount('transaksi_pendanaan', 2);
    }

    private function seedFunds(string $account, string $amount): void
    {
        app(PendanaanService::class)->store([
            'tanggal_transaksi' => '2026-12-01',
            'jenis_transaksi' => 'Tambahan Modal Pemilik',
            'nominal_transaksi' => $amount,
            'kode_akun_kas_bank' => $account,
        ], UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));
    }

    private function transferData(string $source, string $destination, string $amount): array
    {
        return [
            'kunci_permohonan' => (string) Str::uuid(),
            'tanggal_transfer' => '2026-12-03',
            'kode_akun_sumber' => $source,
            'kode_akun_tujuan' => $destination,
            'nominal_transfer' => $amount,
            'keterangan' => null,
        ];
    }
}
