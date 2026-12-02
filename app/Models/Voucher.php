<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Voucher extends Model
{
    public const DISCOUNT_BASIS_POINTS = 300;

    protected $fillable = [
        'user_id', 'review_id', 'source_booking_id', 'current_booking_id',
        'code', 'discount_basis_points', 'expires_at', 'reserved_at', 'redeemed_at',
    ];

    protected $casts = [
        'discount_basis_points' => 'integer',
        'expires_at' => 'datetime',
        'reserved_at' => 'datetime',
        'redeemed_at' => 'datetime',
    ];

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereNull('current_booking_id')
            ->whereNull('redeemed_at')
            ->where('expires_at', '>', now());
    }

    public function isAvailable(): bool
    {
        return $this->current_booking_id === null
            && $this->redeemed_at === null
            && $this->expires_at->isFuture();
    }

    public static function generateCode(): string
    {
        do {
            $code = 'REVIEW-'.Str::upper(Str::random(10));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function review()
    {
        return $this->belongsTo(Review::class);
    }

    public function sourceBooking()
    {
        return $this->belongsTo(Booking::class, 'source_booking_id');
    }

    public function currentBooking()
    {
        return $this->belongsTo(Booking::class, 'current_booking_id');
    }
}
