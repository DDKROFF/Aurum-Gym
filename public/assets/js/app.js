/* AURUM GYM — клиентская динамика. Без inline-скриптов (строгий CSP). */
(function () {
    'use strict';
    document.documentElement.classList.add('js');

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var appBase = (document.querySelector('meta[name="app-base-path"]') || {}).content || '/';

    // Мобильное меню
    var toggle = document.querySelector('[data-nav-toggle]');
    var nav = document.getElementById('site-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Закрытие уведомлений
    document.querySelectorAll('[data-dismiss]').forEach(function (b) {
        b.addEventListener('click', function () {
            var box = b.closest('[data-dismissible]');
            if (box) { box.remove(); }
        });
    });

    // CAPTCHA: обновление картинки
    document.querySelectorAll('[data-captcha-refresh]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var wrap = btn.closest('.captcha');
            var img = wrap && wrap.querySelector('[data-captcha-img]');
            if (img) { img.src = appBase + 'captcha?t=' + Date.now(); }
            var input = wrap && wrap.querySelector('input[name="captcha"]');
            if (input) { input.value = ''; input.focus(); }
        });
    });

    // Подтверждение действий
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); }
        });
    });

    // Автоотправка select (смена статуса / роли)
    document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
        var initial = s.value;
        s.addEventListener('change', function () {
            var msg = s.getAttribute('data-confirm-change');
            if (msg && !window.confirm(msg)) { s.value = initial; return; }
            s.form.submit();
        });
    });

    // Печать документа
    document.querySelectorAll('[data-print]').forEach(function (b) {
        b.addEventListener('click', function () { window.print(); });
    });

    // Ширина полос (CSP запрещает inline style, поэтому задаём через CSSOM)
    function applyBars() {
        document.querySelectorAll('[data-w]').forEach(function (el) {
            var w = parseInt(el.getAttribute('data-w'), 10);
            if (isNaN(w)) { return; }
            requestAnimationFrame(function () { el.style.width = Math.max(0, Math.min(100, w)) + '%'; });
        });
    }
    applyBars();

    // Анимация счётчиков и появление блоков при прокрутке
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function animateCount(el) {
        var target = parseInt(el.getAttribute('data-count'), 10);
        if (isNaN(target) || reduce) { return; }
        var start = null, dur = 1200;
        function step(ts) {
            if (start === null) { start = ts; }
            var p = Math.min(1, (ts - start) / dur);
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('ru-RU');
            if (p < 1) { requestAnimationFrame(step); }
        }
        requestAnimationFrame(step);
    }
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) { return; }
                if (en.target.hasAttribute('data-count')) { animateCount(en.target); }
                if (en.target.classList.contains('reveal')) { en.target.classList.add('in'); }
                io.unobserve(en.target);
            });
        }, { threshold: 0.2 });
        document.querySelectorAll('[data-count], .reveal').forEach(function (el) { io.observe(el); });
    } else {
        document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
    }

    // Подсчёт суммы при продаже абонемента
    var planSel = document.querySelector('[data-plan-select]');
    var discount = document.querySelector('[data-discount]');
    var total = document.querySelector('[data-total]');
    function recalc() {
        if (!planSel || !total) { return; }
        var opt = planSel.options[planSel.selectedIndex];
        var price = opt ? parseFloat(opt.getAttribute('data-price')) : NaN;
        var d = discount ? parseInt(discount.value, 10) || 0 : 0;
        d = Math.max(0, Math.min(50, d));
        if (isNaN(price)) { total.textContent = '—'; return; }
        total.textContent = Math.round(price * (100 - d) / 100).toLocaleString('ru-RU') + ' ₽';
    }
    if (planSel) {
        planSel.addEventListener('change', recalc);
        if (discount) { discount.addEventListener('input', recalc); }
        recalc();
    }

    // Живой поиск клиентов (тренер). Вывод строится через textContent — XSS невозможен.
    var search = document.querySelector('[data-client-search]');
    var results = document.querySelector('[data-search-results]');
    if (search && results) {
        var timer = null, seq = 0;
        var render = function (items) {
            results.textContent = '';
            if (!items.length) {
                var li = document.createElement('li');
                li.className = 'search-empty';
                li.textContent = 'Ничего не найдено';
                results.appendChild(li);
                return;
            }
            items.forEach(function (c) {
                var li = document.createElement('li');
                var a = document.createElement('a');
                a.href = appBase + 'trainer/clients/' + encodeURIComponent(c.id);
                var av;
                if (c.photo) {
                    av = document.createElement('img');
                    av.src = c.photo; av.alt = ''; av.width = 44; av.height = 44; av.className = 'avatar';
                } else {
                    av = document.createElement('span');
                    av.className = 'avatar avatar-ph';
                    av.textContent = (c.name || '?').trim().charAt(0).toUpperCase();
                }
                var box = document.createElement('div');
                var name = document.createElement('strong');
                name.textContent = c.name;
                var meta = document.createElement('span');
                meta.className = 'small muted';
                meta.textContent = [c.phone, c.email].filter(Boolean).join(' · ') + ' · активных абонементов: ' + c.active;
                box.appendChild(name); box.appendChild(meta);
                a.appendChild(av); a.appendChild(box);
                li.appendChild(a);
                results.appendChild(li);
            });
        };
        search.addEventListener('input', function () {
            clearTimeout(timer);
            var q = search.value.trim();
            if (q.length < 2) { results.textContent = ''; return; }
            timer = setTimeout(function () {
                var my = ++seq;
                fetch(appBase + 'trainer/clients?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf },
                    credentials: 'same-origin'
                }).then(function (r) { return r.json(); }).then(function (d) {
                    if (my === seq) { render(d.items || []); }
                }).catch(function () {});
            }, 250);
        });
    }
})();
