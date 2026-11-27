<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $table = 'articles';

    protected $fillable = [
        'slug',
        'title_en',
        'title_id',
        'excerpt_en',
        'excerpt_id',
        'content_en',
        'content_id',
        'category_en',
        'category_id',
        'cover_image',
        'status',
        'is_important',
        'published_at',
        'user_id',
    ];

    protected $casts = [
        'is_important' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function localizedTitle(?string $locale = null): string
    {
        return (string) $this->localizedField('title', $locale);
    }

    public function localizedExcerpt(?string $locale = null): ?string
    {
        return $this->localizedField('excerpt', $locale);
    }

    public function localizedContent(?string $locale = null): ?string
    {
        return $this->localizedField('content', $locale);
    }

    public function localizedCategory(?string $locale = null): string
    {
        return (string) $this->localizedField('category', $locale);
    }

    private function localizedField(string $prefix, ?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        $primary = $locale === 'id' ? "{$prefix}_id" : "{$prefix}_en";
        $fallback = $locale === 'id' ? "{$prefix}_en" : "{$prefix}_id";

        $value = $this->{$primary};
        if (is_string($value) && trim($value) !== '') {
            return $value;
        }

        $fallbackValue = $this->{$fallback};
        return is_string($fallbackValue) && trim($fallbackValue) !== '' ? $fallbackValue : null;
    }
}
