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

})();
