(() => {
    if (navigator.maxTouchPoints > 0) return;

    const capability = matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');
    const root = document.documentElement;
    const interactive = 'a[href], button:not(:disabled), summary, [role="button"], [role="link"]';
    const native = 'input, textarea, select, [contenteditable]:not([contenteditable="false"]), iframe, [data-native-cursor]';
    const prose = 'p, h1, h2, h3, h4, h5, h6, blockquote, .journal-reading__body';
    let cursor;
    let point;
    let frame = 0;

    function hide() {
        point = null;
        delete root.dataset.editorialCursor;
        cursor?.classList.remove('is-visible', 'is-pressed');
    }

    function toneAt(target) {
        for (let element = target; element && element !== root; element = element.parentElement) {
            if (element.dataset.cursorTone) return element.dataset.cursorTone;
            const channels = getComputedStyle(element).backgroundColor.match(/[\d.]+/g);
            if (channels && channels.length >= 3 && (channels[3] ?? 1) >= 0.65) {
                const [red, green, blue] = channels.map(Number);
                return 0.2126 * red + 0.7152 * green + 0.0722 * blue < 145 ? 'ivory' : 'forest';
            }
        }
        return 'forest';
    }

    function render() {
        frame = 0;
        if (!point) return;
        const target = document.elementFromPoint(point.x, point.y);
        const link = target?.closest(interactive);
        if (!target || target.closest(native) || (!link && target.closest(prose)) || !getSelection()?.isCollapsed) {
            delete root.dataset.editorialCursor;
            cursor?.classList.remove('is-visible', 'is-pressed');
            return;
        }
        if (!cursor) {
            cursor = document.createElement('div');
            cursor.className = 'editorial-cursor';
            cursor.setAttribute('aria-hidden', 'true');
            cursor.append(document.createElement('span'));
            document.body.append(cursor);
        }
        cursor.style.transform = `translate3d(${point.x}px, ${point.y}px, 0)`;
        cursor.dataset.tone = toneAt(target);
        cursor.classList.toggle('is-interactive', Boolean(link));
        cursor.classList.add('is-visible');
        root.dataset.editorialCursor = '';
    }

    function schedule() {
        if (point && !frame) frame = requestAnimationFrame(render);
    }

    document.addEventListener('pointermove', event => {
        if (!capability.matches || event.pointerType !== 'mouse' || root.classList.contains('welcome-intro-active')) return hide();
        point = { x: event.clientX, y: event.clientY };
        schedule();
    }, { passive: true });
    document.addEventListener('pointerdown', event => {
        if (event.pointerType !== 'mouse') hide();
        else if (event.button === 0) cursor?.classList.add('is-pressed');
    }, { passive: true });
    window.addEventListener('pointerup', () => cursor?.classList.remove('is-pressed'));
    window.addEventListener('pointercancel', hide);
    document.documentElement.addEventListener('pointerleave', hide);
    window.addEventListener('blur', hide);
    document.addEventListener('keydown', event => {
        if (event.key === 'Tab' || event.key === 'Escape') hide();
    });
    window.addEventListener('scroll', schedule, { capture: true, passive: true });
    document.addEventListener('selectionchange', schedule);
    capability.addEventListener('change', hide);
})();
