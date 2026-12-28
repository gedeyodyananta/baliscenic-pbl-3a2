<span class="rv-stars" role="img" aria-label="{{ $rating }}/5">
    @for($star = 1; $star <= 5; $star++)
        <i data-lucide="star" aria-hidden="true" @class(['rv-star', 'rv-star--filled' => $star <= $rating, 'rv-star--empty' => $star > $rating])></i>
    @endfor
    <span class="rv-rating-num" aria-hidden="true">{{ $rating }}/5</span>
</span>
