// Select dengan kotak pencarian untuk opsi master yang banyak.
const controls = new WeakMap();

export function initSearchableSelect(select) {
    if (!select) {
        return null;
    }

    if (controls.has(select)) {
        return controls.get(select);
    }

    const wrap = select.closest('[data-ss]');

    if (!wrap) {
        return null;
    }

    const btn = wrap.querySelector('.cb-btn'),
        val = wrap.querySelector('.cb-val'),
        menu = wrap.querySelector('.cb-menu'),
        search = wrap.querySelector('.cb-s'),
        list = wrap.querySelector('.cb-list'),
        label = wrap.closest('.f')?.querySelector('label'),
        emptyText = wrap.dataset.emptyText || 'Tidak ada pilihan yang cocok.';

    if (!btn || !val || !menu || !search || !list) {
        return null;
    }

    if (label) {
        label.htmlFor = btn.id;
    }

    let isOpen = false;

    function selectedOption() {
        const option = select.options[select.selectedIndex];

        return option && option.value !== '' ? option : null;
    }

    function render(term) {
        const q = (term || '').trim().toLowerCase(),
            current = select.value,
            options = Array.from(select.options).filter(function (option) {
                return option.value !== '' && (!q || option.textContent.toLowerCase().includes(q));
            });

        list.innerHTML = '';

        if (!options.length) {
            const empty = document.createElement('p');

            empty.className = 'cb-e';
            empty.textContent = emptyText;
            list.appendChild(empty);
            return;
        }

        options.forEach(function (option) {
            const item = document.createElement('button');

            item.type = 'button';
            item.className = 'cb-opt' + (option.value === current ? ' sel' : '');
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', option.value === current ? 'true' : 'false');
            item.textContent = option.textContent;
            item.addEventListener('click', function () {
                select.value = option.value;
                select.classList.remove('bad');
                select.dispatchEvent(new Event('change', { bubbles: true }));
                sync();
                closeMenu();
                btn.focus();
            });
            list.appendChild(item);
        });
    }

    function sync() {
        const selected = selectedOption();

        val.textContent = selected
            ? selected.textContent
            : (select.options[0] ? select.options[0].textContent : '');
        val.classList.toggle('cb-ph', !selected);
        btn.disabled = select.disabled;
        btn.classList.toggle('bad', select.classList.contains('bad'));
    }

    function closeMenu() {
        isOpen = false;
        menu.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
    }

    function openMenu() {
        if (select.disabled) {
            return;
        }

        isOpen = true;
        menu.hidden = false;
        btn.setAttribute('aria-expanded', 'true');
        search.value = '';
        render('');
        search.focus();
    }

    btn.addEventListener('click', function () {
        if (isOpen) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    btn.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            openMenu();
        }
    });

    search.addEventListener('input', function () {
        render(search.value);
    });

    search.addEventListener('keydown', function (e) {
        const first = list.querySelector('.cb-opt');

        if (e.key === 'Enter') {
            e.preventDefault();
            if (first) {
                first.click();
            }
        } else if (e.key === 'ArrowDown' && first) {
            e.preventDefault();
            first.focus();
        }
    });

    list.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') {
            return;
        }

        const options = Array.from(list.querySelectorAll('.cb-opt'));

        if (!options.length) {
            return;
        }

        e.preventDefault();
        const index = options.indexOf(document.activeElement);
        const next = e.key === 'ArrowDown'
            ? Math.min(options.length - 1, index + 1)
            : (index <= 0 ? options.length - 1 : index - 1);

        options[next].focus();
    });

    document.addEventListener('click', function (e) {
        if (isOpen && !wrap.contains(e.target)) {
            closeMenu();
        }
    });

    wrap.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen) {
            e.stopPropagation();
            closeMenu();
            btn.focus();
        }
    });

    select.addEventListener('change', sync);

    const control = {
        sync: sync,
        focus: function () {
            btn.focus();
        },
    };

    controls.set(select, control);
    sync();

    return control;
}
