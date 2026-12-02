import { TabulatorFull as Tabulator } from 'tabulator-tables';
import { publishMissing } from '../sage-missing';

const COLS = 14;
const MIN_ROWS = 500;
const LETTERS = 'ABCDEFGHIJKLMN'.split('');
// Header tabel dimulai dari kolom B sampai I.
const HEAD_FIELDS = ['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8'];
const HEAD_ROW = ['', 'No', 'Kode Sage', 'Nama Part', 'Kode Drawing', 'Qty/ Unit', 'Uom', 'Line', 'Vendor', '', '', '', '', ''];
const WIDTHS = [50, 60, 140, 260, 150, 90, 80, 140, 180, 100, 100, 100, 100, 100];
const initialized = new WeakSet();

function blankRow() {
    return Array(COLS).fill('');
}

function isEmptyRow(row) {
    return row.every(function (value) {
        return String(value == null ? '' : value).trim() === '';
    });
}

function normaliseRow(row) {
    var out = blankRow();

    for (var i = 0; i < COLS; i++) {
        var value = Array.isArray(row) ? row[i] : row && row['c' + i];
        out[i] = value == null ? '' : String(value);
    }

    return out;
}

function defaultRows() {
    var rows = [blankRow(), HEAD_ROW.slice()];

    while (rows.length < MIN_ROWS) {
        rows.push(blankRow());
    }

    return rows;
}

function initialRows(saved) {
    var rows = Array.isArray(saved) ? saved.map(normaliseRow) : defaultRows();

    if (rows.length < 2) {
        rows = defaultRows();
    }

    if (!isEmptyRow(rows[rows.length - 1])) {
        rows.push(blankRow());
    }

    while (rows.length < MIN_ROWS) {
        rows.push(blankRow());
    }

    return rows;
}

function toObject(row, index) {
    var out = { _row: index + 1 };

    for (var i = 0; i < COLS; i++) {
        out['c' + i] = row[i];
    }

    return out;
}

function readSheet(root) {
    try {
        return JSON.parse(root.dataset.sheet || 'null');
    } catch (e) {
        return null;
    }
}

function initBomPr() {
    document.querySelectorAll('#bom-pr').forEach(function (root) {
        if (initialized.has(root)) {
            return;
        }

        initialized.add(root);
        setupBomPr(root);
    });
}

function setupBomPr(root) {
    var grid = root.querySelector('#bom-pr-grid');
    var status = root.querySelector('#bom-pr-status');
    var api = root.dataset.api;
    var unitsApi = root.dataset.unitsApi;
    var saved = readSheet(root);
    var heights = Object.assign({}, (saved && saved.heights) || {});
    var widths = Object.assign({}, (saved && saved.widths) || {});
    var dirty = false;
    var ready = false;
    var leaving = false;
    var pendingSave = null;
    var lastCell = null;
    var undoBtn = root.querySelector('#bom-pr-undo');
    var redoBtn = root.querySelector('#bom-pr-redo');
    var saveBtn = root.querySelector('#bom-pr-save');
    var undoStack = [];
    var redoStack = [];
    var bulk = false;
    var revision = 0;
    var saveTimer = null;
    // null = Sage belum dibaca / gagal; Set = item yang ditemukan di Sage.
    var knownItems = null;
    // Kode yang sudah dicek dan tidak ada di Sage, agar tidak ditanya berulang.
    var unknownItems = new Set();
    // Nama part + Uom terakhir dari Sage per kode, untuk sinkron kolom D dan G.
    var itemInfo = new Map();
    var missScope = (String(api).match(/customers\/(\d+)\/sheet/) || [])[1] || '';
    var missTimer = null;

    if (!grid || !api) {
        return;
    }

    var columns = LETTERS.map(function (letter, i) {
        var field = 'c' + i;

        return {
            title: letter,
            field: field,
            width: Number(widths[field]) || WIDTHS[i],
            minWidth: 40,
            resizable: 'header',
            headerSort: false,
            headerHozAlign: 'center',
            editor: 'input',
            // Saat editor terbuka (klik-ganda / Enter) isinya langsung terpilih,
            // jadi mengetik mengganti nilai lama tanpa perlu menghapus dulu.
            editorParams: { selectContents: true },
        };
    });

    var table = new Tabulator(grid, {
        data: initialRows(saved && saved.rows).map(toObject),
        columns: columns,
        rowHeader: {
            formatter: 'rownum',
            headerSort: false,
            hozAlign: 'center',
            resizable: false,
            frozen: true,
            width: 50,
        },
        layout: 'fitData',
        height: '100%',
        minHeight: 320,
        // Baris 1 dan 2 (judul + header) tetap terlihat saat sheet di-scroll.
        frozenRows: 2,
        resizableRows: true,
        resizableRowGuide: true,
        selectableRange: true,
        selectableRangeColumns: true,
        selectableRangeRows: true,
        selectableRangeClearCells: true,
        clipboard: true,
        clipboardCopyStyled: false,
        clipboardPasteParser: 'range',
        clipboardPasteAction: 'range',
        // Edit lewat klik-ganda seperti Excel. Klik tunggal hanya memilih sel/blok;
        // kalau editor terbuka saat drag dimulai, Tabulator tidak mau melebarkan blok.
        editTriggerEvent: 'dblclick',
        rowFormatter: function (row) {
            var data = row.getData();
            var meta = data._row;
            var isHead = meta === 2;
            var key = itemKey(data.c2);
            // Kode yang tidak ada di Sage 300 ditandai merah di kolom C, D, dan G.
            // Kode kosong / baris judul-header tidak diwarnai.
            var miss = knownItems !== null && !(meta != null && meta <= 2) && key !== '' && !knownItems.has(key);

            row.getCells().forEach(function (cell) {
                var field = cell.getField();
                var el = cell.getElement();

                if (HEAD_FIELDS.indexOf(field) > -1) {
                    el.classList.toggle('bom-pr-head', isHead);
                }

                el.classList.toggle('bom-miss', miss && (field === 'c2' || field === 'c3' || field === 'c6'));
            });
        },
    });

    function itemKey(value) {
        return String(value == null ? '' : value).trim().toUpperCase();
    }

    function rowKey(row) {
        var data = row.getData();

        // Baris 1 dan 2 adalah judul/header, bukan kode item.
        return data._row != null && data._row <= 2 ? '' : itemKey(data.c2);
    }

    // Bagikan kode yang tidak ada di Sage supaya PR List ikut merah tanpa muat ulang.
    // Nomor baris memakai urutan per vendor, sama dengan urutan sheet PR.
    function publishMissingItems() {
        if (knownItems === null) {
            return;
        }

        var codes = [];
        var lines = [];
        var entries = [];
        var groups = new Map();
        var line = 0;

        table.getRows().forEach(function (row) {
            var data = row.getData();

            if (data._row == null || data._row <= 2) {
                return;
            }

            var vendor = String(data.c8 == null ? '' : data.c8).trim().toLowerCase();

            if (vendor === '') {
                return;
            }

            if (!groups.has(vendor)) {
                groups.set(vendor, []);
            }

            groups.get(vendor).push(row);
        });

        groups.forEach(function (rows) {
            rows.forEach(function (row) {
                line++;

                var key = rowKey(row);
                var data = row.getData();

                if (key !== '') {
                    // Kode + Uom per baris supaya sheet PR ikut berubah.
                    entries.push([line, key, String(data.c6 == null ? '' : data.c6).trim()]);
                }

                if (key !== '' && !knownItems.has(key)) {
                    if (codes.indexOf(key) === -1) {
                        codes.push(key);
                    }

                    lines.push(line);
                }
            });
        });

        publishMissing(missScope, codes, lines, entries);
    }

    function scheduleMissing() {
        clearTimeout(missTimer);

        missTimer = setTimeout(function () {
            publishMissingItems();
            checkNewItems();
        }, 300);
    }

    // Item kolom C mulai baris 3 -> STOCKUNIT Sage 300 di kolom G.
    function fillUnits() {
        if (!unitsApi) {
            return;
        }

        var seen = {};
        var items = [];

        table.getRows().forEach(function (row) {
            var key = rowKey(row);

            if (key !== '' && !seen[key]) {
                seen[key] = true;
                items.push(key);
            }
        });

        if (!items.length) {
            return;
        }

        window.axios
            .post(unitsApi, { items: items })
            .then(function (response) {
                var units = (response.data && response.data.units) || {};
                var names = (response.data && response.data.names) || {};
                var known = new Set();
                var changed = false;

                bulk = true;
                table.blockRedraw();

                table.getRows().forEach(function (row) {
                    var key = rowKey(row);

                    if (key === '') {
                        return;
                    }

                    if (!Object.prototype.hasOwnProperty.call(units, key)) {
                        return;
                    }

                    known.add(key);

                    var name = names[key] == null ? '' : String(names[key]);

                    // Nama part hanya ditimpa kalau Sage punya DESC-nya.
                    if (name !== '' && String(row.getData().c3 == null ? '' : row.getData().c3) !== name) {
                        row.getCell('c3').setValue(name);
                        changed = true;
                    }

                    var next = units[key] == null ? '' : String(units[key]);

                    itemInfo.set(key, { name: name, unit: next });

                    if (String(row.getData().c6 == null ? '' : row.getData().c6) !== next) {
                        row.getCell('c6').setValue(next);
                        changed = true;
                    }
                });

                table.restoreRedraw();
                bulk = false;

                knownItems = known;

                // Kode yang tidak dikembalikan Sage saat muat sudah divalidasi.
                items.forEach(function (key) {
                    if (!known.has(key)) {
                        unknownItems.add(key);
                    }
                });

                publishMissingItems();
                table.getRows().forEach(function (row) {
                    row.reformat();
                });

                if (changed) {
                    markDirty();
                }
            })
            .catch(function (error) {
                var body = error && error.response && error.response.data;
                var message = body && body.message ? body.message : 'Tidak bisa menghubungi Sage 300. Satuan tidak diisi.';

                window.Alert.error(message);
            });
    }

    // Kode baru yang diketik belum ada di hasil muat, jadi tanya Sage sekali
    // supaya kode yang sebenarnya valid tidak tetap merah sampai muat ulang.
    function checkNewItems() {
        if (!unitsApi || knownItems === null) {
            return;
        }

        var seen = {};
        var items = [];

        table.getRows().forEach(function (row) {
            var key = rowKey(row);

            if (key !== '' && !knownItems.has(key) && !unknownItems.has(key) && !seen[key]) {
                seen[key] = true;
                items.push(key);
            }
        });

        if (!items.length) {
            return;
        }

        window.axios
            .post(unitsApi, { items: items })
            .then(function (response) {
                var units = (response.data && response.data.units) || {};
                var names = (response.data && response.data.names) || {};

                items.forEach(function (key) {
                    if (Object.prototype.hasOwnProperty.call(units, key)) {
                        knownItems.add(key);
                        itemInfo.set(key, {
                            name: names[key] == null ? '' : String(names[key]),
                            unit: units[key] == null ? '' : String(units[key]),
                        });
                    } else {
                        unknownItems.add(key);
                    }
                });

                // Isi Nama Part + Uom untuk baris yang memakai kode yang baru dicek.
                table.getRows().forEach(function (row) {
                    var key = rowKey(row);

                    if (key !== '' && items.indexOf(key) > -1 && itemInfo.has(key)) {
                        applyInfo(row, itemInfo.get(key));
                    }
                });

                table.getRows().forEach(function (row) {
                    row.reformat();
                });
                publishMissingItems();
            })
            .catch(function () {
                // Gagal cek: kode tetap merah sampai dicoba lagi.
            });
    }

    // Tulis Nama Part (D) + Uom (G) dari Sage ke baris tanpa memicu undo/simpan ganda.
    function applyInfo(row, info) {
        var name = info.name == null ? '' : String(info.name);
        var unit = info.unit == null ? '' : String(info.unit);
        var data = row.getData();
        var wasBulk = bulk;
        var changed = false;

        bulk = true;

        // Nama part hanya ditimpa kalau Sage punya DESC-nya.
        if (name !== '' && String(data.c3 == null ? '' : data.c3) !== name) {
            row.getCell('c3').setValue(name);
            changed = true;
        }

        if (String(data.c6 == null ? '' : data.c6) !== unit) {
            row.getCell('c6').setValue(unit);
            changed = true;
        }

        bulk = wasBulk;

        if (changed) {
            row.reformat();
            markDirty();
            scheduleMissing();
        }
    }

    // Kolom C berubah: D dan G mengikuti kode Sage yang baru.
    function syncCode(row) {
        var key = rowKey(row);

        if (key === '') {
            return;
        }

        if (itemInfo.has(key)) {
            applyInfo(row, itemInfo.get(key));
        } else {
            scheduleMissing();
        }
    }

    function setStatus(text, state) {
        if (!status) {
            return;
        }

        status.textContent = text;
        status.classList.toggle('dirty', state === 'dirty');
        status.classList.toggle('saving', state === 'saving');
    }

    function markDirty() {
        if (!ready) {
            return;
        }

        dirty = true;
        revision++;
        setStatus('Belum disimpan', 'dirty');
        scheduleSave();
    }

    function scheduleSave() {
        clearTimeout(saveTimer);

        saveTimer = setTimeout(function () {
            saveTimer = null;

            if (!dirty) {
                return;
            }

            // Jangan simpan saat masih mengetik di sel; tunggu edit selesai.
            if (table.modules.edit && table.modules.edit.currentCell) {
                scheduleSave();
                return;
            }

            save().catch(function () {});
        }, 1500);
    }

    function syncButtons() {
        if (undoBtn) {
            undoBtn.disabled = !undoStack.length;
        }

        if (redoBtn) {
            redoBtn.disabled = !redoStack.length;
        }
    }

    // Simpan posisi baris + kolom, bukan komponen sel: Tabulator menghapus
    // sel saat redraw/scroll sehingga komponen lama tidak bisa dipakai lagi.
    function record(edits) {
        var plain = edits.map(function (edit) {
            return {
                row: edit.cell.getRow().getPosition(),
                field: edit.cell.getColumn().getField(),
                from: edit.from,
                to: edit.to,
            };
        });

        if (!plain.length) {
            return;
        }

        undoStack.push(plain);
        redoStack.length = 0;

        if (undoStack.length > 200) {
            undoStack.shift();
        }

        syncButtons();
    }

    function reformatRows(edits) {
        var rows = new Set();

        edits.forEach(function (edit) {
            rows.add(edit.cell.getRow());
        });

        rows.forEach(function (row) {
            row.reformat();
        });
    }

    function applyEdits(edits, key) {
        bulk = true;
        table.blockRedraw();

        edits.forEach(function (edit) {
            var row = table.getRowFromPosition(edit.row);
            var cell = row && edit.field ? row.getCell(edit.field) : null;

            if (cell) {
                cell.setValue(edit[key]);
            }
        });

        table.restoreRedraw();
        bulk = false;

        edits.forEach(function (edit) {
            var row = table.getRowFromPosition(edit.row);

            if (row) {
                if (edit.field === 'c2') {
                    syncCode(row);
                }

                row.reformat();
            }
        });

        markDirty();
        ensureBottomBlank();
        syncButtons();
    }

    function undo() {
        var edits = undoStack.pop();

        if (!edits) {
            return;
        }

        redoStack.push(edits);
        applyEdits(edits, 'from');
    }

    function redo() {
        var edits = redoStack.pop();

        if (!edits) {
            return;
        }

        undoStack.push(edits);
        applyEdits(edits, 'to');
    }

    function payload() {
        var rows = table.getData().map(function (row) {
            return LETTERS.map(function (_, i) {
                var value = row['c' + i];

                return value == null ? '' : String(value);
            });
        });

        // Buang baris kosong di bawah, lalu sisakan satu baris kosong terakhir.
        while (rows.length > 2 && isEmptyRow(rows[rows.length - 1])) {
            rows.pop();
        }

        if (rows.length < 3 || !isEmptyRow(rows[rows.length - 1])) {
            rows.push(blankRow());
        }

        var sizes = {};

        LETTERS.forEach(function (_, i) {
            var column = table.getColumn('c' + i);

            sizes['c' + i] = column ? Math.round(column.getWidth()) : WIDTHS[i];
        });

        return {
            rows: rows,
            widths: sizes,
            heights: Object.assign({}, heights),
        };
    }

    function ensureBottomBlank() {
        var rows = table.getRows();
        var last = rows[rows.length - 1];

        if (!last) {
            return;
        }

        var data = last.getData();
        var empty = LETTERS.every(function (_, i) {
            var value = data['c' + i];

            return String(value == null ? '' : value).trim() === '';
        });

        if (!empty) {
            table.addRow({}, false);
        }
    }

    function splitClipboard(text) {
        var lines = text.replace(/\r\n?/g, '\n').split('\n');

        while (lines.length && lines[lines.length - 1] === '') {
            lines.pop();
        }

        return lines.map(function (line) {
            return line.split('\t');
        });
    }

    function writeMatrix(matrix, startRow, startCol) {
        var edits = [];

        bulk = true;
        table.blockRedraw();

        matrix.forEach(function (line, r) {
            var row = table.getRowFromPosition(startRow + r);

            if (!row) {
                return;
            }

            line.forEach(function (value, c) {
                var index = startCol + c;
                var cell = index < COLS ? row.getCell('c' + index) : null;

                if (!cell) {
                    return;
                }

                var from = cell.getValue();
                var next = value == null ? '' : String(value);

                if (from !== next) {
                    cell.setValue(next);
                    edits.push({ cell: cell, from: from, to: next });
                }
            });
        });

        table.restoreRedraw();
        bulk = false;

        // Kolom C yang ikut ter-paste juga menyegarkan Nama Part + Uom.
        edits.forEach(function (edit) {
            if (edit.cell.getColumn().getField() === 'c2') {
                syncCode(edit.cell.getRow());
            }
        });

        reformatRows(edits);
        record(edits);
        markDirty();
        ensureBottomBlank();
    }

    function applyPaste(matrix) {
        var range = table.modules.selectRange && table.modules.selectRange.activeRange;
        var start = range ? range.getBounds().start : null;
        var cell = start ? start.getComponent() : lastCell;

        if (!cell || !cell.getColumn().getField()) {
            return;
        }

        var startRow = cell.getRow().getPosition();
        var startCol = Number(cell.getColumn().getField().slice(1));
        var missing = startRow + matrix.length - 1 - table.getRows().length;

        if (missing > 0) {
            var extra = [];

            for (var i = 0; i < missing; i++) {
                extra.push({});
            }

            table.addData(extra).then(function () {
                writeMatrix(matrix, startRow, startCol);
            });

            return;
        }

        writeMatrix(matrix, startRow, startCol);
    }

    function save() {
        if (pendingSave) {
            return pendingSave;
        }

        var rev = revision;

        setStatus('Menyimpan...', 'saving');

        pendingSave = window.axios
            .put(api, { sheet: payload() })
            .then(function () {
                // Ada edit baru selama menyimpan: jangan tandai bersih.
                if (revision === rev) {
                    dirty = false;
                    setStatus('Tersimpan', '');
                } else {
                    scheduleSave();
                }
            })
            .catch(function (error) {
                dirty = true;
                setStatus('Belum disimpan', 'dirty');

                var body = error && error.response && error.response.data;
                var message = body && body.message ? body.message : 'BOM Part Fabrikasi gagal disimpan.';

                window.Alert.error(message);
                throw error;
            })
            .finally(function () {
                pendingSave = null;
            });

        return pendingSave;
    }

    function flush() {
        try {
            var meta = document.querySelector('meta[name="csrf-token"]');

            // short: keepalive dibatasi ~64 KB, jadi simpan saat menutup tab bisa
            // gagal untuk sheet sangat besar; naikkan batas dengan endpoint ringkas
            // bila suatu saat dibutuhkan.
            fetch(api, {
                method: 'PUT',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': meta ? meta.getAttribute('content') || '' : '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ sheet: payload() }),
            }).catch(function () {});
        } catch (e) {
            // Halaman sudah ditutup; tidak ada tempat menampilkan error.
        }
    }

    function leave(href) {
        if (!dirty) {
            window.location.href = href;
            return;
        }

        window.Alert.save({
            title: 'Simpan BOM Part Fabrikasi?',
            message: 'Perubahan BOM Part Fabrikasi belum disimpan. Simpan sebelum meninggalkan halaman?',
            yes: 'Ya, simpan',
            no: 'Tidak, tinggalkan',
        }).then(function (ok) {
            if (!ok) {
                leaving = true;
                window.location.href = href;
                return;
            }

            save()
                .then(function () {
                    window.Alert.success('BOM Part Fabrikasi berhasil disimpan.').then(function () {
                        window.location.href = href;
                    });
                })
                .catch(function () {});
        });
    }

    root.bomPrGuard = function (event) {
        if (!root.isConnected || !dirty || event.defaultPrevented) {
            return;
        }

        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        var link = event.target.closest('a[href]');

        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }

        var href = link.getAttribute('href');

        if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) {
            return;
        }

        var url = new URL(link.href, window.location.href);

        if (url.origin !== window.location.origin || url.href === window.location.href) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        leave(url.href);
    };

    table.on('cellEdited', function (cell) {
        if (!ready || bulk) {
            return;
        }

        record([{ cell: cell, from: cell.getOldValue(), to: cell.getValue() }]);
        cell.getRow().reformat();

        if (cell.getColumn().getField() === 'c2') {
            syncCode(cell.getRow());
        }
    });

    table.on('dataChanged', function () {
        if (!ready || bulk) {
            return;
        }

        markDirty();
        ensureBottomBlank();
    });

    table.on('dataChanged', scheduleMissing);

    table.on('columnResized', function (column) {
        var field = column.getField();

        if (field) {
            widths[field] = Math.round(column.getWidth());
        }

        markDirty();
    });

    table.on('rowResized', function (row) {
        if (!ready) {
            return;
        }

        heights[row.getPosition()] = Math.round(row.getHeight());
        markDirty();
    });

    table.on('cellMouseDown', function (e, cell) {
        lastCell = cell;

        // Fokuskan grid agar tombol Delete/Backspace menghapus blok sel terpilih.
        if (!table.modules.edit || !table.modules.edit.currentCell) {
            table.rowManager.element.focus();
        }
    });

    // Shift/Ctrl+klik hanya memperluas blok, bukan menyeret sorotan teks browser.
    grid.addEventListener('click', function (event) {
        if (event.shiftKey || event.ctrlKey || event.metaKey) {
            event.stopPropagation();
            window.getSelection().removeAllRanges();
        }
    }, true);

    grid.addEventListener('copy', function (event) {
        // Saat mengetik di sel, biarkan copy teks bawaan editor.
        if (table.modules.edit && table.modules.edit.currentCell) {
            return;
        }

        var range = table.modules.selectRange && table.modules.selectRange.activeRange;

        if (!range || !event.clipboardData) {
            return;
        }

        var text = range.getStructuredCells().map(function (cells) {
            return cells.map(function (cell) {
                var value = cell.getValue();

                return value == null ? '' : String(value);
            }).join('\t');
        }).join('\n');

        event.clipboardData.setData('text/plain', text);
        event.preventDefault();
        event.stopPropagation();
    }, true);

    grid.addEventListener('paste', function (event) {
        var text = event.clipboardData ? event.clipboardData.getData('text/plain') : '';
        var editing = table.modules.edit && table.modules.edit.currentCell;

        if (!text) {
            return;
        }

        // Satu nilai saat editor terbuka: biarkan editor sel menanganinya.
        if (editing && text.indexOf('\t') === -1 && text.indexOf('\n') === -1) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        if (editing) {
            table.modules.edit.cancelEdit();
        }

        applyPaste(splitClipboard(text));
    }, true);

    document.addEventListener('keydown', function (event) {
        var active = document.activeElement;
        var inGrid = grid.contains(active);

        // Klik di area kosong sheet memindahkan fokus ke <body>. Tetap arahkan
        // Delete/undo ke blok terpilih, tapi jangan bajak input di luar sheet.
        if (!grid.isConnected || !(inGrid || active === document.body || active === document.documentElement)) {
            return;
        }

        var editing = table.modules.edit && table.modules.edit.currentCell;

        if (event.key === 'Delete' || event.key === 'Backspace') {
            if (editing) {
                return;
            }

            var range = table.modules.selectRange && table.modules.selectRange.activeRange;

            if (!range) {
                return;
            }

            var edits = [];

            bulk = true;
            table.blockRedraw();

            range.getCells().forEach(function (cell) {
                var from = cell.getValue();

                if (from !== '' && from != null) {
                    cell.setValue('');
                    edits.push({ cell: cell, from: from, to: '' });
                }
            });

            table.restoreRedraw();
            bulk = false;

            if (edits.length) {
                reformatRows(edits);
                record(edits);
                markDirty();
                ensureBottomBlank();
            }

            event.preventDefault();
            event.stopPropagation();
            return;
        }

        if (!(event.ctrlKey || event.metaKey)) {
            return;
        }

        var key = String(event.key).toLowerCase();

        if (key !== 'z' && key !== 'y') {
            return;
        }

        if (editing) {
            var input = document.activeElement;

            // Sedang mengetik: biarkan undo teks bawaan browser.
            if (!input || input.value !== editing.getValue()) {
                return;
            }

            table.modules.edit.cancelEdit();
        }

        event.preventDefault();
        event.stopPropagation();

        if (key === 'y' || event.shiftKey) {
            redo();
        } else {
            undo();
        }
    }, true);

    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            clearTimeout(saveTimer);
            saveTimer = null;

            save()
                .then(function () {
                    window.Alert.success('BOM Part Fabrikasi berhasil disimpan.');
                })
                .catch(function () {});
        });
    }

    if (undoBtn) {
        undoBtn.addEventListener('click', undo);
    }

    if (redoBtn) {
        redoBtn.addEventListener('click', redo);
    }

    table.on('tableBuilt', function () {
        LETTERS.forEach(function (_, i) {
            var field = 'c' + i;
            var column = table.getColumn(field);

            if (column && widths[field]) {
                column.setWidth(Number(widths[field]));
            }
        });

        Object.keys(heights).forEach(function (position) {
            var row = table.getRowFromPosition(Number(position));

            if (row) {
                row.setHeight(Number(heights[position]));
            }
        });

        ready = true;
        setStatus('Tersimpan', '');
        fillUnits();
    });

    window.addEventListener('beforeunload', function (event) {
        if (!root.isConnected || !dirty || leaving) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    window.addEventListener('pagehide', function () {
        // Tutup tab / muat ulang: simpan otomatis. Tapi kalau pengguna memilih
        // "tidak simpan" saat pindah halaman, jangan paksa simpan.
        if (root.isConnected && dirty && !leaving) {
            flush();
        }
    });
}

document.addEventListener(
    'click',
    function (event) {
        var root = document.getElementById('bom-pr');

        if (root && typeof root.bomPrGuard === 'function') {
            root.bomPrGuard(event);
        }
    },
    true,
);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBomPr);
} else {
    initBomPr();
}

document.addEventListener('livewire:navigated', initBomPr);
