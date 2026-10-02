@extends('layouts.app')
@section('title', 'Travel Journal | Avondora Travels')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/blog.css') }}">
@endsection

@section('content')
<section class="blog-hero">
    <div class="container">
        <p class="blog-hero-label">Avondora Travels Journal</p>
        <h1>Stories, Guides &amp; Inspiration</h1>
        <p>Curated insights for discerning travellers exploring Sri Lanka and the Maldives.</p>
    </div>
</section>

<section class="container blog-list">
    @forelse($posts as $post)
        <article class="blog-card">
            @if($post->cover_image)
                <a href="{{ url('/blog/' . $post->slug) }}" class="blog-card-img" style="background-image:url('{{ asset($post->cover_image) }}');"></a>
            @endif
            <div class="blog-card-body">
                @if($post->category)
                    <span class="blog-card-cat">{{ $post->category }}</span>
                @endif
                <h2><a href="{{ url('/blog/' . $post->slug) }}">{{ $post->title }}</a></h2>
                @if($post->excerpt)
                    <p>{{ $post->excerpt }}</p>
                @endif
                <div class="blog-card-meta">
                    <span><i class="fa-regular fa-calendar"></i> {{ optional($post->published_at)->format('M j, Y') }}</span>
                </div>
                <a href="{{ url('/blog/' . $post->slug) }}" class="blog-read-more">Read Article <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </article>
    @empty
        <div class="blog-empty">
            <h3>Articles coming soon</h3>
            <p>Our travel journal is being prepared. Check back shortly for destination guides and journey stories.</p>
        </div>
    @endforelse

    @if($posts->hasPages())
        <div class="blog-pagination">{{ $posts->links() }}</div>
    @endif
</section>
@endsection
