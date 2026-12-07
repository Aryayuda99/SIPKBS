<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Models\PengaturanBiayaOtomatis;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'akun');

        if (!in_array($tab, ['akun', 'coa', 'biaya'], true)) {
            $tab = 'akun';
        }

        $user = $request->user();

        $coas = Coa::query()->orderBy('kode_coa')->get();

        $pengaturanBiaya = PengaturanBiayaOtomatis::all()
            ->keyBy('jenis_biaya');

        return view('admin.pengaturan.index', compact(
            'tab',
            'user',
            'coas',
            'pengaturanBiaya'
        ));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $request->user()->update([
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('admin.pengaturan.index', ['tab' => 'akun'])
            ->with('success', 'Nama akun admin berhasil diperbarui.');
    }

    public function storeCoa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_coa' => [
                'required',
                'digits:3',
                'unique:coa,kode_coa',
            ],
            'nama_akun' => ['required', 'string', 'max:100'],
            'kategori' => [
                'required',
                Rule::in([
                    'Aset',
                    'Liabilitas',
                    'Ekuitas',
                    'Pendapatan',
                    'Beban',
                ]),
            ],
            'posisi_normal' => [
                'required',
                Rule::in(['Debit', 'Kredit']),
            ],
        ]);

        Coa::create([
            ...$validated,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.pengaturan.index', ['tab' => 'coa'])
            ->with('success', 'Akun COA berhasil ditambahkan.');
    }

    public function toggleCoa(Coa $coa): RedirectResponse
    {
        if (
            $coa->isSystemAccount()
            && $coa->is_active
        ) {
            return back()->with(
                'error',
                'Akun ini merupakan akun inti sistem sehingga tidak dapat dinonaktifkan.'
            );
        }

        $coa->update([
            'is_active' => !$coa->is_active,
        ]);

        return redirect()
            ->route('admin.pengaturan.index', ['tab' => 'coa'])
            ->with(
                'success',
                $coa->is_active
                    ? 'Akun COA berhasil diaktifkan.'
                    : 'Akun COA berhasil dinonaktifkan.'
            );
    }

    public function destroyCoa(Coa $coa): RedirectResponse
    {
        $result = DB::transaction(function () use ($coa): string {
            $account = Coa::query()
                ->whereKey($coa->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($account->isSystemAccount()) {
                return 'system';
            }

            if ($this->isCoaUsed($account)) {
                if ($account->is_active) {
                    $account->update(['is_active' => false]);
                }

                return 'used';
            }

            $account->delete();

            return 'deleted';
        });

        return redirect()
            ->route('admin.pengaturan.index', ['tab' => 'coa'])
            ->with(match ($result) {
                'system' => 'error',
                default => 'success',
            }, match ($result) {
                'system' => 'Akun inti sistem tidak dapat dihapus.',
                'used' => 'Akun sudah digunakan. Akun dipertahankan dan dinonaktifkan agar histori tetap utuh.',
                default => 'Akun COA tambahan berhasil dihapus.',
            });
    }

    private function isCoaUsed(Coa $coa): bool
    {
        $references = [
            ['jurnal_detail', 'id_coa', $coa->id_coa],
            ['biaya_otomatis_pembayaran', 'kode_akun_pengeluaran', $coa->kode_coa],
            ['pembayaran', 'kode_akun_penerimaan', $coa->kode_coa],
            ['pengeluaran', 'kode_akun_sumber', $coa->kode_coa],
            ['pengeluaran', 'kode_coa_beban', $coa->kode_coa],
            ['transaksi_pendanaan', 'kode_akun_kas_bank', $coa->kode_coa],
            ['transaksi_transfer_kas_bank', 'kode_akun_sumber', $coa->kode_coa],
            ['transaksi_transfer_kas_bank', 'kode_akun_tujuan', $coa->kode_coa],
        ];

        foreach ($references as [$table, $column, $value]) {
            if (DB::table($table)->where($column, $value)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function updateBiaya(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'upah' => ['required', 'numeric', 'min:0', 'max:100'],
            'limbah' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
            'makan' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
        ], [
            'upah.max' => 'Persentase upah tidak boleh lebih dari 100%.',
            'limbah.min' => 'Biaya pembuangan limbah tidak boleh negatif.',
            'limbah.max' => 'Biaya pembuangan limbah melebihi batas nominal yang didukung.',
            'makan.min' => 'Biaya uang makan tidak boleh negatif.',
            'makan.max' => 'Biaya uang makan melebihi batas nominal yang didukung.',
        ]);

        DB::transaction(function () use ($validated): void {
            PengaturanBiayaOtomatis::updateOrCreate(
                ['jenis_biaya' => 'Upah Pekerja'],
                [
                    'jenis_perhitungan' => 'Persentase',
                    'nilai' => $validated['upah'],
                ]
            );

            PengaturanBiayaOtomatis::updateOrCreate(
                ['jenis_biaya' => 'Pembuangan Limbah'],
                [
                    'jenis_perhitungan' => 'Tetap',
                    'nilai' => $validated['limbah'],
                ]
            );

            PengaturanBiayaOtomatis::updateOrCreate(
                ['jenis_biaya' => 'Uang Makan'],
                [
                    'jenis_perhitungan' => 'Tetap',
                    'nilai' => $validated['makan'],
                ]
            );
        });

        return redirect()
            ->route('admin.pengaturan.index', ['tab' => 'biaya'])
            ->with('success', 'Aturan biaya otomatis berhasil diperbarui.');
    }
}
