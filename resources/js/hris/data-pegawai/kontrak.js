const initializedKontrakRoots = new WeakSet();

function initDataKontrakPegawai() {
    const root = document.getElementById('data-kontrak-pegawai');

    if (!root || initializedKontrakRoots.has(root)) {
        return;
    }

    initializedKontrakRoots.add(root);

    initKontrakTabs(root);
    initMagang(root);
}

function initKontrakTabs(root) {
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

function initMagang(root) {
    const API = '/api/data-pegawai/magang';
    const FIELDS = [
        'nim',
        'nama',
        'email',
        'no_telp',
        'sekolah_universitas',
        'tanggal_gabung',
        'tanggal_keluar',
        'uang_saku',
    ];

    const mn = document.getElementById('kt-mn');
    const ov = document.getElementById('kt-ov');
    const form = document.getElementById('kt-form');
    const titleEl = document.getElementById('kt-dlg-title');
    const subEl = document.getElementById('kt-dlg-sub');
    const saveBtn = document.getElementById('kt-save');
    const saveLabel = document.getElementById('kt-save-label');
    const durasiEl = document.getElementById('kt-durasi');
    const sisaEl = document.getElementById('kt-sisa');
    const sakuEl = document.getElementById('kt-saku-preview');
    const addBtn = document.getElementById('kt-magang-add');
    const listEl = document.getElementById('kt-magang-list');
    const emptyEl = document.getElementById('kt-magang-empty');
    const countEl = document.getElementById('kt-magang-count');

    if (!mn || !ov || !form || !addBtn || !listEl || !emptyEl || !countEl) {
        return;
    }

    let magangRows = [];

    try {
        magangRows = JSON.parse(root.querySelector('#kt-magang-data').textContent || '[]') || [];
    } catch (e) {
        magangRows = [];
    }

    let curBtn = null;
    let editId = null;
    let busy = false;
    let lastFocus = null;

    function ico(name) {
        const tpl = root.querySelector('template[data-ico="' + name + '"]');

        return tpl && tpl.content.firstElementChild
            ? tpl.content.firstElementChild.cloneNode(true)
            : null;
    }

    function textEl(tag, className, text) {
        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        node.textContent = text == null ? '' : String(text);

        return node;
    }

    function field(name) {
        return form.elements.namedItem(name);
    }

    function parseDate(value) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');

        return m ? new Date(Date.UTC(Number(m[1]), Number(m[2]) - 1, Number(m[3]))) : null;
    }

    function todayJakarta() {
        return parseDate(new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }));
    }

    // Sama dengan rentang() di GetDaftarMagangService: bulan dan sisa hari kalender.
    function rentang(mulai, selesai) {
        if (!mulai || !selesai || selesai < mulai) {
            return null;
        }

        let months =
            (selesai.getUTCFullYear() - mulai.getUTCFullYear()) * 12 +
            (selesai.getUTCMonth() - mulai.getUTCMonth());
        let days = selesai.getUTCDate() - mulai.getUTCDate();

        if (days < 0) {
            months -= 1;
            days += new Date(Date.UTC(selesai.getUTCFullYear(), selesai.getUTCMonth(), 0)).getUTCDate();
        }

        return months + ' bulan ' + days + ' hari';
    }

    function updateSummary() {
        const mulai = parseDate(field('tanggal_gabung').value);
        const keluar = parseDate(field('tanggal_keluar').value);
        const today = todayJakarta();
        const valid = mulai && keluar && keluar >= mulai;

        durasiEl.textContent = valid ? rentang(mulai, keluar) : '-';

        let sisa = '-';

        if (valid) {
            if (today < mulai) {
                sisa = 'Belum dimulai';
            } else if (today > keluar) {
                sisa = 'Selesai';
            } else {
                sisa = rentang(today, keluar) || '-';
            }
        }

        sisaEl.textContent = sisa;

        const raw = String(field('uang_saku').value || '').trim();
        sakuEl.textContent = /^\d+$/.test(raw) ? 'Rp ' + Number(raw).toLocaleString('id-ID') : 'Rp 0';
    }

    function setError(name, message) {
        const input = field(name);
        const er = form.querySelector('[data-er="' + name + '"]');

        if (er) {
            er.textContent = message || '';
        }

        if (input) {
            input.classList.toggle('bad', Boolean(message));

            if (message) {
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.removeAttribute('aria-invalid');
            }
        }
    }

    function clearErrors() {
        FIELDS.forEach(function (name) {
            setError(name, '');
        });
    }

    function failMsg(err) {
        const errors = err && err.response && err.response.data && err.response.data.errors;
        const first = errors ? Object.keys(errors)[0] : null;

        return first
            ? errors[first][0]
            : (err && err.response && err.response.data && err.response.data.message) || 'Data gagal diproses.';
    }

    function showServerErrors(err) {
        const errors = err && err.response && err.response.data && err.response.data.errors;

        if (!errors) {
            return;
        }

        FIELDS.forEach(function (name) {
            if (errors[name] && errors[name][0]) {
                setError(name, errors[name][0]);
            }
        });
    }

    function buildCard(row) {
        const card = document.createElement('article');
        card.className = 'kt-card';

        const head = document.createElement('div');
        head.className = 'kt-card-h';
        head.appendChild(textEl('span', 'kt-name', row.nama));

        const act = document.createElement('button');
        act.type = 'button';
        act.className = 'btn sm';
        act.dataset.act = row.id;
        act.setAttribute('aria-haspopup', 'menu');
        act.setAttribute('aria-expanded', 'false');
        act.setAttribute('aria-label', 'Aksi untuk ' + row.nama);
        act.appendChild(document.createTextNode('Aksi'));
        const down = ico('aksi');
        if (down) {
            act.appendChild(down);
        }
        head.appendChild(act);
        card.appendChild(head);

        const dl = document.createElement('dl');
        dl.className = 'kt-meta';

        [
            ['NIM', row.nim, 'num'],
            ['Email', row.email, 'kt-email'],
            ['No Telpon', row.no_telp, 'num'],
            ['Sekolah/Universitas', row.sekolah_universitas, ''],
            ['Tanggal Bergabung', row.tanggal_bergabung || '-', 'num'],
            ['Tanggal Keluar', row.tanggal_keluar || '-', 'num'],
            ['Durasi Magang', row.durasi_magang || '-', 'num'],
            ['Sisa Waktu Magang', row.sisa_waktu_magang || '-', 'num'],
            ['Uang Saku', row.uang_saku_format || '-', 'num'],
        ].forEach(function (item) {
            const wrap = document.createElement('div');
            wrap.appendChild(textEl('dt', '', item[0]));
            wrap.appendChild(textEl('dd', item[2], item[1]));
            dl.appendChild(wrap);
        });

        card.appendChild(dl);

        return card;
    }

    function renderMagang() {
        const hasRows = magangRows.length > 0;

        countEl.textContent = String(magangRows.length);
        listEl.hidden = !hasRows;
        emptyEl.hidden = hasRows;
        listEl.textContent = '';

        if (!hasRows) {
            return;
        }

        magangRows.forEach(function (row) {
            listEl.appendChild(buildCard(row));
        });
    }

    function setRows(rows) {
        magangRows = Array.isArray(rows) ? rows : [];
        renderMagang();
    }

    function closeMenu() {
        if (!mn.hidden) {
            mn.hidden = true;
            mn.textContent = '';
        }

        if (curBtn) {
            curBtn.setAttribute('aria-expanded', 'false');
            curBtn = null;
        }
    }

    function placeMenu(btn) {
        mn.hidden = false;

        const w = 168;
        const r = btn.getBoundingClientRect();
        const h = mn.offsetHeight;
        let top = r.bottom + 4;

        if (top + h > window.innerHeight - 8) {
            top = Math.max(8, r.top - h - 4);
        }

        mn.style.width = w + 'px';
        mn.style.top = top + 'px';
        mn.style.left = Math.max(8, Math.min(window.innerWidth - w - 8, r.right - w)) + 'px';
    }

    function openMenu(btn) {
        if (curBtn === btn) {
            closeMenu();
            return;
        }

        const row = magangRows.find(function (item) {
            return String(item.id) === btn.dataset.act;
        });

        if (!row) {
            return;
        }

        closeMenu();
        mn.textContent = '';

        const edit = document.createElement('button');
        edit.type = 'button';
        edit.setAttribute('role', 'menuitem');
        const editIco = ico('edit');
        if (editIco) {
            edit.appendChild(editIco);
        }
        edit.appendChild(document.createTextNode('Edit'));
        edit.addEventListener('click', function () {
            const opener = curBtn;
            closeMenu();
            if (opener) {
                opener.focus();
            }
            openForm(row, opener || btn);
        });

        const del = document.createElement('button');
        del.type = 'button';
        del.className = 'dg';
        del.setAttribute('role', 'menuitem');
        const delIco = ico('hapus');
        if (delIco) {
            del.appendChild(delIco);
        }
        del.appendChild(document.createTextNode('Hapus'));
        del.addEventListener('click', function () {
            const opener = curBtn;
            closeMenu();
            if (opener) {
                opener.focus();
            }
            confirmDelete(row);
        });

        mn.appendChild(edit);
        mn.appendChild(del);
        placeMenu(btn);
        curBtn = btn;
        btn.setAttribute('aria-expanded', 'true');
        edit.focus();
    }

    function lockMain(on) {
        const main = document.getElementById('main');

        if (main) {
            main.style.overflow = on ? 'hidden' : '';
        }
    }

    function openForm(row, opener) {
        lastFocus = opener || document.activeElement;
        editId = row ? row.id : null;
        form.reset();
        clearErrors();

        if (row) {
            titleEl.textContent = 'Edit Data Magang';
            subEl.textContent = 'Perbarui data peserta magang.';
            saveLabel.textContent = 'Simpan Perubahan';
            field('nim').value = row.nim || '';
            field('nama').value = row.nama || '';
            field('email').value = row.email || '';
            field('no_telp').value = row.no_telp || '';
            field('sekolah_universitas').value = row.sekolah_universitas || '';
            field('tanggal_gabung').value = row.tanggal_gabung_iso || '';
            field('tanggal_keluar').value = row.tanggal_keluar_iso || '';
            field('uang_saku').value = row.uang_saku != null ? String(row.uang_saku) : '';
        } else {
            titleEl.textContent = 'Tambah Data Magang';
            subEl.textContent = 'Lengkapi data peserta magang baru.';
            saveLabel.textContent = 'Simpan';
        }

        updateSummary();
        ov.hidden = false;
        lockMain(true);
        field('nim').focus();
    }

    function closeForm(force) {
        if (busy && !force) {
            return;
        }

        ov.hidden = true;
        lockMain(false);
        form.reset();
        clearErrors();
        editId = null;

        if (lastFocus && lastFocus.isConnected && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }

        lastFocus = null;
    }

    function validate() {
        clearErrors();

        const values = {};
        FIELDS.forEach(function (name) {
            values[name] = String(field(name).value || '').trim();
        });

        const errors = {};

        if (!values.nim) {
            errors.nim = 'NIM wajib diisi.';
        }
        if (!values.nama) {
            errors.nama = 'Nama wajib diisi.';
        }
        if (!values.email) {
            errors.email = 'Email wajib diisi.';
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email)) {
            errors.email = 'Format email tidak valid.';
        }
        if (!values.no_telp) {
            errors.no_telp = 'No telpon wajib diisi.';
        }
        if (!values.sekolah_universitas) {
            errors.sekolah_universitas = 'Sekolah/universitas wajib diisi.';
        }
        if (!values.tanggal_gabung) {
            errors.tanggal_gabung = 'Tanggal bergabung wajib diisi.';
        }
        if (!values.tanggal_keluar) {
            errors.tanggal_keluar = 'Tanggal keluar wajib diisi.';
        }
        if (values.tanggal_gabung && values.tanggal_keluar && values.tanggal_keluar < values.tanggal_gabung) {
            errors.tanggal_keluar = 'Tanggal keluar tidak boleh sebelum tanggal bergabung.';
        }
        if (!values.uang_saku) {
            errors.uang_saku = 'Uang saku wajib diisi.';
        } else if (!/^\d+$/.test(values.uang_saku)) {
            errors.uang_saku =
                values.uang_saku.charAt(0) === '-'
                    ? 'Uang saku tidak boleh negatif.'
                    : 'Uang saku harus berupa angka bulat.';
        } else if (Number(values.uang_saku) > 999999999999) {
            errors.uang_saku = 'Uang saku terlalu besar.';
        }

        let firstBad = null;

        FIELDS.forEach(function (name) {
            if (errors[name]) {
                setError(name, errors[name]);
                if (!firstBad) {
                    firstBad = field(name);
                }
            }
        });

        if (firstBad) {
            firstBad.focus();
            return null;
        }

        values.uang_saku = Number(values.uang_saku);

        return values;
    }

    function confirmDelete(row) {
        window.Alert.confirm({
            title: 'Hapus data magang?',
            message:
                'Data magang ' +
                row.nama +
                ' (' +
                row.nim +
                ') akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete(API + '/' + encodeURIComponent(row.id))
                .then(function (res) {
                    setRows(res.data.magang);
                    if (addBtn.isConnected) {
                        addBtn.focus();
                    }
                    window.Alert.success('Data magang ' + row.nama + ' berhasil dihapus.', 'Terhapus');
                })
                .catch(function (err) {
                    window.Alert.error(failMsg(err), 'Gagal menghapus');
                });
        });
    }

    addBtn.addEventListener('click', function () {
        closeMenu();
        openForm(null, addBtn);
    });

    form.querySelectorAll('[data-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeForm();
        });
    });

    ov.addEventListener('click', function (e) {
        if (e.target === ov) {
            closeForm();
        }
    });

    form.addEventListener('input', function (e) {
        const name = e.target && e.target.name;

        if (name && FIELDS.indexOf(name) !== -1) {
            if (e.target.classList.contains('bad')) {
                setError(name, '');
            }

            if (name === 'tanggal_gabung' || name === 'tanggal_keluar') {
                setError('tanggal_gabung', '');
                setError('tanggal_keluar', '');
            }
        }

        updateSummary();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (busy) {
            return;
        }

        const values = validate();

        if (!values) {
            return;
        }

        const id = editId;

        window.Alert.confirm({
            title: id ? 'Simpan perubahan data magang?' : 'Simpan data magang?',
            message: id
                ? 'Data magang ' + values.nama + ' akan diperbarui.'
                : 'Data magang ' + values.nama + ' akan ditambahkan ke daftar.',
            yes: 'Simpan',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            const url = id ? API + '/' + encodeURIComponent(id) : API;
            const request = id
                ? window.axios.put(url, values)
                : window.axios.post(url, values);

            busy = true;
            saveBtn.disabled = true;

            request
                .then(function (res) {
                    const nama = (res.data.intern && res.data.intern.nama) || values.nama;

                    busy = false;
                    saveBtn.disabled = false;
                    setRows(res.data.magang);
                    closeForm(true);
                    const nextFocus = id
                        ? listEl.querySelector('[data-act="' + id + '"]')
                        : addBtn;
                    if (nextFocus) {
                        nextFocus.focus();
                    }
                    window.Alert.success(
                        'Data magang ' + nama + ' berhasil ' + (id ? 'diperbarui.' : 'disimpan.'),
                        id ? 'Diperbarui' : 'Tersimpan',
                    );
                })
                .catch(function (err) {
                    busy = false;
                    saveBtn.disabled = false;
                    showServerErrors(err);
                    window.Alert.error(failMsg(err), 'Gagal menyimpan');
                });
        });
    });

    root.addEventListener('click', function (e) {
        const act = e.target.closest('[data-act]');

        if (act) {
            openMenu(act);
        }
    });

    mn.addEventListener('keydown', function (e) {
        const items = Array.prototype.slice.call(mn.querySelectorAll('button'));

        if (!items.length) {
            return;
        }

        const idx = items.indexOf(document.activeElement);

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            items[(idx + 1) % items.length].focus();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            items[(idx - 1 + items.length) % items.length].focus();
        } else if (e.key === 'Home') {
            e.preventDefault();
            items[0].focus();
        } else if (e.key === 'End') {
            e.preventDefault();
            items[items.length - 1].focus();
        } else if (e.key === 'Escape') {
            e.preventDefault();
            const opener = curBtn;
            closeMenu();
            if (opener) {
                opener.focus();
            }
        } else if (e.key === 'Tab') {
            closeMenu();
        }
    });

    document.addEventListener('click', function (e) {
        if (!root.isConnected || mn.hidden) {
            return;
        }

        if (e.target.closest('#kt-mn') || e.target.closest('[data-act]')) {
            return;
        }

        closeMenu();
    });

    document.addEventListener('keydown', function (e) {
        if (!root.isConnected || document.querySelector('.alert-ov')) {
            return;
        }

        if (e.key === 'Escape' && !mn.hidden) {
            const opener = curBtn;
            closeMenu();
            if (opener) {
                opener.focus();
            }
        }

        if (ov.hidden) {
            return;
        }

        if (e.key === 'Escape') {
            e.preventDefault();
            closeForm();
            return;
        }

        if (e.key !== 'Tab') {
            return;
        }

        const items = Array.prototype.slice
            .call(form.querySelectorAll('button, input, select, textarea, a[href]'))
            .filter(function (node) {
                return !node.disabled && node.offsetParent !== null;
            });

        if (!items.length) {
            return;
        }

        const idx = items.indexOf(document.activeElement);

        if (e.shiftKey && idx <= 0) {
            e.preventDefault();
            items[items.length - 1].focus();
        } else if (!e.shiftKey && idx === items.length - 1) {
            e.preventDefault();
            items[0].focus();
        } else if (idx === -1) {
            e.preventDefault();
            items[0].focus();
        }
    });

    window.addEventListener('resize', closeMenu);
    window.addEventListener('scroll', closeMenu, true);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDataKontrakPegawai);
} else {
    initDataKontrakPegawai();
}

document.addEventListener('livewire:navigated', initDataKontrakPegawai);
