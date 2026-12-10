const initPayrollPengaturanBpjsKesehatanRoots = new WeakSet();

function initPayrollPengaturanBpjsKesehatan() {
    const root = document.getElementById('payroll-pengaturan-bpjs-kesehatan');

    if (!root || initPayrollPengaturanBpjsKesehatanRoots.has(root)) {
        return;
    }

    initPayrollPengaturanBpjsKesehatanRoots.add(root);

    const API = '/api/pengaturan-bpjs-kesehatan';
    const FIELDS = [
        ['reguler_c', 'Reguler C %'],
        ['reguler_e', 'Reguler E %'],
        ['dependent_1', 'Dependent 1 %'],
        ['dependent_2', 'Dependent 2 %'],
        ['dependent_3', 'Dependent 3 %'],
    ];
    const BULAN = [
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

    const $ = (id) => document.getElementById(id);
    const num = (v) => String(v ?? '').replace('.', ',');
    const rupiah = (v) => Number(v || 0).toLocaleString('id-ID');

    let record = null;

    $('iuran').innerHTML = FIELDS.map(
        ([key, label]) =>
            '<div class="f" data-f="' +
            key +
            '"><label for="' +
            key +
            '">' +
            label +
            '<i>*</i></label><div class="ig"><input class="fld" id="' +
            key +
            '" inputmode="decimal" autocomplete="off" disabled><span class="r">%</span></div><div class="er"></div></div>',
    ).join('');

    $('bulan_mulai').innerHTML =
        '<option value="">--Pilih--</option>' +
        BULAN.map((m, i) => '<option value="' + (i + 1) + '">' + m + '</option>').join('');

    function errMsg(e) {
        const body = (e && e.response && e.response.data) || {};
        const errors = body.errors ? Object.values(body.errors) : [];
        const first = errors.length ? errors[0] : null;

        return (Array.isArray(first) ? first[0] : first) || body.message || 'Data gagal diproses.';
    }

    function err(key, message) {
        const field = document.querySelector('[data-f="' + key + '"]');

        if (!field) {
            return;
        }

        field.classList.toggle('bad', !!message);
        field.querySelector('.er').textContent = message || '';
    }

    function syncYears() {
        const set = new Set();
        const now = new Date().getFullYear();
        const current = record ? String(record.tahun_mulai) : '';

        for (let y = now - 1; y <= now + 5; y++) {
            set.add(String(y));
        }

        if (current) {
            set.add(current);
        }

        $('tahun_mulai').innerHTML =
            '<option value="">--Pilih--</option>' +
            [...set]
                .sort()
                .map((y) => '<option value="' + y + '"' + (y === current ? ' selected' : '') + '>' + y + '</option>')
                .join('');
    }

    function isiForm() {
        FIELDS.forEach(([key]) => {
            $(key).value = record ? num(record[key]) : '';
            err(key, '');
        });
        $('batas_upah').value = record ? rupiah(record.batas_upah) : '';
        $('bulan_mulai').value = record ? String(record.bulan_mulai) : '';
        syncYears();
        $('tahun_mulai').value = record ? String(record.tahun_mulai) : '';
        ['batas_upah', 'bulan_mulai', 'tahun_mulai'].forEach((key) => err(key, ''));
    }

    function kunci() {
        [...FIELDS.map(([key]) => key), 'batas_upah', 'bulan_mulai', 'tahun_mulai'].forEach((key) => {
            $(key).disabled = true;
        });
        $('ed').hidden = false;
        $('sv').hidden = true;
    }

    function buka() {
        [...FIELDS.map(([key]) => key), 'batas_upah', 'bulan_mulai', 'tahun_mulai'].forEach((key) => {
            $(key).disabled = false;
        });
        $('ed').hidden = true;
        $('sv').hidden = false;
        $(FIELDS[0][0]).focus();
    }

    function load() {
        return window.axios
            .get(API)
            .then(function (res) {
                record = (res.data.data || [])[0] || null;
                isiForm();
                kunci();
                return true;
            })
            .catch(function (e) {
                window.Alert.error(errMsg(e), 'Gagal memuat data');
                return false;
            });
    }

    function payload() {
        const out = {};
        let first = null;

        function fail(key, message) {
            err(key, message);
            first = first || key;
        }

        FIELDS.forEach(([key]) => {
            const raw = $(key).value.trim().replace(',', '.');

            if (raw === '') {
                fail(key, 'Wajib diisi.');
                return;
            }

            const angka = parseFloat(raw);

            if (Number.isNaN(angka) || angka < 0 || angka > 100) {
                fail(key, 'Isi angka antara 0 dan 100.');
                return;
            }

            err(key, '');
            out[key] = angka;
        });

        const batas = $('batas_upah').value.replace(/\D/g, '');

        if (!batas || Number(batas) <= 0) {
            fail('batas_upah', 'Wajib diisi.');
        } else {
            err('batas_upah', '');
            out.batas_upah = Number(batas);
        }

        if (!$('bulan_mulai').value) {
            fail('bulan_mulai', 'Pilih bulan mulai.');
        } else {
            err('bulan_mulai', '');
            out.bulan_mulai = Number($('bulan_mulai').value);
        }

        if (!$('tahun_mulai').value) {
            fail('tahun_mulai', 'Pilih tahun mulai.');
        } else {
            err('tahun_mulai', '');
            out.tahun_mulai = Number($('tahun_mulai').value);
        }

        if (first) {
            $(first).focus();
            return null;
        }

        return out;
    }

    FIELDS.forEach(([key]) => {
        $(key).addEventListener('input', function () {
            const v = this.value.replace(/[^\d.,]/g, '');
            const i = v.search(/[.,]/);

            this.value = i > -1 ? v.slice(0, i + 1) + v.slice(i + 1).replace(/[.,]/g, '') : v;
            err(key, '');
        });
    });

    $('batas_upah').addEventListener('input', function () {
        const d = this.value.replace(/\D/g, '');

        this.value = d ? Number(d).toLocaleString('id-ID') : '';
        err('batas_upah', '');
    });

    $('bulan_mulai').addEventListener('change', () => err('bulan_mulai', ''));
    $('tahun_mulai').addEventListener('change', () => err('tahun_mulai', ''));

    $('ed').addEventListener('click', buka);

    $('sv').addEventListener('click', function () {
        const out = payload();

        if (!out) {
            window.Alert.error('Periksa kolom yang ditandai.', 'Data belum lengkap');
            return;
        }

        const periode = BULAN[out.bulan_mulai - 1] + ' ' + out.tahun_mulai;
        const ubah = record !== null;
        const ask = ubah
            ? window.Alert.update({
                  title: 'Ubah pengaturan?',
                  message: 'Pengaturan BPJS Kesehatan periode ' + periode + ' akan diperbarui.',
                  yes: 'Ya, ubah',
                  no: 'Batal',
              })
            : window.Alert.save({
                  title: 'Simpan pengaturan?',
                  message: 'Pengaturan BPJS Kesehatan periode ' + periode + ' akan disimpan.',
                  yes: 'Ya, simpan',
                  no: 'Batal',
              });

        ask.then(function (ok) {
            if (!ok) {
                return;
            }

            const tombol = $('sv');
            tombol.disabled = true;

            const kirim = ubah ? window.axios.put(API + '/' + record.id, out) : window.axios.post(API, out);

            kirim
                .then(function () {
                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success(
                                'Pengaturan BPJS Kesehatan berhasil ' + (ubah ? 'diperbarui' : 'disimpan') + '.',
                                'Berhasil',
                            );
                        }
                    });
                })
                .catch(function (e) {
                    const errors = (e.response && e.response.data && e.response.data.errors) || {};

                    Object.keys(errors).forEach((key) => err(key, [].concat(errors[key])[0]));
                    window.Alert.error(errMsg(e), ubah ? 'Gagal memperbarui' : 'Gagal menyimpan');
                })
                .then(function () {
                    tombol.disabled = false;
                });
        });
    });

    load();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollPengaturanBpjsKesehatan);
} else {
    initPayrollPengaturanBpjsKesehatan();
}

document.addEventListener('livewire:navigated', initPayrollPengaturanBpjsKesehatan);
