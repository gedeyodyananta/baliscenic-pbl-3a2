<?php

namespace App\Actions;

use App\Models\Booking;
use App\Models\UserNotification;
use App\Support\BaliTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class CompleteEligibleBookings
{
    public function execute(): int
    {
        $today = BaliTime::today();
        $completed = 0;

        $candidates = Booking::whereDate('visit_date', '<', $today)
            ->whereNull('refunded_at')
            ->where(fn ($query) => $query->where('refund_issued', false)->orWhereNull('refund_issued'))
            ->where(function ($query) {
                $query->where('status', Booking::STATUS_PAID)
                    ->orWhere(fn ($completed) => $completed->where('status', Booking::STATUS_COMPLETED)
                        ->whereHas('user', fn ($user) => $user->where('is_active', true)->where('role', 'customer'))
                        ->whereDoesntHave('review', fn ($review) => $review->withTrashed())
                        ->whereDoesntHave('userNotifications', fn ($notice) => $notice->whereNotNull('review_invitation_booking_id')));
            });

        foreach ($candidates->select('id')->lazyById() as $candidate) {
            try {
                $completed += (int) $this->process($candidate->id, $today);
            } catch (Throwable $error) {
                Log::error('Post-visit booking processing failed.', [
                    'booking_id' => $candidate->id, 'exception' => $error::class,
                ]);
            }
        }

        return $completed;
    }

    public function completeIfEligible(Booking $booking): Booking
    {
        if ($booking->status !== Booking::STATUS_PAID || $booking->visit_date === null
            || $booking->visit_date->toDateString() >= BaliTime::today()) {
            return $booking;
        }

        $this->process($booking->id, BaliTime::today());

        return $booking->fresh(['paymentAttempts', 'destination', 'review', 'voucher']);
    }

    private function process(int $id, string $today): bool
    {
        return DB::transaction(function () use ($id, $today): bool {
            $booking = Booking::whereKey($id)->lockForUpdate()->firstOrFail();
            if (! in_array($booking->status, [Booking::STATUS_PAID, Booking::STATUS_COMPLETED], true)
                || $booking->visit_date === null || $booking->visit_date->toDateString() >= $today
                || $booking->refund_issued || $booking->refunded_at !== null || ! $booking->hasReviewPaymentEvidence()) {
                return false;
            }

            $completed = $booking->status === Booking::STATUS_PAID;
            if ($completed) {
                $booking->update(['status' => Booking::STATUS_COMPLETED]);
            }

            if ($booking->user?->is_active && $booking->user->isCustomer()
                && $booking->destination !== null && ! $booking->review()->withTrashed()->exists()) {
                UserNotification::inviteForReview($booking);
            }

            return $completed;
        }, 3);
    }
}
