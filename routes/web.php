<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\JurnalController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PekerjaanController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PendanaanController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\PengeluaranController;
use App\Http\Controllers\Admin\RiwayatTransaksiController;
use App\Http\Controllers\Admin\TransferDanaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('home');

Route::get('/login', fn () => redirect()->route('home'))->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware(['auth', 'prevent.back'])
    ->name('logout');

Route::middleware(['auth', 'prevent.back'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Dashboard & Panduan
        Route::get('/', [DashboardController::class, 'index'])->name('index');
        Route::view('panduan', 'admin.panduan')->name('panduan');

        // Master Pelanggan
        Route::resource('pelanggan', PelangganController::class)->except(['show']);

        // Pencatatan Transaksi - Pekerjaan
        Route::resource('pekerjaan', PekerjaanController::class);

        // Pembayaran & 1 Invoice Biaya Otomatis
        Route::get('pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('pembayaran/pekerjaan/{pekerjaan}', [PembayaranController::class, 'showWork'])->name('pembayaran.pekerjaan.show');
        Route::get('pembayaran/{pembayaran}/bukti', [PembayaranController::class, 'showProof'])->name('pembayaran.bukti');
        Route::post('pembayaran', [PembayaranController::class, 'store'])->name('pembayaran.store');
        Route::delete('pembayaran/{pembayaran}', [PembayaranController::class, 'destroy'])->name('pembayaran.destroy');

        // Pengeluaran Manual
        Route::get('pengeluaran', [PengeluaranController::class, 'index'])->name('pengeluaran.index');
        Route::post('pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');
        Route::delete('pengeluaran/{pengeluaran}', [PengeluaranController::class, 'destroy'])->name('pengeluaran.destroy');

        // Pendanaan & Pinjaman
        Route::get('pendanaan', [PendanaanController::class, 'index'])->name('pendanaan.index');
        Route::post('pendanaan', [PendanaanController::class, 'store'])->name('pendanaan.store');
        Route::delete('pendanaan/{pendanaan}', [PendanaanController::class, 'destroy'])->name('pendanaan.destroy');

        // Transfer Dana (Kas Tunai <-> Bank Operasional)
        Route::get('transfer-dana', [TransferDanaController::class, 'index'])->name('transfer.index');
        Route::post('transfer-dana', [TransferDanaController::class, 'store'])->name('transfer.store');
        Route::delete('transfer-dana/{transferDana}', [TransferDanaController::class, 'destroy'])->name('transfer.destroy');
        Route::get('transfer-dana/{transferDana}/bukti', [TransferDanaController::class, 'showProof'])->name('transfer.bukti');
        Route::get('transfer-kas-bank', fn () => redirect()->route('admin.transfer.index'))->name('transfer-kas-bank.index');

        // Riwayat Transaksi
        Route::get('riwayat-transaksi', [RiwayatTransaksiController::class, 'index'])->name('riwayat.index');
        Route::delete('riwayat-transaksi/{source}/{id}', [RiwayatTransaksiController::class, 'destroy'])
            ->whereNumber('id')
            ->name('riwayat.destroy');
        Route::get('riwayat-transaksi/{source}/{id}/bukti', [RiwayatTransaksiController::class, 'proof'])
            ->whereNumber('id')
            ->name('riwayat.proof');

        // Jurnal Umum
        Route::get('jurnal-umum/export/excel', [JurnalController::class, 'exportExcel'])->name('jurnal.export.excel');
        Route::get('jurnal-umum/export/pdf', [JurnalController::class, 'exportPdf'])->name('jurnal.export.pdf');
        Route::get('jurnal-umum', [JurnalController::class, 'index'])->name('jurnal.index');

        // 4 Laporan Keuangan + Ekspor PDF & Excel
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/laba-rugi', [LaporanController::class, 'labaRugi'])->name('laporan.laba-rugi');
        Route::get('laporan/posisi-keuangan', [LaporanController::class, 'posisiKeuangan'])->name('laporan.posisi-keuangan');
        Route::get('laporan/arus-kas', [LaporanController::class, 'arusKas'])->name('laporan.arus-kas');
        Route::get('laporan/profitabilitas-pekerjaan', [LaporanController::class, 'profitabilitasPekerjaan'])->name('laporan.profitabilitas-pekerjaan');
        Route::get('laporan/export/excel', [LaporanController::class, 'exportExcel'])->name('laporan.export.excel');
        Route::get('laporan/export/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.export.pdf');

        // Pengaturan
        Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan/akun', [PengaturanController::class, 'updateProfile'])->name('pengaturan.akun.update');
        Route::post('pengaturan/biaya', [PengaturanController::class, 'storeBiaya'])->name('pengaturan.biaya.store');
    });
