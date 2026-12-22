<?php

namespace App\Models;

use App\Models\Scopes\ExcludeDemoRecords;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        'ticket_description_id',
        'ticket_description_en',
        'slug',
        'is_active',
        'availability_status',
        'cover_image',
        'sort_order',
        'opening_hours',
        'open_days',
        'address',
        'address_en',
        'maps_url',
        'facilities',
        'facilities_en',
        'visitor_guidelines',
        'visitor_guidelines_en',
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

    public function localizedTicketDescription(): ?string
    {
        $description = app()->getLocale() === 'id'
            ? $this->ticket_description_id
            : $this->ticket_description_en;

        return filled($description) ? $description : null;
    }

    public function getAverageRatingAttribute(): float
    {
        return round($this->latestVerifiedReviewerReviews()->avg('rating') ?? 0, 1);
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

    public function localizedAddress(): ?string
    {
        if (app()->getLocale() === 'en') {
            return filled($this->address_en) ? $this->address_en : (filled($this->address) ? $this->address : null);
        }

        return filled($this->address) ? $this->address : null;
    }

    public function localizedFacilities(): ?string
    {
        if (app()->getLocale() === 'en') {
            return filled($this->facilities_en) ? $this->facilities_en : (filled($this->facilities) ? $this->facilities : null);
        }

        return filled($this->facilities) ? $this->facilities : null;
    }

    public function localizedVisitorGuidelines(): ?string
    {
        if (app()->getLocale() === 'en') {
            return filled($this->visitor_guidelines_en) ? $this->visitor_guidelines_en : (filled($this->visitor_guidelines) ? $this->visitor_guidelines : null);
        }

        return filled($this->visitor_guidelines) ? $this->visitor_guidelines : null;
    }

    /** Returns true when at least one Visitor Information field has content. */
    public function hasVisitorInformation(): bool
    {
        return filled($this->opening_hours)
            || filled($this->open_days)
            || $this->localizedAddress() !== null
            || filled($this->maps_url)
            || $this->localizedFacilities() !== null
            || $this->localizedVisitorGuidelines() !== null;
    }

    /**
     * Returns the localized operating days label.
     * Known canonical keys (e.g. "daily") are looked up via translation.
     * Unknown values are returned as-is (safe fallback for legacy data).
     */
    public function localizedOpenDays(): ?string
    {
        if (!filled($this->open_days)) {
            return null;
        }

        $key = 'app.dest_open_days_' . $this->open_days;
        $translated = __($key);

        // __() returns the key string when the translation is missing
        return $translated !== $key ? $translated : $this->open_days;
    }

    /**
     * Returns the localized opening hours string.
     * Known canonical keys (e.g. "24h") are looked up via translation.
     * Time-range strings (e.g. "08.00–17.00 WITA") are locale-neutral and returned as-is.
     */
    public function localizedOpeningHours(): ?string
    {
        if (!filled($this->opening_hours)) {
            return null;
        }

        $key = 'app.dest_hours_' . $this->opening_hours;
        $translated = __($key);

        return $translated !== $key ? $translated : $this->opening_hours;
    }

    public function localizedCategory(): ?string
    {
        return static::translateCategory($this->category);
    }

    public function displayLocation(?string $fallback = null): string
    {
        $raw = trim((string) $this->location);
        if ($raw === '') {
            return $fallback ?? 'Bali';
        }

        $cleaned = preg_replace('/(?:\s*,\s*|\s+)Indonesia$/i', '', $raw);
        $cleaned = trim((string) $cleaned, " \t\n\r\0\x0B,");

        return $cleaned !== '' ? $cleaned : ($fallback ?? 'Bali');
    }

    public static function localImageUrls(): array
    {
        return [
            'air-terjun-sekumpul' => asset('images/destinations/twin-waterfalls.webp'),
        ];
    }

    public function cardImageUrl(?array $localDestinationImages = null): ?string
    {
        $localDestinationImages ??= static::localImageUrls();

        $coverImage = $this->cover_image && Storage::disk('public')->exists($this->cover_image)
            ? asset('storage/' . $this->cover_image)
            : null;

        return $coverImage
            ?? $localDestinationImages[$this->slug]
            ?? $this->photos->first(fn (DestinationPhoto $photo) => $photo->fileExists())?->url;
    }

    public static function translateCategory(?string $category, ?string $locale = null): ?string
    {
        if (empty($category)) {
            return $category;
        }

        $key = 'app.category_' . Str::slug($category, '_');
        $translated = __($key, [], $locale);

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
        return $this->reviews()->approved();
    }

    public function latestVerifiedReviewerReviews()
    {
        $ranked = Review::query()
            ->approved()
            ->whereHas('booking', fn (Builder $query): Builder => $query->withVerifiedPaymentEvidence())
            ->join('bookings as reviewer_bookings', 'reviewer_bookings.id', '=', 'reviews.booking_id')
            ->whereNotNull('reviewer_bookings.user_id')
            ->select('reviews.id')
            ->selectRaw('ROW_NUMBER() OVER (
                PARTITION BY reviews.destination_id, reviewer_bookings.user_id
                ORDER BY reviews.created_at DESC, reviews.id DESC
            ) AS reviewer_rank');

        return $this->reviews()->whereIn('reviews.id', DB::query()
            ->fromSub($ranked->toBase(), 'ranked_reviews')
            ->select('id')
            ->where('reviewer_rank', 1));
    }

    public function scopeWithRatingSummary(Builder $query): Builder
    {
        return $query
            ->withCount(['latestVerifiedReviewerReviews as approved_reviews_count'])
            ->withAvg('latestVerifiedReviewerReviews as approved_reviews_avg_rating', 'rating');
    }

    public function demoReviews()
    {
        return $this->reviews()->withoutGlobalScope(ExcludeDemoRecords::class)
            ->where('reviews.is_demo', true)
            ->approved()
            ->whereHas('booking', fn ($booking) => $booking->withoutGlobalScope(ExcludeDemoRecords::class)
                ->where('bookings.is_demo', true)
                ->whereColumn('bookings.destination_id', 'reviews.destination_id'));
    }

    public function publicReviews()
    {
        return $this->approvedReviews()->withoutGlobalScope(ExcludeDemoRecords::class)
            ->where(fn ($reviews) => $reviews->where('reviews.is_demo', false)
                ->orWhereIn('reviews.id', $this->demoReviews()->select('reviews.id')->getQuery()));
    }
}
