(function () {
    function closeAll() {
        document.querySelectorAll('.rv-action-trigger[aria-expanded="true"]').forEach(function (btn) {
            btn.setAttribute('aria-expanded', 'false');
            var dropdown = btn.nextElementSibling;
            if (dropdown) dropdown.hidden = true;
        });
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('.rv-action-trigger');
        if (trigger) {
            e.stopPropagation();
            var isOpen = trigger.getAttribute('aria-expanded') === 'true';
            closeAll();
            if (!isOpen) {
                trigger.setAttribute('aria-expanded', 'true');
                trigger.nextElementSibling.hidden = false;
            }
            return;
        }
        if (!e.target.closest('.rv-action-dropdown')) closeAll();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || document.getElementById('admConfirmModal')?.open) return;
        const trigger = document.querySelector('.rv-action-trigger[aria-expanded="true"]');
        if (!trigger) return;
        closeAll();
        trigger.focus();
    });
}());
