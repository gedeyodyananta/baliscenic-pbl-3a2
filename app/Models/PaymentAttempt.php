<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAttempt extends Model
{
    protected static function booted(): void
    {
        static::creating(function (PaymentAttempt $attempt): void {
            if ($attempt->isDirty('subtotal_amount')) {
                return;
            }

            $booking = Booking::find($attempt->booking_id);
            if ($booking !== null) {
                $attempt->subtotal_amount = $booking->subtotal_amount;
                $attempt->discount_amount = $booking->discount_amount;
                $attempt->destination_revenue_amount = $booking->destination_revenue_amount;
                $attempt->commission_amount = $booking->commission_amount;
            }
        });
    }

    protected $fillable = [
        'booking_id', 'order_id', 'gross_amount', 'subtotal_amount',
        'discount_amount', 'destination_revenue_amount', 'commission_amount', 'snap_token',
        'snap_redirect_url', 'transaction_id', 'transaction_status',
        'payment_type', 'fraud_status', 'status', 'settlement_time',
        'notified_at', 'notification_payload', 'reconciliation_issue',
    ];

    protected $casts = [
        'gross_amount' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'destination_revenue_amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'settlement_time' => 'datetime',
        'notified_at' => 'datetime',
        'notification_payload' => 'array',
    ];

    public function scopeNeedsReconciliation($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('reconciliation_issue')
                ->orWhere(function ($sq) {
                    $sq->where('status', 'pending')
                        ->whereNull('snap_token')
                        ->where('created_at', '<', now()->subHours(24));
                });
        });
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
