const initializedRoots = new WeakSet();

function initProfilRiwayatPendidikan() {
    const root = document.getElementById('profil-riwayat-pendidikan');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    const params = {};
    const nik = new URLSearchParams(window.location.search).get('nik');

    if (nik) {
        params.nik = nik;
    }

    var LEVELS = ['SD', 'SMP', 'SMA/SMK', 'DIPLOMA', 'SARJANA', 'MAGISTER', 'DOKTORAL'];
    var REQ = ['SD', 'SMP', 'SMA/SMK'];
    var LABELS = {
        nama_sekolah: t('Nama Instansi Pendidikan'),
        jurusan: t('Jurusan'),
        tahun: t('Tahun Lulus'),
    };

    function blank() {
        return { nama_sekolah: '', jurusan: '', tahun: '' };
    }

    function groupsFrom(items) {
        var byLevel = {};

        (items || []).forEach(function (item) {
            if (!byLevel[item.jenjang]) {
                byLevel[item.jenjang] = [];
            }

            byLevel[item.jenjang].push({
                nama_sekolah: item.nama_sekolah || '',
                jurusan: item.jurusan || '',
                tahun: item.tahun || '',
            });
        });

        return LEVELS.map(function (level) {
            var items = byLevel[level] && byLevel[level].length ? byLevel[level] : [blank()];

            return { j: level, items: items };
        });
    }

    var G = groupsFrom([]);
    var editing = false,
        initialNode = root.querySelector('[data-profile-initial]'),
        tb = document.getElementById('tb'),
        tbl = document.getElementById('tbl'),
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

    // Textarea tumbuh ke bawah mengikuti isinya supaya nilai tidak terpotong.
    function fit(el) {
        el.style.height = 'auto';
        el.style.height = el.scrollHeight + el.offsetHeight - el.clientHeight + 'px';
    }

    function fitAll() {
        tb.querySelectorAll('.fld').forEach(fit);
    }

    function render() {
        tbl.classList.toggle('ed', editing);

        tb.innerHTML = G.map(function (g, gi) {
            return g.items
                .map(function (it, ii) {
                    var off = !editing ? ' disabled' : '';

                    function inp(k) {
                        // Jurusan SD/SMP cukup diisi nama jenjangnya.
                        var ph = editing ? (k === 'jurusan' && /^(SD|SMP)$/.test(g.j) ? g.j : '') : '-';

                        return (
                            '<td data-l="' +
                            LABELS[k] +
                            '"><textarea class="fld" rows="1" data-g="' +
                            gi +
                            '" data-i="' +
                            ii +
                            '" data-k="' +
                            k +
                            '"' +
                            off +
                            ' autocomplete="off"' +
                            (k === 'tahun' ? ' inputmode="numeric"' : '') +
                            ' placeholder="' +
                            ph +
                            '">' +
                            esc(it[k]) +
                            '</textarea></td>'
                        );
                    }

                    var last = ii === g.items.length - 1;

                    return (
                        '<tr class="' +
                        (ii === 0 ? 'gs' : '') +
                        '">' +
                        '<td class="c2">' +
                        esc(t(g.j)) +
                        (REQ.indexOf(g.j) > -1 ? ' <span class="req">*)</span>' : '') +
                        '</td>' +
                        inp('nama_sekolah') +
                        inp('jurusan') +
                        inp('tahun') +
                        '<td class="c6">' +
                        (editing && g.items.length > 1
                            ? '<button type="button" class="del" data-del="' +
                              gi +
                              ':' +
                              ii +
                              '" title="' + t('Hapus') + ' ' +
                              t(g.j) +
                              '" aria-label="' + t('Hapus') + ' ' +
                              t(g.j) +
                              '">' +
                              TRASH +
                              '</button>'
                            : '') +
                        (editing && last
                            ? '<button type="button" class="btn sm" data-add="' +
                              gi +
                              '" title="' + t('Tambah sekolah di jenjang ') +
                              t(g.j) +
                              '">' +
                              PLUS +
                              t('Tambah') + '</button>'
                            : '') +
                        '</td></tr>'
                    );
                })
                .join('');
        }).join('');

        fitAll();

        editBtn.hidden = editing;
        saveBtn.hidden = !editing;
    }

    tb.addEventListener('input', function (e) {
        var el = e.target;

        // Tahun lulus hanya angka.
        if (el.dataset.k === 'tahun') {
            el.value = el.value.replace(/[^0-9]/g, '');
        }

        G[el.dataset.g].items[el.dataset.i][el.dataset.k] = el.value;
        fit(el);
    });

    tb.addEventListener('click', function (e) {
        var a = e.target.closest('[data-add]'),
            d = e.target.closest('[data-del]');

        if (a) {
            var gi = +a.dataset.add;

            G[gi].items.push(blank());
            render();

            var n = G[gi].items.length - 1,
                f = tb.querySelector('.fld[data-g="' + gi + '"][data-i="' + n + '"][data-k="nama_sekolah"]');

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
            g.items.forEach(function (it) {
                it.nama_sekolah = it.nama_sekolah.trim();
                it.jurusan = it.jurusan.trim();
                it.tahun = it.tahun.trim();

                if (it.nama_sekolah || it.jurusan || it.tahun) {
                    items.push({
                        jenjang: g.j,
                        nama_sekolah: it.nama_sekolah,
                        jurusan: it.jurusan,
                        tahun: it.tahun,
                        aktif: true,
                    });
                }
            });
        });

        window.axios
            .put('/api/profil/pendidikan', { items: items }, { params: params })
            .then(function (res) {
                G = groupsFrom(res.data.items);
                editing = false;
                render();
                say(t('Riwayat pendidikan berhasil disimpan.'));
            })
            .catch(fail);
    };

    window.addEventListener('resize', function () {
        if (root.isConnected) {
            fitAll();
        }
    });

    if (initialNode) {
        G = groupsFrom(JSON.parse(initialNode.textContent).items);
        initialNode.remove();
        initialNode = null;
    } else {
        window.axios
            .get('/api/profil/pendidikan', { params: params })
            .then(function (res) {
                G = groupsFrom(res.data.items);
                render();
            })
            .catch(fail);
    }

    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProfilRiwayatPendidikan);
} else {
    initProfilRiwayatPendidikan();
}

document.addEventListener('livewire:navigated', initProfilRiwayatPendidikan);
