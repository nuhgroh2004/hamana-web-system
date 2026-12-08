const initializedRoots = new WeakSet();

function initProfilDataPribadi() {
    const root = document.getElementById('profil-data-pribadi');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    const params = {};
    const nik = new URLSearchParams(window.location.search).get('nik');

    if (nik) {
        params.nik = nik;
    }

    // Kolom kepegawaian hanya bisa diubah dengan izin edit-data-kepegawaian.
    var KEPEGAWAIAN = ['nik', 'jabatan', 'status_pegawai', 'departemen', 'tgl_gabung', 'tgl_keluar', 'ktp', 'npwp', 'code_pajak', 'code_nikah', 'code_status'],
        lockKepegawaian = root.dataset.lockKepegawaian === '1';

    var FK_FIELDS = [
        ['nama_provinsi', 'faskes_provinsi'],
        ['kantor_regional', 'faskes_kantor_regional'],
        ['kantor_cabang', 'faskes_kantor_cabang'],
        ['kabupaten_kota', 'faskes_kabupaten_kota'],
        ['kode_ppk', 'faskes_kode_ppk'],
        ['nama_ppk', 'faskes_nama_ppk'],
        ['alamat_ppk', 'faskes_alamat_ppk'],
        ['telp_ppk', 'faskes_telp_ppk'],
    ];

    var f = document.getElementById('f'),
        bar = document.getElementById('bar'),
        editBtn = document.getElementById('edit'),
        phbtn = document.getElementById('phbtn'),
        phimg = document.getElementById('phimg'),
        av = document.getElementById('av'),
        fkdel = document.getElementById('fkdel'),
        fksel = document.getElementById('fksel'),
        fkpick = document.getElementById('fkpick'),
        toast = document.getElementById('toast'),
        editing = false,
        last = {},
        state = { faskes: false, photo: '' };

    // avatar piksel bawaan
    (function () {
        var p = ['01010', '11111', '01110', '11011', '01010'],
            h = '<rect width="5" height="5" fill="#fbeaf5"/>';

        p.forEach(function (r, y) {
            for (var x = 0; x < 5; x += 1) {
                if (r[x] === '1') {
                    h += '<rect x="' + x + '" y="' + y + '" width="1" height="1" fill="' + ((x + y) % 2 ? '#e279bd' : '#d65aab') + '"/>';
                }
            }
        });

        av.innerHTML = h;
    })();

    function fields() {
        return Array.prototype.slice.call(f.querySelectorAll('.fld'));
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

        if (first) {
            say(errors[first][0]);
            return;
        }

        say((e && e.response && e.response.data && e.response.data.message) || 'Data gagal disimpan.');
    }

    function apply(d) {
        last = d || {};

        fields().forEach(function (el) {
            el.value = d[el.id] == null ? '' : d[el.id];
            el.classList.remove('bad');
        });

        f.querySelectorAll('input[name="gender"]').forEach(function (r) {
            r.checked = d.gender === r.value;
        });

        state.faskes = d.faskes_terpilih === true;
        state.photo = d.photo_url || '';
        showFaskes();
        showPhoto();
        head();
    }

    function hasFaskes() {
        return FK_FIELDS.some(function (pair) {
            return document.getElementById(pair[1]).value.trim() !== '';
        });
    }

    function collect() {
        var d = {};

        fields().forEach(function (el) {
            d[el.id] = el.value.trim();
        });

        ['code_pajak', 'code_nikah', 'code_status'].forEach(function (k) {
            d[k] = (d[k] || '').toUpperCase();
        });

        var g = f.querySelector('input[name="gender"]:checked');

        d.gender = g ? g.value : '';
        d.faskes_terpilih = state.faskes || hasFaskes();
        return d;
    }

    function showFaskes() {
        var has = hasFaskes();

        fksel.hidden = !has;
        fkpick.hidden = has;
    }

    function showPhoto() {
        if (state.photo) {
            phimg.src = state.photo;
            phimg.hidden = false;
            av.style.display = 'none';
        } else {
            phimg.hidden = true;
            av.style.display = '';
        }
    }

    function head() {
        document.getElementById('nm').textContent = document.getElementById('nama').value.trim() || 'Karyawan HWI';

        var sub = [document.getElementById('jabatan').value, document.getElementById('departemen').value.trim()]
                .filter(Boolean)
                .join(' · '),
            s = document.getElementById('sub');

        s.textContent = sub;
        s.hidden = !sub;
    }

    function mode(on) {
        editing = on;
        f.classList.toggle('view', !on);
        fields().forEach(function (el) {
            el.disabled = !on;
            el.placeholder = on ? '' : '-';
        });
        f.querySelectorAll('input[name="gender"]').forEach(function (r) {
            r.disabled = !on;
        });
        if (lockKepegawaian) {
            KEPEGAWAIAN.forEach(function (id) {
                var el = document.getElementById(id);

                el.disabled = true;
                el.classList.add('lock');
                el.title = 'Butuh hak akses Edit Data Kepegawaian.';
            });
        }
        fkdel.disabled = !on;
        bar.hidden = !on;
        editBtn.hidden = on;
        phbtn.hidden = !on;
        showFaskes();
    }

    function load() {
        window.axios
            .get('/api/profil/data-pribadi', { params: params })
            .then(function (res) {
                apply(res.data);
                mode(false);
            })
            .catch(fail);
    }

    editBtn.onclick = function () {
        mode(true);
        document.getElementById('nik').focus();
    };

    document.getElementById('cancel').onclick = function () {
        apply(last);
        mode(false);
    };

    fkdel.onclick = function () {
        FK_FIELDS.forEach(function (pair) {
            document.getElementById(pair[1]).value = '';
        });

        state.faskes = false;
        showFaskes();
    };

    // ---- pilih faskes ----
    var fkm = document.getElementById('fkm'),
        fkq = document.getElementById('fkq'),
        fkp = document.getElementById('fkp'),
        fkk = document.getElementById('fkk'),
        fkinfo = document.getElementById('fkinfo'),
        fkl = document.getElementById('fkl'),
        fkItems = {},
        fkTimer = null,
        fkSeq = 0,
        fkOptsLoaded = false;

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    function fkClose() {
        fkm.hidden = true;
        clearTimeout(fkTimer);
    }

    function fkOptions(provinsi) {
        return window.axios.get('/api/profil/faskes/options', {
            params: provinsi ? { provinsi: provinsi } : {},
        });
    }

    function fkSelect(el, items, all) {
        el.innerHTML = '';

        var first = document.createElement('option');

        first.value = '';
        first.textContent = all;
        el.appendChild(first);

        (items || []).forEach(function (value) {
            var opt = document.createElement('option');

            opt.value = value;
            opt.textContent = value;
            el.appendChild(opt);
        });
    }

    function fkView(list, meta) {
        var total = meta.total || 0,
            shown = list.length;

        fkItems = {};
        fkl.innerHTML = '';
        fkinfo.textContent =
            shown < total
                ? 'Menampilkan ' + shown + ' dari ' + total + ' faskes. Perjelas pencarian untuk melihat hasil lain.'
                : 'Menampilkan ' + shown + ' faskes.';

        if (!shown) {
            fkl.innerHTML = '<p class="pk-e">Faskes tidak ditemukan.</p>';
            return;
        }

        list.forEach(function (item) {
            fkItems[item.id] = item;

            var row = document.createElement('button'),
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
            fkl.appendChild(row);
        });
    }

    function fkSearch() {
        var seq = ++fkSeq;

        window.axios
            .get('/api/profil/faskes', {
                params: {
                    search: fkq.value.trim(),
                    provinsi: fkp.value,
                    kabupaten: fkk.value,
                },
            })
            .then(function (res) {
                if (seq === fkSeq) {
                    fkView(res.data.data || [], res.data.meta || {});
                }
            })
            .catch(function () {
                if (seq === fkSeq) {
                    fkItems = {};
                    fkinfo.textContent = '';
                    fkl.innerHTML = '<p class="pk-e">Gagal memuat data faskes.</p>';
                }
            });
    }

    fkpick.onclick = function () {
        if (!editing) {
            mode(true);
        }

        fkq.value = '';
        fkp.value = '';
        fkk.value = '';
        fkk.disabled = true;
        fkSelect(fkk, [], 'Pilih provinsi dulu');
        fkItems = {};
        fkl.innerHTML = '';
        fkinfo.textContent = 'Memuat…';
        fkm.hidden = false;
        fkq.focus();

        if (fkOptsLoaded) {
            fkSearch();
            return;
        }

        fkOptions()
            .then(function (res) {
                fkOptsLoaded = true;
                fkSelect(fkp, res.data.provinsi, 'Semua Provinsi');
                fkSearch();
            })
            .catch(fkSearch);
    };

    fkq.addEventListener('input', function () {
        fkinfo.textContent = 'Mencari…';
        clearTimeout(fkTimer);
        fkTimer = setTimeout(fkSearch, 300);
    });

    fkq.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(fkTimer);
            fkSearch();
        }
    });

    fkp.onchange = function () {
        var provinsi = fkp.value;

        fkk.disabled = !provinsi;
        fkSelect(fkk, [], provinsi ? 'Memuat…' : 'Pilih provinsi dulu');

        if (provinsi) {
            fkOptions(provinsi).then(function (res) {
                fkSelect(fkk, res.data.kabupaten, 'Semua Kabupaten/Kota');
            });
        }

        fkSearch();
    };

    fkk.onchange = fkSearch;

    fkl.addEventListener('click', function (e) {
        var row = e.target.closest('.pk-r'),
            item = row && fkItems[row.dataset.id];

        if (!item) {
            return;
        }

        FK_FIELDS.forEach(function (pair) {
            document.getElementById(pair[1]).value = item[pair[0]] || '';
        });

        state.faskes = true;
        showFaskes();
        fkClose();
        say('Faskes berhasil dipilih.');
    });

    document.getElementById('fkclose').onclick = fkClose;
    document.getElementById('fktutup').onclick = fkClose;

    fkm.addEventListener('click', function (e) {
        if (e.target === fkm) {
            fkClose();
        }
    });

    fkm.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            fkClose();
        }
    });

    f.addEventListener('input', function (e) {
        e.target.classList.remove('bad');
        head();
    });

    document.getElementById('phfile').onchange = function () {
        var file = this.files[0];

        if (!file) {
            return;
        }

        var body = new FormData();
        body.append('photo', file);

        window.axios
            .post('/api/profil/data-pribadi/photo', body, { params: params })
            .then(function (res) {
                state.photo = res.data.photo_url || '';
                showPhoto();
                say('Foto profil berhasil diperbarui.');
            })
            .catch(fail);
    };

    f.addEventListener('submit', function (e) {
        e.preventDefault();

        var first = null;

        fields().forEach(function (el) {
            if (el.disabled) {
                el.classList.remove('bad');
                return;
            }

            var v = el.value.trim(),
                bad = el.required && !v;

            if (el.type === 'email' && v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
                bad = true;
            }

            el.classList.toggle('bad', bad);

            if (bad && !first) {
                first = el;
            }
        });

        if (first) {
            say('Lengkapi kolom bertanda * dengan benar.');
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            first.focus();
            return;
        }

        window.axios
            .put('/api/profil/data-pribadi', collect(), { params: params })
            .then(function (res) {
                apply(res.data);
                mode(false);
                window.scrollTo({ top: 0, behavior: 'smooth' });
                say('Profil berhasil disimpan.');
            })
            .catch(fail);
    });

    load();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProfilDataPribadi);
} else {
    initProfilDataPribadi();
}

document.addEventListener('livewire:navigated', initProfilDataPribadi);
