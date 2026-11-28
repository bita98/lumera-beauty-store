(function () {
    var rails = Array.prototype.slice.call(document.querySelectorAll('[data-product-rail]'));

    if (!rails.length) {
        return;
    }

    function scrollStep(track) {
        var item = track.querySelector('.product-rail__item');
        var itemWidth = item ? item.getBoundingClientRect().width : 0;
        var styles = window.getComputedStyle(track);
        var gap = parseFloat(styles.columnGap || styles.gap || '17') || 17;
        var viewport = track.clientWidth;

        if (viewport > 0) {
            return Math.floor(viewport * 0.92);
        }

        if (itemWidth > 0) {
            return Math.max(itemWidth + gap, Math.floor((itemWidth + gap) * 4));
        }

        return 280;
    }

    function maxScroll(track) {
        return Math.max(0, track.scrollWidth - track.clientWidth);
    }

    function currentScroll(track) {
        return Math.abs(track.scrollLeft);
    }

    function updateButtons(root, track) {
        var prev = root.querySelector('[data-product-rail-prev]');
        var next = root.querySelector('[data-product-rail-next]');
        var overflow = maxScroll(track) > 8;

        root.classList.toggle('is-scrollable', overflow);

        if (!prev || !next) {
            return;
        }

        var pos = currentScroll(track);
        var max = maxScroll(track);

        prev.disabled = !overflow || pos <= 8;
        next.disabled = !overflow || pos >= max - 8;
    }

    rails.forEach(function (root) {
        var track = root.querySelector('[data-product-rail-track]');
        var prev = root.querySelector('[data-product-rail-prev]');
        var next = root.querySelector('[data-product-rail-next]');

        if (!track) {
            return;
        }

        function go(direction) {
            var rtl = window.getComputedStyle(track).direction === 'rtl';
            var amount = scrollStep(track);
            var sign = rtl ? -1 : 1;

            track.scrollBy({
                left: direction * sign * amount,
                behavior: 'smooth'
            });
        }

        if (prev) {
            prev.addEventListener('click', function () {
                go(-1);
            });
        }

        if (next) {
            next.addEventListener('click', function () {
                go(1);
            });
        }

        track.addEventListener(
            'scroll',
            function () {
                updateButtons(root, track);
            },
            { passive: true }
        );

        window.addEventListener('resize', function () {
            updateButtons(root, track);
        });

        if (typeof ResizeObserver !== 'undefined') {
            var resizeObserver = new ResizeObserver(function () {
                updateButtons(root, track);
            });
            resizeObserver.observe(track);
        }

        updateButtons(root, track);

        window.setTimeout(function () {
            updateButtons(root, track);
        }, 400);
    });
})();