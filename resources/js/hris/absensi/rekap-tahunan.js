/* Rekap absensi: model agregat tahunan. */
(function (HB) {
    var util = HB.rekapModelUtils;
    var NAMA_BULAN = util.NAMA_BULAN;
    var tahunSekarang = util.tahunSekarang;
    var pct = util.pct;
    var liburTeks = util.liburTeks;
    var teksIndikator = util.teksIndikator;
    var kol = util.kol;
    function modelTahunan() {
        var $ = HB.$;
        var tahun = tahunSekarang();
        var dataTahun = HB.tahun(tahun);
        var divEl = $('departemen');
        var cariEl = $('cari');
        var dv = divEl ? divEl.value : '';
        var q = ((cariEl && cariEl.value) || '').trim().toLowerCase();
        var kar = dataTahun.karyawan || {};
        var dvm = {};

        dataTahun.bulan.forEach(function (m, i) {
            Object.keys(m || {}).forEach(function (d) {
                if (dv && d !== dv) return;
                var c = m[d];
                var x = dvm[d] || (dvm[d] = {
                    m: Array(12).fill(null), b: 0, h: 0, r: 0,
                    dinas: 0, sakit: 0, cutiTahunan: 0, cutiHaid: 0, eksternal: 0, lembur: 0,
                });
                x.m[i] = { b: +c.berangkat || 0, h: +c.hari || 0 };
                x.b += +c.berangkat || 0;
                x.h += +c.hari || 0;
                x.r += +c.terlambat || 0;
                x.dinas += +c.dinas || 0;
                x.sakit += +c.sakit || 0;
                x.cutiTahunan += +c.cuti_tahunan || 0;
                x.cutiHaid += +c.cuti_haid || 0;
                x.eksternal += +c.eksternal || 0;
                x.lembur += +c.lembur || 0;
            });
        });

        var katKeys = ['dinas', 'sakit', 'cutiTahunan', 'cutiHaid', 'eksternal', 'lembur'];

        var baris = Object.keys(dvm).sort().map(function (d) {
            var v = dvm[d];
            return [d, kar[d] || 0]
                .concat(v.m.map(function (c) { return c ? pct(c.b, c.h) : null; }))
                .concat([pct(v.b, v.h), v.r])
                .concat(katKeys.map(function (k) { return v[k]; }));
        });

        var tm = Array(12).fill(null), K = 0, B = 0, H = 0, R = 0;
        var katTot = { dinas: 0, sakit: 0, cutiTahunan: 0, cutiHaid: 0, eksternal: 0, lembur: 0 };

        Object.keys(dvm).forEach(function (d) {
            var v = dvm[d];
            K += kar[d] || 0;
            B += v.b;
            H += v.h;
            R += v.r;
            katKeys.forEach(function (k) { katTot[k] += v[k]; });
            v.m.forEach(function (c, i) {
                if (c) {
                    var z = tm[i] || (tm[i] = { b: 0, h: 0 });
                    z.b += c.b;
                    z.h += c.h;
                }
            });
        });

        var tot = ['JUMLAH', K]
            .concat(tm.map(function (c) { return c ? pct(c.b, c.h) : null; }))
            .concat([pct(B, H), R])
            .concat(katKeys.map(function (k) { return katTot[k]; }));

        var libur = dataTahun.libur || [];
        var catatan = '% Berangkat = hari berangkat ÷ hari non-libur & non-cuti yang sudah lewat; hari ini belum dihitung.';
        if (q) catatan += ' Pencarian nama/NIK tidak berlaku (rekap tahunan hanya agregat per departemen).';
        catatan += ' Rincian per karyawan tersedia pada mode bulanan.' +
            ' Perjalanan Dinas = Dinas dalam/luar kota/negeri; Cuti Tahunan = Cuti Tahunan + Cuti Setengah Hari;' +
            ' Kegiatan Eksternal = Izin Keluar Kantor; kolom Lembur masih placeholder (0) — sumber data sedang dikembangkan.' +
            ' Indikator pulang lebih awal & akumulasi waktu dihitung pada mode Bulanan.' +
            ' Hari libur mengikuti status absensi dari sumber rekap (bukan hari kerja).';
        if (libur.length) catatan += ' Hari libur tahun ini: ' + liburTeks(libur) + '.';

        var ind = { hari: H, terlambat: R, pulangAwal: 0, frekuensi: R, menitTerlambat: 0, menitPulangAwal: 0, menit: 0, lengkap: false };

        return {
            mode: 'tahunan',
            catatan,
            libur,
            indikator: ind,
            indikatorTeks: teksIndikator(ind),
            judul: 'Rekap Absensi Tahunan - ' + tahun,
            sub: 'Departemen: ' + (dv || 'Semua departemen') + ' · ' + baris.length + ' departemen',
            ringkasan: {
                nama: 'Ringkasan Departemen', judul: 'Persentase berangkat per departemen (per bulan)',
                baris, total: tot,
                kolom: kol(['Departemen', 'text'], ['Karyawan', 'int'])
                    .concat(NAMA_BULAN.map(function (n) { return { t: n, k: 'pct' }; }))
                    .concat([{ t: '% Tahun', k: 'pct' }, { t: 'Terlambat', k: 'int' },
                        { t: 'Perjalanan Dinas', k: 'int' }, { t: 'Sakit', k: 'int' },
                        { t: 'Cuti Tahunan', k: 'int' }, { t: 'Cuti Haid', k: 'int' },
                        { t: 'Kegiatan Eksternal', k: 'int' }, { t: 'Lembur', k: 'int' }]),
            },
            rinci: null,
            harian: null,
        };
    }

    HB.rekapTahunan = modelTahunan;
})(window.HB || (window.HB = {}));
