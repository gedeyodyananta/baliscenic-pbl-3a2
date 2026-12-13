document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    document.addEventListener('click', async function (event) {
        const button = event.target.closest('[data-save-destination]');
        if (!button || button.disabled) return;

        const wasSaved = button.getAttribute('aria-pressed') === 'true';
        button.disabled = true;

        try {
            const response = await fetch(wasSaved ? button.dataset.destroyUrl : button.dataset.storeUrl, {
                method: wasSaved ? 'DELETE' : 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                redirect: 'manual',
            });

            if (response.status === 401 || response.status === 419 || response.type === 'opaqueredirect') {
                const { loginUrl, sessionEnded } = document.body.dataset;
                if (response.type !== 'opaqueredirect') {
                    window.BaliScenicNotifications?.onNextPage(loginUrl, { type: 'error', message: sessionEnded });
                }
                window.location.assign(loginUrl);
                return;
            }
            if (!response.ok) throw new Error('Unable to update saved destination.');

            const data = await response.json();
            document.querySelectorAll(`[data-save-destination][data-destination-id="${button.dataset.destinationId}"]`)
                .forEach(function (matchingButton) {
                    matchingButton.classList.toggle('is-saved', data.saved);
                    matchingButton.setAttribute('aria-pressed', String(data.saved));
                    matchingButton.setAttribute('aria-label', data.saved
                        ? matchingButton.dataset.removeLabel
                        : matchingButton.dataset.addLabel);
                    const icon = matchingButton.querySelector('i');
                    icon?.classList.toggle('fa-solid', data.saved);
                    icon?.classList.toggle('fa-regular', !data.saved);
                });
            if (!data.saved) {
                button.closest('[data-saved-destination-card]')?.remove();
                const list = document.querySelector('[data-saved-destinations-list]');
                if (list && !list.querySelector('[data-saved-destination-card]')) {
                    list.hidden = true;
                    const empty = document.querySelector('[data-saved-destinations-empty]');
                    if (empty) empty.hidden = false;
                    const pagination = document.querySelector('[data-saved-destinations-pagination]');
                    if (pagination) pagination.hidden = true;
                }
            }
            window.BaliScenicNotifications?.show({ message: data.message, type: 'success' });
        } catch (error) {
            window.BaliScenicNotifications?.show({ message: document.body.dataset.savedDestinationError, type: 'error' });
        } finally {
            button.disabled = false;
        }
    });
});
