<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tour extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'overview',
        'duration_days',
        'duration_nights',
        'highlights',
        'inclusions',
        'image_path',
        'rating',
        'reviews_count',
        'price',
        'category',
        'travel_style',
        'status',
        'difficulty',
        'exclusions',
        'gallery',
        'faqs',
        'video_url',
    ];

    protected $casts = [
        'highlights' => 'array',
        'inclusions' => 'array',
        'exclusions' => 'array',
        'gallery' => 'array',
        'faqs' => 'array',
        'rating' => 'decimal:1',
        'reviews_count' => 'integer',
        'duration_days' => 'integer',
        'duration_nights' => 'integer',
    ];

    public function days(): HasMany
    {
        return $this->hasMany(TourDay::class)->orderBy('day_number', 'asc');
    }

    public function scopePublished($query)
    {
        return $query->where(function ($q) {
            $q->where('status', 'published')->orWhereNull('status');
        });
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved');
    }
}
