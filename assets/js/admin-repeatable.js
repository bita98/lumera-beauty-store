(function () {
    function syncSocialRow(row) {
        const network = row.querySelector('[data-social-network]');
        const custom = row.querySelector('[data-social-custom]');

        if (!network || !custom) {
            return;
        }

        const isOther = network.value === 'other';
        custom.hidden = !isOther;

        if (!isOther) {
            const input = custom.querySelector('input');
            if (input) {
                input.value = '';
            }
        }
    }

    document.querySelectorAll('[data-repeat]').forEach(function (box) {
        const list = box.querySelector('[data-repeat-list]');
        const template = box.querySelector('template');
        const addButton = box.querySelector('[data-repeat-add]');

        if (!list || !template || !addButton) {
            return;
        }

        addButton.addEventListener('click', function () {
            const fragment = template.content.cloneNode(true);
            const row = fragment.querySelector('[data-repeat-item]');
            list.appendChild(fragment);

            if (row) {
                syncSocialRow(row);
            }
        });

        list.addEventListener('click', function (event) {
            const button = event.target.closest('[data-repeat-remove]');

            if (!button) {
                return;
            }

            const row = button.closest('[data-repeat-item]');

            if (row) {
                row.remove();
            }
        });

        list.addEventListener('change', function (event) {
            const select = event.target.closest('[data-social-network]');

            if (!select) {
                return;
            }

            const row = select.closest('[data-social-row]');

            if (row) {
                syncSocialRow(row);
            }
        });

        list.querySelectorAll('[data-social-row]').forEach(syncSocialRow);
    });
})();
