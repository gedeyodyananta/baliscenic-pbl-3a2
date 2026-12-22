(() => {
    const sidebar = document.querySelector('[data-admin-activity]');
    if (!sidebar) return;

    const badges = sidebar.querySelectorAll('[data-activity-count]');
    let loading = false;

    async function refresh() {
        if (document.hidden || loading) return;

        loading = true;
        try {
            const response = await fetch(sidebar.dataset.adminActivity, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: AbortSignal.timeout(10000),
            });
            if (!response.ok || response.redirected) return;

            const counts = await response.json();
            for (const badge of badges) {
                const count = counts[badge.dataset.activityCount];
                if (!Number.isSafeInteger(count) || count < 0) continue;

                badge.hidden = count === 0;
                badge.textContent = count === 0 ? '' : count.toLocaleString('id-ID');
            }
        } catch {
            // Keep the last successful counts when the request fails.
        } finally {
            loading = false;
        }
    }

    refresh();
    window.setInterval(refresh, 30000);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) refresh();
    });
    document.addEventListener('visibilitychange', refresh);
})();
