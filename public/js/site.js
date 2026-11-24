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

    // ── Language switch with graceful reload ──────────────────────────────────
    let isLanguageSwitching = false; // Global lock to prevent race conditions
    
    function switchLang(btn) {
        const url = btn.dataset.url;
        const newLocale = btn.dataset.locale;
        
        // Prevent concurrent switches
        if (isLanguageSwitching || btn.disabled) {
            console.log('Language switch already in progress');
            return;
        }
        
        // Lock all language buttons
        isLanguageSwitching = true;
        
        // Disable ALL language buttons to prevent double-click
        const allLangButtons = document.querySelectorAll('.nav-lang-btn, .nav-lang-btn--mobile, #langSwitchBtn');
        allLangButtons.forEach(function(b) {
            b.disabled = true;
            b.style.opacity = '0.6';
            b.style.cursor = 'wait';
        });

        console.log('Switching to locale:', newLocale, 'URL:', url);

        fetch(url, {
            method : 'POST',
            headers: {
                'X-CSRF-TOKEN'    : document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept'          : 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        })
        .then(function (res) { 
            console.log('Fetch response status:', res.status, res.ok);
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            return res.json(); 
        })
        .then(function (data) { 
            console.log('Fetch response data:', data);
            
            if (data.ok && data.locale === newLocale) {
                // Session saved successfully, now reload with parameter
                // Longer delay to ensure session write completes
                setTimeout(function() {
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('_locale_switched', '1');
                    
                    console.log('Reloading to:', currentUrl.toString());
                    
                    // Use location.replace for cleaner history
                    window.location.replace(currentUrl.toString());
                }, 150); // Increased from 100ms to 150ms for session flush
            } else {
                // Server said not ok, or locale mismatch
                console.error('Language switch rejected by server:', data);
                resetLanguageButtons();
            }
        })
        .catch(function (error) { 
            console.error('Language switch error:', error);
            resetLanguageButtons();
            alert(__('app.error_language_switch', 'Failed to switch language. Please try again.'));
        });
    }
    
    function resetLanguageButtons() {
        isLanguageSwitching = false;
        const allLangButtons = document.querySelectorAll('.nav-lang-btn, .nav-lang-btn--mobile, #langSwitchBtn');
        allLangButtons.forEach(function(b) {
            b.disabled = false;
            b.style.opacity = '';
            b.style.cursor = '';
        });
    }
    
    // Helper function for client-side translation (fallback)
    function __(key, fallback) {
        // Could be enhanced to load translations from Laravel
        return fallback || key;
    }

    // Attach event listeners with event delegation for reliability
    const langBtn = document.getElementById('langSwitchBtn');
    if (langBtn) {
        langBtn.addEventListener('click', function (e) { 
            e.preventDefault();
            switchLang(this); 
        });
    }

    document.querySelectorAll('.nav-lang-btn--mobile').forEach(function (btn) {
        btn.addEventListener('click', function (e) { 
            e.preventDefault();
            switchLang(this); 
        });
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
