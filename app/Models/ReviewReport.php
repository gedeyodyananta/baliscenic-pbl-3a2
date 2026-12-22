<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ReviewReport extends Model
{
    public const CATEGORIES = ['spam', 'offensive', 'irrelevant', 'fraud', 'other'];
    public const PENDING = 'pending';
    public const ACCEPTED = 'accepted';
    public const DISMISSED = 'dismissed';
    public const LEGACY_RESOLVED = 'resolved';
    public const DECISIONS = [self::ACCEPTED, self::DISMISSED];
    public const PRIMARY_STATUSES = [self::PENDING, ...self::DECISIONS];

    protected $fillable = ['review_id', 'reporter_id', 'category', 'comment', 'status', 'resolved_by', 'resolved_at', 'resolution_reason', 'review_snapshot'];

    protected $casts = ['resolved_at' => 'datetime', 'review_snapshot' => 'array'];

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    public function review()
    {
        return $this->belongsTo(Review::class)->withTrashed();
    }
}
