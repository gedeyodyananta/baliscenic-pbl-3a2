@php
    $fallbackPhoto = match ($article->slug) {
        'destinasi-air-terjun-bali' => 'destinations/twin-waterfalls.webp',
        'tips-wisata-alam-bali' => 'destinations/rice-terraces-landscape.webp',
        default => 'home-hero-coastal-landscape.webp',
    };
    $disk = Storage::disk('public');
    $hasCover = $article->cover_image && $disk->exists($article->cover_image);
    $imageUrl = $hasCover
        ? $disk->url($article->cover_image)
        : asset('images/' . $fallbackPhoto);
@endphp
<img class="{{ $imageClass ?? 'information-cover-image' }}"
     src="{{ $imageUrl }}"
     alt="{{ $hasCover ? $article->localizedTitle() : '' }}"
     width="1200"
     height="675"
     @if($priorityImage ?? false) fetchpriority="high" @else loading="lazy" @endif
     decoding="async">
