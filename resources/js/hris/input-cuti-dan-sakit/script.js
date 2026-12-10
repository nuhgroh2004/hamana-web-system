/*
 * Input Cuti dan Sakit.
 * Riwayat cuti/sakit disimpan di server dan dipakai modul Absensi untuk
 * mengisi status absensi + keterangan pada tanggal yang bersangkutan.
 * Jatah cuti dihitung server dari tanggal masuk + aturan cuti.
 */

const inputCutiRoots = new WeakSet();

function initInputCutiDanSakit() {
    const root = document.getElementById('input-cuti-dan-sakit');

    if (!root || inputCutiRoots.has(root)) {
        return;
    }

    inputCutiRoots.add(root);

    var initial = {};
    try {
        initial = JSON.parse(root.querySelector('[data-hris-initial-data]')?.textContent || '{}');
    } catch (e) {}

    var $ = function (id) {
        return root.querySelector('#' + id);
    };

    var TODAY = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
    var HALF = ['Cuti Setengah Hari', 'Cuti Haid Setengah Hari', 'Sakit Setengah Hari', 'Sakit Setengah Hari Dokter'];
    var HAID = ['Cuti Haid', 'Cuti Haid Setengah Hari'];
    var POTONG = ['Cuti Tahunan', 'Cuti Setengah Hari', 'Sakit', 'Sakit Setengah Hari'];
    var SET_DEFAULT = {
        wait_months: 12,
        first_quota: 10,
        first_valid_months: 18,
        year_quota: 8,
        year_valid_months: 12,
        year_extension_months: 6,
        effective_date: '',
    };

    var S = { q: '', set: null };
    var EMPS = [];
    var sel = new Set();
    var cur = null;

    function esc(s) {
        return String(s).replace(/[&<>"]/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
        });
    }

    function fmt(s) {
        var p = String(s || '').split('-');

        return p.length < 3 ? s : p[2] + '/' + p[1] + '/' + p[0];
    }

    function num(n) {
        return Math.round(n * 10) / 10;
    }

    function pesanError(err) {
        var errors = err && err.response && err.response.data && err.response.data.errors;
        var kunci = errors && Object.keys(errors)[0];

        return kunci ? errors[kunci][0] : 'Permintaan gagal diproses. Coba lagi.';
    }

    function weekdays(a, b) {
        var n = 0;

        for (var d = new Date(a + 'T00:00:00Z'), e = new Date(b + 'T00:00:00Z'); d <= e; d.setUTCDate(d.getUTCDate() + 1)) {
            var w = d.getUTCDay();

            if (w && w < 6) {
                n++;
            }
        }

        return n;
    }

    function addM(s, m) {
        var d = new Date(s + 'T00:00:00Z');
        var day = d.getUTCDate();

        d.setUTCDate(1);
        d.setUTCMonth(d.getUTCMonth() + m);

        var akhir = new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + 1, 0)).getUTCDate();

        d.setUTCDate(Math.min(day, akhir));

        return d.toISOString().slice(0, 10);
    }

    function filtered() {
        var q = S.q.toLowerCase();

        if (!q) {
            return EMPS;
        }

        return EMPS.filter(function (e) {
            return (e.nama + ' ' + e.nik + ' ' + (e.departemen || '')).toLowerCase().indexOf(q) !== -1;
        });
    }

    function selected() {
        return EMPS.filter(function (e) {
            return sel.has(String(e.id));
        });
    }

    function cell(j) {
        if (!j || !j.ada) {
            return ['<div class="it"><small>Belum ada hak cuti</small></div>', '', ''];
        }

        var bal = j.rows
            .map(function (r) {
                return '<div class="it"><span class="bal' + (r.used >= r.amt ? ' low' : '') + '">' + num(r.used) + '/' + num(r.amt) + '</span></div>';
            })
            .join('');

        if (j.over > 0) {
            bal += '<div class="it over">Kurang ' + num(j.over) + ' hari</div>';
        }

        return [
            bal,
            j.rows
                .map(function (r) {
                    return '<div class="it">Tahun ' + esc(r.periode) + '</div>';
                })
                .join(''),
            j.rows
                .map(function (r) {
                    return '<div class="it"><span' + (r.soon ? ' class="bad"' : '') + '>' + fmt(r.exp) + '</span></div>';
                })
                .join(''),
        ];
    }

    function rowHtml(e) {
        var c = cell(e.jatah);
        var checked = sel.has(String(e.id));

        return (
            '<tr data-id="' +
            esc(e.id) +
            '" class="' +
            (checked ? 'sel' : '') +
            '">' +
            '<td class="c"><input type="checkbox" data-c="' +
            esc(e.id) +
            '"' +
            (checked ? ' checked' : '') +
            ' aria-label="Pilih ' +
            esc(e.nama) +
            '"></td>' +
            '<td class="nik">' +
            esc(e.nik) +
            '</td>' +
            '<td class="nm">' +
            esc(e.nama) +
            '</td>' +
            '<td class="dp">' +
            esc(e.departemen || '') +
            '</td>' +
            '<td class="jb">' +
            esc(e.jabatan || '') +
            '</td>' +
            '<td class="ps">' +
            esc(e.posisi || '') +
            '</td>' +
            '<td class="bal">' +
            c[0] +
            '</td>' +
            '<td class="prd">' +
            c[1] +
            '</td>' +
            '<td class="exp">' +
            c[2] +
            '</td>' +
            '</tr>'
        );
    }

    function render() {
        var list = filtered();

        $('rows').innerHTML = list.map(rowHtml).join('');
        $('empty').hidden = list.length > 0;
        $('tw').hidden = list.length === 0;

        var every = list.length > 0 && list.every(function (e) {
            return sel.has(String(e.id));
        });
        var some = list.some(function (e) {
            return sel.has(String(e.id));
        });

        $('all').checked = every;
        $('all').indeterminate = !every && some;
        $('bAdd').disabled = sel.size === 0;
        $('bAddTxt').textContent = 'Tambah jatah cuti (' + sel.size + ' dipilih)';
    }

    function muat(preloaded) {
        $('tw').hidden = true;
        $('empty').hidden = false;
        $('empty').textContent = 'Memuat data…';

        var request = preloaded
            ? Promise.resolve([
                { data: { data: initial.employees || [] } },
                { data: { data: initial.leaveSettings || SET_DEFAULT } },
            ])
            : window.axios.all([
                window.axios.get('/api/cuti-sakit'),
                window.axios.get('/api/cuti-sakit/pengaturan'),
            ]);

        request
            .then(function (hasil) {
                EMPS = (hasil[0].data && hasil[0].data.data) || [];
                S.set = (hasil[1].data && hasil[1].data.data) || SET_DEFAULT;
                $('empty').textContent = 'Tidak ada data';
                render();
            })
            .catch(function () {
                $('tw').hidden = true;
                $('empty').hidden = false;
                $('empty').textContent = 'Data cuti dan sakit gagal dimuat.';
            });
    }

    function openModal(id) {
        $(id).hidden = false;
    }

    function closeModal(id) {
        $(id).hidden = true;
    }

    function balBox() {
        var j = cur.jatah;

        if (!j || !j.ada) {
            $('inBal').innerHTML = 'Belum ada jatah cuti aktif.';

            return;
        }

        $('inBal').innerHTML =
            'Cuti terpakai: <b>' +
            num(j.used) +
            '/' +
            num(j.total) +
            '</b>' +
            (j.over > 0 ? ' · <b class="bad">kurang ' + num(j.over) + ' hari</b>' : '') +
            '<br>' +
            j.rows
                .map(function (r) {
                    return 'Tahun ' + esc(r.periode) + ' · berlaku sampai ' + fmt(r.exp);
                })
                .join('<br>');
    }

    function riwayat() {
        var rec = (cur.rec || []).slice().sort(function (a, b) {
            return a.d1 < b.d1 ? 1 : -1;
        });

        var h = '<div class="bx"><b>Riwayat cuti &amp; sakit</b>';

        h += rec.length
            ? '<table><tr><th>Jenis</th><th>Tanggal</th><th>Hari</th><th></th></tr>' +
              rec
                  .map(function (r) {
                      return (
                          '<tr><td>' +
                          esc(r.t) +
                          (r.jam ? '<br><small>' + esc(r.jam) + '</small>' : '') +
                          '</td><td>' +
                          fmt(r.d1) +
                          (r.d2 && r.d2 !== r.d1 ? ' – ' + fmt(r.d2) : '') +
                          '</td><td>' +
                          num(r.days) +
                          '</td><td class="ac"><button type="button" class="btn del" data-hl="cuti" data-id="' +
                          esc(r.id) +
                          '">Hapus</button></td></tr>'
                      );
                  })
                  .join('') +
              '</table>'
            : '<div class="note">Belum ada riwayat cuti/sakit.</div>';

        $('inRiwayat').innerHTML = h + '</div>';
    }

    function openIn(id) {
        cur =
            EMPS.filter(function (e) {
                return String(e.id) === String(id);
            })[0] || null;

        if (!cur) {
            return;
        }

        $('inT').textContent = cur.nama + ' · ' + cur.nik;
        $('jenis').selectedIndex = 0;
        $('d1').value = TODAY;
        $('d2').value = TODAY;
        $('j1').value = '';
        $('j2').value = '';

        balBox();
        form();
        riwayat();
        openModal('mIn');
    }

    function dur() {
        var j = $('jenis').value;

        if (HALF.indexOf(j) !== -1) {
            return 0.5;
        }

        return $('d2').value >= $('d1').value
            ? j === 'Cuti Tahunan'
                ? weekdays($('d1').value, $('d2').value)
                : Math.round((new Date($('d2').value) - new Date($('d1').value)) / 864e5) + 1
            : 0;
    }

    function form() {
        var j = $('jenis').value;
        var one = HALF.indexOf(j) !== -1;
        var noEnd = one || HAID.indexOf(j) !== -1;

        $('wD2').hidden = noEnd;
        $('wJ1').hidden = !one;
        $('wJ2').hidden = !one;
        $('lD1').textContent = noEnd ? 'Tanggal' : 'Tanggal mulai';

        if (noEnd) {
            $('d2').value = $('d1').value;
        }

        if (!cur) {
            return;
        }

        var d = dur();
        var pot = POTONG.indexOf(j) !== -1;
        var hariKerja = j === 'Cuti Tahunan';
        var html = pot
            ? 'Memotong jatah: <b>' +
              num(d) +
              ' hari</b>' +
              (hariKerja ? ' (Sabtu–Minggu tidak dihitung)' : '') +
              '.'
            : 'Durasi: <b>' + num(d) + ' hari</b>. Tidak memotong jatah cuti.';

        if (pot && cur.jatah && cur.jatah.ada) {
            var sisa = Math.max(cur.jatah.total - cur.jatah.used, 0);

            if (d > sisa) {
                html += '<br><b class="bad">Melebihi sisa jatah aktif (' + num(sisa) + ' hari).</b>';
            }
        }

        $('calc').innerHTML = html;
    }

    function example() {
        var v = function (k) {
            return +$(k).value || 0;
        };
        var d = addM('2026-01-01', v('sWait'));

        $('sEx').innerHTML =
            'Contoh karyawan masuk <b>01/01/2026</b>: jatah pertama <b>' +
            num(v('sFQ')) +
            ' hari</b> pada <b>' +
            fmt(d) +
            '</b>, kadaluarsa <b>' +
            fmt(addM(d, v('sFV'))) +
            '</b>. Lalu tiap 1 Januari dapat <b>' +
            num(v('sYQ')) +
            ' hari</b>, berlaku <b>' +
            v('sYV') +
            '+' +
            v('sYX') +
            ' bulan</b> (mis. jatah 01/01/2027 kadaluarsa ' +
            fmt(addM('2027-01-01', v('sYV') + v('sYX'))) +
            ').';
    }

    $('q').oninput = function () {
        clearTimeout($('q')._t);
        $('q')._t = setTimeout(function () {
            S.q = $('q').value.trim();
            render();
        }, 300);
    };

    $('all').onchange = function (e) {
        filtered().forEach(function (x) {
            if (e.target.checked) {
                sel.add(String(x.id));
            } else {
                sel.delete(String(x.id));
            }
        });

        render();
    };

    $('rows').onclick = function (e) {
        var c = e.target.closest('[data-c]');

        if (c) {
            var id = c.getAttribute('data-c');

            if (c.checked) {
                sel.add(id);
            } else {
                sel.delete(id);
            }

            render();
            return;
        }

        var tr = e.target.closest('tr[data-id]');

        if (tr) {
            openIn(tr.getAttribute('data-id'));
        }
    };

    root.querySelectorAll('[data-x]').forEach(function (b) {
        b.onclick = function () {
            b.closest('.ov').hidden = true;
        };
    });

    $('jenis').oninput = form;
    $('d1').oninput = form;
    $('d2').oninput = form;

    $('bSave').onclick = function () {
        if (!cur) {
            return;
        }

        var j = $('jenis').value;
        var d = dur();

        if (!$('d1').value || d <= 0) {
            window.Alert.error('Tanggal belum valid / tidak ada hari kerja.', 'Tanggal belum lengkap');
            return;
        }

        if (HAID.indexOf(j) !== -1 && $('d2').value !== $('d1').value) {
            window.Alert.error('Cuti Haid maksimal 1 hari.', 'Tanggal tidak sesuai');
            return;
        }

        var one = HALF.indexOf(j) !== -1;

        if (one && (!$('j1').value || !$('j2').value || $('j2').value <= $('j1').value)) {
            window.Alert.error('Isi jam mulai dan selesai dengan benar.', 'Jam belum lengkap');
            return;
        }

        var noEnd = one || HAID.indexOf(j) !== -1;
        var nama = cur.nama;
        var tanggal = noEnd || $('d2').value === $('d1').value
            ? fmt($('d1').value)
            : fmt($('d1').value) + ' – ' + fmt($('d2').value);

        window.Alert.confirm({
            title: 'Simpan cuti/sakit?',
            message: j + ' untuk ' + nama + ' (' + cur.nik + ') tanggal ' + tanggal + ' (' + num(d) + ' hari) akan disimpan.',
            yes: 'Ya, simpan',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .post('/api/cuti-sakit', {
                    employee_id: cur.id,
                    jenis: j,
                    tanggal_mulai: $('d1').value,
                    tanggal_selesai: noEnd ? $('d1').value : $('d2').value,
                    jam_mulai: one ? $('j1').value : null,
                    jam_selesai: one ? $('j2').value : null,
                })
                .then(function (res) {
                    cur.rec = cur.rec || [];
                    cur.rec.push(res.data.data);
                    cur.jatah = res.data.jatah;
                    riwayat();
                    balBox();
                    render();
                    closeModal('mIn');
                    window.Alert.success(j + ' ' + nama + ' tanggal ' + tanggal + ' tersimpan.', 'Tersimpan');
                })
                .catch(function (err) {
                    window.Alert.error(pesanError(err), 'Gagal menyimpan');
                });
        });
    };

    $('inRiwayat').onclick = function (ev) {
        var b = ev.target.closest('[data-hl]');

        if (!b || !cur) {
            return;
        }

        var id = b.getAttribute('data-id');

        window.Alert.confirm({
            title: 'Hapus riwayat cuti/sakit?',
            message: 'Riwayat untuk ' + cur.nama + ' (' + cur.nik + ') akan dihapus dari Absensi.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete('/api/cuti-sakit/' + id)
                .then(function (res) {
                    cur.rec = (cur.rec || []).filter(function (x) {
                        return String(x.id) !== String(id);
                    });
                    cur.jatah = res.data.jatah;
                    riwayat();
                    balBox();
                    render();
                    window.Alert.success('Riwayat cuti/sakit terhapus.', 'Terhapus');
                })
                .catch(function (err) {
                    window.Alert.error(pesanError(err), 'Gagal menghapus');
                });
        });
    };

    $('bAdd').onclick = function () {
        var n = selected();

        if (!n.length) {
            return;
        }

        $('addWho').innerHTML =
            'Untuk <b>' +
            n.length +
            ' karyawan</b>: ' +
            esc(
                n
                    .slice(0, 4)
                    .map(function (e) {
                        return e.nama;
                    })
                    .join(', '),
            ) +
            (n.length > 4 ? ' dst.' : '');
        $('aOp').value = 'tambah';
        $('aVal').value = 12;
        $('aAmt').value = 1;
        $('aNote').value = '';
        openModal('mAdd');
    };

    $('aSave').onclick = function () {
        var amt = +$('aAmt').value;
        var val = +$('aVal').value;
        var n = selected();

        if (!(amt > 0 && val > 0) || !n.length) {
            window.Alert.error('Isi jumlah hari dan masa berlaku.', 'Belum lengkap');
            return;
        }

        var kurang = $('aOp').value === 'kurang';
        var nama = n.map(function (e) {
            return e.nama;
        });

        window.Alert.confirm({
            title: kurang ? 'Kurangi jatah cuti?' : 'Tambah jatah cuti?',
            message:
                (kurang ? 'Pengurangan ' : 'Tambahan ') +
                num(amt) +
                ' hari (berlaku ' +
                val +
                ' bulan) untuk ' +
                n.length +
                ' karyawan: ' +
                nama.slice(0, 4).join(', ') +
                (n.length > 4 ? ' dst.' : '') +
                '.',
            yes: kurang ? 'Ya, kurangi' : 'Ya, tambah',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .post('/api/cuti-sakit/jatah', {
                    employee_ids: n.map(function (e) {
                        return e.id;
                    }),
                    op: $('aOp').value,
                    jumlah: amt,
                    bulan: val,
                    catatan: $('aNote').value.trim() || null,
                })
                .then(function (res) {
                    sel.clear();
                    closeModal('mAdd');
                    muat();
                    window.Alert.success('Jatah cuti disimpan untuk ' + res.data.jumlah + ' karyawan.', 'Tersimpan');
                })
                .catch(function (err) {
                    window.Alert.error(pesanError(err), 'Gagal menyimpan jatah');
                });
        });
    };

    $('bSet').onclick = function () {
        var s = S.set || SET_DEFAULT;

        $('sWait').value = s.wait_months;
        $('sFQ').value = s.first_quota;
        $('sFV').value = s.first_valid_months;
        $('sYQ').value = s.year_quota;
        $('sYV').value = s.year_valid_months;
        $('sYX').value = s.year_extension_months;
        $('sEff').value = s.effective_date || '';

        example();
        openModal('mSet');
    };

    ['sWait', 'sFQ', 'sFV', 'sYQ', 'sYV', 'sYX'].forEach(function (k) {
        $(k).oninput = example;
    });

    $('sSave').onclick = function () {
        var isi = {
            wait_months: +$('sWait').value,
            first_quota: +$('sFQ').value,
            first_valid_months: +$('sFV').value,
            year_quota: +$('sYQ').value,
            year_valid_months: +$('sYV').value,
            year_extension_months: +$('sYX').value,
            effective_date: $('sEff').value || null,
        };

        if (
            [isi.wait_months, isi.first_quota, isi.first_valid_months, isi.year_quota, isi.year_valid_months, isi.year_extension_months].some(function (v) {
                return isNaN(v) || v < 0;
            }) ||
            isi.first_valid_months < 1 ||
            isi.year_valid_months < 1
        ) {
            window.Alert.error('Nilai aturan belum valid.', 'Belum valid');
            return;
        }

        window.Alert.confirm({
            title: 'Simpan aturan cuti?',
            message:
                'Jatah pertama ' + num(isi.first_quota) + ' hari setelah ' + isi.wait_months + ' bulan (berlaku ' + isi.first_valid_months + ' bulan), ' +
                'jatah tiap 1 Januari ' + num(isi.year_quota) + ' hari (berlaku ' + isi.year_valid_months + '+' + isi.year_extension_months + ' bulan)' +
                (isi.effective_date ? ', mulai berlaku ' + fmt(isi.effective_date) : ', untuk seluruh riwayat') +
                '.',
            yes: 'Ya, simpan',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .put('/api/cuti-sakit/pengaturan', isi)
                .then(function (res) {
                    S.set = res.data.data;
                    closeModal('mSet');
                    muat();
                    window.Alert.success('Aturan cuti tersimpan.', 'Tersimpan');
                })
                .catch(function (err) {
                    window.Alert.error(pesanError(err), 'Gagal menyimpan aturan');
                });
        });
    };

    function onKey(ev) {
        if (ev.key !== 'Escape') {
            return;
        }

        Array.prototype.forEach.call(root.querySelectorAll('.ov:not([hidden])'), function (ov) {
            ov.hidden = true;
        });
    }

    document.addEventListener('keydown', onKey);

    function onNav() {
        document.removeEventListener('keydown', onKey);
        document.removeEventListener('livewire:navigating', onNav);
    }

    document.addEventListener('livewire:navigating', onNav);

    muat(true);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initInputCutiDanSakit);
} else {
    initInputCutiDanSakit();
}

document.addEventListener('livewire:navigated', initInputCutiDanSakit);
