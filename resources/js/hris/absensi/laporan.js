/* Laporan absensi per karyawan — pratinjau "DAILY ATTENDANCE REPORT".
   Dipanggil dari tab Rekap (double-klik baris atau tombol Laporan karyawan).
   Unduhan PDF/Excel belum aktif pada tahap UI ini. */

(function (HB) {
    var BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    var LEBAR = [26, 22, 44, 30, 44, 30, 42, 40, 42, 42, 17, 17, 17, 17, 17, 26,
        26, 28, 38, 28, 46, 122];

    var KEPALA_HTML = [
        '<th rowspan="2">Shif</th>', '<th rowspan="2">Hari</th>',
        '<th rowspan="2">Date In</th>', '<th rowspan="2">In</th>',
        '<th rowspan="2">Date Out</th>', '<th rowspan="2">Out</th>',
        '<th rowspan="2">Working</th>', '<th rowspan="2">Normal</th>',
        '<th rowspan="2">Late</th>', '<th rowspan="2">Go Early</th>',
        '<th colspan="6">Overtime</th>',
        '<th rowspan="2">sakit</th>', '<th rowspan="2">cuti Haid</th>',
        '<th rowspan="2">Cuti Tahuna</th>', '<th rowspan="2">Dinas</th>',
        '<th rowspan="2">Kegiatan external</th>', '<th rowspan="2">Keterangan</th>',
    ].join('') + '</tr><tr>' + [1, 2, 3, 4, 5, 'Total']
        .map(function (n) { return '<th>' + n + '</th>'; }).join('');

    var BATAS_MASUK = 8 * 60;
    var BATAS_KELUAR = 17 * 60;
    var TAP_MINIMAL = 30;

    var daftar = [];
    var aktif = 0;

    function pad(n) { return (n < 10 ? '0' : '') + n; }

    function jam(v) {
        var m = /^(\d{1,2}):(\d{2})/.exec(String(v || ''));
        return m ? pad(+m[1]) + ':' + m[2] : null;
    }

    function menit(hhmm) {
        var m = /^(\d{1,2}):(\d{2})$/.exec(String(hhmm || ''));
        return m ? +m[1] * 60 + +m[2] : null;
    }

    function durasi(masuk, keluar) {
        var a = menit(masuk);
        var b = menit(keluar);
        if (a === null || b === null) return '00:00';
        if (b < a) b += 24 * 60;
        var d = b - a;
        return pad(Math.floor(d / 60)) + ':' + pad(d % 60);
    }

    function terlambat(masuk) {
        var a = menit(masuk);
        if (a === null || a <= 8 * 60 || a >= 12 * 60) return '00:00';
        var d = a - 8 * 60;
        return pad(Math.floor(d / 60)) + ':' + pad(d % 60);
    }

    function teksDurasi(total) {
        total = Math.max(0, Math.round(total || 0));
        return pad(Math.floor(total / 60)) + ':' + pad(total % 60);
    }

    function indikatorHarian(a) {
        var masuk = menit(jam(a.jam_masuk));
        var keluar = menit(jam(a.jam_keluar));
        var telat = 0, awal = 0;

        if (String(a.status_masuk || '') === 'Terlambat' && masuk !== null && masuk > BATAS_MASUK && masuk < 12 * 60) {
            telat = masuk - BATAS_MASUK;
        }

        if (String(a.status_keluar || '') === 'Pulang Lebih Awal' && keluar !== null && keluar < BATAS_KELUAR) {
            var sah = masuk === null || (masuk >= 4 * 60 && keluar - masuk >= TAP_MINIMAL);
            if (sah) awal = BATAS_KELUAR - keluar;
        }

        return { telat: telat, awal: awal };
    }

    function tglID(iso) {
        var p = String(iso || '').slice(0, 10).split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : '';
    }

    function tglEn(iso) {
        var p = String(iso || '').slice(0, 10).split('-');
        if (p.length !== 3) return '';
        return p[2] + '-' + (BULAN[+p[1] - 1] || p[1]) + '-' + p[0].slice(2);
    }

    function akhirBulan(bulan) {
        var p = String(bulan || '').split('-');
        if (p.length !== 2) return '';
        var d = new Date(+p[0], +p[1], 0);
        return p[0] + '-' + p[1] + '-' + pad(d.getDate());
    }

    function periode() {
        var p = HB.periodeData || {};

        if (p.dari && p.sampai) return { dari: p.dari, sampai: p.sampai };

        if (p.month) {
            var akhir = akhirBulan(p.month);
            var hariIni = HB.hariIniWIB();
            return { dari: p.month + '-01', sampai: akhir < hariIni ? akhir : hariIni };
        }

        return { dari: '', sampai: '' };
    }

    function model(emp) {
        var p = periode();
        var baris = [];
        var h0 = 0, wIn = 0;
        var nTelat = 0, nAwal = 0, menitTelat = 0, menitAwal = 0;

        (emp.attendance || []).slice()
            .sort(function (a, b) { return String(a.tanggal).localeCompare(String(b.tanggal)); })
            .forEach(function (a) {
                if (HB.masaDepan(a)) return;

                var masuk = jam(a.jam_masuk);
                var keluar = jam(a.jam_keluar);
                var tap = !!(masuk || keluar);
                var s = String(a.status_absensi || '');
                var libur = !!a.libur_nama || s === 'Hari Libur';
                var kategori = /^(Cuti|Sakit|Izin|Dinas)\b/.test(s);
                var ho = !libur && !kategori;

                var late = terlambat(masuk);
                var lateMenit = menit(late) || 0;
                var ind = indikatorHarian(a);
                var goEarly = ho ? teksDurasi(ind.awal) : '00:00';

                if (ho) {
                    h0++;
                    if (String(a.status_masuk || '') === 'Terlambat') nTelat++;
                    menitTelat += lateMenit;
                    if (ind.awal > 0) { nAwal++; menitAwal += ind.awal; }
                }

                if (masuk || (keluar && !kategori)) wIn++;

                baris.push([
                    tap ? 'HO' : 'HW',
                    tap ? 0 : 1,
                    tglID(a.tanggal),
                    masuk || '------',
                    tglID(a.tanggal),
                    keluar || '------',
                    durasi(masuk, keluar),
                    tap ? '08:00' : '00:00',
                    late,
                    goEarly,
                    '', '', '', '', '', '',
                    /^Sakit\b/.test(s) ? 1 : '',
                    /^Cuti Haid\b/.test(s) ? 1 : '',
                    /^Cuti (Biasa|Setengah Hari)\b/.test(s) ? 1 : '',
                    /^Dinas\b/.test(s) ? 1 : '',
                    /^Izin Keluar Kantor\b/.test(s) ? 1 : '',
                    libur ? (a.libur_nama || a.keterangan || 'Hari Libur') : (a.keterangan || ''),
                ]);
            });

        return {
            nik: String(emp.nik || ''),
            nama: String(emp.nama || ''),
            jabatan: String(emp.jabatan || '-'),
            departemen: String(emp.departemen || emp._div || '-'),
            periodeEn: p.dari && p.sampai ? tglEn(p.dari) + ' to ' + tglEn(p.sampai) : '',
            periodeIso: p.dari && p.sampai ? p.dari + ' - ' + p.sampai : '',
            baris, h0, wIn, nTelat, nAwal, menitTelat, menitAwal,
        };
    }

    function sel(v) {
        return v === '' || v === null || v === undefined ? '&nbsp;' : HB.esc(v);
    }

    function htmlLaporan(m) {
        var isi = m.baris.map(function (r) {
            return '<tr>' + r.map(function (v) { return '<td>' + sel(v) + '</td>'; }).join('') + '</tr>';
        }).join('');

        if (!isi) {
            isi = '<tr><td colspan="22" class="lap-kosong">Tidak ada data absensi pada periode ini.</td></tr>';
        }

        return '<div class="lap-doc">' +
            '<div class="lap-kop">' +
                '<div class="lap-pt">PT.Hamana Works Tira Indonesia</div>' +
                '<div class="lap-alamat">Jl. Garuda No. 44 Ds.Munjungagung, Kec. Kramat</div>' +
                '<div class="lap-alamat">Tegal</div>' +
            '</div>' +
            '<div class="lap-head"><b>DAILY ATTENDANCE REPORT</b>' +
                '<span>Period: <b>' + HB.esc(m.periodeEn || '-') + '</b></span></div>' +
            '<table class="lap-id"><tbody>' +
                '<tr>' +
                    '<td><span>Employee ID:</span> <b>' + HB.esc(m.nik) + '</b></td>' +
                    '<td><span>Departement:</span> <b>' + HB.esc(m.departemen) + '</b></td>' +
                '</tr><tr>' +
                    '<td><span>Name:</span> <b>' + HB.esc(m.nama) + '</b></td>' +
                    '<td><span>Title:</span> <b>' + HB.esc(m.jabatan) + '</b></td>' +
                '</tr>' +
            '</tbody></table>' +
            '<table class="lap-tabel">' +
                '<colgroup>' + LEBAR.map(function (n) { return '<col style="width:' + n + 'pt">'; }).join('') + '</colgroup>' +
                '<thead><tr>' + KEPALA_HTML + '</tr></thead>' +
                '<tbody>' + isi + '</tbody>' +
                '<tfoot>' +
                    '<tr class="lap-total">' +
                        '<td colspan="3" rowspan="2">Total</td>' +
                        '<td colspan="2" rowspan="2">H0 = ' + m.h0 + '</td>' +
                        '<td colspan="3" rowspan="2">W In = ' + m.wIn + '</td>' +
                        '<td>L = ' + m.nTelat + '</td>' +
                        '<td>GE = ' + m.nAwal + '</td>' +
                        '<td colspan="6" rowspan="2"></td>' +
                        '<td colspan="6" rowspan="2"></td>' +
                    '</tr>' +
                    '<tr class="lap-total">' +
                        '<td>LA = ' + teksDurasi(m.menitTelat) + '</td>' +
                        '<td>GEA = ' + teksDurasi(m.menitAwal) + '</td>' +
                    '</tr>' +
                '</tfoot>' +
            '</table>' +
        '</div>';
    }

    function setStatus(teks) {
        var el = HB.$('hbLapStatus');
        if (el) el.textContent = teks || '';
    }

    function isiPilihan() {
        var selEl = HB.$('hbLapPilih');
        if (!selEl) return;
        selEl.innerHTML = daftar.map(function (e, i) {
            return '<option value="' + i + '">' + HB.esc(e.nama) + ' — ' + HB.esc(e.nik) + '</option>';
        }).join('');
        selEl.value = String(aktif);

        var banyak = daftar.length > 1;
        if (HB.$('hbLapPdfAll')) HB.$('hbLapPdfAll').hidden = !banyak;
        if (HB.$('hbLapXlsxAll')) HB.$('hbLapXlsxAll').hidden = !banyak;
        if (HB.$('hbLapBar')) HB.$('hbLapBar').hidden = false;
    }

    function tampil() {
        var m = model(daftar[aktif]);
        if (HB.$('hbLapT')) HB.$('hbLapT').textContent = 'Laporan Absensi — ' + m.nama;
        if (HB.$('hbLapIsi')) HB.$('hbLapIsi').innerHTML = htmlLaporan(m);
        setStatus('');
    }

    function buka(list, idx) {
        daftar = (list || []).filter(Boolean);
        if (!daftar.length) return;

        aktif = Math.min(Math.max(idx || 0, 0), daftar.length - 1);
        isiPilihan();
        tampil();
        HB.$('hbLaporan')?.classList.add('on');
    }

    function tutup() {
        HB.$('hbLaporan')?.classList.remove('on');
        setStatus('');
    }

    HB.laporan = { buka: buka };

    // Penutup modal laporan dipasang sekali di tingkat dokumen agar tetap
    // bekerja setelah Livewire mengganti isi halaman (navigasi SPA).
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') document.getElementById('hbLaporan')?.classList.remove('on');
    });

    var rootTerikat = new WeakSet();

    function pasangEvent() {
        var root = document.getElementById('hitung-berangkat');
        if (!root || rootTerikat.has(root)) return;
        rootTerikat.add(root);

        document.querySelectorAll('#hbLaporan [data-x]').forEach(function (b) {
            b.addEventListener('click', tutup);
        });

        HB.$('hbLaporan')?.addEventListener('click', function (ev) {
            if (ev.target === this) tutup();
        });

        HB.$('hbLapPilih')?.addEventListener('change', function () {
            aktif = +this.value || 0;
            tampil();
        });

        ['hbLapPdf', 'hbLapXlsx', 'hbLapPdfAll', 'hbLapXlsxAll'].forEach(function (id) {
            HB.$(id)?.addEventListener('click', function () {
                setStatus('Fitur unduh belum tersedia pada tahap UI ini.');
                HB.toast?.('Unduh laporan belum tersedia.');
            });
        });
    }

    function siapkan() {
        pasangEvent();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', siapkan);
    } else {
        siapkan();
    }

    document.addEventListener('livewire:navigated', siapkan);
})(window.HB || (window.HB = {}));
