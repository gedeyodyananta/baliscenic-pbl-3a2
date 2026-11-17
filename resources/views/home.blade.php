@extends('layouts.app')
@section('body_class', 'page-home')
@section('main_class', 'main-home')
@section('title', 'Bali Scenic — ' . __('app.hero_subtitle'))
@section('meta_description', __('app.hero_subtitle'))

@section('styles')
<link rel="stylesheet" href="{{ asset('css/homepage.css') }}">
@endsection

@section('content')

{{-- ═══════════════════════════════════════════════════════
     HERO
═══════════════════════════════════════════════════════ --}}
<section class="hp-hero" id="home">
    <div class="hp-hero-bg"
         style="background-image:url('{{ asset('images/home.webp') }}');
                @if(!file_exists(public_path('images/home.webp')))
                background: linear-gradient(135deg, #002e1b 0%, #17452f 40%, #1f5a3d 70%, #0a3d26 100%);
                @endif"></div>
    <div class="hp-hero-overlay"></div>

    <div class="hp-hero-content">

        <div class="hp-hero-badge">
            <span class="hp-hero-badge-star">✦</span>
            <span>{{ __('app.hero_badge') }}</span>
            <span class="hp-hero-badge-star">✦</span>
        </div>

        <h1 class="hp-hero-title">{!! __('app.hero_title') !!}</h1>
        <p class="hp-hero-subtitle">{{ __('app.hero_subtitle') }}</p>

        <div class="hp-search">
            <form action="{{ route('destinasi.index') }}" method="GET">
                <div class="hp-search-inner">
                    <i class="fa-solid fa-magnifying-glass hp-search-icon"></i>
                    <input type="text" name="search"
                           placeholder="{{ __('app.hero_search_placeholder') }}">
                    <button type="submit" class="hp-search-btn">
                        {{ __('app.hero_search_btn') }}
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
            </form>
        </div>

        <div class="hp-hero-btns">
            <a href="{{ route('destinasi.index') }}" class="hp-btn-primary">
                {{ __('app.hero_explore_btn') }}
            </a>
            @guest
            <a href="{{ route('about') }}" class="hp-btn-ghost">
                {{ app()->getLocale() === 'id' ? 'CERITA KAMI' : 'OUR STORY' }}
            </a>
            @endguest
        </div>

    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     DESTINASI PILIHAN
═══════════════════════════════════════════════════════ --}}
<section class="hp-section" style="background:var(--bs-surface);">
    <div class="hp-inner">

        <div class="hp-section-header hp-reveal">
            <div>
                <span class="hp-eyebrow">{{ __('app.section_destinations') }}</span>
                <h2 class="hp-section-title">{{ __('app.section_destinations_h') }}</h2>
            </div>
            <a href="{{ route('destinasi.index') }}" class="hp-view-all">
                {{ __('app.view_all') }} <i class="fa-solid fa-arrow-right" style="font-size:10px;"></i>
            </a>
        </div>

        <div class="hp-dest-grid">
            @forelse($destinasi as $i => $dest)
            <a href="{{ route('destinasi.show', $dest->slug) }}"
               class="hp-dest-card hp-reveal hp-reveal-d{{ min($i+1, 3) }}">
                <div class="hp-dest-card-media">
                    @php $foto = $dest->foto->first(); @endphp
                    <img src="{{ $foto ? $foto->url : asset('images/home.webp') }}"
                         alt="{{ $dest->nama_destinasi }}" loading="lazy" decoding="async">
                    @if($dest->jenis_wisata_alam)
                        <span class="hp-dest-card-badge">
                            {{ strtoupper($dest->jenis_wisata_alam) }}
                        </span>
                    @endif
                </div>
                <div class="hp-dest-card-body">
                    <div>
                        <div class="hp-dest-card-loc">
                            <i class="fa-solid fa-location-dot"></i>
                            {{ $dest->lokasi ?? 'Bali' }}, Indonesia
                        </div>
                        <h3 class="hp-dest-card-name">{{ $dest->nama_destinasi }}</h3>
                        <p class="hp-dest-card-desc">{{ Str::limit($dest->deskripsi, 90) }}</p>
                    </div>
                    <div class="hp-dest-card-footer">
                        <div>
                            <span class="hp-dest-price-label">{{ __('app.ticket_price') }}</span>
                            <span class="hp-dest-price">
                                {{ $dest->harga_format }}
                                <span class="hp-dest-price-unit">{{ __('app.per_person') }}</span>
                            </span>
                        </div>
                        <span class="hp-dest-arrow">
                            <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </div>
                </div>
            </a>
            @empty
            <p style="grid-column:1/-1;text-align:center;padding:60px 0;
                      font-family:var(--font-sans);font-size:14px;color:var(--bs-on-surface-var);">
                {{ __('app.no_destinations') }}
            </p>
            @endforelse
        </div>

    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     STORY / ETHOS
═══════════════════════════════════════════════════════ --}}
<section class="hp-section hp-story">
    <div class="hp-inner">
        <div class="hp-story-grid">

            <div class="hp-story-media hp-reveal">
                @php $fotoStory = $destinasi->get(2)?->foto->first() ?? $destinasi->first()?->foto->first(); @endphp
                <img src="{{ $fotoStory ? $fotoStory->url : asset('images/home.webp') }}"
                     alt="Bali Scenic" loading="lazy">
                <div class="hp-story-caption">
                    <span class="hp-story-caption-title">
                        {{ app()->getLocale()==='id' ? 'Danau Tamblingan · Ketenangan Terjaga' : 'Lake Tamblingan · Serenity Preserved' }}
                    </span>
                    <span class="hp-story-caption-loc">Buleleng</span>
                </div>
            </div>

            <div class="hp-story-copy hp-reveal hp-reveal-d1">
                <span class="hp-eyebrow">
                    {{ app()->getLocale()==='id' ? 'PERJALANAN BERMAKNA' : 'MINDFUL JOURNEYS' }}
                </span>
                <h2 class="hp-story-title">
                    {{ app()->getLocale()==='id'
                        ? 'Pelan. Biarkan Alam Memimpin.'
                        : 'Slow Down. Let Nature Lead.' }}
                </h2>
                <p class="hp-story-text">
                    {{ app()->getLocale()==='id'
                        ? 'Di tepi air, waktu berjalan berbeda. Di antara hutan tua dan kabut pagi, danau-danau suci Bali menyimpan ketenangan yang dalam. Kami melangkah ringan untuk menghormati alam dan mendukung para penjaga desa setempat.'
                        : "At the water's edge, time moves differently. Between ancient forests and morning mist, Bali's sacred lakes hold a quiet, humble grace. We tread lightly to honor these waters and support village stewards." }}
                </p>
                <div class="hp-story-feats">
                    <div class="hp-story-feat">
                        <i class="fa-solid fa-leaf"></i>
                        <span class="hp-story-feat-title">
                            {{ app()->getLocale()==='id' ? 'Dukung Banjar Lokal' : 'Local Banjar Support' }}
                        </span>
                        <span class="hp-story-feat-desc">
                            {{ app()->getLocale()==='id' ? 'Kontribusi langsung ke desa' : 'Direct village welfare contributions' }}
                        </span>
                    </div>
                    <div class="hp-story-feat">
                        <i class="fa-solid fa-recycle"></i>
                        <span class="hp-story-feat-title">
                            {{ app()->getLocale()==='id' ? 'Bebas Plastik' : 'Plastic-Free Policy' }}
                        </span>
                        <span class="hp-story-feat-desc">
                            {{ app()->getLocale()==='id' ? 'Tanpa plastik sekali pakai' : 'Zero single-use plastic sanctuaries' }}
                        </span>
                    </div>
                </div>
                <a href="{{ route('about') }}" class="hp-btn-cta">
                    {{ app()->getLocale()==='id' ? 'JELAJAHI ETIKA KAMI' : 'EXPLORE OUR ETHOS' }}
                    <i class="fa-solid fa-arrow-right" style="font-size:11px;"></i>
                </a>
            </div>

        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     ULASAN
═══════════════════════════════════════════════════════ --}}
@if($ulasanTerbaru->count() > 0)
<section class="hp-section hp-reviews">
    <div class="hp-inner">
        <div class="hp-section-header hp-reveal">
            <div>
                <span class="hp-eyebrow">{{ __('app.section_reviews') }}</span>
                <h2 class="hp-section-title">{{ __('app.section_reviews_h') }}</h2>
            </div>
        </div>
        <div class="hp-reviews-grid">
            @foreach($ulasanTerbaru as $i => $ulasan)
            <div class="hp-review-card hp-reveal hp-reveal-d{{ min($i+1, 3) }}">
                <div class="hp-review-stars">
                    @for($s=1;$s<=5;$s++)
                        <i class="fa-solid fa-star"
                           style="color:{{ $s<=$ulasan->rating ? '#c59b27' : '#e0e2dc' }};"></i>
                    @endfor
                </div>
                <p class="hp-review-text">"{{ Str::limit($ulasan->komentar, 120) }}"</p>
                <p class="hp-review-author">{{ $ulasan->pemesanan?->user?->nama ?? 'Wisatawan' }}</p>
                <p class="hp-review-dest">{{ $ulasan->destinasi?->nama_destinasi ?? '' }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════════════════════════════════════════════
     FAQ
═══════════════════════════════════════════════════════ --}}
<section class="hp-section hp-faq">
    <div class="hp-faq-inner">
        <div class="hp-faq-header hp-reveal">
            <span class="hp-eyebrow">{{ __('app.faq_label') }}</span>
            <h2 class="hp-section-title">{{ __('app.faq_title') }}</h2>
            <p>{{ __('app.faq_subtitle') }}</p>
        </div>
        <div class="hp-faq-list">
            @foreach([
                ['q' => __('app.faq_1_q'), 'a' => __('app.faq_1_a')],
                ['q' => __('app.faq_2_q'), 'a' => __('app.faq_2_a')],
                ['q' => __('app.faq_3_q'), 'a' => __('app.faq_3_a')],
            ] as $i => $faq)
            <details class="hp-faq-item hp-reveal hp-reveal-d{{ $i+1 }}" {{ $i===0?'open':'' }}>
                <summary>
                    <h3>{{ $faq['q'] }}</h3>
                    <div class="hp-faq-icon">
                        <i class="fa-solid fa-chevron-down"></i>
                    </div>
                </summary>
                <div class="hp-faq-answer">{{ $faq['a'] }}</div>
            </details>
            @endforeach
        </div>
    </div>
</section>

@endsection

@section('scripts')
<script>
(function() {
    const io = new IntersectionObserver(function(entries) {
        entries.forEach(function(e) {
            if (e.isIntersecting) {
                e.target.classList.add('hp-visible');
                io.unobserve(e.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

    document.querySelectorAll('.hp-reveal').forEach(function(el) { io.observe(el); });
})();
</script>
@endsection
