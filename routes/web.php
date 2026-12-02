<?php

use App\Http\Controllers\Admin\DashboardController;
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

        // Tampilan Pembayaran sementara menunggu integrasi backend.
        Route::view('pembayaran', 'admin.transaksi.pembayaran.index', [
            'pekerjaanBelumDibayar' => [],
        ])->name('pembayaran.index');

    });
