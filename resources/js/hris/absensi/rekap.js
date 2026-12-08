/* Tab Rekap — ringkasan per departemen, rinci per karyawan, dan detail
   harian (mode Bulanan), serta agregat per departemen per bulan (mode
   Tahunan). Data berasal dari API rekap absensi; unduhan belum aktif. */

(function (HB) {
    HB.render = HB.render || {};

    var dataTerkini = [];
    var PILIH = {};

    function kunciKaryawan(nik, nama) {
        return String(nik) + '|' + String(nama);
    }

    function bolehPilih(t) {
        return !!t && t.nama === 'Rekap Karyawan';
    }

    function karyawanTerpilih() {
        var semua = (HB.dataSemua && HB.dataSemua()) || dataTerkini;
        return semua.filter(function (e) {
            return PILIH[kunciKaryawan(e.nik, e.nama)];
        });
    }

    function perbaruiTombolLaporan() {
        var btn = HB.$('laporan-terpilih');
        if (!btn) return;
        var n = karyawanTerpilih().length;
        btn.disabled = n === 0;
        btn.textContent = n ? 'Laporan karyawan (' + n + ')' : 'Laporan karyawan';
    }

    function liburHtml(daftar) {
        if (!daftar || !daftar.length) return '';
        return '<div class="note-libur"><b>Hari libur:</b> ' +
            daftar.map(function (x) {
                return HB.esc(HB.rekapModel.tglPendek(x.tanggal)) + ' — ' + HB.esc(x.nama || 'Hari Libur');
            }).join('; ') + '</div>';
    }

    function pesanRekap(teks, jenis) {
        var el = HB.$('pesan-rekap');
        if (el) el.innerHTML = teks ? '<div class="msg ' + jenis + '">' + HB.esc(teks) + '</div>' : '';
    }

    /* ---------- render ---------- */
    function tabelHtml(t) {
        var pilih = bolehPilih(t);
        var num = function (i) { return t.kolom[i].k === 'text' ? '' : 'num'; };
        var th = (pilih ? '<th class="pilih"><input type="checkbox" id="pilih-semua" title="Pilih semua karyawan"></th>' : '') +
            t.kolom.map(function (c, i) { return '<th class="' + num(i) + '">' + HB.esc(c.t) + '</th>'; }).join('');

        var tr = function (r, cls, kunci) {
            var sel = pilih
                ? '<td class="pilih"><input type="checkbox" class="pilih-baris" value="' + HB.esc(kunci) + '"' +
                  (PILIH[kunci] ? ' checked' : '') + ' aria-label="' + HB.esc(r[1]) + '"></td>'
                : '';
            return '<tr' + (cls ? ' class="' + cls + '"' : '') +
                (kunci ? ' data-kunci="' + HB.esc(kunci) + '" title="Klik dua kali untuk melihat laporan absensi"' : '') +
                '>' + sel +
                r.map(function (v, i) { return '<td class="' + num(i) + '">' + HB.esc(HB.rekapModel.format(v, t.kolom[i].k)) + '</td>'; }).join('') +
                '</tr>';
        };

        var isi = t.baris.map(function (r) {
            return tr(r, '', pilih ? kunciKaryawan(r[0], r[1]) : null);
        }).join('') || '<tr><td colspan="99" class="b-none">Tidak ada data.</td></tr>';

        return '<div class="table-wrap"><table class="rekap"><thead><tr>' + th + '</tr></thead><tbody>' +
            isi + (t.total ? tr(t.total, 'total') : '') + '</tbody></table></div>';
    }

    function renderIsi(m) {
        if (!m) return;
        var host = HB.$('rekap-isi');
        if (!host) return;

        host.innerHTML =
            '<h2>' + HB.esc(m.judul) + '</h2><p class="sub">' + HB.esc(m.sub) + '</p>' +
            '<h3>' + HB.esc(m.ringkasan.judul) + '</h3>' + tabelHtml(m.ringkasan) +
            (m.rinci ? '<h3>' + HB.esc(m.rinci.judul) + '</h3>' + tabelHtml(m.rinci) : '') +
            (m.harian ? '<h3>' + HB.esc(m.harian.judul) + '</h3>' + tabelHtml(m.harian) : '') +
            (m.libur ? liburHtml(m.libur) : '') +
            '<p class="note">' + HB.esc(m.catatan) + '</p>';

        var semua = HB.$('pilih-semua');
        if (semua) {
            var baris = host.querySelectorAll('input.pilih-baris');
            var nyala = 0;
            baris.forEach(function (b) { if (b.checked) nyala++; });
            semua.checked = baris.length > 0 && nyala === baris.length;
        }
        perbaruiTombolLaporan();
    }

    HB.render.rekap = function (data) {
        dataTerkini = data || [];
        renderIsi(HB.rekapModel.buat(dataTerkini));
    };

    /* ---------- interaksi ---------- */
    var rootTerikat = new WeakSet();

    function pasangEvent() {
        var root = document.getElementById('hitung-berangkat');
        if (!root || rootTerikat.has(root)) return;
        rootTerikat.add(root);

        var mode = HB.$('mode-rekap');
        if (mode) {
            mode.addEventListener('change', function () {
                pesanRekap('', '');
                renderIsi(HB.rekapModel.buat(dataTerkini));
            });
        }

        HB.$('unduh-xlsx')?.addEventListener('click', function () {
            pesanRekap('Fitur unduh Excel belum tersedia pada tahap UI ini.', 'info');
            HB.toast?.('Unduh Excel belum tersedia.');
        });

        HB.$('unduh-pdf')?.addEventListener('click', function () {
            pesanRekap('Fitur unduh PDF belum tersedia pada tahap UI ini.', 'info');
            HB.toast?.('Unduh PDF belum tersedia.');
        });

        var isiRekapEl = HB.$('rekap-isi');
        if (!isiRekapEl) return;

        isiRekapEl.addEventListener('change', function (ev) {
            var el = ev.target;
            if (!el || el.tagName !== 'INPUT') return;

            if (el.id === 'pilih-semua') {
                isiRekapEl.querySelectorAll('input.pilih-baris').forEach(function (b) {
                    b.checked = el.checked;
                    if (el.checked) PILIH[b.value] = true;
                    else delete PILIH[b.value];
                });
            } else if (el.classList.contains('pilih-baris')) {
                if (el.checked) PILIH[el.value] = true;
                else delete PILIH[el.value];
            } else {
                return;
            }

            var semua = HB.$('pilih-semua');
            if (semua && el.id !== 'pilih-semua') {
                var baris = isiRekapEl.querySelectorAll('input.pilih-baris');
                var nyala = 0;
                baris.forEach(function (b) { if (b.checked) nyala++; });
                semua.checked = baris.length > 0 && nyala === baris.length;
            }

            perbaruiTombolLaporan();
        });

        isiRekapEl.addEventListener('dblclick', function (ev) {
            if (ev.target.closest('td.pilih')) return;
            var tr = ev.target.closest('tr[data-kunci]');
            if (!tr || !HB.laporan || !HB.laporan.buka) return;

            var kunci = tr.dataset.kunci;
            var semua = (HB.dataSemua && HB.dataSemua()) || dataTerkini;
            var karyawan = semua.filter(function (e) {
                return kunciKaryawan(e.nik, e.nama) === kunci;
            });

            if (karyawan.length) HB.laporan.buka(karyawan, 0);
        });

        HB.$('laporan-terpilih')?.addEventListener('click', function () {
            if (!HB.laporan || !HB.laporan.buka) {
                pesanRekap('Modul laporan belum termuat. Muat ulang halaman lalu coba lagi.', 'error');
                return;
            }

            var daftar = karyawanTerpilih();
            if (daftar.length) HB.laporan.buka(daftar, 0);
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
