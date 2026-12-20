(() => {
    const $ = id => document.getElementById(id);
    const form = $('form'),
        map = $('map'),
        tip = $('tip');
    const seats = [...map.querySelectorAll('.seat')];
    const byId = {};
    seats.forEach(s => (byId[s.dataset.id] = s));
    const loggedIn = form.dataset.auth === '1';
    const summary = document.querySelector('.summary');
    const OPEN = 0,
        CLOSE = 24;
    const pad = n => String(n).padStart(2, '0');
    const BAL = +form.dataset.balance || 0,
        clock = m => `${pad(Math.floor(m / 60) % 24)}:${pad(m % 60)}`;
    const ymd = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    const rub = n => n.toLocaleString('ru-RU') + '\u00A0₽';
    const off = s => s.classList.contains('busy') || s.classList.contains('repair');
    const groupOf = s => (s.dataset.room ? seats.filter(x => x.dataset.room === s.dataset.room) : [s]);
    const plural = (n, f) => {
        const a = n % 100,
            d = a % 10;
        return a > 10 && a < 20 ? f[2] : d === 1 ? f[0] : d >= 2 && d <= 4 ? f[1] : f[2];
    };
    const el = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text != null) n.textContent = text;
        return n;
    };

    let saved = {};
    try {
        saved = JSON.parse(sessionStorage.getItem('pick') || '{}') || {};
    } catch (e) {}
    const picked = new Set((saved.ids || []).map(String));

    (function init() {
        const now = new Date(),
            d = new Date(now);
        let h = now.getHours() + 1;
        if (h < OPEN) h = OPEN;
        if (h > CLOSE - 1) {
            d.setDate(d.getDate() + 1);
            h = OPEN;
        }
        $('date').min = ymd(now);
        $('date').max = ymd(new Date(now.getTime() + 13 * 864e5));
        $('date').value = saved.date && saved.date >= ymd(now) ? saved.date : ymd(d);
        $('time').value = saved.time || `${h}:00`;
        if (saved.hours) $('hours').value = saved.hours;
        if (saved.comment) $('comment').value = saved.comment;
    })();

    function limits() {
        const now = new Date(),
            t = $('time'),
            hrs = $('hours');
        const isToday = $('date').value === ymd(now),
            nowMin = now.getHours() * 60 + now.getMinutes();
        [...t.options].forEach(
            o => (o.disabled = isToday && parseInt(o.value, 10) * 60 < nowMin - (form.dataset.admin === '1' ? 59 : 0))
        );
        if (!t.value || t.selectedOptions[0]?.disabled) {
            const ok = [...t.options].find(o => !o.disabled);
            if (ok) t.value = ok.value;
            else {
                const d = new Date($('date').value + 'T00:00');
                d.setDate(d.getDate() + 1);
                $('date').value = ymd(d);
                return limits();
            }
        }
        const h = parseInt(t.value, 10);
        [...hrs.options].forEach(o => (o.disabled = false));
        if (!hrs.value || hrs.selectedOptions[0]?.disabled)
            hrs.value = [...hrs.options].filter(o => !o.disabled).pop()?.value || '1';
        document.querySelectorAll('[data-day]').forEach(b => {
            const d = new Date();
            d.setDate(d.getDate() + +b.dataset.day);
            b.classList.toggle('on', ymd(d) === $('date').value);
        });
    }

    function setMsg(text, kind, retry) {
        const m = $('msg');
        m.className = 'msg' + (kind ? ' ' + kind : '');
        m.textContent = text || '';
        if (retry) {
            const b = el('button', 'sm', 'Повторить');
            b.type = 'button';
            b.onclick = () => load();
            m.append(b);
        }
    }

    function draw() {
        const hours = +$('hours').value || 1,
            h = parseInt($('time').value, 10);
        let dropped = 0;
        seats.forEach(s => {
            if (picked.has(s.dataset.id) && off(s)) {
                picked.delete(s.dataset.id);
                dropped++;
            }
        });
        seats.forEach(s => {
            const on = picked.has(s.dataset.id),
                r = s.classList.contains('repair'),
                b = s.classList.contains('busy');
            s.classList.toggle('on', on);
            s.setAttribute('aria-checked', on);
            s.setAttribute('aria-disabled', r || b);
            s.setAttribute(
                'aria-label',
                `Место ${s.dataset.num}, ${s.dataset.zone}, ${s.dataset.price} ₽ в час, ` +
                    (r ? 'на ремонте' : b ? 'занято' : on ? 'выбрано' : 'свободно')
            );
        });

        const rows = [],
            seen = new Set();
        [...picked]
            .map(id => byId[id])
            .filter(Boolean)
            .sort((a, b) => a.dataset.num - b.dataset.num)
            .forEach(s => {
                if (seen.has(s.dataset.id)) return;
                const g = groupOf(s);
                g.forEach(x => seen.add(x.dataset.id));
                rows.push(
                    s.dataset.room
                        ? {
                              ids: g.map(x => x.dataset.id),
                              name: s.dataset.zone,
                              sub: `Комната целиком · ${g.length} мест`,
                              price: g.reduce((a, x) => a + +x.dataset.price, 0),
                              c: s.dataset.color
                          }
                        : {
                              ids: [s.dataset.id],
                              name: `Место №${s.dataset.num}`,
                              sub: s.dataset.zone,
                              price: +s.dataset.price,
                              c: s.dataset.color
                          }
                );
            });
        const sum = rows.reduce((a, r) => a + r.price, 0) * hours;

        const ul = $('sel');
        ul.replaceChildren();
        rows.forEach(r => {
            const li = el('li'),
                nm = el('span', 'nm', r.name),
                x = el('button', 'x', '×');
            li.style.setProperty('--c', r.c);
            nm.append(el('small', '', r.sub));
            x.type = 'button';
            x.setAttribute('aria-label', 'Убрать: ' + r.name);
            x.onclick = () => {
                r.ids.forEach(id => picked.delete(id));
                draw();
            };
            li.append(el('i'), nm, el('span', 'pr', rub(r.price * hours)), x);
            ul.append(li);
        });
        ul.hidden = !rows.length;
        $('empty').hidden = rows.length > 0;
        $('clear').hidden = !rows.length;
        $('total').textContent = rub(sum);
        $('ids').value = [...picked].join(',');

        const d = new Date($('date').value + 'T00:00');
        $('when').textContent =
            isNaN(d) || isNaN(h)
                ? 'Выберите дату и время'
                : `${d.toLocaleDateString('ru-RU', { weekday: 'long', day: 'numeric', month: 'long' })}, ${pad(h)}:00–${clock(h * 60 + hours * 60 + BAL)}${BAL ? ` (+${BAL} мин бонус)` : ''}`;
        const go = $('go'),
            n = picked.size;
        go.disabled = !rows.length;
        go.replaceChildren(
            el(
                'span',
                'go-long',
                !rows.length ? 'Выберите места' : loggedIn ? `Забронировать · ${rub(sum)}` : 'Войти и забронировать'
            ),
            el('span', 'go-short', !rows.length || loggedIn ? 'Далее' : 'Войти')
        );
        $('peek-t').textContent = n
            ? `${n} ${plural(n, ['место', 'места', 'мест'])} · ${rub(sum)}`
            : 'Выберите места на схеме';
        $('peek').disabled = !n;
        if (!n) {
            summary.classList.remove('open');
            $('peek').setAttribute('aria-expanded', 'false');
        }
        if (dropped) setMsg('Часть выбранных мест уже занята на это время — мы убрали их из выбора.', 'warn');
        try {
            sessionStorage.setItem(
                'pick',
                JSON.stringify({
                    ids: [...picked],
                    date: $('date').value,
                    time: $('time').value,
                    hours: $('hours').value,
                    comment: $('comment').value
                })
            );
        } catch (e) {}
    }

    let last = 0;
    async function load(silent) {
        limits();
        const n = ++last,
            date = $('date').value;
        if (!date) {
            setMsg('Выберите дату.', 'err');
            draw();
            return;
        }
        if (!silent) map.classList.add('loading');
        const query = new URLSearchParams({ date, time: $('time').value, hours: $('hours').value });
        try {
            const r = await fetch(window.BASE + '/api/seats?' + query, { headers: { Accept: 'application/json' } });
            const data = await r.json();
            if (n !== last) return;
            if (data.error) {
                setMsg(data.error, 'err');
                draw();
                return;
            }
            const busy = new Set((data.busy || []).map(String));
            seats.forEach(s => s.classList.toggle('busy', busy.has(s.dataset.id)));
            new Set(seats.filter(s => s.dataset.room).map(s => s.dataset.room)).forEach(rm => {
                const g = seats.filter(s => s.dataset.room === rm);
                if (g.some(off))
                    g.forEach(s => {
                        if (!s.classList.contains('repair')) s.classList.add('busy');
                    });
            });
            seats.forEach(s => (s.dataset.day = (data.day?.[s.dataset.id] || []).join(', ')));
            if (!silent) setMsg('');
            draw();
        } catch (e) {
            if (n === last && !silent)
                setMsg('Не удалось загрузить занятость мест. Проверьте соединение.', 'err', true);
        } finally {
            if (n === last) map.classList.remove('loading');
        }
    }

    let touch = false,
        tipTimer;
    document.addEventListener(
        'pointerdown',
        e => {
            touch = e.pointerType !== 'mouse';
        },
        true
    );
    function hideTip() {
        clearTimeout(tipTimer);
        tip.classList.remove('show');
    }
    function showTip(s) {
        clearTimeout(tipTimer);
        const g = groupOf(s),
            whole = !!s.dataset.room;
        const st = s.classList.contains('repair')
            ? ['repair', 'На ремонте — бронь недоступна']
            : s.classList.contains('busy')
              ? ['busy', 'Занято на выбранное время']
              : s.classList.contains('on')
                ? ['on', 'Выбрано']
                : ['free', 'Свободно'];
        const total = g.reduce((a, x) => a + +x.dataset.price, 0);
        tip.replaceChildren();
        tip.style.setProperty('--c', s.dataset.color);
        const t1 = el('div', 't1');
        t1.append(
            el('i'),
            document.createTextNode(whole ? s.dataset.zone : `Место №${s.dataset.num} · ${s.dataset.zone}`)
        );
        const t3 = el('div', 't3');
        t3.append(
            el('span', '', whole ? `Вся комната, ${g.length} мест` : 'Цена'),
            el('span', '', rub(whole ? total : +s.dataset.price) + '/час')
        );
        tip.append(t1, el('div', 't2', s.dataset.specs), t3, el('div', 't4 ' + st[0], st[1]));
        if (s.dataset.day) tip.append(el('div', 't2', 'Брони за этот день: ' + s.dataset.day));
        tip.classList.add('show');
        const r = s.getBoundingClientRect(),
            w = tip.offsetWidth,
            h = tip.offsetHeight;
        tip.style.left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), innerWidth - w - 8) + 'px';
        tip.style.top = (r.top - h - 10 < 8 ? r.bottom + 10 : r.top - h - 10) + 'px';
        if (touch) tipTimer = setTimeout(hideTip, 2200);
    }

    function toggle(s) {
        if (!off(s)) {
            const remove = picked.has(s.dataset.id);
            groupOf(s).forEach(x => (remove ? picked.delete(x.dataset.id) : picked.add(x.dataset.id)));
            setMsg('');
            draw();
        }
        showTip(s);
    }

    seats.forEach(s => {
        s.addEventListener('click', () => toggle(s));
        s.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggle(s);
            }
        });
        s.addEventListener('pointerenter', e => {
            if (e.pointerType !== 'mouse') return;
            showTip(s);
            if (s.dataset.room && !off(s)) groupOf(s).forEach(x => x.classList.add('hint'));
        });
        s.addEventListener('pointerleave', () => {
            hideTip();
            seats.forEach(x => x.classList.remove('hint'));
        });
        s.addEventListener('focus', () => showTip(s));
        s.addEventListener('blur', hideTip);
    });
    addEventListener('scroll', hideTip, true);

    $('comment').addEventListener('input', () => draw());
    ['date', 'time', 'hours'].forEach(id =>
        $(id).addEventListener('change', () => {
            draw();
            load();
        })
    );
    document.querySelectorAll('[data-day]').forEach(b =>
        b.addEventListener('click', () => {
            const d = new Date();
            d.setDate(d.getDate() + +b.dataset.day);
            $('date').value = ymd(d);
            draw();
            load();
        })
    );
    $('peek').addEventListener('click', () =>
        $('peek').setAttribute('aria-expanded', summary.classList.toggle('open'))
    );
    $('clear').addEventListener('click', () => {
        picked.clear();
        setMsg('');
        draw();
    });
    form.addEventListener('submit', e => {
        if (!picked.size) {
            e.preventDefault();
            setMsg('Выберите хотя бы одно место на схеме.', 'err');
        }
    });

    limits();
    draw();
    load();
    setInterval(() => {
        if (!document.hidden) load(true);
    }, 60000);
})();
