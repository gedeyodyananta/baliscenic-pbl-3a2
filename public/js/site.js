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

    const logoutToast = document.querySelector('[data-logout-toast]');
    if (logoutToast) {
        const dismissButton = logoutToast.querySelector('[data-dismiss-logout-toast]');
        let remainingTime = 4000;
        let timerStartedAt = 0;
        let dismissTimer = null;
        let isDismissing = false;
        let pointerInside = false;
        let focusInside = logoutToast.contains(document.activeElement);

        function pauseDismissal() {
            if (dismissTimer === null) return;

            window.clearTimeout(dismissTimer);
            dismissTimer = null;
            remainingTime = Math.max(0, remainingTime - (Date.now() - timerStartedAt));
        }

        function dismissLogoutToast() {
            if (isDismissing) return;

            isDismissing = true;
            pauseDismissal();

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                logoutToast.remove();
                return;
            }

            logoutToast.classList.add('is-dismissing');
            window.setTimeout(function () {
                logoutToast.remove();
            }, 180);
        }

        function scheduleDismissal() {
            if (dismissTimer !== null || isDismissing || pointerInside || focusInside) return;
            if (remainingTime <= 0) {
                dismissLogoutToast();
                return;
            }

            timerStartedAt = Date.now();
            dismissTimer = window.setTimeout(dismissLogoutToast, remainingTime);
        }

        dismissButton?.addEventListener('click', dismissLogoutToast);
        logoutToast.addEventListener('pointerenter', function () {
            pointerInside = true;
            pauseDismissal();
        });
        logoutToast.addEventListener('pointerleave', function () {
            pointerInside = false;
            scheduleDismissal();
        });
        logoutToast.addEventListener('focusin', function () {
            focusInside = true;
            pauseDismissal();
        });
        logoutToast.addEventListener('focusout', function (event) {
            if (!logoutToast.contains(event.relatedTarget)) {
                focusInside = false;
                scheduleDismissal();
            }
        });
        scheduleDismissal();
    }

    // ── Floating dot navigation ────────────────────────────────────────────────
    const homeNavTrigger = document.getElementById('homeNavigationTrigger');
    const homeNavPanel = document.getElementById('homeNavigationPanel');
    const homeNavBackdrop = document.getElementById('homeNavigationBackdrop');

    if (homeNavTrigger && homeNavPanel) {
        const menuLinks = Array.from(homeNavPanel.querySelectorAll('a, button:not(:disabled)'));
        let isOpen = false;
        let pendingMenuFocusTimer = null;

        function setHomeNavOpen(open, restoreFocus) {
            isOpen = open;
            if (pendingMenuFocusTimer !== null) {
                window.clearTimeout(pendingMenuFocusTimer);
                pendingMenuFocusTimer = null;
            }
            homeNavTrigger.setAttribute('aria-expanded', String(open));
            homeNavTrigger.setAttribute('aria-label', open ? homeNavTrigger.dataset.closeLabel : homeNavTrigger.dataset.openLabel);
            homeNavPanel.setAttribute('aria-hidden', String(!open));
            homeNavPanel.inert = !open;
            document.body.classList.toggle('home-navigation-open', open);

            if (open) {
                const focusFirstMenuLink = function() {
                    pendingMenuFocusTimer = null;
                    if (isOpen) menuLinks[0]?.focus();
                };
                const drawerTransitionNeedsFocusDelay = document.body.matches('.page-contact, .page-payment')
                    && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                if (drawerTransitionNeedsFocusDelay) {
                    // These drawers need their visibility transition to finish before focus can enter.
                    pendingMenuFocusTimer = window.setTimeout(focusFirstMenuLink, 250);
                } else {
                    requestAnimationFrame(focusFirstMenuLink);
                }
            } else if (restoreFocus) {
                homeNavTrigger.focus();
            }
        }

        homeNavTrigger.addEventListener('click', function() {
            setHomeNavOpen(!isOpen, false);
        });

        homeNavBackdrop?.addEventListener('click', function() {
            setHomeNavOpen(false, false);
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

            if (event.key === 'Tab' && menuLinks.length) {
                const first = menuLinks[0];
                const last = menuLinks[menuLinks.length - 1];
                if (event.shiftKey && document.activeElement === first) {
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
        const isInformationIndex = document.body.matches('.page-informations:not(.page-information-detail)');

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

                // Keep the Information listing's required black top state from changing with its hero crop.
                tone = isInformationIndex && window.scrollY < 2
                    ? 'forest'
                    : heroScrimAtTrigger ? 'ivory' : imageTone || surfaceTone || tone;

                homeNavTrigger.dataset.tone = tone;
                if (siteHeader && window.scrollY < 2) siteHeader.dataset.tone = tone;
            });
        }

        window.addEventListener('scroll', updateNavigationTone, { passive: true });
        window.addEventListener('resize', updateNavigationTone);
        if (isInformationIndex) window.addEventListener('pageshow', updateNavigationTone);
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

    const destinationSearchForm = document.querySelector('[data-destination-live-search]');
    const destinationSearchInput = destinationSearchForm?.querySelector('input[name="search"]');
    if (destinationSearchForm && destinationSearchInput) {
        let searchTimer;
        let activeSearchRequest;
        let searchSequence = 0;

        async function refreshDestinationResults() {
            const formData = new FormData(destinationSearchForm);
            const searchValue = String(formData.get('search') || '');
            const url = new URL(destinationSearchForm.action, window.location.href);
            formData.forEach(function (value, key) {
                if (typeof value === 'string' && value !== '') {
                    url.searchParams.set(key, value);
                } else {
                    url.searchParams.delete(key);
                }
            });

            activeSearchRequest?.abort();
            const requestId = ++searchSequence;
            activeSearchRequest = new AbortController();
            const results = document.querySelector('.dest-explore-results');
            results?.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: activeSearchRequest.signal,
                });
                if (!response.ok) throw new Error('Destination search failed.');

                const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
                const updatedResults = responseDocument.querySelector('.dest-explore-results');
                const updatedMeta = responseDocument.querySelector('.dest-explore-controls__meta');
                const currentResults = document.querySelector('.dest-explore-results');
                const currentMeta = document.querySelector('.dest-explore-controls__meta');
                if (!updatedResults || !currentResults || !updatedMeta || !currentMeta) {
                    throw new Error('Destination search response is incomplete.');
                }

                currentResults.replaceWith(updatedResults);
                currentMeta.replaceChildren(...Array.from(updatedMeta.childNodes, function (node) {
                    return node.cloneNode(true);
                }));
                document.querySelectorAll('.dest-explore-filters a').forEach(function (link) {
                    const filterUrl = new URL(link.href, window.location.href);
                    filterUrl.searchParams.delete('search');
                    if (searchValue !== '') filterUrl.searchParams.set('search', searchValue);
                    link.href = filterUrl.toString();
                });
                window.history.replaceState({}, '', url.toString());
            } catch (error) {
                if (error.name !== 'AbortError') destinationSearchForm.requestSubmit();
            } finally {
                if (requestId === searchSequence) {
                    document.querySelector('.dest-explore-results')?.removeAttribute('aria-busy');
                    activeSearchRequest = null;
                }
            }
        }

        destinationSearchInput.addEventListener('input', function () {
            window.clearTimeout(searchTimer);
            activeSearchRequest?.abort();
            searchTimer = window.setTimeout(refreshDestinationResults, 300);
        });

        destinationSearchForm.addEventListener('submit', function () {
            window.clearTimeout(searchTimer);
        });
    }

});
