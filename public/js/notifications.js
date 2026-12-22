(() => {
    const region = document.querySelector('[data-site-notices]');
    if (!region) return;

    const items = region.querySelector('[data-notice-items]');
    const template = region.querySelector('[data-notice-template]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const records = new Map();
    const defaultDurations = { success: 3000, info: 4000, important: 5000 };
    const types = new Set(['success', 'error', 'warning', 'info']);
    const handoffKey = 'bali-scenic-notice';
    const announcements = { polite: [], assertive: [] };
    let announcementTimer;
    const navigation = [...document.querySelectorAll('#siteHeader, .home-navigation-trigger, .adm-topbar')];
    let placementFrame;

    function positionNotices() {
        placementFrame = undefined;
        let bottom = 0;
        for (const element of navigation) {
            const rect = element.getBoundingClientRect();
            if (rect.height && rect.top < innerHeight / 2 && getComputedStyle(element).visibility !== 'hidden') {
                bottom = Math.max(bottom, rect.bottom);
            }
        }
        region.style.setProperty('--notice-nav-bottom', `${bottom}px`);
    }

    function schedulePlacement() {
        if (placementFrame === undefined) placementFrame = requestAnimationFrame(positionNotices);
    }

    const navigationObserver = new ResizeObserver(schedulePlacement);
    navigation.forEach(element => navigationObserver.observe(element));
    window.addEventListener('resize', schedulePlacement, { passive: true });
    window.addEventListener('scroll', schedulePlacement, { passive: true });
    positionNotices();

    function announce(message, critical) {
        announcements[critical ? 'assertive' : 'polite'].push(message);
        if (announcementTimer !== undefined) return;

        announcementTimer = window.setTimeout(() => {
            for (const [priority, messages] of Object.entries(announcements)) {
                if (messages.length) {
                    region.querySelector('[data-notice-live="' + priority + '"]').textContent = messages.join(' ');
                    messages.length = 0;
                }
            }
            announcementTimer = undefined;
        }, 80);
    }

    function pause(record) {
        if (record.timer === undefined) return;
        window.clearTimeout(record.timer);
        record.timer = undefined;
        record.remaining = Math.max(0, record.remaining - (performance.now() - record.startedAt));
        record.element.classList.add('is-paused');
    }

    function remove(record, animate = true) {
        if (records.get(record.signature) !== record) return;
        pause(record);
        records.delete(record.signature);
        const focused = record.element.contains(document.activeElement);
        if (focused && record.previousFocus?.isConnected) record.previousFocus.focus({ preventScroll: true });
        if (!animate || reducedMotion.matches) {
            record.element.remove();
            return;
        }

        record.element.inert = true;
        record.element.classList.add('is-leaving');
        record.element.addEventListener('animationend', event => {
            if (event.animationName === 'site-notice-exit') record.element.remove();
        });
        window.setTimeout(() => record.element.remove(), 240);
    }

    function schedule(record) {
        if (records.get(record.signature) !== record || record.critical || record.timer !== undefined
            || record.hovered || record.element.contains(document.activeElement)) return;
        record.element.classList.remove('is-paused');
        record.startedAt = performance.now();
        record.timer = window.setTimeout(() => remove(record), record.remaining);
    }

    function mount(element, options = {}) {
        const message = element.querySelector('[data-notice-message]').textContent.trim();
        const detail = element.querySelector('[data-notice-detail]').textContent.trim();
        const type = element.dataset.type;
        const signature = JSON.stringify([type, message, detail]);
        const existing = records.get(signature);
        if (existing) {
            element.remove();
            return;
        }

        const critical = options.persistent ?? (type === 'error' || type === 'warning');
        const toastDuration = typeof options.duration === 'number' && options.duration > 0
            ? options.duration
            : (options.important ? defaultDurations.important : (defaultDurations[type] ?? defaultDurations.info));
        const record = { element, signature, id: options.id, critical, remaining: toastDuration };
        records.set(signature, record);
        const progress = element.querySelector('[data-notice-progress]');
        if (progress && !critical) {
            element.style.setProperty('--notice-duration', toastDuration + 'ms');
            progress.hidden = false;
        }
        const close = element.querySelector('[data-dismiss-notice]');
        close.hidden = false;
        close.addEventListener('click', () => remove(record));
        element.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            event.preventDefault();
            event.stopPropagation();
            remove(record);
        });
        element.addEventListener('focusin', event => {
            if (!element.contains(event.relatedTarget)) record.previousFocus = event.relatedTarget;
            pause(record);
        });
        element.addEventListener('focusout', event => {
            if (!element.contains(event.relatedTarget)) queueMicrotask(() => schedule(record));
        });
        element.addEventListener('pointerenter', event => {
            if (event.pointerType === 'touch') return;
            record.hovered = true;
            pause(record);
        });
        element.addEventListener('pointerleave', () => {
            record.hovered = false;
            schedule(record);
        });
        announce([message, detail].filter(Boolean).join(' '), record.critical);
        schedule(record);
    }

    function dismiss(id, animate = true) {
        if (!id) return;
        for (const record of records.values()) {
            if (record.id === id) remove(record, animate);
        }
    }

    function show({ message, type = 'info', detail = '', id, persistent, duration, important } = {}) {
        if (typeof message !== 'string' || !message.trim()) return;
        detail = typeof detail === 'string' ? detail.trim() : '';
        type = types.has(type) ? type : 'info';
        if (records.has(JSON.stringify([type, message.trim(), detail.trim()]))) return;
        if (id) dismiss(id, false);

        const element = template.content.firstElementChild.cloneNode(true);
        element.dataset.type = type;
        element.querySelector('[data-notice-message]').textContent = message;
        const detailElement = element.querySelector('[data-notice-detail]');
        detailElement.textContent = detail;
        detailElement.hidden = !detail;
        items.appendChild(element);
        items.scrollTop = items.scrollHeight;
        mount(element, { id, persistent, duration, important });
    }

    function onNextPage(url, notice) {
        const destination = new URL(url, location.href);
        if (destination.origin !== location.origin) return;
        try {
            sessionStorage.setItem(handoffKey, JSON.stringify({
                path: destination.pathname + destination.search, notice, expires: Date.now() + 15000,
            }));
        } catch {
            // The destination still displays its verified status when storage is unavailable.
        }
    }

    function takeHandoff() {
        try {
            const saved = JSON.parse(sessionStorage.getItem(handoffKey));
            sessionStorage.removeItem(handoffKey);
            if (saved?.path === location.pathname + location.search && saved.expires >= Date.now()) show(saved.notice);
        } catch {
            // Storage can be unavailable on browsers with strict privacy settings.
        }
    }

    window.BaliScenicNotifications = { show, dismiss, onNextPage };
    items.querySelectorAll('[data-site-notice]').forEach(element => mount(element));
    takeHandoff();
    window.addEventListener('pagehide', () => {
        for (const record of records.values()) pause(record);
        records.clear();
        items.replaceChildren();
        window.clearTimeout(announcementTimer);
        announcementTimer = undefined;
        for (const [priority, messages] of Object.entries(announcements)) {
            messages.length = 0;
            region.querySelector('[data-notice-live="' + priority + '"]').textContent = '';
        }
    });
})();
