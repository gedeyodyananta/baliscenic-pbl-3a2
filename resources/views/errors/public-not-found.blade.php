@extends('layouts.auth')

@section('title', __('app.not_found_title') . ' | Bali Scenic')
@section('meta_description', __('app.not_found_description'))

@section('content')
<div class="auth-page auth-page--recovery">
    <div class="auth-card">
        <div class="auth-brand">
            <x-brand-logo class="auth-brand-logo" width="128" height="60" />
        </div>
        <div class="auth-heading">
            <h1 class="auth-title">{{ __('app.not_found_title') }}</h1>
            <p class="auth-subtitle">{{ __('app.not_found_description') }}</p>
        </div>
        <a class="auth-btn" href="{{ route('destinations.index') }}">{{ __('app.not_found_browse') }}</a>
    </div>
</div>
@endsection
