/* Rekap absensi: perhitungan model bulanan dan tahunan. */
(function (HB) {
    var BULAN_PANJANG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    var modeRekap = function () {
        var el = HB.$('mode-rekap');
        return el ? el.value : 'bulanan';
    };
    var tahunSekarang = function () {
        if (HB.tahunPerlu) return String(HB.tahunPerlu);
        var el = HB.$('bulan');
        return String(((el && el.value) || HB.hariIniWIB()).slice(0, 4));
    };
    var labelPeriode = function () {
        var p = HB.periodeData || {};
        if (p.dari && p.sampai) return p.dari + ' – ' + p.sampai;
        return p.month || '';
    };

    function liburPeriode() {
        var p = HB.periodeData || {};
        var hariIni = HB.hariIniWIB();
        return (HB.liburData || []).filter(function (x) {
            var t = String((x && x.tanggal) || '').slice(0, 10);
            if (!t) return false;
            if (hariIni && t > hariIni) return false;
            if (p.month) return t.slice(0, 7) === p.month;
            if (p.dari && p.sampai) return t >= p.dari && t <= p.sampai;
            return true;
        });
    }

    function tglPendek(iso) {
        var p = String(iso || '').slice(0, 10).split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : String(iso || '');
    }

    function liburTeks(daftar) {
        if (!daftar || !daftar.length) return '';
        return daftar.map(function (x) {
            return tglPendek(x.tanggal) + ' ' + (x.nama || 'Hari Libur');
        }).join('; ');
    }

    /* ---------- indikator ---------- */
    var BATAS_MASUK = 8 * 60;
    var BATAS_KELUAR = 17 * 60;
    var TAP_MINIMAL = 30;

    function menitJam(v) {
        var m = /^(\d{1,2}):(\d{2})/.exec(String(v || ''));
        return m ? +m[1] * 60 + +m[2] : null;
    }

    function teksDurasi(total) {
        total = Math.max(0, Math.round(total || 0));
        var jam = String(Math.floor(total / 60));
        if (jam.length < 2) jam = '0' + jam;
        return jam + ':' + ('0' + (total % 60)).slice(-2);
    }

    function indikatorHarian(a) {
        var masuk = menitJam(a.jam_masuk);
        var keluar = menitJam(a.jam_keluar);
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

    function hitungRekap(e) {
        var r = {
            hari: 0, berangkat: 0, tidak: 0, terlambat: 0, pulangAwal: 0, menit: 0,
            menitTerlambat: 0, menitPulangAwal: 0, cuti: 0, libur: 0,
            dinas: 0, sakit: 0, cutiTahunan: 0, cutiHaid: 0, eksternal: 0, lembur: 0,
        };

        (e.attendance || []).forEach(function (a) {
            if (HB.masaDepan(a)) return;
            var s = String(a.status_absensi || '');
            if (a.libur_nama || s === 'Hari Libur') { r.libur++; return; }
            if (/^Dinas\b/.test(s)) { r.dinas++; r.cuti++; return; }
            if (/^Sakit\b/.test(s)) { r.sakit++; r.cuti++; return; }
            if (/^Cuti Haid\b/.test(s)) { r.cutiHaid++; r.cuti++; return; }
            if (/^Cuti (Tahunan|Biasa|Setengah Hari)\b/.test(s)) { r.cutiTahunan++; r.cuti++; return; }
            if (/^Izin Keluar Kantor\b/.test(s)) { r.eksternal++; r.cuti++; return; }
            if (/^(Cuti|Sakit|Izin|Dinas)\b/.test(s)) { r.cuti++; return; }

            r.hari++;
            if (a.jam_masuk || a.jam_keluar) r.berangkat++;
            else r.tidak++;

            var ind = indikatorHarian(a);
            if (ind.telat > 0) { r.terlambat++; r.menitTerlambat += ind.telat; }
            if (ind.awal > 0) { r.pulangAwal++; r.menitPulangAwal += ind.awal; }
            r.menit += ind.telat + ind.awal;
        });

        return r;
    }

    var pct = function (a, b) { return b ? (a / b) * 100 : null; };
    var fm = function (v, k) {
        if (k === 'text') return String(v ?? '');
        if (v == null) return '-';
        if (k === 'pct') return v.toFixed(1) + '%';
        if (k === 'kali') return v + ' Kali';
        if (k === 'dur') return teksDurasi(v);
        return String(v);
    };

    function teksIndikator(i) {
        var bagian = ['Total Hari Kerja: ' + i.hari + ' Hari'];
        if (i.lengkap) {
            bagian.push('Frekuensi Terlambat / Pulang Awal: ' + i.frekuensi + ' Kali');
            bagian.push('Total Akumulasi Waktu: ' + teksDurasi(i.menit));
        } else {
            bagian.push('Frekuensi Terlambat: ' + i.terlambat + ' Kali');
            bagian.push('Akumulasi waktu tersedia pada mode Bulanan');
        }
        return bagian.join('  ·  ');
    }

    var kol = function () {
        return Array.prototype.slice.call(arguments).map(function (d) { return { t: d[0], k: d[1] }; });
    };
    var urut = function (a, b) {
        return String(a[2]).localeCompare(String(b[2])) || String(a[1]).localeCompare(String(b[1]));
    };

    /* ---------- model ---------- */
    function modelBulanan(dataTerkini) {
        var $ = HB.$;
        var divEl = $('departemen');
        var cariEl = $('cari');
        var dv = divEl ? divEl.value : '';
        var q = ((cariEl && cariEl.value) || '').trim().toLowerCase();
        var dm = {};
        var rinci = [];
        var ind = {
            hari: 0, terlambat: 0, pulangAwal: 0, frekuensi: 0,
            menitTerlambat: 0, menitPulangAwal: 0, menit: 0, lengkap: true,
        };

        dataTerkini.forEach(function (e) {
            var h = hitungRekap(e);
            var x = dm[e._div] || (dm[e._div] = {
                n: 0, hari: 0, b: 0, t: 0, r: 0, p: 0, menit: 0,
                libur: 0, dinas: 0, sakit: 0, cutiTahunan: 0, cutiHaid: 0, eksternal: 0, lembur: 0,
            });

            x.n++;
            x.hari += h.hari;
            x.b += h.berangkat;
            x.t += h.tidak;
            x.r += h.terlambat;
            x.p += h.pulangAwal;
            x.menit += h.menit;
            x.libur += h.libur;
            x.dinas += h.dinas;
            x.sakit += h.sakit;
            x.cutiTahunan += h.cutiTahunan;
            x.cutiHaid += h.cutiHaid;
            x.eksternal += h.eksternal;
            x.lembur += h.lembur;

            rinci.push([
                e.nik, e.nama, e._div, h.hari, h.berangkat, h.tidak, h.terlambat,
                h.pulangAwal, h.menit, h.libur,
                h.dinas, h.sakit, h.cutiTahunan, h.cutiHaid, h.eksternal, h.lembur,
                pct(h.berangkat, h.hari),
            ]);

            ind.hari += h.hari;
            ind.terlambat += h.terlambat;
            ind.pulangAwal += h.pulangAwal;
            ind.menit += h.menit;
            ind.menitTerlambat += h.menitTerlambat;
            ind.menitPulangAwal += h.menitPulangAwal;
        });

        rinci.sort(urut);
        ind.frekuensi = ind.terlambat + ind.pulangAwal;

        var baris = Object.keys(dm).sort().map(function (d) {
            var x = dm[d];
            return [
                d, x.n, x.hari, x.b, x.t, x.r, x.p, x.menit, x.libur,
                x.dinas, x.sakit, x.cutiTahunan, x.cutiHaid, x.eksternal, x.lembur,
                pct(x.b, x.hari),
            ];
        });

        var tot = ['JUMLAH', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, null];
        baris.forEach(function (r) { for (var i = 1; i <= 14; i++) tot[i] += r[i]; });
        tot[15] = pct(tot[3], tot[2]);

        var harian = [];
        dataTerkini.forEach(function (e) {
            (e.attendance || []).forEach(function (a) {
                if (HB.masaDepan(a)) return;
                var s = HB.statusAbsensi(a);
                harian.push([
                    a.tanggal, e.nik, e.nama, e._div, a.jam_masuk ?? '-', a.status_masuk ?? '-',
                    a.jam_keluar ?? '-', a.status_keluar ?? '-', s ? s.teks : '-', a.keterangan ?? '-',
                ]);
            });
        });
        harian.sort(function (a, b) {
            return String(a[0]).localeCompare(String(b[0])) || String(a[2]).localeCompare(String(b[2]));
        });

        var lbl = labelPeriode();
        var mBln = /^(\d{4})-(\d{2})$/.exec(lbl);
        var judul = mBln
            ? 'Rekap Absensi Bulanan - ' + BULAN_PANJANG[+mBln[2] - 1] + ' ' + mBln[1]
            : 'Rekap Absensi - ' + lbl;
        var sub = 'Departemen: ' + (dv || 'Semua departemen') +
            (q ? ' · Pencarian: "' + q + '"' : '') + ' · ' + rinci.length + ' karyawan';
        var libur = liburPeriode();
        var catatan = '% Berangkat = hari berangkat ÷ hari non-libur & non-cuti yang sudah lewat ' +
            '(Cuti/Sakit/Izin/Dinas dihitung tersendiri). Termasuk hari ini; absensi berjalan (<24 jam) dihitung berangkat. ' +
            'Terlambat = masuk setelah 08:00; Pulang Awal = keluar sebelum 17:00 (tap ganda pagi & shift malam tidak dihitung). ' +
            'Akumulasi Waktu = total menit terlambat + menit pulang lebih awal selama periode. ' +
            'Perjalanan Dinas = Dinas dalam/luar kota/negeri; Cuti Tahunan = Cuti Tahunan + Cuti Setengah Hari; ' +
            'Kegiatan Eksternal = Izin Keluar Kantor; kolom Lembur masih placeholder (0) — sumber data sedang dikembangkan. ' +
            'Hari libur mengikuti status absensi dari sumber rekap (bukan hari kerja).';
        if (libur.length) catatan += ' Hari libur periode ini: ' + liburTeks(libur) + '.';

        return {
            mode: 'bulanan',
            catatan,
            libur,
            indikator: ind,
            indikatorTeks: teksIndikator(ind),
            judul,
            sub,
            ringkasan: {
                nama: 'Ringkasan Departemen', judul: 'Ringkasan per departemen', baris, total: tot,
                kolom: kol(['Departemen', 'text'], ['Karyawan', 'int'], ['Hari Kerja', 'int'], ['Berangkat', 'int'],
                    ['Tidak Absen', 'int'], ['Terlambat', 'kali'], ['Pulang Awal', 'kali'],
                    ['Akumulasi Waktu', 'dur'], ['Hari Libur', 'int'],
                    ['Perjalanan Dinas', 'int'], ['Sakit', 'int'], ['Cuti Tahunan', 'int'], ['Cuti Haid', 'int'],
                    ['Kegiatan Eksternal', 'int'], ['Lembur', 'int'], ['% Berangkat', 'pct']),
            },
            rinci: {
                nama: 'Rekap Karyawan', judul: 'Rekap per karyawan', baris: rinci, total: null,
                kolom: kol(['NIK', 'text'], ['Nama', 'text'], ['Departemen', 'text'], ['Hari Kerja', 'int'],
                    ['Berangkat', 'int'], ['Tidak Absen', 'int'], ['Terlambat', 'kali'], ['Pulang Awal', 'kali'],
                    ['Akumulasi Waktu', 'dur'], ['Hari Libur', 'int'],
                    ['Perjalanan Dinas', 'int'], ['Sakit', 'int'], ['Cuti Tahunan', 'int'], ['Cuti Haid', 'int'],
                    ['Kegiatan Eksternal', 'int'], ['Lembur', 'int'], ['% Berangkat', 'pct']),
            },
            harian: {
                nama: 'Detail Harian', judul: 'Detail harian', baris: harian, total: null,
                kolom: kol(['Tanggal', 'text'], ['NIK', 'text'], ['Nama', 'text'], ['Departemen', 'text'],
                    ['Jam Masuk', 'text'], ['Status Masuk', 'text'], ['Jam Keluar', 'text'],
                    ['Status Keluar', 'text'], ['Status Absensi', 'text'], ['Keterangan', 'text']),
            },
        };
    }

    function modelSekarang(dataTerkini) {
        return modeRekap() === 'tahunan' ? HB.rekapTahunan() : modelBulanan(dataTerkini);
    }

    HB.rekapModelUtils = { NAMA_BULAN: NAMA_BULAN, tahunSekarang: tahunSekarang, pct: pct, liburTeks: liburTeks, teksIndikator: teksIndikator, kol: kol };
    HB.rekapModel = { buat: modelSekarang, format: fm, tglPendek: tglPendek };
})(window.HB || (window.HB = {}));
