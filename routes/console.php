<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Auto-complete bookings whose visit_date has arrived and payment is verified.
 * Runs daily at 00:05 Asia/Jakarta time so it fires shortly after midnight
 * on the visit date.
 */
Schedule::command('bookings:auto-complete')
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/auto-complete-bookings.log'));
