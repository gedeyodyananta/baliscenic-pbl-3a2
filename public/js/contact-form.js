document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('[data-contact-form]');

    if (!form) return;

    const submitButton = form.querySelector('button[type="submit"]');
    const spinner = form.querySelector('.contact-submit__spinner');
    const status = form.querySelector('[data-contact-form-status]');

    form.addEventListener('submit', function () {
        if (!submitButton || !status || submitButton.disabled) return;

        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        status.textContent = form.dataset.sendingLabel || '';
        status.hidden = false;

        if (spinner) spinner.hidden = false;
    });
});
