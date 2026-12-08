/* Absensi: input absen manual / dinas per hari lewat dobel klik baris.
   Data disimpan di tabel attendance_overrides; API rekap tidak diubah. */
(function (HB) {
    const $ = HB.$;
    const NAMA_DINAS = { dalam: 'Dinas dalam kota', luar: 'Dinas luar kota' };
    const sudah = new WeakSet();
    let modal = null;
    let current = null;
    let delegasi = false;

    const jam = (v) => {
        const m = /^(\d{2}):(\d{2})/.exec(String(v ?? ''));
        return m ? m[1] + ':' + m[2] : '';
    };

    const jenisAktif = () => document.querySelector('input[name="hbOvJenis"]:checked')?.value || 'absen';

    function aturDinas(nilai) {
        const teks = NAMA_DINAS[nilai] || 'Pilih jenis dinas';
        $('hbOvDinasJenis').value = nilai || '';
        $('hbOvDinasTeks').textContent = teks;
        document.querySelectorAll('#hbOvDinasMenu [data-nilai]').forEach(function (b) {
            const aktif = b.dataset.nilai === nilai;
            b.classList.toggle('on', aktif);
            b.setAttribute('aria-selected', String(aktif));
        });
    }

    function tutupMenu() {
        const menu = $('hbOvDinasMenu');
        if (!menu) return;
        menu.hidden = true;
        $('hbOvDinasBtn')?.setAttribute('aria-expanded', 'false');
    }

    // Tombol hapus per jam hanya muncul untuk jam yang sedang terisi.
    function segarkanHapusJam() {
        $('hbOvHapusJam').hidden = jenisAktif() === 'dinas';
        $('hbOvHapusMasuk').hidden = !$('hbOvMasuk').value;
        $('hbOvHapusKeluar').hidden = !$('hbOvKeluar').value;
    }

    function aturJenis(jenis) {
        const absen = jenis !== 'dinas';
        $('hbOvAbsen').hidden = !absen;
        $('hbOvDinas').hidden = absen;

        const hapus = $('hbOvHapus');
        hapus.textContent = absen ? 'Hapus absensi' : 'Hapus dinas';
        hapus.hidden = !(current && current.override);

        segarkanHapusJam();
    }

    function pesanError(err) {
        const data = err?.response?.data;
        const errors = data && data.errors;

        if (errors) {
            const kunci = Object.keys(errors)[0];
            if (kunci && errors[kunci] && errors[kunci][0]) return errors[kunci][0];
        }

        return (data && data.message) || 'Permintaan gagal. Coba lagi.';
    }

    function buka(nik, nama, tanggal) {
        if (!modal) return;

        const e = (HB.dataSemua() || []).find((x) => String(x.nik) === String(nik));
        const a = (e?.attendance || []).find((x) => HB.isoTanggal(x.tanggal) === tanggal) || {};
        const status = String(a.status_absensi || '');
        const dinas = /^Dinas\b/.test(status);

        current = { nik, nama, tanggal, override: !!a.override };

        $('hbOvMeta').textContent = `${nama} · ${nik} · ${tanggal}`;
        $('hbOvMasuk').value = jam(a.jam_masuk);
        $('hbOvKeluar').value = jam(a.jam_keluar);
        aturDinas(dinas ? (/Luar/i.test(status) ? 'luar' : 'dalam') : '');
        document.querySelectorAll('input[name="hbOvJenis"]').forEach((r) => {
            r.checked = r.value === (dinas ? 'dinas' : 'absen');
        });
        aturJenis(dinas ? 'dinas' : 'absen');
        tutupMenu();
        modal.classList.add('on');
        $('hbOvMasuk').focus();
    }

    function tutup() {
        modal?.classList.remove('on');
        tutupMenu();
        current = null;
    }

    // Kembalikan promise agar alert sukses baru tampil setelah tabel terisi ulang.
    function muatUlang() {
        const mode = HB.modeHariIni === 'filter' ? 'filter' : 'hariini';

        return HB.muat ? HB.muat(mode) : Promise.resolve($('muat')?.click());
    }

    function sukses(teks) {
        return muatUlang().then(function () {
            tutup();
            window.Alert.success(teks, 'Tersimpan');
        });
    }

    function simpan() {
        if (!current) return;

        const jenis = jenisAktif();
        const isi = { nik: current.nik, nama: current.nama, tanggal: current.tanggal, jenis };
        let rinci;

        if (jenis === 'dinas') {
            isi.jenis_dinas = $('hbOvDinasJenis').value;
            if (!isi.jenis_dinas) {
                window.Alert.error('Pilih dinas dalam kota atau dinas luar kota.', 'Jenis dinas belum dipilih');
                return;
            }
            rinci = NAMA_DINAS[isi.jenis_dinas] + ' untuk ' +
                current.nama + ' (' + current.nik + ') tanggal ' + current.tanggal + ' akan disimpan.';
        } else {
            isi.jam_masuk = $('hbOvMasuk').value || null;
            isi.jam_keluar = $('hbOvKeluar').value || null;
            rinci = 'Absen ' + current.nama + ' (' + current.nik + ') tanggal ' + current.tanggal +
                ' akan disimpan dengan jam masuk ' + (isi.jam_masuk || '—') +
                ' dan jam keluar ' + (isi.jam_keluar || '—') + '.';
        }

        const nama = current.nama;

        window.Alert.confirm({
            title: jenis === 'dinas' ? 'Simpan dinas?' : 'Simpan absen?',
            message: rinci,
            yes: 'Ya, simpan',
            no: 'Batal',
        }).then(function (ok) {
            if (!ok) return;

            window.axios.post('/api/absensi/override', isi)
                .then(function () {
                    return sukses((jenis === 'dinas' ? 'Dinas ' : 'Absen ') + nama + ' tanggal ' + isi.tanggal + ' tersimpan.');
                })
                .catch(function (err) {
                    window.Alert.error(pesanError(err), 'Gagal menyimpan');
                });
        });
    }

    function hapus() {
        if (!current) return;

        const dinas = jenisAktif() === 'dinas';
        const pesan = dinas
            ? 'Input dinas ' + current.nama + ' (' + current.nik + ') tanggal ' + current.tanggal +
              ' akan dihapus dan tampilan kembali ke data API.'
            : 'Absensi ' + current.nama + ' (' + current.nik + ') tanggal ' + current.tanggal +
              ' akan dihapus; status menjadi Tidak Absen.';
        const nama = current.nama;
        const tanggal = current.tanggal;

        window.Alert.confirm({
            title: dinas ? 'Hapus input dinas?' : 'Hapus absensi?',
            message: pesan,
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) return;

            /* Hapus absensi = kosongkan jam hari itu; status menyesuaikan jadi
               Tidak Absen (atau Dinas bila hari itu ada input dinas). */
            const minta = dinas
                ? window.axios.delete('/api/absensi/override', {
                    data: { nik: current.nik, tanggal: current.tanggal },
                })
                : window.axios.post('/api/absensi/override', {
                    nik: current.nik,
                    nama: current.nama,
                    tanggal: current.tanggal,
                    jenis: 'absen',
                    jam_masuk: null,
                    jam_keluar: null,
                });

            minta
                .then(function () {
                    return sukses((dinas ? 'Input dinas ' : 'Absensi ') + nama + ' tanggal ' + tanggal + ' dihapus.');
                })
                .catch(function (err) {
                    window.Alert.error(pesanError(err), 'Gagal menghapus');
                });
        });
    }

    // Hapus satu jam saja; jam lainnya tetap disimpan.
    function hapusJam(field) {
        if (!current) return;

        const masuk = field === 'masuk';
        const isi = {
            nik: current.nik,
            nama: current.nama,
            tanggal: current.tanggal,
            jenis: 'absen',
            jam_masuk: masuk ? null : ($('hbOvMasuk').value || null),
            jam_keluar: masuk ? ($('hbOvKeluar').value || null) : null,
        };
        const nama = current.nama;
        const tanggal = current.tanggal;

        window.Alert.confirm({
            title: masuk ? 'Hapus jam masuk?' : 'Hapus jam keluar?',
            message: (masuk ? 'Jam masuk ' : 'Jam keluar ') + nama + ' (' + current.nik + ') tanggal ' +
                tanggal + ' akan dihapus; ' + (masuk ? 'jam keluar' : 'jam masuk') + ' tetap disimpan.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) return;

            window.axios.post('/api/absensi/override', isi)
                .then(function () {
                    return sukses((masuk ? 'Jam masuk ' : 'Jam keluar ') + nama + ' tanggal ' + tanggal + ' dihapus.');
                })
                .catch(function (err) {
                    window.Alert.error(pesanError(err), 'Gagal menghapus');
                });
        });
    }

    function pasang() {
        const el = $('hbOverride');
        if (!el || sudah.has(el)) return;
        sudah.add(el);
        modal = el;

        document.querySelectorAll('input[name="hbOvJenis"]').forEach((r) => {
            r.addEventListener('change', function () {
                aturJenis(jenisAktif());
                tutupMenu();
            });
        });
        modal.querySelectorAll('[data-x]').forEach((b) => b.addEventListener('click', tutup));
        modal.addEventListener('click', (ev) => {
            if (ev.target === modal) tutup();
        });

        $('hbOvSimpan').addEventListener('click', simpan);
        $('hbOvHapus').addEventListener('click', hapus);
        $('hbOvHapusMasuk').addEventListener('click', () => hapusJam('masuk'));
        $('hbOvHapusKeluar').addEventListener('click', () => hapusJam('keluar'));
        $('hbOvMasuk').addEventListener('input', segarkanHapusJam);
        $('hbOvKeluar').addEventListener('input', segarkanHapusJam);

        $('hbOvDinasBtn').addEventListener('click', function (ev) {
            ev.stopPropagation();
            const menu = $('hbOvDinasMenu');
            menu.hidden = !menu.hidden;
            this.setAttribute('aria-expanded', String(!menu.hidden));
        });
        $('hbOvDinasMenu').querySelectorAll('[data-nilai]').forEach((b) => {
            b.addEventListener('click', function () {
                aturDinas(b.dataset.nilai);
                tutupMenu();
            });
        });

        if (delegasi) return;
        delegasi = true;

        document.addEventListener('click', function (ev) {
            if (!ev.target.closest('#hbOvDinas')) tutupMenu();
        });

        document.addEventListener('dblclick', function (ev) {
            const tr = ev.target.closest('#isi-hariini tr[data-tanggal]')
                || ev.target.closest('#isi .detail-inner tr[data-tanggal]');
            if (!tr) return;
            buka(tr.dataset.nik, tr.dataset.nama, tr.dataset.tanggal);
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Escape') return;
            if (!$('hbOvDinasMenu')?.hidden) {
                tutupMenu();
                return;
            }
            if (modal?.classList.contains('on')) tutup();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasang, { once: true });
    } else {
        pasang();
    }

    document.addEventListener('livewire:navigated', pasang);
})(window.HB || (window.HB = {}));
