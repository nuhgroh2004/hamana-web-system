/* Absensi: fungsi bersama untuk renderer dan pengolah data. */
(function (HB) {
    HB.render = HB.render || {};
const $ = (id) => document.getElementById(id);

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

const hariIniWIB = () => new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });

function isoTanggal(t) {
    t = String(t ?? '');
    let m = /^(\d{4})-(\d{2})-(\d{2})/.exec(t);
    if (m) return `${m[1]}-${m[2]}-${m[3]}`;
    m = /^(\d{1,2})[-/](\d{1,2})[-/](\d{4})/.exec(t);
    if (m) return `${m[3]}-${m[2].padStart(2, '0')}-${m[1].padStart(2, '0')}`;
    return null;
}

function masaDepan(a) {
    const iso = isoTanggal(typeof a === 'string' ? a : a && a.tanggal);
    return !!iso && iso > hariIniWIB();
}

function masihBerjalan(a) {
    const iso = isoTanggal(a.tanggal);
    if (!iso) return false;
    if (iso === hariIniWIB()) return true;
    const jam = /^(\d{1,2}):(\d{2})/.exec(String(a.jam_masuk ?? ''));
    if (!jam) return false;
    const mulai = new Date(`${iso}T${jam[1].padStart(2, '0')}:${jam[2]}:00+07:00`);
    return !isNaN(mulai) && Date.now() - mulai.getTime() < 24 * 3600 * 1000;
}

/* ---------- status ---------- */
function statusAbsensi(a) {
    const libur = !!a.libur_nama || a.status_absensi === 'Hari Libur';

    if (a.jam_masuk || a.jam_keluar) {
        const jalan = !(a.jam_masuk && a.jam_keluar) && masihBerjalan(a);
        return { teks: 'Hadir', jenis: 'b-ok', kunci: jalan ? 'berjalan' : 'hadir', libur };
    }

    const s = a.status_absensi;
    if (libur) return { teks: 'Hari Libur', jenis: 'b-info', kunci: 'libur', libur: true };

    if (masaDepan(a)) {
        if (s && /^(Cuti|Sakit|Izin|Dinas)\b/.test(s)) return { teks: s, jenis: 'b-warn', kunci: 'cuti' };
        return null;
    }

    if (s === 'Tidak Ada Tap') return { teks: 'Tidak Absen', jenis: 'b-bad', kunci: 'tidak' };
    if (s) {
        if (/^(Cuti|Sakit|Izin|Dinas)\b/.test(s)) return { teks: s, jenis: 'b-warn', kunci: 'cuti' };
        return { teks: s, jenis: 'b-bad', kunci: 'tidak' };
    }
    return null;
}

const jenisMasuk = (s) => (s === 'Tepat Waktu' ? 'b-ok' : 'b-warn');
const jenisKeluar = (s) => (String(s).trim() === 'Tepat Waktu' ? 'b-ok' : 'b-warn');

function badge(teks, jenis) {
    if (teks == null) return '<span class="b-none">—</span>';
    return `<span class="badge ${jenis}">${esc(teks)}</span>`;
}

function badgeKet(teks) {
    if (teks == null || teks === '') return '<span class="b-none">-</span>';
    const jenis = /^(Cuti|Sakit|Izin|Dinas)\b/.test(String(teks)) ? 'b-warn' : 'b-info';
    return `<span class="badge ${jenis}">${esc(teks)}</span>`;
}

function hitung(e) {
    const att = e.attendance || [];
    let berangkat = 0, terlambat = 0, tidak = 0, berjalan = 0, libur = 0;

    for (let i = 0; i < att.length; i++) {
        const a = att[i];
        if (masaDepan(a)) continue;

        const s = statusAbsensi(a);
        if (s && s.libur) { libur++; continue; }

        if (a.jam_masuk || a.jam_keluar) berangkat++;
        if (a.status_masuk === 'Terlambat') terlambat++;
        if (s && s.kunci === 'tidak') tidak++;
        if (s && s.kunci === 'berjalan') berjalan++;
    }

    return { berangkat: Number(e.total_berangkat) || berangkat, terlambat, tidak, berjalan, libur };
}

    HB.$ = $;
    HB.esc = esc;
    HB.hariIniWIB = hariIniWIB;
    HB.isoTanggal = isoTanggal;
    HB.masaDepan = masaDepan;
    HB.statusAbsensi = statusAbsensi;
    HB.jenisMasuk = jenisMasuk;
    HB.jenisKeluar = jenisKeluar;
    HB.badge = badge;
    HB.badgeKet = badgeKet;
    HB.hitung = hitung;
})(window.HB || (window.HB = {}));
