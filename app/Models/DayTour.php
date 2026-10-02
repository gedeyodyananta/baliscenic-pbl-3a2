<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DayTour extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'price',
        'duration',
        'description',
        'highlights',
        'image_path',
        'rating',
        'reviews_count',
        'category',
        'destination',
        'duration_hours',
        'availability',
        'status',
        'gallery',
        'schedule',
        'inclusions_list',
        'exclusions_list',
        'reviews_data',
    ];

    protected $casts = [
        'highlights' => 'array',
        'gallery' => 'array',
        'schedule' => 'array',
        'inclusions_list' => 'array',
        'exclusions_list' => 'array',
        'reviews_data' => 'array',
        'price' => 'decimal:2',
        'rating' => 'decimal:1',
        'reviews_count' => 'integer',
    ];

    public function scopePublished($query)
    {
        return $query->where(function ($q) {
            $q->where('status', 'published')->orWhereNull('status');
        });
    }
}
