<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ReviewReport extends Model
{
    public const CATEGORIES = ['spam', 'offensive', 'irrelevant', 'fraud', 'other'];

    protected $fillable = ['review_id', 'reporter_id', 'category', 'comment', 'status', 'resolved_by', 'resolved_at', 'resolution_reason', 'review_snapshot'];

    protected $casts = ['resolved_at' => 'datetime', 'review_snapshot' => 'array'];

    public function review()
    {
        return $this->belongsTo(Review::class)->withTrashed();
    }
}
