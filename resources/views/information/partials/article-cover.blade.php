@php
    $editorialPhotos = [
        'destinations/batur.webp',
        'destinations/jatiluwih.webp',
        'destinations/sekumpul.webp',
        'bedugul-danau-beratan.webp',
        'destinations/candidasa.webp',
    ];
    $fallbackPhoto = $fallbackPhotoOverride
        ?? $editorialPhotos[abs(crc32($article->slug)) % count($editorialPhotos)];
    $imageUrl = $article->cover_image
        ? Storage::url($article->cover_image)
        : asset('images/' . $fallbackPhoto);
@endphp
<img class="{{ $imageClass ?? 'information-cover-image' }}"
     src="{{ $imageUrl }}"
     alt="{{ $article->cover_image ? $article->localizedTitle() : '' }}"
     width="1200"
     height="675"
     @if($priorityImage ?? false) fetchpriority="high" @else loading="lazy" @endif
     decoding="async">
