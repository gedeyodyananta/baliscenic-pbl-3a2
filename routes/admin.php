<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DestinasiController;
use App\Http\Controllers\Admin\PemesananController as AdminPemesananController;
use App\Http\Controllers\Admin\UlasanController as AdminUlasanController;
use App\Http\Controllers\Admin\RekeningController;
use App\Http\Controllers\Admin\UserController;

Route::prefix('admin')->name('admin.')->group(function () {

    // Login (guest only)
    Route::middleware('guest')->group(function () {
        Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    });

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/logout',  [AuthController::class, 'logout'])->name('logout.get');

    // Protected admin routes
    Route::middleware('admin')->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Destinasi
        Route::get('destinasi',                     [DestinasiController::class, 'index'])->name('destinasi.index');
        Route::get('destinasi/tambah',              [DestinasiController::class, 'create'])->name('destinasi.create');
        Route::post('destinasi',                    [DestinasiController::class, 'store'])->name('destinasi.store');
        Route::get('destinasi/{destinasi}/edit',    [DestinasiController::class, 'edit'])->name('destinasi.edit');
        Route::put('destinasi/{destinasi}',         [DestinasiController::class, 'update'])->name('destinasi.update');
        Route::delete('destinasi/{destinasi}',      [DestinasiController::class, 'destroy'])->name('destinasi.destroy');
        Route::post('destinasi/{destinasi}/toggle', [DestinasiController::class, 'toggleAktif'])->name('destinasi.toggle');

        // Pemesanan
        Route::get('pemesanan/export',                          [AdminPemesananController::class, 'export'])->name('pemesanan.export');
        Route::get('pemesanan',                                 [AdminPemesananController::class, 'index'])->name('pemesanan.index');
        Route::get('pemesanan/{pemesanan}',                     [AdminPemesananController::class, 'show'])->name('pemesanan.show');
        Route::post('pemesanan/{pemesanan}/status',             [AdminPemesananController::class, 'updateStatus'])->name('pemesanan.status');
        Route::post('pembayaran/{pembayaran}/verifikasi',       [AdminPemesananController::class, 'verifikasiBayar'])->name('pembayaran.verifikasi');

        // Ulasan
        Route::get('ulasan',                        [AdminUlasanController::class, 'index'])->name('ulasan.index');
        Route::post('ulasan/{ulasan}/approve',      [AdminUlasanController::class, 'approve'])->name('ulasan.approve');
        Route::post('ulasan/{ulasan}/reject',       [AdminUlasanController::class, 'reject'])->name('ulasan.reject');
        Route::delete('ulasan/{ulasan}',            [AdminUlasanController::class, 'destroy'])->name('ulasan.destroy');

        // Rekening Pembayaran
        Route::get('rekening',                          [RekeningController::class, 'index'])->name('rekening.index');
        Route::get('rekening/tambah',                   [RekeningController::class, 'create'])->name('rekening.create');
        Route::post('rekening',                         [RekeningController::class, 'store'])->name('rekening.store');
        Route::get('rekening/{rekening}/edit',          [RekeningController::class, 'edit'])->name('rekening.edit');
        Route::put('rekening/{rekening}',               [RekeningController::class, 'update'])->name('rekening.update');
        Route::delete('rekening/{rekening}',            [RekeningController::class, 'destroy'])->name('rekening.destroy');
        Route::post('rekening/{rekening}/toggle',       [RekeningController::class, 'toggleAktif'])->name('rekening.toggle');

        // Users
        Route::get('users',                     [UserController::class, 'index'])->name('users.index');
        Route::get('users/tambah',              [UserController::class, 'create'])->name('users.create');
        Route::post('users',                    [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit',         [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}',              [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}',           [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{user}/toggle',      [UserController::class, 'toggleAktif'])->name('users.toggle');
    });
});
