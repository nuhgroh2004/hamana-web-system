/*
 * Input Cuti dan Sakit.
 * Riwayat cuti/sakit disimpan di server dan dipakai modul Absensi untuk
 * mengisi status absensi + keterangan pada tanggal yang bersangkutan.
 */

const inputCutiRoots = new WeakSet();

function initInputCutiDanSakit() {
    const root = document.getElementById('input-cuti-dan-sakit');

    if (!root || inputCutiRoots.has(root)) {
        return;
    }

    inputCutiRoots.add(root);

    var $ = function (id) {
        return root.querySelector('#' + id);
    };

    var TODAY = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
    var HALF = ['Cuti Setengah Hari', 'Cuti Haid Setengah Hari', 'Sakit Setengah Hari', 'Sakit Setengah Hari Dokter'];
    var HAID = ['Cuti Haid', 'Cuti Haid Setengah Hari'];
    var POTONG = ['Cuti Tahunan', 'Cuti Setengah Hari', 'Sakit', 'Sakit Setengah Hari'];

    var S = { q: '' };
    var EMPS = [];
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

    function filtered() {
        var q = S.q.toLowerCase();

        if (!q) {
            return EMPS;
        }

        return EMPS.filter(function (e) {
            return (e.nama + ' ' + e.nik + ' ' + (e.departemen || '')).toLowerCase().indexOf(q) !== -1;
        });
    }

    function rowHtml(e) {
        return (
            '<tr data-id="' +
            esc(e.id) +
            '">' +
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
            // shortcut: hak cuti belum dihitung, tampil 0/8 sampai data hak cuti tersedia.
            '<td class="bal"><div class="it"><span class="bal">0/8</span></div></td>' +
            '<td class="prd">-</td>' +
            '<td class="exp">-</td>' +
            '</tr>'
        );
    }

    function render() {
        var list = filtered();

        $('rows').innerHTML = list.map(rowHtml).join('');
        $('empty').hidden = list.length > 0;
        $('tw').hidden = list.length === 0;
    }

    function muat() {
        $('tw').hidden = true;
        $('empty').hidden = false;
        $('empty').textContent = 'Memuat data…';

        window.axios
            .get('/api/cuti-sakit')
            .then(function (res) {
                EMPS = (res.data && res.data.data) || [];
                $('empty').textContent = 'Tidak ada data';
                render();
            })
            .catch(function () {
                $('tw').hidden = true;
                $('empty').hidden = false;
                $('empty').textContent = 'Data cuti dan sakit gagal dimuat.';
            });
    }

    function closeModal(id) {
        $(id).hidden = true;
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
        $('inBal').innerHTML = 'Cuti terpakai: <b>0/8</b> (sementara). Riwayat di bawah tersimpan di server dan dipakai modul Absensi.';
        $('jenis').selectedIndex = 0;
        $('d1').value = TODAY;
        $('d2').value = TODAY;
        $('j1').value = '';
        $('j2').value = '';

        form();
        riwayat();
        $('mIn').hidden = false;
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

        $('calc').innerHTML = pot
            ? 'Memotong jatah: <b>' +
              num(d) +
              ' hari</b>' +
              (hariKerja ? ' (Sabtu–Minggu tidak dihitung)' : '') +
              '.'
            : 'Durasi: <b>' + num(d) + ' hari</b>. Tidak memotong jatah cuti.';
    }

    $('q').oninput = function () {
        clearTimeout($('q')._t);
        $('q')._t = setTimeout(function () {
            S.q = $('q').value.trim();
            render();
        }, 300);
    };

    $('rows').onclick = function (e) {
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
                    riwayat();
                    form();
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
                .then(function () {
                    cur.rec = (cur.rec || []).filter(function (x) {
                        return String(x.id) !== String(id);
                    });
                    riwayat();
                    window.Alert.success('Riwayat cuti/sakit terhapus.', 'Terhapus');
                })
                .catch(function (err) {
                    window.Alert.error(pesanError(err), 'Gagal menghapus');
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

    muat();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initInputCutiDanSakit);
} else {
    initInputCutiDanSakit();
}

document.addEventListener('livewire:navigated', initInputCutiDanSakit);
