<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePelangganRequest;
use App\Models\Pelanggan;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['pekerjaan_desc', 'pekerjaan_asc'])],
        ]);

        $query = Pelanggan::query()->withCount('pekerjaan');

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($customer) use ($search): void {
                $customer->where('nama_pelanggan', 'like', "%{$search}%")
                    ->orWhere('no_telp', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%");
            });
        }

        $sort = $filters['sort'] ?? null;

        if ($sort === 'pekerjaan_desc') {
            $query->orderByDesc('pekerjaan_count')->orderBy('nama_pelanggan');
        } elseif ($sort === 'pekerjaan_asc') {
            $query->orderBy('pekerjaan_count')->orderBy('nama_pelanggan');
        } else {
            $query->orderBy('nama_pelanggan');
        }

        $pelanggan = $query->get();

        return view('admin.pelanggan.index', compact('pelanggan', 'filters'));
    }

    public function create(): View
    {
        return view('admin.pelanggan.create');
    }

    public function store(StorePelangganRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Pelanggan::query()->create([
            'nama_pelanggan' => trim($data['nama_pelanggan']),
            'no_telp' => trim($data['no_telp']),
            'alamat' => trim($data['alamat']),
        ]);

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil ditambahkan.');
    }

    public function edit(Pelanggan $pelanggan): View
    {
        return view('admin.pelanggan.edit', compact('pelanggan'));
    }

    public function update(StorePelangganRequest $request, Pelanggan $pelanggan): RedirectResponse
    {
        $data = $request->validated();

        $pelanggan->update([
            'nama_pelanggan' => trim($data['nama_pelanggan']),
            'no_telp' => trim($data['no_telp']),
            'alamat' => trim($data['alamat']),
        ]);

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Pelanggan $pelanggan): RedirectResponse
    {
        $errorMessage = 'Pelanggan tidak dapat dihapus karena masih memiliki data pekerjaan terkait.';

        try {
            $deleted = DB::transaction(function () use ($pelanggan): bool {
                $locked = Pelanggan::query()
                    ->whereKey($pelanggan->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->pekerjaan()->exists()) {
                    return false;
                }

                $locked->delete();

                return true;
            });

            if (! $deleted) {
                return back()
                    ->withErrors(['pelanggan' => $errorMessage])
                    ->with('error', $errorMessage);
            }
        } catch (QueryException) {
            return back()
                ->withErrors(['pelanggan' => $errorMessage])
                ->with('error', $errorMessage);
        }

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil dihapus.');
    }
}
