<?php

namespace App\Models;

use App\Models\Scopes\ExcludeDemoRecords;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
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
    public const COMMENT_LIMIT = 500;

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('reviews.status', self::STATUS_APPROVED)
            ->whereNull('reviews.rejection_reason')
            ->whereNull('reviews.unpublished_at');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('reviews.status', self::STATUS_PENDING)
            ->whereNull('reviews.rejection_reason')
            ->whereNull('reviews.unpublished_at');
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->whereNotNull('reviews.rejection_reason');
    }

    public function scopeUnpublished(Builder $query): Builder
    {
        return $query->whereNull('reviews.rejection_reason')->whereNotNull('reviews.unpublished_at');
    }

    public function moderationState(): string
    {
        return match (true) {
            $this->rejection_reason !== null => 'rejected',
            $this->unpublished_at !== null => 'unpublished',
            $this->status === self::STATUS_APPROVED => 'approved',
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
