document.querySelectorAll('form[data-inline-submit]').forEach(form => {
    const button = form.querySelector('button[type="submit"]');
    const idle = button.querySelector('[data-submit-idle]');
    const loading = button.querySelector('[data-submit-loading]');
    const spinner = button.querySelector('.contact-submit__spinner');
    const status = form.querySelector('[data-submit-status]');
    const feedback = form.querySelector('[data-inline-feedback]');
    const report = form.closest('[data-review-report]');
    const reportResult = report?.querySelector('[data-review-report-result]');
    const reportDialog = report && typeof HTMLDialogElement !== 'undefined' && enhanceReport(report, form);
    const fieldErrors = new Map();

    function setBusy(busy) {
        button.disabled = busy;
        button.setAttribute('aria-busy', String(busy));
        if (idle) idle.hidden = busy;
        if (loading) loading.hidden = !busy;
        if (spinner) spinner.hidden = !busy;
        status.textContent = busy ? form.dataset.sendingLabel : '';
    }

    function clearErrors() {
        for (const [field, { error, description }] of fieldErrors) {
            field.removeAttribute('aria-invalid');
            if (description) field.setAttribute('aria-describedby', description);
            else field.removeAttribute('aria-describedby');
            error.remove();
        }
        fieldErrors.clear();
    }

    function showErrors(errors) {
        for (const [name, [message]] of Object.entries(errors ?? {})) {
            const field = form.elements.namedItem(name);
            if (!(field instanceof HTMLElement)) continue;

            const error = document.createElement('p');
            error.id = `${form.id}-${name}-submit-error`;
            error.className = 'inline-submit-error';
            error.textContent = message;
            const description = field.getAttribute('aria-describedby');
            fieldErrors.set(field, { error, description });
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', [description, error.id].filter(Boolean).join(' '));
            const anchor = field.closest('label') ?? (field.type === 'checkbox' ? field.parentElement : field);
            anchor.after(error);
        }
    }

    form.addEventListener('submit', async event => {
        const notices = window.BaliScenicNotifications;
        if (!notices && !report) return;

        event.preventDefault();
        if (button.disabled) return;

        const notify = (type, message) => {
            if (type === 'error' && report && feedback) {
                feedback.textContent = message;
                feedback.hidden = false;
            } else if (notices) {
                notices.show({ id: form.id, type, message });
            } else if (type === 'error') {
                feedback.textContent = message;
                feedback.hidden = false;
            } else if (reportResult) {
                reportResult.textContent = message;
                reportResult.hidden = false;
            }
        };
        notices?.dismiss(form.id, false);
        if (feedback) feedback.hidden = true;
        clearErrors();
        const payload = new FormData(form);
        const submittedValues = new URLSearchParams(payload).toString();
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 20000);
        setBusy(true);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: payload,
                signal: controller.signal,
                mode: 'same-origin',
                credentials: 'same-origin',
                redirect: 'error',
            });
            const result = await response.json().catch(() => null);

            if (!response.ok) {
                if (response.status === 422) showErrors(result?.errors);
                const messages = {
                    401: form.dataset.sessionError,
                    419: form.dataset.sessionError,
                    404: form.dataset.unavailableError,
                    422: result?.message,
                    429: form.dataset.rateError,
                    503: result?.message,
                };
                const message = messages[response.status];
                notify('error', message || form.dataset.submitError);
                return;
            }

            const duplicate = report && response.status === 200 && result?.outcome === 'duplicate';
            const created = response.status === 201 && result?.outcome === 'created';
            if (typeof result?.message !== 'string' || !result.message.trim() || (report && !created && !duplicate)) {
                notify('error', form.dataset.submitError);
                return;
            }

            const reset = new URLSearchParams(new FormData(form)).toString() === submittedValues;
            if (reset) form.reset();
            form.dispatchEvent(new CustomEvent('form-navigation:saved', { detail: { reset } }));
            if (reportDialog?.open) reportDialog.close();
            notify(duplicate ? 'info' : 'success', result.message);
        } catch {
            notify('error', form.dataset.submitError);
        } finally {
            window.clearTimeout(timeout);
            setBusy(false);
            if ((!reportDialog || reportDialog.open) && (document.activeElement === document.body || document.activeElement === button)) {
                const firstInvalid = fieldErrors.keys().next().value;
                (firstInvalid ?? button).focus({ preventScroll: true });
            }
        }
    });
});

function enhanceReport(details, form) {
    if (typeof HTMLDialogElement.prototype.showModal !== 'function') return null;

    const container = document.createElement('div');
    container.id = details.id;
    container.className = details.className;
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'review-report__trigger';
    trigger.textContent = details.querySelector('summary').textContent.trim();
    trigger.setAttribute('aria-haspopup', 'dialog');

    const title = form.querySelector('[data-report-title]');
    const cancel = form.querySelector('[data-report-cancel]');
    const dialog = document.createElement('dialog');
    dialog.className = 'review-report-dialog';
    dialog.setAttribute('aria-labelledby', title.id);
    const result = details.querySelector('[data-review-report-result]');
    const reopen = details.open;
    title.hidden = cancel.hidden = false;
    dialog.append(form);
    container.append(trigger, result, dialog);
    details.replaceWith(container);
    let position;

    function open() {
        position = { left: window.scrollX, top: window.scrollY, behavior: 'instant' };
        result.hidden = true;
        dialog.showModal();
        form.querySelector('[data-report-initial-focus]').focus({ preventScroll: true });
    }

    trigger.addEventListener('click', open);
    cancel.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        trigger.focus({ preventScroll: true });
        if (position) window.scrollTo(position);
    });
    if (reopen) open();

    return dialog;
}
