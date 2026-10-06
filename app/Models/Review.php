<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'user_id', 'customer_name', 'customer_country', 'customer_photo',
        'rating', 'content', 'tour_id', 'day_tour_id', 'status',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function dayTour(): BelongsTo
    {
        return $this->belongsTo(DayTour::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
