const initializedRoots = new WeakSet();

function initSlipGaji() {
    const root = document.getElementById('slip-gaji');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    var BULAN = [
        t('Januari'),
        t('Februari'),
        t('Maret'),
        t('April'),
        t('Mei'),
        t('Juni'),
        t('Juli'),
        t('Agustus'),
        t('September'),
        t('Oktober'),
        t('November'),
        t('Desember'),
    ];
    var all = (function () {
        try {
            var raw = JSON.parse(root.querySelector('[data-hris-initial-data]')?.textContent || '[]');

            return Array.isArray(raw)
                ? raw.map(function (r) {
                      return { id: String(r.id), b: Number(r.bulan), t: Number(r.tahun), url: String(r.url || '') };
                  })
                : [];
        } catch (e) {
            return [];
        }
    })();

    var SIZE = 10,
        page = 1,
        bln = 'all',
        thn = 'all';
    var $ = function (id) {
            return document.getElementById(id);
        },
        tb = $('tb'),
        mn = $('mn'),
        EYE = $('slip-eye-icon').innerHTML,
        CK = $('slip-check-icon').innerHTML;

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    // ---- data & render ----
    function list() {
        return all.filter(function (r) {
            return (bln === 'all' || r.b === +bln) && (thn === 'all' || r.t === +thn);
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
            .map(function (r, i) {
                var n = BULAN[r.b - 1] + ' ' + r.t;

                return (
                    '<tr><td class="c2" data-l="' +
                    t('No') +
                    '">' +
                    (from + i + 1) +
                    '</td><td class="c1" data-l="' +
                    t('Lihat') +
                    '"><a class="ib" href="' +
                    esc(r.url) +
                    '" target="_blank" rel="noopener" title="' +
                    t('Lihat slip gaji') +
                    '" aria-label="' +
                    t('Lihat slip gaji') +
                    ' ' +
                    n +
                    '">' +
                    EYE +
                    '</a></td><td data-l="' +
                    t('Bulan') +
                    '">' +
                    BULAN[r.b - 1] +
                    '</td><td data-l="' +
                    t('Tahun') +
                    '">' +
                    r.t +
                    '</td></tr>'
                );
            })
            .join('');

        $('empty').hidden = L.length > 0;
        $('empty').textContent = all.length
            ? t('Tidak ada slip gaji yang cocok dengan filter.')
            : t('Belum ada slip gaji untuk akun Anda.');
        $('cnt').textContent = L.length
            ? t('Menampilkan :dari sampai :sampai dari :total slip gaji', {
                  dari: from + 1,
                  sampai: from + rows.length,
                  total: L.length,
              })
            : t('0 slip gaji');

        var h =
                '<button type="button" data-p="' +
                (page - 1) +
                '"' +
                (page <= 1 ? ' disabled' : '') +
                '>' +
                t('Previous') +
                '</button>',
            last = 0;

        for (var n = 1; n <= pages; n++) {
            if (!(n === 1 || n === pages || Math.abs(n - page) <= 1)) {
                continue;
            }

            if (last && n - last > 1) {
                h += '<span>...</span>';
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
            '>' +
            t('Next') +
            '</button>';

        $('pn').innerHTML = h;
    }

    $('pn').addEventListener('click', function (e) {
        var b = e.target.closest('[data-p]');

        if (b && !b.disabled) {
            page = +b.dataset.p;
            render();
        }
    });

    // ---- filter dropdown ----
    var curBtn = null,
        curDD = null;

    function opts(id) {
        if (id === 'bln') {
            return [['all', t('Semua')]].concat(
                BULAN.map(function (n, i) {
                    return [String(i + 1), n];
                }),
            );
        }

        var y = {};

        all.forEach(function (r) {
            y[r.t] = 1;
        });

        return [['all', t('Semua')]].concat(
            Object.keys(y)
                .sort(function (a, b) {
                    return b - a;
                })
                .map(function (v) {
                    return [v, v];
                }),
        );
    }

    function paint(id) {
        var v = id === 'bln' ? bln : thn,
            o = opts(id).filter(function (x) {
                return x[0] === v;
            })[0];

        root.querySelector('[data-dd="' + id + '"] .l').textContent = o ? o[1] : '';
    }

    function closeMenu() {
        if (curBtn) {
            curBtn.setAttribute('aria-expanded', 'false');
        }

        mn.hidden = true;
        curBtn = null;
        curDD = null;
    }

    function openDD(btn) {
        var id = btn.dataset.dd,
            v = id === 'bln' ? bln : thn;

        mn.innerHTML = opts(id)
            .map(function (o) {
                return (
                    '<button type="button" role="option" data-opt="' +
                    o[0] +
                    '" class="' +
                    (o[0] === v ? 'on' : '') +
                    '">' +
                    o[1] +
                    CK +
                    '</button>'
                );
            })
            .join('');

        var w = Math.max(btn.offsetWidth, 180);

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
        btn.setAttribute('aria-expanded', 'true');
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

        if (!mn.hidden && !mn.contains(e.target)) {
            closeMenu();
        }
    });

    mn.addEventListener('click', function (e) {
        var o = e.target.closest('[data-opt]');

        if (o && curDD) {
            if (curDD === 'bln') {
                bln = o.dataset.opt;
            } else {
                thn = o.dataset.opt;
            }

            var id = curDD;

            closeMenu();
            paint(id);
            page = 1;
            render();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (root.isConnected && e.key === 'Escape' && !mn.hidden) {
            closeMenu();
        }
    });

    window.addEventListener(
        'scroll',
        function (e) {
            if (root.isConnected && !mn.hidden && !mn.contains(e.target)) {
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

    paint('bln');
    paint('thn');
    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSlipGaji);
} else {
    initSlipGaji();
}

document.addEventListener('livewire:navigated', initSlipGaji);
