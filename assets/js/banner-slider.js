(function () {
    const root = document.querySelector('[data-banner-slider]');

    if (!root) {
        return;
    }

    const viewport = root.querySelector('.site-banner-slider__viewport');
    const track = root.querySelector('[data-banner-track]');
    const slides = Array.from(root.querySelectorAll('[data-banner-slide]'));
    const controls = root.querySelector('[data-banner-controls]');
    const prevButton = root.querySelector('[data-banner-prev]');
    const nextButton = root.querySelector('[data-banner-next]');
    const dots = Array.from(root.querySelectorAll('[data-banner-dot]'));
    const total = slides.length;

    if (!viewport || !track || total < 2) {
        return;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const intervalMs = 5000;
    let current = 0;
    let timerId = 0;
    let hovering = false;
    let pointerStartX = null;
    let slideWidth = 0;

    slides.forEach(function (slide) {
        slide.removeAttribute('hidden');
    });

    if (controls) {
        controls.hidden = false;
    }

    root.classList.add('is-ready');

    function measure() {
        slideWidth = viewport.clientWidth;
        slides.forEach(function (slide) {
            slide.style.width = slideWidth + 'px';
            slide.style.minWidth = slideWidth + 'px';
            slide.style.maxWidth = slideWidth + 'px';
            slide.style.flex = '0 0 ' + slideWidth + 'px';
        });
    }

    function paint() {
        track.style.transform = 'translate3d(' + (-current * slideWidth) + 'px, 0, 0)';
    }

    function goTo(index, restartTimer) {
        current = ((index % total) + total) % total;
        paint();

        slides.forEach(function (slide, slideIndex) {
            const isActive = slideIndex === current;
            slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            if ('inert' in slide) {
                slide.inert = !isActive;
            }
        });

        dots.forEach(function (dot, dotIndex) {
            const isActive = dotIndex === current;
            dot.classList.toggle('is-active', isActive);
            if (isActive) {
                dot.setAttribute('aria-current', 'true');
            } else {
                dot.removeAttribute('aria-current');
            }
        });

        if (restartTimer) {
            startAutoplay();
        }
    }

    function next() {
        goTo(current + 1, true);
    }

    function prev() {
        goTo(current - 1, true);
    }

    function stopAutoplay() {
        if (timerId) {
            window.clearInterval(timerId);
            timerId = 0;
        }
    }

    function startAutoplay() {
        stopAutoplay();

        if (reducedMotion || hovering || document.hidden) {
            return;
        }

        timerId = window.setInterval(function () {
            goTo(current + 1, false);
        }, intervalMs);
    }

    if (prevButton) {
        prevButton.addEventListener('click', function () {
            prev();
        });
    }

    if (nextButton) {
        nextButton.addEventListener('click', function () {
            next();
        });
    }

    dots.forEach(function (dot) {
        dot.addEventListener('click', function () {
            const index = Number(dot.getAttribute('data-index'));
            if (!Number.isNaN(index)) {
                goTo(index, true);
            }
        });
    });

    root.addEventListener('mouseenter', function () {
        hovering = true;
        stopAutoplay();
    });

    root.addEventListener('mouseleave', function () {
        hovering = false;
        startAutoplay();
    });

    root.addEventListener('focusin', function () {
        stopAutoplay();
    });

    root.addEventListener('focusout', function (event) {
        if (!root.contains(event.relatedTarget)) {
            startAutoplay();
        }
    });

    root.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            next();
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            prev();
        }
    });

    root.addEventListener('pointerdown', function (event) {
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        if (event.target.closest('button, a')) {
            pointerStartX = null;
            return;
        }

        pointerStartX = event.clientX;
    });

    root.addEventListener('pointerup', function (event) {
        if (pointerStartX === null) {
            return;
        }

        const delta = event.clientX - pointerStartX;
        pointerStartX = null;

        if (Math.abs(delta) < 40) {
            return;
        }

        if (delta < 0) {
            next();
        } else {
            prev();
        }
    });

    root.addEventListener('pointercancel', function () {
        pointerStartX = null;
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stopAutoplay();
        } else {
            startAutoplay();
        }
    });

    window.addEventListener('resize', function () {
        measure();
        paint();
    });

    measure();
    goTo(0, false);
    startAutoplay();
})();
