export function buildDestinationUrl(currentUrl, changes = {}) {
    const baseUrl = globalThis.location?.href || 'http://localhost/';
    const url = new URL(currentUrl, baseUrl);
    const resetsPage = Object.hasOwn(changes, 'search') || Object.hasOwn(changes, 'category');

    if (resetsPage) url.searchParams.delete('page');

    Object.entries(changes).forEach(function ([key, value]) {
        if (value == null || value === '') {
            url.searchParams.delete(key);
        } else {
            url.searchParams.set(key, String(value));
        }
    });

    return url;
}

function initDockedSearch(form, input, listing) {
    const slot = form.parentElement;
    const hero = slot.closest('.dest-explore-hero');
    const dot = document.getElementById('homeNavigationTrigger');
    const compact = window.matchMedia('(max-width: 992px)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const viewport = window.visualViewport;
    let frame;
    let animation;

    function dockTop() {
        const bounds = dot.getBoundingClientRect();
        return Math.max(viewport?.offsetTop ?? 0, bounds.top + (bounds.height - form.offsetHeight) / 2);
    }

    function updatePosition() {
        frame = null;
        const top = dockTop();
        const shouldDock = slot.getBoundingClientRect().top <= top;
        const wasDocked = form.classList.contains('is-docked');
        if (!shouldDock && !wasDocked) return;

        const from = shouldDock !== wasDocked ? form.getBoundingClientRect() : null;
        if (shouldDock) {
            const right = 16;
            const availableRight = (viewport?.offsetLeft ?? 0) + (viewport?.width ?? document.documentElement.clientWidth) - right;
            const left = dot.getBoundingClientRect().right + 14;
            const availableWidth = availableRight - left;
            const width = compact.matches ? availableWidth : Math.min(availableWidth, 280);
            const end = listing.getBoundingClientRect().bottom - form.offsetHeight;
            const fixedTop = Math.min(top, end);
            const tone = hero.getBoundingClientRect().bottom > fixedTop + form.offsetHeight / 2 ? 'dark' : 'light';
            form.style.setProperty('--dest-search-left', `${left}px`);
            form.style.setProperty('--dest-search-width', `${width}px`);
            form.style.setProperty('--dest-search-top', `${fixedTop}px`);
            if (form.dataset.tone !== tone) form.dataset.tone = tone;
        }
        form.classList.toggle('is-docked', shouldDock);

        if (from) {
            animation?.cancel();
            const to = form.getBoundingClientRect();
            if (!reducedMotion.matches && to.bottom > 0 && to.top < window.innerHeight) {
                const slide = Math.max(-32, Math.min(from.top - to.top, 32));
                const left = shouldDock ? Math.max(from.left, to.left) : from.left;
                const width = shouldDock ? Math.min(from.width, to.width) : from.width;
                animation = form.animate([
                    { transform: `translate(${left - to.left}px, ${slide}px)`, width: `${width}px`, opacity: .92 },
                    { transform: 'none', width: `${to.width}px`, opacity: 1 },
                ], { duration: 275, easing: 'cubic-bezier(.2, .75, .25, 1)' });
            }
        }
    }

    function schedulePosition() {
        frame ??= window.requestAnimationFrame(updatePosition);
    }

    function keepFocusedSearchVisible() {
        if (form.classList.contains('is-docked') && form.contains(document.activeElement)) {
            const available = listing.getBoundingClientRect().bottom - form.offsetHeight - dockTop();
            if (available < 0) window.scrollBy({ top: available, behavior: 'instant' });
        }
        schedulePosition();
    }

    window.addEventListener('scroll', schedulePosition, { passive: true });
    window.addEventListener('resize', schedulePosition);
    viewport?.addEventListener('resize', schedulePosition);
    viewport?.addEventListener('scroll', schedulePosition);
    reducedMotion.addEventListener('change', () => animation?.cancel());
    new ResizeObserver(schedulePosition).observe(listing);
    input.addEventListener('focus', keepFocusedSearchVisible);
    schedulePosition();

    return keepFocusedSearchVisible;
}

function initDestinationFilters() {
    const searchForm = document.querySelector('[data-destination-live-search]');
    const searchInput = searchForm?.querySelector('input[name="search"]');
    const results = document.querySelector('.dest-explore-results');
    const meta = document.querySelector('.dest-explore-controls__meta');
    const filters = document.querySelector('.dest-explore-filters');
    const clearSearch = searchForm?.querySelector('.dest-explore-search__clear');

    if (!searchForm || !searchInput || !results || !meta || !clearSearch) return;

    const keepFocusedSearchVisible = initDockedSearch(searchForm, searchInput, results);
    searchForm.classList.add('is-enhanced');
    const syncClearSearch = () => { clearSearch.hidden = searchInput.value === ''; };
    syncClearSearch();

    let searchTimer;
    let activeRequest;
    let requestSequence = 0;

    function syncActiveFilter(url) {
        const category = url.searchParams.get('category') || '';
        filters?.querySelectorAll('[data-destination-filter]').forEach(function (link) {
            const isActive = link.dataset.category === category;
            link.classList.toggle('is-active', isActive);
            if (isActive) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function syncSearchCategory(url) {
        const category = url.searchParams.get('category') || '';
        let categoryInput = searchForm.querySelector('input[name="category"]');

        if (category) {
            if (!categoryInput) {
                categoryInput = document.createElement('input');
                categoryInput.type = 'hidden';
                categoryInput.name = 'category';
                searchForm.append(categoryInput);
            }
            categoryInput.value = category;
        } else {
            categoryInput?.remove();
        }
    }

    function updateFilterLinks(url) {
        const search = searchInput.value;
        filters?.querySelectorAll('[data-destination-filter]').forEach(function (link) {
            link.href = buildDestinationUrl(url, {
                category: link.dataset.category || '',
                search,
            }).toString();
        });
    }

    function updateHistory(url, mode) {
        if (mode === 'push' && url.href !== window.location.href) {
            window.history.pushState({}, '', url.href);
        } else if (mode === 'replace' && url.href !== window.location.href) {
            window.history.replaceState({}, '', url.href);
        }
    }

    async function refreshResults(url, historyMode = 'replace') {
        activeRequest?.abort();
        const requestId = ++requestSequence;
        activeRequest = new AbortController();
        const { signal } = activeRequest;
        results.setAttribute('aria-busy', 'true');
        syncActiveFilter(url);
        updateHistory(url, historyMode);
        updateFilterLinks(url);

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal,
            });
            if (!response.ok) throw new Error('Destination results could not be updated.');

            const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (signal.aborted || requestId !== requestSequence) return;
            const updatedResults = responseDocument.querySelector('.dest-explore-results');
            const updatedMeta = responseDocument.querySelector('.dest-explore-controls__meta');
            const updatedCount = updatedMeta?.querySelector('.dest-explore-count');

            if (!updatedResults || !updatedCount) {
                throw new Error('Destination results response was incomplete.');
            }

            updatedResults.querySelectorAll('.dest-explore-item').forEach(function (card) {
                card.classList.add('is-entering');
            });
            results.replaceChildren(...updatedResults.childNodes);
            meta.querySelector('.dest-explore-count').textContent = updatedCount.textContent.trim();
            meta.querySelector('[data-destination-reset]')?.remove();
            const reset = updatedMeta.querySelector('[data-destination-reset]');
            if (reset) meta.prepend(reset);

            syncSearchCategory(url);
            updateFilterLinks(url);
            keepFocusedSearchVisible();
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    results.querySelectorAll('.dest-explore-item.is-entering').forEach(function (card) {
                        card.classList.remove('is-entering');
                    });
                });
            });
        } catch (error) {
            if (!signal.aborted && error.name !== 'AbortError') {
                meta.querySelector('.dest-explore-count').textContent = searchForm.dataset.resultsError;
            }
        } finally {
            if (requestId === requestSequence) {
                results.removeAttribute('aria-busy');
                activeRequest = null;
            }
        }
    }

    searchInput.addEventListener('input', function () {
        window.clearTimeout(searchTimer);
        activeRequest?.abort();
        syncClearSearch();
        const url = buildDestinationUrl(window.location.href, { search: searchInput.value });
        updateFilterLinks(url);
        searchTimer = window.setTimeout(function () {
            refreshResults(url, 'replace');
        }, 300);
    });

    clearSearch.addEventListener('click', function () {
        window.clearTimeout(searchTimer);
        searchInput.value = '';
        searchInput.focus({ preventScroll: true });
        syncClearSearch();
        refreshResults(buildDestinationUrl(window.location.href, { search: '' }));
    });

    searchForm.addEventListener('submit', function (event) {
        event.preventDefault();
        window.clearTimeout(searchTimer);
        const url = buildDestinationUrl(window.location.href, { search: searchInput.value });
        refreshResults(url, 'push');
    });

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const filterLink = link.closest('[data-destination-filter]');
        const resetLink = link.closest('[data-destination-reset]');
        const pageLink = link.closest('.dest-explore-pagination a');
        if (!filterLink && !resetLink && !pageLink) return;

        event.preventDefault();
        window.clearTimeout(searchTimer);

        let url;
        if (filterLink) {
            url = buildDestinationUrl(filterLink.href, {
                category: filterLink.dataset.category || '',
                search: searchInput.value,
            });
        } else if (resetLink) {
            url = new URL(resetLink.href, window.location.href);
            url.search = '';
            searchInput.value = '';
            syncClearSearch();
        } else {
            const linkedUrl = new URL(pageLink.href, window.location.href);
            const currentUrl = new URL(window.location.href);
            if (searchInput.value !== (currentUrl.searchParams.get('search') || '')) {
                url = buildDestinationUrl(currentUrl, { search: searchInput.value });
            } else {
                url = linkedUrl;
            }
        }

        if (url.href !== window.location.href) refreshResults(url, 'push');
    });

    window.addEventListener('popstate', function () {
        const url = new URL(window.location.href);
        window.clearTimeout(searchTimer);
        searchInput.value = url.searchParams.get('search') || '';
        syncClearSearch();
        syncSearchCategory(url);
        syncActiveFilter(url);
        refreshResults(url, 'none');
    });

    syncActiveFilter(new URL(window.location.href));
}

if (typeof document !== 'undefined') {
    initDestinationFilters();
}
