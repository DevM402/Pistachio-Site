/**
 * main.js — رفتارهای تعاملی سبک (بدون تغییر ظاهر):
 * سبد خرید با fetch، کنترل تعداد، مرتب‌سازی فروشگاه، گالری محصول، نمایش گذرواژه
 * Light progressive enhancements: cart via fetch, qty steppers, shop sort, gallery, password eye.
 */
(function () {
    'use strict';

    // ---------- افزودن به سبد خرید / add to cart ----------
    document.addEventListener('click', function (ev) {
        var el = ev.target.closest('[data-add]');
        if (!el) return;
        ev.preventDefault();
        var id = el.getAttribute('data-add');
        var qtyInput = document.getElementById('qty-input');
        var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
        addToCart(id, qty, el);
    });

    function addToCart(id, qty, el) {
        var lang = document.documentElement.lang === 'en' ? 'cart-en.php' : 'cart.php';
        var body = new URLSearchParams();
        body.append('action', 'add');
        body.append('id', id);
        body.append('qty', String(qty));
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        fetch(lang, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
                'X-CSRF-Token': tokenMeta ? tokenMeta.content : ''
            },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (data && data.ok) {
                var counter = document.querySelector('.cart-count');
                if (counter && data.label) counter.textContent = data.label;
                if (el) el.classList.add('added-flash');
            }
        }).catch(function () {
            window.location = lang + '?action=add&id=' + encodeURIComponent(id) + '&qty=' + encodeURIComponent(qty);
        });
    }

    // ---------- دکمه سبد هدر → صفحه سبد / header cart button ----------
    var navCart = document.querySelector('.nav-cart');
    if (navCart) {
        navCart.addEventListener('click', function () {
            window.location = document.documentElement.lang === 'en' ? 'cart-en.php' : 'cart.php';
        });
    }

    // ---------- مرتب‌سازی فروشگاه / shop sort select ----------
    document.querySelectorAll('.shop-head select[name="sort"]').forEach(function (sel) {
        sel.addEventListener('change', function () {
            if (sel.form) sel.form.submit();
        });
    });

    // ---------- کنترل تعداد / qty steppers ----------
    document.querySelectorAll('.qty-input').forEach(function (box) {
        var input = box.querySelector('input[type="number"]');
        if (!input) return;
        box.querySelectorAll('button[data-step]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var step = parseInt(btn.getAttribute('data-step'), 10) || 1;
                var min = parseInt(input.min, 10); if (isNaN(min)) min = 1;
                var max = parseInt(input.max, 10); if (isNaN(max)) max = 99;
                var v = (parseInt(input.value, 10) || min) + step;
                input.value = Math.min(max, Math.max(min, v));
            });
        });
    });

    // ---------- گالری محصول / product gallery thumbs ----------
    document.querySelectorAll('.g-thumbs button[data-src]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var main = document.getElementById('g-main-img');
            if (main) main.src = 'images/' + btn.getAttribute('data-src');
            document.querySelectorAll('.g-thumbs button').forEach(function (b) { b.classList.remove('on'); });
            btn.classList.add('on');
        });
    });

    // ---------- نمایش گذرواژه / password visibility ----------
    document.querySelectorAll('.f-eye').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var wrap = btn.closest('.f-pass');
            var input = wrap ? wrap.querySelector('input[type="password"], input[type="text"]') : null;
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'hide password' : 'show password');
        });
    });

    // ---------- منوی همبرگری موبایل (باز از سمت راست) / mobile hamburger drawer ----------
    (function () {
        var burger = document.getElementById('navBurger');
        var drawer = document.getElementById('mobileDrawer');
        var overlay = document.getElementById('drawerOverlay');
        var closeBtn = document.getElementById('drawerClose');
        if (!burger || !drawer) return;

        function openDrawer() {
            drawer.classList.add('open');
            if (overlay) overlay.classList.add('open');
            document.body.classList.add('drawer-lock');
            burger.setAttribute('aria-expanded', 'true');
        }
        function closeDrawer() {
            drawer.classList.remove('open');
            if (overlay) overlay.classList.remove('open');
            document.body.classList.remove('drawer-lock');
            burger.setAttribute('aria-expanded', 'false');
        }

        burger.addEventListener('click', function () {
            if (drawer.classList.contains('open')) closeDrawer(); else openDrawer();
        });
        if (overlay) overlay.addEventListener('click', closeDrawer);
        if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
        drawer.querySelectorAll('a').forEach(function (a) {
            a.addEventListener('click', function () { closeDrawer(); });
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') closeDrawer();
        });

        // بستن خودکار هنگام بزرگ شدن صفحه / auto-close when resizing back to desktop
        var mq = window.matchMedia('(min-width: 901px)');
        var onMq = function (e) { if (e.matches) closeDrawer(); };
        if (mq.addEventListener) mq.addEventListener('change', onMq);
        else if (mq.addListener) mq.addListener(onMq);

        // بستن با کشیدن انگشت به راست / swipe-right to close
        var touchX = null;
        drawer.addEventListener('touchstart', function (ev) {
            touchX = ev.changedTouches[0].clientX;
        }, { passive: true });
        drawer.addEventListener('touchend', function (ev) {
            if (touchX === null) return;
            if (ev.changedTouches[0].clientX - touchX > 60) closeDrawer();
            touchX = null;
        }, { passive: true });
    })();

    // ---------- فرم‌های onsubmit=false قدیمی (اگر مانده) / legacy guard ----------
    document.querySelectorAll('form[onsubmit]').forEach(function (f) {
        f.removeAttribute('onsubmit');
    });
})();
