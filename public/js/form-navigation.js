(() => {
    const phoneCharacters = (value) => value.replace(/[^0-9+]/g, '').replace(/(?!^)\+/g, '');

    for (const field of document.querySelectorAll('input[data-phone-error]')) {
        const cleanPhoneInput = () => {
            const value = field.value;
            const cleaned = phoneCharacters(value);
            if (cleaned !== value) {
                const { selectionStart, selectionEnd, selectionDirection } = field;
                field.value = cleaned;
                if (selectionStart !== null && selectionEnd !== null) {
                    field.setSelectionRange(
                        phoneCharacters(value.slice(0, selectionStart)).length,
                        phoneCharacters(value.slice(0, selectionEnd)).length,
                        selectionDirection,
                    );
                }
            }
            field.setCustomValidity('');
        };

        field.addEventListener('beforeinput', (event) => {
            if (!event.cancelable || event.isComposing || event.inputType !== 'insertText' || event.data?.length !== 1) return;

            const nextValue = field.value.slice(0, field.selectionStart) + event.data + field.value.slice(field.selectionEnd);
            if (nextValue !== phoneCharacters(nextValue)) event.preventDefault();
        });
        field.addEventListener('input', cleanPhoneInput);
        field.addEventListener('change', cleanPhoneInput);
        window.addEventListener('pageshow', cleanPhoneInput);
        cleanPhoneInput();

        field.addEventListener('invalid', () => {
            if (field.validity.patternMismatch) field.setCustomValidity(field.dataset.phoneError);
        });
    }

    const forms = [...document.querySelectorAll('form[data-confirm-unsaved]')];
    const message = document.currentScript.dataset.leaveMessage;
    const submitting = new Set();
    const snapshot = (form) => JSON.stringify([...form.elements]
        .filter((control) => control.name && !['hidden', 'submit', 'button', 'reset'].includes(control.type))
        .map((control) => {
            if (control.type === 'checkbox' || control.type === 'radio') return control.checked;
            if (control.type === 'file') return [...control.files].map(({ name, size, lastModified }) => [name, size, lastModified]);
            if (control.multiple) return [...control.selectedOptions].map((option) => option.value);
            return control.value;
        }));

    let leaving = false;
    const drafts = forms.map((form) => ({ form, saved: snapshot(form), submitted: false, pending: null }));
    const isDirty = () => drafts.some(({ form, saved, submitted }) =>
        !submitted && (form.hasAttribute('data-restored-draft') || snapshot(form) !== saved));
    const warn = (event) => {
        if (!leaving && isDirty()) {
            event.preventDefault();
            event.returnValue = true;
        }
    };
    const refreshWarning = () => {
        window.removeEventListener('beforeunload', warn);
        if (isDirty()) window.addEventListener('beforeunload', warn);
    };

    for (const draft of drafts) {
        draft.form.addEventListener('input', refreshWarning);
        draft.form.addEventListener('change', refreshWarning);
        draft.form.addEventListener('form-navigation:saved', (event) => {
            draft.saved = event.detail?.reset ? snapshot(draft.form) : draft.pending ?? snapshot(draft.form);
            draft.form.removeAttribute('data-restored-draft');
            refreshWarning();
        });
    }

    document.addEventListener('keydown', (event) => {
        const field = event.target;
        if (event.defaultPrevented || event.isComposing || event.key !== 'Enter' || !(field instanceof HTMLInputElement)) return;
        if (!field.form?.hasAttribute('data-explicit-submit') || ['submit', 'button', 'reset', 'image'].includes(field.type)) return;

        event.preventDefault();
        if (field.type === 'checkbox' && field.hasAttribute('data-enter-toggle') && !event.repeat) field.click();
    });

    document.addEventListener('submit', (event) => {
        if (!submitting.has(event.target)) return;

        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);

    document.addEventListener('submit', (event) => {
        const draft = drafts.find(({ form }) => form === event.target);
        if (draft) draft.pending = snapshot(draft.form);

        const form = event.target;
        if (form.method.toLowerCase() === 'post' && !event.defaultPrevented) {
            submitting.add(form);
            form.setAttribute('aria-busy', 'true');
        }

        if (!draft) return;
        queueMicrotask(() => {
            if (!event.defaultPrevented) draft.submitted = true;
            refreshWarning();
        });
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-form-back]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !isDirty()) return;

        event.preventDefault();
        if (window.confirm(message)) {
            leaving = true;
            window.location.assign(link.href);
        }
    });

    window.addEventListener('pageshow', () => {
        leaving = false;
        for (const form of submitting) form.removeAttribute('aria-busy');
        submitting.clear();
        for (const draft of drafts) draft.submitted = false;
        refreshWarning();
    });
    refreshWarning();
})();
