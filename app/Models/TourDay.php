<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourDay extends Model
{
    protected $fillable = [
        'tour_id',
        'day_number',
        'title',
        'description',
        'overnight_location',
        'travel_time',
    ];

    protected $casts = [
        'tour_id' => 'integer',
        'day_number' => 'integer',
    ];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
