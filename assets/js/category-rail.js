(function () {
    var rails = Array.prototype.slice.call(document.querySelectorAll('[data-category-rail]'));

    if (!rails.length) {
        return;
    }

    function scrollStep(track) {
        var item = track.querySelector('.category-rail__card');
        var itemWidth = item ? item.getBoundingClientRect().width : 0;
        var styles = window.getComputedStyle(track);
        var gap = parseFloat(styles.columnGap || styles.gap || '14') || 14;
        var viewport = track.clientWidth;
        var step = viewport > 0 ? viewport : itemWidth * 4 + gap * 3;

        if (itemWidth > 0) {
            return Math.max(itemWidth + gap, Math.floor(step * 0.92));
        }

        return Math.max(120, Math.floor(step * 0.92));
    }

    function maxScroll(track) {
        return Math.max(0, track.scrollWidth - track.clientWidth);
    }

    function currentScroll(track) {
        return Math.abs(track.scrollLeft);
    }

    function updateButtons(root, track) {
        var prev = root.querySelector('[data-category-rail-prev]');
        var next = root.querySelector('[data-category-rail-next]');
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
        var track = root.querySelector('[data-category-rail-track]');
        var prev = root.querySelector('[data-category-rail-prev]');
        var next = root.querySelector('[data-category-rail-next]');

        if (!track) {
            return;
        }

        function go(direction) {
            var rtl = window.getComputedStyle(track).direction === 'rtl';
            var amount = scrollStep(track);
            var sign = rtl ? -1 : 1;

            track.scrollBy({
                left: direction * sign * amount,
                behavior: 'smooth',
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
    });
})();