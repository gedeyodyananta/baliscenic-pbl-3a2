<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAttempt extends Model
{
    protected $fillable = [
        'pemesanan_id', 'order_id', 'gross_amount', 'snap_token',
        'snap_redirect_url', 'transaction_id', 'transaction_status',
        'payment_type', 'fraud_status', 'status', 'settlement_time',
        'notified_at', 'notification_payload',
    ];

    protected $casts = [
        'gross_amount' => 'decimal:2',
        'settlement_time' => 'datetime',
        'notified_at' => 'datetime',
        'notification_payload' => 'array',
    ];

    public function pemesanan()
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_id');
    }
}
