const initPayrollDataLemburRoots = new WeakSet();

function initPayrollDataLembur() {
    const root = document.getElementById('payroll-data-lembur');

    if (!root || initPayrollDataLemburRoots.has(root)) {
        return;
    }

    initPayrollDataLemburRoots.add(root);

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
    const fmtNum = (v) => Number(v).toLocaleString('id-ID');
    const ikon = (id) => {
        const t = document.getElementById(id);

        return t ? t.innerHTML : '';
    };
    const p2 = (n) => String(n).padStart(2, '0');
    const iso = (d) => d.getFullYear() + '-' + p2(d.getMonth() + 1) + '-' + p2(d.getDate());
    const dmy = (s) => {
        const p = String(s).split('-');

        return p[2] + '/' + p[1] + '/' + p[0];
    };

    // Data awal ikut dirender server supaya tabel langsung terisi tanpa
    // menunggu permintaan API setelah halaman tampil.
    let data = [];
    let pegawai = [];

    try {
        const awal = JSON.parse(($('lembur-awal') || {}).textContent || '{}');
        data = awal.data || [];
        pegawai = awal.pegawai || [];
    } catch (e) {
        data = [];
        pegawai = [];
    }

    let editId = null;
    let selEmp = null;
    const dds = {};

    function errMsg(e) {
        const body = (e && e.response && e.response.data) || {};
        const errors = body.errors ? Object.values(body.errors) : [];
        const first = errors.length ? errors[0] : null;

        return (Array.isArray(first) ? first[0] : first) || body.message || 'Data gagal diproses.';
    }

    function err(k, m) {
        const f = document.querySelector('[data-f="' + k + '"]');

        if (!f) {
            return;
        }

        f.classList.toggle('bad', !!m);
        const e = f.querySelector('.er');

        if (e) {
            e.textContent = m || '';
        }
    }

    function isiPeriode(bulan, tahun) {
        const b = String(bulan || $('bl').value || new Date().getMonth() + 1);
        const t = String(tahun || $('th').value || new Date().getFullYear());
        const opsiBulan = MON.map(
            (m, i) =>
                '<option value="' + (i + 1) + '"' + (String(i + 1) === b ? ' selected' : '') + '>' + m + '</option>',
        ).join('');
        const set = new Set();

        for (let y = new Date().getFullYear() - 2; y <= new Date().getFullYear() + 2; y++) {
            set.add(String(y));
        }

        data.forEach((r) => set.add(String(r.tanggal).slice(0, 4)));

        const opsiTahun = [...set]
            .sort()
            .map((y) => '<option value="' + y + '"' + (y === t ? ' selected' : '') + '>' + y + '</option>')
            .join('');

        $('bl').innerHTML = opsiBulan;
        $('th').innerHTML = opsiTahun;

        ['bl', 'th'].forEach(syncDd);
    }

    function renderEmpList(term) {
        const q = (term || '').trim().toLowerCase();
        const daftar = pegawai.filter(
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
                          (e.id === selEmp ? ' sel' : '') +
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
        selEmp = pegawai.some((e) => e.id === id) ? id : null;
        const e = pegawai.filter((x) => x.id === selEmp)[0];
        const val = $('cb-val');

        if (e) {
            val.textContent = e.nik + ' - ' + e.nama;
            val.classList.remove('ph');
            err('emp', '');
        } else {
            val.textContent = '--Pilih Karyawan--';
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

    function closeDd(wrap) {
        wrap.classList.remove('open');
        wrap.querySelector('.cb-btn').setAttribute('aria-expanded', 'false');
    }

    function closeAllDd() {
        document.querySelectorAll('#payroll-data-lembur .cb.dd.open').forEach(closeDd);
    }

    function syncDd(id) {
        const d = dds[id];

        if (!d) {
            return;
        }

        const opt = d.sel.options[d.sel.selectedIndex];
        d.val.textContent = opt ? opt.textContent : '';
        d.list.innerHTML = [].map
            .call(
                d.sel.options,
                (o) =>
                    '<button type="button" class="cb-opt' +
                    (o.selected ? ' sel' : '') +
                    '" role="option" aria-selected="' +
                    (o.selected ? 'true' : 'false') +
                    '" data-value="' +
                    esc(o.value) +
                    '">' +
                    esc(o.textContent) +
                    '</button>',
            )
            .join('');
    }

    function daftar() {
        const q = $('q').value.trim().toLowerCase();
        const b = +$('bl').value;
        const t = +$('th').value;
        const a = $('d1').value;
        const z = $('d2').value;

        return data
            .filter((r) => {
                if (a || z) {
                    return (!a || r.tanggal >= a) && (!z || r.tanggal <= z);
                }

                return +String(r.tanggal).slice(5, 7) === b && +String(r.tanggal).slice(0, 4) === t;
            })
            .filter(
                (r) =>
                    !q ||
                    String(r.nama).toLowerCase().includes(q) ||
                    String(r.nik).toLowerCase().includes(q),
            )
            .sort((x, y) => (x.tanggal < y.tanggal ? 1 : x.tanggal > y.tanggal ? -1 : 0));
    }

    function render() {
        const baris = daftar();

        $('tb').innerHTML = baris.length
            ? baris
                  .map(
                      (r, i) =>
                          '<tr>' +
                          '<td class="no n">' +
                          (i + 1) +
                          '</td>' +
                          '<td class="dt"><div class="nik">' +
                          esc(r.nik) +
                          '</div><div class="nm">' +
                          esc(r.nama) +
                          '</div><div class="jb">' +
                          esc(r.jabatan || '-') +
                          '</div></td>' +
                          '<td data-l="Tanggal" class="nw n">' +
                          dmy(r.tanggal) +
                          '</td>' +
                          '<td data-l="Tipe"><span class="tp' +
                          (r.tipe === 'H' ? ' h' : '') +
                          '">' +
                          (r.tipe === 'H' ? 'Holiday' : 'Work Day') +
                          '</span></td>' +
                          '<td data-l="Mulai" class="n">' +
                          esc(r.jam_masuk) +
                          '</td>' +
                          '<td data-l="Selesai" class="n">' +
                          esc(r.jam_keluar) +
                          '</td>' +
                          '<td data-l="Overtime" class="n">' +
                          fmtNum(r.overtime_total) +
                          '</td>' +
                          '<td data-l="Tgl. Input" class="nw n">' +
                          esc(r.input || '-') +
                          '</td>' +
                          '<td class="ac">' +
                          '<button type="button" class="ib" data-edit="' +
                          r.id +
                          '" title="Edit" aria-label="Edit">' +
                          ikon('ico-edit') +
                          '</button>' +
                          '<button type="button" class="ib rm" data-hapus="' +
                          r.id +
                          '" title="Hapus" aria-label="Hapus">' +
                          ikon('ico-hapus') +
                          '</button>' +
                          '</td>' +
                          '</tr>',
                  )
                  .join('')
            : '<tr><td colspan="9" class="empty">Tidak ada data lembur pada periode ini.</td></tr>';
    }

    function load() {
        return window.axios
            .get('/api/lembur')
            .then(function (res) {
                data = res.data.data || [];
                pegawai = res.data.pegawai || [];
                isiPeriode();
                renderEmpList($('cb-s').value);
                render();
                return true;
            })
            .catch(function (e) {
                window.Alert.error(errMsg(e), 'Gagal memuat data');
                return false;
            });
    }

    function resetForm() {
        editId = null;
        setEmp(null);
        $('f-tgl').value = iso(new Date());
        $('f-jm').value = '';
        $('f-jp').value = '';
        $('t1').textContent = 'Tambah lembur';
        $('sub').textContent = 'Simpan';
        ['emp', 'tgl', 'jm', 'jp'].forEach(function (k) {
            err(k, '');
        });
    }

    function valid() {
        let bad = false;

        if (!selEmp) {
            err('emp', 'Pilih karyawan terlebih dahulu.');
            bad = true;
        } else {
            err('emp', '');
        }

        [
            ['f-tgl', 'tgl', 'Isi tanggal.'],
            ['f-jm', 'jm', 'Isi jam masuk.'],
            ['f-jp', 'jp', 'Isi jam pulang.'],
        ].forEach(function (item) {
            if (!$(item[0]).value) {
                err(item[1], item[2]);
                bad = true;
            } else {
                err(item[1], '');
            }
        });

        return !bad;
    }

    function filterKe(tanggal) {
        if (!tanggal) {
            return;
        }

        $('bl').value = +String(tanggal).slice(5, 7);
        $('th').value = String(tanggal).slice(0, 4);
        syncDd('bl');
        syncDd('th');
    }

    function bukaEdit(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        editId = r.id;
        setEmp(r.pegawai_id);
        $('f-tgl').value = r.tanggal;
        $('f-jm').value = r.jam_masuk;
        $('f-jp').value = r.jam_keluar;
        $('t1').textContent = 'Edit lembur';
        $('sub').textContent = 'Simpan Perubahan';
        $('d1').value = '';
        $('d2').value = '';
        window.scrollTo({ top: 0, behavior: 'smooth' });
        $('f-jm').focus();
    }

    function hapus(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        window.Alert.confirm({
            title: 'Hapus lembur?',
            message: 'Lembur ' + r.nama + ' tanggal ' + dmy(r.tanggal) + ' akan dihapus.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete('/api/lembur/' + r.id)
                .then(function () {
                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success('Data lembur berhasil dihapus.', 'Berhasil');
                        }
                    });
                })
                .catch(function (e) {
                    window.Alert.error(errMsg(e), 'Gagal menghapus');
                });
        });
    }

    $('cb-btn').addEventListener('click', function () {
        closeAllDd();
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
        document.querySelectorAll('#payroll-data-lembur .cb.dd.open').forEach(function (wrap) {
            if (!wrap.contains(e.target)) {
                closeDd(wrap);
            }
        });

        if (!$('cb').contains(e.target)) {
            toggleCb(false);
        }
    });

    ['f-tgl', 'f-jm', 'f-jp'].forEach(function (id) {
        $(id).addEventListener('input', function () {
            err(id === 'f-tgl' ? 'tgl' : id === 'f-jm' ? 'jm' : 'jp', '');
        });
    });

    $('rs').addEventListener('click', resetForm);

    $('sub').addEventListener('click', function () {
        if (!valid()) {
            window.Alert.error('Lengkapi kolom bertanda *) dengan benar.', 'Data belum lengkap');
            return;
        }

        const emp = pegawai.filter((e) => e.id === selEmp)[0] || {};
        const tombol = this;
        const nama = emp.nama || 'Karyawan';

        if (editId) {
            const body = {
                employee_id: selEmp,
                tanggal: $('f-tgl').value,
                jam_masuk: $('f-jm').value,
                jam_keluar: $('f-jp').value,
            };

            window.Alert.confirm({
                title: 'Simpan perubahan?',
                message:
                    'Lembur ' + nama + ' tanggal ' + dmy(body.tanggal) + ' (' + body.jam_masuk + ' - ' + body.jam_keluar + ') akan diperbarui.',
                yes: 'Ya, simpan perubahan',
                no: 'Batal',
            }).then(function (ok) {
                if (!ok) {
                    return;
                }

                tombol.disabled = true;

                window.axios
                    .put('/api/lembur/' + editId, body)
                    .then(function () {
                        filterKe(body.tanggal);
                        resetForm();

                        return load().then(function (selesai) {
                            if (selesai) {
                                window.Alert.success('Data lembur berhasil diperbarui.', 'Berhasil');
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

            return;
        }

        const body = {
            employee_id: selEmp,
            tanggal: $('f-tgl').value,
            jam_masuk: $('f-jm').value,
            jam_keluar: $('f-jp').value,
        };

        if (data.some((r) => r.pegawai_id === selEmp && r.tanggal === body.tanggal)) {
            window.Alert.error(
                'Lembur karyawan ini pada tanggal ' + dmy(body.tanggal) + ' sudah ada. Gunakan tombol Edit.',
                'Data sudah ada',
            );
            return;
        }

        window.Alert.confirm({
            title: 'Simpan lembur?',
            message:
                'Lembur ' + nama + ' tanggal ' + dmy(body.tanggal) + ' (' + body.jam_masuk + ' - ' + body.jam_keluar + ') akan disimpan.',
            yes: 'Ya, simpan',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            tombol.disabled = true;

            window.axios
                .post('/api/lembur', body)
                .then(function () {
                    filterKe(body.tanggal);
                    resetForm();

                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success('Data lembur berhasil disimpan.', 'Berhasil');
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
        const edit = e.target.closest('[data-edit]');

        if (edit) {
            bukaEdit(edit.dataset.edit);
            return;
        }

        const hapusBtn = e.target.closest('[data-hapus]');

        if (hapusBtn) {
            hapus(hapusBtn.dataset.hapus);
        }
    });

    ['q', 'bl', 'th', 'd1', 'd2'].forEach(function (k) {
        $(k).addEventListener('input', render);
    });

    $('exp').addEventListener('click', function () {
        const dari = $('d1').value;
        const sampai = $('d2').value;

        if (!dari || !sampai) {
            window.Alert.error(
                'Isi Dari Tanggal dan Sampai Tanggal terlebih dahulu. Export diambil dari rentang tanggal tersebut.',
                'Periode belum lengkap',
            );
            return;
        }

        window.location.href =
            '/api/lembur/export?dari=' + encodeURIComponent(dari) + '&sampai=' + encodeURIComponent(sampai);
    });

    $('imp').addEventListener('click', function () {
        const file = $('file').files[0];

        if (!file) {
            window.Alert.error('Pilih file Excel terlebih dahulu.', 'File belum dipilih');
            return;
        }

        const form = new FormData();
        form.append('file', file);
        const tombol = this;

        window.Alert.confirm({
            title: 'Import data lembur?',
            message:
                'Data pada ' +
                file.name +
                ' akan diimpor. Baris dengan NIK dan nama yang cocok akan disimpan; karyawan dan tanggal yang sama akan diperbarui.',
            yes: 'Ya, import',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            tombol.disabled = true;

            window.axios
                .post('/api/lembur/import', form)
                .then(function (res) {
                    const h = res.data.hasil || {};
                    $('file').value = '';

                    return load().then(function (selesai) {
                        if (!selesai) {
                            return;
                        }

                        // Tampilkan periode terbaru supaya hasil import langsung terlihat.
                        if (data[0]) {
                            filterKe(data[0].tanggal);
                            render();
                        }

                        window.Alert.success(
                            (h.ditambahkan || 0) + ' ditambahkan, ' + (h.diperbarui || 0) + ' diperbarui.',
                            'Import selesai',
                        );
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

    document.addEventListener('livewire:navigating', function () {
        if (root.isConnected) {
            toggleCb(false);
            closeAllDd();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllDd();
            toggleCb(false);
        }
    });

    ['bl', 'th'].forEach(function (id) {
        const wrap = $('dd-' + id);

        if (!wrap) {
            return;
        }

        dds[id] = {
            sel: $(id),
            val: $(id + '-val'),
            list: $(id + '-list'),
        };

        const btn = $(id + '-btn');

        btn.addEventListener('click', function () {
            const open = !wrap.classList.contains('open');
            closeAllDd();
            toggleCb(false);

            if (open) {
                wrap.classList.add('open');
                btn.setAttribute('aria-expanded', 'true');
            }
        });

        dds[id].list.addEventListener('click', function (e) {
            const opt = e.target.closest('[data-value]');

            if (!opt) {
                return;
            }

            dds[id].sel.value = opt.dataset.value;
            closeDd(wrap);
            syncDd(id);
            dds[id].sel.dispatchEvent(new Event('input', { bubbles: true }));
            btn.focus();
        });
    });

    isiPeriode();
    renderEmpList('');
    resetForm();
    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollDataLembur);
} else {
    initPayrollDataLembur();
}

document.addEventListener('livewire:navigated', initPayrollDataLembur);
