const initPayrollDataAdjustmentRoots = new WeakSet();

function initPayrollDataAdjustment() {
    const root = document.getElementById('payroll-data-adjustment');

    if (!root || initPayrollDataAdjustmentRoots.has(root)) {
        return;
    }

    initPayrollDataAdjustmentRoots.add(root);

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
    const money = (v) => 'Rp ' + fmtNum(Math.abs(v));

    // Data awal dirender server agar tabel terisi tanpa permintaan API pertama.
    let data = [];
    let pegawai = [];

    try {
        const awal = JSON.parse(($('adjustment-awal') || {}).textContent || '{}');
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
        const b = String(bulan || $('f-bl').value || new Date().getMonth() + 1);
        const t = String(tahun || $('f-th').value || new Date().getFullYear());
        const opsiBulan = MON.map(
            (m, i) =>
                '<option value="' + (i + 1) + '"' + (String(i + 1) === b ? ' selected' : '') + '>' + m + '</option>',
        ).join('');
        const set = new Set();

        for (let y = new Date().getFullYear() - 2; y <= new Date().getFullYear() + 2; y++) {
            set.add(String(y));
        }

        data.forEach((r) => set.add(String(r.tahun)));

        const opsiTahun = [...set]
            .sort()
            .map((y) => '<option value="' + y + '"' + (y === t ? ' selected' : '') + '>' + y + '</option>')
            .join('');

        $('f-bl').innerHTML = opsiBulan;
        $('bl').innerHTML = opsiBulan;
        $('f-th').innerHTML = opsiTahun;
        $('th').innerHTML = opsiTahun;

        ['f-bl', 'f-th', 'bl', 'th'].forEach(syncDd);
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
        document.querySelectorAll('#payroll-data-adjustment .cb.dd.open').forEach(closeDd);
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

    function nominal(id) {
        const v = $(id).value.trim();

        return v === '' || isNaN(+v) ? 0 : +v;
    }

    // Keterangan hanya berarti saat nominalnya diisi, jadi input dimatikan saat 0.
    function syncKet() {
        const pro = nominal('f-pro');
        const ded = nominal('f-ded');

        $('f-ketp').disabled = pro === 0;
        $('f-ketd').disabled = ded === 0;

        if (pro === 0) {
            $('f-ketp').value = '';
        }

        if (ded === 0) {
            $('f-ketd').value = '';
        }
    }

    function daftar() {
        const q = $('q').value.trim().toLowerCase();
        const b = +$('bl').value;
        const t = +$('th').value;

        return data
            .filter((r) => +r.bulan === b && +r.tahun === t)
            .filter(
                (r) =>
                    !q ||
                    String(r.nama).toLowerCase().includes(q) ||
                    String(r.nik).toLowerCase().includes(q),
            );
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
                          '<td data-l="Periode" class="nw"><span class="tp">' +
                          MON[r.bulan - 1] +
                          ' ' +
                          r.tahun +
                          '</span></td>' +
                          '<td data-l="Proporsional (Rp)" class="amt' +
                          (r.proporsional ? '' : ' zero') +
                          '">' +
                          (r.proporsional
                              ? (r.proporsional < 0 ? '- ' : '') + money(r.proporsional)
                              : '0') +
                          (r.ket_proporsional ? '<div class="ket">' + esc(r.ket_proporsional) + '</div>' : '') +
                          '</td>' +
                          '<td data-l="Deduction / Penambahan (Rp)" class="amt' +
                          (r.deduction ? '' : ' zero') +
                          '">' +
                          (r.deduction < 0
                              ? '<span class="add">+ ' + money(r.deduction) + '</span>'
                              : r.deduction
                                ? money(r.deduction)
                                : '0') +
                          (r.ket_deduction ? '<div class="ket">' + esc(r.ket_deduction) + '</div>' : '') +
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
            : '<tr><td colspan="7" class="empty">Tidak ada data adjustment pada periode ini.</td></tr>';
    }

    function load() {
        return window.axios
            .get('/api/adjustment')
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
        $('f-pro').value = '';
        $('f-ded').value = '';
        $('f-jenis').value = 'potong';
        $('f-ketp').value = '';
        $('f-ketd').value = '';
        $('t1').textContent = 'Tambah adjustment';
        $('sub').textContent = 'Simpan';
        ['emp', 'pro', 'ded'].forEach(function (k) {
            err(k, '');
        });
        syncKet();
    }

    function valid() {
        let bad = false;

        if (!selEmp) {
            err('emp', 'Pilih karyawan terlebih dahulu.');
            bad = true;
        } else {
            err('emp', '');
        }

        const pro = nominal('f-pro');
        const ded = nominal('f-ded');

        if (ded < 0) {
            err('ded', 'Isi deduction tanpa tanda minus, lalu pilih Penambahan.');
            bad = true;
        } else {
            err('ded', '');
        }

        if (pro === 0 && ded === 0) {
            err('pro', 'Isi minimal salah satu nominal adjustment.');
            bad = true;
        } else {
            err('pro', '');
        }

        return !bad;
    }

    function bukaEdit(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        editId = r.id;
        setEmp(r.pegawai_id);
        $('f-bl').value = r.bulan;
        $('f-th').value = r.tahun;
        $('f-pro').value = r.proporsional || '';
        $('f-jenis').value = r.deduction < 0 ? 'tambah' : 'potong';
        $('f-ded').value = r.deduction ? Math.abs(r.deduction) : '';
        syncDd('f-bl');
        syncDd('f-th');
        syncKet();
        $('f-ketp').value = r.ket_proporsional || '';
        $('f-ketd').value = r.ket_deduction || '';
        $('t1').textContent = 'Edit adjustment';
        $('sub').textContent = 'Simpan Perubahan';
        window.scrollTo({ top: 0, behavior: 'smooth' });
        $('f-pro').focus();
    }

    function hapus(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        window.Alert.confirm({
            title: 'Hapus adjustment?',
            message:
                'Data ' +
                r.nama +
                ' periode ' +
                MON[r.bulan - 1] +
                ' ' +
                r.tahun +
                ' akan dihapus.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete('/api/adjustment/' + r.id)
                .then(function () {
                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success('Data adjustment berhasil dihapus.', 'Berhasil');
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
        document.querySelectorAll('#payroll-data-adjustment .cb.dd.open').forEach(function (wrap) {
            if (!wrap.contains(e.target)) {
                closeDd(wrap);
            }
        });

        if (!$('cb').contains(e.target)) {
            toggleCb(false);
        }
    });

    ['f-pro', 'f-ded'].forEach(function (id) {
        $(id).addEventListener('input', function () {
            err(id === 'f-pro' ? 'pro' : 'ded', '');
            syncKet();
        });
    });

    $('rs').addEventListener('click', resetForm);

    $('sub').addEventListener('click', function () {
        if (!valid()) {
            window.Alert.error('Lengkapi kolom bertanda *) dengan benar.', 'Data belum lengkap');
            return;
        }

        const pro = nominal('f-pro');
        const ded = nominal('f-ded');
        const tambah = $('f-jenis').value === 'tambah';
        const body = {
            employee_id: selEmp,
            bulan: +$('f-bl').value,
            tahun: +$('f-th').value,
            proporsional: pro,
            deduction: tambah ? -ded : ded,
            ket_proporsional: pro !== 0 ? $('f-ketp').value.trim() || null : null,
            ket_deduction: ded !== 0 ? $('f-ketd').value.trim() || null : null,
        };
        const emp = pegawai.filter((e) => e.id === selEmp)[0] || {};
        const pesan = editId
            ? 'Data adjustment berhasil diperbarui.'
            : 'Data adjustment berhasil disimpan.';
        const tombol = this;

        window.Alert.confirm({
            title: editId ? 'Simpan perubahan?' : 'Simpan adjustment?',
            message:
                (emp.nama || 'Karyawan') +
                ' (' +
                (emp.nik || '-') +
                ') periode ' +
                MON[body.bulan - 1] +
                ' ' +
                body.tahun +
                ' dengan Adjustment Proporsional ' +
                (pro < 0 ? '- ' : '') +
                money(pro) +
                ' dan ' +
                (body.deduction < 0 ? 'Penambahan ' : 'Deduction ') +
                money(ded) +
                '.' +
                (editId ? '' : ' Data periode yang sudah ada akan diperbarui.'),
            yes: editId ? 'Ya, simpan perubahan' : 'Ya, simpan',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            tombol.disabled = true;

            (editId
                ? window.axios.put('/api/adjustment/' + editId, body)
                : window.axios.post('/api/adjustment', body)
            )
                .then(function () {
                    $('bl').value = body.bulan;
                    $('th').value = body.tahun;
                    resetForm();

                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success(pesan, 'Berhasil');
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

    ['q', 'bl', 'th'].forEach(function (k) {
        $(k).addEventListener('input', render);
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
            title: 'Import data adjustment?',
            message:
                'Data pada ' +
                file.name +
                ' akan diimpor. Baris dengan karyawan dan periode yang cocok akan diperbarui.',
            yes: 'Ya, import',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            tombol.disabled = true;

            window.axios
                .post('/api/adjustment/import', form)
                .then(function (res) {
                    const h = res.data.hasil || {};
                    $('file').value = '';

                    return load().then(function (selesai) {
                        if (!selesai) {
                            return;
                        }

                        // Tampilkan periode terbaru supaya hasil import langsung terlihat.
                        if (data[0]) {
                            $('bl').value = data[0].bulan;
                            $('th').value = data[0].tahun;
                            syncDd('bl');
                            syncDd('th');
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

    ['f-bl', 'f-th', 'bl', 'th'].forEach(function (id) {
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

    const terbaru = data[0];
    isiPeriode(terbaru ? terbaru.bulan : undefined, terbaru ? terbaru.tahun : undefined);
    renderEmpList('');
    syncKet();
    render();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPayrollDataAdjustment);
} else {
    initPayrollDataAdjustment();
}

document.addEventListener('livewire:navigated', initPayrollDataAdjustment);
