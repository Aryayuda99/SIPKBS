<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePekerjaanRequest;
use App\Http\Requests\Admin\UpdatePekerjaanRequest;
use App\Models\Pelanggan;
use App\Models\Pekerjaan;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PekerjaanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['dipesan', 'selesai'])],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $query = Pekerjaan::query()->with(['pelanggan', 'pembayaran.biayaOtomatis']);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($work) use ($search): void {
                $work->where('kode_pekerjaan', 'like', "%{$search}%")
                    ->orWhere('id_pekerjaan', $search)
                    ->orWhereHas('pelanggan', fn ($customer) => $customer->where('nama_pelanggan', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status'] === 'selesai' ? 'Selesai' : 'Dipesan');
        }

        if (! empty($filters['tanggal_mulai'])) {
            $query->whereDate('tanggal_pekerjaan', '>=', $filters['tanggal_mulai']);
        }

        if (! empty($filters['tanggal_selesai'])) {
            $query->whereDate('tanggal_pekerjaan', '<=', $filters['tanggal_selesai']);
        }

        $pekerjaan = $query->orderByDesc('tanggal_pekerjaan')->orderByDesc('id_pekerjaan')
            ->paginate(15)
            ->withQueryString();
        $pelanggan = Pelanggan::query()
            ->orderBy('nama_pelanggan')
            ->get(['id_pelanggan', 'nama_pelanggan', 'no_telp', 'alamat']);

        return view('admin.transaksi.pekerjaan.index', compact('pekerjaan', 'filters', 'pelanggan'));
    }

    public function create(): View
    {
        $pelanggan = Pelanggan::query()->orderBy('nama_pelanggan')->get();

        return view('admin.transaksi.pekerjaan.create', compact('pelanggan'));
    }

    public function store(StorePekerjaanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $pekerjaan = DB::transaction(function () use ($data): Pekerjaan {
            if ($data['pelanggan_id'] === 'baru') {
                $pelanggan = Pelanggan::query()->create([
                    'nama_pelanggan' => trim($data['nama_pelanggan']),
                    'no_telp' => trim($data['no_telp']),
                    'alamat' => trim($data['alamat_pelanggan']),
                ]);
            } else {
                $pelanggan = Pelanggan::query()->findOrFail($data['pelanggan_id']);
            }

            return $pelanggan->pekerjaan()->create([
                'kode_pekerjaan' => Pekerjaan::generateKodePekerjaan($data['tanggal_pekerjaan']),
                'tanggal_pekerjaan' => $data['tanggal_pekerjaan'],
                'alamat_pekerjaan' => trim($data['alamat_pekerjaan']),
                'nilai_jasa' => $data['nilai_jasa'],
                'keterangan' => $data['keterangan'] ?? null,
                'status' => 'Dipesan',
            ]);
        }, attempts: 3);

        return redirect()->route('admin.pekerjaan.index')
            ->with('success', 'Pekerjaan berhasil disimpan.');
    }

    public function show(Pekerjaan $pekerjaan): View
    {
        $pekerjaan->load(['pelanggan', 'pembayaran']);

        return view('admin.transaksi.pekerjaan.show', compact('pekerjaan'));
    }

    public function edit(Pekerjaan $pekerjaan): View|RedirectResponse
    {
        if ($pekerjaan->pembayaran()->exists() || strtolower((string) $pekerjaan->status) === 'selesai') {
            return redirect()
                ->route('admin.pekerjaan.show', $pekerjaan)
                ->with('error', 'Pekerjaan yang sudah selesai atau memiliki pembayaran tidak dapat diubah.');
        }

        $pekerjaan->load(['pelanggan', 'pembayaran']);

        return view('admin.transaksi.pekerjaan.edit', compact('pekerjaan'));
    }

    public function update(UpdatePekerjaanRequest $request, Pekerjaan $pekerjaan): RedirectResponse
    {
        $data = $request->validated();

        $updated = DB::transaction(function () use ($data, $pekerjaan): bool {
            $lockedWork = Pekerjaan::query()
                ->whereKey($pekerjaan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedWork->pembayaran()->exists() || strtolower((string) $lockedWork->status) === 'selesai') {
                return false;
            }

            $newDate = Carbon::parse($data['tanggal_pekerjaan'])->toDateString();

            if (! Pekerjaan::matchesKodePekerjaanForDate($lockedWork->kode_pekerjaan, $newDate)) {
                $data['kode_pekerjaan'] = Pekerjaan::generateKodePekerjaan($newDate, $lockedWork->getKey());
            }

            $data['alamat_pekerjaan'] = trim($data['alamat_pekerjaan']);
            $lockedWork->update($data);

            return true;
        }, attempts: 3);

        if (! $updated) {
            return back()->withInput()->with('error', 'Pekerjaan yang sudah memiliki pembayaran tidak dapat diubah dari halaman ini.');
        }

        return redirect()->route('admin.pekerjaan.index')
            ->with('success', 'Pekerjaan berhasil diperbarui.');
    }

    public function destroy(Pekerjaan $pekerjaan): RedirectResponse
    {
        try {
            DB::transaction(function () use ($pekerjaan): void {
                $lockedWork = Pekerjaan::query()->whereKey($pekerjaan->getKey())->lockForUpdate()->firstOrFail();

                if ($lockedWork->pembayaran()->exists() || strtolower((string) $lockedWork->status) === 'selesai') {
                    throw new \DomainException('Pekerjaan yang sudah selesai atau memiliki pembayaran tidak dapat dihapus.');
                }

                $lockedWork->delete();
            });
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        } catch (QueryException) {
            return back()->with('error', 'Pekerjaan tidak dapat dihapus karena masih terhubung dengan transaksi.');
        }

        return redirect()->route('admin.pekerjaan.index')
            ->with('success', 'Pekerjaan berhasil dihapus.');
    }
}
