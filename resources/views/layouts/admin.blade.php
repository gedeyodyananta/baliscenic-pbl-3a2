<!DOCTYPE html>
<html lang="@yield('document_lang', 'id')">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#142A1E">
    @include('layouts.partials.branding-head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/admin.css', 'resources/js/icons.js'])
    @yield('styles')
</head>
<body class="adm-body">
<div class="adm-sidebar-backdrop" id="admSidebarBackdrop" aria-hidden="true"></div>
<div class="adm-shell">
    @include('admin.partials.sidebar')

    <div class="adm-main">
        <header class="adm-topbar">
            <div class="adm-topbar-start">
                <button type="button" class="adm-mobile-toggle" id="admMobileToggle" aria-label="Buka menu admin" aria-expanded="false" aria-controls="adm-sidebar">
                    <i data-lucide="menu" aria-hidden="true"></i>
                </button>
                <h1 class="adm-topbar-title">@yield('page_title', 'Dasbor')</h1>
            </div>
            <div class="adm-topbar-actions">
                <a href="{{ url('/') }}" class="adm-btn adm-btn-outline adm-btn-sm" target="_blank" rel="noopener">
                    <i data-lucide="globe" aria-hidden="true"></i> Lihat Situs
                </a>
                @yield('top_actions')
            </div>
        </header>

        <main class="adm-content" id="adm-main-content">
            @if($errors->any())
                <div class="adm-alert adm-alert-error" role="alert">
                    <i data-lucide="circle-alert" aria-hidden="true"></i>
                    <div>
                        <p>{{ __('review.correct_form') }}</p>
                        <ul>
                            @foreach($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<x-site-notifications />
@stack('scripts')
<dialog class="adm-confirm-overlay" id="admConfirmModal" aria-labelledby="admConfirmTitle" aria-describedby="admConfirmMessage">
    <div class="adm-confirm-modal">
        <div class="adm-confirm-icon"><i data-lucide="circle-alert"></i></div>
        <h3 id="admConfirmTitle">{{ __('review.confirm_action') }}</h3>
        <p id="admConfirmMessage">{{ __('review.confirm_help') }}</p>
        <div class="adm-confirm-actions">
            <button type="button" class="adm-btn adm-btn-outline" id="admConfirmCancel" autofocus>{{ __('review.cancel') }}</button>
            <button type="button" class="adm-btn adm-btn-danger" id="admConfirmContinue" data-default-label="{{ __('review.continue') }}">{{ __('review.continue') }}</button>
        </div>
    </div>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-submit-filter]').forEach((field) => {
        field.addEventListener('change', () => field.form.requestSubmit());
    });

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
            toggle.setAttribute('aria-label', shouldOpen ? 'Tutup menu admin' : 'Buka menu admin');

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
    let confirmTrigger = null;
    let confirmedForm = null;

    window.admConfirmSubmit = function (event, message, continueLabel = confirmContinue.dataset.defaultLabel) {
        const form = event.currentTarget.form || event.currentTarget;
        if (form === confirmedForm) return;

        event.preventDefault();
        if (confirmModal.open) return;
        confirmForm = form;
        confirmTrigger = event.submitter || (event.currentTarget === confirmForm ? document.activeElement : event.currentTarget);
        confirmMessage.textContent = message;
        confirmContinue.textContent = continueLabel;
        confirmModal.showModal();
        confirmCancel.focus();
    };

    confirmCancel?.addEventListener('click', () => {
        confirmModal.close();
        confirmForm = null;
    });
    confirmContinue?.addEventListener('click', () => {
        if (!confirmForm) return;
        const form = confirmForm;
        const submitter = confirmTrigger?.form === form && confirmTrigger.type === 'submit' ? confirmTrigger : undefined;
        confirmModal.close();
        confirmForm = null;
        confirmedForm = form;
        try {
            form.requestSubmit(submitter);
        } finally {
            confirmedForm = null;
        }
    });
    confirmModal?.addEventListener('click', (event) => {
        if (event.target === confirmModal) {
            confirmModal.close();
            confirmForm = null;
        }
    });
    confirmModal?.addEventListener('close', () => {
        confirmForm = null;
        confirmTrigger?.focus({ preventScroll: true });
        confirmTrigger = null;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        if (confirmModal?.open) return;

        if (mobileNav.matches && sidebar?.classList.contains('open')) {
            setSidebarOpen?.(false);
        }
    });
});
</script>
@include('layouts.partials.form-navigation')
<script src="{{ asset('js/admin-activity.js') }}?v={{ hash_file('sha256', public_path('js/admin-activity.js')) }}" defer></script>
@yield('scripts')
</body>
</html>
