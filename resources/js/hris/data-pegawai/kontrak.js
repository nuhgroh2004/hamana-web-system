const initializedKontrakRoots = new WeakSet();

function initDataKontrakPegawai() {
    const root = document.getElementById('data-kontrak-pegawai');

    if (!root || initializedKontrakRoots.has(root)) {
        return;
    }

    initializedKontrakRoots.add(root);

    const list = root.querySelector('.kt-tabs');

    if (!list) {
        return;
    }

    const tabs = Array.prototype.slice.call(list.querySelectorAll('[data-ktab]'));
    const panels = Array.prototype.slice.call(root.querySelectorAll('[data-kpanel]'));

    function select(key, focus) {
        tabs.forEach(function (tab) {
            const on = tab.dataset.ktab === key;

            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.tabIndex = on ? 0 : -1;

            if (on && focus) {
                tab.focus();
            }
        });

        panels.forEach(function (panel) {
            panel.hidden = panel.dataset.kpanel !== key;
        });
    }

    list.addEventListener('click', function (e) {
        const tab = e.target.closest('[data-ktab]');

        if (tab) {
            select(tab.dataset.ktab, false);
        }
    });

    list.addEventListener('keydown', function (e) {
        const i = tabs.indexOf(document.activeElement);
        let next = null;

        if (i < 0) {
            return;
        }

        if (e.key === 'ArrowRight') {
            next = (i + 1) % tabs.length;
        } else if (e.key === 'ArrowLeft') {
            next = (i - 1 + tabs.length) % tabs.length;
        } else if (e.key === 'Home') {
            next = 0;
        } else if (e.key === 'End') {
            next = tabs.length - 1;
        }

        if (next === null) {
            return;
        }

        e.preventDefault();
        select(tabs[next].dataset.ktab, true);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDataKontrakPegawai);
} else {
    initDataKontrakPegawai();
}

document.addEventListener('livewire:navigated', initDataKontrakPegawai);
