<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#052F20">
    @include('layouts.partials.branding-head')
    <meta name="description" content="@yield('meta_description', 'Bali Scenic, your gateway to Bali\'s natural sanctuaries.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- Design system tokens (needed for --bs-* variables) --}}
    @vite(['resources/css/app.css'])
    <x-stylesheet file="task-controls.css" />
    <x-stylesheet file="public-theme.css" />
    <x-stylesheet file="auth.css" />
    <x-stylesheet file="site-notifications.css" />
    <script src="{{ asset('js/password-visibility.js') }}?v={{ hash_file('sha256', public_path('js/password-visibility.js')) }}" defer></script>

    <style>
        /* Overflow guard scoped to auth pages only */
        *, *::before, *::after { box-sizing: border-box; }
        html, body { width: 100%; max-width: 100%; overflow-x: hidden; margin: 0; padding: 0; }
    </style>
</head>
<body>
    <main id="main-content">
        @yield('content')
    </main>
    <x-site-notifications />
</body>
</html>
