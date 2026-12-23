(function () {
    const containers = document.querySelectorAll('[data-stationary-pagination]');
    if (!containers.length) return;

    const states = new WeakMap();

    function getState(container) {
        let state = states.get(container);
        if (!state) {
            state = {
                maxHeight: container.offsetHeight,
                viewportWidth: window.innerWidth,
                controller: null,
            };
            states.set(container, state);
            if (state.maxHeight > 0) {
                container.style.minHeight = state.maxHeight + 'px';
            }
        }
        return state;
    }

    function cleanUrl(href) {
        const url = new URL(href, window.location.origin);
        url.hash = '';
        return url.toString();
    }

    function syncHeight(container, state) {
        if (window.innerWidth !== state.viewportWidth) {
            state.viewportWidth = window.innerWidth;
            state.maxHeight = 0;
            container.style.minHeight = '';
        }
        const currentHeight = container.offsetHeight;
        if (currentHeight > state.maxHeight) {
            state.maxHeight = currentHeight;
        }
        if (state.maxHeight > 0) {
            container.style.minHeight = state.maxHeight + 'px';
        }
    }

    async function loadPage(container, key, href, pushHistory) {
        const state = getState(container);
        const targetUrl = cleanUrl(href);

        state.controller?.abort();
        state.controller = new AbortController();

        const savedScrollY = window.scrollY;
        const savedScrollX = window.scrollX;

        syncHeight(container, state);
        container.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(targetUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: state.controller.signal,
            });
            if (!response.ok) throw new Error('Pagination request failed');

            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const selector = `[data-stationary-pagination="${CSS.escape(key)}"]`;
            const nextContainer = doc.querySelector(selector);
            if (!nextContainer) throw new Error('Missing paginated container');

            const activePageText = document.activeElement?.closest('.dest-explore-pagination')
                ? (document.activeElement.getAttribute('rel') || document.activeElement.textContent?.trim())
                : null;

            container.innerHTML = nextContainer.innerHTML;
            window.BaliScenicIcons?.render();

            if (pushHistory) {
                window.history.pushState({ stationaryKey: key, url: targetUrl }, '', targetUrl);
            }

            syncHeight(container, state);

            if (window.scrollY !== savedScrollY || window.scrollX !== savedScrollX) {
                window.scrollTo({ top: savedScrollY, left: savedScrollX, behavior: 'instant' });
            }

            if (activePageText) {
                const nav = container.querySelector('.dest-explore-pagination');
                const focusTarget = nav?.querySelector(`[rel="${CSS.escape(activePageText)}"], [aria-current="page"]`)
                    || nav?.querySelector('a, button');
                focusTarget?.focus({ preventScroll: true });
            }

            container.setAttribute('aria-busy', 'false');
        } catch (err) {
            if (err.name === 'AbortError') return;
            container.setAttribute('aria-busy', 'false');
            window.location.assign(href);
        }
    }

    containers.forEach((container) => {
        const key = container.dataset.stationaryPagination;
        getState(container);

        container.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }
            const link = event.target.closest('.dest-explore-pagination a[href]');
            if (!link) return;
            event.preventDefault();
            loadPage(container, key, link.href, true);
        });
    });

    window.addEventListener('popstate', (event) => {
        const key = event.state?.stationaryKey;
        const url = event.state?.url;
        if (!key || !url) return;
        const container = document.querySelector(`[data-stationary-pagination="${CSS.escape(key)}"]`);
        if (container) {
            loadPage(container, key, url, false);
        }
    });

    window.addEventListener('resize', () => {
        containers.forEach((container) => {
            const state = states.get(container);
            if (!state || window.innerWidth === state.viewportWidth) return;
            state.viewportWidth = window.innerWidth;
            state.maxHeight = 0;
            container.style.minHeight = '';
            syncHeight(container, state);
        });
    }, { passive: true });
})();
