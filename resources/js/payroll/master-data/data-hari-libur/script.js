const initPayrollDataHariLiburRoots = new WeakSet();

function initPayrollDataHariLibur() {
    const root = document.getElementById('payroll-data-hari-libur');

    if (!root || initPayrollDataHariLiburRoots.has(root)) {
        return;
    }

    initPayrollDataHariLiburRoots.add(root);

    const $ = (id) => document.getElementById(id);
    const esc = (v) =>
        String(v ?? '').replace(
            /[&<>"']/g,
            (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
        );
    const fmt = (iso) => {
        const p = String(iso ?? '').split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : String(iso ?? '');
    };
    const tahunSekarang = () => String(new Date().getFullYear());

    // Data awal ikut dirender server supaya tabel langsung terisi tanpa
    // menunggu permintaan API setelah halaman tampil.
    let data = [];

    try {
        data = JSON.parse(($('hari-libur-awal') || {}).textContent || '[]');
    } catch (e) {
        data = [];
    }

    let editId = null;

    function errMsg(e) {
        const body = (e && e.response && e.response.data) || {};
        const errors = body.errors ? Object.values(body.errors) : [];
        const first = errors.length ? errors[0] : null;

        return (Array.isArray(first) ? first[0] : first) || body.message || 'Data gagal diproses.';
    }

    function tahunOpsi() {
        const set = new Set();

        for (let y = Number(tahunSekarang()) - 1; y <= Number(tahunSekarang()) + 2; y++) {
            set.add(String(y));
        }

        data.forEach((r) => set.add(String(r.tanggal).slice(0, 4)));

        [$('th3').value, $('th').value].forEach((v) => v && set.add(v));

        return [...set].sort();
    }

    function syncTahun() {
        const opsi = tahunOpsi();
        const tabel = $('th3').value || tahunSekarang();
        const api = $('th').value || tahunSekarang();

        $('th3').innerHTML = opsi
            .map((y) => '<option value="' + y + '"' + (y === tabel ? ' selected' : '') + '>' + y + '</option>')
            .join('');
        $('th').innerHTML = opsi
            .map((y) => '<option value="' + y + '"' + (y === api ? ' selected' : '') + '>' + y + '</option>')
            .join('');
    }

    function daftar() {
        const tahun = $('th3').value;
        const q = $('q').value.trim().toLowerCase();

        return data
            .filter((r) => String(r.tanggal).slice(0, 4) === tahun)
            .filter((r) => !q || String(r.nama).toLowerCase().includes(q) || fmt(r.tanggal).includes(q))
            .sort((a, b) => String(a.tanggal).localeCompare(String(b.tanggal)));
    }

    function ikon(id) {
        const t = document.getElementById(id);

        return t ? t.innerHTML : '';
    }

    function render() {
        const baris = daftar();

        $('tb').innerHTML = baris.length
            ? baris
                  .map(
                      (r) =>
                          '<tr><td class="nm">' +
                          esc(r.nama) +
                          '</td><td class="tg">' +
                          fmt(r.tanggal) +
                          '</td><td class="ac"><div class="act">' +
                          '<button type="button" class="ib" data-edit="' +
                          r.id +
                          '" title="Edit" aria-label="Edit">' +
                          ikon('ico-edit') +
                          '</button>' +
                          '<button type="button" class="ib rm" data-del="' +
                          r.id +
                          '" title="Hapus" aria-label="Hapus">' +
                          ikon('ico-hapus') +
                          '</button>' +
                          '</div></td></tr>',
                  )
                  .join('')
            : '<tr><td colspan="3" class="empty">Tidak ada data hari libur.</td></tr>';

        $('t3').textContent = 'Data Hari Libur Tahun ' + $('th3').value;
        $('sc').textContent = baris.length ? baris.length + ' hari libur' : '';
    }

    function load() {
        return window.axios
            .get('/api/hari-libur')
            .then(function (res) {
                data = res.data.data || [];
                syncTahun();
                render();
                return true;
            })
            .catch(function (e) {
                window.Alert.error(errMsg(e), 'Gagal memuat data');
                return false;
            });
    }

    function bukaEdit(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        editId = r.id;
        $('e-nama').value = r.nama;
        $('e-tanggal').value = String(r.tanggal).slice(0, 10);
        $('ov').hidden = false;
        document.body.style.overflow = 'hidden';
        $('e-nama').focus();
    }

    function tutupEdit() {
        $('ov').hidden = true;
        document.body.style.overflow = '';
        editId = null;
    }

    $('tb').addEventListener('click', function (e) {
        const edit = e.target.closest('[data-edit]');

        if (edit) {
            bukaEdit(edit.dataset.edit);
            return;
        }

        const hapusBtn = e.target.closest('[data-del]');

        if (hapusBtn) {
            hapus(hapusBtn.dataset.del);
        }
    });

    $('ov').addEventListener('click', function (e) {
        if (e.target === $('ov') || e.target.closest('[data-close]')) {
            tutupEdit();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (root.isConnected && e.key === 'Escape' && !$('ov').hidden) {
            tutupEdit();
        }
    });

    document.addEventListener('livewire:navigating', function () {
        if (root.isConnected) {
            tutupEdit();
        }
    });

    $('th3').addEventListener('change', render);
    $('q').addEventListener('input', render);

    $('sv').addEventListener('click', function () {
        const nama = $('ket').value.trim();
        const tanggal = $('tgl').value;

        if (!nama || !tanggal) {
            window.Alert.error('Keterangan dan tanggal wajib diisi.', 'Data belum lengkap');
            return;
        }

        const tombol = this;
        tombol.disabled = true;

        window.axios
            .post('/api/hari-libur', { nama, tanggal })
            .then(function () {
                $('ket').value = '';
                $('tgl').value = '';

                return load().then(function (ok) {
                    if (!ok) {
                        return;
                    }

                    $('th3').value = tanggal.slice(0, 4);
                    render();
                    window.Alert.success('Hari libur berhasil disimpan.', 'Berhasil');
                    $('ket').focus();
                });
            })
            .catch(function (e) {
                window.Alert.error(errMsg(e), 'Gagal menyimpan');
            })
            .then(function () {
                tombol.disabled = false;
            });
    });

    $('save').addEventListener('click', function () {
        const nama = $('e-nama').value.trim();
        const tanggal = $('e-tanggal').value;

        if (!nama || !tanggal) {
            window.Alert.error('Keterangan dan tanggal wajib diisi.', 'Data belum lengkap');
            return;
        }

        const tombol = this;
        tombol.disabled = true;

        window.axios
            .put('/api/hari-libur/' + editId, { nama, tanggal })
            .then(function () {
                tutupEdit();

                return load().then(function (ok) {
                    if (ok) {
                        window.Alert.success('Hari libur berhasil diperbarui.', 'Berhasil');
                    }
                });
            })
            .catch(function (e) {
                window.Alert.error(errMsg(e), 'Gagal menyimpan');
            })
            .then(function () {
                tombol.disabled = false;
            });
    });

    function hapus(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        window.Alert.confirm({
            title: 'Hapus hari libur?',
            message: 'Hari libur "' + r.nama + '" (' + fmt(r.tanggal) + ') akan dihapus.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete('/api/hari-libur/' + r.id)
                .then(function () {
                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success('Hari libur berhasil dihapus.', 'Berhasil');
                        }
                    });
                })
                .catch(function (e) {
                    window.Alert.error(errMsg(e), 'Gagal menghapus');
                });
        });
    }

    $('ap').addEventListener('click', function () {
        const tahun = $('th').value;

        window.Alert.confirm({
            title: 'Ambil data hari libur?',
            message:
                'Data hari libur tahun ' +
                tahun +
                ' akan diambil dari API. Tanggal yang sudah ada akan diperbarui.',
            yes: 'Ya, ambil',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            const tombol = $('ap');
            const label = $('at').textContent;
            tombol.disabled = true;
            $('at').textContent = 'Mengambil...';

            window.axios
                .post('/api/hari-libur/sinkron', { tahun })
                .then(function (res) {
                    return load().then(function (selesai) {
                        if (!selesai) {
                            return;
                        }

                        $('th3').value = tahun;
                        render();

                        const h = res.data.hasil || {};
                        const jumlah = (h.ditambah || 0) + (h.diperbarui || 0);

                        window.Alert.success(
                            jumlah
                                ? (h.ditambah || 0) + ' ditambahkan, ' + (h.diperbarui || 0) + ' diperbarui.'
                                : 'Tidak ada data baru untuk tahun ' + tahun + '.',
                            'Sinkron selesai',
                        );
                    });
                })
                .catch(function (e) {
                    window.Alert.error(errMsg(e), 'Gagal mengambil data');
                })
                .then(function () {
                    tombol.disabled = false;
                    $('at').textContent = label;
                });
        });
    });

    syncTahun();
    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollDataHariLibur);
} else {
    initPayrollDataHariLibur();
}

document.addEventListener('livewire:navigated', initPayrollDataHariLibur);
