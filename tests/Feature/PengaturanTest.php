<?php

namespace Tests\Feature;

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

    public function test_settings_page_shows_seven_standard_accounts_and_three_settings_tabs(): void
    {
        $this->get(route('admin.pengaturan.index', ['tab' => 'coa']))
            ->assertOk()
            ->assertSee('Akun Admin')
            ->assertSee('Chart of Accounts')
            ->assertSee('Aturan Biaya Otomatis')
            ->assertSee('Kas Tunai')
            ->assertSee('Bank Operasional')
            ->assertSee('Beban Langsung')
            ->assertSee('Beban Operasional')
            ->assertSee('7 Akun Aktif');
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

    public function test_coa_is_read_only_on_settings_page(): void
    {
        $this->get(route('admin.pengaturan.index', ['tab' => 'coa']))
            ->assertOk()
            ->assertDontSee('Tambah Akun COA')
            ->assertDontSee('Nonaktifkan')
            ->assertDontSee('Aktifkan')
            ->assertDontSee('Hapus');

        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.pengaturan.coa.store'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.pengaturan.coa.toggle'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.pengaturan.coa.destroy'));
    }

    public function test_cost_settings_accept_zero_and_cost_calculation_uses_database_values(): void
    {
        foreach ([
            ['jenis_biaya' => 'Upah Pekerja', 'nilai' => '0'],
            ['jenis_biaya' => 'Pembuangan Limbah', 'nilai' => '175000'],
            ['jenis_biaya' => 'Uang Makan', 'nilai' => '60000'],
        ] as $rule) {
            $this->post(route('admin.pengaturan.biaya.store'), $rule)
                ->assertRedirect(route('admin.pengaturan.index', ['tab' => 'biaya']));
        }

        $costs = app(BiayaOtomatisService::class)->hitung('1000000.00');

        $this->assertSame('0.00', $costs['Upah Pekerja']);
        $this->assertSame('175000.00', $costs['Pembuangan Limbah']);
        $this->assertSame('60000.00', $costs['Uang Makan']);
        $this->assertSame(3, PengaturanBiayaOtomatis::query()->count());
    }

    public function test_cost_settings_reject_wage_percentage_above_one_hundred(): void
    {
        $this->from(route('admin.pengaturan.index', ['tab' => 'biaya']))
            ->post(route('admin.pengaturan.biaya.store'), [
                'jenis_biaya' => 'Upah Pekerja',
                'nilai' => '100.01',
            ])
            ->assertSessionHasErrors('nilai');

        $this->assertDatabaseCount('pengaturan_biaya_otomatis', 0);
    }
}
