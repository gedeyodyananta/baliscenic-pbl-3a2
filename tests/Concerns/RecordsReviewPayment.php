<?php

namespace Tests\Concerns;

use App\Models\Booking;

trait RecordsReviewPayment
{
    protected function recordReviewPayment(Booking $booking): void
    {
        $booking->paymentAttempts()->create([
            'order_id' => 'VERIFIED-REVIEW-'.$booking->id,
            'gross_amount' => $booking->total_amount,
            'status' => 'paid',
            'transaction_id' => 'VERIFIED-TX-'.$booking->id,
            'transaction_status' => 'settlement',
        ]);
    }
}
