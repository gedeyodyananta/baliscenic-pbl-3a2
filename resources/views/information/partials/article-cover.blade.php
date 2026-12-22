@php
    $fallbackPhoto = match ($article->slug) {
        'destinasi-air-terjun-bali' => 'destinations/twin-waterfalls.webp',
        'tips-wisata-alam-bali' => ($priorityImage ?? false)
            ? 'destinations/gallery/jatiluwih-terraces-under-clouds.webp'
            : 'destinations/rice-terraces-landscape.webp',
        default => 'home-hero-coastal-landscape.webp',
    };
    $disk = Storage::disk('public');
    $hasCover = $article->cover_image && $disk->exists($article->cover_image);
    $imageUrl = $hasCover
        ? $disk->url($article->cover_image)
        : asset('images/' . $fallbackPhoto);
    $dimensions = ($priorityImage ?? false)
        ? @getimagesize($hasCover ? $disk->path($article->cover_image) : public_path('images/'.$fallbackPhoto))
        : false;
@endphp
<img class="{{ $imageClass ?? 'information-cover-image' }}"
     src="{{ $imageUrl }}"
     alt="{{ $hasCover ? $article->localizedTitle() : '' }}"
     width="{{ $dimensions[0] ?? 1200 }}"
     height="{{ $dimensions[1] ?? 675 }}"
     @if($priorityImage ?? false) fetchpriority="high" @else loading="lazy" @endif
     decoding="async">
