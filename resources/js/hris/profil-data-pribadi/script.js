import { initFaskesPicker } from '../faskes-picker';
import { initSearchableSelect } from '../searchable-select';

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
    var KEPEGAWAIAN = ['nik', 'jabatan', 'tingkat', 'status_pegawai', 'durasi_pkwt', 'departemen', 'divisi', 'tgl_gabung', 'tgl_keluar', 'ktp', 'npwp', 'code_pajak', 'code_nikah', 'code_status'],
        lockKepegawaian = root.dataset.lockKepegawaian === '1';

    var f = document.getElementById('f'),
        bar = document.getElementById('bar'),
        editBtn = document.getElementById('edit'),
        phbtn = document.getElementById('phbtn'),
        phimg = document.getElementById('phimg'),
        av = document.getElementById('av'),
        toast = document.getElementById('toast'),
        departemenSel = document.getElementById('departemen'),
        divisiSel = document.getElementById('divisi'),
        editing = false,
        last = {},
        initialNode = root.querySelector('[data-profile-initial]'),
        state = { faskes: false, photo: '', divisiMap: {} };

    var faskesPicker = initFaskesPicker(root, {
        onOpen: function () {
            if (!editing) {
                mode(true);
            }
        },
        onPicked: function () {
            state.faskes = true;
            say(t('Faskes berhasil dipilih.'));
        },
        onCleared: function () {
            state.faskes = false;
        },
    });

    var tingkatSel = document.getElementById('tingkat'),
        tingkatPicker = initSearchableSelect(tingkatSel);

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
        return Array.prototype.slice.call(f.querySelectorAll('input.fld, select.fld, textarea.fld'));
    }

    function say(m) {
        toast.textContent = m;
        toast.classList.add('on');
        clearTimeout(say.t);
        say.t = setTimeout(function () {
            toast.classList.remove('on');
        }, 2600);
    }

    function failMsg(e) {
        var errors = e && e.response && e.response.data && e.response.data.errors,
            first = errors ? Object.keys(errors)[0] : null;

        return first
            ? errors[first][0]
            : (e && e.response && e.response.data && e.response.data.message) || t('Data gagal disimpan.');
    }

    function fail(e) {
        say(failMsg(e));
    }

    // Divisi hanya menampilkan pilihan milik departemen yang sedang dipilih.
    function fillDivisi(departemen, value) {
        var items = state.divisiMap[departemen] || [],
            pilihan = value || '',
            kosong = document.createElement('option');

        divisiSel.innerHTML = '';
        kosong.value = '';
        kosong.textContent = departemen && !items.length ? t('Belum ada divisi') : t('--Pilih--');
        divisiSel.appendChild(kosong);

        items.forEach(function (nama) {
            var opt = document.createElement('option');

            opt.value = nama;
            opt.textContent = nama;
            divisiSel.appendChild(opt);
        });

        divisiSel.value = items.indexOf(pilihan) === -1 ? '' : pilihan;
    }

    function apply(d) {
        last = d || {};

        fields().forEach(function (el) {
            var v = d[el.id] == null ? '' : d[el.id];

            // Nilai lama di luar master tetap dipertahankan agar tidak hilang saat disimpan.
            if (
                el.tagName === 'SELECT' &&
                v !== '' &&
                !Array.from(el.options).some(function (option) {
                    return option.value === String(v);
                })
            ) {
                el.add(new Option(v, v));
            }

            el.value = v;
            el.classList.remove('bad');
        });

        if (departemenSel.selectedIndex === -1) {
            departemenSel.value = '';
        }

        fillDivisi(departemenSel.value, d.divisi || '');
        tingkatPicker.sync();

        f.querySelectorAll('input[name="gender"]').forEach(function (r) {
            r.checked = d.gender === r.value;
        });

        state.faskes = d.faskes_terpilih === true;
        state.photo = d.photo_url || '';
        faskesPicker.refresh();
        showPhoto();
        head();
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
        d.faskes_terpilih = state.faskes || faskesPicker.hasValue();
        return d;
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
        document.getElementById('nm').textContent = document.getElementById('nama').value.trim() || t('Karyawan HWI');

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
                el.title = t('Butuh hak akses Edit Data Kepegawaian.');
            });
        }
        tingkatPicker.sync();
        faskesPicker.setEditable(on);
        bar.hidden = !on;
        editBtn.hidden = on;
        phbtn.hidden = !on;
        faskesPicker.refresh();
    }

    function load() {
        if (initialNode) {
            var data = JSON.parse(initialNode.textContent);
            initialNode.remove();
            initialNode = null;
            state.divisiMap = data.divisi_map || {};
            apply(data);
            mode(false);
            return;
        }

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

    f.addEventListener('input', function (e) {
        e.target.classList.remove('bad');
        head();
    });

    document.getElementById('nama').addEventListener('input', function () {
        this.value = this.value.toUpperCase();
    });

    departemenSel.addEventListener('change', function () {
        fillDivisi(this.value, '');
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
                say(t('Foto profil berhasil diperbarui.'));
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

        tingkatPicker.sync();

        if (first) {
            say(t('Lengkapi kolom bertanda * dengan benar.'));
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (first === tingkatSel) {
                tingkatPicker.focus();
            } else {
                first.focus();
            }
            return;
        }

        window.Alert.confirm({
            title: t('Simpan perubahan profil?'),
            message: t('Perubahan data profil akan disimpan.'),
            yes: t('Simpan'),
            no: t('Batal'),
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .put('/api/profil/data-pribadi', collect(), { params: params })
                .then(function (res) {
                    apply(res.data);
                    mode(false);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    // Dialog konfirmasi berubah menjadi alert hasil, bukan menumpuk baru.
                    window.Alert.success(t('Profil berhasil disimpan.'), t('Tersimpan'));
                })
                .catch(function (e) {
                    window.Alert.error(failMsg(e), t('Gagal menyimpan'));
                });
        });
    });

    load();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProfilDataPribadi);
} else {
    initProfilDataPribadi();
}

document.addEventListener('livewire:navigated', initProfilDataPribadi);
