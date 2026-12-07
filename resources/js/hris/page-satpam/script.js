const initializedRoots = new WeakSet();

function initPageSatpam() {
    const root = document.getElementById('page-satpam');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    (function () {
        var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        var MONF = [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
        ];

        // Diisi dari /api/satpam-permohonan (sumber yang sama dengan Permohonan Masuk).
        var all = [];

        var SIZE = 10,
            page = 1,
            q = '',
            now = new Date();

        function $(id) {
            return root.querySelector('#' + id);
        }

        var tb = $('tb');
        var EYE = '<svg class="i" viewBox="0 0 16 16"><path d="M1.5 8S4 3.5 8 3.5 14.5 8 14.5 8 12 12.5 8 12.5 1.5 8 1.5 8z"/><circle cx="8" cy="8" r="2"/></svg>';
        var ST = {
            disetujui: ['ok', 'Disetujui'],
            menunggu: ['wr', 'Menunggu'],
            ditolak: ['er', 'Ditolak'],
            batal: ['', 'Dibatalkan'],
        };

        function esc(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;');
        }

        function badge(r) {
            var s = ST[r.st] || ['', r.st || '-'];
            return '<span class="bdg ' + s[0] + '">' + s[1] + '</span>';
        }

        function pad(n) {
            return ('0' + n).slice(-2);
        }

        var todayISO = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
        // Tampilkan semua permohonan yang masuk; filter tanggal dipilih manual.
        var f = { date: '', m: 'all', y: 'all' };

        function list() {
            var s = q.trim().toLowerCase();

            return all.filter(function (r) {
                var p = r.tgl.split('-');
                var okd = f.date
                    ? r.tgl === f.date
                    : (f.m === 'all' || +p[1] === +f.m) && (f.y === 'all' || +p[0] === +f.y);

                return okd && (!s || r.nama.toLowerCase().indexOf(s) >= 0 || r.jabatan.toLowerCase().indexOf(s) >= 0);
            });
        }

        function render() {
            var L = list(),
                pages = Math.max(1, Math.ceil(L.length / SIZE));

            if (page > pages) {
                page = pages;
            }

            var from = (page - 1) * SIZE,
                rows = L.slice(from, from + SIZE);

            tb.innerHTML = rows
                .map(function (r) {
                    return (
                        '<tr><td class="ak" data-l="Aksi"><button type="button" class="ib" data-v="' +
                        r.id +
                        '" title="Preview PDF" aria-label="Preview PDF ' +
                        esc(r.nama) +
                        '">' +
                        EYE +
                        '</button></td>' +
                        '<td class="nm" data-l="Nama">' +
                        esc(r.nama) +
                        '</td><td class="dv" data-l="Jabatan">' +
                        esc(r.jabatan) +
                        '</td><td class="ps" data-l="Jenis">' +
                        esc(r.jenis) +
                        '</td>' +
                        '<td class="kp" data-l="Keperluan">' +
                        esc(r.kep) +
                        '</td><td class="st" data-l="Status">' +
                        badge(r) +
                        '<button type="button" class="btn lh" data-v="' +
                        r.id +
                        '">' +
                        EYE +
                        'Lihat</button></td></tr>'
                    );
                })
                .join('');

            $('empty').hidden = L.length > 0;
            $('cnt').textContent = L.length
                ? 'Menampilkan ' + (from + 1) + '–' + (from + rows.length) + ' dari ' + L.length + ' data'
                : '0 data';

            var h =
                    '<button type="button" data-p="' +
                    (page - 1) +
                    '"' +
                    (page <= 1 ? ' disabled' : '') +
                    '>Previous</button>',
                last = 0;

            for (var n = 1; n <= pages; n++) {
                if (!(n === 1 || n === pages || Math.abs(n - page) <= 1)) {
                    continue;
                }

                if (last && n - last > 1) {
                    h += '<span>…</span>';
                }

                h +=
                    '<button type="button" data-p="' +
                    n +
                    '"' +
                    (n === page ? ' class="on" aria-current="page"' : '') +
                    '>' +
                    n +
                    '</button>';
                last = n;
            }

            h +=
                '<button type="button" data-p="' +
                (page + 1) +
                '"' +
                (page >= pages ? ' disabled' : '') +
                '>Next</button>';

            $('pn').innerHTML = h;
        }

        $('q').addEventListener('input', function () {
            q = this.value;
            page = 1;
            render();
        });

        $('pn').addEventListener('click', function (e) {
            var b = e.target.closest('[data-p]');

            if (b && !b.disabled) {
                page = +b.dataset.p;
                render();
            }
        });

        // ---- filter hari / bulan / tahun ----
        var CK = '<svg class="i ck" viewBox="0 0 16 16"><path d="M3 8.5l3.5 3.5L13 4.5"/></svg>',
            mn = $('mn'),
            cal = $('cal'),
            cv = { y: 0, m: 0 },
            curBtn = null,
            curDD = null;

        function opts(id) {
            var o = [['all', 'Semua']],
                i;

            if (id === 'm') {
                MONF.forEach(function (n, k) {
                    o.push([String(k + 1), n]);
                });
            } else {
                var y = {};
                y[now.getFullYear()] = 1;
                all.forEach(function (r) {
                    y[+r.tgl.slice(0, 4)] = 1;
                });
                Object.keys(y)
                    .sort(function (a, b) {
                        return b - a;
                    })
                    .forEach(function (v) {
                        o.push([v, v]);
                    });
            }

            return o;
        }

        function paint(id) {
            var el = root.querySelector(id === 'd' ? '[data-cal] .l' : '[data-dd="' + id + '"] .l');
            el.textContent =
                id === 'd'
                    ? f.date
                        ? String(+f.date.slice(8))
                        : 'Semua'
                    : f[id] === 'all'
                      ? 'Semua'
                      : id === 'm'
                        ? MON[f[id] - 1]
                        : f[id];
        }

        function closeMenu() {
            mn.hidden = true;
            cal.hidden = true;
            curBtn = null;
            curDD = null;
        }

        function openDD(btn) {
            var id = btn.dataset.dd;
            mn.innerHTML = opts(id)
                .map(function (o) {
                    return (
                        '<button type="button" role="option" data-opt="' +
                        o[0] +
                        '" class="' +
                        (o[0] === f[id] ? 'on' : '') +
                        '">' +
                        o[1] +
                        CK +
                        '</button>'
                    );
                })
                .join('');
            var w = Math.max(btn.offsetWidth, id === 'm' ? 170 : 130);
            mn.style.width = w + 'px';
            mn.hidden = false;
            var r = btn.getBoundingClientRect(),
                h = mn.offsetHeight,
                top = r.bottom + 4;

            if (top + h > innerHeight - 8) {
                top = Math.max(8, r.top - h - 4);
            }

            mn.style.top = top + 'px';
            mn.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left)) + 'px';
            curBtn = btn;
            curDD = id;
            var on = mn.querySelector('.on');

            if (on && on.scrollIntoView) {
                mn.scrollTop = on.offsetTop - mn.offsetHeight / 2 + on.offsetHeight / 2;
            }
        }

        document.addEventListener('click', function (e) {
            if (!root.isConnected) {
                return;
            }

            var b = e.target.closest('[data-dd]');

            if (b) {
                if (curBtn === b) {
                    closeMenu();
                    return;
                }

                closeMenu();
                openDD(b);
                return;
            }

            var c = e.target.closest('[data-cal]');

            if (c) {
                if (curBtn === c) {
                    closeMenu();
                    return;
                }

                closeMenu();
                openCal(c);
                return;
            }

            if ((!mn.hidden || !cal.hidden) && !mn.contains(e.target) && !cal.contains(e.target)) {
                closeMenu();
            }
        });

        mn.addEventListener('click', function (e) {
            var o = e.target.closest('[data-opt]');

            if (o && curDD) {
                var id = curDD;
                f[id] = o.dataset.opt;

                if (f.date && (f.m === 'all' || f.y === 'all' || +f.date.slice(5, 7) !== +f.m || f.date.slice(0, 4) !== f.y)) {
                    f.date = '';
                }

                closeMenu();
                ['d', 'm', 'y'].forEach(paint);
                page = 1;
                render();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (!root.isConnected || e.key !== 'Escape') {
                return;
            }

            if (!mn.hidden || !cal.hidden) {
                closeMenu();
            }
        });

        window.addEventListener(
            'scroll',
            function (e) {
                if (root.isConnected && (!mn.hidden || !cal.hidden) && !mn.contains(e.target) && !cal.contains(e.target)) {
                    closeMenu();
                }
            },
            true,
        );

        window.addEventListener('resize', function () {
            if (root.isConnected) {
                closeMenu();
            }
        });

        document.addEventListener('livewire:navigating', function () {
            if (root.isConnected) {
                closeMenu();
            }
        });

        // ---- kalender ----
        var DOW = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

        function iso(d) {
            return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        }

        function drawCal() {
            var y = cv.y,
                m = cv.m,
                start = (new Date(y, m - 1, 1).getDay() + 6) % 7,
                has = {},
                h,
                i;

            all.forEach(function (r) {
                has[r.tgl] = 1;
            });

            h =
                '<div class="ch2"><button type="button" class="cn" data-nav="-1" aria-label="Bulan sebelumnya"><svg class="i" viewBox="0 0 16 16"><path d="M10 3.5L5.5 8l4.5 4.5"/></svg></button><span class="ct2">' +
                MONF[m - 1] +
                ' ' +
                y +
                '</span><button type="button" class="cn" data-nav="1" aria-label="Bulan berikutnya"><svg class="i" viewBox="0 0 16 16"><path d="M6 3.5L10.5 8 6 12.5"/></svg></button></div>' +
                '<div class="dw">' +
                DOW.map(function (d) {
                    return '<span>' + d + '</span>';
                }).join('') +
                '</div><div class="dg">';

            for (i = 0; i < 42; i++) {
                var dt = new Date(y, m - 1, 1 - start + i),
                    s = iso(dt);

                h +=
                    '<button type="button" class="dy' +
                    (dt.getMonth() !== m - 1 ? ' out' : '') +
                    (s === todayISO ? ' td' : '') +
                    (s === f.date ? ' on' : '') +
                    (has[s] ? ' has' : '') +
                    '" data-day="' +
                    s +
                    '" aria-label="' +
                    dt.getDate() +
                    ' ' +
                    MONF[dt.getMonth()] +
                    ' ' +
                    dt.getFullYear() +
                    '"' +
                    (s === f.date ? ' aria-pressed="true"' : '') +
                    '>' +
                    dt.getDate() +
                    '</button>';
            }

            cal.innerHTML =
                h +
                '</div><div class="cf2"><button type="button" class="btn sm" data-ctoday>Hari ini</button><button type="button" class="btn sm" data-call>Semua hari</button></div>';
        }

        function openCal(btn) {
            var b = f.date || todayISO;
            cv.y = +b.slice(0, 4);
            cv.m = +b.slice(5, 7);

            if (!f.date && f.m !== 'all' && f.y !== 'all') {
                cv.y = +f.y;
                cv.m = +f.m;
            }

            drawCal();
            cal.hidden = false;

            var r = btn.getBoundingClientRect(),
                h = cal.offsetHeight,
                w = cal.offsetWidth,
                top = r.bottom + 4;

            if (top + h > innerHeight - 8) {
                top = Math.max(8, r.top - h - 4);
            }

            cal.style.top = top + 'px';
            cal.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left)) + 'px';
            curBtn = btn;
        }

        function pickDate(s) {
            f.date = s;
            f.m = String(+s.slice(5, 7));
            f.y = s.slice(0, 4);
            closeMenu();
            ['d', 'm', 'y'].forEach(paint);
            page = 1;
            render();
        }

        cal.addEventListener('click', function (e) {
            e.stopPropagation();

            var n = e.target.closest('[data-nav]'),
                d = e.target.closest('[data-day]');

            if (n) {
                cv.m += +n.dataset.nav;

                if (cv.m < 1) {
                    cv.m = 12;
                    cv.y--;
                }

                if (cv.m > 12) {
                    cv.m = 1;
                    cv.y++;
                }

                drawCal();
                return;
            }

            if (d) {
                pickDate(d.dataset.day);
                return;
            }

            if (e.target.closest('[data-ctoday]')) {
                pickDate(todayISO);
                return;
            }

            if (e.target.closest('[data-call]')) {
                f.date = '';
                closeMenu();
                ['d', 'm', 'y'].forEach(paint);
                page = 1;
                render();
            }
        });

        ['d', 'm', 'y'].forEach(paint);

        // ---- preview: PDF yang sama dengan Permohonan Masuk ----
        tb.addEventListener('click', function (e) {
            var b = e.target.closest('[data-v]');

            if (b) {
                window.open('/permohonan/' + encodeURIComponent(b.dataset.v) + '/pdf', '_blank', 'noopener');
            }
        });

        render();

        window.axios.get('/api/satpam-permohonan').then(function (res) {
            all = (res.data && res.data.data) || [];
            render();
        });
    })();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPageSatpam);
} else {
    initPageSatpam();
}

document.addEventListener('livewire:navigated', initPageSatpam);
