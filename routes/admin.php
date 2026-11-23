<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TourController;
use App\Http\Controllers\Admin\DayTourController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\DestinationController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\FormOptionController;
use App\Http\Controllers\Admin\PageContentController;
use App\Http\Controllers\Admin\PaymentSettingController;
use App\Http\Controllers\Admin\PaymentVerificationController;

Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/logout', [AuthController::class, 'logout'])->name('logout.get');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('tours', TourController::class)->except(['show']);
        Route::post('tours/{tour}/toggle-status', [TourController::class, 'toggleStatus'])->name('tours.toggle-status');

        Route::resource('day-tours', DayTourController::class)->except(['show']);
        Route::post('day-tours/{day_tour}/toggle-status', [DayTourController::class, 'toggleStatus'])->name('day-tours.toggle-status');

        Route::get('bookings/export', [BookingController::class, 'export'])->name('bookings.export');
        Route::resource('bookings', BookingController::class)->only(['index', 'show']);
        Route::post('bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');

        // Payment Verification — separate page
        Route::get('payment-verification', [PaymentVerificationController::class, 'index'])->name('payment-verification.index');
        Route::post('payment-verification/{booking}/approve', [PaymentVerificationController::class, 'approve'])->name('payment-verification.approve');
        Route::post('payment-verification/{booking}/decline', [PaymentVerificationController::class, 'decline'])->name('payment-verification.decline');
        Route::post('payment-verification/{booking}/upload', [PaymentVerificationController::class, 'uploadProof'])->name('payment-verification.upload');

        Route::resource('inquiries', InquiryController::class)->only(['index', 'show']);
        Route::post('inquiries/{inquiry}', [InquiryController::class, 'update'])->name('inquiries.update');

        Route::resource('destinations', DestinationController::class)->except(['show']);

        Route::get('gallery', [GalleryController::class, 'index'])->name('gallery.index');
        Route::post('gallery', [GalleryController::class, 'store'])->name('gallery.store');
        Route::get('gallery/{gallery}', [GalleryController::class, 'show'])->name('gallery.show');
        Route::put('gallery/{gallery}', [GalleryController::class, 'update'])->name('gallery.update');
        Route::delete('gallery/{gallery}', [GalleryController::class, 'destroy'])->name('gallery.destroy');

        Route::resource('reviews', ReviewController::class)->except(['show']);
        Route::post('reviews/{review}/approve', [ReviewController::class, 'approve'])->name('reviews.approve');

        Route::resource('blogs', BlogController::class)->except(['show']);
        Route::post('blogs/{blog}/toggle-status', [BlogController::class, 'toggleStatus'])->name('blogs.toggle-status');

        Route::get('pages', [PageContentController::class, 'index'])->name('pages.index');
        Route::get('pages/{slug}/edit', [PageContentController::class, 'edit'])->name('pages.edit');
        Route::put('pages/{slug}', [PageContentController::class, 'update'])->name('pages.update');

        Route::middleware('admin.role:super_admin,admin')->group(function () {
            Route::resource('users', UserController::class)->except(['show']);
            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('settings/payment', [PaymentSettingController::class, 'index'])->name('settings.payment');
            Route::post('settings/payment', [PaymentSettingController::class, 'update'])->name('settings.payment.update');
            Route::get('form-options', [FormOptionController::class, 'index'])->name('form-options.index');
            Route::post('form-options', [FormOptionController::class, 'update'])->name('form-options.update');
            Route::post('form-options/reset', [FormOptionController::class, 'reset'])->name('form-options.reset');
        });
    });
});
