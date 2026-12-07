<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use App\Models\PengaturanBiayaOtomatis;
use App\Models\User;
use App\Services\BiayaOtomatisService;
use Database\Seeders\CoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoaSeeder::class);
        $this->actingAs(User::factory()->create([
            'name' => 'Admin SIPKBS',
            'username' => 'admin-sipkbs',
            'email' => 'admin@sipkbs.test',
        ]));
    }

    public function test_settings_page_shows_database_accounts_and_three_settings_tabs(): void
    {
        $this->get(route('admin.pengaturan.index', ['tab' => 'coa']))
            ->assertOk()
            ->assertSee('Akun Admin')
            ->assertSee('Chart of Accounts')
            ->assertSee('Aturan Biaya Otomatis')
            ->assertSee('Kas Tunai')
            ->assertSee('12 Akun Aktif');
    }

    public function test_admin_can_update_own_name_without_changing_email(): void
    {
        $admin = auth()->user();

        $this->put(route('admin.pengaturan.akun.update'), [
            'name' => 'Admin Bali Sunaran',
            'email' => 'changed@example.test',
        ])->assertRedirect(route('admin.pengaturan.index', ['tab' => 'akun']));

        $this->assertSame('Admin Bali Sunaran', $admin->fresh()->name);
        $this->assertSame('admin@sipkbs.test', $admin->fresh()->email);
    }

    public function test_core_accounts_cannot_be_deactivated_but_other_accounts_can(): void
    {
        $cash = Coa::query()->where('kode_coa', '101')->firstOrFail();
        $this->patch(route('admin.pengaturan.coa.toggle', $cash->id_coa))
            ->assertSessionHas('error');
        $this->assertTrue($cash->fresh()->is_active);

        $this->post(route('admin.pengaturan.coa.store'), [
            'kode_coa' => '508',
            'nama_akun' => 'Beban Contoh',
            'kategori' => 'Beban',
            'posisi_normal' => 'Debit',
        ])->assertRedirect(route('admin.pengaturan.index', ['tab' => 'coa']));

        $newAccount = Coa::query()->where('kode_coa', '508')->firstOrFail();
        $this->patch(route('admin.pengaturan.coa.toggle', $newAccount->id_coa))
            ->assertRedirect(route('admin.pengaturan.index', ['tab' => 'coa']));
        $this->assertFalse($newAccount->fresh()->is_active);
    }

    public function test_unused_additional_coa_can_be_deleted(): void
    {
        $account = Coa::query()->create([
            'kode_coa' => '508',
            'nama_akun' => 'Beban Tambahan',
            'kategori' => 'Beban',
            'posisi_normal' => 'Debit',
            'is_active' => true,
        ]);

        $this->delete(route('admin.pengaturan.coa.destroy', $account->id_coa))
            ->assertRedirect(route('admin.pengaturan.index', ['tab' => 'coa']))
            ->assertSessionHas('success', 'Akun COA tambahan berhasil dihapus.');

        $this->assertDatabaseMissing('coa', ['id_coa' => $account->id_coa]);
    }

    public function test_used_additional_coa_is_deactivated_without_deleting_journal_history(): void
    {
        $account = Coa::query()->create([
            'kode_coa' => '508',
            'nama_akun' => 'Beban Tambahan',
            'kategori' => 'Beban',
            'posisi_normal' => 'Debit',
            'is_active' => true,
        ]);
        $journal = JurnalUmum::query()->create([
            'nomor_jurnal' => 'JRN-COA-DELETE-01',
            'tanggal_jurnal' => '2026-12-08',
            'keterangan' => 'Referensi COA tambahan',
        ]);
        $detail = JurnalDetail::query()->create([
            'id_jurnal' => $journal->id_jurnal,
            'id_coa' => $account->id_coa,
            'nominal_debit' => '100.00',
            'nominal_kredit' => '0.00',
            'keterangan' => 'Riwayat COA',
        ]);

        $this->delete(route('admin.pengaturan.coa.destroy', $account->id_coa))
            ->assertRedirect(route('admin.pengaturan.index', ['tab' => 'coa']))
            ->assertSessionHas('success', 'Akun sudah digunakan. Akun dipertahankan dan dinonaktifkan agar histori tetap utuh.');

        $this->assertFalse($account->fresh()->is_active);
        $this->assertDatabaseHas('jurnal_detail', ['id_jurnal_detail' => $detail->id_jurnal_detail]);
    }

    public function test_core_coa_cannot_be_deleted(): void
    {
        $cash = Coa::query()->where('kode_coa', '101')->firstOrFail();

        $this->delete(route('admin.pengaturan.coa.destroy', $cash->id_coa))
            ->assertSessionHas('error', 'Akun inti sistem tidak dapat dihapus.');

        $this->assertDatabaseHas('coa', ['id_coa' => $cash->id_coa]);
    }

    public function test_cost_settings_accept_zero_and_cost_calculation_uses_database_values(): void
    {
        $this->put(route('admin.pengaturan.biaya.update'), [
            'upah' => '0',
            'limbah' => '175000',
            'makan' => '60000',
        ])->assertRedirect(route('admin.pengaturan.index', ['tab' => 'biaya']));

        $costs = app(BiayaOtomatisService::class)->hitung('1000000.00');

        $this->assertSame('0.00', $costs['Upah Pekerja']);
        $this->assertSame('175000.00', $costs['Pembuangan Limbah']);
        $this->assertSame('60000.00', $costs['Uang Makan']);
        $this->assertSame(3, PengaturanBiayaOtomatis::query()->count());
    }

    public function test_cost_settings_reject_wage_percentage_above_one_hundred(): void
    {
        $this->from(route('admin.pengaturan.index', ['tab' => 'biaya']))
            ->put(route('admin.pengaturan.biaya.update'), [
                'upah' => '100.01',
                'limbah' => '175000',
                'makan' => '60000',
            ])
            ->assertSessionHasErrors('upah');

        $this->assertDatabaseCount('pengaturan_biaya_otomatis', 0);
    }
}
