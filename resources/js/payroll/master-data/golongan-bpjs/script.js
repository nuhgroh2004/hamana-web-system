const initPayrollGolonganBpjsRoots = new WeakSet();

function initPayrollGolonganBpjs() {
    const root = document.getElementById('payroll-golongan-bpjs');

    if (!root || initPayrollGolonganBpjsRoots.has(root)) {
        return;
    }

    initPayrollGolonganBpjsRoots.add(root);

    const $ = (id) => document.getElementById(id);
    const esc = (v) =>
        String(v ?? '').replace(
            /[&<>"']/g,
            (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
        );
    const kolom = [
        ['jkk', 'JKK'],
        ['jkm', 'JKM'],
        ['jht', 'JHT'],
        ['jp', 'JP'],
        ['reg', 'REG'],
    ];
    const ikon = (id) => {
        const t = document.getElementById(id);

        return t ? t.innerHTML : '';
    };

    let data = [];
    let editId = null;

    // Data awal ikut dirender server supaya tabel langsung terisi tanpa
    // menunggu permintaan API setelah halaman tampil.
    try {
        data = JSON.parse(($('golongan-bpjs-awal') || {}).textContent || '[]');
    } catch (e) {
        data = [];
    }

    function urutkan(rows) {
        return rows.slice().sort(function (a, b) {
            return String(a.kode).localeCompare(String(b.kode), 'id', { numeric: true });
        });
    }

    data = urutkan(data);

    function errMsg(e) {
        const body = (e && e.response && e.response.data) || {};
        const errors = body.errors ? Object.values(body.errors) : [];
        const first = errors.length ? errors[0] : null;

        return (Array.isArray(first) ? first[0] : first) || body.message || 'Data gagal diproses.';
    }

    function isiChips(r) {
        root.querySelectorAll('[data-c]').forEach((c) => {
            c.checked = !!(r && r[c.dataset.c]);
        });
    }

    function render() {
        $('tb').innerHTML = data.length
            ? data
                  .map(
                      (r) =>
                          '<tr><td class="kd">' +
                          esc(r.kode) +
                          '</td><td class="nm">' +
                          esc(r.nama) +
                          '</td>' +
                          kolom
                              .map(
                                  (k) =>
                                      '<td class="c" data-l="' +
                                      k[1] +
                                      '">' +
                                      (r[k[0]] ? ikon('ico-ok') : ikon('ico-no')) +
                                      '</td>',
                              )
                              .join('') +
                          '<td class="ket">' +
                          esc(r.keterangan || '') +
                          '</td><td class="ac">' +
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
                          '</td></tr>',
                  )
                  .join('')
            : '<tr><td colspan="9" class="empty">Belum ada data golongan.</td></tr>';
    }

    function load() {
        return window.axios
            .get('/api/golongan-bpjs')
            .then(function (res) {
                data = urutkan(res.data.data || []);
                render();
                return true;
            })
            .catch(function (e) {
                window.Alert.error(errMsg(e), 'Gagal memuat data');
                return false;
            });
    }

    function reset() {
        editId = null;
        $('kode').value = '';
        $('nama').value = '';
        $('ket').value = '';
        isiChips(null);
        $('t1').textContent = 'Tambah Golongan BPJS';
    }

    function bukaEdit(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        editId = r.id;
        $('kode').value = r.kode;
        $('nama').value = r.nama;
        $('ket').value = r.keterangan || '';
        isiChips(r);
        $('t1').textContent = 'Edit Golongan BPJS';

        const kartu = $('t1').closest('.box');

        if (kartu) {
            kartu.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        $('kode').focus({ preventScroll: true });
    }

    function hapus(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        window.Alert.confirm({
            title: 'Hapus golongan?',
            message: 'Golongan "' + r.nama + '" (' + r.kode + ') akan dihapus.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete('/api/golongan-bpjs/' + r.id)
                .then(function () {
                    if (String(editId) === String(r.id)) {
                        reset();
                    }

                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success('Golongan berhasil dihapus.', 'Berhasil');
                        }
                    });
                })
                .catch(function (e) {
                    window.Alert.error(errMsg(e), 'Gagal menghapus');
                });
        });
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

    $('rs').addEventListener('click', reset);

    $('sv').addEventListener('click', function () {
        const kode = $('kode').value.trim();
        const nama = $('nama').value.trim();

        if (!kode) {
            window.Alert.error('Kode golongan wajib diisi.', 'Data belum lengkap');
            $('kode').focus();
            return;
        }

        if (!nama) {
            window.Alert.error('Nama golongan wajib diisi.', 'Data belum lengkap');
            $('nama').focus();
            return;
        }

        const payload = { kode, nama, keterangan: $('ket').value.trim() };

        kolom.forEach(function (k) {
            const input = root.querySelector('[data-c="' + k[0] + '"]');
            payload[k[0]] = !!(input && input.checked);
        });

        const tombol = this;
        const ubah = editId !== null;
        tombol.disabled = true;

        window.axios
            .request({
                method: ubah ? 'put' : 'post',
                url: ubah ? '/api/golongan-bpjs/' + editId : '/api/golongan-bpjs',
                data: payload,
            })
            .then(function () {
                reset();

                return load().then(function (ok) {
                    if (ok) {
                        window.Alert.success(
                            'Golongan berhasil ' + (ubah ? 'diperbarui.' : 'disimpan.'),
                            'Berhasil',
                        );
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

    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollGolonganBpjs);
} else {
    initPayrollGolonganBpjs();
}

document.addEventListener('livewire:navigated', initPayrollGolonganBpjs);
