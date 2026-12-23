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

    // Payment method: show transaction field for bKash/Nagad
    var trxWrap = document.getElementById('trxWrap');
    if (trxWrap) {
        document.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                trxWrap.style.display = radio.value === 'cod' ? 'none' : 'block';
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
});
