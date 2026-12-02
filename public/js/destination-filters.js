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

function initDestinationFilters() {
    const searchForm = document.querySelector('[data-destination-live-search]');
    const searchInput = searchForm?.querySelector('input[name="search"]');
    const results = document.querySelector('.dest-explore-results');
    const meta = document.querySelector('.dest-explore-controls__meta');
    const filters = document.querySelector('.dest-explore-filters');

    if (!searchForm || !searchInput || !results || !meta) return;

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
        searchInput.value = url.searchParams.get('search') || '';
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

    async function refreshResults(url, historyMode = 'replace', restoreScroll = true) {
        activeRequest?.abort();
        const requestId = ++requestSequence;
        activeRequest = new AbortController();
        const scrollX = window.scrollX;
        const scrollY = window.scrollY;
        const currentResults = document.querySelector('.dest-explore-results');
        currentResults?.setAttribute('aria-busy', 'true');
        syncActiveFilter(url);
        updateHistory(url, historyMode);
        updateFilterLinks(url);

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeRequest.signal,
            });
            if (!response.ok) throw new Error('Destination results could not be updated.');

            const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updatedResults = responseDocument.querySelector('.dest-explore-results');
            const updatedMeta = responseDocument.querySelector('.dest-explore-controls__meta');
            const updatedFilters = responseDocument.querySelector('.dest-explore-filters');
            const latestResults = document.querySelector('.dest-explore-results');
            const latestMeta = document.querySelector('.dest-explore-controls__meta');
            const latestFilters = document.querySelector('.dest-explore-filters');

            if (!updatedResults || !updatedMeta || !latestResults || !latestMeta) {
                throw new Error('Destination results response was incomplete.');
            }

            updatedResults.querySelectorAll('.dest-explore-item').forEach(function (card) {
                card.classList.add('is-entering');
            });
            latestResults.replaceWith(updatedResults);
            latestMeta.replaceChildren(...Array.from(updatedMeta.childNodes, function (node) {
                return node.cloneNode(true);
            }));

            if (updatedFilters && latestFilters) {
                const updatedLinks = updatedFilters.querySelectorAll('[data-destination-filter]');
                latestFilters.querySelectorAll('[data-destination-filter]').forEach(function (link, index) {
                    const updatedLink = updatedLinks[index];
                    if (!updatedLink) return;

                    link.href = updatedLink.href;
                    link.classList.toggle('is-active', updatedLink.classList.contains('is-active'));
                    if (updatedLink.hasAttribute('aria-current')) {
                        link.setAttribute('aria-current', updatedLink.getAttribute('aria-current'));
                    } else {
                        link.removeAttribute('aria-current');
                    }
                });
            }

            syncSearchCategory(url);
            updateFilterLinks(url);
            if (restoreScroll) window.scrollTo(scrollX, scrollY);
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    document.querySelectorAll('.dest-explore-item.is-entering').forEach(function (card) {
                        card.classList.remove('is-entering');
                    });
                });
            });
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.assign(url.href);
            }
        } finally {
            if (requestId === requestSequence) {
                document.querySelector('.dest-explore-results')?.removeAttribute('aria-busy');
                activeRequest = null;
            }
        }
    }

    searchInput.addEventListener('input', function () {
        window.clearTimeout(searchTimer);
        activeRequest?.abort();
        const url = buildDestinationUrl(window.location.href, { search: searchInput.value });
        updateFilterLinks(url);
        searchTimer = window.setTimeout(function () {
            refreshResults(url, 'replace');
        }, 300);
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
        syncSearchCategory(url);
        syncActiveFilter(url);
        refreshResults(url, 'none', false);
    });

    syncActiveFilter(new URL(window.location.href));
}

if (typeof document !== 'undefined') {
    initDestinationFilters();
}
