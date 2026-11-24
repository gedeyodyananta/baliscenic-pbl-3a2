document.addEventListener('DOMContentLoaded', function () {

    // ── Cinematic page intro curtain reveal ──────────────────────────────────
    const curtain = document.getElementById('pageIntroCurtain');
    if (curtain) {
        // Check if user prefers reduced motion
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        
        // Check if curtain was already shown in this session
        const curtainShown = sessionStorage.getItem('baliScenicCurtainShown') === 'true';
        
        // Check if this is a locale switch (language change)
        const urlParams = new URLSearchParams(window.location.search);
        const isLocaleSwitched = urlParams.has('_locale_switched');
        
        console.log('Curtain check:', { prefersReducedMotion, curtainShown, isLocaleSwitched }); // Debug
        
        if (prefersReducedMotion || curtainShown || isLocaleSwitched) {
            // Skip animation entirely
            curtain.style.display = 'none';
            console.log('Curtain skipped'); // Debug
            
            // Clean up URL if it has locale switch parameter
            if (isLocaleSwitched) {
                urlParams.delete('_locale_switched');
                const cleanUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', cleanUrl);
            }
        } else {
            // Mark curtain as shown for this session (set before animation)
            sessionStorage.setItem('baliScenicCurtainShown', 'true');
            console.log('Curtain will play'); // Debug
            
            // Wait for page to be ready, then start animation after brief hold
            requestAnimationFrame(function() {
                setTimeout(function() {
                    curtain.classList.add('is-animating');
                    
                    // Remove curtain from DOM after animation completes
                    setTimeout(function() {
                        curtain.classList.add('is-complete');
                    }, 1100);
                }, 600); // Hold title for 600ms so it can be read
            });
        }
    }

    // ── Mobile nav toggle ─────────────────────────────────────────────────────
    const navToggle = document.getElementById('navToggle');
    const navMenu   = document.getElementById('navMenu');

    function setNav(open) {
        if (!navToggle || !navMenu) return;
        navMenu.classList.toggle('active', open);
        navToggle.classList.toggle('open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            setNav(!navMenu.classList.contains('active'));
        });

        navMenu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () { setNav(false); });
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

    // ── User dropdown (click, keyboard, Escape) ───────────────────────────────
    const userBtn      = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');

    function setUserMenu(open) {
        if (!userBtn || !userDropdown) return;
        userDropdown.style.opacity    = open ? '1' : '';
        userDropdown.style.visibility = open ? 'visible' : '';
        userDropdown.style.transform  = open ? 'translateY(5px)' : '';
        userBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function closeUserMenu(returnFocus) {
        if (!userBtn || !userDropdown) return;
        if (userDropdown.style.visibility !== 'visible') return;
        setUserMenu(false);
        if (returnFocus) userBtn.focus();
    }

    if (userBtn && userDropdown) {
        userBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            setUserMenu(userDropdown.style.visibility !== 'visible');
        });

        userDropdown.addEventListener('click', function (e) { e.stopPropagation(); });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeUserMenu(true);
                setNav(false);
            }
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.nav-item-dropdown')) closeUserMenu(false);
        });
    }

    // ── Language switch (AJAX without reload) ────────────────────────────────
    function switchLang(btn) {
        const url = btn.dataset.url;
        const newLocale = btn.dataset.locale;
        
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
            credentials: 'same-origin', // Important: include session cookie
        })
        .then(function (res) { 
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            return res.json(); 
        })
        .then(function (data) { 
            if (data.ok) {
                // Force session save by adding small delay, then reload
                setTimeout(function() {
                    // Update URL with locale parameter to trigger View Transition
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('_locale_switched', '1');
                    window.location.href = currentUrl.toString();
                }, 100); // 100ms delay to ensure session is saved
            } else {
                window.location.reload();
            }
        })
        .catch(function (error) { 
            console.error('Language switch error:', error);
            // Fallback: reload on error
            window.location.reload(); 
        });
    }

    const langBtn = document.getElementById('langSwitchBtn');
    if (langBtn) {
        langBtn.addEventListener('click', function () { switchLang(this); });
    }

    document.querySelectorAll('.nav-lang-btn--mobile').forEach(function (btn) {
        btn.addEventListener('click', function () { switchLang(this); });
    });

    // ── Hover dropdown for other nav items ───────────────────────────────────
    document.querySelectorAll('.nav-item-dropdown').forEach(function (item) {
        const dropdown = item.querySelector('.dropdown-menu');
        if (!dropdown || dropdown.id === 'userDropdown') return;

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
