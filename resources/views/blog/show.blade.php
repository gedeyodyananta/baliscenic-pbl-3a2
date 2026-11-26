@extends('layouts.app')
@section('title', $post->title . ' | Bali SCENIC Informations')
@section('meta_description', $post->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($post->content ?? ''), 160))
@section('styles')
<link rel="stylesheet" href="{{ asset('css/blog.css') }}">
@endsection

@section('content')
<section class="blog-post-hero" @if($post->cover_image) style="background-image:url('{{ asset($post->cover_image) }}');" @endif>
    <div class="blog-post-hero-overlay"></div>
    <div class="container blog-post-hero-content">
        @if($post->category)
            <span class="blog-card-cat">{{ $post->category }}</span>
        @endif
        <h1>{{ $post->title }}</h1>
        <p class="blog-post-date"><i class="fa-regular fa-calendar"></i> {{ optional($post->published_at)->format('F j, Y') }}</p>
    </div>
</section>

<section class="container blog-post-layout">
    <article class="blog-post-content">
        @if($post->excerpt)
            <p class="blog-post-lead">{{ $post->excerpt }}</p>
        @endif
        <div class="blog-post-body">{!! nl2br(e($post->content)) !!}</div>
    </article>

    @if($recent->isNotEmpty())
        <aside class="blog-sidebar">
            <h3>Recent Articles</h3>
            <ul>
                @foreach($recent as $item)
                    <li><a href="{{ route('informations.show', $item->slug) }}">{{ $item->title }}</a></li>
                @endforeach
            </ul>
        </aside>
    @endif
</section>
@endsection
