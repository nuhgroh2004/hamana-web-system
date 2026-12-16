// Lonceng notifikasi navbar: badge jumlah belum dibaca, daftar saat dibuka,
// lalu tandai dibaca. Badge awal dirender server; polling hanya menyegarkan.
(function () {
    'use strict';

    var POLL_MS = 60000;

    function $(id) {
        return document.getElementById(id);
    }

    function headers() {
        var meta = document.querySelector('meta[name="csrf-token"]');

        return {
            Accept: 'application/json',
            'X-CSRF-TOKEN': meta ? meta.getAttribute('content') : '',
        };
    }

    function setBadge(jumlah) {
        var badge = $('notif-badge');
        if (!badge) return;

        badge.textContent = jumlah > 99 ? '99+' : String(jumlah);
        badge.hidden = !jumlah;
    }

    function setOpen(open) {
        var panel = $('notif-panel');
        var bell = $('bell');
        if (!panel || !bell) return;

        panel.hidden = !open;
        bell.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function isOpen() {
        var panel = $('notif-panel');

        return panel ? !panel.hidden : false;
    }

    function ambilNotifikasi() {
        return fetch('/api/notifikasi', {
            headers: headers(),
            credentials: 'same-origin',
            cache: 'no-store',
        }).then(function (res) {
            if (!res.ok) throw new Error('gagal');
            return res.json();
        });
    }

    function muatDaftar() {
        var list = $('notif-list');
        var empty = $('notif-empty');
        if (!list) return Promise.resolve();

        list.innerHTML = '<li class="nn">Memuat...</li>';
        if (empty) empty.hidden = true;

        return ambilNotifikasi()
            .then(function (data) {
                setBadge(data.jumlah || 0);
                list.innerHTML = '';

                if (!data.daftar || data.daftar.length === 0) {
                    if (empty) empty.hidden = false;
                    return;
                }

                data.daftar.forEach(function (item) {
                    var li = document.createElement('li');
                    li.className = 'ni' + (item.dibaca ? '' : ' baru');

                    var a = document.createElement('a');
                    a.href = item.url || '#';

                    var pesan = document.createElement('span');
                    pesan.className = 'np-p';
                    pesan.textContent = item.pesan;

                    var waktu = document.createElement('span');
                    waktu.className = 'np-w';
                    waktu.textContent = item.waktu;

                    a.append(pesan, waktu);
                    li.append(a);
                    list.append(li);
                });
            })
            .catch(function () {
                list.innerHTML = '<li class="nn">Notifikasi gagal dimuat.</li>';
            });
    }

    function tandaiDibaca() {
        return fetch('/api/notifikasi/read', {
            method: 'POST',
            headers: headers(),
            credentials: 'same-origin',
        })
            .then(function () {
                setBadge(0);
            })
            .catch(function () {
                /* badge dibiarkan, polling berikutnya menyusul */
            });
    }

    function poll() {
        ambilNotifikasi()
            .then(function (data) {
                setBadge(data.jumlah || 0);
            })
            .catch(function () {});
    }

    document.addEventListener('click', function (event) {
        var bell = event.target.closest('#bell');

        if (bell) {
            if (isOpen()) {
                setOpen(false);
            } else {
                setOpen(true);
                muatDaftar().then(tandaiDibaca);
            }

            return;
        }

        if (isOpen() && !event.target.closest('#notif-panel')) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen()) {
            setOpen(false);

            var bell = $('bell');
            if (bell) bell.focus();
        }
    });

    document.addEventListener('livewire:navigated', function () {
        setOpen(false);
        poll();
    });

    if ($('notif-badge')) {
        setInterval(poll, POLL_MS);
    }
})();
