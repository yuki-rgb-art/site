(() => {
    const burger = document.querySelector('.burger'),
        nav = document.getElementById('nav');
    if (burger && nav) {
        const set = open => {
            nav.classList.toggle('open', open);
            burger.setAttribute('aria-expanded', open);
            burger.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
        };
        burger.addEventListener('click', () => set(!nav.classList.contains('open')));
        nav.addEventListener('click', e => {
            if (e.target.closest('a')) set(false);
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') set(false);
        });
    }
    document.addEventListener('submit', e => {
        const ask = e.submitter?.dataset.confirm || e.target.dataset?.confirm;
        if (ask && !confirm(ask)) e.preventDefault();
    });
    document.querySelectorAll('.flash-x').forEach(b => b.addEventListener('click', () => b.closest('.flash').remove()));

    document.querySelectorAll('select[name="game"]').forEach(select => {
        const preview = select.closest('.game-select-field')?.querySelector('[data-game-logo-preview]');
        if (!preview) return;
        const update = () => {
            const option = select.selectedOptions[0];
            if (option?.dataset.logo) preview.src = option.dataset.logo;
            preview.alt = `Логотип ${option?.textContent.trim() || 'выбранной игры'}`;
        };
        select.addEventListener('change', update);
        update();
    });

    const gallery = document.querySelector('[data-gallery]');
    const viewer = document.querySelector('.photo-dialog');
    if (gallery && viewer) {
        const photos = [...gallery.querySelectorAll('.photo-trigger img')];
        const image = viewer.querySelector('.photo-dialog-img');
        const counter = viewer.querySelector('.photo-count');
        let current = 0;

        const showPhoto = index => {
            if (!photos.length) return;
            current = (index + photos.length) % photos.length;
            image.src = photos[current].currentSrc || photos[current].src;
            image.alt = photos[current].alt;
            counter.textContent = `${current + 1} из ${photos.length}`;
        };

        gallery.addEventListener('click', event => {
            const trigger = event.target.closest('.photo-trigger');
            if (!trigger) return;
            showPhoto(Number(trigger.dataset.photoIndex || 0));
            viewer.showModal();
        });
        viewer.querySelector('.photo-close').addEventListener('click', () => viewer.close());
        viewer.querySelector('.photo-prev').addEventListener('click', () => showPhoto(current - 1));
        viewer.querySelector('.photo-next').addEventListener('click', () => showPhoto(current + 1));
        viewer.addEventListener('click', event => {
            if (event.target === viewer) viewer.close();
        });
        viewer.addEventListener('keydown', event => {
            if (event.key === 'ArrowLeft') showPhoto(current - 1);
            if (event.key === 'ArrowRight') showPhoto(current + 1);
        });
    }

    const pf = document.querySelector('[data-tabs]');
    if (pf) {
        const tabs = [...pf.querySelectorAll('[role=tab]')],
            panes = [...pf.querySelectorAll('[data-pane]')];
        const show = (name, remember) => {
            if (!tabs.some(t => t.dataset.tab === name)) name = tabs[0].dataset.tab;
            tabs.forEach(t => {
                const on = t.dataset.tab === name;
                t.setAttribute('aria-selected', on);
                t.tabIndex = on ? 0 : -1;
            });
            panes.forEach(p => p.classList.toggle('is-active', p.dataset.pane === name));
            if (remember) history.replaceState(null, '', '#' + name);
        };
        pf.classList.add('is-tabbed');
        tabs.forEach((t, i) => {
            t.addEventListener('click', () => show(t.dataset.tab, true));
            t.addEventListener('keydown', e => {
                const step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
                if (!step) return;
                const next = tabs[(i + step + tabs.length) % tabs.length];
                next.focus();
                show(next.dataset.tab, true);
            });
        });
        window.addEventListener('hashchange', () => show(location.hash.slice(1)));
        show(location.hash.slice(1));
    }
})();

(() => {
    const input = document.querySelector('[data-avatar-input]');
    const preview = document.querySelector('[data-avatar-preview]');
    const feedback = document.querySelector('[data-avatar-feedback]');
    if (!input || !preview) return;
    let currentUrl = null;
    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            input.value = '';
            if (feedback) feedback.textContent = 'Выберите изображение JPG, PNG или WebP.';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            input.value = '';
            if (feedback) feedback.textContent = 'Файл слишком большой. Максимальный размер — 2 МБ.';
            return;
        }
        if (currentUrl) URL.revokeObjectURL(currentUrl);
        currentUrl = URL.createObjectURL(file);
        const image = document.createElement('img');
        image.src = currentUrl;
        image.alt = 'Предпросмотр новой фотографии';
        preview.replaceChildren(image);
        if (feedback) feedback.textContent = 'Предпросмотр готов. Нажмите «Загрузить фотографию», чтобы сохранить.';
    });
    window.addEventListener(
        'pagehide',
        () => {
            if (currentUrl) URL.revokeObjectURL(currentUrl);
        },
        { once: true }
    );
})();
