<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemFeedback extends Model
{
    public const STATUSES = ['new', 'in_progress', 'resolved', 'archived'];

    protected $table = 'system_feedback';

    protected $fillable = ['booking_id', 'rating', 'comment', 'status'];

    protected $casts = ['rating' => 'integer'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
