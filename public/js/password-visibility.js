document.querySelectorAll('[data-password-visibility]').forEach(button => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const maskedIcon = button.querySelector('[data-password-icon="masked"]');
    const visibleIcon = button.querySelector('[data-password-icon="visible"]');

    if (!(input instanceof HTMLInputElement)) return;

    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        maskedIcon?.toggleAttribute('hidden', visible);
        visibleIcon?.toggleAttribute('hidden', !visible);
    });
});
