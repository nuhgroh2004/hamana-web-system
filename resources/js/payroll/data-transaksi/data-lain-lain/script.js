const initPayrollDataLainLainRoots = new WeakSet();

function initPayrollDataLainLain() {
    const root = document.getElementById('payroll-data-lain-lain');

    if (!root || initPayrollDataLainLainRoots.has(root)) {
        return;
    }

    initPayrollDataLainLainRoots.add(root);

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
    const tgl = (v) => {
        const s = String(v || '');

        return s ? s.slice(8, 10) + '/' + s.slice(5, 7) + '/' + s.slice(2, 4) : '-';
    };
    const jam = (v) => String(v || '').slice(11, 16);
    const ikon = (id) => {
        const t = document.getElementById(id);

        return t ? t.innerHTML : '';
    };
    const money = (v) => 'Rp ' + fmtNum(v);

    // Data awal dirender server agar tabel terisi tanpa permintaan API pertama.
    let data = [];
    let pegawai = [];

    try {
        const awal = JSON.parse(($('lain-lain-awal') || {}).textContent || '{}');
        data = awal.data || [];
        pegawai = awal.pegawai || [];
    } catch (e) {
        data = [];
        pegawai = [];
    }

    let editId = null;
    let selEmp = null;
    const dds = {};

    const KET = [
        ['f-pro', 'f-ketp'],
        ['f-kom', 'f-ketk'],
        ['f-oth', 'f-keto'],
        ['f-thr', 'f-ketthr'],
        ['f-bon', 'f-ketbon'],
    ];
    const AMOUNT = ['f-pro', 'f-kom', 'f-oth', 'f-thr', 'f-bon'];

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
        document.querySelectorAll('#payroll-data-lain-lain .cb.dd.open').forEach(closeDd);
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

    function pkwt() {
        return $('f-kom-mode').value === 'pkwt';
    }

    // Keterangan hanya berarti saat nominalnya diisi, jadi disembunyikan saat 0.
    function syncKet() {
        KET.forEach(function (pair) {
            const on = nominal(pair[0]) > 0;

            $(pair[1]).hidden = !on;

            if (!on) {
                $(pair[1]).value = '';
            }
        });

        $('f-ketk').readOnly = pkwt();

        if (pkwt()) {
            $('f-ketk').value = nominal('f-kom') > 0 ? 'kompensasi pkwt' : '';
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

    function amountCell(value, ket, label) {
        return (
            '<td data-l="' +
            esc(label) +
            '" class="amt' +
            (value ? '' : ' zero') +
            '">' +
            (value ? fmtNum(value) : '0') +
            (ket ? '<div class="ket">' + esc(ket) + '</div>' : '') +
            '</td>'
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
                          '<td data-l="Periode" class="nw pd"><span class="tp">' +
                          MON[r.bulan - 1].slice(0, 3) +
                          ' ' +
                          r.tahun +
                          '</span></td>' +
                          amountCell(r.project, r.ket_project, 'Project (Rp)') +
                          amountCell(r.kompensasi, r.ket_kompensasi, 'Kompensasi (Rp)') +
                          amountCell(r.others, r.ket_others, 'Others (Rp)') +
                          amountCell(r.thr, r.ket_thr, 'THR (Rp)') +
                          amountCell(r.bonus, r.ket_bonus, 'Bonus (Rp)') +
                          '<td data-l="Tgl. Input" class="nw n tg" title="' +
                          esc(r.input || '') +
                          '">' +
                          tgl(r.input) +
                          (r.input ? '<span class="jam">' + jam(r.input) + '</span>' : '') +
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
            : '<tr><td colspan="10" class="empty">Tidak ada data tunjangan lain-lain pada periode ini.</td></tr>';
    }

    function load() {
        return window.axios
            .get('/api/tunjangan-lain-lain')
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
        AMOUNT.forEach(function (id) {
            $(id).value = '';
        });
        KET.forEach(function (pair) {
            $(pair[1]).value = '';
        });
        $('f-kom-mode').disabled = false;
        $('f-kom-mode').value = 'kompensasi';
        $('f-kom').placeholder = '0';
        $('f-kom').setAttribute('aria-label', 'Kompensasi');
        $('t1').textContent = 'Tambah tunjangan lain-lain';
        $('sub').textContent = 'Simpan';
        ['emp', 'pro', 'kom'].forEach(function (k) {
            err(k, '');
        });
        syncKet();
    }

    function valid() {
        let ok = true;

        if (!selEmp) {
            err('emp', 'Pilih karyawan terlebih dahulu.');
            ok = false;
        } else {
            err('emp', '');
        }

        const kom = nominal('f-kom');

        if (pkwt() && (!Number.isInteger(kom) || kom < 1 || kom > 120)) {
            err('kom', 'Jumlah bulan PKWT harus bilangan bulat 1-120.');
            ok = false;
        } else {
            err('kom', '');
        }

        const total = nominal('f-pro') + nominal('f-oth') + nominal('f-thr') + nominal('f-bon') + kom;

        if (total <= 0) {
            err('pro', 'Isi minimal salah satu nominal tunjangan.');
            ok = false;
        } else {
            err('pro', '');
        }

        return ok;
    }

    function bukaEdit(id) {
        const r = data.filter((x) => String(x.id) === String(id))[0];

        if (!r) {
            return;
        }

        editId = r.id;
        $('f-kom-mode').value = 'kompensasi';
        $('f-kom-mode').disabled = true;
        $('f-kom').placeholder = '0';
        $('f-kom').setAttribute('aria-label', 'Kompensasi');
        setEmp(r.pegawai_id);
        $('f-bl').value = r.bulan;
        $('f-th').value = r.tahun;
        $('f-pro').value = r.project || '';
        $('f-kom').value = r.kompensasi || '';
        $('f-oth').value = r.others || '';
        $('f-thr').value = r.thr || '';
        $('f-bon').value = r.bonus || '';
        syncDd('f-bl');
        syncDd('f-th');
        syncKet();
        $('f-ketp').value = r.ket_project || '';
        $('f-ketk').value = r.ket_kompensasi || '';
        $('f-keto').value = r.ket_others || '';
        $('f-ketthr').value = r.ket_thr || '';
        $('f-ketbon').value = r.ket_bonus || '';
        $('t1').textContent = 'Edit tunjangan lain-lain';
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
            title: 'Hapus data tunjangan lain-lain?',
            message:
                'Data ' +
                r.nama +
                ' periode ' +
                MON[r.bulan - 1] +
                ' ' +
                r.tahun +
                ' akan dihapus dan tidak bisa dikembalikan.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete('/api/tunjangan-lain-lain/' + r.id)
                .then(function () {
                    return load().then(function (selesai) {
                        if (selesai) {
                            window.Alert.success('Data tunjangan lain-lain berhasil dihapus.', 'Berhasil');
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
        document.querySelectorAll('#payroll-data-lain-lain .cb.dd.open').forEach(function (wrap) {
            if (!wrap.contains(e.target)) {
                closeDd(wrap);
            }
        });

        if (!$('cb').contains(e.target)) {
            toggleCb(false);
        }
    });

    $('f-kom-mode').addEventListener('change', function () {
        $('f-kom').value = '';
        $('f-kom').placeholder = pkwt() ? 'Bulan' : '0';
        $('f-kom').setAttribute(
            'aria-label',
            pkwt() ? 'Jumlah bulan kompensasi PKWT' : 'Kompensasi',
        );
        err('kom', '');
        syncKet();
    });

    AMOUNT.forEach(function (id) {
        $(id).addEventListener('input', function () {
            err(id === 'f-pro' ? 'pro' : id === 'f-kom' ? 'kom' : '', '');
            syncKet();
        });
    });

    $('rs').addEventListener('click', resetForm);

    $('sub').addEventListener('click', function () {
        if (!valid()) {
            window.Alert.error('Lengkapi kolom bertanda *) dengan benar.', 'Data belum lengkap');
            return;
        }

        const isPkwt = pkwt() && !editId;
        const kom = nominal('f-kom');
        const pro = nominal('f-pro');
        const oth = nominal('f-oth');
        const thr = nominal('f-thr');
        const bon = nominal('f-bon');
        const body = {
            employee_id: selEmp,
            bulan: +$('f-bl').value,
            tahun: +$('f-th').value,
            project: pro,
            kompensasi: isPkwt ? 0 : kom,
            others: oth,
            thr: thr,
            bonus: bon,
            ket_project: pro > 0 ? $('f-ketp').value.trim() || null : null,
            ket_kompensasi: isPkwt ? 'kompensasi pkwt' : kom > 0 ? $('f-ketk').value.trim() || null : null,
            ket_others: oth > 0 ? $('f-keto').value.trim() || null : null,
            ket_thr: thr > 0 ? $('f-ketthr').value.trim() || null : null,
            ket_bonus: bon > 0 ? $('f-ketbon').value.trim() || null : null,
        };

        if (!editId) {
            body.kom_mode = isPkwt ? 'pkwt' : 'kompensasi';

            if (isPkwt) {
                body.kom_bulan = kom;
            }
        }

        const ringkas = [];

        if (pro > 0) ringkas.push('Project ' + money(pro));
        if (isPkwt) ringkas.push('Kompensasi PKWT ' + kom + ' bulan');
        else if (kom > 0) ringkas.push('Kompensasi ' + money(kom));
        if (oth > 0) ringkas.push('Others ' + money(oth));
        if (thr > 0) ringkas.push('THR ' + money(thr));
        if (bon > 0) ringkas.push('Bonus ' + money(bon));

        const emp = pegawai.filter((e) => e.id === selEmp)[0] || {};
        const pesan = editId
            ? 'Data tunjangan lain-lain berhasil diperbarui.'
            : 'Data tunjangan lain-lain berhasil disimpan.';
        const tombol = this;

        window.Alert.confirm({
            title: editId ? 'Simpan perubahan?' : 'Simpan tunjangan lain-lain?',
            message:
                (emp.nama || 'Karyawan') +
                ' (' +
                (emp.nik || '-') +
                ') periode ' +
                MON[body.bulan - 1] +
                ' ' +
                body.tahun +
                ': ' +
                ringkas.join(', ') +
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
                ? window.axios.put('/api/tunjangan-lain-lain/' + editId, body)
                : window.axios.post('/api/tunjangan-lain-lain', body)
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
            title: 'Import data tunjangan lain-lain?',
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
                .post('/api/tunjangan-lain-lain/import', form)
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
    document.addEventListener('DOMContentLoaded', initPayrollDataLainLain);
} else {
    initPayrollDataLainLain();
}

document.addEventListener('livewire:navigated', initPayrollDataLainLain);
