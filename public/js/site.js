document.addEventListener('DOMContentLoaded', function () {

    // ── Mobile nav toggle ─────────────────────────────────────────────────────
    const navToggle = document.getElementById('navToggle');
    const navMenu   = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            const open = navMenu.classList.toggle('active');
            navToggle.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // ── Sticky header + scroll effect ────────────────────────────────────────
    const header = document.getElementById('siteHeader');
    if (header) {
        window.addEventListener('scroll', function () {
            const scrolled = window.scrollY > 40;
            header.classList.toggle('scrolled', scrolled);
            if (document.body.classList.contains('page-home')) {
                header.classList.toggle('header-transparent', !scrolled);
            }
        }, { passive: true });
    }

    // ── User dropdown toggle (klik tombol nama user) ──────────────────────────
    const userBtn      = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    if (userBtn && userDropdown) {
        userBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = userDropdown.style.opacity === '1';
            userDropdown.style.opacity    = isOpen ? '' : '1';
            userDropdown.style.visibility = isOpen ? '' : 'visible';
            userDropdown.style.transform  = isOpen ? '' : 'translateY(5px)';
        });
    }

    // ── Tombol ganti bahasa (AJAX → reload) ──────────────────────────────────
    function switchLang(btn) {
        const url = btn.dataset.url;
        btn.style.opacity = '0.5';
        btn.style.cursor  = 'wait';
        btn.disabled      = true;

        fetch(url, {
            method : 'POST',
            headers: {
                'X-CSRF-TOKEN'    : document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept'          : 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
        .then(function (res) { return res.json(); })
        .then(function (data) { if (data.ok) window.location.reload(); })
        .catch(function () { window.location.reload(); });
    }

    const langBtn = document.getElementById('langSwitchBtn');
    if (langBtn) {
        langBtn.addEventListener('click', function () { switchLang(this); });
    }

    // Tombol bahasa di dalam mobile menu
    document.querySelectorAll('.nav-lang-btn--mobile').forEach(function (btn) {
        btn.addEventListener('click', function () { switchLang(this); });
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.nav-item-dropdown')) {
            document.querySelectorAll('.dropdown-menu').forEach(function (el) {
                el.style.opacity    = '';
                el.style.visibility = '';
                el.style.transform  = '';
            });
        }
    });

    // ── Hover dropdown untuk desktop (nav-item-dropdown) ─────────────────────
    document.querySelectorAll('.nav-item-dropdown').forEach(function (item) {
        const dropdown = item.querySelector('.dropdown-menu');
        if (!dropdown) return;

        // Hanya hover effect, bukan untuk user menu (itu pakai klik)
        if (dropdown.id === 'userDropdown') return;

        item.addEventListener('mouseenter', function () {
            dropdown.style.opacity    = '1';
            dropdown.style.visibility = 'visible';
            dropdown.style.transform  = 'translateY(5px)';
        });
        item.addEventListener('mouseleave', function () {
            dropdown.style.opacity    = '';
            dropdown.style.visibility = '';
            dropdown.style.transform  = '';
        });
    });

});
