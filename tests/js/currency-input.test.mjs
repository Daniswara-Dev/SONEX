import test from 'node:test';
import assert from 'node:assert/strict';
import {
    extractIdrDigits,
    formatIdrDigits,
    parseIdrValue,
    computeFormattedCursor,
    createCurrencyInputController,
} from '../../resources/js/currency-input.js';

test('formatIdrDigits formats Rupiah thousands with dots and handles edge cases', () => {
    assert.equal(formatIdrDigits(250000), '250.000');
    assert.equal(formatIdrDigits('1200000'), '1.200.000');
    assert.equal(formatIdrDigits('00250000'), '250.000');
    assert.equal(formatIdrDigits('000'), '0');
    assert.equal(formatIdrDigits(0), '0');
    assert.equal(formatIdrDigits(''), '');
    assert.equal(formatIdrDigits(null), '');
    assert.equal(formatIdrDigits('Rp 750.500,-'), '750.500');
    assert.equal(formatIdrDigits('60000000', 50000000), '50.000.000');
    assert.equal(extractIdrDigits('abc'), '');
});

test('parseIdrValue respects allowEmpty and strips non-digits', () => {
    assert.equal(parseIdrValue('1.250.000'), 1250000);
    assert.equal(parseIdrValue('', { allowEmpty: false }), 0);
    assert.equal(parseIdrValue('', { allowEmpty: true }), '');
    assert.equal(parseIdrValue('Rp 850.000', { allowEmpty: true }), 850000);
    assert.equal(parseIdrValue('999999999', { max: 50000000 }), 50000000);
});

test('computeFormattedCursor preserves caret position when inserting or deleting middle digits', () => {
    // Inserting '5' after '1.' in '1.200.000' -> raw '1.5200.000' with cursor at 3 -> '15.200.000' cursor at 2
    assert.equal(computeFormattedCursor('1.5200.000', 3, '15.200.000'), 2);

    // Inserting '0' inside '250.000' -> raw '2500.000' cursor at 4 -> '2.500.000' cursor at 5
    assert.equal(computeFormattedCursor('2500.000', 4, '2.500.000'), 5);

    // Deleting a digit in '250.000' -> raw '25.000' cursor at 2 -> '25.000' cursor at 2
    assert.equal(computeFormattedCursor('25.000', 2, '25.000'), 2);

    // Caret at beginning stays at 0
    assert.equal(computeFormattedCursor('250.000', 0, '250.000'), 0);
});

test('createCurrencyInputController syncs Livewire integers, flushes live debounce on blur, and updates from watcher', () => {
    const wireState = { baseBudget: 250000 };
    const setCalls = [];
    let watchGetter = null;
    let watchCallback = null;

    const controller = createCurrencyInputController({
        model: 'baseBudget',
        live: true,
        debounce: 5000,
        allowEmpty: false,
        max: 50000000,
    });

    controller.$wire = {
        get: (key) => wireState[key],
        set: (key, value, liveFlag) => {
            wireState[key] = value;
            setCalls.push({ key, value, liveFlag });
        },
    };
    controller.$watch = (getter, cb) => {
        watchGetter = getter;
        watchCallback = cb;
    };
    controller.$el = { value: '' };

    controller.init();
    assert.equal(controller.display, '250.000');

    // Simulate user focusing and typing 1500000
    controller.onFocus();
    let selection = [0, 0];
    const fakeInput = {
        value: '1500000',
        selectionStart: 7,
        setSelectionRange: (start, end) => {
            selection = [start, end];
        },
    };
    controller.onInput({ target: fakeInput });

    assert.equal(controller.display, '1.500.000');
    assert.equal(fakeInput.value, '1.500.000');
    assert.deepEqual(selection, [9, 9]);
    assert.equal(wireState.baseBudget, 1500000);
    assert.equal(setCalls.at(-1).liveFlag, false);

    // Flush pending live debounce immediately on blur
    controller.onBlur();
    assert.equal(controller.isFocused, false);
    assert.equal(setCalls.at(-1).value, 1500000);
    assert.equal(setCalls.at(-1).liveFlag, true);

    // Simulate server updating wire state (e.g. AI audit populates baseBudget)
    wireState.baseBudget = 2750000;
    watchCallback(watchGetter());
    assert.equal(controller.display, '2.750.000');
    controller.destroy();
});
