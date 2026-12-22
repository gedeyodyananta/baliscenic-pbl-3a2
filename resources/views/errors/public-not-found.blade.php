@extends('layouts.auth')

@section('title', __('app.not_found_title') . ' | Bali Scenic')
@section('meta_description', __('app.not_found_description'))

@section('content')
<x-auth-shell :recovery="true"
              :prominent="false"
              :divider="false"
              :title="__('app.not_found_title')"
              :subtitle="__('app.not_found_description')">
    <x-button :href="route('destinations.index')" variant="auth">{{ __('app.not_found_browse') }}</x-button>
</x-auth-shell>
@endsection
