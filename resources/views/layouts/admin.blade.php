<!DOCTYPE html>
<html lang="@yield('document_lang', 'en')">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#123C24">
    @include('layouts.partials.branding-head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <x-stylesheet file="admin.css" />
    @yield('styles')
</head>
<body class="adm-body">
<div class="adm-sidebar-backdrop" id="admSidebarBackdrop" aria-hidden="true"></div>
<div class="adm-shell">
    @include('admin.partials.sidebar')

    <div class="adm-main">
        <header class="adm-topbar">
            <div style="display:flex;align-items:center;gap:12px;">
                <button type="button" class="adm-mobile-toggle" id="admMobileToggle" aria-label="Open admin menu" aria-expanded="false" aria-controls="adm-sidebar">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <h1 class="adm-topbar-title">@yield('page_title', 'Dashboard')</h1>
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
<dialog class="adm-confirm-overlay" id="admConfirmModal" aria-labelledby="admConfirmTitle" aria-describedby="admConfirmMessage">
    <div class="adm-confirm-modal">
        <div class="adm-confirm-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
        <h3 id="admConfirmTitle">{{ __('review.confirm_action') }}</h3>
        <p id="admConfirmMessage">{{ __('review.confirm_help') }}</p>
        <div class="adm-confirm-actions">
            <button type="button" class="adm-btn adm-btn-outline" id="admConfirmCancel">{{ __('review.cancel') }}</button>
            <button type="button" class="adm-btn adm-btn-danger" id="admConfirmContinue" data-default-label="{{ __('review.continue') }}">{{ __('review.continue') }}</button>
        </div>
    </div>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.querySelector('.adm-sidebar');
    const backdrop = document.getElementById('admSidebarBackdrop');
    const toggle = document.getElementById('admMobileToggle');
    const mobileNav = window.matchMedia('(max-width: 992px)');
    let setSidebarOpen = null;
    if (sidebar && toggle) {
        sidebar.id = 'adm-sidebar';

        function setOpen(open, restoreFocus = true) {
            const shouldOpen = mobileNav.matches && open;
            sidebar.classList.toggle('open', shouldOpen);
            sidebar.inert = mobileNav.matches && !shouldOpen;
            if (mobileNav.matches) {
                sidebar.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');
            } else {
                sidebar.removeAttribute('aria-hidden');
            }
            backdrop?.classList.toggle('show', shouldOpen);
            toggle.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            toggle.setAttribute('aria-label', shouldOpen ? 'Close admin menu' : 'Open admin menu');

            if (shouldOpen) {
                sidebar.querySelector('a[href], button:not([disabled])')?.focus();
            } else if (restoreFocus) {
                toggle.focus();
            }
        }

        setSidebarOpen = setOpen;
        setOpen(false, false);
        toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('open')));
        backdrop?.addEventListener('click', () => setOpen(false));
        mobileNav.addEventListener('change', () => {
            if (mobileNav.matches && sidebar.contains(document.activeElement)) {
                toggle.focus();
            }
            setOpen(false, false);
        });
    }

    const confirmModal = document.getElementById('admConfirmModal');
    const confirmMessage = document.getElementById('admConfirmMessage');
    const confirmCancel = document.getElementById('admConfirmCancel');
    const confirmContinue = document.getElementById('admConfirmContinue');
    let confirmForm = null;

    window.admConfirmSubmit = function (event, message, continueLabel = confirmContinue.dataset.defaultLabel) {
        event.preventDefault();
        confirmForm = event.currentTarget.form || event.currentTarget;
        confirmMessage.textContent = message;
        confirmContinue.textContent = continueLabel;
        if (!confirmModal.open) confirmModal.showModal();
        confirmContinue.focus();
    };

    confirmCancel?.addEventListener('click', () => {
        confirmModal.close();
        confirmForm = null;
    });
    confirmContinue?.addEventListener('click', () => {
        if (!confirmForm) return;
        const form = confirmForm;
        confirmModal.close();
        confirmForm = null;
        form.submit();
    });
    confirmModal?.addEventListener('click', (event) => {
        if (event.target === confirmModal) {
            confirmModal.close();
            confirmForm = null;
        }
    });
    confirmModal?.addEventListener('cancel', () => {
        confirmForm = null;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        if (confirmModal?.open) {
            event.preventDefault();
            confirmModal.close();
            confirmForm = null;
            return;
        }

        if (mobileNav.matches && sidebar?.classList.contains('open')) {
            setSidebarOpen?.(false);
        }
    });
});
</script>
@yield('scripts')
</body>
</html>
