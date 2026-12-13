export function buildDestinationUrl(currentUrl, changes = {}) {
    const baseUrl = globalThis.location?.href || 'http://localhost/';
    const url = new URL(currentUrl, baseUrl);
    const resetsPage = Object.hasOwn(changes, 'search') || Object.hasOwn(changes, 'category') || Object.hasOwn(changes, 'sort');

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


function initDestinationFilters() {
    const searchForm = document.querySelector('[data-destination-live-search]');
    const searchInput = searchForm?.querySelector('input[name="search"]');
    const sidebarSearchForm = document.querySelector('[data-destination-sidebar-search-form]');
    const sidebarSearchInput = sidebarSearchForm?.querySelector('[data-destination-sidebar-search]');
    const results = document.querySelector('.dest-explore-results');
    const meta = document.querySelector('.dest-explore-controls__meta');
    const filters = document.querySelector('.dest-explore-filters');
    const sortForm = document.querySelector('[data-destination-sort-form]');
    const sortSelect = sortForm?.querySelector('[data-destination-sort]');
    const clearSearch = searchForm?.querySelector('.dest-explore-search__clear');

    if (!searchForm || !searchInput || !results || !meta || !clearSearch) return;

    searchForm.classList.add('is-enhanced');
    const currentSort = () => {
        const value = sortSelect?.value || 'recommended';
        return value === 'recommended' ? '' : value;
    };
    const syncClearSearch = () => { clearSearch.hidden = searchInput.value === ''; };
    const syncSidebarSearch = () => {
        if (sidebarSearchInput) sidebarSearchInput.value = searchInput.value;
    };
    syncClearSearch();
    syncSidebarSearch();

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

    function syncHiddenParam(form, name, value) {
        if (!form) return;

        let input = form.querySelector(`input[name="${name}"]`);
        if (value) {
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                form.append(input);
            }
            input.value = value;
        } else {
            input?.remove();
        }
    }

    function syncSearchCategory(url) {
        const category = url.searchParams.get('category') || '';
        [searchForm, sidebarSearchForm].forEach((form) => syncHiddenParam(form, 'category', category));
    }

    function syncSort(url) {
        const sortParam = url.searchParams.get('sort') || 'recommended';
        let normalizedSort = 'recommended';
        if (sortSelect) {
            const hasOption = Array.from(sortSelect.options).some((opt) => opt.value === sortParam);
            normalizedSort = hasOption ? sortParam : 'recommended';
            sortSelect.value = normalizedSort;
        } else if (sortParam) {
            normalizedSort = sortParam;
        }

        const sortQueryValue = normalizedSort === 'recommended' ? '' : normalizedSort;
        [searchForm, sidebarSearchForm].forEach((form) => syncHiddenParam(form, 'sort', sortQueryValue));
        syncHiddenParam(sortForm, 'search', url.searchParams.get('search') || '');
        syncHiddenParam(sortForm, 'category', url.searchParams.get('category') || '');
    }

    function updateFilterLinks(url) {
        const search = searchInput.value;
        const sort = currentSort();
        filters?.querySelectorAll('[data-destination-filter]').forEach(function (link) {
            link.href = buildDestinationUrl(url, {
                category: link.dataset.category || '',
                search,
                sort,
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
        syncSearchCategory(url);
        syncSort(url);
        syncSidebarSearch();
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
            filters?.querySelector('.dest-explore-reset--mobile')?.remove();
            const mobileReset = responseDocument.querySelector('.dest-explore-reset--mobile');
            if (mobileReset) filters?.append(mobileReset);

            syncSearchCategory(url);
            syncSort(url);
            syncSidebarSearch();
            updateFilterLinks(url);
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
        syncSidebarSearch();
        window.clearTimeout(searchTimer);
        activeRequest?.abort();
        syncClearSearch();
        const url = buildDestinationUrl(window.location.href, { search: searchInput.value });
        updateFilterLinks(url);
        searchTimer = window.setTimeout(function () {
            refreshResults(url, 'replace');
        }, 300);
    });

    sidebarSearchInput?.addEventListener('input', function () {
        if (searchInput.value === sidebarSearchInput.value) return;
        searchInput.value = sidebarSearchInput.value;
        searchInput.dispatchEvent(new Event('input', { bubbles: true }));
    });

    sidebarSearchForm?.addEventListener('submit', function (event) {
        event.preventDefault();
        if (searchInput.value !== sidebarSearchInput.value) {
            searchInput.value = sidebarSearchInput.value;
            searchInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        searchForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    });

    clearSearch.addEventListener('click', function () {
        window.clearTimeout(searchTimer);
        searchInput.value = '';
        syncSidebarSearch();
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

    sortSelect?.addEventListener('change', function () {
        window.clearTimeout(searchTimer);
        const url = buildDestinationUrl(window.location.href, {
            search: searchInput.value,
            sort: currentSort(),
        });
        refreshResults(url, 'push');
    });

    sortForm?.addEventListener('submit', function (event) {
        event.preventDefault();
        window.clearTimeout(searchTimer);
        const url = buildDestinationUrl(window.location.href, {
            search: searchInput.value,
            sort: currentSort(),
        });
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
                sort: currentSort(),
            });
        } else if (resetLink) {
            url = new URL(resetLink.href, window.location.href);
            url.search = '';
            searchInput.value = '';
            if (sortSelect) sortSelect.value = 'recommended';
            syncSidebarSearch();
            syncClearSearch();
            syncSort(url);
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
        syncSidebarSearch();
        syncClearSearch();
        syncSearchCategory(url);
        syncSort(url);
        syncActiveFilter(url);
        refreshResults(url, 'none');
    });

    syncActiveFilter(new URL(window.location.href));
    syncSort(new URL(window.location.href));
}

if (typeof document !== 'undefined') {
    initDestinationFilters();
}
