// Konfigurasi tab yang datanya dikelola lewat modal (magang dan outsourcing).
const KT_CRUD = [
    {
        key: 'magang',
        api: '/api/data-pegawai/magang',
        noun: 'magang',
        identity: 'nim',
        title: 'Data Magang',
        subAdd: 'Lengkapi data peserta magang baru.',
        subEdit: 'Perbarui data peserta magang.',
        summary: true,
        fields: [
            { name: 'nim', label: 'NIM' },
            { name: 'nama', label: 'Nama' },
            { name: 'email', label: 'Email', email: true },
            { name: 'no_telp', label: 'No Telpon' },
            { name: 'departemen', label: 'Departemen' },
            { name: 'divisi', label: 'Divisi' },
            { name: 'status', label: 'Status' },
            { name: 'sekolah_universitas', label: 'Sekolah/universitas' },
            { name: 'tanggal_gabung', label: 'Tanggal bergabung', date: true },
            { name: 'tanggal_keluar', label: 'Tanggal keluar', date: true, after: 'tanggal_gabung' },
            { name: 'uang_saku', label: 'Uang saku', int: true, max: 999999999999 },
        ],
        card: [
            ['NIM', 'nim', 'num'],
            ['Email', 'email', 'kt-email'],
            ['No Telpon', 'no_telp', 'num'],
            ['Departemen', 'departemen', ''],
            ['Divisi', 'divisi', ''],
            ['Sekolah/Universitas', 'sekolah_universitas', ''],
            ['Tanggal Bergabung', 'tanggal_bergabung', 'num'],
            ['Tanggal Keluar', 'tanggal_keluar', 'num'],
            ['Durasi Magang', 'durasi_magang', 'num'],
            ['Sisa Waktu Magang', 'sisa_waktu_magang', 'num'],
            ['Uang Saku', 'uang_saku_format', 'num'],
        ],
    },
    {
        key: 'outsourcing',
        api: '/api/data-pegawai/outsourcing',
        noun: 'outsourcing',
        identity: 'no_ktp',
        title: 'Data Outsourcing',
        subAdd: 'Lengkapi data karyawan outsourcing baru.',
        subEdit: 'Perbarui data karyawan outsourcing.',
        summary: false,
        fields: [
            { name: 'no_ktp', label: 'No KTP' },
            { name: 'nama', label: 'Nama' },
            { name: 'email', label: 'Email', email: true },
            { name: 'no_telp', label: 'No Telpon' },
            { name: 'departemen', label: 'Departemen' },
            { name: 'divisi', label: 'Divisi' },
            { name: 'status', label: 'Status' },
        ],
        card: [
            ['No KTP', 'no_ktp', 'num'],
            ['Email', 'email', 'kt-email'],
            ['No Telpon', 'no_telp', 'num'],
            ['Departemen', 'departemen', ''],
            ['Divisi', 'divisi', ''],
        ],
    },
];

const initializedKontrakRoots = new WeakSet();

function initDataKontrakPegawai() {
    const root = document.getElementById('data-kontrak-pegawai');

    if (!root || initializedKontrakRoots.has(root)) {
        return;
    }

    initializedKontrakRoots.add(root);

    initKontrakTabs(root);
    initKontrakSearchAndExport(root);
    initKontrakCrud(root);
}

function applyKontrakSearch(root, key) {
    const panel = root.querySelector('[data-kpanel="' + key + '"]');

    if (!panel) {
        return;
    }

    const input = panel.querySelector('[data-ksearch="' + key + '"]');
    const list = panel.querySelector('[data-klist="' + key + '"]');
    const empty = panel.querySelector('[data-kempty="' + key + '"]');
    const count = panel.querySelector('[data-kcount="' + key + '"]');
    const query = (input ? input.value : '').trim().toLowerCase();
    const cards = list ? Array.prototype.slice.call(list.querySelectorAll('.kt-card')) : [];
    let visible = 0;

    cards.forEach(function (card) {
        const match = !query || card.textContent.toLowerCase().indexOf(query) !== -1;

        card.hidden = !match;

        if (match) {
            visible++;
        }
    });

    if (count) {
        count.textContent = String(visible);
    }

    if (list) {
        list.hidden = visible === 0;
    }

    if (empty) {
        empty.hidden = visible > 0;
        empty.textContent =
            cards.length > 0 && visible === 0
                ? 'Tidak ada data yang cocok dengan pencarian.'
                : empty.dataset.empty || '';
    }
}

function initKontrakSearchAndExport(root) {
    root.addEventListener('input', function (e) {
        const input = e.target.closest('[data-ksearch]');

        if (input) {
            applyKontrakSearch(root, input.dataset.ksearch);
        }
    });

    root.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-kexport]');

        if (!btn) {
            return;
        }

        const key = btn.dataset.kexport;
        const input = root.querySelector('[data-ksearch="' + key + '"]');
        const params = new URLSearchParams({ tab: key });
        const search = input ? input.value.trim() : '';

        if (search) {
            params.set('search', search);
        }

        window.location.href = '/api/data-pegawai/kontrak/export?' + params.toString();
    });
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

function initKontrakCrud(root) {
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

    if (!mn || !ov || !form || !titleEl || !subEl || !saveBtn || !saveLabel) {
        return;
    }

    const items = [];

    KT_CRUD.forEach(function (cfg) {
        const item = {
            cfg: cfg,
            rows: [],
            add: document.getElementById('kt-' + cfg.key + '-add'),
            list: document.getElementById('kt-' + cfg.key + '-list'),
            empty: document.getElementById('kt-' + cfg.key + '-empty'),
            count: document.getElementById('kt-' + cfg.key + '-count'),
        };

        if (!item.add || !item.list || !item.empty || !item.count) {
            return;
        }

        try {
            item.rows =
                JSON.parse(document.getElementById('kt-' + cfg.key + '-data').textContent || '[]') || [];
        } catch (e) {
            item.rows = [];
        }

        items.push(item);
    });

    if (!items.length) {
        return;
    }

    let divisiMap = {};

    try {
        divisiMap = JSON.parse(document.getElementById('kt-divisi-map').textContent || '{}') || {};
    } catch (e) {
        divisiMap = {};
    }

    function fillDivisi(departemen, selected) {
        const select = field('divisi');
        const items = Object.prototype.hasOwnProperty.call(divisiMap, departemen) ? divisiMap[departemen] : [];
        const pilihan = selected || '';

        select.textContent = '';
        select.appendChild(
            new Option(departemen && !items.length && !pilihan ? 'Belum ada divisi' : '--Pilih--', ''),
        );

        items.forEach(function (nama) {
            select.appendChild(new Option(nama, nama));
        });

        // Nilai lama di luar master tetap dipertahankan agar tidak hilang saat disimpan.
        if (pilihan && items.indexOf(pilihan) === -1) {
            select.appendChild(new Option(pilihan, pilihan));
        }

        select.value = pilihan;
    }

    function setSelectValue(select, value) {
        const v = value == null ? '' : String(value);

        if (
            v &&
            !Array.prototype.some.call(select.options, function (o) {
                return o.value === v;
            })
        ) {
            const extra = new Option(v, v);
            extra.dataset.extra = '1';
            select.appendChild(extra);
        }

        select.value = v;
    }

    let curBtn = null;
    let active = null;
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
        if (!active || !active.cfg.summary || !durasiEl || !sisaEl || !sakuEl) {
            return;
        }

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

    function clearErrors(cfg) {
        cfg.fields.forEach(function (f) {
            setError(f.name, '');
        });
    }

    function failMsg(err) {
        const errors = err && err.response && err.response.data && err.response.data.errors;
        const first = errors ? Object.keys(errors)[0] : null;

        return first
            ? errors[first][0]
            : (err && err.response && err.response.data && err.response.data.message) || 'Data gagal diproses.';
    }

    function showServerErrors(cfg, err) {
        const errors = err && err.response && err.response.data && err.response.data.errors;

        if (!errors) {
            return;
        }

        cfg.fields.forEach(function (f) {
            if (errors[f.name] && errors[f.name][0]) {
                setError(f.name, errors[f.name][0]);
            }
        });
    }

    function buildCard(item, row) {
        const card = document.createElement('article');
        card.className = 'kt-card';

        const head = document.createElement('div');
        head.className = 'kt-card-h';

        const ident = document.createElement('span');
        ident.className = 'kt-card-id';
        ident.appendChild(textEl('span', 'kt-name', row.nama));
        ident.appendChild(textEl('span', 'bdg' + (row.aktif ? ' ok' : ''), row.status || '-'));
        head.appendChild(ident);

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

        item.cfg.card.forEach(function (entry) {
            const wrap = document.createElement('div');
            wrap.appendChild(textEl('dt', '', entry[0]));
            wrap.appendChild(textEl('dd', entry[2], row[entry[1]] || '-'));
            dl.appendChild(wrap);
        });

        card.appendChild(dl);

        return card;
    }

    function render(item) {
        const hasRows = item.rows.length > 0;

        item.count.textContent = String(item.rows.length);
        item.list.hidden = !hasRows;
        item.empty.hidden = hasRows;
        item.list.textContent = '';

        if (!hasRows) {
            return;
        }

        item.rows.forEach(function (row) {
            item.list.appendChild(buildCard(item, row));
        });

        applyKontrakSearch(root, item.cfg.key);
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

    function openMenu(item, btn) {
        if (curBtn === btn) {
            closeMenu();
            return;
        }

        const row = item.rows.find(function (r) {
            return String(r.id) === btn.dataset.act;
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
            openForm(item, row, opener || btn);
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
            confirmDelete(item, row, opener || btn);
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

    function openForm(item, row, opener) {
        const cfg = item.cfg;

        lastFocus = opener || document.activeElement;
        active = item;
        editId = row ? row.id : null;
        form.reset();
        clearErrors(cfg);
        form.querySelectorAll('select option[data-extra]').forEach(function (option) {
            option.remove();
        });

        form.querySelectorAll('[data-entity]').forEach(function (node) {
            node.hidden = node.dataset.entity !== cfg.key;
        });

        if (row) {
            titleEl.textContent = 'Edit ' + cfg.title;
            subEl.textContent = cfg.subEdit;
            saveLabel.textContent = 'Simpan Perubahan';
            cfg.fields.forEach(function (f) {
                const input = field(f.name);
                const value = input.type === 'date' ? row[f.name + '_iso'] : row[f.name];

                if (input.tagName === 'SELECT') {
                    setSelectValue(input, value);
                } else {
                    input.value = value != null ? String(value) : '';
                }
            });
        } else {
            titleEl.textContent = 'Tambah ' + cfg.title;
            subEl.textContent = cfg.subAdd;
            saveLabel.textContent = 'Simpan';
        }

        fillDivisi(field('departemen').value, field('divisi').value);
        updateSummary();
        ov.hidden = false;
        lockMain(true);
        field(cfg.fields[0].name).focus();
    }

    function closeForm(force) {
        if (busy && !force) {
            return;
        }

        ov.hidden = true;
        lockMain(false);
        form.reset();
        if (active) {
            clearErrors(active.cfg);
        }
        active = null;
        editId = null;

        if (lastFocus && lastFocus.isConnected && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }

        lastFocus = null;
    }

    function validate(cfg) {
        clearErrors(cfg);

        const values = {};
        const errors = {};

        cfg.fields.forEach(function (f) {
            const v = String(field(f.name).value || '').trim();

            values[f.name] = v;

            if (!v) {
                errors[f.name] = f.label + ' wajib diisi.';
            } else if (f.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
                errors[f.name] = 'Format email tidak valid.';
            } else if (f.date && !parseDate(v)) {
                errors[f.name] = f.label + ' tidak valid.';
            } else if (f.after && values[f.after] && v < values[f.after]) {
                const other = cfg.fields.find(function (x) {
                    return x.name === f.after;
                });

                errors[f.name] =
                    f.label + ' tidak boleh sebelum ' + (other ? other.label.toLowerCase() : f.after) + '.';
            } else if (f.int && !/^\d+$/.test(v)) {
                errors[f.name] =
                    v.charAt(0) === '-'
                        ? f.label + ' tidak boleh negatif.'
                        : f.label + ' harus berupa angka bulat.';
            } else if (f.int && f.max && Number(v) > f.max) {
                errors[f.name] = f.label + ' terlalu besar.';
            }
        });

        let firstBad = null;

        cfg.fields.forEach(function (f) {
            if (errors[f.name]) {
                setError(f.name, errors[f.name]);
                if (!firstBad) {
                    firstBad = field(f.name);
                }
            }
        });

        if (firstBad) {
            firstBad.focus();
            return null;
        }

        cfg.fields.forEach(function (f) {
            if (f.int) {
                values[f.name] = Number(values[f.name]);
            }
        });

        return values;
    }

    function confirmDelete(item, row, opener) {
        const cfg = item.cfg;

        window.Alert.confirm({
            title: 'Hapus data ' + cfg.noun + '?',
            message:
                'Data ' +
                cfg.noun +
                ' ' +
                row.nama +
                ' (' +
                row[cfg.identity] +
                ') akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete(cfg.api + '/' + encodeURIComponent(row.id))
                .then(function (res) {
                    item.rows = res.data[cfg.key] || [];
                    render(item);
                    const next = opener.isConnected ? opener : item.add;
                    if (next && next.isConnected) {
                        next.focus();
                    }
                    window.Alert.success('Data ' + cfg.noun + ' ' + row.nama + ' berhasil dihapus.', 'Terhapus');
                })
                .catch(function (err) {
                    window.Alert.error(failMsg(err), 'Gagal menghapus');
                });
        });
    }

    items.forEach(function (item) {
        item.add.addEventListener('click', function () {
            closeMenu();
            openForm(item, null, item.add);
        });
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

        if (name && active) {
            if (e.target.classList.contains('bad')) {
                setError(name, '');
            }

            if (name === 'tanggal_gabung' || name === 'tanggal_keluar') {
                setError('tanggal_gabung', '');
                setError('tanggal_keluar', '');
            }

            if (name === 'departemen') {
                fillDivisi(e.target.value, '');
                setError('divisi', '');
            }
        }

        updateSummary();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (busy || !active) {
            return;
        }

        const item = active;
        const cfg = item.cfg;
        const values = validate(cfg);

        if (!values) {
            return;
        }

        const id = editId;

        window.Alert.confirm({
            title: (id ? 'Simpan perubahan data ' : 'Simpan data ') + cfg.noun + '?',
            message: id
                ? 'Data ' + cfg.noun + ' ' + values.nama + ' akan diperbarui.'
                : 'Data ' + cfg.noun + ' ' + values.nama + ' akan ditambahkan ke daftar.',
            yes: 'Simpan',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            const url = id ? cfg.api + '/' + encodeURIComponent(id) : cfg.api;
            const request = id
                ? window.axios.put(url, values)
                : window.axios.post(url, values);

            busy = true;
            saveBtn.disabled = true;

            request
                .then(function (res) {
                    busy = false;
                    saveBtn.disabled = false;
                    item.rows = res.data[cfg.key] || [];
                    render(item);
                    closeForm(true);
                    const next = id
                        ? item.list.querySelector('[data-act="' + id + '"]')
                        : item.add;
                    if (next && next.isConnected) {
                        next.focus();
                    }
                    window.Alert.success(
                        'Data ' + cfg.noun + ' ' + values.nama + ' berhasil ' + (id ? 'diperbarui.' : 'disimpan.'),
                        id ? 'Diperbarui' : 'Tersimpan',
                    );
                })
                .catch(function (err) {
                    busy = false;
                    saveBtn.disabled = false;
                    showServerErrors(cfg, err);
                    window.Alert.error(failMsg(err), 'Gagal menyimpan');
                });
        });
    });

    root.addEventListener('click', function (e) {
        const act = e.target.closest('[data-act]');

        if (!act) {
            return;
        }

        const item = items.find(function (it) {
            return it.list.contains(act);
        });

        if (item) {
            openMenu(item, act);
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

        const focusables = Array.prototype.slice
            .call(form.querySelectorAll('button, input, select, textarea, a[href]'))
            .filter(function (node) {
                return !node.disabled && node.offsetParent !== null;
            });

        if (!focusables.length) {
            return;
        }

        const idx = focusables.indexOf(document.activeElement);

        if (e.shiftKey && idx <= 0) {
            e.preventDefault();
            focusables[focusables.length - 1].focus();
        } else if (!e.shiftKey && idx === focusables.length - 1) {
            e.preventDefault();
            focusables[0].focus();
        } else if (idx === -1) {
            e.preventDefault();
            focusables[0].focus();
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
