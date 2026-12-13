window.addEventListener('pageswap', function (event) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || event.activation?.navigationType === 'traverse') {
        event.viewTransition?.skipTransition();
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const currentUrl = new URL(window.location.href);
    if (currentUrl.searchParams.has('_locale_switched')) {
        currentUrl.searchParams.delete('_locale_switched');
        window.history.replaceState(window.history.state, '', currentUrl);
    }

    // ── Floating dot navigation ────────────────────────────────────────────────
    const homeNavTrigger = document.getElementById('homeNavigationTrigger');
    const homeNavPanel = document.getElementById('homeNavigationPanel');
    const homeNavBackdrop = document.getElementById('homeNavigationBackdrop');

    if (homeNavTrigger && homeNavPanel) {
        const menuFocusableElements = Array.from(homeNavPanel.querySelectorAll('a, button:not(:disabled), input:not([type="hidden"]):not(:disabled)'));
        const initialMenuFocus = menuFocusableElements.find(element => !element.matches('[data-destination-sidebar-search]')) || menuFocusableElements[0];
        let isOpen = false;
        let pendingMenuFocusFrame = null;
        const floatingDotMobile = window.matchMedia('(max-width: 767px)');
        const floatingDotReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const FLOATING_DOT_SCROLL_THRESHOLD = 24;
        const FLOATING_DOT_TOP_THRESHOLD = 80;
        const floatingDotTargets = 'a[href], button, input:not([type="hidden"]), select, textarea, label, summary, [contenteditable="true"], [tabindex]:not([tabindex="-1"]), [role="button"], [role="link"], [role="tab"], [role="checkbox"], [role="switch"], video[controls], audio[controls]';
        const floatingDotTextBlocks = 'h1,h2,h3,h4,h5,h6,p,li,dt,dd,td,th,figcaption,blockquote,span,strong,small,time,div';
        const floatingDotTextAreas = [document.getElementById('main-content'), document.querySelector('.bs-footer')].filter(Boolean);
        const textRange = document.createRange();
        let lastFloatingDotScrollY = Math.max(0, window.scrollY);
        let floatingDotScrollDirection = 0;
        let accumulatedFloatingDotScroll = 0;
        let floatingDotFrame = null;

        function showFloatingDot() {
            homeNavTrigger.classList.remove('is-scroll-hidden');
        }

        function resetFloatingDotScroll() {
            lastFloatingDotScrollY = Math.max(0, window.scrollY);
            floatingDotScrollDirection = 0;
            accumulatedFloatingDotScroll = 0;
        }

        function overlapsVisibleText(intersects) {
            for (const area of floatingDotTextAreas) {
                for (const block of area.querySelectorAll(floatingDotTextBlocks)) {
                    const textNodes = Array.from(block.childNodes).filter(node => node.nodeType === Node.TEXT_NODE && node.data.trim());
                    if (!textNodes.length || !intersects(block.getBoundingClientRect())
                        || block.closest('.sr-only, [inert]') || getComputedStyle(block).visibility !== 'visible') continue;

                    for (const node of textNodes) {
                        textRange.selectNodeContents(node);
                        if (Array.from(textRange.getClientRects()).some(intersects)) return true;
                    }
                }
            }
            return false;
        }

        function updateFloatingDotCollision(menuOpen) {
            const style = window.getComputedStyle(homeNavTrigger);
            const left = parseFloat(style.left);
            const top = parseFloat(style.top);
            const right = left + homeNavTrigger.offsetWidth;
            const bottom = top + homeNavTrigger.offsetHeight;
            let isObstructing = false;

            if (!menuOpen && style.position === 'fixed' && right > left && bottom > top) {
                // Measure the resting hit area so hiding the control cannot change the result.
                const intersects = rect => rect.width && rect.height && rect.left < right && rect.right > left
                    && rect.top < bottom && rect.bottom > top;
                for (const target of document.querySelectorAll(floatingDotTargets)) {
                    if (target === homeNavTrigger || homeNavTrigger.contains(target) || homeNavPanel.contains(target)
                        || target.matches(':disabled') || target.closest('[inert]')) continue;

                    if (!Array.from(target.getClientRects()).some(intersects)) continue;
                    const targetStyle = window.getComputedStyle(target);
                    isObstructing = targetStyle.visibility === 'visible' && targetStyle.pointerEvents !== 'none';
                    if (isObstructing) break;
                }
                isObstructing ||= overlapsVisibleText(intersects);
            }

            homeNavTrigger.classList.toggle('is-collision-hidden', isObstructing);
        }

        function updateFloatingDotVisibility() {
            floatingDotFrame = null;
            const currentY = Math.max(0, window.scrollY);
            const menuOpen = isOpen || homeNavTrigger.getAttribute('aria-expanded') === 'true';
            updateFloatingDotCollision(menuOpen);

            if (
                !document.body.classList.contains('public-navigation-page')
                || !floatingDotMobile.matches
                || floatingDotReducedMotion.matches
                || currentY <= FLOATING_DOT_TOP_THRESHOLD
                || menuOpen
                || document.activeElement === homeNavTrigger
            ) {
                showFloatingDot();
                lastFloatingDotScrollY = currentY;
                floatingDotScrollDirection = 0;
                accumulatedFloatingDotScroll = 0;
                return;
            }

            const delta = currentY - lastFloatingDotScrollY;
            lastFloatingDotScrollY = currentY;
            if (delta === 0) return;

            const direction = Math.sign(delta);
            if (direction !== floatingDotScrollDirection) {
                floatingDotScrollDirection = direction;
                accumulatedFloatingDotScroll = 0;
            }
            accumulatedFloatingDotScroll += Math.abs(delta);
            if (accumulatedFloatingDotScroll < FLOATING_DOT_SCROLL_THRESHOLD) return;

            homeNavTrigger.classList.toggle('is-scroll-hidden', direction > 0);
            accumulatedFloatingDotScroll = 0;
        }

        function queueFloatingDotVisibility() {
            if (floatingDotFrame !== null) return;
            floatingDotFrame = window.requestAnimationFrame(updateFloatingDotVisibility);
        }

        window.addEventListener('scroll', queueFloatingDotVisibility, { passive: true, capture: true });
        window.visualViewport?.addEventListener('resize', queueFloatingDotVisibility);
        document.addEventListener('load', queueFloatingDotVisibility, true);
        document.addEventListener('toggle', queueFloatingDotVisibility, true);
        document.addEventListener('transitionend', queueFloatingDotVisibility);
        new MutationObserver(queueFloatingDotVisibility).observe(document.body, { childList: true, subtree: true });
        new ResizeObserver(queueFloatingDotVisibility).observe(document.body);
        document.fonts?.ready.then(queueFloatingDotVisibility);
        queueFloatingDotVisibility();
        window.addEventListener('resize', function () {
            resetFloatingDotScroll();
            showFloatingDot();
            queueFloatingDotVisibility();
        });
        homeNavTrigger.addEventListener('focus', function () {
            resetFloatingDotScroll();
            showFloatingDot();
        });
        floatingDotReducedMotion.addEventListener('change', function () {
            resetFloatingDotScroll();
            showFloatingDot();
        });

        function focusMenu() {
            pendingMenuFocusFrame = null;
            if (!isOpen || homeNavPanel.contains(document.activeElement)) return;

            initialMenuFocus?.focus({ preventScroll: true });
            if (homeNavPanel.contains(document.activeElement)) return;

            homeNavPanel.focus({ preventScroll: true });
            if (!homeNavPanel.contains(document.activeElement)) {
                pendingMenuFocusFrame = requestAnimationFrame(focusMenu);
            }
        }

        function setHomeNavOpen(open, restoreFocus) {
            isOpen = open;
            if (pendingMenuFocusFrame !== null) {
                cancelAnimationFrame(pendingMenuFocusFrame);
                pendingMenuFocusFrame = null;
            }
            homeNavTrigger.setAttribute('aria-expanded', String(open));
            homeNavTrigger.setAttribute('aria-label', open ? homeNavTrigger.dataset.closeLabel : homeNavTrigger.dataset.openLabel);
            homeNavPanel.setAttribute('aria-hidden', String(!open));
            homeNavPanel.inert = !open;
            document.body.classList.toggle('home-navigation-open', open);

            if (open) {
                showFloatingDot();
                homeNavTrigger.classList.remove('is-collision-hidden');
                resetFloatingDotScroll();
                focusMenu();
            } else if (restoreFocus) {
                homeNavTrigger.focus();
            }
            queueFloatingDotVisibility();
        }

        homeNavTrigger.addEventListener('click', function() {
            setHomeNavOpen(!isOpen, true);
        });

        homeNavBackdrop?.addEventListener('click', function() {
            setHomeNavOpen(false, true);
        });

        document.addEventListener('click', function(event) {
            if (isOpen && !homeNavPanel.contains(event.target) && !homeNavTrigger.contains(event.target)) {
                setHomeNavOpen(false, false);
            }
        });

        homeNavPanel.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                setHomeNavOpen(false, false);
            });
        });

        document.addEventListener('keydown', function(event) {
            if (!isOpen) return;

            if (event.key === 'Escape') {
                event.preventDefault();
                setHomeNavOpen(false, true);
                return;
            }

            if (event.key === 'Tab' && menuFocusableElements.length) {
                const first = menuFocusableElements[0];
                const last = menuFocusableElements[menuFocusableElements.length - 1];
                if (!homeNavPanel.contains(document.activeElement) || document.activeElement === homeNavPanel) {
                    event.preventDefault();
                    (event.shiftKey ? last : first).focus();
                } else if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });

        const siteHeader = document.getElementById('siteHeader');
        const homeHero = document.querySelector('body.page-home .hp-hero');
        const heroNavigation = siteHeader?.dataset.heroNavigation;

        function positionHomepageNavigation() {
            if (!homeHero) return;
            const heroLeft = homeHero.getBoundingClientRect().left;
            const safeLeft = Math.max(24, heroLeft + 24);
            const left = Math.min(safeLeft, Math.max(24, window.innerWidth - 72));
            homeNavTrigger.parentElement.style.setProperty('--home-navigation-left', `${left}px`);
        }

        positionHomepageNavigation();
        window.addEventListener('resize', positionHomepageNavigation);

        const toneCanvas = document.createElement('canvas');
        toneCanvas.width = 1;
        toneCanvas.height = 1;
        const toneContext = toneCanvas.getContext('2d', { willReadFrequently: true });

        function luminanceFromColor(color) {
            const values = color.match(/[\d.]+/g);
            if (!values || values.length < 3 || (values.length > 3 && Number(values[3]) < 0.15)) return null;
            const channels = values.slice(0, 3).map(Number).map(function (value) {
                const channel = value / 255;
                return channel <= 0.03928 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4);
            });
            return channels[0] * 0.2126 + channels[1] * 0.7152 + channels[2] * 0.0722;
        }

        function imageLuminanceAt(image, x, y) {
            if (!toneContext || !image.complete || !image.naturalWidth || !image.naturalHeight) return null;

            const bounds = image.getBoundingClientRect();
            const style = window.getComputedStyle(image);
            let sourceX = ((x - bounds.left) / bounds.width) * image.naturalWidth;
            let sourceY = ((y - bounds.top) / bounds.height) * image.naturalHeight;

            if (style.objectFit === 'cover') {
                const scale = Math.max(bounds.width / image.naturalWidth, bounds.height / image.naturalHeight);
                const renderedWidth = image.naturalWidth * scale;
                const renderedHeight = image.naturalHeight * scale;
                const position = style.objectPosition.split(' ');
                const positionFraction = function (value) {
                    if (value === 'right' || value === 'bottom') return 1;
                    if (value === 'center') return 0.5;
                    const parsed = Number.parseFloat(value);
                    return Number.isFinite(parsed) ? parsed / 100 : 0.5;
                };
                const offsetX = (bounds.width - renderedWidth) * positionFraction(position[0] || '50%');
                const offsetY = (bounds.height - renderedHeight) * positionFraction(position[1] || '50%');
                sourceX = (x - bounds.left - offsetX) / scale;
                sourceY = (y - bounds.top - offsetY) / scale;
            }

            if (sourceX < 0 || sourceY < 0 || sourceX >= image.naturalWidth || sourceY >= image.naturalHeight) return null;

            try {
                toneContext.clearRect(0, 0, 1, 1);
                toneContext.drawImage(image, sourceX, sourceY, 1, 1, 0, 0, 1, 1);
                const [red, green, blue] = toneContext.getImageData(0, 0, 1, 1).data;
                return luminanceFromColor(`rgb(${red}, ${green}, ${blue})`);
            } catch {
                return null;
            }
        }

        let toneFrame = 0;
        function updateNavigationTone() {
            if (toneFrame) return;
            toneFrame = window.requestAnimationFrame(function () {
                toneFrame = 0;
                const bounds = homeNavTrigger.getBoundingClientRect();
                const x = Math.round(bounds.left + bounds.width / 2);
                const y = Math.round(bounds.top + bounds.height / 2);
                let tone = homeNavTrigger.dataset.tone || 'forest';
                let imageTone = null;
                let surfaceTone = null;
                let heroScrimAtTrigger = false;

                for (const element of document.elementsFromPoint(x, y)) {
                    if (element.closest('.home-navigation, #siteHeader')) continue;
                    let node = element;
                    while (node && node !== document.body) {
                        if (
                            document.body.matches('.page-destinations, .page-destination-detail, .page-contact')
                            && node.matches('.dest-explore-hero__scrim, .dest-detail-hero__scrim, .contact-hero__scrim')
                        ) {
                            heroScrimAtTrigger = true;
                        }

                        if (node instanceof HTMLImageElement) {
                            const imageLuminance = imageLuminanceAt(node, x, y);
                            if (imageLuminance !== null) imageTone = imageLuminance > 0.3 ? 'forest' : 'ivory';
                        }

                        const style = window.getComputedStyle(node);
                        if (style.backgroundImage !== 'none') imageTone = imageTone || 'ivory';
                        const brightness = luminanceFromColor(style.backgroundColor);
                        if (brightness !== null && surfaceTone === null) {
                            surfaceTone = brightness > 0.3 ? 'forest' : 'ivory';
                        }
                        node = node.parentElement;
                    }
                }

                if (heroNavigation && window.scrollY < 2) {
                    tone = heroNavigation === 'dark' ? 'ivory' : 'forest';
                } else {
                    tone = heroScrimAtTrigger ? 'ivory' : imageTone || surfaceTone || tone;
                }

                homeNavTrigger.dataset.tone = tone;
                if (siteHeader && window.scrollY < 2) siteHeader.dataset.tone = tone;
            });
        }

        window.addEventListener('scroll', updateNavigationTone, { passive: true });
        window.addEventListener('resize', updateNavigationTone);
        if (heroNavigation) window.addEventListener('pageshow', updateNavigationTone);
        updateNavigationTone();
    }


    // The dot menu is the sole mobile navigation control; desktop links stay centered.

    // ── User dropdown (click, keyboard, Escape) ───────────────────────────────
    const userBtn      = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    const userDropdownParent = userBtn?.closest('.nav-item-dropdown');

    function setUserMenu(open) {
        if (!userBtn || !userDropdown) return;
        userDropdownParent?.classList.toggle('is-open', open);
        document.body.classList.toggle('user-menu-open', open);
        userBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        userDropdown.setAttribute('aria-hidden', open ? 'false' : 'true');
        userDropdown.inert = !open;
    }

    function closeUserMenu(returnFocus) {
        if (!userBtn || !userDropdown) return;
        if (userBtn.getAttribute('aria-expanded') !== 'true') return;
        setUserMenu(false);
        if (returnFocus) userBtn.focus();
    }

    if (userBtn && userDropdown) {
        setUserMenu(false);

        userBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            setUserMenu(userBtn.getAttribute('aria-expanded') !== 'true');
        });

        userDropdown.addEventListener('click', function (e) { e.stopPropagation(); });

        userDropdownParent?.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeUserMenu(true);
            }
        });

        userDropdownParent?.addEventListener('focusout', function (e) {
            if (!userDropdownParent.contains(e.relatedTarget)) closeUserMenu(false);
        });

        document.addEventListener('click', function (e) {
            if (!userDropdownParent?.contains(e.target)) closeUserMenu(false);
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
        const allLangButtons = document.querySelectorAll('.home-navigation-languages .nav-lang-option');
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
        const allLangButtons = document.querySelectorAll('.home-navigation-languages .nav-lang-option');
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

    document.querySelectorAll('.home-navigation-languages .nav-lang-option').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            switchLang(this);
        });
    });



});
