<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'booking_id', 'destination_id', 'rating', 'comment', 'status',
    ];

    protected $casts = ['rating' => 'integer'];

    public const STATUS_PENDING = 'menunggu';

    public const STATUS_APPROVED = 'disetujui';

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }

    public function rewardVoucher()
    {
        return $this->hasOne(Voucher::class);
    }
}
