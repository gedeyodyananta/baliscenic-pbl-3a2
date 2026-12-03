@php
    $editorialPhotos = [
        'destinations/batur.webp',
        'destinations/jatiluwih.webp',
        'destinations/sekumpul.webp',
        'bedugul-danau-beratan.webp',
        'destinations/candidasa.webp',
    ];
    $fallbackPhoto = match ($article->slug) {
        'destinasi-air-terjun-bali' => 'destinations/sekumpul.webp',
        default => $editorialPhotos[abs(crc32($article->slug)) % count($editorialPhotos)],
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
