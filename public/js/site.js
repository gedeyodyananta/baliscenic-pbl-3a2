document.addEventListener('DOMContentLoaded', function () {

    // ── Cinematic page intro curtain reveal ──────────────────────────────────
    const curtain = document.getElementById('pageIntroCurtain');
    if (curtain) {
        // Check if user prefers reduced motion
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        
        // Keep the first-visit reveal, but do not replay after browser restart.
        const curtainShown = localStorage.getItem('baliScenicCurtainSeen') === 'true';
        
        // Check if this is a locale switch (language change)
        const urlParams = new URLSearchParams(window.location.search);
        const isLocaleSwitched = urlParams.has('_locale_switched');
        
        if (prefersReducedMotion || curtainShown || isLocaleSwitched) {
            // Skip animation entirely
            curtain.style.display = 'none';
            
            // Clean up URL if it has locale switch parameter
            if (isLocaleSwitched) {
                urlParams.delete('_locale_switched');
                const cleanUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', cleanUrl);
            }
        } else {
            // Persist only the first successful first-visit reveal.
            localStorage.setItem('baliScenicCurtainSeen', 'true');
            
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
        const dropdownParent = userBtn.closest('.nav-item-dropdown');
        dropdownParent?.classList.toggle('is-open', open);
        userBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function closeUserMenu(returnFocus) {
        if (!userBtn || !userDropdown) return;
        if (userBtn.getAttribute('aria-expanded') !== 'true') return;
        setUserMenu(false);
        if (returnFocus) userBtn.focus();
    }

    if (userBtn && userDropdown) {
        userBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            setUserMenu(userBtn.getAttribute('aria-expanded') !== 'true');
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
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            return res.json(); 
        })
        .then(function (data) { 
            if (data.ok && data.locale === newLocale) {
                // Cookie is now set on the server response and already in the
                // browser by the time this callback runs.  The session will be
                // re-synced from the cookie on the very next request by
                // SetLocale middleware, so there is no race to worry about.
                // A minimal delay just lets the browser finish processing the
                // Set-Cookie header before the reload fires.
                setTimeout(function() {
                    const currentUrl = new URL(window.location.href);
                    currentUrl.searchParams.set('_locale_switched', '1');
                    window.location.replace(currentUrl.toString());
                }, 50);
            } else {
                // Server refused — re-enable the buttons so user can retry
                resetLanguageButtons();
            }
        })
        .catch(function (error) { 
            resetLanguageButtons();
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

    // Unified header language dropdown
    const langDropdown = document.getElementById('langDropdown');
    const langDropdownBtn = document.getElementById('langDropdownBtn');
    const langDropdownMenu = document.getElementById('langDropdownMenu');

    if (langDropdown && langDropdownBtn && langDropdownMenu) {
        const closeLangDropdown = function () {
            langDropdownMenu.classList.remove('is-open');
            langDropdownBtn.setAttribute('aria-expanded', 'false');
        };

        langDropdownBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = langDropdownMenu.classList.toggle('is-open');
            langDropdownBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        langDropdownMenu.querySelectorAll('.nav-lang-option').forEach(function (opt) {
            opt.addEventListener('click', function (e) {
                e.preventDefault();
                closeLangDropdown();
                switchLang(this);
            });
        });

        document.addEventListener('click', function (e) {
            if (!langDropdown.contains(e.target)) {
                closeLangDropdown();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeLangDropdown();
            }
        });
    }

});
