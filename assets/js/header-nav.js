(function () {
    const nav = document.querySelector('[data-header-nav]');

    if (!nav) {
        return;
    }

    const openButton = nav.querySelector('[data-header-nav-open]');

    if (openButton) {
        openButton.addEventListener('click', function () {
            const isOpen = nav.classList.toggle('is-open');
            openButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    nav.querySelectorAll('[data-header-nav-sub]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            const item = button.closest('.header-nav__item');
            const expanded = item.classList.toggle('is-open');
            button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    });
})();
