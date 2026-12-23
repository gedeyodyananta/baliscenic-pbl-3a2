window.addEventListener('pageswap', function (event) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || event.activation?.navigationType === 'traverse') {
        event.viewTransition?.skipTransition();
    }
});

function initDestinationSidebarSearch(panel) {
    const form = panel.querySelector('[data-destination-sidebar-search-form]');
    if (!form) return;

    const input = form.querySelector('[data-destination-sidebar-search]');
    const clear = form.querySelector('[data-destination-sidebar-clear]');
    const links = panel.querySelector('.home-navigation-links');
    const results = panel.querySelector('.home-navigation-results');
    const status = results.querySelector('[role="status"]');
    const list = results.querySelector('.home-navigation-results-list');
    const viewAll = results.querySelector('[data-destination-sidebar-all]');
    const visualViewport = window.visualViewport;
    let debounce;
    let pendingRequest;

    function setSearchMode(searching) {
        links.inert = searching;
        links.setAttribute('aria-hidden', String(searching));
        results.inert = !searching;
        results.setAttribute('aria-hidden', String(!searching));
    }

    function setStatus(message, announceOnly = false) {
        status.classList.toggle('sr-only', announceOnly);
        status.textContent = message;
    }

    function resultItem(destination) {
        const item = document.createElement('li');
        const link = document.createElement('a');
        link.className = 'home-navigation-result';
        link.href = destination.url;

        const photo = document.createElement(destination.image ? 'img' : 'span');
        photo.className = 'home-navigation-result-photo';
        if (destination.image) {
            photo.src = destination.image;
            photo.alt = '';
            photo.decoding = 'async';
        } else {
            photo.setAttribute('aria-hidden', 'true');
        }

        const copy = document.createElement('span');
        const name = document.createElement('span');
        const location = document.createElement('span');
        name.className = 'home-navigation-result-name';
        location.className = 'home-navigation-result-location';
        name.textContent = destination.name;
        location.textContent = destination.location;
        copy.append(name, location);
        link.append(photo, copy);
        item.append(link);
        return item;
    }

    function cancelSearch() {
        window.clearTimeout(debounce);
        pendingRequest?.abort();
        pendingRequest = null;
    }

    function renderSearch() {
        cancelSearch();
        clear.hidden = input.value === '';
        const keyword = input.value.trim();
        const searching = [...keyword].length >= 2;
        setSearchMode(searching);
        results.parentElement.scrollTop = 0;
        if (!searching) return;

        const query = new URLSearchParams(new FormData(form));
        query.set('search', keyword);
        const listing = new URL(form.action);
        listing.search = query.toString();
        viewAll.href = listing.href;
        viewAll.hidden = false;
        list.replaceChildren();
        setStatus(results.dataset.loading);

        debounce = window.setTimeout(async function () {
            const controller = new AbortController();
            pendingRequest = controller;

            try {
                const url = new URL(form.dataset.suggestionsUrl, document.baseURI);
                url.search = query.toString();
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Destination suggestions request failed');

                const { results: destinations } = await response.json();
                if (pendingRequest !== controller) return;

                list.replaceChildren(...destinations.map(resultItem));
                if (destinations.length) {
                    const message = destinations.length === 1 ? results.dataset.countOne : results.dataset.countMany;
                    setStatus(message.replace(':total', destinations.length), true);
                } else {
                    setStatus(results.dataset.empty);
                }
            } catch {
                if (pendingRequest === controller) setStatus(results.dataset.error);
            } finally {
                if (pendingRequest === controller) pendingRequest = null;
            }
        }, 300);
    }

    function updateDrawerViewport() {
        if (!visualViewport || panel.inert) return;

        const keyboardInset = visualViewport.scale === 1 && visualViewport.height < window.innerHeight;
        panel.toggleAttribute('data-compact-search-viewport', keyboardInset);
        panel.style.setProperty('--drawer-visual-height', keyboardInset ? `${visualViewport.height}px` : 'none');
        panel.style.setProperty('--drawer-visual-top', keyboardInset ? `${visualViewport.offsetTop}px` : '0px');
    }

    visualViewport?.addEventListener('resize', updateDrawerViewport);
    visualViewport?.addEventListener('scroll', updateDrawerViewport);
    input.addEventListener('input', function (event) {
        if (!event.isComposing) renderSearch();
    });
    input.addEventListener('compositionend', renderSearch);
    clear.addEventListener('pointerdown', function (event) {
        if (event.button === 0) event.preventDefault();
    });
    clear.addEventListener('click', function () {
        input.value = '';
        input.focus({ preventScroll: true });
        renderSearch();
    });

    return function (open) {
        if (open) {
            updateDrawerViewport();
            renderSearch();
        } else {
            cancelSearch();
            panel.scrollTop = 0;
        }
    };
}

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
        const menuFocusableElements = () => Array.from(homeNavPanel.querySelectorAll('a[href], button:not(:disabled), input:not([type="hidden"]):not(:disabled)'))
            .filter(element => !element.closest('[inert], [hidden]'));
        const setSearchOpen = initDestinationSidebarSearch(homeNavPanel);
        let isOpen = false;
        let pendingMenuFocusFrame = null;
        const floatingDotMobile = window.matchMedia('(max-width: 767px)');
        const floatingDotReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const FLOATING_DOT_SCROLL_THRESHOLD = 24;
        const FLOATING_DOT_TOP_THRESHOLD = 80;
        let lastFloatingDotScrollY = Math.max(0, window.scrollY);
        let floatingDotDownDistance = 0;
        let floatingDotFrame = null;

        function showFloatingDot() {
            homeNavTrigger.classList.remove('is-scroll-hidden');
        }

        function resetFloatingDotScroll() {
            lastFloatingDotScrollY = Math.max(0, window.scrollY);
            floatingDotDownDistance = 0;
        }

        function updateFloatingDotVisibility() {
            floatingDotFrame = null;
            const currentY = Math.max(0, window.scrollY);
            const menuOpen = isOpen || homeNavTrigger.getAttribute('aria-expanded') === 'true';
            const keepFocusedTriggerVisible = document.activeElement === homeNavTrigger
                && homeNavTrigger.matches(':focus-visible');

            if (
                !(document.body.classList.contains('public-navigation-page')
                    || document.body.classList.contains('customer-account-page'))
                || !floatingDotMobile.matches
                || floatingDotReducedMotion.matches
                || currentY <= FLOATING_DOT_TOP_THRESHOLD
                || menuOpen
                || keepFocusedTriggerVisible
            ) {
                showFloatingDot();
                resetFloatingDotScroll();
                return;
            }

            const delta = currentY - lastFloatingDotScrollY;
            lastFloatingDotScrollY = currentY;
            if (delta < 0) {
                showFloatingDot();
                floatingDotDownDistance = 0;
                return;
            }

            floatingDotDownDistance += delta;
            if (floatingDotDownDistance >= FLOATING_DOT_SCROLL_THRESHOLD) {
                homeNavTrigger.classList.add('is-scroll-hidden');
                floatingDotDownDistance = 0;
            }
        }

        function queueFloatingDotVisibility() {
            if (floatingDotFrame !== null) return;
            floatingDotFrame = window.requestAnimationFrame(updateFloatingDotVisibility);
        }

        window.addEventListener('scroll', queueFloatingDotVisibility, { passive: true });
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

            const focusable = menuFocusableElements();
            const initialMenuFocus = focusable.find(element => !element.matches('[data-destination-sidebar-search]')) || focusable[0];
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
            setSearchOpen?.(open);

            if (open) {
                showFloatingDot();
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

        homeNavPanel.addEventListener('click', function (event) {
            if (event.target.closest('a[href]') && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
                setHomeNavOpen(false, false);
            }
        });

        document.addEventListener('keydown', function(event) {
            if (!isOpen) return;

            if (event.key === 'Escape') {
                event.preventDefault();
                setHomeNavOpen(false, true);
                return;
            }

            if (event.key === 'Tab') {
                const focusable = menuFocusableElements();
                if (!focusable.length) return;

                const first = focusable[0];
                const last = focusable[focusable.length - 1];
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
        const defaultNavigationTone = homeNavTrigger.dataset.tone || 'forest';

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
                let tone = defaultNavigationTone;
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

    // ── Notification bell dropdown & unread sync ─────────────────────────────
    const notifBtn = document.getElementById('notifMenuBtn');
    const notifDropdown = document.getElementById('notifDropdown');
    const notifDropdownParent = notifBtn?.closest('.nav-notif-dropdown');

    function setNotifMenu(open) {
        if (!notifBtn || !notifDropdown) return;
        if (open) closeUserMenu(false);
        notifDropdownParent?.classList.toggle('is-open', open);
        notifBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        notifDropdown.setAttribute('aria-hidden', open ? 'false' : 'true');
        notifDropdown.inert = !open;
    }

    function closeNotifMenu(returnFocus) {
        if (!notifBtn || !notifDropdown) return;
        if (notifBtn.getAttribute('aria-expanded') !== 'true') return;
        setNotifMenu(false);
        if (returnFocus) notifBtn.focus();
    }

    function syncUnreadBadges(count) {
        const display = count > 99 ? '99+' : String(count);
        document.querySelectorAll('[data-notif-badge]').forEach(function (el) {
            el.textContent = display;
            el.hidden = count <= 0;
        });
        const markAllBtn = notifDropdown?.querySelector('[data-notif-mark-all]');
        if (markAllBtn) markAllBtn.disabled = count <= 0;
    }

    function triggerBellRing() {
        if (!notifBtn || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        notifBtn.classList.remove('is-ringing');
        void notifBtn.offsetWidth;
        notifBtn.classList.add('is-ringing');
        notifBtn.addEventListener('animationend', function () {
            notifBtn.classList.remove('is-ringing');
        }, { once: true });
    }

    if (notifBtn && notifDropdown) {
        setNotifMenu(false);

        notifBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            setNotifMenu(notifBtn.getAttribute('aria-expanded') !== 'true');
        });

        notifDropdown.addEventListener('click', function (e) { e.stopPropagation(); });

        notifDropdownParent?.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeNotifMenu(true);
            }
        });

        notifDropdownParent?.addEventListener('focusout', function (e) {
            if (!notifDropdownParent.contains(e.relatedTarget)) closeNotifMenu(false);
        });

        document.addEventListener('click', function (e) {
            if (!notifDropdownParent?.contains(e.target)) closeNotifMenu(false);
        });

        const markAllBtn = notifDropdown.querySelector('[data-notif-mark-all]');
        const markAllUrl = notifBtn.dataset.markAllUrl;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        if (markAllBtn && markAllUrl) {
            markAllBtn.addEventListener('click', async function () {
                markAllBtn.disabled = true;
                try {
                    const res = await fetch(markAllUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    if (res.ok) {
                        lastUnread = 0;
                        notifBtn.dataset.initialUnread = '0';
                        syncUnreadBadges(0);
                        notifDropdown.querySelectorAll('[data-notif-item]').forEach(function (item) {
                            item.classList.remove('is-unread');
                            item.querySelector('.nav-notif-menu__dot')?.remove();
                        });
                    }
                } finally {
                    markAllBtn.disabled = Number(notifBtn.dataset.initialUnread || 0) <= 0;
                }
            });
        }

        // Sync unread count on focus/visibility return and ring briefly if count increased
        let lastUnread = Number(notifBtn.dataset.initialUnread || 0);
        const unreadUrl = notifBtn.dataset.unreadCountUrl;
        async function refreshUnreadCount() {
            if (!unreadUrl || document.hidden) return;
            try {
                const res = await fetch(unreadUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (typeof data.count === 'number') {
                    if (data.count > lastUnread) triggerBellRing();
                    lastUnread = data.count;
                    syncUnreadBadges(data.count);
                }
            } catch {}
        }
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) refreshUnreadCount();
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
