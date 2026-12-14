import { TabulatorFull as Tabulator } from 'tabulator-tables';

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

    const rupiah = (cell) => {
        const nilai = cell.getValue();

        return nilai === null || nilai === undefined || nilai === ''
            ? ''
            : Number(nilai).toLocaleString('id-ID');
    };

    const uang = (field, title, width) => ({
        title,
        field,
        width,
        hozAlign: 'right',
        headerHozAlign: 'center',
        formatter: rupiah,
        formatterHtmlOutput: (cell) => {
            const nilai = cell.getValue();

            return nilai === null || nilai === undefined ? '' : nilai;
        },
    });

    const teks = (field, title, width, align = 'left') => ({
        title,
        field,
        width,
        hozAlign: align,
        headerHozAlign: 'center',
    });

    const columns = [
        teks('no', 'No', 64, 'center'),
        teks('nik', 'NIK', 112),
        teks('nama', 'Nama', 170),
        teks('tgl_masuk', 'Tanggal Bergabung', 128, 'center'),
        teks('tgl_keluar', 'Tanggal Keluar', 120, 'center'),
        teks('group', 'GROUP', 92, 'center'),
        teks('status_kawin', 'Setatus Perkawinan', 146),
        teks('status_pajak', 'Setatus Perpajakkan', 146),
        teks('npwp', 'NPWP', 168),
        teks('work_days', 'Works Days', 100, 'right'),
        uang('basic_salary', 'Basic Salaray', 142),
        {
            title: 'ALLOWANCE',
            columns: [
                {
                    title: 'FIXED',
                    columns: [
                        uang('allowance_fixed_profesional', 'Profesional', 132),
                        uang('allowance_fixed_position', 'Position', 116),
                        uang('allowance_fixed_eksternal', 'Eksternal PR Allowance', 172),
                        uang('allowance_fixed_subtotal', 'Sub Total', 122),
                    ],
                },
            ],
        },
        uang('fixed_salary', 'Fixed Salary', 138),
        uang('adjustment_proporsional', 'Adjusment Proportional Salary', 196),
        uang('fixed_salary_after', 'Fixed Salary Setelah Adjustment', 200),
        {
            title: 'ALLOWANCE',
            columns: [
                {
                    title: 'VARIABLE',
                    columns: [
                        uang('variable_transport', 'Transport', 112),
                        uang('variable_performance', 'Performance', 122),
                        uang('variable_lunch', 'Lunch', 96),
                        uang('variable_overtime', 'Overtime', 104),
                        uang('variable_rapel', 'Rapel', 94),
                        uang('variable_thr', 'THR', 88),
                        uang('variable_project', 'Project', 100),
                        uang('variable_add_job', 'ADD JOB', 100),
                        uang('variable_bonus', 'Bonus', 94),
                        uang('variable_kompensasi', 'Kompensasi', 112),
                        uang('variable_others', 'Others', 96),
                        uang('variable_subtotal', 'Sub Total', 112),
                    ],
                },
            ],
        },
        {
            title: 'ALLOWANCE',
            columns: [
                {
                    title: 'OTHERS',
                    columns: [
                        uang('others_jkk', 'JKK (0.89%)', 112),
                        uang('others_jkk_2', 'JKK (0.89%)', 112),
                        uang('others_jht', 'JHT (3,7%)', 112),
                        uang('others_jp', 'JP (2%)', 100),
                        uang('others_jp_2', 'JP (2%)', 100),
                        uang('others_subtotal', 'Sub Total', 112),
                    ],
                },
            ],
        },
        uang('gross_salary', 'GROSS SALARY', 142),
        {
            title: 'DEDUCTION',
            columns: [
                { title: 'JKK', columns: [uang('ded_jkk', '0,89%', 86)] },
                { title: 'JKM', columns: [uang('ded_jkm', '0,30%', 86)] },
                { title: 'JHT', columns: [uang('ded_jht', '3,70%', 86)] },
                { title: 'JHT E', columns: [uang('ded_jht_e', '2,00%', 86)] },
                uang('ded_jht_total', 'total', 92),
                { title: 'JP', columns: [uang('ded_jp', '2,00%', 86)] },
                { title: 'JP E', columns: [uang('ded_jp_e', '1,00%', 86)] },
                uang('ded_jp_total', 'total', 92),
                { title: 'BPJS', columns: [uang('ded_bpjs', '4,00%', 86)] },
                { title: 'BPJS E', columns: [uang('ded_bpjs_e', '1,00%', 86)] },
                uang('ded_bpjs_total', 'total', 92),
                { title: 'BPJS - Add 1', columns: [uang('ded_bpjs_add1', '1,00%', 96)] },
                { title: 'BPJS - Add 2', columns: [uang('ded_bpjs_add2', '1,00%', 96)] },
                { title: 'BPJS - Add 3', columns: [uang('ded_bpjs_add3', '1,00%', 96)] },
                uang('ded_adjustment', 'Adjustmen Deduction', 166),
                teks('ded_ket', 'Keterangan Adjustment Deduction', 230),
            ],
        },
        uang('sub_total', 'Sub Total', 128),
        uang('take_home_pay', 'Take Home Pay', 148),
        {
            title: '',
            field: 'spacer',
            width: 48,
            hozAlign: 'center',
            headerSort: false,
            resizable: false,
        },
        {
            title: 'TUNJANGAN BPJS',
            columns: [
                teks('group_be', 'GROUP', 92, 'center'),
                uang('group_jumlah', 'Jumlah Karyawan', 138),
                uang('group_total_gross', 'Total Gross', 138),
                uang('group_total_bpjs_tk_p', 'Total BPJS TK(P)', 152),
                uang('group_total_bpjs_kes_p', 'Total BPJS KES (P)', 166),
                uang('group_thr', 'THR', 100),
                uang('group_total_bpjs_tk_e', 'Total BPJS TK (E)', 152),
                uang('group_total_bpjs_kes_e', 'Total BPJS Kesehatan (E)', 186),
            ],
        },
    ];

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
                row_type: 'total',
                no: 'Selisih',
                group_be: '',
                group_jumlah: null,
                group_total_gross: null,
                group_total_bpjs_tk_p: null,
                group_total_bpjs_kes_p: null,
                group_thr: null,
                group_total_bpjs_tk_e: null,
                group_total_bpjs_kes_e: null,
            },
        ]);
    };

    const DATA = {
        '2026-10': periode(10, 2026, 4600000),
        '2026-11': periode(11, 2026, 4800000),
        '2026-12': periode(12, 2026, 5000000),
    };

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

    const info = (rows) => {
        const bulan = BULAN[Number($('lm-bulan').value) - 1];
        const tahun = $('lm-tahun').value;
        const karyawanContoh = rows.filter((row) => row.row_type === 'employee').length;

        $('lm-info').textContent = karyawanContoh
            ? karyawanContoh + ' karyawan contoh, ' + bulan + ' ' + tahun + '.'
            : 'Belum ada data contoh untuk ' + bulan + ' ' + tahun + '.';
    };

    isiPilihan();

    const table = new Tabulator($('lm-grid'), {
        data: barisTerpilih(),
        columns,
        layout: 'fitData',
        maxHeight: 'min(70vh, 760px)',
        renderHorizontal: 'virtual',
        columnDefaults: { headerSort: false, headerWordWrap: true },
        headerVertAlign: 'middle',
        rowHeader: {
            title: '',
            width: 44,
            frozen: true,
            headerSort: false,
            resizable: false,
            hozAlign: 'center',
            formatter: 'rownum',
        },
        selectableRange: true,
        selectableRangeRows: true,
        selectableRangeAutoFocus: false,
        clipboard: 'copy',
        clipboardCopyStyled: true,
        placeholder: 'Belum ada data untuk periode ini.',
        rowFormatter: (row) => {
            const type = row.getData().row_type;

            if (type === 'summary' || type === 'total') {
                row.getElement().classList.add('lm-' + type);
            }
        },
    });

    info(barisTerpilih());

    $('lm-bulan').addEventListener('change', () => {
        const rows = barisTerpilih();

        table.setData(rows);
        info(rows);
    });

    $('lm-tahun').addEventListener('change', () => {
        const rows = barisTerpilih();

        table.setData(rows);
        info(rows);
    });

    $('lm-download').addEventListener('click', () => {
        const bulan = BULAN[Number($('lm-bulan').value) - 1];
        const nama = 'Laporan-Master-' + bulan + '-' + $('lm-tahun').value + '.xls';

        // shortcut: ekspor .xls berbasis HTML; Excel bisa menampilkan peringatan format. Ganti ke XLSX server-side saat data asli sudah tersedia.
        const html = '<html><head><meta charset="utf-8"></head><body>' + table.getHtml(false, true) + '</body></html>';
        const tautan = document.createElement('a');

        tautan.href = URL.createObjectURL(new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' }));
        tautan.download = nama;
        document.body.appendChild(tautan);
        tautan.click();
        tautan.remove();
        URL.revokeObjectURL(tautan.href);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLaporanMaster);
} else {
    initLaporanMaster();
}

document.addEventListener('livewire:navigated', initLaporanMaster);
