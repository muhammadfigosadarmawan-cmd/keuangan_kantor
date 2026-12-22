(() => {
    const formatDigits = (digits) => digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    const syncAmount = (input) => {
        const cursor = input.selectionStart === null ? input.value.length : input.selectionStart;
        const digitsBeforeCursor = input.value.slice(0, cursor).replace(/\D/g, '').length;
        const digits = input.value.replace(/\D/g, '');
        const formatted = formatDigits(digits);
        const rawInput = document.getElementById(input.dataset.numberFormatInput);
        let nextCursor = 0;
        let digitsSeen = 0;

        while (nextCursor < formatted.length && digitsSeen < digitsBeforeCursor) {
            if (/\d/.test(formatted.charAt(nextCursor))) {
                digitsSeen++;
            }
            nextCursor++;
        }

        input.value = formatted;
        rawInput.value = digits;
        input.setSelectionRange(nextCursor, nextCursor);
    };

    document.querySelectorAll('[data-number-format-input]').forEach((input) => {
        input.addEventListener('input', () => syncAmount(input));
        syncAmount(input);
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('[data-number-format-input]').forEach(syncAmount);
        });
    });
})();
