@extends('layouts.app')

@section('title', $destinasi->nama_destinasi . ', Bali Scenic')
@section('meta_description', Str::limit($destinasi->deskripsi, 160))
@section('page_intro_title', $destinasi->nama_destinasi)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/destinations.css') }}">
@endsection

@section('content')

{{-- ── Hero foto (img, fetchpriority high, R-40) ── --}}
<section class="dest-show-hero relative flex min-h-[420px] items-end overflow-hidden md:min-h-[480px]">
    @php
        $fotoCover = $destinasi->foto->first();
        // Generic type-based fallback when a destination has no photos yet.
        // These are generic landscape images, not photos of the named destination,
        // so they must never carry the destination name in the alt text.
        [$fallbackSrc, $fallbackW, $fallbackH, $fallbackAlt] = match ($destinasi->jenis_wisata_alam) {
            'Waterfall'    => ['images/twin-waterfalls.webp', 1638, 2048, 'Twin waterfalls in a tropical ravine'],
            'Rice Terrace' => ['images/rice-terraces-landscape.webp', 1365, 2048, 'Rice terraces carved into a hillside'],
            'Mountain'     => ['images/volcanic-landscape.webp', 2048, 1365, 'Volcanic mountain landscape'],
            'Beach'        => ['images/home-hero-coastal-landscape.webp', 2048, 1536, 'Coastal landscape with green cliffs'],
            default        => ['images/home.webp', 1920, 1280, 'Bali nature landscape'],
        };
        $heroSrc = $fotoCover?->url ?? asset($fallbackSrc);
        $heroAlt = $fotoCover ? $destinasi->nama_destinasi : $fallbackAlt;
        $heroW = $fotoCover ? 1600 : $fallbackW;
        $heroH = $fotoCover ? 900 : $fallbackH;
    @endphp
    <img src="{{ $heroSrc }}"
         alt="{{ $heroAlt }}"
         class="absolute inset-0 h-full w-full object-cover"
         width="{{ $heroW }}" height="{{ $heroH }}" fetchpriority="high" decoding="async">
    <div class="absolute inset-0 [background:linear-gradient(to_top,rgba(0,0,0,0.78)_0%,rgba(0,0,0,0.25)_58%,transparent_100%)]"></div>

    <div class="container-page relative z-[2] w-full pb-10 pt-24">
        @if($destinasi->jenis_wisata_alam)
            <span class="mb-2.5 inline-flex items-center rounded-pill border border-white/20 bg-white/15 px-3 py-1 t-eyebrow text-white backdrop-blur-sm">
                {{ $destinasi->jenis_wisata_alam }}
            </span>
        @endif
        <h1 class="t-headline-lg text-white">{{ $destinasi->nama_destinasi }}</h1>
        <p class="dest-location mt-2 flex items-center gap-1.5 t-body-md text-white/85">
            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
            {{ $destinasi->lokasi ?? 'Bali' }}, Indonesia
        </p>
    </div>
</section>

{{-- ── Konten ── --}}
<section class="bg-canvas">
    <div class="container-page py-12">
        <div class="grid items-start gap-8 lg:grid-cols-[1fr_320px]">

            {{-- Kiri: detail --}}
            <div class="dest-show-content">
                {{-- Galeri foto --}}
                @if($destinasi->foto->count() > 1)
                    <div class="mb-8 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        @foreach($destinasi->foto->skip(1) as $foto)
                            <div class="aspect-[4/3] overflow-hidden rounded-icon">
                                <img src="{{ $foto->url }}" alt="{{ $destinasi->nama_destinasi }}"
                                     width="600" height="450" loading="lazy" decoding="async"
                                     class="h-full w-full object-cover transition duration-500 hover:scale-105">
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Tentang destinasi --}}
                @if($destinasi->deskripsi)
                    <div class="mb-6 rounded-card border border-outline-variant/60 bg-surface-lowest p-7">
                        <h2 class="t-headline-sm text-primary">
                            {{ __('app.dest_about') }}
                        </h2>
                        <p class="mt-3 t-body-md text-charcoal">{{ $destinasi->deskripsi }}</p>
                    </div>
                @endif

                {{-- Informasi lainnya --}}
                @if($destinasi->informasi_lainnya)
                    <div class="mb-6 rounded-card border border-outline-variant/60 bg-surface-lowest p-7">
                        <h2 class="t-headline-sm text-primary">
                            {{ __('app.dest_additional') }}
                        </h2>
                        <p class="mt-3 t-body-md text-charcoal">{{ $destinasi->informasi_lainnya }}</p>
                    </div>
                @endif

                {{-- Ulasan --}}
                <div class="rounded-card border border-outline-variant/60 bg-surface-lowest p-7">
                    <div class="mb-5 flex items-center justify-between">
                        <h2 class="t-headline-sm text-primary">
                            {{ __('app.dest_reviews') }}
                            @if($jumlahUlasan > 0)
                                <span class="t-body-sm font-normal text-charcoal-muted">({{ $jumlahUlasan }})</span>
                            @endif
                        </h2>
                        @if($jumlahUlasan > 0)
                            <div class="flex items-center gap-1.5">
                                <span class="flex gap-0.5" aria-label="{{ $rataRating }} {{ __('app.dest_rating_of') }} 5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fa-solid fa-star text-sm {{ $i <= round($rataRating) ? 'text-gold' : 'text-outline-variant' }}" aria-hidden="true"></i>
                                    @endfor
                                </span>
                                <strong class="t-label-md text-charcoal">{{ number_format($rataRating, 1) }}</strong>
                            </div>
                        @endif
                    </div>

                    @forelse($ulasan as $u)
                        <div class="border-b border-outline-variant/60 py-4 last:border-0">
                            <div class="mb-1.5 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-on-primary t-label-sm">
                                        {{ strtoupper(substr($u->pemesanan?->user?->nama ?? __('app.dest_visitor'), 0, 1)) }}
                                    </span>
                                    <strong class="t-body-sm text-charcoal">{{ $u->pemesanan?->user?->nama ?? __('app.dest_visitor') }}</strong>
                                </div>
                                <span class="flex gap-0.5" aria-label="{{ __('app.dest_reviews') }} {{ $u->rating }} {{ __('app.dest_rating_of') }} 5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fa-solid fa-star text-xs {{ $i <= $u->rating ? 'text-gold' : 'text-outline-variant' }}" aria-hidden="true"></i>
                                    @endfor
                                </span>
                            </div>
                            @if($u->komentar)
                                <p class="t-body-sm text-charcoal-muted">{{ $u->komentar }}</p>
                            @endif
                            <small class="t-body-sm text-charcoal-muted">{{ $u->created_at->diffForHumans() }}</small>
                        </div>
                    @empty
                        <p class="t-body-sm py-6 text-center text-charcoal-muted">{{ __('app.dest_no_reviews') }}</p>
                    @endforelse
                </div>
            </div>

            {{-- Kanan: sidebar booking --}}
            <div class="dest-sidebar lg:sticky lg:top-24">
                <div class="rounded-card border border-outline-variant/60 bg-surface-lowest p-7 shadow-ambient">
                    <div class="mb-5 border-b border-outline-variant/60 pb-5 text-center">
                        <span class="mb-1 block t-body-sm text-charcoal-muted">{{ __('app.ticket_price') }}</span>
                        <span class="font-sans text-[28px] font-extrabold text-primary">{{ $destinasi->harga_format }}</span>
                        <span class="t-body-md text-charcoal-muted">{{ __('app.per_person') }}</span>
                    </div>

                    @auth
                        <a href="{{ route('pemesanan.create', ['destinasi_id' => $destinasi->id]) }}"
                           class="dest-btn-cta mb-3 flex items-center justify-center gap-2 rounded-pill bg-primary px-5 py-3.5 min-h-[44px] t-label-md text-on-primary transition hover:bg-primary-dark">
                            <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                            {{ __('app.dest_book_btn') }}
                        </a>
                    @else
                        <a href="{{ route('login', ['booking_destination' => $destinasi->slug]) }}"
                           class="dest-btn-cta mb-3 flex items-center justify-center gap-2 rounded-pill bg-primary px-5 py-3.5 min-h-[44px] t-label-md text-on-primary transition hover:bg-primary-dark">
                            <i class="fa-solid fa-user" aria-hidden="true"></i>
                            {{ __('app.dest_login_book') }}
                        </a>
                        <p class="mt-3 text-center t-body-sm text-charcoal-muted">
                            {{ __('app.dest_no_account') }}
                            <a href="{{ route('register') }}" class="dest-register-link font-semibold text-primary hover:text-primary-dark">
                                {{ __('app.dest_register') }}
                            </a>
                        </p>
                    @endauth

                    <div class="mt-4 space-y-1.5 border-t border-outline-variant/60 pt-4 t-body-sm text-charcoal-muted">
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-clock text-primary" aria-hidden="true"></i>
                            {{ __('app.dest_pay_24h') }}
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved text-primary" aria-hidden="true"></i>
                            {{ __('app.dest_pay_verified') }}
                        </div>
                    </div>
                </div>

                {{-- Destinasi terkait --}}
                @if($destinasiTerkait->count() > 0)
                    <div class="mt-5 rounded-card border border-outline-variant/60 bg-surface-lowest p-5">
                        <h3 class="mb-3.5 t-eyebrow text-primary">{{ __('app.dest_related') }}</h3>
                        @foreach($destinasiTerkait as $terkait)
                            @php $fotoTerkait = $terkait->foto->first(); @endphp
                            <a href="{{ route('destinasi.show', $terkait->slug) }}"
                               class="dest-related-link flex items-center gap-2.5 border-b border-outline-variant/60 py-2 transition last:border-0 hover:bg-surface-low">
                                <img src="{{ $fotoTerkait ? $fotoTerkait->url : asset('images/home.webp') }}"
                                     alt="{{ $terkait->nama_destinasi }}" width="96" height="80"
                                     loading="lazy" decoding="async"
                                     class="h-10 w-12 shrink-0 rounded-md object-cover">
                                <div>
                                    <p class="t-body-sm font-semibold text-charcoal">{{ $terkait->nama_destinasi }}</p>
                                    <p class="dest-related-price t-label-sm text-primary">{{ $terkait->harga_format }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>
    </div>
</section>

@endsection
