<?php

namespace App\Models;

use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Destination extends Model
{
    public const AVAILABILITY_AVAILABLE = 'available';
    public const AVAILABILITY_TEMPORARILY_CLOSED = 'temporarily_closed';

    protected $fillable = [
        'name',
        'name_en',
        'description',
        'description_en',
        'location',
        'category',
        'additional_information',
        'additional_information_en',
        'ticket_price',
        'slug',
        'is_active',
        'availability_status',
        'cover_image',
        'sort_order',
    ];

    protected $casts = [
        'ticket_price' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (self::where('slug', $slug)->exists()) {
            $slug = "$base-$i";
            $i++;
        }
        return $slug;
    }

    public function getFormattedTicketPriceAttribute(): string
    {
        return Rupiah::format((float) $this->ticket_price);
    }

    public function getAverageRatingAttribute(): float
    {
        return round($this->approvedReviews()->avg('rating') ?? 0, 1);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeAvailable($query)
    {
        return $query->where('availability_status', self::AVAILABILITY_AVAILABLE);
    }

    public function isAvailable(): bool
    {
        return ($this->availability_status ?? self::AVAILABILITY_AVAILABLE) === self::AVAILABILITY_AVAILABLE;
    }

    public function isTemporarilyClosed(): bool
    {
        return $this->availability_status === self::AVAILABILITY_TEMPORARILY_CLOSED;
    }

    public function localizedName(): string
    {
        if (app()->getLocale() === 'en' && !empty($this->name_en)) {
            return $this->name_en;
        }

        return $this->name;
    }

    public function localizedDescription(): ?string
    {
        if (app()->getLocale() === 'en') {
            return !empty($this->description_en) ? $this->description_en : null;
        }

        return $this->description;
    }

    public function localizedAdditionalInformation(): ?string
    {
        if (app()->getLocale() === 'en') {
            return !empty($this->additional_information_en) ? $this->additional_information_en : null;
        }

        return $this->additional_information;
    }

    public function localizedCategory(): ?string
    {
        return static::translateCategory($this->category);
    }

    public static function localImageUrls(): array
    {
        return [
            'pantai-kelingking'           => asset('images/destinations/candidasa.webp'),
            'sawah-terasering-jatiluwih'  => asset('images/destinations/jatiluwih.webp'),
            'gunung-batur'                => asset('images/destinations/batur.webp'),
            'air-terjun-sekumpul'         => asset('images/destinations/sekumpul.webp'),
            'danau-beratan-bedugul'       => asset('images/destinations/pura.webp')
                . '?v=' . filemtime(public_path('images/destinations/pura.webp')),
            'air-terjun-nungnung'         => asset('images/destinations/nungnung.webp'),
            'pantai-pasir-putih-candidasa'=> asset('images/destinations/candidasa.webp'),
            'hutan-mangrove-ngurah-rai'   => asset('images/destinations/forest-waterfall.webp'),
        ];
    }

    public function cardImageUrl(?array $localDestinationImages = null): ?string
    {
        $localDestinationImages ??= static::localImageUrls();

        // Only use cover_image if the file actually exists in storage
        $coverImage = null;
        if ($this->cover_image) {
            $storagePath = storage_path('app/public/' . $this->cover_image);
            if (file_exists($storagePath)) {
                $coverImage = asset('storage/' . $this->cover_image);
            }
        }

        return $coverImage
            ?? $localDestinationImages[$this->slug]
            ?? $this->photos->first()?->url;
    }

    public static function translateCategory(?string $category): ?string
    {
        if (empty($category)) {
            return $category;
        }

        $key = 'app.category_' . Str::slug($category, '_');
        $translated = __($key);

        return $translated !== $key ? $translated : $category;
    }

    public function photos()
    {
        return $this->hasMany(DestinationPhoto::class)->orderBy('sort_order');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function savedByUsers()
    {
        return $this->belongsToMany(User::class, 'saved_destinations')->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews()
    {
        return $this->reviews()->where('status', Review::STATUS_APPROVED);
    }
}
