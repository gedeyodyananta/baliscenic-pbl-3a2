<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#123C24">
    <title>@yield('title', 'Admin') | Avondora Travels</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @yield('styles')
</head>
<body class="adm-body">
<div class="adm-sidebar-backdrop" id="admSidebarBackdrop"></div>
<div class="adm-shell">
    @include('admin.partials.sidebar')

    <div class="adm-main">
        <header class="adm-topbar">
            <div style="display:flex;align-items:center;gap:12px;">
                <button type="button" class="adm-mobile-toggle" id="admMobileToggle" aria-label="Open admin menu" aria-expanded="false">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h2>@yield('page_title', 'Dashboard')</h2>
            </div>
            <div style="display:flex;gap:10px;align-items:center;">
                <a href="{{ url('/') }}" class="adm-btn adm-btn-outline adm-btn-sm" target="_blank" rel="noopener">
                    <i class="fa-solid fa-globe"></i> View Website
                </a>
                @yield('top_actions')
            </div>
        </header>

        <main class="adm-content" id="adm-main-content">
            @include('admin.partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.querySelector('.adm-sidebar');
    const backdrop = document.getElementById('admSidebarBackdrop');
    const toggle = document.getElementById('admMobileToggle');
    if (!sidebar || !toggle) return;

    function setOpen(open) {
        sidebar.classList.toggle('open', open);
        backdrop?.classList.toggle('show', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Close admin menu' : 'Open admin menu');
    }

    toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
    backdrop?.addEventListener('click', () => setOpen(false));
});
</script>
@yield('scripts')
</body>
</html>
