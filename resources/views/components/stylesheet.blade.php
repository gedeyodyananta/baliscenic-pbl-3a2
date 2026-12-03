@props(['file'])

@php
    $path = 'css/'.$file;
    $version = hash_file('sha256', public_path($path));
@endphp
<link rel="stylesheet" href="{{ asset($path) }}?v={{ $version }}">
