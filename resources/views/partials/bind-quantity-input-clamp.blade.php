<script>
(function () {
    function proposedNumericValue(input, data) {
        const start = input.selectionStart == null ? input.value.length : input.selectionStart;
        const end = input.selectionEnd == null ? input.value.length : input.selectionEnd;
        return input.value.slice(0, start) + (data || '') + input.value.slice(end);
    }

    function formatClampedValue(value, integerOnly) {
        if (integerOnly) {
            return String(Math.round(value));
        }
        const rounded = Math.round(value * 100) / 100;
        return Number.isInteger(rounded) ? String(rounded) : rounded.toFixed(2).replace(/\.?0+$/, '');
    }

    function clampNumericValue(input, max, integerOnly) {
        const min = Math.max(0, parseFloat(input.min) || 0);
        const raw = (input.value || '').trim();
        if (raw === '' || raw === '-') {
            return null;
        }

        let value = parseFloat(raw);
        if (isNaN(value)) {
            input.value = '';
            return null;
        }

        if (integerOnly) {
            value = Math.floor(value);
        }

        if (value > max) {
            value = max;
        }
        if (value < min) {
            value = min;
        }

        const next = formatClampedValue(value, integerOnly);
        if (input.value !== next) {
            input.value = next;
        }

        return value;
    }

    window.bindQuantityInputClamp = function (input, getMaxFn, options) {
        if (!input) {
            return;
        }

        options = options || {};
        const step = parseFloat(input.step || '1');
        const integerOnly = options.integerOnly != null ? options.integerOnly : step >= 1;

        function resolveMax() {
            const max = typeof getMaxFn === 'function' ? getMaxFn() : getMaxFn;
            const parsed = parseFloat(max);
            return isNaN(parsed) ? 0 : parsed;
        }

        function applyClamp() {
            const max = resolveMax();
            const value = clampNumericValue(input, max, integerOnly);
            if (typeof options.onClamp === 'function') {
                options.onClamp(value, max);
            }
        }

        input.addEventListener('beforeinput', function (e) {
            if (e.inputType === 'insertFromPaste') {
                return;
            }
            if (e.inputType !== 'insertText' && e.inputType !== 'insertReplacementText' && e.inputType !== 'insertFromDrop') {
                return;
            }

            const max = resolveMax();
            const proposed = proposedNumericValue(input, e.data || '');
            if (proposed === '' || proposed === '-') {
                return;
            }

            const num = parseFloat(proposed);
            if (!isNaN(num) && num > max) {
                e.preventDefault();
                input.value = formatClampedValue(max, integerOnly);
                applyClamp();
            }
        });

        input.addEventListener('input', applyClamp);
        input.addEventListener('change', applyClamp);

        input.addEventListener('paste', function (e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text');
            input.value = text.replace(/[^\d.-]/g, '');
            applyClamp();
        });

        input.addEventListener('wheel', function (e) {
            if (document.activeElement === input) {
                e.preventDefault();
            }
        }, { passive: false });

        applyClamp();
    };
})();
</script>
