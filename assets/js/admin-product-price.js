(function () {
    var persianDigits = /[\u06F0-\u06F9\u0660-\u0669]/g;

    function toAsciiDigits(value) {
        return String(value).replace(persianDigits, function (ch) {
            var code = ch.charCodeAt(0);

            if (code >= 0x06f0 && code <= 0x06f9) {
                return String(code - 0x06f0);
            }

            if (code >= 0x0660 && code <= 0x0669) {
                return String(code - 0x0660);
            }

            return ch;
        });
    }

    function digitsOnly(value) {
        return toAsciiDigits(value).replace(/[^\d]/g, '');
    }

    function formatWithCommas(value) {
        var digits = digitsOnly(value);

        if (digits === '') {
            return '';
        }

        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    document.querySelectorAll('[data-admin-product-price]').forEach(function (input) {
        if (input.value) {
            input.value = formatWithCommas(input.value);
        }

        input.addEventListener('input', function () {
            var selectionEnd = input.selectionEnd;
            var before = input.value.length;
            input.value = formatWithCommas(input.value);
            var after = input.value.length;
            var diff = after - before;

            if (selectionEnd !== null) {
                input.setSelectionRange(selectionEnd + diff, selectionEnd + diff);
            }
        });

        input.addEventListener('paste', function (event) {
            event.preventDefault();
            var clipboard =
                (event.clipboardData || window.clipboardData).getData('text') || '';
            input.value = formatWithCommas(clipboard);
        });

        var form = input.closest('form');

        if (form) {
            form.addEventListener('submit', function () {
                var plain = digitsOnly(input.value);
                input.value = plain;
            });
        }
    });
})();