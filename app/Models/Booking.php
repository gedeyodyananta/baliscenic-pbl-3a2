<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (! $booking->isDirty('subtotal_amount')) {
                $subtotal = (int) round((float) $booking->total_amount);
                $destinationRevenue = (int) round($subtotal * 0.90);
                $booking->subtotal_amount = $subtotal;
                $booking->discount_amount = 0;
                $booking->destination_revenue_amount = $destinationRevenue;
                $booking->commission_amount = $subtotal - $destinationRevenue;
            }
        });
    }

    protected $fillable = [
        'booking_code', 'user_id', 'destination_id',
        'voucher_id',
        'customer_name', 'address', 'phone', 'email',
        'visit_date', 'ticket_quantity', 'total_amount', 'subtotal_amount',
        'discount_amount', 'destination_revenue_amount', 'commission_amount',
        'status', 'payment_deadline', 'reason',
        'refund_issued', 'refunded_at',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'payment_deadline' => 'datetime',
        'refunded_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'destination_revenue_amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'ticket_quantity' => 'integer',
        'refund_issued' => 'boolean',
    ];

    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    public const STATUS_AWAITING_VERIFICATION = 'awaiting_verification';

    public const STATUS_PAID = 'paid';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const REVIEW_STATE_UPCOMING = 'upcoming';

    public const REVIEW_STATE_ELIGIBLE = 'eligible';

    public const REVIEW_STATE_SUBMITTED = 'submitted';

    public const REVIEW_STATE_UNAVAILABLE = 'unavailable';

    public static function allStatuses(): array
    {
        return [
            self::STATUS_AWAITING_PAYMENT,
            self::STATUS_AWAITING_VERIFICATION,
            self::STATUS_PAID,
            self::STATUS_COMPLETED,
            self::STATUS_EXPIRED,
            self::STATUS_CANCELLED,
        ];
    }

    public static function statusLabel(string $status): string
    {
        $key = match ($status) {
            self::STATUS_AWAITING_PAYMENT => 'booking_status_waiting_payment',
            self::STATUS_AWAITING_VERIFICATION => 'booking_status_waiting_verify',
            self::STATUS_PAID => 'booking_status_paid',
            self::STATUS_COMPLETED => 'booking_status_completed',
            self::STATUS_EXPIRED => 'booking_status_expired',
            self::STATUS_CANCELLED => 'booking_status_cancelled',
            default => null,
        };

        if ($key && app('translator')->has("app.{$key}")) {
            return __("app.{$key}");
        }

        return match ($status) {
            self::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
            self::STATUS_AWAITING_VERIFICATION => 'Menunggu Verifikasi',
            self::STATUS_PAID => 'Dibayar',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst($status),
        };
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            self::STATUS_AWAITING_PAYMENT => '#92400e',
            self::STATUS_AWAITING_VERIFICATION => '#1d4ed8',
            self::STATUS_PAID, self::STATUS_COMPLETED => '#065f46',
            self::STATUS_EXPIRED => '#6b7280',
            self::STATUS_CANCELLED => '#991b1b',
            default => '#374151',
        };
    }

    public static function statusBg(string $status): string
    {
        return match ($status) {
            self::STATUS_AWAITING_PAYMENT => '#fef3cd',
            self::STATUS_AWAITING_VERIFICATION => '#dbeafe',
            self::STATUS_PAID, self::STATUS_COMPLETED => '#d1fae5',
            self::STATUS_EXPIRED => '#f3f4f6',
            self::STATUS_CANCELLED => '#fee2e2',
            default => '#f9fafb',
        };
    }

    public function isExpired(): bool
    {
        return $this->payment_deadline
            && now()->isAfter($this->payment_deadline)
            && $this->status === self::STATUS_AWAITING_PAYMENT;
    }

    public function canReview(): bool
    {
        return $this->reviewEligibilityState() === self::REVIEW_STATE_ELIGIBLE;
    }

    public function reviewEligibilityState(): string
    {
        if ($this->hasReview()) {
            return self::REVIEW_STATE_SUBMITTED;
        }

        if ($this->status !== self::STATUS_COMPLETED
            || $this->refund_issued
            || $this->refunded_at !== null
            || $this->visit_date === null) {
            return self::REVIEW_STATE_UNAVAILABLE;
        }

        if ($this->visit_date->toDateString() > CarbonImmutable::now('Asia/Jakarta')->toDateString()) {
            return self::REVIEW_STATE_UPCOMING;
        }

        return self::REVIEW_STATE_ELIGIBLE;
    }

    private function hasReview(): bool
    {
        if ($this->relationLoaded('review')) {
            return $this->getRelation('review') !== null;
        }

        return $this->review()->exists();
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === self::STATUS_AWAITING_PAYMENT;
    }

    /**
     * Allowed target statuses for admin updates based on current booking state.
     *
     * @return list<string>
     */
    public function allowedAdminStatuses(): array
    {
        return match ($this->status) {
            self::STATUS_PAID => [
                self::STATUS_PAID,
                self::STATUS_COMPLETED,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_COMPLETED => [
                self::STATUS_COMPLETED,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_CANCELLED => [
                self::STATUS_CANCELLED,
            ],
            default => [
                self::STATUS_AWAITING_PAYMENT,
                self::STATUS_AWAITING_VERIFICATION,
                self::STATUS_EXPIRED,
                self::STATUS_CANCELLED,
            ],
        };
    }

    /**
     * Whether this booking had a verified/paid payment or already recorded a refund.
     */
    public function isRefundEligible(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_COMPLETED], true)
            || $this->hasVerifiedPayment()
            || (bool) $this->refund_issued;
    }

    public static function generateCode(): string
    {
        do {
            $code = 'BS-'.strtoupper(substr(md5(uniqid()), 0, 8));
        } while (self::where('booking_code', $code)->exists());

        return $code;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function releaseVoucherReservation(): void
    {
        if ($this->voucher_id === null) {
            return;
        }

        if ($this->paymentAttempts()->where('status', 'pending')->exists()) {
            return;
        }

        Voucher::whereKey($this->voucher_id)
            ->where('current_booking_id', $this->id)
            ->whereNull('redeemed_at')
            ->update(['current_booking_id' => null, 'reserved_at' => null]);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function paymentAttempts()
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function hasVerifiedPayment(): bool
    {
        if ($this->relationLoaded('paymentAttempts')) {
            return $this->getRelation('paymentAttempts')->contains(
                fn (PaymentAttempt $attempt): bool => $attempt->status === 'paid'
                    && $attempt->transaction_id !== null
            );
        }

        return $this->paymentAttempts()
            ->where('status', 'paid')
            ->whereNotNull('transaction_id')
            ->exists();
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class);
    }
}
