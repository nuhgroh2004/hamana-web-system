/* Pratinjau import bersama: kirim berkas untuk dicocokkan, tampilkan tabel
   verifikasi, lalu simpan hanya baris yang valid. Berkas dikirim ulang saat
   Simpan supaya server memvalidasi ulang, bukan mempercayai data dari browser. */

let ipState = null;
let ipFokusAwal = null;

function ipRoot() {
    return document.getElementById('import-preview');
}

function ipPesanError(e) {
    const body = (e && e.response && e.response.data) || {};
    const errors = body.errors ? Object.values(body.errors) : [];
    const first = errors.length ? errors[0] : null;

    return (Array.isArray(first) ? first[0] : first) || body.message || 'Berkas gagal diproses.';
}

function ipForm(file, data, preview) {
    const form = new FormData();
    form.append('file', file);
    Object.keys(data || {}).forEach(function (key) {
        form.append(key, data[key]);
    });
    if (preview) {
        form.append('preview', '1');
    }

    return form;
}

function ipSetPesan(text, error) {
    const el = document.getElementById('ip-msg');

    if (!el) {
        return;
    }

    el.textContent = text || '';
    el.classList.toggle('err', !!error);
}

function ipTutup() {
    const root = ipRoot();

    if (!root || root.hidden) {
        return;
    }

    root.hidden = true;
    ipState = null;

    if (ipFokusAwal && typeof ipFokusAwal.focus === 'function') {
        ipFokusAwal.focus();
    }

    ipFokusAwal = null;
}

function ipRender(data) {
    const kolom = data.kolom || [];
    const baris = data.baris || [];
    const table = document.getElementById('ip-t');
    const scroll = document.getElementById('ip-scroll');
    const info = document.getElementById('ip-info');
    const simpan = document.getElementById('ip-simpan');
    const valid = baris.filter(function (row) {
        return row.valid;
    }).length;
    const alasan = (baris.find(function (row) {
        return !row.valid;
    }) || {}).pesan;

    table.replaceChildren();

    const thead = table.createTHead();
    const head = thead.insertRow();
    const judul = [{ label: 'Baris', kelas: 'ip-rn' }];

    kolom.forEach(function (label) {
        judul.push({ label: label, kelas: '' });
    });
    judul.push({ label: 'Keterangan', kelas: 'ip-note' });

    judul.forEach(function (item) {
        const th = document.createElement('th');
        th.scope = 'col';
        th.textContent = item.label;
        if (item.kelas) {
            th.className = item.kelas;
        }
        head.appendChild(th);
    });

    const tbody = table.createTBody();

    baris.forEach(function (row) {
        const tr = tbody.insertRow();
        if (!row.valid) {
            tr.className = 'bad';
        }

        const nomor = document.createElement('th');
        nomor.scope = 'row';
        nomor.className = 'ip-rn';
        nomor.textContent = row.nomor;
        tr.appendChild(nomor);

        kolom.forEach(function (_, index) {
            const td = tr.insertCell();
            td.textContent = (row.nilai && row.nilai[index]) || '';
        });

        const ket = tr.insertCell();
        ket.className = 'ip-note';
        ket.textContent = row.pesan || (row.valid ? 'Valid' : 'Baris tidak valid');
    });

    scroll.hidden = baris.length === 0;
    info.textContent = valid + ' baris valid, ' + (baris.length - valid) + ' baris bermasalah.';
    simpan.disabled = valid === 0;
    simpan.textContent = 'Simpan';
    ipState.valid = valid;

    ipSetPesan(
        baris.length === 0
            ? 'Tidak ada baris data pada berkas.'
            : baris.length === valid
              ? 'Semua baris valid dan siap disimpan.'
              : alasan || 'Baris bermasalah tidak ikut disimpan.',
        valid === 0,
    );
}

function ipBuka(options) {
    const root = ipRoot();

    if (!root) {
        return;
    }

    ipState = options;
    ipState.valid = 0;
    ipFokusAwal = document.activeElement;

    root.hidden = false;
    document.getElementById('ip-title').textContent = options.judul || 'Verifikasi import';
    document.getElementById('ip-sub').textContent =
        options.file && options.file.name
            ? 'Berkas: ' + options.file.name
            : 'Periksa hasil pencocokan NIK dan nama sebelum menyimpan.';
    document.getElementById('ip-scroll').hidden = true;
    document.getElementById('ip-t').replaceChildren();
    document.getElementById('ip-info').textContent = '';
    const tombol = document.getElementById('ip-simpan');
    tombol.disabled = true;
    tombol.textContent = 'Simpan';
    ipSetPesan('Membaca berkas dan mencocokkan NIK serta nama...', false);
    document.getElementById('ip-d').focus();

    window.axios
        .post(options.url, ipForm(options.file, options.data, true))
        .then(function (res) {
            if (ipState !== options) {
                return;
            }

            ipRender(res.data.hasil || res.data);
        })
        .catch(function (e) {
            if (ipState !== options) {
                return;
            }

            ipSetPesan(ipPesanError(e), true);
        });
}

function ipSimpan() {
    const state = ipState;

    if (!state || !state.valid) {
        return;
    }

    window.Alert.confirm({
        title: 'Simpan hasil import?',
        message:
            state.valid +
            ' baris valid akan disimpan. Baris bermasalah tidak ikut tersimpan.',
        yes: 'Simpan',
        no: 'Batal',
        // Import besar bisa lama; spinner harus bertahan sampai ada alert hasil.
        waitMs: 0,
    }).then(function (ok) {
        if (!ok || ipState !== state) {
            return;
        }

        const tombol = document.getElementById('ip-simpan');
        tombol.disabled = true;
        tombol.textContent = 'Menyimpan...';

        window.axios
            .post(state.url, ipForm(state.file, state.data, false))
            .then(function (res) {
                if (ipState !== state) {
                    return;
                }

                const hasil = res.data.hasil || res.data;
                ipTutup();

                if (typeof state.onSelesai === 'function') {
                    state.onSelesai(hasil);
                }
            })
            .catch(function (e) {
                if (ipState !== state) {
                    return;
                }

                const pesan = ipPesanError(e);
                ipSetPesan(pesan, true);
                window.Alert.error(pesan, 'Gagal menyimpan');
            })
            .then(function () {
                if (ipState !== state) {
                    return;
                }

                tombol.textContent = 'Simpan';
                tombol.disabled = !state.valid;
            });
    });
}

function ipTrapFokus(e) {
    const root = ipRoot();

    if (!root || root.hidden) {
        return;
    }

    if (e.key === 'Escape') {
        e.preventDefault();
        ipTutup();
        return;
    }

    if (e.key !== 'Tab') {
        return;
    }

    const fokusable = root.querySelectorAll(
        'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex="0"]',
    );

    if (!fokusable.length) {
        return;
    }

    const pertama = fokusable[0];
    const terakhir = fokusable[fokusable.length - 1];

    if (e.shiftKey && document.activeElement === pertama) {
        e.preventDefault();
        terakhir.focus();
    } else if (!e.shiftKey && document.activeElement === terakhir) {
        e.preventDefault();
        pertama.focus();
    }
}

document.addEventListener('keydown', ipTrapFokus);

document.addEventListener('click', function (e) {
    const root = ipRoot();

    if (!root || root.hidden) {
        return;
    }

    if (e.target.closest('#ip-x') || e.target.closest('#ip-batal')) {
        ipTutup();
        return;
    }

    if (e.target.closest('#ip-simpan')) {
        ipSimpan();
        return;
    }

    if (e.target === root) {
        ipTutup();
    }
});

window.ImportPreview = { buka: ipBuka };
