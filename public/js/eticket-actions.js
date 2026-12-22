(() => {
    const ticket = document.querySelector('.bk-eticket');
    const code = document.getElementById('booking-code');
    const downloadButton = document.getElementById('download-ticket');
    const copyButton = document.getElementById('copy-booking-code');
    if (!ticket || !code || !downloadButton || !copyButton) return;

    const exportStyles = `
        * { box-sizing: border-box; }
        body { margin: 0; padding: 36px 20px; background: #f6f3ec; color: #1b1c1c; font-family: Arial, sans-serif; }
        main { max-width: 920px; margin: 0 auto; }
        h1 { margin: 0 0 20px; color: #002e1b; font: 600 30px/1.2 Georgia, serif; }
        .bk-eticket { overflow: hidden; border: 1px solid #c9c8c1; border-radius: 16px; background: #fbf9f8; }
        .bk-eticket-header { display: flex; min-height: 76px; align-items: center; justify-content: space-between; gap: 18px; padding: 18px 28px; background: #002e1b; color: #fbf9f8; }
        .bk-eticket-header > div { display: flex; flex-wrap: wrap; align-items: baseline; gap: 8px; }
        .bk-eticket-brand { font-size: 13px; font-weight: 700; letter-spacing: .14em; }
        .bk-eticket-brand-sep, .bk-eticket-confirmed-badge i { color: #dfc987; }
        .bk-eticket-brand-sub { color: #fbf9f8; font-size: 13px; }
        .bk-eticket-confirmed-badge { display: inline-flex; align-items: center; gap: 8px; padding: 8px 12px; border: 1px solid #fbf9f8; border-radius: 7px; font-size: 13px; white-space: nowrap; }
        .bk-eticket-body { padding: 36px; }
        .bk-eticket-dest-row { display: flex; align-items: center; gap: 24px; margin-bottom: 30px; }
        .bk-eticket-thumb { width: 200px; height: 140px; flex: 0 0 auto; border-radius: 8px; object-fit: cover; }
        .bk-eticket-dest-label, .bk-eticket-cell-label { display: block; color: #414943; font-size: 12px; font-weight: 600; }
        .bk-eticket-dest-label { margin-bottom: 7px; letter-spacing: .08em; text-transform: uppercase; }
        .bk-eticket-dest-name { margin: 0 0 8px; color: #002e1b; font: 600 32px/1.2 Georgia, serif; }
        .bk-eticket-dest-loc { margin: 0; color: #414943; font-size: 14px; }
        .bk-eticket-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; margin-bottom: 28px; }
        .bk-eticket-cell { padding-top: 12px; border-top: 1px solid #c9c8c1; }
        .bk-eticket-cell-label { margin-bottom: 6px; }
        .bk-eticket-cell-value { color: #1b1c1c; font-size: 15px; font-weight: 700; overflow-wrap: anywhere; }
        .bk-eticket-perf { margin: 0 -36px 24px; border-top: 1px dashed #8d958e; }
        .bk-eticket-code-row { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; }
        .bk-eticket-code { display: block; margin-top: 4px; color: #002e1b; font-size: 28px; font-weight: 700; letter-spacing: .1em; overflow-wrap: anywhere; }
        .bk-eticket-verify-note { max-width: 270px; color: #414943; font-size: 13px; line-height: 1.6; }
        .bk-eticket-verify-note h2 { margin: 0 0 4px; color: #002e1b; font-size: 14px; font-weight: 700; line-height: 1.4; }
        .bk-eticket-verify-note p { margin: 0; }
        @media (max-width: 640px) {
            body { padding: 16px 12px; }
            .bk-eticket-header { align-items: flex-start; flex-direction: column; }
            .bk-eticket-body { padding: 22px 18px; }
            .bk-eticket-dest-row { align-items: flex-start; gap: 14px; }
            .bk-eticket-thumb { width: 96px; height: 88px; }
            .bk-eticket-dest-name { font-size: 24px; }
            .bk-eticket-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 12px; }
            .bk-eticket-perf { margin-inline: -18px; }
            .bk-eticket-code-row { align-items: flex-start; flex-direction: column; }
        }
        @media print { body { padding: 0; background: #fff; } .bk-eticket { border-radius: 0; } }
    `;

    const announce = (message, type = 'success') => window.BaliScenicNotifications?.show({ message, type });

    ticket.querySelectorAll('.bk-eticket-thumb').forEach((image) => {
        const removeBrokenImage = () => {
            if (!image.naturalWidth) image.remove();
        };

        if (image.complete) removeBrokenImage();
        else image.addEventListener('error', removeBrokenImage, { once: true });
    });

    downloadButton.addEventListener('click', () => {
        try {
            const ticketCopy = ticket.cloneNode(true);
            ticketCopy.querySelectorAll('img[src]').forEach((image) => {
                image.src = new URL(image.getAttribute('src'), window.location.href).href;
            });

            const language = (document.documentElement.lang || 'en').replace(/[^a-z-]/gi, '');
            const title = downloadButton.dataset.exportTitle || 'Bali Scenic e-ticket';
            const safeTitle = title.replace(/[&<>"']/g, (character) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[character]);
            const safeCode = code.textContent.trim().replace(/[^a-z0-9_-]/gi, '') || 'entry-pass';
            const documentText = `<!doctype html><html lang="${language}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${safeTitle}</title><style>${exportStyles}</style></head><body><main><h1>${safeTitle}</h1>${ticketCopy.outerHTML}</main></body></html>`;
            const file = new Blob([documentText], { type: 'text/html;charset=utf-8' });
            const objectUrl = URL.createObjectURL(file);
            const link = document.createElement('a');
            link.href = objectUrl;
            link.download = `Bali-Scenic-${safeCode}.html`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
            announce(downloadButton.dataset.downloadMessage || 'Ticket download started.');
        } catch (error) {
            announce(downloadButton.dataset.downloadError || 'The ticket could not be downloaded. Please use Print instead.', 'error');
        }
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
