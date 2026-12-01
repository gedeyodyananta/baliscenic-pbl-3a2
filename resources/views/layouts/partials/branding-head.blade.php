@php
    $rawTabTitle = trim($__env->yieldContent('tab_title', $__env->yieldContent('title', '')));

    if (isset($brandingTabTitle) && $rawTabTitle === '') {
        $rawTabTitle = $brandingTabTitle;
    }

    if (request()->routeIs('home')) {
        $browserTitle = 'Bali Scenic';
    } else {
        $pageName = preg_replace('/(?:\s*(?:\||,)\s*(?:Bali Scenic|Avondora Travels))+$/iu', '', $rawTabTitle);
        $pageName = trim($pageName) ?: 'Page';
        $pageName = \Illuminate\Support\Str::limit($pageName, 48, '…');
        $browserTitle = $pageName . ' | Bali Scenic';
    }
@endphp
<title>{{ $browserTitle }}</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('assets/branding/favicon.svg') }}" sizes="any">
<link rel="manifest" href="{{ asset('site.webmanifest') }}" type="application/manifest+json">
