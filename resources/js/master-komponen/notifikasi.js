// Lonceng notifikasi navbar: badge, daftar, tandai dibaca, dan push browser.
// Badge awal dirender server; polling hanya menyegarkan angkanya.
(function () {
    'use strict';

    var POLL_MS = 60000;

    function $(id) {
        return document.getElementById(id);
    }

    function meta(name) {
        var el = document.querySelector('meta[name="' + name + '"]');

        return el ? el.getAttribute('content') : '';
    }

    var csrf = meta('csrf-token');
    var vapid = meta('vapid-public-key');
    var bell = $('bell');
    var badge = $('notif-badge');
    var list = $('notif-list');
    var panel = $('notif-panel');
    var tombol = $('notif-aktifkan');
    var statusEl = $('notif-status');

    if (!bell || !badge || !list || !panel) return;

    function headers(json) {
        var h = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
        if (json) h['Content-Type'] = 'application/json';

        return h;
    }

    function setStatus(teks, jenis) {
        if (!statusEl) return;

        statusEl.textContent = teks || '';
        statusEl.className = 'nst' + (jenis ? ' ' + jenis : '');
    }

    function setBadge(jumlah) {
        badge.textContent = jumlah > 99 ? '99+' : String(jumlah);
        badge.hidden = !jumlah;
    }

    function setOpen(open) {
        panel.hidden = !open;
        bell.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    function isOpen() {
        return !panel.hidden;
    }

    function ambilNotifikasi() {
        return fetch('/api/notifikasi', {
            headers: headers(false),
            credentials: 'same-origin',
            cache: 'no-store',
        }).then(function (res) {
            if (!res.ok) throw new Error('gagal');
            return res.json();
        });
    }

    function muatDaftar() {
        var empty = $('notif-empty');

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
            headers: headers(false),
            credentials: 'same-origin',
        })
            .then(function () {
                setBadge(0);
            })
            .catch(function () {
                /* badge dibiarkan, polling berikutnya menyusul */
            });
    }

    /* ================= Push browser ================= */

    function didukung() {
        return window.isSecureContext === true
            && 'serviceWorker' in navigator
            && 'PushManager' in window
            && 'Notification' in window;
    }

    function pesanTidakDidukung() {
        return window.isSecureContext === true
            ? 'Browser ini belum mendukung notifikasi.'
            : 'Notifikasi browser hanya aktif lewat HTTPS atau localhost.';
    }

    function urlBase64ToUint8Array(base64String) {
        var padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        var rawData = window.atob(base64);
        var output = new Uint8Array(rawData.length);

        for (var i = 0; i < rawData.length; i++) {
            output[i] = rawData.charCodeAt(i);
        }

        return output;
    }

    function setAktif(aktif) {
        if (!tombol) return;

        tombol.textContent = aktif ? 'Nonaktifkan notifikasi browser' : 'Aktifkan notifikasi browser';
        tombol.setAttribute('aria-pressed', aktif ? 'true' : 'false');
    }

    function setSibuk(sibuk) {
        if (!tombol) return;

        tombol.disabled = !!sibuk;
    }

    function simpanLangganan(subscription) {
        var body = subscription.toJSON();

        return fetch('/api/notifikasi/subscribe', {
            method: 'POST',
            headers: headers(true),
            credentials: 'same-origin',
            body: JSON.stringify({
                endpoint: body.endpoint,
                keys: body.keys || {},
                contentEncoding: body.contentEncoding || 'aes128gcm',
            }),
        }).then(function (res) {
            if (!res.ok) throw new Error('gagal');
            return res.json();
        });
    }

    function hapusLangganan(subscription) {
        return fetch('/api/notifikasi/unsubscribe', {
            method: 'POST',
            headers: headers(true),
            credentials: 'same-origin',
            body: JSON.stringify({ endpoint: subscription.endpoint }),
        }).then(function (res) {
            if (!res.ok) throw new Error('gagal');
            return subscription.unsubscribe();
        });
    }

    function siapkanServiceWorker() {
        return navigator.serviceWorker.register('/sw.js').then(function () {
            return navigator.serviceWorker.ready;
        });
    }

    function aktifkanPush() {
        if (!didukung()) {
            setStatus(pesanTidakDidukung(), 'err');
            return;
        }

        var apple = /iPad|iPhone|iPod/.test(navigator.userAgent);
        if (apple && navigator.standalone !== true) {
            setStatus('iPhone/iPad: buka menu Bagikan lalu pilih Tambahkan ke Layar Utama dulu.', 'err');
            return;
        }

        if (!vapid) {
            setStatus('Kunci VAPID belum diatur di server.', 'err');
            return;
        }

        setSibuk(true);
        setStatus('Meminta izin notifikasi...');

        siapkanServiceWorker()
            .then(function (reg) {
                return Notification.requestPermission().then(function (izin) {
                    if (izin !== 'granted') {
                        setStatus('Izin notifikasi ditolak. Aktifkan lewat pengaturan browser.', 'err');
                        return null;
                    }

                    return reg.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(vapid),
                    }).then(function (subscription) {
                        return simpanLangganan(subscription).then(function () {
                            setAktif(true);
                            setStatus('Notifikasi browser aktif.', 'ok');
                        });
                    });
                });
            })
            .catch(function () {
                setStatus('Gagal mengaktifkan notifikasi.', 'err');
            })
            .finally(function () {
                setSibuk(false);
            });
    }

    function nonaktifkanPush() {
        setSibuk(true);
        setStatus('Menonaktifkan...');

        siapkanServiceWorker()
            .then(function (reg) {
                return reg.pushManager.getSubscription();
            })
            .then(function (subscription) {
                if (!subscription) return null;

                return hapusLangganan(subscription);
            })
            .then(function () {
                setAktif(false);
                setStatus('Notifikasi browser dimatikan.');
            })
            .catch(function () {
                setStatus('Gagal menonaktifkan notifikasi.', 'err');
            })
            .finally(function () {
                setSibuk(false);
            });
    }

    if (tombol) {
        if (!didukung()) {
            tombol.hidden = true;
            setStatus(pesanTidakDidukung());
        } else if (Notification.permission === 'denied') {
            tombol.disabled = true;
            setAktif(false);
            setStatus('Izin notifikasi diblokir. Buka pengaturan situs di browser untuk mengizinkan.', 'err');
        } else {
            siapkanServiceWorker()
                .then(function (reg) {
                    return reg.pushManager.getSubscription();
                })
                .then(function (subscription) {
                    if (!subscription) {
                        setAktif(false);
                        return;
                    }

                    setAktif(true);

                    // Langganan lama disinkronkan ulang agar server tetap tahu endpoint aktif.
                    if (Notification.permission === 'granted') {
                        simpanLangganan(subscription).catch(function () {});
                    }
                })
                .catch(function () {});

            tombol.addEventListener('click', function () {
                if (tombol.getAttribute('aria-pressed') === 'true') {
                    nonaktifkanPush();
                } else {
                    aktifkanPush();
                }
            });
        }
    }

    /* ================= Lonceng ================= */

    function poll() {
        ambilNotifikasi()
            .then(function (data) {
                setBadge(data.jumlah || 0);
            })
            .catch(function () {});
    }

    document.addEventListener('click', function (event) {
        var klikBell = event.target.closest('#bell');

        if (klikBell) {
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
            bell.focus();
        }
    });

    document.addEventListener('livewire:navigated', function () {
        setOpen(false);
        poll();
    });

    setInterval(poll, POLL_MS);
})();
