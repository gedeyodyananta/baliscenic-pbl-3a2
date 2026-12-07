@props([
    'destination' => null,
    'variant' => 'card',
    'href' => null,
    'count' => null,
    'average' => null,
])

@php
    $reviewCount = (int) ($count ?? $destination?->approved_reviews_count ?? 0);
    $avgRating = $reviewCount > 0
        ? round((float) ($average ?? $destination?->approved_reviews_avg_rating ?? 0), 1)
        : 0.0;
    $formattedAvg = number_format($avgRating, 1);
    $countLabel = trans_choice('app.dest_review_count', $reviewCount, ['count' => $reviewCount]);
    $plainCountLabel = trim($countLabel, '()');
    $ariaLabel = __('app.dest_rating_aria', ['rating' => $formattedAvg, 'count' => $plainCountLabel]);
    $isDetail = $variant === 'detail';
@endphp

@if($reviewCount === 0)
    <p {{ $attributes->merge(['class' => 'dest-rating dest-rating--empty' . ($isDetail ? ' dest-rating--detail' : '')]) }}>
        {{ __('app.dest_rating_empty') }}
    </p>
@else
    <div {{ $attributes->merge(['class' => 'dest-rating' . ($isDetail ? ' dest-rating--detail' : '')]) }}>
        @if($isDetail)
            <span class="dest-rating__stars" role="img" aria-label="{{ $ariaLabel }}">
                @for($star = 1; $star <= 5; $star++)
                    @php
                        $fillPercent = max(0, min(100, ($avgRating - ($star - 1)) * 100));
                    @endphp
                    <span class="dest-rating__star-slot" aria-hidden="true">
                        <svg class="dest-rating__star dest-rating__star--track" viewBox="0 0 20 20" width="15" height="15">
                            <path d="M10 1.5l2.58 5.23 5.77.84-4.17 4.07.98 5.74L10 14.67l-5.16 2.71.98-5.74L1.65 7.57l5.77-.84L10 1.5z"/>
                        </svg>
                        <span class="dest-rating__star-fill" style="width: {{ number_format($fillPercent, 2, '.', '') }}%;">
                            <svg class="dest-rating__star dest-rating__star--filled" viewBox="0 0 20 20" width="15" height="15">
                                <path d="M10 1.5l2.58 5.23 5.77.84-4.17 4.07.98 5.74L10 14.67l-5.16 2.71.98-5.74L1.65 7.57l5.77-.84L10 1.5z"/>
                            </svg>
                        </span>
                    </span>
                @endfor
            </span>
        @else
            <svg class="dest-rating__star dest-rating__star--filled" viewBox="0 0 20 20" width="14" height="14" aria-hidden="true">
                <path d="M10 1.5l2.58 5.23 5.77.84-4.17 4.07.98 5.74L10 14.67l-5.16 2.71.98-5.74L1.65 7.57l5.77-.84L10 1.5z"/>
            </svg>
        @endif

        <span class="dest-rating__value" @unless($isDetail) aria-label="{{ $ariaLabel }}" @endunless>{{ $formattedAvg }}</span>

        @if($isDetail && $href)
            <a href="{{ $href }}" class="dest-rating__link">{{ $countLabel }}</a>
        @else
            <span class="dest-rating__count">{{ $countLabel }}</span>
        @endif
    </div>
@endif
