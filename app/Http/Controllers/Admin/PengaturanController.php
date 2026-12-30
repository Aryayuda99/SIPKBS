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

    public function storeBiaya(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_biaya' => ['required', Rule::in(['Upah Pekerja', 'Pembuangan Limbah', 'Uang Makan'])],
            'nilai' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
        ], [
            'nilai.min' => 'Nilai aturan biaya tidak boleh negatif.',
            'nilai.max' => 'Nilai aturan biaya melebihi batas nominal yang didukung.',
        ]);

        if ($validated['jenis_biaya'] === 'Upah Pekerja' && (float) $validated['nilai'] > 100) {
            return back()->withErrors(['nilai' => 'Persentase upah tidak boleh lebih dari 100%.'])->withInput();
        }

        $created = DB::transaction(function () use ($validated, $request): bool {
            $setting = PengaturanBiayaOtomatis::query()->firstOrNew([
                'jenis_biaya' => $validated['jenis_biaya'],
            ]);
            $created = !$setting->exists;
            $setting->jenis_perhitungan = $validated['jenis_biaya'] === 'Upah Pekerja' ? 'Persentase' : 'Tetap';
            $setting->nilai = $validated['nilai'];
            $setting->is_active = $request->has('is_active')
                ? $request->boolean('is_active')
                : ($setting->exists ? (bool) $setting->is_active : true);
            $setting->updated_by = $request->user()?->id;
            $setting->save();

            return $created;
        });

        return redirect()
            ->route('admin.pengaturan.index', ['tab' => 'biaya'])
            ->with('success', $created ? 'Aturan biaya otomatis berhasil ditambahkan.' : 'Aturan biaya otomatis berhasil diperbarui.');
    }
}
