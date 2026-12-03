document.querySelectorAll('[data-password-visibility]').forEach(button => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const icon = button.querySelector('i');

    if (!(input instanceof HTMLInputElement)) return;

    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        icon?.classList.toggle('fa-eye', !visible);
        icon?.classList.toggle('fa-eye-slash', visible);
    });
});
