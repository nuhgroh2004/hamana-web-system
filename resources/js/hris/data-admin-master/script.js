const initMasterDataRoots = new WeakSet();

// Dua halaman master Data Admin memakai tampilan dan interaksi yang sama,
// jadi satu skrip menangani keduanya. Bedanya hanya endpoint dan label.
const MASTER_DATA_PAGES = {
    'data-admin-data-departement': {
        url: '/api/data-admin/departement',
        judul: 'Departement',
    },
    'data-admin-data-divisi': {
        url: '/api/data-admin/divisi',
        judul: 'Divisi',
    },
};

function initMasterData() {
    Object.keys(MASTER_DATA_PAGES).forEach(initMasterDataPage);

    function initMasterDataPage(rootId) {
        const root = document.getElementById(rootId);

        if (!root || initMasterDataRoots.has(root)) {
            return;
        }

        initMasterDataRoots.add(root);

        const halaman = MASTER_DATA_PAGES[rootId];
        const satuan = halaman.judul.toLowerCase();
        const initialData = JSON.parse(root.querySelector('script[type="application/json"]').textContent);
        const $ = (id) => document.getElementById(id);
        const tb = $('tb');
        const mn = $('mn');
        const ov = $('ov');

        let q = initialData.query.search;
        let page = initialData.meta.current_page || 1;
        let all = initialData.data || [];
        let meta = initialData.meta || {};
        let searchTimer = null;
        let curBtn = null;
        let curId = null;

        function esc(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;');
        }

        function ikon(nama) {
            const t = root.querySelector('template[data-ico="' + nama + '"]');

            return t ? t.innerHTML : '';
        }

        function errMsg(e) {
            const body = (e && e.response && e.response.data) || {};
            const errors = body.errors ? Object.values(body.errors) : [];
            const first = errors.length ? errors[0] : null;

            return (Array.isArray(first) ? first[0] : first) || body.message || 'Data gagal diproses.';
        }

        function byId(id) {
            return all.filter((r) => String(r.id) === String(id))[0];
        }

        function load() {
            tb.innerHTML = '<tr><td colspan="3" class="empty">Memuat data…</td></tr>';

            return window.axios
                .get(halaman.url, {
                    params: { search: q.trim(), page: page, per_page: meta.per_page || 10 },
                })
                .then((res) => {
                    all = res.data.data || [];
                    meta = res.data.meta || {};

                    if (meta.last_page && page > meta.last_page) {
                        page = meta.last_page;
                        return load();
                    }

                    page = meta.current_page || page;
                    render();
                    return true;
                })
                .catch((e) => {
                    render();
                    window.Alert.error(errMsg(e), 'Gagal memuat data');
                    return false;
                });
        }

        function render() {
            const total = meta.total || 0;
            const current = meta.current_page || 1;
            const pages = Math.max(1, meta.last_page || 1);
            const from = meta.from || 0;

            tb.innerHTML = all
                .map(
                    (r, i) =>
                        '<tr><td class="c1"><button type="button" class="btn sm" data-act="' +
                        r.id +
                        '" aria-haspopup="menu">Aksi' +
                        ikon('aksi') +
                        '</button></td><td class="c2">' +
                        (from + i) +
                        '</td><td>' +
                        esc(r.nama) +
                        '</td></tr>',
                )
                .join('');

            $('empty').hidden = total > 0;
            $('cnt').textContent = total
                ? 'Menampilkan ' + meta.from + '–' + meta.to + ' dari ' + total + ' ' + satuan
                : '0 ' + satuan;

            let h =
                '<button type="button" data-p="' +
                (current - 1) +
                '"' +
                (current <= 1 ? ' disabled' : '') +
                '>Previous</button>';
            let last = 0;

            for (let n = 1; n <= pages; n++) {
                if (!(n === 1 || n === pages || Math.abs(n - current) <= 1)) {
                    continue;
                }

                if (last && n - last > 1) {
                    h += '<span>…</span>';
                }

                h +=
                    '<button type="button" data-p="' +
                    n +
                    '"' +
                    (n === current ? ' class="on" aria-current="page"' : '') +
                    '>' +
                    n +
                    '</button>';
                last = n;
            }

            h +=
                '<button type="button" data-p="' +
                (current + 1) +
                '"' +
                (current >= pages ? ' disabled' : '') +
                '>Next</button>';

            $('pn').innerHTML = h;
        }

        $('q').value = q;
        $('q').addEventListener('input', function () {
            q = this.value;
            page = 1;
            clearTimeout(searchTimer);
            searchTimer = setTimeout(load, 300);
        });

        $('pn').addEventListener('click', function (e) {
            const b = e.target.closest('[data-p]');

            if (b && !b.disabled) {
                page = +b.dataset.p;
                load();
            }
        });

        // ---- dropdown aksi ----
        function closeMenu() {
            if (curBtn && mn.contains(document.activeElement)) {
                curBtn.focus();
            }

            mn.hidden = true;
            curBtn = null;
            curId = null;
        }

        function openAct(btn) {
            mn.innerHTML =
                '<button type="button" role="menuitem" data-do="edit">' +
                ikon('edit') +
                'Edit</button><button type="button" role="menuitem" class="dg" data-do="del">' +
                ikon('hapus') +
                'Hapus</button>';
            mn.hidden = false;

            const r = btn.getBoundingClientRect();
            const h = mn.offsetHeight;
            const w = mn.offsetWidth;
            let top = r.bottom + 4;

            if (top + h > innerHeight - 8) {
                top = Math.max(8, r.top - h - 4);
            }

            mn.style.top = top + 'px';
            mn.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left)) + 'px';
            curBtn = btn;
            curId = btn.dataset.act;
            mn.querySelector('button').focus();
        }

        document.addEventListener('click', function (e) {
            if (!root.isConnected) {
                return;
            }

            const a = e.target.closest('[data-act]');

            if (a) {
                if (curBtn === a) {
                    closeMenu();
                    return;
                }

                closeMenu();
                openAct(a);
                return;
            }

            if (!mn.hidden && !mn.contains(e.target)) {
                closeMenu();
            }
        });

        mn.addEventListener('click', function (e) {
            const k = e.target.closest('[data-do]');

            if (!k || !curId) {
                return;
            }

            const id = curId;
            const w = k.dataset.do;

            closeMenu();

            if (w === 'edit') {
                editRow(id);
            } else {
                delRow(id);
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

        // ---- modal ----
        function open(title, body, foot) {
            ov.innerHTML =
                '<div class="dlg" role="dialog" aria-modal="true" aria-label="' +
                esc(title) +
                '"><div class="dh"><span>' +
                esc(title) +
                '</span><button type="button" class="x" data-close aria-label="Tutup">' +
                ikon('tutup') +
                '</button></div><div class="db">' +
                body +
                '</div><div class="df">' +
                foot +
                '</div></div>';
            ov.hidden = false;
            document.body.style.overflow = 'hidden';
        }

        function close() {
            ov.hidden = true;
            ov.innerHTML = '';
            document.body.style.overflow = '';
        }

        ov.addEventListener('click', function (e) {
            if (e.target === ov || e.target.closest('[data-close]')) {
                close();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (!root.isConnected || e.key !== 'Escape') {
                return;
            }

            if (!mn.hidden) {
                closeMenu();
            } else if (!ov.hidden) {
                close();
            }
        });

        document.addEventListener('livewire:navigating', function () {
            if (root.isConnected) {
                closeMenu();
                close();
            }
        });

        function form(r) {
            return (
                '<div class="f"><label for="f-nama">' +
                halaman.judul +
                ' <span class="rq">*</span></label><input class="fld" id="f-nama" autocomplete="off" value="' +
                esc(r ? r.nama : '') +
                '"><p class="er" id="e-nama"></p></div>'
            );
        }

        function validate(v) {
            const m = v ? '' : halaman.judul + ' wajib diisi.';

            $('e-nama').textContent = m;
            $('f-nama').classList.toggle('bad', !!m);

            if (m) {
                $('f-nama').focus();
            }

            return !m;
        }

        function bindEnter() {
            $('f-nama').addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    $('sv').click();
                }
            });
        }

        function showFieldError(e) {
            const errors = e && e.response && e.response.data && e.response.data.errors;

            if (errors && errors.nama) {
                $('e-nama').textContent = errors.nama[0];
                $('f-nama').classList.add('bad');
                $('f-nama').focus();
                return;
            }

            window.Alert.error(errMsg(e), 'Gagal menyimpan');
        }

        function save(id, nama) {
            const ubah = id !== null;
            const tombol = $('sv');

            tombol.disabled = true;

            window.axios
                .request({
                    method: ubah ? 'put' : 'post',
                    url: ubah ? halaman.url + '/' + id : halaman.url,
                    data: { nama: nama },
                })
                .then(() => {
                    close();
                    q = '';
                    $('q').value = '';
                    page = 1;

                    return load().then((ok) => {
                        if (ok) {
                            window.Alert.success(
                                'Data ' + satuan + ' berhasil ' + (ubah ? 'diperbarui.' : 'ditambahkan.'),
                                'Berhasil',
                            );
                        }
                    });
                })
                .catch(showFieldError)
                .then(() => {
                    tombol.disabled = false;
                });
        }

        const SAVE =
            '<button type="button" class="btn" data-close>Batal</button><button type="button" class="btn go" id="sv">Simpan</button>';

        $('add').onclick = function () {
            open('Tambah Data ' + halaman.judul, form(), SAVE);
            $('f-nama').focus();
            bindEnter();
            $('sv').onclick = function () {
                const v = $('f-nama').value.trim();

                if (validate(v)) {
                    save(null, v);
                }
            };
        };

        function editRow(id) {
            const r = byId(id);

            if (!r) {
                return;
            }

            open('Edit Data ' + halaman.judul, form(r), SAVE);
            $('f-nama').focus();
            bindEnter();
            $('sv').onclick = function () {
                const v = $('f-nama').value.trim();

                if (validate(v)) {
                    save(r.id, v);
                }
            };
        }

        function delRow(id) {
            const d = byId(id);

            if (!d) {
                return;
            }

            window.Alert.confirm({
                title: 'Hapus data ' + satuan + '?',
                message:
                    halaman.judul + ' "' + d.nama + '" akan dihapus. Tindakan ini tidak dapat dibatalkan.',
                yes: 'Ya, hapus',
                no: 'Batal',
                danger: true,
            }).then(function (ok) {
                if (!ok) {
                    return;
                }

                window.axios
                    .delete(halaman.url + '/' + d.id)
                    .then(() =>
                        load().then((selesai) => {
                            if (selesai) {
                                window.Alert.success('Data ' + satuan + ' berhasil dihapus.', 'Berhasil');
                            }
                        }),
                    )
                    .catch((e) => window.Alert.error(errMsg(e), 'Gagal menghapus'));
            });
        }

        render();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMasterData);
} else {
    initMasterData();
}

document.addEventListener('livewire:navigated', initMasterData);
