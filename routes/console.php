<?php

use App\Services\CloseMidtransPayment;
use App\Services\MidtransPaymentStatus;
use App\Services\Moderation\ReviewNotifications;
use App\Services\ReconcileMidtransPayment;
use App\Support\BaliTime;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bookings:auto-complete')
    ->everyMinute()
    ->timezone(BaliTime::TIMEZONE)
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/auto-complete-bookings.log'));

Schedule::call(fn () => app(ReviewNotifications::class)->deliverPending())
    ->name('review-notifications')
    ->everyFiveMinutes()
    ->timezone(BaliTime::TIMEZONE)
    ->withoutOverlapping(10);

Schedule::call(fn () => app(ReconcileMidtransPayment::class)->retryReleasedReservations(app(MidtransPaymentStatus::class)))
    ->name('midtrans-reconcile-released-vouchers')
    ->everyFiveMinutes()
    ->timezone(BaliTime::TIMEZONE)
    ->withoutOverlapping(10);

Schedule::call(fn () => app(ReconcileMidtransPayment::class)->recoverTokenlessPendingAttempts(app(MidtransPaymentStatus::class)))
    ->name('midtrans-recover-tokenless-attempts')
    ->everyFiveMinutes()
    ->timezone(BaliTime::TIMEZONE)
    ->withoutOverlapping(10);

Schedule::call(fn () => app(CloseMidtransPayment::class)->reconcileOpenOrders())
    ->name('midtrans-reconcile-open-orders')
    ->everyFiveMinutes()
    ->timezone(BaliTime::TIMEZONE)
    ->withoutOverlapping(15);
