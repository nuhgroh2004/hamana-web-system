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

    // Warna sel mengikuti isi Book1.xlsx (Sheet1).
    const FILL = {
        biruMuda: '#c5d8e1',
        biruSedang: '#8aafc0',
        biruLangit: '#6fc5e6',
        kuning: '#ffff00',
        abu: '#d1d1d1',
        hijauMuda: '#a3c4a7',
        hijauSedang: '#75a67c',
        oranye: '#ffc000',
        merahMuda: '#ff7c80',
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
        kolom('no', 'No ', 49, { align: 'center', bg: 'biruMuda' }),
        kolom('nik', 'NIK', 148, { bg: 'biruMuda' }),
        kolom('nama', 'Nama', 239, { bg: 'biruMuda' }),
        kolom('tgl_masuk', 'Tanggal Bergabung', 114, { align: 'center', bg: 'biruMuda' }),
        kolom('tgl_keluar', 'Tanggal Keluar', 114, { align: 'center', bg: 'biruMuda' }),
        kolom('group', 'GROUP', 99, { align: 'center', bg: 'biruMuda' }),
        kolom('status_kawin', 'Setatus Perkawinan', 99, { bg: 'biruMuda' }),
        kolom('status_pajak', 'Setatus Perpajakkan', 99, { bg: 'biruMuda' }),
        kolom('npwp', 'NPWP', 187, { bg: 'biruMuda' }),
        kolom('work_days', 'Works Days', 114, { align: 'right', bg: 'biruMuda' }),
        uang('basic_salary', 'Basic Salaray', 168, 'biruLangit', 'biruLangit'),
        {
            title: 'ALLOWANCE',
            bg: 'biruSedang',
            columns: [
                {
                    title: 'FIXED',
                    bg: 'biruSedang',
                    columns: [
                        uang('allowance_fixed_profesional', 'Profesional', 157, 'biruSedang'),
                        uang('allowance_fixed_position', 'Position', 157, 'biruSedang'),
                        uang('allowance_fixed_eksternal', 'Eksternal PR Allowance', 157, 'biruSedang'),
                        uang('allowance_fixed_subtotal', 'Sub Total', 157, 'kuning', 'kuning'),
                    ],
                },
            ],
        },
        uang('fixed_salary', 'Fixed Salary', 157, 'biruLangit', 'biruLangit'),
        uang('adjustment_proporsional', 'Adjusment Proportional Salary', 157, 'kuning', 'kuning'),
        uang('fixed_salary_after', 'Fixed Salary Setelah Adjustment', 157, 'biruLangit', 'biruLangit'),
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
            bg: 'hijauMuda',
            columns: [
                {
                    title: 'OTHERS',
                    bg: 'hijauMuda',
                    columns: [
                        uang('others_jkk', 'JKK (0.89%)', 144, 'hijauMuda'),
                        uang('others_jkk_2', 'JKK (0.89%)', 144, 'hijauMuda'),
                        uang('others_jht', 'JHT (3,7%)', 144, 'hijauMuda'),
                        uang('others_jp', 'JP (2%)', 144, 'hijauMuda'),
                        uang('others_jp_2', 'JP (2%)', 144, 'hijauMuda'),
                        uang('others_subtotal', 'Sub Total', 144, 'kuning', 'kuning'),
                    ],
                },
            ],
        },
        uang('gross_salary', 'GROSS SALARY', 128, 'biruLangit', 'biruLangit'),
        {
            title: 'DEDUCTION',
            bg: 'hijauSedang',
            columns: [
                { title: 'JKK', bg: 'hijauSedang', columns: [uang('ded_jkk', '0,89%', 162, 'hijauSedang')] },
                { title: 'JKM', bg: 'hijauSedang', columns: [uang('ded_jkm', '0,30%', 162, 'hijauSedang')] },
                { title: 'JHT', bg: 'hijauSedang', columns: [uang('ded_jht', '3,70%', 162, 'hijauSedang')] },
                { title: 'JHT E', bg: 'hijauSedang', columns: [uang('ded_jht_e', '2,00%', 162, 'hijauSedang')] },
                uang('ded_jht_total', 'total', 162, 'kuning', 'kuning'),
                { title: 'JP', bg: 'hijauSedang', columns: [uang('ded_jp', '2,00%', 162, 'hijauSedang')] },
                { title: 'JP E', bg: 'hijauSedang', columns: [uang('ded_jp_e', '1,00%', 162, 'hijauSedang')] },
                uang('ded_jp_total', 'total', 162, 'kuning', 'kuning'),
                { title: 'BPJS', bg: 'hijauSedang', columns: [uang('ded_bpjs', '4,00%', 162, 'hijauSedang')] },
                { title: 'BPJS E', bg: 'hijauSedang', columns: [uang('ded_bpjs_e', '1,00%', 162, 'hijauSedang')] },
                uang('ded_bpjs_total', 'total', 162, 'kuning', 'kuning'),
                { title: 'BPJS - Add 1', bg: 'hijauSedang', columns: [uang('ded_bpjs_add1', '1,00%', 162, 'hijauSedang')] },
                { title: 'BPJS - Add 2', bg: 'hijauSedang', columns: [uang('ded_bpjs_add2', '1,00%', 162, 'hijauSedang')] },
                { title: 'BPJS - Add 3', bg: 'hijauSedang', columns: [uang('ded_bpjs_add3', '1,00%', 162, 'hijauSedang')] },
                uang('ded_adjustment', 'Adjustmen Deduction', 201, 'hijauSedang'),
                kolom('ded_ket', 'Keterangan Adjustment Deduction', 243, { bg: 'hijauSedang' }),
            ],
        },
        uang('sub_total', 'Sub Total', 127, 'kuning', 'kuning'),
        uang('take_home_pay', 'Take Home Pay', 153, 'biruLangit', 'biruLangit'),
        kolom('spacer', '', 24, { spacer: true }),
        {
            title: 'TUNJANGAN BPJS',
            bg: 'biruMuda',
            columns: [
                kolom('group_be', 'GROUP', 121, { align: 'center', bg: 'biruMuda' }),
                uang('group_jumlah', 'Jumlah Karyawan', 121, 'biruMuda'),
                uang('group_total_gross', 'Total Gross', 153, 'biruMuda'),
                uang('group_total_bpjs_tk_p', 'Total BPJS TK(P)', 149, 'biruMuda'),
                uang('group_total_bpjs_kes_p', 'Total BPJS KES (P)', 149, 'biruMuda'),
                uang('group_thr', 'THR', 149, 'biruMuda'),
                uang('group_total_bpjs_tk_e', 'Total BPJS TK (E)', 149, 'biruMuda'),
                uang('group_total_bpjs_kes_e', 'Total BPJS Kesehatan (E)', 162, 'biruMuda'),
            ],
        },
    ];

    const leaves = [];

    const kumpulkan = (nodes) => {
        nodes.forEach((node) => {
            if (node.columns) {
                kumpulkan(node.columns);
                return;
            }

            node.index = leaves.length;
            node.letter = node.spacer ? '' : hurufKolom(leaves.length + 1);
            node.pin = ['lm-pin-a', 'lm-pin-b', 'lm-pin-c'][leaves.length] || '';
            leaves.push(node);
        });
    };

    kumpulkan(columns);

    const kedalaman = 3;
    const barisHeader = [[], [], []];

    const susunHeader = (nodes, level) => {
        nodes.forEach((node) => {
            const span = node.columns ? jumlahDaun(node) : 1;

            barisHeader[level].push({
                node,
                span,
                rowspan: node.columns ? 1 : kedalaman - level,
            });

            if (node.columns) {
                susunHeader(node.columns, level + 1);
            }
        });
    };

    susunHeader(columns, 0);

    const karyawan = (no, group, gajiPokok) => {
        const tetap = gajiPokok + 800000;
        const variabel = 850000;
        const bruto = tetap + variabel;
        const potongan = 720000;

        return {
            row_type: 'employee',
            no,
            nik: '0000.00.00.0' + no,
            nama: 'Karyawan Contoh ' + no,
            tgl_masuk: '01/01/2024',
            tgl_keluar: '',
            group,
            status_kawin: no % 2 === 0 ? 'Kawin' : 'Belum Kawin',
            status_pajak: no % 2 === 0 ? 'K/1' : 'TK/0',
            npwp: '00.000.000.0-000.000',
            work_days: 22,
            basic_salary: gajiPokok,
            allowance_fixed_profesional: 500000,
            allowance_fixed_position: 300000,
            allowance_fixed_eksternal: null,
            allowance_fixed_subtotal: 800000,
            fixed_salary: tetap,
            adjustment_proporsional: null,
            fixed_salary_after: tetap,
            variable_transport: 300000,
            variable_performance: 400000,
            variable_lunch: 150000,
            variable_overtime: null,
            variable_rapel: null,
            variable_thr: null,
            variable_project: null,
            variable_add_job: null,
            variable_bonus: null,
            variable_kompensasi: null,
            variable_others: null,
            variable_subtotal: variabel,
            others_jkk: null,
            others_jkk_2: null,
            others_jht: null,
            others_jp: null,
            others_jp_2: null,
            others_subtotal: null,
            gross_salary: bruto,
            ded_jkk: 45000,
            ded_jkm: 15000,
            ded_jht: 180000,
            ded_jht_e: 90000,
            ded_jht_total: 270000,
            ded_jp: 90000,
            ded_jp_e: 45000,
            ded_jp_total: 135000,
            ded_bpjs: 180000,
            ded_bpjs_e: 45000,
            ded_bpjs_total: 225000,
            ded_bpjs_add1: null,
            ded_bpjs_add2: null,
            ded_bpjs_add3: null,
            ded_adjustment: null,
            ded_ket: '',
            sub_total: potongan,
            take_home_pay: bruto - potongan,
        };
    };

    const jumlah = (rows, field) =>
        rows.reduce((total, row) => total + (Number(row[field]) || 0), 0);

    const ringkasan = (label, rows, type = 'summary') => ({
        row_type: type,
        no: label,
        group_be: label,
        group_jumlah: rows.length,
        group_total_gross: jumlah(rows, 'gross_salary'),
        group_total_bpjs_tk_p: jumlah(rows, 'ded_jht') + jumlah(rows, 'ded_jp'),
        group_total_bpjs_kes_p: jumlah(rows, 'ded_bpjs'),
        group_thr: jumlah(rows, 'variable_thr'),
        group_total_bpjs_tk_e: jumlah(rows, 'ded_jht_e') + jumlah(rows, 'ded_jp_e'),
        group_total_bpjs_kes_e: jumlah(rows, 'ded_bpjs_e'),
    });

    const periode = (bulan, tahun, gajiPokok) => {
        const rows = [
            karyawan(1, 'SGA', gajiPokok),
            karyawan(2, 'SGA', gajiPokok + 250000),
            karyawan(3, 'IN', gajiPokok + 100000),
            karyawan(4, 'D', gajiPokok + 300000),
        ];

        const perGroup = (group) => rows.filter((row) => row.group === group);

        return rows.concat([
            ringkasan('SGA', perGroup('SGA')),
            ringkasan('IN', perGroup('IN')),
            ringkasan('D', perGroup('D')),
            ringkasan('Total', rows, 'total'),
            {
                row_type: 'selisih',
                no: 'Selisih',
                group_be: '',
            },
        ]);
    };

    const DATA = {
        '2026-10': periode(10, 2026, 4600000),
        '2026-11': periode(11, 2026, 4800000),
        '2026-12': periode(12, 2026, 5000000),
    };

    const table = $('lm-table');
    const gutter = 30;

    const isiPilihan = () => {
        const bulan = $('lm-bulan');
        const tahun = $('lm-tahun');
        const tahunTersedia = new Set(Object.keys(DATA).map((key) => Number(key.slice(0, 4))));
        const sekarang = new Date();

        for (let y = sekarang.getFullYear() - 1; y <= sekarang.getFullYear() + 1; y++) {
            tahunTersedia.add(y);
        }

        bulan.innerHTML = BULAN.map(
            (nama, index) => '<option value="' + (index + 1) + '">' + nama + '</option>',
        ).join('');
        tahun.innerHTML = [...tahunTersedia]
            .sort((a, b) => a - b)
            .map((y) => '<option value="' + y + '">' + y + '</option>')
            .join('');

        const terbaru = Object.keys(DATA).sort().pop();

        if (terbaru) {
            bulan.value = String(Number(terbaru.slice(5, 7)));
            tahun.value = terbaru.slice(0, 4);
        }
    };

    const barisTerpilih = () => {
        const key = $('lm-tahun').value + '-' + String($('lm-bulan').value).padStart(2, '0');

        return DATA[key] || [];
    };

    const gayaLatar = (warna) => (warna ? ' style="background:' + FILL[warna] + '"' : '');

    const latarBaris = (row, leaf) => {
        if (leaf.spacer) {
            return '';
        }

        if (row.row_type === 'selisih') {
            return 'merahMuda';
        }

        if (row.row_type === 'total') {
            return 'oranye';
        }

        if (row.row_type === 'summary') {
            return leaf.bodyBg || 'oranye';
        }

        return leaf.bodyBg || '';
    };

    const sel = (leaf, row) => {
        if (!leaf.field) {
            return '<td class="lm-c lm-sp"' + gayaLatar(latarBaris(row, leaf)) + '></td>';
        }

        const nilai = row[leaf.field];
        const isi =
            leaf.money && nilai !== null && nilai !== undefined && nilai !== ''
                ? Number(nilai).toLocaleString('id-ID')
                : nilai === null || nilai === undefined
                  ? ''
                  : nilai;

        return (
            '<td class="lm-c lm-a-' +
            leaf.align.charAt(0) +
            (leaf.pin ? ' ' + leaf.pin : '') +
            '"' +
            gayaLatar(latarBaris(row, leaf)) +
            '>' +
            isi +
            '</td>'
        );
    };

    const render = (rows) => {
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
                    (leaf) =>
                        '<th class="lm-lt' +
                        (leaf.pin ? ' ' + leaf.pin : '') +
                        '">' +
                        leaf.letter +
                        '</th>',
                )
                .join('') +
            '</tr>';

        const header = barisHeader
            .map((cells, level) => {
                const nomor = '<th class="lm-rn lm-pin-rn" scope="row">' + (level + 1) + '</th>';

                return (
                    '<tr class="lm-h' +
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

        const body = rows.length
            ? rows
                  .map(
                      (row, index) =>
                          '<tr class="lm-row lm-' +
                          row.row_type +
                          '"><th class="lm-rn lm-pin-rn" scope="row">' +
                          (index + 4) +
                          '</th>' +
                          leaves.map((leaf) => sel(leaf, row)).join('') +
                          '</tr>',
                  )
                  .join('')
            : '<tr><td class="lm-empty" colspan="' +
              (leaves.length + 1) +
              '">Belum ada data untuk periode ini.</td></tr>';

        table.style.width = gutter + leaves.reduce((total, leaf) => total + leaf.width, 0) + 'px';
        table.innerHTML =
            colgroup + '<thead>' + letters + header + '</thead><tbody>' + body + '</tbody>';

        root.style.setProperty('--lm-pin-a', gutter + 'px');
        root.style.setProperty('--lm-pin-b', gutter + leaves[0].width + 'px');
        root.style.setProperty('--lm-pin-c', gutter + leaves[0].width + leaves[1].width + 'px');
    };

    const renderPeriode = () => render(barisTerpilih());

    isiPilihan();
    renderPeriode();

    $('lm-bulan').addEventListener('change', renderPeriode);
    $('lm-tahun').addEventListener('change', renderPeriode);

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
            '<style>table{border-collapse:collapse;font:11px Arial,sans-serif;color:#000}td,th{border:1px solid #b7b7b7;padding:2px 5px;vertical-align:middle}.lm-a-r{text-align:right}.lm-a-c{text-align:center}</style>';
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
