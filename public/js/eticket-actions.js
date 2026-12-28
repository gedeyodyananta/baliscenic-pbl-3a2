(() => {
    const ticket = document.querySelector('.bk-eticket');
    const code = document.getElementById('booking-code');
    const copyButton = document.getElementById('copy-booking-code');
    if (!ticket || !code || !copyButton) return;

    const announce = (message, type = 'success') => window.BaliScenicNotifications?.show({ message, type });

    ticket.querySelectorAll('.bk-eticket-thumb').forEach((image) => {
        const removeBrokenImage = () => {
            if (!image.naturalWidth) image.remove();
        };

        if (image.complete) removeBrokenImage();
        else image.addEventListener('error', removeBrokenImage, { once: true });
    });

    copyButton.addEventListener('click', async () => {
        const value = code.textContent.trim();

        try {
            if (navigator.clipboard?.writeText) {
                try {
                    await navigator.clipboard.writeText(value);
                } catch {
                    const temporaryInput = document.createElement('textarea');
                    temporaryInput.value = value;
                    temporaryInput.setAttribute('readonly', '');
                    temporaryInput.style.position = 'fixed';
                    temporaryInput.style.opacity = '0';
                    document.body.appendChild(temporaryInput);
                    temporaryInput.select();
                    const copied = document.execCommand('copy');
                    temporaryInput.remove();
                    if (!copied) throw new Error('Clipboard copy was blocked.');
                }
            } else {
                const temporaryInput = document.createElement('textarea');
                temporaryInput.value = value;
                temporaryInput.setAttribute('readonly', '');
                temporaryInput.style.position = 'fixed';
                temporaryInput.style.opacity = '0';
                document.body.appendChild(temporaryInput);
                temporaryInput.select();
                const copied = document.execCommand('copy');
                temporaryInput.remove();
                if (!copied) throw new Error('Clipboard copy is not available.');
            }

            announce(copyButton.dataset.copySuccess || 'Booking code copied.');
        } catch (error) {
            announce(copyButton.dataset.copyError || 'Could not copy the booking code. Select the code and copy it manually.', 'error');
        }
    });
})();
