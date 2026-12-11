const initPayrollDataKehadiranRoots = new WeakSet();

function initPayrollDataKehadiran() {
    const root = document.getElementById('payroll-data-kehadiran');

    if (!root || initPayrollDataKehadiranRoots.has(root)) {
        return;
    }

    initPayrollDataKehadiranRoots.add(root);

    const $ = (id) => document.getElementById(id);
    const MON = [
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
    const esc = (v) =>
        String(v ?? '').replace(
            /[&<>"']/g,
            (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c],
        );
    const ikon = (id) => {
        const t = document.getElementById(id);

        return t ? t.innerHTML : '';
    };

    // Data awal ikut dirender server supaya tabel langsung terisi tanpa
    // menunggu permintaan API setelah halaman tampil.
    let data = [];
    let nonaktif = [];
    let bulan = new Date().getMonth() + 1;
    let tahun = new Date().getFullYear();
    let selManual = null;

    try {
        const awal = JSON.parse(($('kehadiran-awal') || {}).textContent || '{}');
        data = awal.data || [];
        nonaktif = awal.nonaktif || [];
        bulan = awal.bulan || bulan;
        tahun = awal.tahun || tahun;
    } catch (e) {
        data = [];
        nonaktif = [];
    }

    function errMsg(e) {
        const body = (e && e.response && e.response.data) || {};
        const errors = body.errors ? Object.values(body.errors) : [];
        const first = errors.length ? errors[0] : null;

        return (Array.isArray(first) ? first[0] : first) || body.message || 'Data gagal diproses.';
    }

    function periode() {
        return MON[bulan - 1] + ' ' + tahun;
    }

    function updateTpl() {
        $('tpl').href = '/api/kehadiran/template?bulan=' + bulan + '&tahun=' + tahun;
    }

    function errEmp(m) {
        const f = $('cb').closest('.f');

        if (f) {
            f.classList.toggle('bad', !!m);
        }

        $('m-emp-er').textContent = m || '';
    }

    function renderEmpList(term) {
        const q = (term || '').trim().toLowerCase();
        const daftar = nonaktif.filter(
            (e) =>
                !q ||
                String(e.nama).toLowerCase().includes(q) ||
                String(e.nik).toLowerCase().includes(q),
        );

        $('cb-list').innerHTML = daftar.length
            ? daftar
                  .map(
                      (e) =>
                          '<button type="button" class="cb-opt' +
                          (e.id === selManual ? ' sel' : '') +
                          '" role="option" data-id="' +
                          e.id +
                          '"><b>' +
                          esc(e.nama) +
                          '</b><small>' +
                          esc(e.nik) +
                          ' &bull; ' +
                          esc(e.jabatan || '-') +
                          '</small></button>',
                  )
                  .join('')
            : '<div class="cb-emp">Karyawan tidak ditemukan</div>';
    }

    function setEmp(id) {
        selManual = nonaktif.some((e) => e.id === id) ? id : null;
        const e = nonaktif.filter((x) => x.id === selManual)[0];
        const val = $('cb-val');

        if (e) {
            val.textContent = e.nik + ' - ' + e.nama;
            val.classList.remove('ph');
            errEmp('');
        } else {
            val.textContent = '-- Pilih karyawan --';
            val.classList.add('ph');
        }

        renderEmpList($('cb-s').value);
    }

    function toggleCb(force) {
        const cb = $('cb');
        const open = typeof force === 'boolean' ? force : !cb.classList.contains('open');

        cb.classList.toggle('open', open);
        $('cb-btn').setAttribute('aria-expanded', open ? 'true' : 'false');

        if (open) {
            $('cb-s').value = '';
            renderEmpList('');
            setTimeout(function () {
                $('cb-s').focus();
            }, 10);
        }
    }

    function render() {
        const q = $('q').value.trim().toLowerCase();
        const baris = data.filter(
            (r) =>
                !q ||
                String(r.nama).toLowerCase().includes(q) ||
                String(r.nik).toLowerCase().includes(q),
        );

        $('lbl-cnt').textContent = baris.length + ' karyawan';
        updateTpl();

        $('tb').innerHTML = baris.length
            ? baris
                  .map(
                      (r, i) =>
                          '<tr' +
                          (r.aktif ? '' : ' class="manual"') +
                          '>' +
                          '<td class="no n">' +
                          (i + 1) +
                          '</td>' +
                          '<td class="dt"><div class="nik">' +
                          esc(r.nik) +
                          '</div><div class="nm">' +
                          esc(r.nama) +
                          '</div><div class="jb">' +
                          esc(r.jabatan || '-') +
                          (r.aktif
                              ? ''
                              : ' &bull; tidak aktif <button type="button" class="del" data-hapus="' +
                                r.entry_id +
                                '" title="Keluarkan dari periode" aria-label="Hapus ' +
                                esc(r.nama) +
                                ' dari periode ini">' +
                                ikon('ico-hapus') +
                                '</button>') +
                          '</div></td>' +
                          '<td data-l="Periode" class="nw"><span class="tp">' +
                          periode() +
                          '</span></td>' +
                          '<td data-l="Jumlah Kehadiran">' +
                          '<input class="jml" type="number" min="0" max="31" step="1" value="' +
                          r.jumlah +
                          '" data-emp="' +
                          r.employee_id +
                          '" data-entry="' +
                          (r.entry_id || '') +
                          '" data-asal="' +
                          r.jumlah +
                          '" readonly title="Double-click untuk mengisi" aria-label="Jumlah kehadiran ' +
                          esc(r.nama) +
                          '">' +
                          '</td>' +
                          '<td data-l="Tgl. Input" class="nw n" data-input>' +
                          esc(r.input || '-') +
                          '</td>' +
                          '</tr>',
                  )
                  .join('')
            : '<tr><td colspan="5" class="empty">Tidak ada karyawan pada periode ini.</td></tr>';

        renderEmpList($('cb-s').value);
    }

    function load() {
        const nilai = $('periode').value;

        if (!/^\d{4}-\d{2}$/.test(nilai)) {
            return Promise.resolve(false);
        }

        const [th, bl] = nilai.split('-').map(Number);

        return window.axios
            .get('/api/kehadiran', { params: { bulan: bl, tahun: th } })
            .then(function (res) {
                bulan = res.data.bulan || bl;
                tahun = res.data.tahun || th;
                data = res.data.data || [];
                nonaktif = res.data.nonaktif || [];
                render();
                return true;
            })
            .catch(function (e) {
                window.Alert.error(errMsg(e), 'Gagal memuat data');
                return false;
            });
    }

    function kunci(inp) {
        inp.readOnly = true;
        inp.classList.remove('on');
    }

    function simpan(inp) {
        const asal = +inp.dataset.asal;
        const nilai = Math.round(+inp.value);

        if (inp.value.trim() === '' || isNaN(nilai) || nilai < 0 || nilai > 31) {
            inp.value = asal;
            kunci(inp);
            return;
        }

        if (nilai === asal) {
            kunci(inp);
            return;
        }

        const body = { employee_id: +inp.dataset.emp, bulan: bulan, tahun: tahun, jumlah: nilai };
        const id = inp.dataset.entry;
        inp.disabled = true;

        (id
            ? window.axios.put('/api/kehadiran/' + id, body)
            : window.axios.post('/api/kehadiran', body)
        )
            .then(function (res) {
                const r = res.data.data;

                inp.dataset.entry = r.id;
                inp.dataset.asal = r.jumlah;
                inp.value = r.jumlah;

                const td = inp.closest('tr').querySelector('[data-input]');

                if (td) {
                    td.textContent = r.input || '-';
                }
            })
            .catch(function (e) {
                inp.value = asal;
                window.Alert.error(errMsg(e), 'Gagal menyimpan');
            })
            .then(function () {
                inp.disabled = false;
                kunci(inp);
            });
    }

    $('periode').value = String(tahun).padStart(4, '0') + '-' + String(bulan).padStart(2, '0');

    $('q').addEventListener('input', render);

    $('periode').addEventListener('change', function () {
        $('add-box').hidden = true;
        setEmp(null);
        $('m-jml').value = '';
        errEmp('');
        load();
    });

    $('tb').addEventListener('dblclick', function (e) {
        const inp = e.target.closest('.jml');

        if (!inp) {
            return;
        }

        inp.readOnly = false;
        inp.classList.add('on');
        inp.focus();
        inp.select();
    });

    $('tb').addEventListener('change', function (e) {
        const inp = e.target.closest('.jml');

        if (inp && !inp.readOnly) {
            simpan(inp);
        }
    });

    $('tb').addEventListener('keydown', function (e) {
        const inp = e.target.closest('.jml');

        if (!inp || inp.readOnly) {
            return;
        }

        if (e.key === 'Enter') {
            e.preventDefault();
            inp.blur();
        } else if (e.key === 'Escape') {
            inp.value = inp.dataset.asal;
            inp.blur();
        }
    });

    $('btn-toggle-add').addEventListener('click', function () {
        const box = $('add-box');

        box.hidden = !box.hidden;

        if (!box.hidden) {
            setEmp(null);
            $('m-jml').value = '';
            errEmp('');
            $('cb-btn').focus();
        } else {
            toggleCb(false);
        }
    });

    $('m-cancel').addEventListener('click', function () {
        toggleCb(false);
        $('add-box').hidden = true;
    });

    $('cb-btn').addEventListener('click', function () {
        toggleCb();
    });
    $('cb-s').addEventListener('input', function () {
        renderEmpList(this.value);
    });
    $('cb-s').addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            toggleCb(false);
            $('cb-btn').focus();
        }
    });
    $('cb-list').addEventListener('click', function (e) {
        const opt = e.target.closest('[data-id]');

        if (opt) {
            setEmp(+opt.dataset.id);
            toggleCb(false);
            $('cb-btn').focus();
        }
    });
    document.addEventListener('click', function (e) {
        if (!$('cb').contains(e.target)) {
            toggleCb(false);
        }
    });

    $('m-save').addEventListener('click', function () {
        const jumlah = $('m-jml').value.trim();

        if (!selManual) {
            errEmp('Pilih karyawan terlebih dahulu.');
            window.Alert.error('Pilih karyawan terlebih dahulu.', 'Data belum lengkap');
            return;
        }

        if (jumlah === '' || isNaN(+jumlah) || +jumlah < 0 || +jumlah > 31) {
            window.Alert.error('Isi jumlah kehadiran 0-31.', 'Data belum lengkap');
            return;
        }

        const emp = nonaktif.filter((e) => e.id === selManual)[0];
        const hari = Math.round(+jumlah);

        window.Alert.confirm({
            title: 'Tambah kehadiran manual?',
            message:
                emp.nama +
                ' (' +
                emp.nik +
                ') akan ditambahkan ke periode ' +
                periode() +
                ' dengan ' +
                hari +
                ' hari.',
            yes: 'Ya, tambahkan',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            const tombol = $('m-save');
            tombol.disabled = true;

            window.axios
                .post('/api/kehadiran', {
                    employee_id: selManual,
                    bulan: bulan,
                    tahun: tahun,
                    jumlah: hari,
                })
                .then(function () {
                    $('add-box').hidden = true;

                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success('Karyawan ditambahkan ke periode ini.', 'Berhasil');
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
    });

    $('tb').addEventListener('click', function (e) {
        const btn = e.target.closest('[data-hapus]');

        if (!btn || !btn.dataset.hapus) {
            return;
        }

        const r = data.filter((x) => String(x.entry_id) === String(btn.dataset.hapus))[0];

        if (!r) {
            return;
        }

        window.Alert.confirm({
            title: 'Keluarkan dari periode?',
            message: r.nama + ' akan dikeluarkan dari periode ' + periode() + '.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete('/api/kehadiran/' + r.entry_id)
                .then(function () {
                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success('Karyawan dikeluarkan dari periode ini.', 'Berhasil');
                        }
                    });
                })
                .catch(function (e) {
                    window.Alert.error(errMsg(e), 'Gagal menghapus');
                });
        });
    });

    $('btn-imp').addEventListener('click', function () {
        const file = $('file-imp').files[0];

        if (!file) {
            window.Alert.error('Pilih file Excel terlebih dahulu.', 'File belum dipilih');
            return;
        }

        window.Alert.confirm({
            title: 'Import data kehadiran?',
            message:
                'Data pada ' +
                file.name +
                ' akan diimpor ke periode ' +
                periode() +
                '. Baris dengan NIK dan nama yang cocok akan diisi.',
            yes: 'Ya, import',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            const form = new FormData();
            form.append('file', file);
            form.append('bulan', bulan);
            form.append('tahun', tahun);

            const tombol = $('btn-imp');
            tombol.disabled = true;

            window.axios
                .post('/api/kehadiran/import', form)
                .then(function (res) {
                    const h = res.data.hasil || {};
                    $('file-imp').value = '';

                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success(
                                (h.ditambahkan || 0) +
                                    ' ditambahkan, ' +
                                    (h.diperbarui || 0) +
                                    ' diperbarui.',
                                'Import selesai',
                            );
                        }
                    });
                })
                .catch(function (e) {
                    window.Alert.error(errMsg(e), 'Gagal mengimpor');
                })
                .then(function () {
                    tombol.disabled = false;
                });
        });
    });

    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollDataKehadiran);
} else {
    initPayrollDataKehadiran();
}

document.addEventListener('livewire:navigated', initPayrollDataKehadiran);
