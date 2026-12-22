<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MidtransTransaction extends Model
{
    protected $fillable = [
        'transaction_id', 'accepted_booking_id', 'status', 'provider_status', 'payment_type',
        'settlement_time', 'reconciliation_issue',
    ];

    protected $casts = ['settlement_time' => 'datetime'];
}
