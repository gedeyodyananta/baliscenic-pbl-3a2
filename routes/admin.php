<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DestinationTicketController;
use App\Http\Controllers\Admin\ModerationSettingsController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\ReviewAuditController;
use App\Http\Controllers\Admin\ReviewReportController;
use App\Http\Controllers\Admin\ReviewRewardController;
use App\Http\Controllers\Admin\SystemFeedbackController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:admin-sign-in')->name('login.post');
    });

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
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
        Route::post('/pemesanan/{booking}/payment-attempts/{attempt}/verify', [BookingController::class, 'verifyAttempt'])->name('bookings.attempts.verify');
        Route::post('/pemesanan/{booking}/payment-attempts/{attempt}/resolve', [BookingController::class, 'resolveAttempt'])->name('bookings.attempts.resolve');

        Route::get('/ulasan', [ReviewController::class, 'index'])->name('reviews.index');
        Route::post('/ulasan/{review}/approve', [ReviewController::class, 'approve'])->name('reviews.approve');
        Route::post('/ulasan/{review}/reject', [ReviewController::class, 'reject'])->name('reviews.reject');
        Route::post('/ulasan/{review}/unpublish', [ReviewController::class, 'unpublish'])->name('reviews.unpublish');
        Route::delete('/ulasan/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::post('/review-rewards/{voucher}/revoke', [ReviewRewardController::class, 'revoke'])->name('review-rewards.revoke');
        Route::get('/review-reports', [ReviewReportController::class, 'index'])->name('review-reports.index');
        Route::patch('/review-reports/{report}', [ReviewReportController::class, 'update'])->name('review-reports.update');
        Route::get('/review-audit', [ReviewAuditController::class, 'index'])->name('review-audit.index');
        Route::get('/review-moderation', [ModerationSettingsController::class, 'index'])->name('moderation.index');
        Route::get('/review-moderation/settings', [ModerationSettingsController::class, 'show'])->name('moderation.settings.show');
        Route::patch('/review-moderation/settings', [ModerationSettingsController::class, 'update'])->name('moderation.settings.update');
        Route::post('/review-moderation/settings/preview', [ModerationSettingsController::class, 'preview'])->name('moderation.settings.preview');
        Route::get('/review-moderation/settings/history', [ModerationSettingsController::class, 'history'])->name('moderation.settings.history');
        Route::get('/system-feedback', [SystemFeedbackController::class, 'index'])->name('system-feedback.index');
        Route::get('/system-feedback/export', [SystemFeedbackController::class, 'export'])->name('system-feedback.export');
        Route::patch('/system-feedback/{feedback}', [SystemFeedbackController::class, 'update'])->name('system-feedback.update');

        Route::resource('articles', ArticleController::class)->except(['show']);

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/administrators', [UserController::class, 'index'])->name('users.administrators');
        Route::get('/users/tambah', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::get('/users/{user}/details', [UserController::class, 'showCustomer'])->name('users.details');
        Route::patch('/users/{user}/access', [UserController::class, 'updateCustomerAccess'])->name('users.access');
    });
});
