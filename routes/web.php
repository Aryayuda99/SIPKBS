<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PendanaanController;
use App\Http\Controllers\Admin\PengeluaranController;
use App\Http\Controllers\Admin\PekerjaanController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('home');

Route::get('/login', fn () => redirect()->route('home'))->name('login');

Route::post('/login', [AuthController::class, 'login'])->name('login.store');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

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
        Route::get('pendanaan', [PendanaanController::class, 'index'])->name('pendanaan.index');

    });
