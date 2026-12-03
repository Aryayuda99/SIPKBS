<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PengeluaranController extends Controller
{
    public function index(): View
    {
        $kategoriPengeluaran = [
            ['kode' => '504', 'nama' => 'Beban BBM (Solar)'],
            ['kode' => '505', 'nama' => 'Beban Bunga Pinjaman'],
            ['kode' => '506', 'nama' => 'Beban Perawatan Kendaraan'],
            ['kode' => '507', 'nama' => 'Beban Operasional Kantor dan Komunikasi'],
            ['kode' => '501', 'nama' => 'Beban Upah Pekerja'],
            ['kode' => '502', 'nama' => 'Beban Uang Makan'],
            ['kode' => '503', 'nama' => 'Beban Pembuangan Limbah'],
        ];

        return view('admin.transaksi.pengeluaran.index', compact('kategoriPengeluaran'));
    }
}
