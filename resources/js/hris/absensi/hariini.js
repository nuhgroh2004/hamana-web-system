/* Absensi: renderer tab. */
(function (HB) {
    HB.render = HB.render || {};
    /* ---------- tab hari ini ----------
       Default: hanya tanggal berjalan. Setelah filter Bulan atau Dari–Sampai
       dimuat, seluruh periode tampil dan baris dikelompokkan per karyawan. */
    const KEPALA_HARI_INI =
        '<th>NIK</th><th>Nama</th><th>Departemen</th><th>Jam masuk</th><th>Status masuk</th>' +
        '<th>Jam keluar</th><th>Status keluar</th><th>Status absensi</th><th>Keterangan</th>';
    const KEPALA_GRUP =
        '<th>Tanggal</th><th>Jam masuk</th><th>Status masuk</th><th>Jam keluar</th>' +
        '<th>Status keluar</th><th>Status absensi</th><th>Keterangan</th>';
    const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    const tglTampil = (iso) => {
        const p = String(iso || '').split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : String(iso || '');
    };
    const namaHari = (iso) => {
        const d = new Date(String(iso) + 'T00:00:00');
        return isNaN(d) ? '' : NAMA_HARI[d.getDay()];
    };
    const labelPeriodeHarian = () => {
        const p = HB.periodeData || {};
        if (p.dari && p.sampai) return tglTampil(p.dari) + ' – ' + tglTampil(p.sampai);
        if (p.month) {
            const [tahun, bulan] = String(p.month).split('-');
            const nama = NAMA_BULAN[Number(bulan) - 1];
            return nama ? nama + ' ' + tahun : p.month;
        }
        return '';
    };
    const selAbsen = (a) => {
        const s = HB.statusAbsensi(a);
        return `<td>${HB.esc(a.jam_masuk ?? '—')}</td>` +
            `<td>${HB.badge(a.status_masuk, HB.jenisMasuk(a.status_masuk))}</td>` +
            `<td>${HB.esc(a.jam_keluar ?? '—')}</td>` +
            `<td>${HB.badge(a.status_keluar, HB.jenisKeluar(a.status_keluar))}</td>` +
            `<td>${s ? HB.badge(s.teks, s.jenis) : HB.badge(null)}</td>` +
            `<td>${HB.badgeKet(a.keterangan)}</td>`;
    };

    HB.render.hariini = function (data) {
        const tb = HB.$('isi-hariini');
        if (!tb) return;
        const batas = HB.hariIniWIB();
        const kustom = HB.modeHariIni === 'filter';
        const kepala = document.querySelector('#panel-hariini thead tr');
        const infoLibur = HB.$('info-libur-hariini');
        const infoHarian = HB.$('info-hariini');
        const baris = [];
        const tanggalUnik = {};

        data.forEach(function (e) {
            (e.attendance || []).forEach(function (a) {
                const iso = HB.isoTanggal(a.tanggal);
                if (!iso) return;
                /* default: hanya hari ini; setelah filter: seluruh periode,
                   tanpa tanggal yang belum tiba */
                if (kustom ? iso > batas : iso !== batas) return;
                tanggalUnik[iso] = true;
                baris.push({ e, a, iso });
            });
        });

        const berkelompok = Object.keys(tanggalUnik).length > 1;

        if (kepala) kepala.innerHTML = berkelompok ? KEPALA_GRUP : KEPALA_HARI_INI;

        if (infoHarian) {
            infoHarian.hidden = false;
            infoHarian.innerHTML = kustom
                ? 'Periode <b>' + HB.esc(labelPeriodeHarian()) + '</b> · ' +
                  Object.keys(tanggalUnik).length + ' tanggal, ' + baris.length + ' baris. ' +
                  'Muat ulang halaman untuk kembali ke hari ini.'
                : '<b>Hari ini</b> · ' + HB.esc(namaHari(batas)) + ', ' + HB.esc(tglTampil(batas)) +
                  '. Pilih <b>Bulan</b> atau isi <b>Dari–Sampai</b> lalu klik <b>Muat data</b> untuk menampilkan periode lain.';
        }

        if (infoLibur) {
            const periode = HB.periodeData || {};
            const diPeriode = (iso) => periode.dari
                ? iso >= periode.dari && iso <= periode.sampai
                : iso.slice(0, 7) === periode.month;
            const daftar = (kustom
                ? (HB.liburData || [])
                    .map((x) => ({ iso: HB.isoTanggal(x && x.tanggal), nama: (x && x.nama) || 'Hari Libur' }))
                    .filter((x) => x.iso && x.iso <= batas && diPeriode(x.iso))
                    .sort((a, b) => a.iso.localeCompare(b.iso))
                : [{ iso: batas, nama: HB.namaLibur(batas) }].filter((x) => x.nama));
            const teks = daftar.slice(0, 4).map((x) =>
                x.nama === 'Hari Libur' ? HB.esc(tglTampil(x.iso)) : HB.esc(x.nama) + ' · ' + HB.esc(tglTampil(x.iso)),
            );
            const sisa = daftar.length - teks.length;

            infoLibur.hidden = !teks.length;
            infoLibur.innerHTML = teks.length
                ? '<b>Hari Libur:</b> ' + teks.join('; ') + (sisa > 0 ? '; +' + sisa + ' lainnya' : '')
                : '';
        }

        if (!baris.length) {
            const pesan = kustom
                ? 'Tidak ada data absensi pada periode ' + labelPeriodeHarian() + '.'
                : 'Tidak ada data absensi untuk hari ini (' + tglTampil(batas) + ').';
            tb.innerHTML = `<tr><td colspan="${berkelompok ? 7 : 9}" class="b-none">${HB.esc(pesan)}</td></tr>`;
            return;
        }

        if (!berkelompok) {
            baris.sort((a, b) => String(a.e.nama).localeCompare(String(b.e.nama), 'id'));
            tb.innerHTML = baris.map((b) =>
                `<tr data-nik="${HB.esc(b.e.nik)}" data-nama="${HB.esc(b.e.nama)}" data-tanggal="${b.iso}">` +
                `<td>${HB.esc(b.e.nik)}</td>` +
                `<td>${HB.esc(b.e.nama)}</td>` +
                `<td class="div-tag">${HB.esc(b.e._div)}</td>` +
                selAbsen(b.a) +
                '</tr>',
            ).join('');
            return;
        }

        const grup = {};
        baris.forEach(function (b) {
            const kunci = b.e.nik + '|' + b.e.nama;
            (grup[kunci] || (grup[kunci] = { e: b.e, hari: [] })).hari.push(b);
        });

        const daftar = Object.keys(grup)
            .map((k) => grup[k])
            .sort((a, b) => String(a.e.nama).localeCompare(String(b.e.nama), 'id'));

        tb.innerHTML = daftar.map(function (g) {
            const hari = g.hari.sort((a, b) => String(b.iso).localeCompare(String(a.iso)));
            const hadir = hari.filter(function (b) {
                const s = HB.statusAbsensi(b.a);
                return s && s.teks === 'Hadir';
            }).length;
            return `<tr class="hb-grp"><td colspan="7"><div class="hb-grp-in">` +
                `<b>${HB.esc(g.e.nama)}</b>` +
                `<span class="hb-grp-meta">${HB.esc(g.e.nik)}${g.e._div ? ' · ' + HB.esc(g.e._div) : ''}</span>` +
                `<span class="hb-cnt">${hari.length} hari · ${hadir} hadir</span>` +
                `</div></td></tr>` +
                hari.map((b) =>
                    `<tr class="hb-day" data-nik="${HB.esc(b.e.nik)}" data-nama="${HB.esc(b.e.nama)}" data-tanggal="${b.iso}">` +
                    `<td class="hb-tgl"><b>${HB.esc(tglTampil(b.iso))}</b><span>${HB.esc(namaHari(b.iso))}</span></td>` +
                    selAbsen(b.a) +
                    '</tr>',
                ).join('');
        }).join('');
    };

})(window.HB || (window.HB = {}));
