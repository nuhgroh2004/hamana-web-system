/* Tab Grafik — tren harian, perbandingan bulanan per departemen, dan
   rekap per karyawan. Data tahunan dimuat dari /api/absensi/tahun. */

(function (HB) {
    HB.render = HB.render || {};

    var SVGNS = 'http://www.w3.org/2000/svg';
    var WARNA = ['#0969da', '#1a7f37', '#8250df', '#9a6700', '#0e7490', '#bc4c00', '#cf222e', '#59636e', '#6e7781'];
    var NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    var rootMetrik = new WeakSet();

    var el = function (tag, attrs, teks) {
        var n = document.createElementNS(SVGNS, tag);
        attrs = attrs || {};
        for (var k in attrs) n.setAttribute(k, attrs[k]);
        if (teks != null) n.textContent = teks;
        return n;
    };

    var potong = function (s, n) {
        s = String(s);
        return s.length > n ? s.slice(0, n - 1) + '…' : s;
    };

    function kosong(host) {
        host.innerHTML = '<p class="b-none">Belum ada data untuk ditampilkan.</p>';
    }

    function grafikHarian(data) {
        var $ = HB.$;
        var host = $('g-harian');
        if (!host) return;
        host.innerHTML = '';

        var per = {};
        data.forEach(function (e) {
            (e.attendance || []).forEach(function (a) {
                if (HB.masaDepan(a)) return;
                var iso = HB.isoTanggal(a.tanggal);
                if (!iso) return;
                var d = (per[iso] = per[iso] || { berangkat: 0, terlambat: 0, tidak: 0 });
                var s = HB.statusAbsensi(a);
                if (s && s.libur) return;
                if (a.jam_masuk || a.jam_keluar) d.berangkat++;
                if (s && s.kunci === 'tidak') d.tidak++;
                if (a.status_masuk === 'Terlambat') d.terlambat++;
            });
        });

        var hari = Object.keys(per).sort();
        if (!hari.length) return kosong(host);

        var W = 820, H = 300, L = 40, R = 16, T = 12, B = 34;
        var maks = Math.max.apply(null, [1].concat(hari.map(function (h) { return Math.max(per[h].berangkat, per[h].terlambat, per[h].tidak); })));
        var langkah = maks <= 5 ? 1 : Math.ceil(maks / 5);
        var atas = Math.ceil(maks / langkah) * langkah;
        var x = function (i) { return L + (hari.length === 1 ? (W - L - R) / 2 : (i * (W - L - R)) / (hari.length - 1)); };
        var y = function (v) { return T + (H - T - B) * (1 - v / atas); };
        var svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': 'Grafik garis kehadiran harian' });

        for (var v = 0; v <= atas; v += langkah) {
            svg.append(el('line', { class: 'grid', x1: L, x2: W - R, y1: y(v), y2: y(v) }));
            svg.append(el('text', { x: L - 8, y: y(v) + 4, 'text-anchor': 'end' }, v));
        }

        var lompat = Math.ceil(hari.length / 16);
        hari.forEach(function (h, i) {
            if (i % lompat === 0) svg.append(el('text', { x: x(i), y: H - 12, 'text-anchor': 'middle' }, String(Number(h.slice(8)))));
        });

        [['berangkat', 'info'], ['terlambat', 'warn'], ['tidak', 'bad']].forEach(function (pair) {
            var k = pair[0], c = pair[1];
            svg.append(el('polyline', {
                class: 's-' + c,
                fill: 'none',
                'stroke-width': 2.5,
                'stroke-linejoin': 'round',
                points: hari.map(function (h, i) { return x(i) + ',' + y(per[h][k]); }).join(' '),
            }));
            hari.forEach(function (h, i) {
                var p = el('rect', { class: 'f-' + c, x: x(i) - 3, y: y(per[h][k]) - 3, width: 6, height: 6 });
                p.append(el('title', {}, h + ': ' + per[h][k]));
                svg.append(p);
            });
        });

        host.append(svg);
    }

    function grafikBulanan() {
        var $ = HB.$;
        var host = $('g-bulanan');
        if (!host) return;
        host.innerHTML = '';

        var tahun = String(HB.tahunPerlu || HB.hariIniWIB().slice(0, 4));
        var dataTahun = HB.tahun(tahun);
        var metrikEl = $('metrik');
        var divEl = $('departemen');
        var metrik = metrikEl ? metrikEl.value : 'berangkat';
        var dv = divEl ? divEl.value : '';
        var semuaData = HB.dataSemua();

        var daftar = {};
        semuaData.forEach(function (e) { daftar[e._div] = true; });
        (dataTahun.bulan || []).forEach(function (m) {
            Object.keys(m || {}).forEach(function (d) { daftar[d] = true; });
        });
        var semuaDiv = Object.keys(daftar).sort();
        var seri = dv ? [dv] : semuaDiv;
        var warna = function (d) { return WARNA[Math.max(0, semuaDiv.indexOf(d)) % WARNA.length]; };

        var jdl = $('jdl-bulanan');
        if (jdl) jdl.textContent = 'Perbandingan bulanan ' + tahun + ' · ' + (dv || 'per departemen');

        var leg = $('leg-bulanan');
        if (leg) {
            leg.innerHTML = seri
                .map(function (d) { return '<span><i style="background:' + warna(d) + '"></i>' + HB.esc(d) + '</span>'; })
                .join('');
        }

        var per = dataTahun.bulan || [];
        var persen = metrik !== 'terlambat';
        var nilai = function (m, d) {
            var x = (m || {})[d];
            if (!x) return 0;
            if (!persen) return Number(x.terlambat) || 0;
            var total = Number(x.hari) || 0;
            if (!total) return 0;
            return Math.min(100, ((Number(x[metrik]) || 0) / total) * 100);
        };
        var fmt = function (v) { return persen ? v.toFixed(1) + '%' : String(v); };
        var catatan = !persen
            ? 'Jumlah hari terlambat masuk (total semua karyawan departemen)'
            : metrik === 'berangkat'
              ? 'Persentase hari berangkat dari hari non-libur yang sudah lewat'
              : 'Persentase hari absensi tidak lengkap dari hari non-libur yang sudah lewat';

        if (leg) leg.innerHTML += '<span>' + catatan + '</span>';

        var maks = persen ? 100 : Math.max.apply(null, [1].concat(per.map(function (m) {
            return Math.max.apply(null, seri.map(function (d) { return nilai(m, d); }));
        })));
        var langkah = persen ? 20 : maks <= 5 ? 1 : Math.ceil(maks / 5);
        var atas = persen ? 100 : Math.ceil(maks / langkah) * langkah;

        var W = 1100, H = 340, L = 52, R = 10, T = 14, B = 32;
        var gw = (W - L - R) / 12;
        var bw = Math.min(16, (gw - 12) / Math.max(1, seri.length));
        var y = function (v) { return T + (H - T - B) * (1 - v / atas); };
        var svg = el('svg', { class: 'wide', viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': 'Grafik batang perbandingan bulanan per departemen' });

        for (var v = 0; v <= atas; v += langkah) {
            svg.append(el('line', { class: 'grid', x1: L, x2: W - R, y1: y(v), y2: y(v) }));
            svg.append(el('text', { x: L - 8, y: y(v) + 4, 'text-anchor': 'end' }, persen ? v + '%' : v));
        }

        per.forEach(function (m, i) {
            var x0 = L + i * gw + (gw - bw * seri.length) / 2;
            svg.append(el('text', { x: L + i * gw + gw / 2, y: H - 10, 'text-anchor': 'middle' }, NAMA_BULAN[i]));
            seri.forEach(function (d, j) {
                var val = nilai(m, d);
                var r = el('rect', {
                    x: x0 + j * bw,
                    y: y(val),
                    width: Math.max(bw - 1, 1),
                    height: y(0) - y(val),
                    style: 'fill:' + warna(d),
                });
                r.append(el('title', {}, NAMA_BULAN[i] + ' · ' + d + ': ' + (m && m[d] ? fmt(val) : 'tidak ada data')));
                svg.append(r);
                if (seri.length === 1 && val) {
                    svg.append(el('text', { x: x0 + j * bw + bw / 2, y: y(val) - 4, 'text-anchor': 'middle', class: 'val' }, fmt(val)));
                }
            });
        });

        host.append(svg);
    }

    function grafikKaryawan(data) {
        var $ = HB.$;
        var host = $('g-karyawan');
        if (!host) return;
        host.innerHTML = '';
        if (!data.length) return kosong(host);

        var baris = data
            .map(function (e) { return { e: e, h: HB.hitung(e) }; })
            .sort(function (a, b) { return b.h.berangkat - a.h.berangkat; });

        var W = 820, L = 200, R = 140, rh = 22, T = 4;
        var maks = Math.max.apply(null, [1].concat(baris.map(function (b) { return b.h.berangkat; })));
        var H = T + baris.length * rh + 4;
        var svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': 'Grafik batang per karyawan' });

        baris.forEach(function (b, i) {
            var y = T + i * rh;
            var ruang = W - L - R;
            var wb = (ruang * b.h.berangkat) / maks;
            svg.append(el('text', { x: L - 10, y: y + 14, 'text-anchor': 'end', class: 'val' }, potong(b.e.nama, 26)));
            svg.append(el('rect', { class: 'f-info', x: L, y: y + 3, width: wb, height: 14 }));
            svg.append(el('text', { x: L + wb + 6, y: y + 14 }, b.h.berangkat + ' · ' + b.h.terlambat + ' tlt'));
        });

        host.append(svg);
    }

    HB.render.grafik = function (data) {
        var $ = HB.$;
        var divEl = $('departemen');
        var dv = divEl ? divEl.value : '';
        var jdlHarian = $('jdl-harian');
        var jdlKaryawan = $('jdl-karyawan');
        if (jdlHarian) jdlHarian.textContent = 'Tren harian · ' + (dv || 'semua karyawan');
        if (jdlKaryawan) jdlKaryawan.textContent = 'Per karyawan · ' + (dv || 'semua departemen');
        grafikHarian(data);
        grafikBulanan();
        grafikKaryawan(data);
    };

    function pasangMetrik() {
        var root = document.getElementById('hitung-berangkat');
        if (!root || rootMetrik.has(root)) return;
        rootMetrik.add(root);

        var metrik = document.getElementById('metrik');
        if (metrik) metrik.addEventListener('change', grafikBulanan);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasangMetrik);
    } else {
        pasangMetrik();
    }

    document.addEventListener('livewire:navigated', pasangMetrik);
})(window.HB || (window.HB = {}));
