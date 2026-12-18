const initLaporanMasterRoots = new WeakSet();

function initLaporanMaster() {
    const root = document.getElementById('payroll-laporan-master');

    if (!root || initLaporanMasterRoots.has(root)) {
        return;
    }

    initLaporanMasterRoots.add(root);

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

    // Warna sel diambil langsung dari Book1.xlsx (Sheet1).
    const FILL = {
        biru: '#a6c9ec',
        biruTua: '#4d93d9',
        hijau: '#47d359',
        kuning: '#ffff00',
        abu: '#d0d0d0',
        peach: '#f7c7ac',
        salmon: '#f1a983',
        oranye: '#ffc000',
        pink: '#ff7c80',
        putih: '#ffffff',
    };

    const kolom = (field, title, width, opsi = {}) => ({
        field,
        title,
        width,
        align: opsi.align || 'left',
        money: opsi.money || false,
        bg: opsi.bg,
        bodyBg: opsi.bodyBg,
        spacer: opsi.spacer || false,
    });

    const uang = (field, title, width, bg, bodyBg) =>
        kolom(field, title, width, { align: 'right', money: true, bg, bodyBg });

    const columns = [
        kolom('no', 'No', 49, { align: 'center', bg: 'biru' }),
        kolom('nik', 'NIK', 112, { bg: 'biru' }),
        kolom('nama', 'Nama', 239, { bg: 'biru' }),
        kolom('tgl_masuk', 'Tanggal Bergabung', 118, { align: 'center', bg: 'biru' }),
        kolom('tgl_keluar', 'Tanggal Keluar', 118, { align: 'center', bg: 'biru' }),
        kolom('group', 'GROUP', 99, { align: 'center', bg: 'biru' }),
        kolom('status_kawin', 'Setatus Perkawinan', 122, { bg: 'biru' }),
        kolom('status_pajak', 'Setatus Perpajakkan', 126, { bg: 'biru' }),
        kolom('npwp', 'NPWP', 187, { bg: 'biru' }),
        kolom('work_days', 'Works Days', 114, { align: 'right', bg: 'biru' }),
        uang('basic_salary', 'Basic Salaray', 168, 'hijau', 'hijau'),
        {
            title: 'ALLOWANCE',
            bg: 'biruTua',
            columns: [
                {
                    title: 'FIXED',
                    bg: 'biruTua',
                    columns: [
                        uang('allowance_fixed_profesional', 'Profesional', 157, 'biruTua'),
                        uang('allowance_fixed_position', 'Position', 157, 'biruTua'),
                        uang('allowance_fixed_eksternal', 'Eksternal PR Allowance', 157, 'biruTua'),
                        uang('allowance_fixed_subtotal', 'Sub Total', 157, 'kuning', 'kuning'),
                    ],
                },
            ],
        },
        uang('fixed_salary', 'Fixed Salary', 157, 'hijau', 'hijau'),
        uang('adjustment_proporsional', 'Adjusment Proportional Salary', 186, 'kuning', 'kuning'),
        uang('fixed_salary_after', 'Fixed Salary Setelah Adjustment', 196, 'hijau', 'hijau'),
        {
            title: 'ALLOWANCE',
            bg: 'abu',
            columns: [
                {
                    title: 'VARIABLE',
                    bg: 'abu',
                    columns: [
                        uang('variable_transport', 'Transport', 157, 'abu'),
                        uang('variable_performance', 'Performance', 157, 'abu'),
                        uang('variable_lunch', 'Lunch', 157, 'abu'),
                        uang('variable_overtime', 'Overtime', 157, 'abu'),
                        uang('variable_rapel', 'Rapel', 157, 'abu'),
                        uang('variable_thr', 'THR', 157, 'abu'),
                        uang('variable_project', 'Project', 157, 'abu'),
                        uang('variable_add_job', 'ADD JOB', 157, 'abu'),
                        uang('variable_bonus', 'Bonus', 157, 'abu'),
                        uang('variable_kompensasi', 'Kompensasi', 157, 'abu'),
                        uang('variable_others', 'Others', 157, 'abu'),
                        uang('variable_subtotal', 'Sub Total', 157, 'kuning', 'kuning'),
                    ],
                },
            ],
        },
        {
            title: 'ALLOWANCE',
            bg: 'peach',
            columns: [
                {
                    title: 'OTHERS',
                    bg: 'peach',
                    columns: [
                        uang('others_jkk', 'JKK (0.89%)', 144, 'peach'),
                        uang('others_jkm', 'JKM (0,3%)', 144, 'peach'),
                        uang('others_jht', 'JHT (3,7%)', 144, 'peach'),
                        uang('others_jp', 'JP (2%)', 144, 'peach'),
                        uang('others_bpjs', 'BPJS (4%)', 144, 'peach'),
                        uang('others_subtotal', 'Sub Total', 144, 'kuning', 'kuning'),
                    ],
                },
            ],
        },
        uang('gross_salary', 'GROSS SALARY', 128, 'hijau', 'hijau'),
        {
            title: 'DEDUCTION',
            bg: 'salmon',
            columns: [
                uang('ded_jkk', '0,89%', 162, 'salmon'),
                uang('ded_jkm', '0,30%', 162, 'salmon'),
                uang('ded_jht', '3,70%', 162, 'salmon'),
                uang('ded_jht_e', '2%', 162, 'salmon'),
                uang('ded_jht_total', 'total', 162, 'kuning', 'kuning'),
                uang('ded_jp', '2%', 162, 'salmon'),
                uang('ded_jp_e', '1%', 162, 'salmon'),
                uang('ded_jp_total', 'total', 162, 'kuning', 'kuning'),
                uang('ded_bpjs', '4%', 162, 'salmon'),
                uang('ded_bpjs_e', '1%', 162, 'salmon'),
                uang('ded_bpjs_total', 'total', 162, 'kuning', 'kuning'),
                uang('ded_bpjs_add1', '1%', 162, 'salmon'),
                uang('ded_bpjs_add2', '1%', 162, 'salmon'),
                uang('ded_bpjs_add3', '1%', 162, 'salmon'),
                uang('ded_adjustment', 'Adjustmen Deduction', 201, 'salmon'),
                kolom('ded_ket', 'Keterangan Adjustment Deduction', 243, { bg: 'salmon' }),
            ],
        },
        uang('sub_total', 'Sub Total', 127, 'kuning', 'kuning'),
        uang('take_home_pay', 'Take Home Pay', 153, 'hijau', 'hijau'),
        kolom('spacer', '', 48, { spacer: true, bg: 'putih' }),
        {
            title: 'TUNJANGAN BPJS',
            bg: 'biru',
            blok: true,
            columns: [
                kolom('group_be', 'GROUP', 121, { align: 'center', bg: 'biru' }),
                uang('group_jumlah', 'Jumlah Karyawan', 121, 'biru'),
                uang('group_total_gross', 'Total Gross', 153, 'biru'),
                uang('group_total_bpjs_tk_p', 'Total BPJS TK(P)', 149, 'biru'),
                uang('group_total_bpjs_kes_p', 'Total BPJS KES (P)', 149, 'biru'),
                uang('group_thr', 'THR', 149, 'biru'),
                uang('group_total_bpjs_tk_e', 'Total BPJS TK (E)', 149, 'biru'),
                uang('group_total_bpjs_kes_e', 'Total BPJS Kesehatan (E)', 162, 'biru'),
            ],
        },
        kolom('spacer', '', 48, { spacer: true, bg: 'putih' }),
    ];

    const leaves = [];

    const kumpulkan = (nodes, blok = false) => {
        nodes.forEach((node) => {
            node.blok = node.blok || blok;

            if (node.columns) {
                kumpulkan(node.columns, node.blok);
                return;
            }

            node.index = leaves.length;
            node.letter = hurufKolom(leaves.length + 1);
            node.pin = ['lm-pin-a', 'lm-pin-b', 'lm-pin-c'][leaves.length] || '';
            leaves.push(node);
        });
    };

    kumpulkan(columns);

    const kedalaman = 3;
    const barisHeader = [[], [], []];

    const susunHeader = (nodes, level, start = 0) => {
        let cursor = start;

        nodes.forEach((node) => {
            const span = node.columns ? jumlahDaun(node) : 1;

            barisHeader[level].push({
                node,
                span,
                start: cursor,
                rowspan: node.columns ? 1 : node.blok ? 1 : kedalaman - level,
            });

            if (node.columns) {
                susunHeader(node.columns, level + 1, cursor);
            }

            cursor += span;
        });
    };

    susunHeader(columns, 0);

    const dataAwal = (() => {
        const el = document.getElementById('lm-data');

        return el ? JSON.parse(el.textContent) : {};
    })();

    let laporan = dataAwal;
    let rows = [];

    const jumlah = (rows, field) =>
        rows.reduce((total, row) => total + (Number(row[field]) || 0), 0);

    // Ringkasan Total/SGA/IN/D seperti Sheet1. SGA/IN/D selalu 0 karena
    // employees tidak menyimpan kolom grup.
    const ringkasan = (label, baris, type = 'summary') => {
        const row = { row_type: type, no: label };

        leaves.forEach((leaf) => {
            if (leaf.money && leaf.field.indexOf('group_') !== 0) {
                row[leaf.field] = jumlah(baris, leaf.field);
            }
        });

        row.group_be = label;
        row.group_jumlah = baris.length;
        row.group_total_gross = jumlah(baris, 'gross_salary');
        row.group_total_bpjs_tk_p = jumlah(baris, 'ded_jht') + jumlah(baris, 'ded_jp');
        row.group_total_bpjs_kes_p = jumlah(baris, 'ded_bpjs');
        row.group_thr = jumlah(baris, 'variable_thr');
        row.group_total_bpjs_tk_e = jumlah(baris, 'ded_jht_e') + jumlah(baris, 'ded_jp_e');
        row.group_total_bpjs_kes_e = jumlah(baris, 'ded_bpjs_e');

        return row;
    };

    const perGroup = (group) => rows.filter((row) => row.group === group);

    let semuaBaris = [];

    // Urutan baris mengikuti Sheet1: karyawan, Total, baris kosong,
    // ringkasan per grup, Total, lalu Selisih.
    const susunBaris = () => {
        semuaBaris = rows.length
            ? rows.concat([
                  ringkasan('Total', rows, 'total-group'),
                  { row_type: 'blank', no: '' },
                  ringkasan('SGA', perGroup('SGA')),
                  ringkasan('IN', perGroup('IN')),
                  ringkasan('D', perGroup('D')),
                  ringkasan('Total', rows, 'total'),
                  { row_type: 'selisih', no: 'Selisih' },
              ])
            : [];
    };

    const table = $('lm-table');
    const gutter = 30;

    const isiPilihan = () => {
        const bulan = $('lm-bulan');
        const tahun = $('lm-tahun');
        const tahunTersedia = new Set(
            (laporan.periode || []).map((periode) => periode.tahun),
        );

        tahunTersedia.add(Number(laporan.tahun) || new Date().getFullYear());

        bulan.innerHTML = BULAN.map(
            (nama, index) => '<option value="' + (index + 1) + '">' + nama + '</option>',
        ).join('');
        tahun.innerHTML = [...tahunTersedia]
            .sort((a, b) => a - b)
            .map((y) => '<option value="' + y + '">' + y + '</option>')
            .join('');

        bulan.value = String(laporan.bulan || new Date().getMonth() + 1);
        tahun.value = String(laporan.tahun || new Date().getFullYear());
    };

    const barisTerpilih = () => semuaBaris;

    const gayaLatar = (warna) => (warna ? ' style="background:' + FILL[warna] + '"' : '');

    const latarBaris = (row, leaf) => {
        if (leaf.spacer) {
            return '';
        }

        if (leaf.blok) {
            return row.row_type === 'total' ? 'oranye' : 'putih';
        }

        const stripe = leaf.bodyBg;

        if (row.row_type === 'selisih') {
            return leaf.index <= 54 ? 'pink' : '';
        }

        if (row.row_type === 'total') {
            return leaf.index <= 54 ? 'oranye' : '';
        }

        if (row.row_type === 'total-group') {
            return stripe || (leaf.index <= 52 ? 'oranye' : '');
        }

        if (row.row_type === 'summary' || row.row_type === 'blank') {
            return '';
        }

        return stripe || '';
    };

    const sel = (leaf, row, attrs = '', tag = 'td') => {
        if (!leaf.field) {
            return '<td class="lm-c lm-sp"' + gayaLatar(latarBaris(row, leaf)) + '></td>';
        }

        let nilai = row[leaf.field];
        if ((leaf.field === 'tgl_masuk' || leaf.field === 'tgl_keluar') && typeof nilai === 'string') {
            const m = nilai.trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (m) {
                nilai = m[3] + '/' + m[2] + '/' + m[1];
            }
        }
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
            gayaLatar(latarBaris(row, leaf)) +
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

        // Blok TUNJANGAN di BE..BL: SGA di baris header ke-3, lalu IN, D, Total.
        const blok = semuaBaris.filter(
            (row) => row.row_type === 'summary' || row.row_type === 'total',
        );
        const blokHead = leaves
            .filter((leaf) => leaf.blok)
            .map((leaf) => sel(leaf, blok[0] || {}, ' data-r="3" data-c="' + leaf.index + '"', 'th'))
            .join('');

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
                    (level === 2 ? blokHead : '') +
                    '</tr>'
                );
            })
            .join('');

        const atribut = (leaf, nomor) => ' data-r="' + nomor + '" data-c="' + leaf.index + '"';

        const body = rows.length
            ? rows
                  .map((row, index) => {
                      const nomor = index + 4;
                      const blokRow = index < 3 ? blok[index + 1] || {} : {};
                      // Baris ringkasan (SGA/IN/D), Total, Selisih, dan baris kosong: A:C di-merge
                      // seperti Sheet1, dikenali dari tipe baris supaya tetap benar saat baris bertambah.
                      const gabung = ['total-group', 'summary', 'total', 'selisih', 'blank'].includes(row.row_type);
                      const cells =
                          (gabung
                              ? '<td class="lm-c lm-a-c lm-pin-a" colspan="3" data-r="' +
                                nomor +
                                '" data-c="0" data-cs="0" data-ce="2"' +
                                gayaLatar(latarBaris(row, leaves[0])) +
                                '>' +
                                (row[leaves[0].field] ?? '') +
                                '</td>'
                              : '') +
                          leaves
                              .slice(gabung ? 3 : 0)
                              .map((leaf) => sel(leaf, leaf.blok ? blokRow : row, atribut(leaf, nomor)))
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

    const pesanKosong = () =>
        'Laporan bulan ' +
        BULAN[Number($('lm-bulan').value) - 1] +
        ' tahun ' +
        $('lm-tahun').value +
        ' belum di generate.';

    // Pencarian hanya menyaring kolom B (NIK) dan C (Nama).
    const renderPeriode = () => {
        const kunci = $('lm-cari').value.trim().toLowerCase();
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
        const kosong = !laporan.generated
            ? pesanKosong()
            : kunci
              ? 'Tidak ada karyawan yang cocok dengan pencarian.'
              : undefined;

        render(
            tampil.map((row, index) =>
                row.row_type === 'employee' ? { ...row, no: index + 1 } : row,
            ),
            kosong,
        );
    };

    const terapkan = (payload) => {
        laporan = payload;
        rows = (payload.rows || []).map((orang, index) => ({
            row_type: 'employee',
            no: index + 1,
            ...orang,
        }));
        susunBaris();
        renderPeriode();
    };

    let memuat = false;

    const muatPeriode = async () => {
        if (memuat) {
            return;
        }

        memuat = true;
        $('lm-bulan').disabled = true;
        $('lm-tahun').disabled = true;
        render([], 'Memuat laporan...');

        try {
            const url =
                '/api/laporan-payroll/master?bulan=' +
                encodeURIComponent($('lm-bulan').value) +
                '&tahun=' +
                encodeURIComponent($('lm-tahun').value);
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error('Laporan gagal dimuat. Coba lagi.');
            }

            terapkan(await response.json());
        } catch (error) {
            render([], error.message || 'Laporan gagal dimuat. Coba lagi.');
        } finally {
            memuat = false;
            $('lm-bulan').disabled = false;
            $('lm-tahun').disabled = false;
        }
    };

    isiPilihan();
    terapkan(laporan);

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

    $('lm-bulan').addEventListener('change', muatPeriode);
    $('lm-tahun').addEventListener('change', muatPeriode);
    $('lm-cari').addEventListener('input', renderPeriode);

    $('lm-download').addEventListener('click', () => {
        const bulan = BULAN[Number($('lm-bulan').value) - 1];
        const nama = 'Laporan-Master-' + bulan + '-' + $('lm-tahun').value + '.xls';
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
    document.addEventListener('DOMContentLoaded', initLaporanMaster);
} else {
    initLaporanMaster();
}

document.addEventListener('livewire:navigated', initLaporanMaster);
