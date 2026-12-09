// Picker Faskes Tingkat I dipakai halaman profil data pribadi dan wizard tambah pegawai.
export function initFaskesPicker(root, options) {
    const detail = root.querySelector('.fk'),
        pick = root.querySelector('.fk-pick'),
        modal = root.querySelector('.pk');

    if (!detail || !pick || !modal) {
        return null;
    }

    options = options || {};

    const q = modal.querySelector('#fkq'),
        prov = modal.querySelector('#fkp'),
        city = modal.querySelector('#fkk'),
        info = modal.querySelector('#fkinfo'),
        list = modal.querySelector('#fkl'),
        del = detail.querySelector('[data-fk-del]'),
        inputs = {};

    Array.prototype.forEach.call(detail.querySelectorAll('[data-fk-field]'), function (el) {
        inputs[el.dataset.fkField] = el;
    });

    let items = {},
        timer = null,
        seq = 0,
        optsLoaded = false;

    function each(fn) {
        Object.keys(inputs).forEach(function (key) {
            fn(inputs[key], key);
        });
    }

    function hasValue() {
        return Object.keys(inputs).some(function (key) {
            return inputs[key].value.trim() !== '';
        });
    }

    function refresh() {
        const has = hasValue();

        detail.hidden = !has;
        pick.hidden = has;
    }

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    function close() {
        modal.hidden = true;
        clearTimeout(timer);
    }

    function select(el, values, all) {
        el.innerHTML = '';

        const first = document.createElement('option');

        first.value = '';
        first.textContent = all;
        el.appendChild(first);

        (values || []).forEach(function (value) {
            const opt = document.createElement('option');

            opt.value = value;
            opt.textContent = value;
            el.appendChild(opt);
        });
    }

    function view(rows, meta) {
        const total = meta.total || 0,
            shown = rows.length;

        items = {};
        list.innerHTML = '';
        info.textContent =
            shown < total
                ? 'Menampilkan ' + shown + ' dari ' + total + ' faskes. Perjelas pencarian untuk melihat hasil lain.'
                : 'Menampilkan ' + shown + ' faskes.';

        if (!shown) {
            list.innerHTML = '<p class="pk-e">Faskes tidak ditemukan.</p>';
            return;
        }

        rows.forEach(function (item) {
            items[item.id] = item;

            const row = document.createElement('button'),
                metaParts = [item.kantor_cabang, item.kabupaten_kota, item.nama_provinsi].filter(Boolean);

            row.type = 'button';
            row.className = 'pk-r';
            row.dataset.id = item.id;
            row.innerHTML =
                '<b>' + esc(item.nama_ppk || '-') + '</b>' +
                (item.alamat_ppk ? '<span class="pk-ra">' + esc(item.alamat_ppk) + '</span>' : '') +
                '<span class="pk-rm">Kode PPK: ' + esc(item.kode_ppk || '-') +
                (metaParts.length ? ' · ' + esc(metaParts.join(' · ')) : '') +
                '</span>';
            list.appendChild(row);
        });
    }

    function search() {
        const run = ++seq;

        window.axios
            .get('/api/profil/faskes', {
                params: {
                    search: q.value.trim(),
                    provinsi: prov.value,
                    kabupaten: city.value,
                },
            })
            .then(function (res) {
                if (run === seq) {
                    view(res.data.data || [], res.data.meta || {});
                }
            })
            .catch(function () {
                if (run === seq) {
                    items = {};
                    info.textContent = '';
                    list.innerHTML = '<p class="pk-e">Gagal memuat data faskes.</p>';
                }
            });
    }

    function open() {
        if (options.onOpen) {
            options.onOpen();
        }

        q.value = '';
        prov.value = '';
        city.value = '';
        city.disabled = true;
        select(city, [], 'Pilih provinsi dulu');
        items = {};
        list.innerHTML = '';
        info.textContent = 'Memuat…';
        modal.hidden = false;
        q.focus();

        if (optsLoaded) {
            search();
            return;
        }

        window.axios
            .get('/api/profil/faskes/options')
            .then(function (res) {
                optsLoaded = true;
                select(prov, res.data.provinsi, 'Semua Provinsi');
                search();
            })
            .catch(search);
    }

    function clear() {
        each(function (el) {
            el.value = '';
        });
        refresh();

        if (options.onCleared) {
            options.onCleared();
        }
    }

    pick.onclick = open;

    if (del) {
        del.onclick = clear;
    }

    q.addEventListener('input', function () {
        info.textContent = 'Mencari…';
        clearTimeout(timer);
        timer = setTimeout(search, 300);
    });

    q.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(timer);
            search();
        }
    });

    prov.onchange = function () {
        const value = prov.value;

        city.disabled = !value;
        select(city, [], value ? 'Memuat…' : 'Pilih provinsi dulu');

        if (value) {
            window.axios
                .get('/api/profil/faskes/options', { params: { provinsi: value } })
                .then(function (res) {
                    select(city, res.data.kabupaten, 'Semua Kabupaten/Kota');
                });
        }

        search();
    };

    city.onchange = search;

    list.addEventListener('click', function (e) {
        const row = e.target.closest('.pk-r'),
            item = row && items[row.dataset.id];

        if (!item) {
            return;
        }

        each(function (el, key) {
            el.value = item[key] || '';
        });
        refresh();
        close();

        if (options.onPicked) {
            options.onPicked(item);
        }
    });

    Array.prototype.forEach.call(modal.querySelectorAll('[data-fk-close]'), function (btn) {
        btn.onclick = close;
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            close();
        }
    });

    modal.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            close();
        }
    });

    return {
        refresh: refresh,
        hasValue: hasValue,
        setEditable: function (on) {
            if (del) {
                del.disabled = !on;
            }
        },
    };
}
