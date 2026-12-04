<?php

namespace App\Models;

use App\Models\Scopes\ExcludeDemoRecords;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ScopedBy(ExcludeDemoRecords::class)]
class Review extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_id', 'destination_id', 'rating', 'comment', 'status', 'rejection_reason', 'locale', 'unpublished_at',
    ];

    protected $casts = ['rating' => 'integer', 'unpublished_at' => 'datetime', 'is_demo' => 'boolean'];

    public const STATUS_PENDING = 'menunggu';

    public const STATUS_APPROVED = 'disetujui';

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING)->whereNull('rejection_reason')->whereNull('unpublished_at');
    }

    public function moderationState(): string
    {
        return match (true) {
            $this->status === self::STATUS_APPROVED => 'approved',
            $this->rejection_reason !== null => 'rejected',
            $this->unpublished_at !== null => 'unpublished',
            default => 'pending',
        };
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
