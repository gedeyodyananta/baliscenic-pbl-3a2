document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('navToggle');
    const menu   = document.getElementById('navMenu');
    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            const open = menu.classList.toggle('active');
            toggle.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
        });
    }

    const header = document.getElementById('siteHeader');
    if (header) {
        window.addEventListener('scroll', function () {
            const scrolled = window.scrollY > 40;
            header.classList.toggle('scrolled', scrolled);
            if (header.classList.contains('header-transparent') && scrolled) {
                header.classList.remove('header-transparent');
            } else if (document.body.classList.contains('page-home') && !scrolled) {
                header.classList.add('header-transparent');
            }
        }, { passive: true });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.nav-item-dropdown') && !e.target.closest('.mega-parent')) {
            document.querySelectorAll('.mega-menu, .dropdown-menu').forEach(el => el.style.opacity = '');
        }
    });
});
