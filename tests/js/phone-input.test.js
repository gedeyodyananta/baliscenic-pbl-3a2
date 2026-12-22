import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../../public/js/form-navigation.js', import.meta.url), 'utf8');

function phoneField(value) {
    const field = Object.assign(new EventTarget(), {
        value, selectionStart: value.length, selectionEnd: value.length, selectionDirection: 'none',
        setCustomValidity() {},
        setSelectionRange(start, end) {
            this.selectionStart = start;
            this.selectionEnd = end;
        },
    });
    const document = Object.assign(new EventTarget(), {
        currentScript: { dataset: {} },
        querySelectorAll: (selector) => selector === 'input[data-phone-error]' ? [field] : [],
    });
    runInNewContext(source, { document, window: new EventTarget() });
    return field;
}

test('phone fields block invalid typed characters and allow plus only at the start', () => {
    const field = phoneField('0812');
    const insert = (data) => field.dispatchEvent(Object.assign(new Event('beforeinput', { cancelable: true }), {
        data, inputType: 'insertText', isComposing: false,
    }));
    for (const character of ['a', '-', ' ', '٢', '+']) {
        assert.equal(insert(character), false);
    }
    assert.equal(insert('3'), true);
    field.setSelectionRange(0, 0);
    assert.equal(insert('+'), true);
});

test('phone fields clean pasted or autofilled values without removing leading zeros', () => {
    for (const type of ['input', 'change']) {
        const field = phoneField('');
        field.value = '+00 (812)-AB345+';
        field.setSelectionRange(8, 8);
        field.dispatchEvent(new Event(type));
        assert.equal(field.value, '+00812345');
        assert.equal(field.selectionStart, 6);
    }
});
