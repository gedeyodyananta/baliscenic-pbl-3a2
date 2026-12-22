<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAttempt extends Model
{
    public static function adminStatusLabel(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'settlement', 'capture', 'paid' => 'Berhasil',
            'pending' => 'Menunggu pembayaran',
            'deny', 'failure', 'failed' => 'Gagal',
            'cancel', 'cancelled' => 'Dibatalkan',
            'expire', 'expired' => 'Kedaluwarsa',
            'refund' => 'Dana dikembalikan',
            'partial_refund' => 'Pengembalian dana sebagian',
            'authorize', 'authorized' => 'Diotorisasi',
            '' => 'Tidak diketahui',
            default => 'Status lainnya ('.strtolower($status).')',
        };
    }

    public static function adminPaymentMethodLabel(?string $method): string
    {
        return match (strtolower((string) $method)) {
            'bank_transfer' => 'Transfer bank',
            'credit_card' => 'Kartu kredit',
            'gopay' => 'GoPay',
            'qris' => 'QRIS',
            'echannel' => 'Virtual account Mandiri',
            'cstore' => 'Gerai pembayaran',
            'akulaku' => 'Akulaku',
            'shopeepay', 'shopee_pay' => 'ShopeePay',
            'permata_va' => 'Virtual account Permata',
            '' => '—',
            default => 'Metode lainnya ('.strtolower($method).')',
        };
    }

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
        'notified_at', 'notification_payload', 'reconciliation_issue', 'gateway_is_production',
        'snap_expires_at', 'snap_closed_at', 'closed_at', 'replacement_requested_at', 'replaces_attempt_id',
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
        'gateway_is_production' => 'boolean',
        'snap_expires_at' => 'datetime',
        'snap_closed_at' => 'datetime',
        'closed_at' => 'datetime',
        'replacement_requested_at' => 'datetime',
    ];

    public function scopeAwaitingClosure($query)
    {
        return $query->whereNull('closed_at')->whereIn('status', ['pending', 'failed', 'expired', 'cancelled']);
    }

    public function scopeNeedsReconciliation($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('reconciliation_issue')
                ->orWhereHas('transactions', fn ($transactions) => $transactions->whereNotNull('reconciliation_issue'))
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

    public function transactions()
    {
        return $this->hasMany(MidtransTransaction::class);
    }
}
