/**
 * SONEX Indonesian Rupiah (IDR) Auto-Formatting Input Helpers
 *
 * Formats integer money inputs dynamically with dot thousand separators
 * (e.g. 250000 -> "250.000", 1200000 -> "1.200.000") while keeping clean
 * integer values synchronized with Livewire ($wire) and standard HTML forms.
 */

export function extractIdrDigits(value, max = null) {
    if (value === null || value === undefined) {
        return '';
    }

    let digits = String(value).replace(/\D+/g, '');
    if (digits === '') {
        return '';
    }

    digits = digits.replace(/^0+(?=\d)/, '');

    if (max !== null && max !== undefined && max !== '') {
        const numericMax = Number(max);
        if (Number.isFinite(numericMax) && numericMax >= 0 && Number(digits) > numericMax) {
            digits = String(Math.floor(numericMax));
        }
    }

    return digits;
}

export function formatIdrDigits(value, max = null) {
    const digits = extractIdrDigits(value, max);
    if (digits === '') {
        return '';
    }

    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

export function parseIdrValue(value, { allowEmpty = false, max = null } = {}) {
    const digits = extractIdrDigits(value, max);
    if (digits === '') {
        return allowEmpty ? '' : 0;
    }

    return Number(digits);
}

export function computeFormattedCursor(rawValue, rawCursor, formattedValue) {
    const safeRaw = typeof rawValue === 'string' ? rawValue : String(rawValue ?? '');
    const safeFormatted = typeof formattedValue === 'string' ? formattedValue : String(formattedValue ?? '');
    const cursorPos = Math.max(0, Math.min(Number(rawCursor ?? safeRaw.length), safeRaw.length));

    let digitsBeforeCursor = 0;
    for (let i = 0; i < cursorPos; i++) {
        if (/\d/.test(safeRaw[i])) {
            digitsBeforeCursor++;
        }
    }

    if (digitsBeforeCursor === 0) {
        return 0;
    }

    let seenDigits = 0;
    for (let i = 0; i < safeFormatted.length; i++) {
        if (/\d/.test(safeFormatted[i])) {
            seenDigits++;
            if (seenDigits === digitsBeforeCursor) {
                return i + 1;
            }
        }
    }

    return safeFormatted.length;
}

export function createCurrencyInputController({
    model,
    live = false,
    debounce = 250,
    allowEmpty = false,
    max = null,
} = {}) {
    const formatWireValue = (val) => {
        if (val === null || val === undefined || val === '') {
            return allowEmpty ? '' : '0';
        }
        const formatted = formatIdrDigits(val, max);
        if (formatted === '') {
            return allowEmpty ? '' : '0';
        }
        return formatted;
    };

    return {
        display: '',
        isFocused: false,
        _timer: null,

        init() {
            const initial = this.$wire && typeof this.$wire.get === 'function'
                ? this.$wire.get(model)
                : '';
            this.display = formatWireValue(initial);

            if (typeof this.$watch === 'function' && this.$wire && typeof this.$wire.get === 'function') {
                this.$watch(
                    () => this.$wire.get(model),
                    (nextValue) => {
                        const nextParsed = parseIdrValue(
                            nextValue === null || nextValue === undefined ? '' : String(nextValue),
                            { allowEmpty, max }
                        );
                        const currentParsed = parseIdrValue(this.display, { allowEmpty, max });

                        if (this.isFocused && (nextParsed === currentParsed || this._timer !== null)) {
                            return;
                        }

                        this.display = formatWireValue(nextValue);
                    }
                );
            }
        },

        onInput(event) {
            const el = event?.target;
            if (!el) {
                return;
            }

            const raw = String(el.value ?? '');
            const cursor = typeof el.selectionStart === 'number' ? el.selectionStart : raw.length;
            const formatted = formatIdrDigits(raw, max);
            const nextCursor = computeFormattedCursor(raw, cursor, formatted);

            this.display = formatted;
            if (el.value !== formatted) {
                el.value = formatted;
            }
            if (typeof el.setSelectionRange === 'function') {
                try {
                    el.setSelectionRange(nextCursor, nextCursor);
                } catch (_) {
                    // Ignore selection errors on detached or unsupported inputs
                }
            }

            const parsed = parseIdrValue(formatted, { allowEmpty, max });

            if (this.$wire && typeof this.$wire.set === 'function') {
                this.$wire.set(model, parsed, false);

                if (live) {
                    if (this._timer !== null) {
                        clearTimeout(this._timer);
                    }
                    this._timer = setTimeout(() => {
                        this._timer = null;
                        this.$wire.set(model, parseIdrValue(this.display, { allowEmpty, max }), true);
                    }, Math.max(0, Number(debounce ?? 250)));
                }
            }
        },

        onFocus() {
            this.isFocused = true;
        },

        onBlur() {
            this.isFocused = false;

            if (!allowEmpty && this.display === '') {
                this.display = '0';
                if (this.$el && 'value' in this.$el) {
                    this.$el.value = '0';
                }
            }

            if (this._timer !== null) {
                clearTimeout(this._timer);
                this._timer = null;
                if (this.$wire && typeof this.$wire.set === 'function') {
                    this.$wire.set(model, parseIdrValue(this.display, { allowEmpty, max }), true);
                }
            }
        },

        destroy() {
            if (this._timer !== null) {
                clearTimeout(this._timer);
                this._timer = null;
            }
        },
    };
}

let delegatedAttached = false;

export function attachDelegatedIdrFormatter(doc = typeof document !== 'undefined' ? document : null) {
    if (!doc || typeof doc.addEventListener !== 'function') {
        return;
    }

    if (typeof document !== 'undefined' && doc === document) {
        if (delegatedAttached) {
            return;
        }
        delegatedAttached = true;
    }

    const resolveMax = (el) => {
        const rawMax = el?.dataset?.idrMax;
        if (rawMax === undefined || rawMax === '') {
            return null;
        }
        const parsed = Number(rawMax);
        return Number.isFinite(parsed) ? parsed : null;
    };

    doc.addEventListener('input', (event) => {
        const el = event?.target;
        if (!el || typeof el.matches !== 'function' || !el.matches('[data-idr-input]')) {
            return;
        }

        const raw = String(el.value ?? '');
        const cursor = typeof el.selectionStart === 'number' ? el.selectionStart : raw.length;
        const max = resolveMax(el);
        const formatted = formatIdrDigits(raw, max);
        const nextCursor = computeFormattedCursor(raw, cursor, formatted);

        if (el.value !== formatted) {
            el.value = formatted;
        }
        if (typeof el.setSelectionRange === 'function') {
            try {
                el.setSelectionRange(nextCursor, nextCursor);
            } catch (_) {
                // Ignore selection errors
            }
        }
    });

    doc.addEventListener(
        'blur',
        (event) => {
            const el = event?.target;
            if (!el || typeof el.matches !== 'function' || !el.matches('[data-idr-input]')) {
                return;
            }

            const allowEmpty = typeof el.hasAttribute === 'function' && el.hasAttribute('data-idr-allow-empty');
            const max = resolveMax(el);
            const digits = extractIdrDigits(el.value, max);

            if (!allowEmpty && digits === '') {
                el.value = '0';
                return;
            }

            const formatted = formatIdrDigits(digits, max);
            if (el.value !== formatted) {
                el.value = formatted;
            }
        },
        true
    );
}

if (typeof window !== 'undefined') {
    window.sonexCurrencyInput = createCurrencyInputController;
}
