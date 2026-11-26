<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'booking_id', 'payment_account_id', 'transfer_proof',
        'uploaded_at', 'verification_status', 'rejection_reason', 'verified_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'menunggu';
    public const STATUS_VALID = 'valid';
    public const STATUS_INVALID = 'tidak_valid';

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function paymentAccount()
    {
        return $this->belongsTo(PaymentAccount::class);
    }
}
