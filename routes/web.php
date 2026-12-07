<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PendanaanController;
use App\Http\Controllers\Admin\PengeluaranController;
use App\Http\Controllers\Admin\PekerjaanController;
use App\Http\Controllers\Admin\RiwayatTransaksiController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\JurnalController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\TransferKasBankController;
use App\Http\Controllers\Admin\PengaturanController;

Route::get('/', [AuthController::class, 'showLogin'])->name('home');

Route::get('/login', fn () => redirect()->route('home'))->name('login');

Route::post('/login', [AuthController::class, 'login'])->name('login.store');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Jurnal Umum


// Grup khusus admin
Route::middleware('auth')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])
            ->name('index');

        // Pencatatan Transaksi - Pekerjaan
        Route::resource('pekerjaan', PekerjaanController::class);

        Route::get('pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('pembayaran/pekerjaan/{pekerjaan}', [PembayaranController::class, 'showWork'])->name('pembayaran.pekerjaan.show');
        Route::get('pembayaran/{pembayaran}/bukti', [PembayaranController::class, 'showProof'])->name('pembayaran.bukti');
        Route::post('pembayaran', [PembayaranController::class, 'store'])->name('pembayaran.store');

        Route::get('pengeluaran', [PengeluaranController::class, 'index'])->name('pengeluaran.index');
        Route::post('pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');
        Route::get('pendanaan', [PendanaanController::class, 'index'])->name('pendanaan.index');
        Route::post('pendanaan', [PendanaanController::class, 'store'])->name('pendanaan.store');
        Route::get('transfer-kas-bank', [TransferKasBankController::class, 'index'])->name('transfer-kas-bank.index');
        Route::post('transfer-kas-bank', [TransferKasBankController::class, 'store'])->name('transfer-kas-bank.store');
        Route::get('riwayat-transaksi', [RiwayatTransaksiController::class, 'index'])->name('riwayat.index');
        Route::get('riwayat-transaksi/{source}/{id}/bukti', [RiwayatTransaksiController::class, 'proof'])->whereNumber('id')->name('riwayat.proof');
        Route::get('jurnal-umum/export/excel', [JurnalController::class, 'exportExcel'])->name('jurnal.export.excel');
        Route::get('jurnal-umum/export/pdf', [JurnalController::class, 'exportPdf'])->name('jurnal.export.pdf');
        Route::get('jurnal-umum', [JurnalController::class, 'index'])->name('jurnal.index');

        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/export/excel', [LaporanController::class, 'exportExcel'])->name('laporan.export.excel');
        Route::get('laporan/export/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.export.pdf');

        // Pengaturan
        Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan/akun', [PengaturanController::class, 'updateProfile'])->name('pengaturan.akun.update');
        Route::post('pengaturan/coa', [PengaturanController::class, 'storeCoa'])->name('pengaturan.coa.store');
        Route::patch('pengaturan/coa/{coa}/toggle', [PengaturanController::class, 'toggleCoa'])->name('pengaturan.coa.toggle');
        Route::delete('pengaturan/coa/{coa}', [PengaturanController::class, 'destroyCoa'])->name('pengaturan.coa.destroy');
        Route::put('pengaturan/biaya', [PengaturanController::class, 'updateBiaya'])->name('pengaturan.biaya.update');
    });
