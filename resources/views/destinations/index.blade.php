@extends('layouts.app')

@section('title', __('app.nav_destinations') . ', Bali Scenic')
@section('meta_description', __('app.info_subtitle'))

@section('content')

{{-- ── Header editorial (DESIGN.md: hero category) ── --}}
<section class="bg-primary text-on-primary">
    <div class="container-page py-14 md:py-20">
        <span class="t-eyebrow text-white/70">{{ __('app.section_destinations') }}</span>
        <h1 class="t-headline-lg text-on-primary mt-3 max-w-[640px]">{{ __('app.section_destinations_h') }}</h1>
    </div>
</section>

{{-- ── Filter bar (DESIGN.md: chips on light surface) ── --}}
<section class="bg-surface-low border-b border-outline-variant/60">
    <div class="container-page py-5">
        <form action="{{ route('destinasi.index') }}" method="GET" class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex flex-1 min-w-[220px] items-center gap-2 rounded-pill border border-outline-variant/70 bg-surface-lowest py-1.5 pl-4 pr-1.5 transition focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/40">
                    <i class="fa-solid fa-magnifying-glass text-sm text-primary" aria-hidden="true"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="{{ __('app.dest_search_placeholder') }}"
                           aria-label="{{ __('app.dest_search_placeholder') }}"
                           class="flex-1 border-0 bg-transparent text-sm text-on-surface outline-none placeholder:text-charcoal-muted">
                    <button type="submit"
                            class="shrink-0 rounded-pill bg-primary px-5 py-2 t-label-sm text-on-primary transition hover:bg-primary-dark">
                        {{ __('app.dest_filter_btn') }}
                    </button>
                </div>
                <input type="hidden" name="jenis" value="{{ request('jenis') }}">
                @if(request()->hasAny(['search', 'jenis']))
                    <a href="{{ route('destinasi.index') }}"
                       class="inline-flex items-center gap-1.5 rounded-pill border border-outline-variant/70 px-3.5 py-2 t-label-sm text-charcoal transition hover:border-primary hover:text-primary">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i> {{ __('app.dest_reset') }}
                    </a>
                @endif
            </div>

            @if($jenisWisata->count() > 0)
                @php
                    $baseParams = array_filter(
                        ['search' => request('search')],
                        fn($v) => $v !== null && $v !== ''
                    );
                @endphp
                <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('app.dest_filter_all') }}">
                    <a href="?{{ http_build_query($baseParams) }}"
                       class="chip @if(!request()->filled('jenis')) chip-active @endif"
                       @if(!request()->filled('jenis')) aria-current="true" @endif>
                        {{ __('app.dest_filter_all') }}
                    </a>
                    @foreach($jenisWisata as $jenis)
                        @php
                            $params = array_filter(
                                ['search' => request('search'), 'jenis' => $jenis],
                                fn($v) => $v !== null && $v !== ''
                            );
                        @endphp
                        <a href="?{{ http_build_query($params) }}"
                           class="chip @if(request('jenis') === $jenis) chip-active @endif"
                           @if(request('jenis') === $jenis) aria-current="true" @endif>
                            {{ $jenis }}
                        </a>
                    @endforeach
                </div>
            @endif
        </form>
    </div>
</section>

{{-- ── Daftar destinasi ── --}}
<section class="bg-canvas">
    <div class="container-page py-10 md:py-14">

        @if($destinasi->isEmpty())
            {{-- Empty state (R-27): jelaskan kenapa kosong + aksi reset --}}
            <div class="py-20 text-center">
                <i class="fa-solid fa-map-location-dot text-5xl text-outline-variant" aria-hidden="true"></i>
                <p class="t-body-lg mt-4 text-charcoal-muted">{{ __('app.dest_not_found') }}</p>
                <a href="{{ route('destinasi.index') }}"
                   class="mt-4 inline-flex t-label-md text-primary hover:text-primary-dark">
                    {{ __('app.dest_reset') }}
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($destinasi as $dest)
                    @php
                        $foto         = $dest->foto->first();
                        $rating       = $dest->rata_rating;
                        $jumlahUlasan = $dest->ulasan_disetujui_count ?? 0;
                    @endphp
                    <article class="group flex flex-col overflow-hidden rounded-card border border-outline-variant/60 bg-surface-lowest transition duration-300 hover:-translate-y-1 hover:shadow-ambient">

                        {{-- Media --}}
                        <a href="{{ route('destinasi.show', $dest->slug) }}"
                           class="relative block aspect-[16/10] overflow-hidden bg-surface-low">
                            <img src="{{ $foto ? $foto->url : asset('images/home.webp') }}"
                                 alt="{{ $dest->nama_destinasi }}" loading="lazy" decoding="async"
                                 class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                            @if($dest->jenis_wisata_alam)
                                <span class="absolute left-3 top-3 rounded-pill bg-white/92 px-2.5 py-1 t-eyebrow text-primary">
                                    {{ $dest->jenis_wisata_alam }}
                                </span>
                            @endif
                        </a>

                        {{-- Body --}}
                        <div class="flex flex-1 flex-col p-5">
                            <div class="flex items-center gap-1.5 t-body-sm text-charcoal-muted">
                                <i class="fa-solid fa-location-dot text-primary" aria-hidden="true"></i>
                                <span>{{ $dest->lokasi ?? 'Bali' }}, Indonesia</span>
                            </div>
                            <h2 class="mt-1.5">
                                <a href="{{ route('destinasi.show', $dest->slug) }}"
                                   class="t-headline-sm text-on-surface transition hover:text-primary">
                                    {{ $dest->nama_destinasi }}
                                </a>
                            </h2>
                            <p class="mt-2 t-body-sm text-charcoal-muted">{{ Str::limit($dest->deskripsi, 90) }}</p>

                            {{-- Rating (bintang dekoratif, nilai numerik sumber aksesibel) --}}
                            @if($jumlahUlasan > 0)
                                <div class="mt-3 flex items-center gap-1.5">
                                    <span class="flex gap-0.5" aria-hidden="true">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="fa-solid fa-star text-xs {{ $i <= round($rating) ? 'text-gold' : 'text-outline-variant' }}"></i>
                                        @endfor
                                    </span>
                                    <span class="t-body-sm text-charcoal-muted">
                                        {{ number_format($rating, 1) }} ({{ $jumlahUlasan }} {{ __('app.dest_reviews') }})
                                    </span>
                                </div>
                            @endif

                            {{-- Footer: harga + aksi --}}
                            <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-outline-variant/60 pt-4">
                                <div>
                                    <span class="block t-eyebrow text-charcoal-muted">{{ __('app.ticket_price') }}</span>
                                    <span class="t-label-md text-primary">
                                        {{ $dest->harga_format }}
                                        <span class="font-normal text-charcoal-muted t-body-sm">{{ __('app.per_person') }}</span>
                                    </span>
                                </div>
                                <div class="flex gap-2">
                                    <a href="{{ route('destinasi.show', $dest->slug) }}"
                                       class="inline-flex items-center rounded-pill border border-outline-variant px-3.5 py-1.5 t-label-sm text-primary transition hover:border-primary hover:bg-primary hover:text-on-primary">
                                        {{ __('app.dest_detail_btn') }}
                                    </a>
                                    @auth
                                        <a href="{{ route('pemesanan.create', ['destinasi_id' => $dest->id]) }}"
                                           class="inline-flex items-center rounded-pill bg-primary px-3.5 py-1.5 t-label-sm text-on-primary transition hover:bg-primary-dark">
                                            {{ __('app.dest_book_btn') }}
                                        </a>
                                    @else
                                        <a href="{{ route('login') }}"
                                           class="inline-flex items-center rounded-pill bg-primary px-3.5 py-1.5 t-label-sm text-on-primary transition hover:bg-primary-dark">
                                            {{ __('app.dest_book_btn') }}
                                        </a>
                                    @endauth
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Pagination (Tailwind default view, query string preserved) --}}
            <div class="mt-10 flex justify-center">
                {{ $destinasi->withQueryString()->links('pagination::tailwind') }}
            </div>
        @endif
    </div>
</section>

@endsection
