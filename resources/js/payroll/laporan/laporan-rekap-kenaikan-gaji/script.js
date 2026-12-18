const initLaporanKenaikanGajiRoots = new WeakSet();

function initLaporanKenaikanGaji() {
    const root = document.getElementById('payroll-laporan-rekap-kenaikan-gaji');

    if (!root || initLaporanKenaikanGajiRoots.has(root)) {
        return;
    }

    initLaporanKenaikanGajiRoots.add(root);

    const $ = (id) => document.getElementById(id);
    const BULAN = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];

    // Warna sel diambil langsung dari Book1.xlsx (Sheet4); nilai Excel tersimpan BGR.
    const FILL = {
        biru: '#94dcf8',
        hijau: '#47d359',
        oranye: '#ffc000',
    };

    const kolom = (field, title, width, opsi = {}) => ({
        field,
        title,
        width,
        align: opsi.align || 'left',
        money: opsi.money || false,
        angka: opsi.angka || false,
        bg: opsi.bg,
        bodyBg: opsi.bodyBg,
        total: opsi.total !== false,
    });

    const uang = (field, title, width, bg, bodyBg) =>
        kolom(field, title, width, { align: 'right', money: true, bg, bodyBg });

    const columns = [
        kolom('no', 'No', 44, { align: 'center', bg: 'biru' }),
        kolom('nik', 'NIK', 112, { bg: 'biru' }),
        kolom('nama', 'Nama', 240, { bg: 'biru' }),
        kolom('divisi', 'Divisi', 170, { bg: 'biru' }),
        uang('gaji_lalu', 'Gaji  Bulan Lalu', 133, 'biru'),
        uang('gaji_akhir', 'Gaji Terakhir', 110, 'biru'),
        uang('selisih', 'Selisih', 110, 'biru'),
        kolom('status', 'Status', 80, { bg: 'biru' }),
        kolom('naik_x', 'Naik berapa x', 90, { align: 'right', bg: 'biru' }),
        uang('total_kenaikan', 'Total seluruh Kenaikan Gaji', 168, 'hijau', 'hijau'),
    ];

    const leaves = [];

    const kumpulkan = (nodes) => {
        nodes.forEach((node) => {
            if (node.columns) {
                kumpulkan(node.columns);
                return;
            }

            node.index = leaves.length;
            node.letter = hurufKolom(leaves.length + 1);
            node.pin = ['lm-pin-a', 'lm-pin-b', 'lm-pin-c'][leaves.length] || '';
            leaves.push(node);
        });
    };

    kumpulkan(columns);

    // Sheet4: header hanya di baris 1 (setinggi dua baris Excel), data mulai baris 2.
    const kedalaman = 1;
    const barisHeader = [[]];

    const susunHeader = (nodes, level, start = 0) => {
        let cursor = start;

        nodes.forEach((node) => {
            const span = node.columns ? jumlahDaun(node) : 1;

            barisHeader[level].push({
                node,
                span,
                start: cursor,
                rowspan: node.columns ? 1 : kedalaman - level,
            });

            if (node.columns) {
                susunHeader(node.columns, level + 1, cursor);
            }

            cursor += span;
        });
    };

    susunHeader(columns, 0);

    const karyawanDb = (() => {
        const el = document.getElementById('lrg-karyawan');

        return el ? JSON.parse(el.textContent) : [];
    })();

    const thpDb = (() => {
        const el = document.getElementById('lrg-thp');

        return el ? JSON.parse(el.textContent) : {};
    })();

    const periodeKey = (tahun, bulan) => tahun + '-' + String(bulan).padStart(2, '0');
    const periodeLalu = (tahun, bulan) =>
        bulan === 1 ? periodeKey(tahun - 1, 12) : periodeKey(tahun, bulan - 1);

    const barisKaryawan = () => {
        const tahun = $('lrg-tahun').value;
        const bulan = Number($('lrg-bulan').value);
        const kini = thpDb[periodeKey(tahun, bulan)] || {};
        const lalu = thpDb[periodeLalu(tahun, bulan)] || {};

        return karyawanDb.map((orang, index) => {
            const akhir = orang.nik in kini ? Number(kini[orang.nik]) : null;
            const sebelumnya = orang.nik in lalu ? Number(lalu[orang.nik]) : null;
            const selisih = sebelumnya !== null && akhir !== null ? akhir - sebelumnya : null;

            return {
                row_type: 'employee',
                no: index + 1,
                nik: orang.nik,
                nama: orang.nama,
                divisi: orang.divisi ?? '',
                gaji_lalu: sebelumnya,
                gaji_akhir: akhir,
                selisih,
                status:
                    akhir === null
                        ? ''
                        : sebelumnya === null
                          ? 'Baru'
                          : selisih > 0
                            ? 'Naik'
                            : selisih < 0
                              ? 'Turun'
                              : 'Tetap',
                naik_x:
                    sebelumnya !== null && akhir !== null && sebelumnya > 0
                        ? (akhir / sebelumnya).toLocaleString('id-ID', {
                              maximumFractionDigits: 2,
                          }) + 'x'
                        : '',
                total_kenaikan: selisih,
            };
        });
    };

    const jumlah = (rows, field) =>
        rows.some((row) => row[field] !== null && row[field] !== undefined)
            ? rows.reduce((total, row) => total + (Number(row[field]) || 0), 0)
            : null;

    const totalBaris = (rows) => {
        const row = { row_type: 'total', no: 'Total' };

        leaves.forEach((leaf) => {
            if ((leaf.money || leaf.angka) && leaf.total) {
                row[leaf.field] = jumlah(rows, leaf.field);
            }
        });

        return row;
    };

    const table = $('lrg-table');
    const gutter = 30;

    const isiPilihan = () => {
        const bulan = $('lrg-bulan');
        const tahun = $('lrg-tahun');
        const sekarang = new Date();
        const tahunTersedia = new Set();
        const periodeTersedia = Object.keys(thpDb).sort();

        for (let y = sekarang.getFullYear() - 1; y <= sekarang.getFullYear() + 1; y++) {
            tahunTersedia.add(y);
        }

        periodeTersedia.forEach((key) => tahunTersedia.add(Number(key.slice(0, 4))));

        bulan.innerHTML = BULAN.map(
            (nama, index) => '<option value="' + (index + 1) + '">' + nama + '</option>',
        ).join('');
        tahun.innerHTML = [...tahunTersedia]
            .sort((a, b) => a - b)
            .map((y) => '<option value="' + y + '">' + y + '</option>')
            .join('');

        bulan.value = String(sekarang.getMonth() + 1);
        tahun.value = String(sekarang.getFullYear());

        const terbaru = periodeTersedia.pop();

        if (terbaru) {
            tahun.value = terbaru.slice(0, 4);
            bulan.value = String(Number(terbaru.slice(5, 7)));
        }
    };

    const barisTerpilih = () => {
        const rows = barisKaryawan();

        return rows.length ? rows.concat([totalBaris(rows)]) : [];
    };

    const gayaLatar = (warna) => (warna ? ' style="background:' + FILL[warna] + '"' : '');

    // Baris Total: seluruh baris oranye, kecuali Total seluruh Kenaikan Gaji yang tetap hijau.
    const latarBaris = (leaf, row) =>
        row.row_type === 'total' ? leaf.bodyBg || 'oranye' : leaf.bodyBg;

    const sel = (leaf, row, attrs = '', tag = 'td') => {
        const nilai = row[leaf.field];
        const isi =
            leaf.money && nilai !== null && nilai !== undefined && nilai !== ''
                ? Number(nilai).toLocaleString('id-ID')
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
            isi +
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

                a = leaves.slice(cs, awal).reduce((total, leaf) => total + leaf.width, 0);
                b =
                    a +
                    leaves.slice(awal, akhir + 1).reduce((total, leaf) => total + leaf.width, 0);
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

    const render = (rows, kosong = 'Belum ada data untuk periode ini.') => {
        pilihan = null;
        drag = false;

        const colgroup =
            '<colgroup><col style="width:' +
            gutter +
            'px">' +
            leaves.map((leaf) => '<col style="width:' + leaf.width + 'px">').join('') +
            '</colgroup>';

        const letters =
            '<tr class="lm-letters" aria-hidden="true"><th class="lm-rn lm-pin-rn lm-corner"></th>' +
            leaves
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

        const header = barisHeader
            .map((cells, level) => {
                const nomor =
                    '<th class="lm-rn lm-pin-rn" scope="row" data-row="' +
                    (level + 1) +
                    '">' +
                    (level + 1) +
                    '</th>';

                return (
                    '<tr class="lm-h' +
                    (level + 1) +
                    '" data-row="' +
                    (level + 1) +
                    '">' +
                    nomor +
                    cells
                        .map((cell) => {
                            const node = cell.node;
                            const pin = node.columns ? '' : node.pin ? ' ' + node.pin : '';

                            return (
                                '<th colspan="' +
                                cell.span +
                                '" rowspan="' +
                                cell.rowspan +
                                '" class="lm-hd' +
                                pin +
                                '" data-cs="' +
                                cell.start +
                                '" data-ce="' +
                                (cell.start + cell.span - 1) +
                                '" data-rs="' +
                                (level + 1) +
                                '" data-re="' +
                                (level + cell.rowspan) +
                                '"' +
                                gayaLatar(node.bg) +
                                '>' +
                                node.title +
                                '</th>'
                            );
                        })
                        .join('') +
                    '</tr>'
                );
            })
            .join('');

        const atribut = (leaf, nomor) => ' data-r="' + nomor + '" data-c="' + leaf.index + '"';

        const body = rows.length
            ? rows
                  .map((row, index) => {
                      // Header memakai baris Excel 1, jadi data mulai baris 2.
                      const nomor = index + 2;
                      // Sheet4 hanya menggabung A:C pada baris Total.
                      const gabung = row.row_type === 'total';
                      const cells =
                          (gabung
                              ? '<td class="lm-c lm-a-c lm-pin-a" colspan="3" data-r="' +
                                nomor +
                                '" data-c="0" data-cs="0" data-ce="2"' +
                                gayaLatar(latarBaris(leaves[0], row)) +
                                '>' +
                                row.no +
                                '</td>'
                              : '') +
                          leaves
                              .slice(gabung ? 3 : 0)
                              .map((leaf) => sel(leaf, row, atribut(leaf, nomor)))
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
              (leaves.length + 1) +
              '">' +
              kosong +
              '</td></tr>';

        table.style.width = gutter + leaves.reduce((total, leaf) => total + leaf.width, 0) + 'px';
        table.innerHTML =
            colgroup + '<thead>' + letters + header + '</thead><tbody>' + body + '</tbody>';

        root.style.setProperty('--lm-pin-a', gutter + 'px');
        root.style.setProperty('--lm-pin-b', gutter + leaves[0].width + 'px');
        root.style.setProperty('--lm-pin-c', gutter + leaves[0].width + leaves[1].width + 'px');
    };

    // Pencarian hanya menyaring kolom B (NIK) dan C (Nama).
    const renderPeriode = () => {
        const kunci = $('lrg-cari').value.trim().toLowerCase();
        const tampil = barisTerpilih().filter(
            (row) =>
                !kunci ||
                String(row.nik ?? '')
                    .toLowerCase()
                    .includes(kunci) ||
                String(row.nama ?? '')
                    .toLowerCase()
                    .includes(kunci),
        );

        render(
            tampil.map((row, index) =>
                row.row_type === 'employee' ? { ...row, no: index + 1 } : row,
            ),
            kunci ? 'Tidak ada karyawan yang cocok dengan pencarian.' : undefined,
        );
    };

    isiPilihan();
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

    $('lrg-bulan').addEventListener('change', renderPeriode);
    $('lrg-tahun').addEventListener('change', renderPeriode);
    $('lrg-cari').addEventListener('input', renderPeriode);

    $('lrg-download').addEventListener('click', () => {
        const bulan = BULAN[Number($('lrg-bulan').value) - 1];
        const nama = 'Rekap-Kenaikan-Gaji-' + bulan + '-' + $('lrg-tahun').value + '.xls';
        const salinan = table.cloneNode(true);

        salinan.removeAttribute('id');
        salinan.querySelector('thead tr.lm-letters').remove();
        salinan.querySelectorAll('.lm-rn').forEach((el) => el.remove());
        salinan.querySelector('colgroup col').remove();

        // shortcut: ekspor .xls berbasis HTML; Excel bisa menampilkan peringatan format. Ganti ke XLSX server-side saat data asli sudah tersedia.
        const gaya =
            '<style>table{border-collapse:collapse;font:11px Arial,sans-serif;color:#000}td,th{border:1px solid #000;padding:2px 5px;vertical-align:middle}.lm-a-r{text-align:right}.lm-a-c{text-align:center}</style>';
        const html =
            '<html><head><meta charset="utf-8">' +
            gaya +
            '</head><body>' +
            salinan.outerHTML +
            '</body></html>';
        const tautan = document.createElement('a');

        tautan.href = URL.createObjectURL(new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' }));
        tautan.download = nama;
        document.body.appendChild(tautan);
        tautan.click();
        tautan.remove();
        URL.revokeObjectURL(tautan.href);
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

function jumlahDaun(node) {
    if (!node.columns) {
        return 1;
    }

    return node.columns.reduce((total, anak) => total + jumlahDaun(anak), 0);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLaporanKenaikanGaji);
} else {
    initLaporanKenaikanGaji();
}

document.addEventListener('livewire:navigated', initLaporanKenaikanGaji);
