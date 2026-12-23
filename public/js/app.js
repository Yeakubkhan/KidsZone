document.addEventListener('DOMContentLoaded', function () {
    // Mobile menu
    var burger = document.getElementById('hamburger');
    var mobileNav = document.getElementById('mobileNav');
    if (burger && mobileNav) {
        burger.addEventListener('click', function () {
            mobileNav.classList.toggle('open');
        });
    }

    // Categories dropdown (desktop): click/touch/keyboard toggle + hover support
    document.querySelectorAll('[data-nav-dropdown]').forEach(function (dropdown) {
        var toggle = dropdown.querySelector('[data-nav-dropdown-toggle]');
        if (!toggle) return;
        var hoverCapable = window.matchMedia('(hover: hover)').matches;
        function setOpen(open) {
            dropdown.classList.toggle('open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            setOpen(!dropdown.classList.contains('open'));
        });
        if (hoverCapable) {
            dropdown.addEventListener('mouseenter', function () { toggle.setAttribute('aria-expanded', 'true'); });
            dropdown.addEventListener('mouseleave', function () {
                if (!dropdown.classList.contains('open')) toggle.setAttribute('aria-expanded', 'false');
            });
        }
        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && dropdown.classList.contains('open')) {
                setOpen(false);
                toggle.focus();
            }
        });
    });

    // Categories submenu (mobile nav): collapsible, closed by default
    document.querySelectorAll('[data-mobile-submenu-toggle]').forEach(function (toggle) {
        var submenu = toggle.parentElement.querySelector('[data-mobile-submenu]');
        if (!submenu) return;
        toggle.addEventListener('click', function () {
            var open = submenu.classList.toggle('open');
            toggle.classList.toggle('open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    // Hero slider
    var slides = document.querySelectorAll('.hero-slide');
    var dotsWrap = document.getElementById('heroDots');
    if (slides.length > 1 && dotsWrap) {
        var current = 0, timer = null;
        slides.forEach(function (_, i) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
            if (i === 0) dot.classList.add('active');
            dot.addEventListener('click', function () { go(i); restart(); });
            dotsWrap.appendChild(dot);
        });
        var dots = dotsWrap.querySelectorAll('button');
        function go(index) {
            slides[current].classList.remove('active');
            dots[current].classList.remove('active');
            current = (index + slides.length) % slides.length;
            slides[current].classList.add('active');
            dots[current].classList.add('active');
        }
        function restart() {
            clearInterval(timer);
            timer = setInterval(function () { go(current + 1); }, 5500);
        }
        var prev = document.getElementById('heroPrev');
        var next = document.getElementById('heroNext');
        if (prev) prev.addEventListener('click', function () { go(current - 1); restart(); });
        if (next) next.addEventListener('click', function () { go(current + 1); restart(); });
        restart();
    }

    // Quantity steppers
    document.querySelectorAll('[data-qty-minus],[data-qty-plus]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentElement.querySelector('input[type="number"]');
            if (!input) return;
            var val = parseInt(input.value || '1', 10);
            val += btn.hasAttribute('data-qty-plus') ? 1 : -1;
            var max = parseInt(input.getAttribute('max') || '99', 10);
            input.value = Math.max(1, Math.min(max, val));
        });
    });

    // Confirm dialogs
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    // Checkout delivery charge preview
    var areaSelect = document.getElementById('area_type');
    if (areaSelect) {
        var subtotal = parseFloat(areaSelect.dataset.subtotal || '0');
        var discount = parseFloat(areaSelect.dataset.discount || '0');
        var deliveryEl = document.getElementById('deliveryCharge');
        var totalEl = document.getElementById('grandTotal');
        function fmt(n) { return '৳' + n.toLocaleString('en-US', {minimumFractionDigits: 0}); }
        function update() {
            var delivery = (subtotal - discount >= 2000) ? 0 : (areaSelect.value === 'outside_dhaka' ? 120 : 60);
            if (deliveryEl) deliveryEl.textContent = delivery === 0 ? 'FREE' : fmt(delivery);
            if (totalEl) totalEl.textContent = fmt(subtotal - discount + delivery);
        }
        areaSelect.addEventListener('change', update);
        update();
    }

    // Payment method: show transaction field for manual bKash/Nagad only
    var trxWrap = document.getElementById('trxWrap');
    if (trxWrap) {
        document.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                trxWrap.style.display = (radio.value === 'bkash' || radio.value === 'nagad') ? 'block' : 'none';
            });
        });
    }

    // Image preview in admin forms
    var fileInput = document.getElementById('image_file');
    var preview = document.getElementById('imagePreview');
    if (fileInput && preview) {
        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files[0]) {
                preview.src = URL.createObjectURL(fileInput.files[0]);
                preview.style.display = 'block';
            }
        });
    }

    // Character counters (admin SEO fields)
    document.querySelectorAll('[data-char-counter]').forEach(function (field) {
        var counter = document.querySelector('[data-char-count-for="' + field.id + '"]');
        if (!counter) return;
        function updateCount() { counter.textContent = field.value.length + ' characters'; }
        field.addEventListener('input', updateCount);
        updateCount();
    });

    // Product gallery: slider + hover zoom + lightbox
    document.querySelectorAll('[data-gallery]').forEach(function (gallery) {
        var stage = gallery.querySelector('[data-gallery-stage]');
        var slides = Array.prototype.slice.call(gallery.querySelectorAll('[data-gallery-slide]'));
        if (!stage || !slides.length) return;
        var wrap = gallery.closest('.product-gallery-wrap') || gallery.parentElement;
        var thumbs = Array.prototype.slice.call(wrap.querySelectorAll('[data-gallery-thumb]'));
        var counter = gallery.querySelector('[data-gallery-counter]');
        var current = 0;

        var lightbox = document.querySelector('[data-lightbox]');
        var lbImg = lightbox ? lightbox.querySelector('[data-lightbox-img]') : null;
        var lbCounter = lightbox ? lightbox.querySelector('[data-lightbox-counter]') : null;
        var lbZoom = 1;

        function show(index) {
            current = (index + slides.length) % slides.length;
            slides.forEach(function (slide, i) { slide.classList.toggle('active', i === current); });
            thumbs.forEach(function (thumb, i) { thumb.classList.toggle('active', i === current); });
            if (counter) counter.textContent = (current + 1) + ' / ' + slides.length;
            if (lbImg) lbImg.src = slides[current].src;
            if (lbCounter) lbCounter.textContent = (current + 1) + ' / ' + slides.length;
        }

        var prev = gallery.querySelector('[data-gallery-prev]');
        var next = gallery.querySelector('[data-gallery-next]');
        if (prev) prev.addEventListener('click', function () { show(current - 1); });
        if (next) next.addEventListener('click', function () { show(current + 1); });
        thumbs.forEach(function (thumb, i) {
            thumb.addEventListener('click', function () { show(i); });
        });
        stage.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') show(current - 1);
            if (e.key === 'ArrowRight') show(current + 1);
        });

        // Hover magnifier (desktop, hover-capable devices)
        if (window.matchMedia('(hover: hover)').matches) {
            stage.addEventListener('mousemove', function (e) {
                var rect = stage.getBoundingClientRect();
                var x = ((e.clientX - rect.left) / rect.width) * 100;
                var y = ((e.clientY - rect.top) / rect.height) * 100;
                slides[current].style.transformOrigin = x + '% ' + y + '%';
                stage.classList.add('zooming');
            });
            stage.addEventListener('mouseleave', function () { stage.classList.remove('zooming'); });
        }

        // Touch swipe on stage
        var touchX = null;
        stage.addEventListener('touchstart', function (e) { touchX = e.changedTouches[0].clientX; }, { passive: true });
        stage.addEventListener('touchend', function (e) {
            if (touchX === null) return;
            var dx = e.changedTouches[0].clientX - touchX;
            if (Math.abs(dx) > 45) show(current + (dx < 0 ? 1 : -1));
            touchX = null;
        }, { passive: true });

        // Lightbox
        function setLbZoom(zoom) {
            lbZoom = Math.max(1, Math.min(3, zoom));
            if (lbImg) {
                lbImg.style.transform = 'scale(' + lbZoom + ')';
                lbImg.classList.toggle('zoomed', lbZoom > 1);
            }
        }
        function openLightbox() {
            if (!lightbox) return;
            show(current);
            setLbZoom(1);
            lightbox.hidden = false;
            document.body.style.overflow = 'hidden';
        }
        function closeLightbox() {
            if (!lightbox) return;
            lightbox.hidden = true;
            document.body.style.overflow = '';
            setLbZoom(1);
        }
        stage.addEventListener('click', openLightbox);

        if (lightbox) {
            lightbox.querySelector('[data-lightbox-close]').addEventListener('click', closeLightbox);
            lightbox.addEventListener('click', function (e) {
                if (e.target === lightbox || e.target.hasAttribute('data-lightbox-stage')) closeLightbox();
            });
            var lbPrev = lightbox.querySelector('[data-lightbox-prev]');
            var lbNext = lightbox.querySelector('[data-lightbox-next]');
            if (lbPrev) lbPrev.addEventListener('click', function () { show(current - 1); setLbZoom(1); });
            if (lbNext) lbNext.addEventListener('click', function () { show(current + 1); setLbZoom(1); });
            lightbox.querySelector('[data-lightbox-zoom-in]').addEventListener('click', function () { setLbZoom(lbZoom + 0.5); });
            lightbox.querySelector('[data-lightbox-zoom-out]').addEventListener('click', function () { setLbZoom(lbZoom - 0.5); });
            lightbox.querySelector('[data-lightbox-zoom-reset]').addEventListener('click', function () { setLbZoom(1); });
            if (lbImg) lbImg.addEventListener('click', function () { setLbZoom(lbZoom > 1 ? 1 : 2); });
            document.addEventListener('keydown', function (e) {
                if (lightbox.hidden) return;
                if (e.key === 'Escape') closeLightbox();
                if (e.key === 'ArrowLeft') { show(current - 1); setLbZoom(1); }
                if (e.key === 'ArrowRight') { show(current + 1); setLbZoom(1); }
            });
            var lbTouchX = null;
            lightbox.addEventListener('touchstart', function (e) { lbTouchX = e.changedTouches[0].clientX; }, { passive: true });
            lightbox.addEventListener('touchend', function (e) {
                if (lbTouchX === null || lbZoom > 1) return;
                var dx = e.changedTouches[0].clientX - lbTouchX;
                if (Math.abs(dx) > 45) show(current + (dx < 0 ? 1 : -1));
                lbTouchX = null;
            }, { passive: true });
        }
    });
});
