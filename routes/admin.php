<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DestinationTicketController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');

    Route::middleware('admin')->group(function () {
        Route::get('/dashboard/export', [DashboardController::class, 'exportSummary'])->name('dashboard.export');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/destinasi', [DestinationTicketController::class, 'index'])->name('destinations.index');
        Route::get('/destinasi/tambah', [DestinationTicketController::class, 'create'])->name('destinations.create');
        Route::post('/destinasi', [DestinationTicketController::class, 'store'])->name('destinations.store');
        Route::get('/destinasi/{destination}/edit', [DestinationTicketController::class, 'edit'])->name('destinations.edit');
        Route::put('/destinasi/{destination}', [DestinationTicketController::class, 'update'])->name('destinations.update');
        Route::delete('/destinasi/{destination}', [DestinationTicketController::class, 'destroy'])->name('destinations.destroy');
        Route::post('/destinasi/{destination}/toggle', [DestinationTicketController::class, 'toggleActive'])->name('destinations.toggle');

        Route::get('/pemesanan/export', [BookingController::class, 'export'])->name('bookings.export');
        Route::get('/pemesanan', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/pemesanan/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::post('/pemesanan/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');

        Route::get('/ulasan', [ReviewController::class, 'index'])->name('reviews.index');
        Route::post('/ulasan/{review}/approve', [ReviewController::class, 'approve'])->name('reviews.approve');
        Route::post('/ulasan/{review}/reject', [ReviewController::class, 'reject'])->name('reviews.reject');
        Route::delete('/ulasan/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::resource('articles', ArticleController::class)->except(['show']);

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/tambah', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
    });
});
