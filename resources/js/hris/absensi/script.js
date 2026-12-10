/* Halaman Absensi — Hitung Berangkat.
   Data rekap berasal dari API rekap absensi publik yang disinkronkan ke
   database lewat /api/absensi/rekap dan /api/absensi/tahun. */

const initializedRoots = new WeakSet();
const HB = (window.HB = window.HB || {});
HB.render = HB.render || {};

const $ = HB.$;
const esc = HB.esc;
const hariIniWIB = HB.hariIniWIB;
const isoTanggal = HB.isoTanggal;
const masaDepan = HB.masaDepan;
const statusAbsensi = HB.statusAbsensi;
const jenisMasuk = HB.jenisMasuk;
const jenisKeluar = HB.jenisKeluar;
const badge = HB.badge;
const badgeKet = HB.badgeKet;
const hitung = HB.hitung;

/* ---------- state ---------- */
function initHitungBerangkat() {
    const root = $('hitung-berangkat');
    if (!root || initializedRoots.has(root)) return;

    initializedRoots.add(root);

    let initial = {};
    try {
        initial = JSON.parse(root.querySelector('[data-hris-initial-data]')?.textContent || '{}');
    } catch (_) {}

    const TAB_AKTIF = ['hariini', 'tabel', 'grafik', 'rekap'];
    const KUNCI_TAB = 'hitung-berangkat-tab';
    const kotor = { hariini: true, tabel: true, grafik: true, rekap: true };

    let bulanData = hariIniWIB().slice(0, 7);
    let semuaData = [];
    let tabAktif = 'hariini';
    let siap = false;
    let dataTerakhir = [];
    HB.modeHariIni = 'hariini';
    const cacheTahun = {};

    HB.liburData = [];
    HB.liburMap = {};
    HB.dataSemua = () => semuaData;
    HB.periodeData = {
        month: bulanData,
        timezone: 'Asia/Jakarta',
    };
    HB.namaLibur = (iso) => HB.liburMap[String(iso || '').slice(0, 10)] || '';
    HB.tahunPerlu = hariIniWIB().slice(0, 4);
    HB.tahun = function (tahun) {
        tahun = String(tahun);

        if (!cacheTahun[tahun]) {
            cacheTahun[tahun] = { tahun: tahun, bulan: [], karyawan: {}, libur: [] };
            fetch('/api/absensi/tahun?tahun=' + encodeURIComponent(tahun), {
                headers: { Accept: 'application/json' },
            })
                .then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then(function (payload) {
                    cacheTahun[tahun] = payload.data || cacheTahun[tahun];
                    HB.gambar?.();
                })
                .catch(function () {
                    delete cacheTahun[tahun];
                    toast('Rekap tahunan gagal dimuat.');
                });
        }

        return cacheTahun[tahun];
    };

    function setLibur(daftar) {
        HB.liburData = daftar || [];
        HB.liburMap = {};
        HB.liburData.forEach(function (x) {
            if (x && x.tanggal) HB.liburMap[String(x.tanggal).slice(0, 10)] = x.nama || 'Hari Libur';
        });
    }

    function toast(teks) {
        const el = $('toast');
        if (!el) return;
        el.textContent = teks;
        el.classList.add('on');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => el.classList.remove('on'), 2600);
    }
    HB.toast = toast;

    /* ---------- filter ---------- */
    function tersaring(abaikanDepartemen) {
        const q = ($('cari')?.value || '').trim().toLowerCase();
        const dv = abaikanDepartemen ? '' : $('departemen')?.value || '';
        return semuaData.filter(
            (e) =>
                (!dv || e._div === dv) &&
                (!q || String(e.nama).toLowerCase().includes(q) || String(e.nik).toLowerCase().includes(q)),
        );
    }

    function isiPilihanDepartemen() {
        const sel = $('departemen');
        if (!sel) return;
        const lama = sel.value;
        const daftar = [...new Set(semuaData.map((e) => e._div))].sort();
        sel.innerHTML =
            '<option value="">Semua departemen</option>' +
            daftar
                .map((d) => `<option value="${esc(d)}">${esc(d)} (${semuaData.filter((e) => e._div === d).length})</option>`)
                .join('');
        sel.value = daftar.includes(lama) ? lama : '';
    }

    function tampilkanPesan(teks, jenis) {
        const el = $('pesan');
        if (el) el.innerHTML = teks ? `<div class="msg ${jenis}">${esc(teks)}</div>` : '';
    }

    function gambarStats(data) {
        const h = data.map(hitung);
        const jml = (k) => h.reduce((n, x) => n + x[k], 0);
        const stats = [
            [data.length, 'Karyawan'],
            [jml('berangkat'), 'Jumlah berangkat'],
            [jml('terlambat'), 'Keterlambatan masuk'],
            [jml('tidak'), 'Absensi tidak lengkap'],
            [jml('berjalan'), 'Masih berjalan (&lt;24 jam)'],
        ];
        const host = $('stats');
        if (!host) return;
        host.innerHTML = stats.map(([n, l]) => `<div class="stat"><b>${n}</b><span>${l}</span></div>`).join('');
        host.hidden = false;
    }

    /* ---------- render ---------- */
    function renderTab(nama, data) {
        const fn = (HB.render && HB.render[nama]) || function () {};
        fn(data);
        kotor[nama] = false;
    }

    function tandaiSemuaKotor() {
        TAB_AKTIF.forEach((t) => (kotor[t] = true));
    }

    function gambar() {
        const data = tersaring(false);
        dataTerakhir = data;
        gambarStats(data);
        tandaiSemuaKotor();
        renderTab(tabAktif, data);
    }
    HB.gambar = gambar;

    function pilihTab(nama) {
        if (!TAB_AKTIF.includes(nama)) nama = 'hariini';
        tabAktif = nama;
        TAB_AKTIF.forEach((t) => {
            const tab = $('tab-' + t);
            const panel = $('panel-' + t);
            if (tab) tab.setAttribute('aria-selected', String(t === nama));
            if (panel) panel.hidden = t !== nama;
        });
        try { localStorage.setItem(KUNCI_TAB, nama); } catch (_) {}

        if (siap && kotor[nama]) renderTab(nama, dataTerakhir);
    }

    function ambilRekap(bulan) {
        return fetch('/api/absensi/rekap?bulan=' + encodeURIComponent(bulan), {
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        }).then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        });
    }

    function bulanAntara(dari, sampai) {
        const akhir = sampai.slice(0, 7);
        const hasil = [];
        let tahun = Number(dari.slice(0, 4));
        let bulan = Number(dari.slice(5, 7));
        let ym = dari.slice(0, 7);

        while (ym <= akhir) {
            hasil.push(ym);
            bulan++;
            if (bulan > 12) {
                bulan = 1;
                tahun++;
            }
            ym = tahun + '-' + String(bulan).padStart(2, '0');
        }

        return hasil;
    }

    function muat(mode) {
        const bulanInput = ($('bulan')?.value || bulanData || hariIniWIB().slice(0, 7)).slice(0, 7);
        const dari = $('dari')?.value || '';
        const sampai = $('sampai')?.value || '';

        if ((dari && !sampai) || (!dari && sampai)) {
            tampilkanPesan("Isi tanggal 'Dari' dan 'Sampai', atau kosongkan keduanya.", 'error');
            return;
        }
        if (dari && sampai && dari > sampai) {
            tampilkanPesan("Tanggal 'dari' harus sebelum tanggal 'sampai'.", 'error');
            return;
        }

        bulanData = bulanInput;

        tampilkanPesan('Memuat rekap absensi…', 'info');
        return Promise.all((dari && sampai ? bulanAntara(dari, sampai) : [bulanData]).map(ambilRekap))
            .then(function (hasil) {
                let data;

                if (dari && sampai) {
                    const peta = {};

                    hasil.forEach(function (p) {
                        (p.data || []).forEach(function (e) {
                            const satu = peta[e.nik] || (peta[e.nik] = Object.assign({}, e, { attendance: [] }));
                            satu.attendance = satu.attendance.concat(e.attendance || []);
                        });
                    });

                    data = Object.keys(peta).map(function (nik) {
                        const e = peta[nik];
                        const attendance = e.attendance.filter(function (a) {
                            const iso = isoTanggal(a.tanggal);
                            return iso && iso >= dari && iso <= sampai;
                        });

                        return Object.assign(e, {
                            attendance,
                            total_berangkat: attendance.filter(function (a) {
                                return (a.jam_masuk || a.jam_keluar) && !masaDepan(a);
                            }).length,
                        });
                    });
                } else {
                    data = hasil[0].data || [];
                }

                HB.periodeData = dari && sampai
                    ? { dari, sampai, timezone: hasil[0].timezone || 'Asia/Jakarta' }
                    : { month: hasil[0].periode || bulanData, timezone: hasil[0].timezone || 'Asia/Jakarta' };

                const libur = [];
                hasil.forEach(function (p) {
                    (p.libur || []).forEach(function (x) {
                        if (!libur.some((y) => y.tanggal === x.tanggal)) libur.push(x);
                    });
                });

                setLibur(libur);
                HB.modeHariIni = mode === 'hariini' ? 'hariini' : 'filter';
                semuaData = data;
                HB.tahunPerlu = String(HB.periodeData.sampai || HB.periodeData.month).slice(0, 4);
                isiPilihanDepartemen();
                siap = true;

                tampilkanPesan('', '');
                gambar();
                const konten = $('konten');
                if (konten) konten.hidden = false;
            })
            .catch(function () {
                tampilkanPesan('Rekap absensi tidak dapat dimuat dari API. Coba lagi beberapa saat.', 'error');
            });
    }
    HB.muat = muat;

    /* ---------- event filter ---------- */
    $('muat')?.addEventListener('click', () => muat('filter'));

    $('bulan')?.addEventListener('change', () => muat('filter'));

    let timerCari = null;
    $('cari')?.addEventListener('input', function () {
        clearTimeout(timerCari);
        timerCari = setTimeout(gambar, 200);
    });

    $('departemen')?.addEventListener('change', gambar);

    TAB_AKTIF.forEach(function (t) {
        $('tab-' + t)?.addEventListener('click', () => pilihTab(t));
    });

    /* ---------- mulai ---------- */
    let tersimpan = 'hariini';
    try { tersimpan = localStorage.getItem(KUNCI_TAB) || 'hariini'; } catch (_) {}
    pilihTab(tersimpan);

    // Jadwalkan render pertama setelah seluruh modul (grafik/rekap/laporan)
    // selesai dievaluasi, supaya tab tersimpan di localStorage langsung terisi.
    // Muatan pertama tetap memakai mode "hari ini".
    setTimeout(() => {
        const payload = initial.attendance;

        if (!payload) {
            tampilkanPesan('Rekap absensi tidak dapat dimuat dari API. Coba lagi beberapa saat.', 'error');
            return;
        }

        bulanData = payload.periode || bulanData;
        if ($('bulan')) $('bulan').value = bulanData;
        HB.periodeData = { month: bulanData, timezone: payload.timezone || 'Asia/Jakarta' };
        setLibur(payload.libur || []);
        semuaData = payload.data || [];
        HB.modeHariIni = 'hariini';
        HB.tahunPerlu = bulanData.slice(0, 4);
        isiPilihanDepartemen();
        siap = true;
        tampilkanPesan('', '');
        gambar();
        const konten = $('konten');
        if (konten) konten.hidden = false;
    }, 0);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHitungBerangkat, { once: true });
} else {
    initHitungBerangkat();
}

document.addEventListener('livewire:navigated', initHitungBerangkat);
