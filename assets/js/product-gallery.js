(function () {
    function createLightbox() {
        var overlay = document.createElement('div');
        overlay.className = 'product-lightbox';
        overlay.setAttribute('hidden', '');
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'بزرگ‌نمایی تصویر محصول');
        overlay.innerHTML =
            '<div class="product-lightbox__backdrop" data-lightbox-close></div>' +
            '<button type="button" class="product-lightbox__close" data-lightbox-close aria-label="بستن">' +
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>' +
            '</button>' +
            '<button type="button" class="product-lightbox__nav product-lightbox__nav--prev" data-lightbox-prev aria-label="تصویر قبلی">' +
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>' +
            '</button>' +
            '<button type="button" class="product-lightbox__nav product-lightbox__nav--next" data-lightbox-next aria-label="تصویر بعدی">' +
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>' +
            '</button>' +
            '<div class="product-lightbox__stage">' +
            '<div class="product-lightbox__track" data-lightbox-track></div>' +
            '</div>' +
            '<p class="product-lightbox__counter" data-lightbox-counter></p>';

        document.body.appendChild(overlay);

        return overlay;
    }

    document.querySelectorAll('[data-product-gallery]').forEach(function (root) {
        var main = root.querySelector('[data-product-gallery-main]');
        var thumbs = Array.prototype.slice.call(root.querySelectorAll('[data-product-gallery-thumb]'));
        var openTrigger = root.querySelector('[data-product-gallery-open]');

        if (!main) {
            return;
        }

        var images = thumbs
            .map(function (thumb) {
                return thumb.getAttribute('data-gallery-src') || '';
            })
            .filter(function (src) {
                return src !== '';
            });

        if (images.length === 0 && main.getAttribute('src')) {
            images = [main.getAttribute('src')];
        }

        if (images.length === 0) {
            return;
        }

        var overlay = createLightbox();
        var track = overlay.querySelector('[data-lightbox-track]');
        var counter = overlay.querySelector('[data-lightbox-counter]');
        var prevBtn = overlay.querySelector('[data-lightbox-prev]');
        var nextBtn = overlay.querySelector('[data-lightbox-next]');
        var currentIndex = 0;
        var isOpen = false;
        var rtl = document.documentElement.getAttribute('dir') === 'rtl';
        var lastFocus = null;

        track.innerHTML = images
            .map(function (src, index) {
                return (
                    '<figure class="product-lightbox__slide" data-lightbox-slide="' +
                    index +
                    '">' +
                    '<img src="' +
                    src.replace(/"/g, '&quot;') +
                    '" alt="">' +
                    '</figure>'
                );
            })
            .join('');

        function setActiveThumb(index) {
            var src = images[index] || '';

            if (src) {
                main.setAttribute('src', src);
            }

            thumbs.forEach(function (item, thumbIndex) {
                var active = thumbIndex === index;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });
        }

        function updateChrome() {
            var many = images.length > 1;
            overlay.classList.toggle('is-single', !many);
            prevBtn.hidden = !many;
            nextBtn.hidden = !many;
            counter.hidden = !many;
            counter.textContent = many ? currentIndex + 1 + ' / ' + images.length : '';
            prevBtn.disabled = currentIndex <= 0;
            nextBtn.disabled = currentIndex >= images.length - 1;
        }

        function goTo(index, instant) {
            if (index < 0 || index >= images.length) {
                return;
            }

            currentIndex = index;
            var slide = track.querySelector('[data-lightbox-slide="' + index + '"]');

            if (slide) {
                track.scrollTo({
                    left: slide.offsetLeft - track.offsetLeft,
                    behavior: instant ? 'auto' : 'smooth'
                });
            }

            setActiveThumb(index);
            updateChrome();
        }

        function openAt(index) {
            lastFocus = document.activeElement;
            isOpen = true;
            overlay.removeAttribute('hidden');
            overlay.classList.add('is-open');
            document.body.classList.add('product-lightbox-open');
            goTo(index, true);
            overlay.querySelector('[data-lightbox-close]').focus();
        }

        function close() {
            if (!isOpen) {
                return;
            }

            isOpen = false;
            overlay.setAttribute('hidden', '');
            overlay.classList.remove('is-open');
            document.body.classList.remove('product-lightbox-open');

            if (lastFocus && typeof lastFocus.focus === 'function') {
                lastFocus.focus();
            }
        }

        function nearestIndex() {
            var slides = Array.prototype.slice.call(track.querySelectorAll('[data-lightbox-slide]'));
            var center = track.scrollLeft + track.clientWidth / 2;
            var best = 0;
            var bestDistance = Infinity;

            slides.forEach(function (slide, index) {
                var slideCenter = slide.offsetLeft + slide.offsetWidth / 2;
                var distance = Math.abs(slideCenter - center);

                if (distance < bestDistance) {
                    bestDistance = distance;
                    best = index;
                }
            });

            return best;
        }

        if (openTrigger) {
            openTrigger.addEventListener('click', function () {
                var src = main.getAttribute('src') || '';
                var index = images.indexOf(src);
                openAt(index < 0 ? 0 : index);
            });
        }

        thumbs.forEach(function (thumb, index) {
            thumb.addEventListener('click', function () {
                setActiveThumb(index);
                openAt(index);
            });
        });

        overlay.addEventListener('click', function (event) {
            if (event.target.closest('[data-lightbox-close]')) {
                close();
            }
        });

        prevBtn.addEventListener('click', function () {
            goTo(currentIndex - 1);
        });

        nextBtn.addEventListener('click', function () {
            goTo(currentIndex + 1);
        });

        track.addEventListener(
            'scroll',
            function () {
                if (!isOpen) {
                    return;
                }

                var index = nearestIndex();

                if (index !== currentIndex) {
                    currentIndex = index;
                    setActiveThumb(index);
                    updateChrome();
                }
            },
            { passive: true }
        );

        document.addEventListener('keydown', function (event) {
            if (!isOpen) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                close();
                return;
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault();
                goTo(rtl ? currentIndex - 1 : currentIndex + 1);
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                goTo(rtl ? currentIndex + 1 : currentIndex - 1);
            }
        });
    });
})();