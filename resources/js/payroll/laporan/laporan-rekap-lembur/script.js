const initLaporanRekapLemburRoots = new WeakSet();

function initLaporanRekapLembur() {
    const root = document.getElementById('payroll-laporan-rekap-lembur');

    if (!root || initLaporanRekapLemburRoots.has(root)) {
        return;
    }

    initLaporanRekapLemburRoots.add(root);

    const $ = (id) => document.getElementById(id);

    // Warna dari Sheet1 rekap-lembur: judul biru, header abu, subtotal kuning, total oranye.
    const FILL = {
        biru: '#b4c7e7',
        abu: '#d0cece',
        kuning: '#ffff00',
        oranye: '#ffc000',
    };

    const kolom = (field, title, width, opsi = {}) => ({
        field,
        title,
        width,
        align: opsi.align || 'left',
        money: opsi.money || false,
        bg: opsi.bg,
        total: opsi.total !== false,
    });

    const uang = (field, title, width, bg) =>
        kolom(field, title, width, { align: 'right', money: true, bg });

    const columns = [
        kolom('no', 'No.', 44, { align: 'center', bg: 'abu' }),
        kolom('detail', 'Detail Karyawan', 300, { bg: 'abu' }),
        kolom('tanggal', 'Tanggal', 88, { align: 'center', bg: 'abu' }),
        kolom('tipe', 'Tipe', 82, { align: 'center', bg: 'abu' }),
        kolom('mulai', 'Mulai', 68, { align: 'center', bg: 'abu' }),
        kolom('selesai', 'Selesai', 68, { align: 'center', bg: 'abu' }),
        uang('upah', 'Upah Rp', 118, 'abu'),
        uang('overtime', 'Overtime Rp', 132, 'abu'),
    ];

    columns.forEach((leaf, index) => {
        leaf.index = index;
        leaf.letter = hurufKolom(index + 1);
        leaf.pin = ['lm-pin-a', 'lm-pin-b'][index] || '';
    });

    const esc = (v) =>
        String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');

    const data = (() => {
        const el = document.getElementById('lrl-data');

        return el ? JSON.parse(el.textContent) : null;
    })();

    const tanggalId = (iso) => String(iso ?? '').split('-').reverse().join('/');

    const buatBaris = (grup) => {
        let nomor = 0;
        const rows = [];

        grup.forEach((g, index) => {
            g.rows.forEach((row) => {
                rows.push({ ...row, row_type: 'employee', grup: index, no: ++nomor, detail: g.detail });
            });
            rows.push({
                row_type: 'subtotal',
                grup: index,
                detail: 'Total Overtime - ' + g.nik + ' ' + g.nama,
                overtime: g.subtotal,
            });
        });

        return rows;
    };

    const semuaBaris = buatBaris(data?.grup ?? []);

    const table = $('lrl-table');
    const gutter = 30;

    const gayaLatar = (warna) => (warna ? ' style="background:' + FILL[warna] + '"' : '');

    const latarBaris = (leaf, row) =>
        row.row_type === 'total' ? 'oranye' : row.row_type === 'subtotal' ? 'kuning' : leaf.bodyBg;

    const sel = (leaf, row, attrs = '', tag = 'td') => {
        const nilai = row[leaf.field];
        const desimal = row.row_type === 'employee' ? 2 : 0;
        const isi =
            leaf.money && nilai !== null && nilai !== undefined && nilai !== ''
                ? Number(nilai).toLocaleString('id-ID', {
                      minimumFractionDigits: desimal,
                      maximumFractionDigits: desimal,
                  })
                : nilai === null || nilai === undefined
                  ? ''
                  : nilai;

        return (
            '<' +
            tag +
            ' class="lm-c lm-a-' +
            leaf.align.charAt(0) +
            (leaf.pin ? ' ' + leaf.pin : '') +
            '"' +
            attrs +
            gayaLatar(latarBaris(leaf, row)) +
            '>' +
            esc(isi) +
            '</' +
            tag +
            '>'
        );
    };

    let pilihan = null;
    let drag = false;

    const angka = (nilai) => (nilai === undefined || nilai === '' ? null : Number(nilai));
    const batas = (a, b) => [Math.min(a, b), Math.max(a, b)];

    const dipilih = (el) => {
        if (!pilihan) {
            return false;
        }

        const cs = angka(el.dataset.cs ?? el.dataset.c);
        const ce = angka(el.dataset.ce ?? el.dataset.c);
        const rs = angka(el.dataset.rs ?? el.dataset.r);
        const re = angka(el.dataset.re ?? el.dataset.r);

        if (pilihan.kind === 'col') {
            const [c1, c2] = batas(pilihan.c1, pilihan.c2);
            const kolom = angka(el.dataset.col);

            if (kolom !== null) {
                return c1 <= kolom && kolom <= c2;
            }

            return cs !== null && ce !== null && cs <= c2 && ce >= c1;
        }

        if (pilihan.kind === 'row') {
            const [r1, r2] = batas(pilihan.r1, pilihan.r2);

            if (rs !== null) {
                return rs <= r2 && re >= r1;
            }

            const tr = el.closest('tr');

            return Boolean(tr) && Number(tr.dataset.row) >= r1 && Number(tr.dataset.row) <= r2;
        }

        const [r1, r2] = batas(pilihan.r1, pilihan.r2);
        const [c1, c2] = batas(pilihan.c1, pilihan.c2);

        return rs !== null && cs !== null && !(re < r1 || rs > r2 || ce < c1 || cs > c2);
    };

    const paint = () => {
        const kolom = pilihan && pilihan.kind === 'col' ? batas(pilihan.c1, pilihan.c2) : null;
        const baris = pilihan && pilihan.kind === 'row' ? batas(pilihan.r1, pilihan.r2) : null;

        table.querySelectorAll('td, th').forEach((el) => {
            const hit = dipilih(el);
            const cs = angka(el.dataset.cs ?? el.dataset.c);
            const ce = angka(el.dataset.ce ?? el.dataset.c);
            const rs = angka(el.dataset.rs ?? el.dataset.r);
            const re = angka(el.dataset.re ?? el.dataset.r);
            // Sel hasil merge hanya diwarnai pada bagian baris/kolom yang dipilih, seperti Excel.
            let a = null;
            let b = null;
            let arah = 'lm-slice';

            if (hit && kolom && cs !== null && ce !== null && cs < ce && (cs < kolom[0] || ce > kolom[1])) {
                const awal = Math.max(cs, kolom[0]);
                const akhir = Math.min(ce, kolom[1]);

                a = columns.slice(cs, awal).reduce((total, leaf) => total + leaf.width, 0);
                b =
                    a +
                    columns.slice(awal, akhir + 1).reduce((total, leaf) => total + leaf.width, 0);
            }

            if (hit && baris && rs !== null && re !== null && rs < re && (rs < baris[0] || re > baris[1])) {
                const akhir = Math.min(re, baris[1]);
                const tinggi = el.offsetHeight / (re - rs + 1);

                a = (Math.max(rs, baris[0]) - rs) * tinggi;
                b = (akhir - rs + 1) * tinggi;
                arah = 'lm-slice-v';
            }

            el.classList.toggle('lm-sel', hit);
            el.classList.toggle('lm-slice', a !== null && arah === 'lm-slice');
            el.classList.toggle('lm-slice-v', a !== null && arah === 'lm-slice-v');

            if (a === null) {
                el.style.removeProperty('--lm-a');
                el.style.removeProperty('--lm-b');
                return;
            }

            el.style.setProperty('--lm-a', a + 'px');
            el.style.setProperty('--lm-b', b + 'px');
        });
    };

    const render = (rows, kosong = 'Belum ada lembur pada periode ini.') => {
        pilihan = null;
        drag = false;

        const colgroup =
            '<colgroup><col style="width:' +
            gutter +
            'px">' +
            columns.map((leaf) => '<col style="width:' + leaf.width + 'px">').join('') +
            '</colgroup>';

        const letters =
            '<tr class="lm-letters" aria-hidden="true"><th class="lm-rn lm-pin-rn lm-corner"></th>' +
            columns
                .map(
                    (leaf, index) =>
                        '<th class="lm-lt' +
                        (leaf.pin ? ' ' + leaf.pin : '') +
                        '" data-col="' +
                        index +
                        '">' +
                        leaf.letter +
                        '</th>',
                )
                .join('') +
            '</tr>';

        // Tiga baris header seperti Sheet1: judul, periode, lalu nama kolom.
        const judul = (teks, level, tinggi) =>
            '<tr class="lm-h' +
            level +
            '" data-row="' +
            level +
            '"><th class="lm-rn lm-pin-rn" scope="row" data-row="' +
            level +
            '">' +
            level +
            '</th><th class="lm-hd" colspan="' +
            columns.length +
            '" data-cs="0" data-ce="' +
            (columns.length - 1) +
            '" data-rs="' +
            level +
            '" data-re="' +
            level +
            '" style="background:' +
            FILL.biru +
            ';font-weight:700;font-size:' +
            tinggi +
            'px">' +
            esc(teks) +
            '</th></tr>';

        const headerKolom =
            '<tr class="lm-h3" data-row="3"><th class="lm-rn lm-pin-rn" scope="row" data-row="3">3</th>' +
            columns
                .map(
                    (leaf) =>
                        '<th class="lm-hd' +
                        (leaf.pin ? ' ' + leaf.pin : '') +
                        '" data-cs="' +
                        leaf.index +
                        '" data-ce="' +
                        leaf.index +
                        '" data-rs="3" data-re="3" style="background:' +
                        FILL.abu +
                        ';font-weight:700">' +
                        leaf.title +
                        '</th>',
                )
                .join('') +
            '</tr>';

        const header =
            judul('DETAIL UPAH LEMBUR KARYAWAN', 1, 15) +
            judul('Periode: ' + tanggalId(data?.dari) + ' - ' + tanggalId(data?.sampai), 2, 13) +
            headerKolom;

        const body = rows.length
            ? rows
                  .map((row, index) => {
                      // Header memakai baris 1-3, jadi data mulai baris 4.
                      const nomor = index + 4;
                      const gabung = row.row_type !== 'employee';
                      const cells =
                          (gabung
                              ? '<td class="lm-c lm-a-c lm-pin-a" colspan="7" data-r="' +
                                nomor +
                                '" data-c="0" data-cs="0" data-ce="6" style="background:' +
                                FILL[row.row_type === 'total' ? 'oranye' : 'kuning'] +
                                ';font-weight:700">' +
                                esc(row.detail) +
                                '</td>'
                              : '') +
                          columns
                              .slice(gabung ? 7 : 0)
                              .map((leaf) =>
                                  sel(leaf, row, ' data-r="' + nomor + '" data-c="' + leaf.index + '"'),
                              )
                              .join('');

                      return (
                          '<tr class="lm-row lm-' +
                          row.row_type +
                          '" data-row="' +
                          nomor +
                          '"><th class="lm-rn lm-pin-rn" scope="row" data-row="' +
                          nomor +
                          '">' +
                          nomor +
                          '</th>' +
                          cells +
                          '</tr>'
                      );
                  })
                  .join('')
            : '<tr><td class="lm-empty" colspan="' +
              (columns.length + 1) +
              '">' +
              esc(kosong) +
              '</td></tr>';

        table.style.width = gutter + columns.reduce((total, leaf) => total + leaf.width, 0) + 'px';
        table.innerHTML =
            colgroup + '<thead>' + letters + header + '</thead><tbody>' + body + '</tbody>';

        root.style.setProperty('--lm-pin-a', gutter + 'px');
        root.style.setProperty('--lm-pin-b', gutter + columns[0].width + 'px');
    };

    const renderPeriode = () => {
        const kunci = $('lrl-cari').value.trim().toLowerCase();
        const cocok = (data?.grup ?? []).filter(
            (g) => !kunci || (g.nik + ' ' + g.nama).toLowerCase().includes(kunci),
        );
        const rows = buatBaris(cocok);

        if (rows.length) {
            const total = rows
                .filter((row) => row.row_type === 'subtotal')
                .reduce((jumlah, row) => jumlah + Number(row.overtime || 0), 0);

            rows.push({ row_type: 'total', detail: 'TOTAL OVERTIME SELURUH KARYAWAN', overtime: total });
        }

        render(
            rows,
            kunci ? 'Tidak ada karyawan yang cocok dengan pencarian.' : undefined,
        );
    };

    renderPeriode();

    table.addEventListener('mousedown', (e) => {
        if (e.button !== 0) {
            return;
        }

        const kolom = e.target.closest('.lm-lt[data-col]');

        if (kolom) {
            const c = Number(kolom.dataset.col);

            if (e.shiftKey && pilihan && pilihan.kind === 'col') {
                pilihan.c2 = c;
            } else {
                pilihan = { kind: 'col', c1: c, c2: c };
                drag = 'col';
            }

            paint();
            e.preventDefault();
            return;
        }

        const nomor = e.target.closest('.lm-rn[data-row]');

        if (nomor) {
            const r = Number(nomor.dataset.row);

            if (e.shiftKey && pilihan && pilihan.kind === 'row') {
                pilihan.r2 = r;
            } else {
                pilihan = { kind: 'row', r1: r, r2: r };
                drag = 'row';
            }

            paint();
            e.preventDefault();
            return;
        }

        const cell = e.target.closest('[data-r][data-c], [data-rs][data-cs]');

        if (!cell) {
            return;
        }

        const r = Number(cell.dataset.r ?? cell.dataset.rs);
        const c = Number(cell.dataset.c ?? cell.dataset.cs);

        pilihan = { kind: 'range', r1: r, r2: r, c1: c, c2: c };
        drag = 'range';
        paint();
        e.preventDefault();
    });

    table.addEventListener('mouseover', (e) => {
        if (!drag) {
            return;
        }

        if (drag === 'col') {
            const kolom = e.target.closest('.lm-lt[data-col]');

            if (kolom) {
                pilihan.c2 = Number(kolom.dataset.col);
                paint();
            }

            return;
        }

        if (drag === 'row') {
            const nomor = e.target.closest('.lm-rn[data-row]');

            if (nomor) {
                pilihan.r2 = Number(nomor.dataset.row);
                paint();
            }

            return;
        }

        const cell = e.target.closest('[data-r][data-c], [data-rs][data-cs]');

        if (!cell) {
            return;
        }

        pilihan.r2 = Number(cell.dataset.r ?? cell.dataset.rs);
        pilihan.c2 = Number(cell.dataset.c ?? cell.dataset.cs);
        paint();
    });

    window.addEventListener('mouseup', () => {
        drag = false;
    });

    document.addEventListener('copy', (e) => {
        if (!pilihan) {
            return;
        }

        const cells = [...table.querySelectorAll('.lm-sel')].filter(
            (el) => !el.matches('.lm-lt, .lm-rn'),
        );

        if (!cells.length) {
            return;
        }

        const lines = [];
        let baris = null;
        let isi = [];

        cells.forEach((el) => {
            const tr = el.closest('tr');

            if (tr !== baris) {
                if (isi.length) {
                    lines.push(isi.join('\t'));
                }

                isi = [];
                baris = tr;
            }

            isi.push(el.textContent.trim());
        });

        if (isi.length) {
            lines.push(isi.join('\t'));
        }

        e.clipboardData.setData('text/plain', lines.join('\n'));
        e.preventDefault();
    });

    $('lrl-cari').addEventListener('input', renderPeriode);

    // Periode diambil ulang dari server supaya angka selalu sama dengan export.
    const muatPeriode = () => {
        const dari = $('lrl-dari').value;
        const sampai = $('lrl-sampai').value;

        if (!dari || !sampai) {
            return;
        }

        window.location.href =
            '/modul/laporan-rekap-lembur?dari=' +
            encodeURIComponent(dari) +
            '&sampai=' +
            encodeURIComponent(sampai);
    };

    $('lrl-dari').addEventListener('change', muatPeriode);
    $('lrl-sampai').addEventListener('change', muatPeriode);

    // Endpoint yang sama dengan tombol Export Rekap Rupiah di transaksi-lembur.
    $('lrl-download').addEventListener('click', () => {
        window.location.href =
            '/api/lembur/export?dari=' +
            encodeURIComponent($('lrl-dari').value) +
            '&sampai=' +
            encodeURIComponent($('lrl-sampai').value);
    });
}

function hurufKolom(nomor) {
    let hasil = '';

    while (nomor > 0) {
        const sisa = (nomor - 1) % 26;

        hasil = String.fromCharCode(65 + sisa) + hasil;
        nomor = Math.floor((nomor - 1) / 26);
    }

    return hasil;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLaporanRekapLembur);
} else {
    initLaporanRekapLembur();
}

document.addEventListener('livewire:navigated', initLaporanRekapLembur);
