/**
 * chat.js — رفتار ویجت دستیار هوشمند (بدون هیچ کتابخانه خارجی)
 * Smart assistant widget behavior: open/close, send via fetch, safe rendering.
 * امنیت: همه متن‌ها با textContent رندر می‌شوند (ضد XSS)؛ هیچ innerHTML برای ورودی کاربر استفاده نمی‌شود.
 */
(function () {
    'use strict';

    var root = document.querySelector('.pschat-root');
    if (!root) return;

    var fab = root.querySelector('.pschat-fab');
    var panel = root.querySelector('.pschat-panel');
    var body = root.querySelector('.pschat-body');
    var form = root.querySelector('.pschat-form');
    var input = root.querySelector('.pschat-input');
    var sendBtn = root.querySelector('.pschat-send');
    var closeBtn = root.querySelector('.pschat-x');
    var lang = document.documentElement.lang === 'en' ? 'en' : 'fa';
    var pending = false;

    // ---------- باز و بسته کردن / open & close ----------
    function openPanel() {
        panel.hidden = false;
        root.classList.add('open');
        fab.setAttribute('aria-expanded', 'true');
        if (window.innerWidth < 480) {
            document.body.classList.add('pschat-lock');
        }
        setTimeout(function () { if (input) input.focus(); }, 120);
        scrollBottom();
    }

    function closePanel() {
        panel.hidden = true;
        root.classList.remove('open');
        fab.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('pschat-lock');
    }

    fab.addEventListener('click', function () {
        if (panel.hidden) { openPanel(); } else { closePanel(); }
    });
    closeBtn.addEventListener('click', closePanel);
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && !panel.hidden) closePanel();
    });

    // ---------- پیام‌ها / messages ----------
    function scrollBottom() {
        body.scrollTop = body.scrollHeight;
    }

    function addMsg(text, who) {
        var div = document.createElement('div');
        div.className = 'pschat-msg ' + (who === 'user' ? 'pschat-msg--user' : 'pschat-msg--bot');
        div.textContent = text; // textContent = ضد XSS
        body.appendChild(div);
        scrollBottom();
        return div;
    }

    function addTyping() {
        var wrap = document.createElement('div');
        wrap.className = 'pschat-msg pschat-msg--bot pschat-typing';
        wrap.setAttribute('aria-label', 'typing');
        for (var i = 0; i < 3; i++) {
            var dot = document.createElement('i');
            wrap.appendChild(dot);
        }
        body.appendChild(wrap);
        scrollBottom();
        return wrap;
    }

    // ---------- ارسال / send ----------
    function send(text) {
        var msg = (text || '').trim();
        if (!msg || pending) return;
        pending = true;
        if (sendBtn) sendBtn.classList.add('busy');
        addMsg(msg, 'user');
        input.value = '';
        var t = addTyping();

        var controller = new AbortController();
        var timer = setTimeout(function () { controller.abort(); }, 20000);

        fetch('api/chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ message: msg, lang: lang }),
            credentials: 'same-origin',
            signal: controller.signal
        }).then(function (r) {
            return r.json();
        }).then(function (data) {
            clearTimeout(timer);
            t.remove();
            if (data && data.ok && data.reply) {
                addMsg(String(data.reply), 'bot');
            } else if (data && data.error === 'rate_limited') {
                addMsg(lang === 'en' ? 'Too many messages — please wait a few minutes.' : 'تعداد پیام‌های شما زیاد است؛ لطفاً چند دقیقه بعد دوباره تلاش کنید.', 'bot');
            } else {
                addMsg(lang === 'en' ? 'Sorry, something went wrong.' : 'متأسفانه مشکلی پیش آمد؛ لطفاً دوباره تلاش کنید.', 'bot');
            }
        }).catch(function () {
            clearTimeout(timer);
            t.remove();
            addMsg(lang === 'en'
                ? 'Connection failed — please check your internet or try again.'
                : 'ارتباط با سرور برقرار نشد؛ اتصال اینترنت را بررسی کنید یا دوباره تلاش کنید.', 'bot');
        }).finally(function () {
            pending = false;
            if (sendBtn) sendBtn.classList.remove('busy');
            if (input) input.focus();
        });
    }

    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        send(input.value);
    });

    // ---------- دکمه‌های پیشنهادی / quick chips ----------
    root.querySelectorAll('.pschat-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            send(chip.textContent);
            var chips = chip.parentNode;
            chips.parentNode.removeChild(chips);
        });
    });
})();
