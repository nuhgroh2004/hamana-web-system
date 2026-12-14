const initGeneratePayrollPriviewRoots = new WeakSet();

function initGeneratePayrollPriview() {
    const root = document.getElementById('payroll-generate-payroll-priview');

    if (!root || initGeneratePayrollPriviewRoots.has(root)) {
        return;
    }

    initGeneratePayrollPriviewRoots.add(root);

    const $ = (id) => document.getElementById(id);

    // Warna sel diambil langsung dari Book1.xlsx (Sheet5 header #84e291, baris total #FFC000).
    const FILL = {
        hijau: '#84e291',
        oranye: '#FFC000',
    };

    const esc = (v) =>
        String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');

    const kolom = (field, title, width, opsi = {}) => ({
        field,
        title,
        width,
        align: opsi.align || 'left',
        money: opsi.money || false,
        bg: opsi.bg || 'hijau',
        total: opsi.total !== false,
    });

    const uang = (field, title, width = 140) =>
        kolom(field, title, width, { align: 'right', money: true });

    const columns = [
        kolom('nama_nik', 'Nama &amp; NIK', 240),
        uang('basic_salary', 'Basic Salary'),
        uang('keahlian', 'Keahlian'),
        uang('jabatan', 'Jabatan'),
        uang('eksternal_pr_allowance', 'Eksternal PR Allowance', 155),
        uang('transport', 'Transport'),
        uang('performance', 'Performance'),
        uang('lunch', 'Lunch'),
        uang('overtime', 'Overtime'),
        uang('add_job', 'Add Job'),
        uang('rapel', 'Rapel'),
        uang('thr', 'THR'),
        uang('bonus', 'Bonus'),
        uang('project', 'Project'),
        uang('kompensasi', 'Kompensasi'),
        uang('others', 'Others'),
        uang('jkk', 'JKK'),
        uang('jkm', 'JKM'),
        uang('jht', 'JHT'),
        uang('jp', 'JP'),
        uang('reguler', 'Reguler'),
        uang('jkk_c', 'JKK C'),
        uang('jkm_c', 'JKM C'),
        uang('jht_c', 'JHT C'),
        uang('jht_e', 'JHT E'),
        uang('jp_c', 'JP C'),
        uang('jp_e', 'JP E'),
        uang('reguler_c', 'Reguler C'),
        uang('reguler_e', 'Reguler E'),
        uang('dependent_1', 'Dependent 1'),
        uang('dependent_2', 'Dependent 2'),
        uang('dependent_3', 'Dependent 3'),
        uang('overholiday', 'Overholiday'),
        uang('pinjaman', 'Pinjaman'),
        uang('simpanan_koperasi', 'Simpanan Koperasi', 150),
        uang('adjustment_proporsional', 'Adjustment Proporsional', 160),
        uang('adjustment_deduction', 'Adjustment Deduction / Penambahan', 180),
    ];

    const leaves = columns.map((node, index) => ({
        ...node,
        index,
        letter: hurufKolom(index + 1),
        // Hanya kolom A yang di-pin saat scroll horizontal sesuai Sheet5.
        pin: index === 0 ? 'lm-pin-a' : '',
    }));

    const karyawanDb = (() => {
        const el = document.getElementById('gpv-karyawan');

        return el ? JSON.parse(el.textContent) : [];
    })();

    const rows = karyawanDb.map((orang, index) => ({
        row_type: 'employee',
        no: index + 1,
        nik: orang.nik,
        nama: orang.nama,
    }));

    const jumlah = (list, field) =>
        list.reduce((total, row) => total + (Number(row[field]) || 0), 0);

    const totalBaris = (list) => {
        const row = { row_type: 'total', nama: 'Total' };

        leaves.forEach((leaf) => {
            if (leaf.money && leaf.total) {
                row[leaf.field] = jumlah(list, leaf.field);
            }
        });

        return row;
    };

    const semuaBaris = rows.length ? rows.concat([totalBaris(rows)]) : [];

    const table = $('gpv-table');
    const gutter = 30;

    const gayaLatar = (warna) => (warna ? ' style="background:' + FILL[warna] + '"' : '');

    const latarBaris = (row) => (row.row_type === 'total' ? 'oranye' : '');

    const isiKolomA = (row) => {
        if (row.row_type === 'total') {
            return esc(row.nama);
        }

        return (
            '<div>' +
            esc(row.nama) +
            '</div><div class="gpv-sub">' +
            esc(row.nik) +
            ' &middot; ' +
            row.no +
            '.</div>'
        );
    };

    const sel = (leaf, row, attrs = '') => {
        const bg = gayaLatar(latarBaris(row));

        if (leaf.field === 'nama_nik') {
            return (
                '<td class="lm-c lm-a-l ' +
                leaf.pin +
                '"' +
                attrs +
                bg +
                '>' +
                isiKolomA(row) +
                '</td>'
            );
        }

        const nilai = row[leaf.field];
        const isi =
            leaf.money && nilai !== null && nilai !== undefined && nilai !== ''
                ? Number(nilai).toLocaleString('id-ID')
                : nilai === null || nilai === undefined
                  ? ''
                  : esc(nilai);

        return (
            '<td class="lm-c lm-a-' +
            leaf.align.charAt(0) +
            '"' +
            attrs +
            bg +
            '>' +
            isi +
            '</td>'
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
        table.querySelectorAll('td, th').forEach((el) => {
            el.classList.toggle('lm-sel', dipilih(el));
        });
    };

    const render = (list, kosong = 'Belum ada data karyawan.') => {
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

        const header =
            '<tr class="lm-h1" data-row="1"><th class="lm-rn lm-pin-rn" scope="row" data-row="1">1</th>' +
            leaves
                .map(
                    (leaf) =>
                        '<th class="lm-hd' +
                        (leaf.pin ? ' ' + leaf.pin : '') +
                        '" data-cs="' +
                        leaf.index +
                        '" data-ce="' +
                        leaf.index +
                        '" data-rs="1" data-re="1"' +
                        gayaLatar(leaf.bg) +
                        '>' +
                        leaf.title +
                        '</th>',
                )
                .join('') +
            '</tr>';

        const atribut = (leaf, nomor) => ' data-r="' + nomor + '" data-c="' + leaf.index + '"';

        const body = list.length
            ? list
                  .map((row, index) => {
                      const nomor = index + 2;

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
                          leaves.map((leaf) => sel(leaf, row, atribut(leaf, nomor))).join('') +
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
    };

    const renderPeriode = () => {
        const kunci = $('gpv-cari').value.trim().toLowerCase();
        const tampil = semuaBaris.filter(
            (row) =>
                row.row_type === 'total' ||
                !kunci ||
                String(row.nik ?? '')
                    .toLowerCase()
                    .includes(kunci) ||
                String(row.nama ?? '')
                    .toLowerCase()
                    .includes(kunci),
        );

        const hanyaKaryawan = tampil.filter((row) => row.row_type === 'employee');

        render(
            hanyaKaryawan.length ? tampil : [],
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

    $('gpv-cari').addEventListener('input', renderPeriode);

    $('gpv-simpan').addEventListener('click', () => {
        if (!window.Alert || typeof window.Alert.save !== 'function') {
            window.location.href = '/modul/generate-payroll';
            return;
        }

        window.Alert.save({
            title: 'Simpan Payroll?',
            message: 'Data preview payroll akan disimpan.',
            yes: 'Ya, Simpan',
            no: 'Batal',
        }).then((ok) => {
            if (!ok) {
                return;
            }

            if (!rows.length) {
                window.Alert.error('Tidak ada data karyawan untuk disimpan.', 'Gagal menyimpan');
                return;
            }

            window.Alert.success('Data payroll berhasil disimpan.', 'Berhasil').then(() => {
                window.location.href = '/modul/generate-payroll';
            });
        });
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
    document.addEventListener('DOMContentLoaded', initGeneratePayrollPriview);
} else {
    initGeneratePayrollPriview();
}

document.addEventListener('livewire:navigated', initGeneratePayrollPriview);
