const initializedRoots = new WeakSet();

function initProfilCiriFisik() {
    const root = document.getElementById('profil-ciri-fisik');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    const params = {};
    const nik = new URLSearchParams(window.location.search).get('nik');

    if (nik) {
        params.nik = nik;
    }

    var f = document.getElementById('f'),
        toast = document.getElementById('toast'),
        editBtn = document.getElementById('edit'),
        saveBtn = document.getElementById('save'),
        bar = document.getElementById('bar'),
        initialNode = root.querySelector('[data-profile-initial]'),
        last = {};

    function fields() {
        return Array.prototype.slice.call(f.querySelectorAll('.fld'));
    }

    // Simpan placeholder asli; mode baca-saja memakai "-" agar data kosong jelas.
    fields().forEach(function (el) {
        el.dataset.ph = el.placeholder;
    });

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

    function mode(on) {
        fields().forEach(function (el) {
            el.disabled = !on;
            el.placeholder = on ? el.dataset.ph : '-';
        });
        editBtn.hidden = on;
        bar.hidden = !on;
    }

    function apply(d) {
        last = d || {};

        fields().forEach(function (el) {
            var v = d[el.id] == null ? '' : String(d[el.id]);

            // Tinggi/berat tersimpan sebagai desimal ("170.00"): buang nol ekor di depan satuan.
            el.value = el.id === 'tinggi_badan' || el.id === 'berat_badan' ? v.replace(/\.0+$/, '') : v;
            el.classList.remove('bad');
        });
    }

    function load() {
        if (initialNode) {
            var data = JSON.parse(initialNode.textContent);
            initialNode.remove();
            initialNode = null;
            apply(data);
            mode(false);
            return;
        }

        window.axios
            .get('/api/profil/ciri-fisik', { params: params })
            .then(function (res) {
                apply(res.data);
                mode(false);
            })
            .catch(fail);
    }

    editBtn.onclick = function () {
        mode(true);
        fields()[0].focus();
    };

    document.getElementById('cancel').onclick = function () {
        apply(last);
        mode(false);
    };

    document.getElementById('golongan_darah').addEventListener('input', function () {
        this.value = this.value.toUpperCase();
    });

    // Tinggi badan, berat badan, dan ukuran sepatu hanya menerima angka.
    ['tinggi_badan', 'berat_badan', 'ukuran_sepatu'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });

    saveBtn.onclick = function () {
        var d = {};

        fields().forEach(function (el) {
            el.value = el.value.trim();
            d[el.id] = el.value;
        });

        window.axios
            .put('/api/profil/ciri-fisik', d, { params: params })
            .then(function (res) {
                apply(res.data);
                mode(false);
                say(t('Ciri fisik berhasil disimpan.'));
            })
            .catch(fail);
    };

    load();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProfilCiriFisik);
} else {
    initProfilCiriFisik();
}

document.addEventListener('livewire:navigated', initProfilCiriFisik);
