@extends('layouts.app')

@section('title', $destinasi->nama_destinasi . ', Bali Scenic')
@section('meta_description', Str::limit($destinasi->deskripsi, 160))

@section('content')

{{-- ── Hero foto (img, fetchpriority high, R-40) ── --}}
<section class="relative flex min-h-[420px] items-end overflow-hidden md:min-h-[480px]">
    @php $fotoCover = $destinasi->foto->first(); @endphp
    <img src="{{ $fotoCover ? $fotoCover->url : asset('images/home.webp') }}"
         alt="{{ $destinasi->nama_destinasi }}"
         class="absolute inset-0 h-full w-full object-cover"
         fetchpriority="high">
    {{-- Overlay duotone: legibilitas judul serif (R-01, purpose: readability) --}}
    <div class="absolute inset-0 [background:linear-gradient(to_top,rgba(0,0,0,0.78)_0%,rgba(0,0,0,0.25)_58%,transparent_100%)]"></div>

    <div class="container-page relative z-[2] w-full pb-10 pt-24">
        @if($destinasi->jenis_wisata_alam)
            <span class="mb-2.5 inline-flex items-center rounded-pill border border-white/20 bg-white/15 px-3 py-1 t-eyebrow text-white backdrop-blur-sm">
                {{ $destinasi->jenis_wisata_alam }}
            </span>
        @endif
        <h1 class="t-headline-lg text-white">{{ $destinasi->nama_destinasi }}</h1>
        <p class="mt-2 flex items-center gap-1.5 t-body-md text-white/85">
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
            <div>
                {{-- Galeri foto --}}
                @if($destinasi->foto->count() > 1)
                    <div class="mb-8 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        @foreach($destinasi->foto->skip(1) as $foto)
                            <div class="aspect-[4/3] overflow-hidden rounded-icon">
                                <img src="{{ $foto->url }}" alt="{{ $destinasi->nama_destinasi }}"
                                     loading="lazy" decoding="async"
                                     class="h-full w-full object-cover transition duration-500 hover:scale-105">
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Tentang destinasi --}}
                @if($destinasi->deskripsi)
                    <div class="mb-6 rounded-card border border-outline-variant/60 bg-surface-lowest p-7">
                        <h2 class="t-headline-sm text-primary">
                            {{ app()->getLocale() === 'id' ? 'Tentang Destinasi' : 'About This Destination' }}
                        </h2>
                        <p class="mt-3 t-body-md text-charcoal">{{ $destinasi->deskripsi }}</p>
                    </div>
                @endif

                {{-- Informasi lainnya --}}
                @if($destinasi->informasi_lainnya)
                    <div class="mb-6 rounded-card border border-outline-variant/60 bg-surface-lowest p-7">
                        <h2 class="t-headline-sm text-primary">
                            {{ app()->getLocale() === 'id' ? 'Informasi Lainnya' : 'Additional Information' }}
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
                                <span class="flex gap-0.5" aria-label="{{ $rataRating }} dari 5">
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
                                        {{ strtoupper(substr($u->pemesanan?->user?->nama ?? 'W', 0, 1)) }}
                                    </span>
                                    <strong class="t-body-sm text-charcoal">{{ $u->pemesanan?->user?->nama ?? 'Wisatawan' }}</strong>
                                </div>
                                <span class="flex gap-0.5" aria-label="{{ __('app.dest_reviews') }} {{ $u->rating }} dari 5">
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
            <div class="lg:sticky lg:top-24">
                <div class="rounded-card border border-outline-variant/60 bg-surface-lowest p-7 shadow-ambient">
                    <div class="mb-5 border-b border-outline-variant/60 pb-5 text-center">
                        <span class="mb-1 block t-body-sm text-charcoal-muted">{{ __('app.ticket_price') }}</span>
                        <span class="font-sans text-[28px] font-extrabold text-primary">{{ $destinasi->harga_format }}</span>
                        <span class="t-body-md text-charcoal-muted">{{ __('app.per_person') }}</span>
                    </div>

                    @auth
                        <a href="{{ route('pemesanan.create', ['destinasi_id' => $destinasi->id]) }}"
                           class="mb-3 flex items-center justify-center gap-2 rounded-pill bg-primary px-5 py-3.5 t-label-md text-on-primary transition hover:bg-primary-dark">
                            <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                            {{ __('app.dest_book_btn') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="mb-3 flex items-center justify-center gap-2 rounded-pill bg-primary px-5 py-3.5 t-label-md text-on-primary transition hover:bg-primary-dark">
                            <i class="fa-solid fa-user" aria-hidden="true"></i>
                            {{ app()->getLocale() === 'id' ? 'Login untuk Pesan' : 'Login to Book' }}
                        </a>
                        <p class="mt-3 text-center t-body-sm text-charcoal-muted">
                            {{ app()->getLocale() === 'id' ? 'Belum punya akun?' : "Don't have an account?" }}
                            <a href="{{ route('register') }}" class="font-semibold text-primary hover:text-primary-dark">
                                {{ app()->getLocale() === 'id' ? 'Daftar gratis' : 'Register free' }}
                            </a>
                        </p>
                    @endauth

                    <div class="mt-4 space-y-1.5 border-t border-outline-variant/60 pt-4 t-body-sm text-charcoal-muted">
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-clock text-primary" aria-hidden="true"></i>
                            {{ app()->getLocale() === 'id' ? 'Pembayaran dalam 24 jam' : 'Payment within 24 hours' }}
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved text-primary" aria-hidden="true"></i>
                            {{ app()->getLocale() === 'id' ? 'Pembayaran diverifikasi admin' : 'Admin-verified payment' }}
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
                               class="flex items-center gap-2.5 border-b border-outline-variant/60 py-2 transition last:border-0 hover:bg-surface-low">
                                <img src="{{ $fotoTerkait ? $fotoTerkait->url : asset('images/home.webp') }}"
                                     alt="{{ $terkait->nama_destinasi }}" loading="lazy" decoding="async"
                                     class="h-10 w-12 shrink-0 rounded-md object-cover">
                                <div>
                                    <p class="t-body-sm font-semibold text-charcoal">{{ $terkait->nama_destinasi }}</p>
                                    <p class="t-label-sm text-primary">{{ $terkait->harga_format }}</p>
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
