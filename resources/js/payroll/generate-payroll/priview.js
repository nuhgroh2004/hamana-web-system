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
    const formatMoney = (value) => {
        const amount = Number(value);
        const options = Number.isInteger(amount)
            ? { maximumFractionDigits: 0 }
            : { minimumFractionDigits: 2, maximumFractionDigits: 2 };

        return amount.toLocaleString('id-ID', options);
    };

    const esc = (v) =>
        String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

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

    const preview = JSON.parse(document.getElementById('gpv-data').textContent);
    const payrollRun = preview.run;
    const mode = preview.mode || 'draft';
    const editable = mode === 'edit';
    const rows = preview.data || [];
    const edits = new Map();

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
        if (editable && row.row_type === 'employee' && leaf.money) {
            const min = leaf.field === 'adjustment_deduction' ? '-9999999999999' : '0';
            const value = Number(nilai ?? 0);

            return (
                '<td class="lm-c lm-a-' +
                leaf.align.charAt(0) +
                '"' +
                attrs +
                bg +
                '><input class="gpv-edit" type="number" readonly min="' +
                min +
                '" max="9999999999999" step="0.01" required value="' +
                (Number.isFinite(value) ? value : 0) +
                '" data-edit-id="' +
                esc(row.id) +
                '" data-edit-field="' +
                esc(leaf.field) +
                '" aria-label="' +
                esc(leaf.title + ' ' + row.nama) +
                '"></td>'
            );
        }

        const isi =
            leaf.money && nilai !== null && nilai !== undefined && nilai !== ''
                ? formatMoney(nilai)
                : nilai === null || nilai === undefined
                  ? ''
                  : esc(nilai);

        const totalAttribute = row.row_type === 'total' && leaf.money
            ? ' data-total-field="' + esc(leaf.field) + '"'
            : '';

        return (
            '<td class="lm-c lm-a-' +
            leaf.align.charAt(0) +
            '"' +
            attrs +
            totalAttribute +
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
        const semuaBaris = rows.length ? rows.concat([totalBaris(rows)]) : [];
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

    const updateTotals = () => {
        const total = totalBaris(rows);
        leaves.forEach((leaf) => {
            if (!leaf.money) {
                return;
            }
            const cell = table.querySelector('[data-total-field="' + leaf.field + '"]');
            if (cell) {
                cell.textContent = formatMoney(total[leaf.field]);
            }
        });
    };

    renderPeriode();

    table.addEventListener('mousedown', (e) => {
        if (e.button !== 0) {
            return;
        }
        if (e.target.closest('.gpv-edit')) {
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
        if (document.activeElement && document.activeElement.matches('.gpv-edit')) {
            return;
        }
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

            const input = el.querySelector('.gpv-edit');
            isi.push(input ? input.value : el.textContent.trim());
        });

        if (isi.length) {
            lines.push(isi.join('\t'));
        }

        e.clipboardData.setData('text/plain', lines.join('\n'));
        e.preventDefault();
    });

    table.addEventListener('dblclick', (e) => {
        if (!editable) {
            return;
        }

        const input = e.target.closest('.gpv-edit') || e.target.closest('td')?.querySelector('.gpv-edit');
        if (!input) {
            return;
        }

        input.readOnly = false;
        input.focus();
        input.select();
    });

    table.addEventListener('focusout', (e) => {
        const input = e.target.closest('.gpv-edit');
        if (input) {
            input.readOnly = true;
        }
    });

    table.addEventListener('input', (e) => {
        const input = e.target.closest('.gpv-edit');
        if (!editable || !input) {
            return;
        }

        const value = input.value === '' ? NaN : Number(input.value);
        if (!Number.isFinite(value) || !input.checkValidity()) {
            return;
        }

        const id = Number(input.dataset.editId);
        const row = rows.find((item) => Number(item.id) === id);
        if (!row) {
            return;
        }

        const field = input.dataset.editField;
        row[field] = value;
        edits.set(id, { ...edits.get(id), id, [field]: value });
        updateTotals();
    });

    $('gpv-cari').addEventListener('input', renderPeriode);

    const saveButton = $('gpv-simpan');
    if (saveButton) {
        saveButton.addEventListener('click', async () => {
        if (!rows.length) {
            window.Alert?.error('Tidak ada data karyawan untuk disimpan.', 'Gagal menyimpan');
            return;
        }

        if (editable && table.querySelector('.gpv-edit:invalid')) {
            table.querySelector('.gpv-edit:invalid').focus();
            window.Alert.error('Periksa nilai yang dimasukkan sebelum menyimpan.', 'Nilai belum valid');
            return;
        }

        if (editable && !edits.size) {
            window.Alert.error('Belum ada perubahan untuk disimpan.', 'Tidak ada perubahan');
            return;
        }

        const confirmed = await window.Alert.confirm({
            title: editable ? 'Simpan perubahan payroll?' : 'Simpan Payroll?',
            message: editable
                ? 'Perubahan akan memperbarui nilai payroll dan slip gaji periode ini.'
                : 'Data preview payroll akan disimpan.',
            yes: editable ? 'Ya, simpan perubahan' : 'Ya, simpan',
            no: 'Batal',
        });
        if (!confirmed) {
            return;
        }

        const button = saveButton;
        const label = $('gpv-simpan-label');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        let redirecting = false;
        button.disabled = true;
        if (label) {
            label.textContent = 'Menyimpan...';
        }
        try {
            const response = await fetch(
                editable
                    ? '/api/generate-payroll/' + payrollRun.id + '/items'
                    : '/api/generate-payroll/' + payrollRun.id + '/save',
                {
                method: editable ? 'PUT' : 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    ...(editable ? { 'Content-Type': 'application/json' } : {}),
                    'X-CSRF-TOKEN': csrf,
                },
                ...(editable ? { body: JSON.stringify({ items: Array.from(edits.values()) }) } : {}),
            });
            const result = await response.json();

            if (!response.ok) {
                const validationMessage = Object.values(result.errors || {}).flat()[0];
                throw new Error(validationMessage || result.message || 'Payroll gagal disimpan.');
            }
            if (!result.redirect_url) {
                throw new Error('Server tidak mengembalikan alamat setelah payroll disimpan.');
            }

            if (window.Alert?.success) {
                await window.Alert.success(
                    editable ? 'Perubahan payroll berhasil disimpan.' : 'Data payroll berhasil disimpan.',
                    'Berhasil',
                );
            }
            redirecting = true;
            window.location.href = result.redirect_url;
        } catch (error) {
            window.Alert.error(error.message || 'Payroll gagal disimpan.', 'Gagal menyimpan');
        } finally {
            if (!redirecting) {
                button.disabled = false;
                if (label) {
                    label.textContent = editable ? 'Simpan Perubahan' : 'Simpan';
                }
            }
        }
        });
    }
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
