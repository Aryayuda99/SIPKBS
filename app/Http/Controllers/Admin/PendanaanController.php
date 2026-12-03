<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PendanaanController extends Controller
{
    public function index(): View
    {
        $jenisTransaksi = [
            ['kode' => '301', 'nama' => 'Modal Pemilik', 'akun' => 'Modal Pemilik Bali Sunaran'],
            ['kode' => '201', 'nama' => 'Utang Bank', 'akun' => 'Utang Bank'],
        ];

        return view('admin.transaksi.pendanaan.index', compact('jenisTransaksi'));
    }
}
