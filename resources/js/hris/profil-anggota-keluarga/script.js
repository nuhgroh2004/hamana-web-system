const initializedRoots = new WeakSet();

function initProfilAnggotaKeluarga() {
    const root = document.getElementById('profil-anggota-keluarga');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    const params = {};
    const nik = new URLSearchParams(window.location.search).get('nik');

    if (nik) {
        params.nik = nik;
    }

    // add:true = bisa ditambah (AYAH 1 -> AYAH 2, dst); num:true = diberi nomor
    var GROUPS = [
        { k: 'AYAH', add: true, num: true },
        { k: 'IBU', add: true, num: true },
        { k: 'SAUDARA', add: true, num: true },
        { k: 'SUAMI', add: false, num: false },
        { k: 'ISTRI', add: true, num: true },
        { k: 'ANAK', add: true, num: true },
    ];
    var REQ = ['AYAH', 'IBU'];
    var HIDUP = [
        ['', '-'],
        ['hidup', 'Hidup'],
        ['meninggal', 'Meninggal'],
    ];
    var LABELS = {
        nama: t('Nama Lengkap'),
        usia: t('Usia'),
        hidup: t('Hidup'),
        pekerjaan: t('Pekerjaan'),
    };

    function blank() {
        return { nama: '', usia: '', hidup: '', pekerjaan: '' };
    }

    function groupsFrom(items) {
        var byKey = {};

        (items || []).forEach(function (item) {
            if (!byKey[item.hubungan]) {
                byKey[item.hubungan] = [];
            }

            byKey[item.hubungan].push(item);
        });

        return GROUPS.map(function (g) {
            var src = (byKey[g.k] || []).sort(function (a, b) {
                return (a.urutan || 0) - (b.urutan || 0);
            });

            if (!src.length) {
                src = [blank()];
            }

            return {
                k: g.k,
                add: g.add,
                num: g.num,
                items: src.map(function (item) {
                    return {
                        nama: item.nama || '',
                        usia: item.usia == null ? '' : String(item.usia),
                        hidup: item.hidup || '',
                        pekerjaan: item.pekerjaan || '',
                    };
                }),
            };
        });
    }

    var G = groupsFrom([]);
    var editing = false,
        initialNode = root.querySelector('[data-profile-initial]'),
        tb = document.getElementById('tb'),
        tbl = document.getElementById('tbl'),
        mn = document.getElementById('mn'),
        OPT = document.getElementById('hidup-opt'),
        CHEV = document.getElementById('hidup-chev').innerHTML,
        editBtn = document.getElementById('edit'),
        saveBtn = document.getElementById('save'),
        toast = document.getElementById('toast');
    var TRASH = '<svg class="i" viewBox="0 0 16 16"><path d="M3 4.5h10M6.5 4.5V3h3v1.5M4.5 4.5l.5 8.5h6l.5-8.5M7 7v4M9 7v4"/></svg>';
    var PLUS = '<svg class="i" viewBox="0 0 16 16"><path d="M8 3v10M3 8h10"/></svg>';

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    function say(m) {
        toast.textContent = m;
        toast.classList.add('on');
        clearTimeout(say.t);
        say.t = setTimeout(function () {
            toast.classList.remove('on');
        }, 2600);
    }

    function fail(e) {
        var errors = e && e.response && e.response.data && e.response.data.errors;
        var first = errors ? Object.keys(errors)[0] : null;

        say(first ? errors[first][0] : (e && e.response && e.response.data && e.response.data.message) || t('Data gagal disimpan.'));
    }

    function label(g, i) {
        return g.num ? t(g.k) + ' ' + (i + 1) : t(g.k);
    }

    function hidupLabel(v) {
        var o = HIDUP.filter(function (x) {
            return x[0] === v;
        })[0];

        return o ? t(o[1]) : '-';
    }

    // Menu pilihan Hidup (pengganti select, gaya menu Aksi).
    var cur = null;

    function closeMenu() {
        mn.hidden = true;
        mn.innerHTML = '';

        if (cur) {
            cur.setAttribute('aria-expanded', 'false');
        }

        cur = null;
    }

    function openMenu(btn) {
        closeMenu();
        cur = btn;
        btn.setAttribute('aria-expanded', 'true');

        Array.prototype.forEach.call(OPT.content.children, function (o) {
            var n = o.cloneNode(true);
            var on = n.dataset.v === btn.dataset.v;

            n.classList.toggle('on', on);
            n.setAttribute('aria-selected', String(on));
            mn.appendChild(n);
        });

        var r = btn.getBoundingClientRect(),
            w = Math.max(r.width, 160),
            top = r.bottom + 4;

        mn.style.width = w + 'px';
        mn.hidden = false;

        var h = mn.offsetHeight;

        if (top + h > innerHeight - 8) {
            top = Math.max(8, r.top - h - 4);
        }

        mn.style.top = top + 'px';
        mn.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left)) + 'px';
    }

    mn.addEventListener('click', function (e) {
        var o = e.target.closest('[data-v]');

        if (!o || !cur) {
            return;
        }

        var btn = cur;

        G[btn.dataset.g].items[btn.dataset.i].hidup = o.dataset.v;
        btn.dataset.v = o.dataset.v;
        btn.querySelector('.v').textContent = hidupLabel(o.dataset.v);
        closeMenu();
    });

    document.addEventListener('click', function (e) {
        if (root.isConnected && !mn.hidden && !mn.contains(e.target) && !e.target.closest('.dd')) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (root.isConnected && e.key === 'Escape' && !mn.hidden) {
            closeMenu();
        }
    });

    window.addEventListener(
        'scroll',
        function () {
            if (root.isConnected) {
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

    function render() {
        closeMenu();
        tbl.classList.toggle('ed', editing);
        tb.innerHTML = G.map(function (g, gi) {
            return g.items
                .map(function (it, ii) {
                    var off = !editing ? ' disabled' : '';

                    function inp(k, cls) {
                        return (
                            '<td data-l="' +
                            LABELS[k] +
                            '"' +
                            (cls ? ' class="' + cls + '"' : '') +
                            '><input class="fld" data-g="' +
                            gi +
                            '" data-i="' +
                            ii +
                            '" data-k="' +
                            k +
                            '" value="' +
                            esc(it[k]) +
                            '"' +
                            off +
                            ' autocomplete="off"' +
                            (k === 'usia' ? ' inputmode="numeric" maxlength="3"' : '') +
                            (editing ? '' : ' placeholder="-"') +
                            '></td>'
                        );
                    }

                    function dd(k) {
                        return (
                            '<td data-l="' +
                            LABELS[k] +
                            '"><button type="button" class="fld dd" data-g="' +
                            gi +
                            '" data-i="' +
                            ii +
                            '" data-k="' +
                            k +
                            '" data-v="' +
                            esc(it[k]) +
                            '" aria-haspopup="listbox" aria-expanded="false"' +
                            off +
                            '><span class="v">' +
                            hidupLabel(it[k]) +
                            '</span>' +
                            CHEV +
                            '</button></td>'
                        );
                    }

                    var last = ii === g.items.length - 1;

                    return (
                        '<tr class="' +
                        (ii === 0 ? 'gs' : '') +
                        '">' +
                        '<td class="c2">' +
                        label(g, ii) +
                        (REQ.indexOf(g.k) > -1 && ii === 0 ? ' <span class="req">*)</span>' : '') +
                        '</td>' +
                        inp('nama') +
                        inp('usia', 'c3') +
                        dd('hidup') +
                        inp('pekerjaan') +
                        '<td class="c6">' +
                        (g.add && g.items.length > 1
                            ? '<button type="button" class="del" data-del="' +
                              gi +
                              ':' +
                              ii +
                              '" title="' + t('Hapus') + ' ' +
                              label(g, ii) +
                              '" aria-label="' + t('Hapus') + ' ' +
                              label(g, ii) +
                              '">' +
                              TRASH +
                              '</button>'
                            : '') +
                        (g.add && last
                            ? '<button type="button" class="btn sm" data-add="' +
                              gi +
                              '" title="' + t('Tambah ') +
                              t(g.k).toLowerCase() +
                              '">' +
                              PLUS +
                              t('Tambah') + '</button>'
                            : '') +
                        '</td></tr>'
                    );
                })
                .join('');
        }).join('');

        editBtn.hidden = editing;
        saveBtn.hidden = !editing;
        saveBtn.disabled = !editing;
    }

    tb.addEventListener('input', function (e) {
        var el = e.target;

        if (el.dataset.k === 'usia') {
            var v = el.value.replace(/\D/g, '');

            if (v !== el.value) {
                el.value = v;
            }
        }

        G[el.dataset.g].items[el.dataset.i][el.dataset.k] = el.value;
    });

    tb.addEventListener('click', function (e) {
        var a = e.target.closest('[data-add]'),
            d = e.target.closest('[data-del]'),
            v = e.target.closest('.dd');

        if (v) {
            openMenu(v);
            return;
        }

        if (a) {
            var gi = +a.dataset.add;

            G[gi].items.push(blank());
            render();

            var n = G[gi].items.length - 1,
                f = tb.querySelector('.fld[data-g="' + gi + '"][data-i="' + n + '"][data-k="nama"]');

            if (f) {
                f.focus();
                f.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }
        } else if (d) {
            var p = d.dataset.del.split(':');

            G[+p[0]].items.splice(+p[1], 1);
            render();
        }
    });

    editBtn.onclick = function () {
        editing = true;
        render();

        var f = tb.querySelector('.fld:not(:disabled)');

        if (f) {
            f.focus();
        }
    };

    saveBtn.onclick = function () {
        var items = [];

        G.forEach(function (g) {
            g.items.forEach(function (it, i) {
                it.nama = it.nama.trim();
                it.usia = it.usia.trim();
                it.pekerjaan = it.pekerjaan.trim();

                if (it.nama || it.usia || it.hidup || it.pekerjaan) {
                    items.push({
                        hubungan: g.k,
                        urutan: i + 1,
                        nama: it.nama,
                        usia: it.usia,
                        hidup: it.hidup,
                        pekerjaan: it.pekerjaan,
                        aktif: true,
                    });
                }
            });
        });

        window.axios
            .put('/api/profil/keluarga', { items: items }, { params: params })
            .then(function (res) {
                G = groupsFrom(res.data.items);
                editing = false;
                render();
                say(t('Anggota keluarga berhasil disimpan.'));
            })
            .catch(fail);
    };

    if (initialNode) {
        G = groupsFrom(JSON.parse(initialNode.textContent).items);
        initialNode.remove();
        initialNode = null;
    } else {
        window.axios
            .get('/api/profil/keluarga', { params: params })
            .then(function (res) {
                G = groupsFrom(res.data.items);
                render();
            })
            .catch(fail);
    }

    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProfilAnggotaKeluarga);
} else {
    initProfilAnggotaKeluarga();
}

document.addEventListener('livewire:navigated', initProfilAnggotaKeluarga);
