import { TabulatorFull as Tabulator } from 'tabulator-tables';
import { bindClipboard } from './bom-pr/clipboard';
import { createCellHistory } from './bom-pr/cell-history';
import { createCellMenu } from './bom-pr/cell-menu';
import { createComments } from './bom-pr/comments';
import { HEAD_FIELDS, initialRows, LETTERS, readSheet, toObject, WIDTHS } from './bom-pr/data';
import { createHistory } from './bom-pr/history';
import { createItemSync } from './bom-pr/items';
import { bindKeyboard } from './bom-pr/keyboard';
import { createPersistence } from './bom-pr/persistence';

const initialized = new WeakSet();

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
    var comments = saved && Array.isArray(saved.comments) ? saved.comments : [];
    var historyLog = saved && Array.isArray(saved.history) ? saved.history : [];
    var state = {
        bulk: false,
        dirty: false,
        lastCell: null,
        leaving: false,
        ready: false,
        revision: 0,
    };
    var undoBtn = root.querySelector('#bom-pr-undo');
    var redoBtn = root.querySelector('#bom-pr-redo');
    var saveBtn = root.querySelector('#bom-pr-save');
    var insertBtn = root.querySelector('#bom-pr-insert');
    var deleteBtn = root.querySelector('#bom-pr-delete');
    var itemSync = null;
    var renumbering = false;
    var renumberTimer = null;
    var access = root.dataset.bomAccess === 'full' || root.dataset.bomAccess === 'drawing'
        ? root.dataset.bomAccess
        : 'view';
    // Kolom yang boleh ditulis: semua kecuali No (B, otomatis) untuk edit penuh,
    // E-G (Kode Drawing, Qty/Unit, Uom) untuk Engineering.
    var writable = access === 'full'
        ? LETTERS.map(function (_, i) {
              return 'c' + i;
          }).filter(function (field) {
              return field !== 'c1';
          })
        : access === 'drawing'
          ? ['c4', 'c5', 'c6']
          : [];

    // Jumlah komentar untuk sel E/F/G, dipakai penanda kuning di rowFormatter.
    function commentCount(data, field) {
        var col = Number(String(field).slice(1));

        if (col < 4 || col > 6) {
            return 0;
        }

        return comments.reduce(function (total, comment) {
            return total +
                (Number(comment.row) === Number(data._row) && Number(comment.col) === col ? 1 : 0);
        }, 0);
    }

    // Sel F-I yang pernah diubah (bukan sekadar diisi pertama kali) jadi kuning.
    function hasHistory(data, field) {
        var col = Number(String(field).slice(1));

        if (col < 5 || col > 8) {
            return false;
        }

        return historyLog.some(function (entry) {
            return Number(entry.row) === Number(data._row) && Number(entry.col) === col;
        });
    }

    function canWrite(field) {
        return writable.indexOf(field) > -1;
    }

    if (!grid || !api) {
        return;
    }

    if (saveBtn && access === 'view') {
        saveBtn.disabled = true;
    }

    if (access === 'view') {
        [undoBtn, redoBtn].forEach(function (btn) {
            if (btn) {
                btn.disabled = true;
            }
        });
    }

    var columns = LETTERS.map(function (letter, i) {
        var field = 'c' + i;

        return {
            title: letter,
            field: field,
            width: Number(widths[field]) || WIDTHS[i],
            minWidth: 40,
            resizable: access === 'view' ? false : 'header',
            headerSort: false,
            headerHozAlign: 'center',
            editor: canWrite(field) ? 'input' : false,
            editorParams: { selectContents: true },
        };
    });

    var table = new Tabulator(grid, {
        data: initialRows(saved && saved.rows).map(toObject),
        columns: columns,
        rowHeader: {
            // Seperti Excel: nomor baris absolut 1, 2, 3, ... untuk semua baris.
            formatter: function (cell) {
                var data = cell.getRow().getData();

                return data._row != null ? String(data._row) : '';
            },
            headerSort: false,
            hozAlign: 'center',
            resizable: false,
            frozen: true,
            width: 50,
        },
        layout: 'fitData',
        height: '100%',
        minHeight: 320,
        frozenRows: 2,
        resizableRows: access !== 'view',
        resizableRowGuide: true,
        selectableRange: true,
        selectableRangeColumns: true,
        selectableRangeRows: true,
        // Delete bawaan Tabulator tidak mengecek izin per kolom; hanya edit
        // penuh yang boleh memakainya. Engineering menghapus lewat keyboard.js
        // yang dibatasi ke kolom E-G.
        selectableRangeClearCells: access === 'full',
        clipboard: true,
        clipboardCopyStyled: false,
        clipboardPasteParser: 'range',
        // Mode lihat/Engineering: paste bawaan dimatikan; Engineering ditangani
        // bindClipboard yang hanya menulis kolom E-G.
        clipboardPasteAction: access === 'full' ? 'range' : function () {
            return [];
        },
        editTriggerEvent: 'dblclick',
        rowFormatter: function (row) {
            var data = row.getData();
            var isHead = data._row === 2;
            var miss = itemSync !== null && itemSync.isMissing(row);
            // Kode Drawing beda dari teks dalam kurung di Nama Part.
            var badDrawing = itemSync !== null && itemSync.isDrawingBad(row);
            // Uom beda dari STOCKUNIT item Sage.
            var badUnit = itemSync !== null && itemSync.isUnitBad(row);

            row.getCells().forEach(function (cell) {
                var field = cell.getField();
                var el = cell.getElement();

                if (HEAD_FIELDS.indexOf(field) > -1) {
                    el.classList.toggle('bom-pr-head', isHead);
                }

                var count = commentCount(data, field);
                el.classList.toggle('bom-comment', count > 0);

                if (count > 0) {
                    el.dataset.comments = count > 9 ? '9+' : String(count);
                    el.title = count + ' komentar (klik kanan)';
                } else {
                    delete el.dataset.comments;
                    el.removeAttribute('title');
                }

                el.classList.toggle('bom-history', hasHistory(data, field));

                el.classList.toggle(
                    'bom-miss',
                    (miss && (field === 'c2' || field === 'c3' || field === 'c6')) ||
                        (badDrawing && (field === 'c2' || field === 'c3' || field === 'c4')) ||
                        (badUnit && field === 'c6'),
                );
            });
        },
    });

    var persistence = createPersistence({
        root: root,
        api: api,
        table: table,
        heights: heights,
        comments: comments,
        history: historyLog,
        state: state,
        status: status,
        saveBtn: saveBtn,
        canSave: access !== 'view',
    });

    var commentsApi = createComments({
        root: root,
        table: table,
        comments: comments,
        canComment: access !== 'view',
        userId: root.dataset.userId,
        userName: root.dataset.userName,
        markDirty: persistence.markDirty,
    });

    var cellHistory = createCellHistory({
        root: root,
        table: table,
        log: historyLog,
        userId: root.dataset.userId,
        userName: root.dataset.userName,
    });

    createCellMenu({
        root: root,
        table: table,
        comments: commentsApi,
        history: cellHistory,
    });

    function isEmpty(data) {
        return LETTERS.every(function (_, i) {
            var value = data['c' + i];

            return String(value == null ? '' : value).trim() === '';
        });
    }

    function ensureBottomBlank() {
        var rows = table.getRows();
        var last = rows[rows.length - 1];

        if (last && !isEmpty(last.getData())) {
            table.addRow({ _row: rows.length + 1 }, false);
        }
    }

    // Tambah baris kosong di bawah baris aktif; nomor baris sesudahnya ikut
    // digeser supaya penanda baris tetap 1, 2, 3, ...
    function insertRow() {
        if (access !== 'full' || !state.ready) {
            return;
        }

        var selectRange = table.modules.selectRange;
        var cell = selectRange && selectRange.getActiveCell ? selectRange.getActiveCell() : null;
        // getActiveCell() mengembalikan sel internal (pakai .row), bukan component.
        var anchor = cell ? cell.row : state.lastCell ? state.lastCell.getRow() : null;
        var rows = table.getRows();

        if (!anchor) {
            // Belum ada baris aktif: sisipkan setelah baris terakhir yang berisi.
            anchor = rows[1];

            for (var i = rows.length - 1; i >= 2; i--) {
                if (!isEmpty(rows[i].getData())) {
                    anchor = rows[i];
                    break;
                }
            }
        } else if (anchor.getData()._row != null && anchor.getData()._row <= 2) {
            // Baris judul terpilih: sisipkan tepat setelah judul.
            anchor = rows[1];
        }

        var anchorRow = Number(anchor.getData()._row);
        table.addRow({}, false, anchor);
        // Geser komentar/history dulu supaya penanda ikut benar saat reformat.
        commentsApi.shiftRows(anchorRow);
        cellHistory.shiftRows(anchorRow);

        table.getRows().forEach(function (row, i) {
            var data = row.getData();

            if (data._row !== i + 1) {
                data._row = i + 1;
                row.reformat();
            }
        });

        persistence.markDirty();
        // Baris bergeser: undo lama tidak lagi menunjuk baris yang benar.
        history.clear();
    }

    // Hapus baris aktif. Header (baris 1-2) tidak pernah dihapus.
    function deleteRow() {
        if (access !== 'full' || !state.ready) {
            return;
        }

        var selectRange = table.modules.selectRange;
        var cell = selectRange && selectRange.getActiveCell ? selectRange.getActiveCell() : null;
        var position = cell
            ? cell.row.getPosition()
            : state.lastCell
              ? state.lastCell.getRow().getPosition()
              : 0;
        var row = position ? table.getRowFromPosition(position) : null;

        if (!row) {
            // Belum ada baris aktif: pakai baris terakhir yang berisi, sama seperti tambah baris.
            var rows = table.getRows();

            for (var i = rows.length - 1; i >= 2; i--) {
                if (!isEmpty(rows[i].getData())) {
                    row = rows[i];
                    break;
                }
            }
        }

        if (!row) {
            window.Alert.error('Pilih baris yang ingin dihapus.', 'Belum ada baris');
            return;
        }

        var rowNo = Number(row.getData()._row);

        if (!rowNo || rowNo <= 2) {
            return;
        }

        window.Alert.confirm({
            title: 'Hapus baris ' + rowNo + '?',
            message: 'Isi baris ini akan dihapus permanen.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            commentsApi.deleteRow(rowNo);
            cellHistory.deleteRow(rowNo);
            table.deleteRow(row);
            state.lastCell = null;

            table.getRows().forEach(function (item, i) {
                var itemData = item.getData();

                if (itemData._row !== i + 1) {
                    itemData._row = i + 1;
                    item.reformat();
                }
            });

            ensureBottomBlank();
            persistence.markDirty();
            // Baris bergeser: undo lama tidak lagi menunjuk baris yang benar.
            history.clear();
            // Dialog konfirmasi menahan spinner; alert hasil ini yang menutupnya.
            window.Alert.success('Baris berhasil dihapus.');
        });
    }

    // No (B) mengikuti Kode Sage (C): baris dengan C terisi bernomor urut,
    // baris tanpa C dikosongkan.
    function renumber() {
        var wasBulk = state.bulk;
        var changed = false;
        var next = 0;

        renumbering = true;
        state.bulk = true;

        table.getRows().forEach(function (row) {
            var data = row.getData();

            if (data._row != null && data._row <= 2) {
                return;
            }

            var value = String(data.c2 == null ? '' : data.c2).trim() === ''
                ? ''
                : String(++next);

            if (String(data.c1 == null ? '' : data.c1) !== value) {
                row.getCell('c1').setValue(value);
                changed = true;
            }
        });

        state.bulk = wasBulk;
        renumbering = false;

        if (changed) {
            persistence.markDirty();
        }
    }

    function scheduleRenumber() {
        clearTimeout(renumberTimer);
        renumberTimer = setTimeout(renumber, 0);
    }

    itemSync = createItemSync({
        table: table,
        unitsApi: unitsApi,
        missScope: (String(api).match(/customers\/(\d+)\/sheet/) || [])[1] || '',
        state: state,
        markDirty: persistence.markDirty,
        // Non-admin tanpa hak edit hanya membaca; Nama/Uom dari Sage tidak ditulis.
        canSync: access === 'full',
        canSyncDrawing: access !== 'view',
    });

    var history = createHistory({
        table: table,
        state: state,
        undoBtn: undoBtn,
        redoBtn: redoBtn,
        markDirty: persistence.markDirty,
        syncCode: itemSync.syncCode,
        syncDrawing: itemSync.syncDrawing,
        ensureBottomBlank: ensureBottomBlank,
    });

    bindClipboard({
        grid: grid,
        table: table,
        state: state,
        history: history,
        syncCode: itemSync.syncCode,
        syncDrawing: itemSync.syncDrawing,
        markDirty: persistence.markDirty,
        ensureBottomBlank: ensureBottomBlank,
        canEdit: access !== 'view',
        canWrite: canWrite,
        recordCell: cellHistory.record,
    });

    bindKeyboard({
        grid: grid,
        table: table,
        state: state,
        history: history,
        markDirty: persistence.markDirty,
        ensureBottomBlank: ensureBottomBlank,
        canEdit: access !== 'view',
        canWrite: canWrite,
        syncCode: itemSync.syncCode,
    });

    if (undoBtn) {
        undoBtn.addEventListener('click', history.undo);
    }

    if (redoBtn) {
        redoBtn.addEventListener('click', history.redo);
    }

    if (insertBtn) {
        insertBtn.addEventListener('click', insertRow);
    }

    if (deleteBtn) {
        deleteBtn.addEventListener('click', deleteRow);
    }

    table.on('cellEdited', function (cell) {
        if (!state.ready || state.bulk) {
            return;
        }

        var from = cell.getOldValue();
        var to = cell.getValue();

        history.record([{ cell: cell, from: from, to: to }]);
        cellHistory.record(cell, from, to);
        cell.getRow().reformat();

        if (cell.getColumn().getField() === 'c2') {
            itemSync.syncCode(cell.getRow());
        } else if (cell.getColumn().getField() === 'c3') {
            itemSync.syncDrawing(cell.getRow());
        }
    });

    table.on('dataChanged', function () {
        if (!renumbering) {
            scheduleRenumber();
        }

        if (!state.ready || state.bulk) {
            return;
        }

        persistence.markDirty();
        ensureBottomBlank();
    });

    table.on('dataChanged', itemSync.scheduleMissing);

    table.on('columnResized', function (column) {
        if (access === 'view') {
            return;
        }

        var field = column.getField();

        if (field) {
            widths[field] = Math.round(column.getWidth());
        }

        persistence.markDirty();
    });

    table.on('rowResized', function (row) {
        if (!state.ready || access === 'view') {
            return;
        }

        heights[row.getPosition()] = Math.round(row.getHeight());
        persistence.markDirty();
    });

    table.on('cellMouseDown', function (e, cell) {
        state.lastCell = cell;

        if (!table.modules.edit || !table.modules.edit.currentCell) {
            table.rowManager.element.focus();
        }
    });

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

        state.ready = true;
        persistence.setStatus('Tersimpan', '');
        renumber();
        itemSync.fillDrawings();
        itemSync.fillUnits();

        // Beri tahu sejak masuk bahwa halaman ini dibatasi.
        if (access === 'view') {
            window.Alert.error(
                'Anda hanya dapat melihat BOM Part Fabrikasi. Hubungi admin jika perlu izin edit.',
                'Mode lihat',
            );
        } else if (access === 'drawing') {
            window.Alert.error(
                'Anda hanya dapat mengedit Kode Drawing, Qty/Unit, dan Uom (kolom E–G). Kolom lain hanya dapat dilihat.',
                'Edit terbatas',
            );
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
