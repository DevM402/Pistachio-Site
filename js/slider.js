/**
 * slider.js — اسلایدر محصولات صفحه اصلی (بدون کتابخانه خارجی)
 * Homepage product sliders: arrows, dots, keyboard, native touch swipe (scroll-snap).
 * RTL / LTR aware — جهت‌آگاه. Loaded only by index.php / index-en.php.
 */
(function () {
    'use strict';

    function init(root) {
        if (root.getAttribute('data-pslider-init') === '1') return;
        root.setAttribute('data-pslider-init', '1');

        var track = root.querySelector('.pslider-track');
        if (!track || !track.children.length) return;

        var btnPrev = root.querySelector('.pslider-prev');
        var btnNext = root.querySelector('.pslider-next');
        var dotsBox = root.querySelector('.pslider-dots');
        var dotLabel = root.getAttribute('data-dot-label') || 'slide {i} of {n}';
        var cards = Array.prototype.slice.call(track.children);
        var step = 1;
        var pages = 1;
        var ticking = false;

        // در RTL اسکرول به سمت جلو، scrollLeft منفی می‌شود (مرورگرهای مدرن)
        function dirSign() {
            return getComputedStyle(track).direction === 'rtl' ? -1 : 1;
        }

        function maxScroll() {
            return Math.max(0, track.scrollWidth - track.clientWidth);
        }

        function currentIdx() {
            if (step <= 0) return 0;
            return Math.min(pages - 1, Math.max(0, Math.round(Math.abs(track.scrollLeft) / step)));
        }

        function goTo(i) {
            var target = Math.min(Math.max(i, 0), pages - 1) * step;
            target = Math.min(target, maxScroll());
            track.scrollTo({ left: dirSign() < 0 ? -target : target, behavior: 'smooth' });
        }

        function goNext() {
            var i = currentIdx();
            goTo(i + 1 >= pages ? 0 : i + 1);
        }

        function goPrev() {
            var i = currentIdx();
            goTo(i - 1 < 0 ? pages - 1 : i - 1);
        }

        function buildDots() {
            if (!dotsBox) return;
            dotsBox.innerHTML = '';
            for (var i = 0; i < pages; i++) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'pslider-dot';
                b.setAttribute('aria-label', dotLabel.replace('{i}', String(i + 1)).replace('{n}', String(pages)));
                (function (target) {
                    b.addEventListener('click', function () { goTo(target); });
                })(i);
                dotsBox.appendChild(b);
            }
        }

        function paintDots() {
            if (!dotsBox || !dotsBox.children.length) return;
            var idx = currentIdx();
            for (var i = 0; i < dotsBox.children.length; i++) {
                dotsBox.children[i].classList.toggle('on', i === idx);
            }
        }

        // اندازه‌گیری مجدد: عرض کارت‌ها، تعداد صفحات، وضعیت static
        function metrics() {
            if (cards.length > 1) {
                step = Math.abs(cards[1].offsetLeft - cards[0].offsetLeft);
            } else {
                step = cards[0] ? cards[0].offsetWidth : track.clientWidth;
            }
            if (!step || step < 1) step = 1;
            pages = Math.max(1, Math.ceil(maxScroll() / step) + 1);
            root.classList.toggle('pslider--static', maxScroll() <= 4);
            buildDots();
            paintDots();
        }

        // اسکرول → به‌روزرسانی نقطه‌ها با rAF (بدون فشار به مرورگر)
        track.addEventListener('scroll', function () {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(function () {
                paintDots();
                ticking = false;
            });
        }, { passive: true });

        if (btnNext) btnNext.addEventListener('click', goNext);
        if (btnPrev) btnPrev.addEventListener('click', goPrev);

        // کیبورد — چپ/راست بسته به جهت صفحه
        track.addEventListener('keydown', function (ev) {
            var rtl = dirSign() < 0;
            if (ev.key === 'ArrowLeft') {
                (rtl ? goNext : goPrev)();
                ev.preventDefault();
            } else if (ev.key === 'ArrowRight') {
                (rtl ? goPrev : goNext)();
                ev.preventDefault();
            }
        });

        // تغییر اندازه پنجره / بازشدن کامل صفحه (فونت‌ها و تصاویر)
        var rTimer;
        window.addEventListener('resize', function () {
            window.clearTimeout(rTimer);
            rTimer = window.setTimeout(function () {
                metrics();
            }, 160);
        });
        window.addEventListener('load', metrics);
        if (document.fonts && document.fonts.ready && document.fonts.ready.then) {
            document.fonts.ready.then(metrics).catch(function () { /* noop */ });
        }

        metrics();
    }

    function boot() {
        var sliders = document.querySelectorAll('[data-pslider]');
        for (var i = 0; i < sliders.length; i++) init(sliders[i]);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
