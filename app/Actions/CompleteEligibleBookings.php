<?php

namespace App\Actions;

use App\Models\Booking;
use App\Models\UserNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Auto-complete bookings whose visit_date has arrived or passed and whose
 * payment is fully verified (status = paid, has a payment_attempt with
 * status = 'paid' and a non-null transaction_id).
 *
 * Safe to call multiple times — bookings already completed are skipped.
 * Uses SELECT … FOR UPDATE inside a transaction to prevent race conditions.
 */
class CompleteEligibleBookings
{
    /**
     * Run the auto-complete process.
     *
     * @return int Number of bookings completed in this run.
     */
    public function execute(): int
    {
        $todayInJakarta = CarbonImmutable::now('Asia/Jakarta')->toDateString();
        $completed      = 0;

        // Fetch candidate booking IDs only — avoids loading all data before locking.
        $candidateIds = Booking::where('status', Booking::STATUS_PAID)
            ->whereDate('visit_date', '<=', $todayInJakarta)
            ->whereNull('refunded_at')
            ->where('refund_issued', false)
            ->pluck('id');

        if ($candidateIds->isEmpty()) {
            return 0;
        }

        foreach ($candidateIds as $id) {
            try {
                $changed = DB::transaction(function () use ($id, $todayInJakarta): bool {
                    /** @var Booking $booking */
                    $booking = Booking::whereKey($id)->lockForUpdate()->firstOrFail();

                    // Re-check inside the lock — status may have changed concurrently.
                    if ($booking->status !== Booking::STATUS_PAID) {
                        return false;
                    }

                    // Skip if visit_date hasn't arrived yet (timezone-safe).
                    if ($booking->visit_date === null
                        || $booking->visit_date->toDateString() > $todayInJakarta) {
                        return false;
                    }

                    // Skip if refund was issued or is in progress.
                    if ($booking->refund_issued || $booking->refunded_at !== null) {
                        return false;
                    }

                    // Require a payment_attempt that is paid and has a Midtrans transaction_id.
                    $hasVerifiedPayment = $booking->paymentAttempts()
                        ->where('status', 'paid')
                        ->whereNotNull('transaction_id')
                        ->exists();

                    if (! $hasVerifiedPayment) {
                        Log::warning('AutoComplete: booking skipped — no verified payment.', [
                            'booking_id'   => $booking->id,
                            'booking_code' => $booking->booking_code,
                        ]);

                        return false;
                    }

                    $booking->update(['status' => Booking::STATUS_COMPLETED]);

                    Log::info('AutoComplete: booking completed.', [
                        'booking_id'        => $booking->id,
                        'booking_code'      => $booking->booking_code,
                        'visit_date'        => $booking->visit_date->toDateString(),
                        'payment_status'    => 'paid (verified)',
                        'completed_at'      => now()->toDateTimeString(),
                    ]);

                    // Notify the customer.
                    if ($booking->user_id) {
                        UserNotification::send(
                            $booking->user_id,
                            __('app.booking_completed_notif_title', [], 'id'),
                            __('app.booking_completed_notif_body', ['code' => $booking->booking_code], 'id'),
                            $booking->id
                        );
                    }

                    return true;
                });

                if ($changed) {
                    $completed++;
                }
            } catch (\Throwable $e) {
                Log::error('AutoComplete: error processing booking.', [
                    'booking_id' => $id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        return $completed;
    }

    /**
     * Complete a single booking if it is eligible.
     * Used by controllers when a booking page is opened.
     *
     * Returns the (possibly updated) Booking instance.
     */
    public function completeIfEligible(Booking $booking): Booking
    {
        if ($booking->status !== Booking::STATUS_PAID) {
            return $booking;
        }

        $todayInJakarta = CarbonImmutable::now('Asia/Jakarta')->toDateString();

        if ($booking->visit_date === null
            || $booking->visit_date->toDateString() > $todayInJakarta
            || $booking->refund_issued
            || $booking->refunded_at !== null) {
            return $booking;
        }

        // Load payment attempts if not already loaded.
        if (! $booking->relationLoaded('paymentAttempts')) {
            $booking->load('paymentAttempts');
        }

        if (! $booking->hasVerifiedPayment()) {
            return $booking;
        }

        return DB::transaction(function () use ($booking): Booking {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Booking::STATUS_PAID) {
                return $locked;
            }

            $locked->update(['status' => Booking::STATUS_COMPLETED]);

            Log::info('AutoComplete (on-open): booking completed.', [
                'booking_id'   => $locked->id,
                'booking_code' => $locked->booking_code,
                'visit_date'   => $locked->visit_date?->toDateString(),
                'completed_at' => now()->toDateTimeString(),
            ]);

            if ($locked->user_id) {
                UserNotification::send(
                    $locked->user_id,
                    __('app.booking_completed_notif_title', [], 'id'),
                    __('app.booking_completed_notif_body', ['code' => $locked->booking_code], 'id'),
                    $locked->id
                );
            }

            return $locked->fresh(['paymentAttempts', 'destination', 'review', 'voucher']);
        });
    }
}
