import { COLS } from './data';

export function bindClipboard(options) {
    var grid = options.grid;
    var table = options.table;
    var state = options.state;
    var history = options.history;
    var syncCode = options.syncCode;
    var syncDrawing = options.syncDrawing;
    var markDirty = options.markDirty;
    var ensureBottomBlank = options.ensureBottomBlank;
    var canEdit = options.canEdit;
    var canWrite = options.canWrite;
    var recordCell = options.recordCell || function () {};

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

        state.bulk = true;
        table.blockRedraw();

        matrix.forEach(function (line, r) {
            var row = table.getRowFromPosition(startRow + r);

            if (!row) {
                return;
            }

            line.forEach(function (value, c) {
                var index = startCol + c;
                var cell = index < COLS ? row.getCell('c' + index) : null;

                if (!cell || !canWrite('c' + index)) {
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
        state.bulk = false;

        // cellEdited tidak mencatat riwayat saat paste (state.bulk), jadi
        // riwayat sel dicatat di sini.
        edits.forEach(function (edit) {
            recordCell(edit.cell, edit.from, edit.to);
        });

        edits.forEach(function (edit) {
            var field = edit.cell.getColumn().getField();

            if (field === 'c2') {
                syncCode(edit.cell.getRow());
            } else if (field === 'c3') {
                syncDrawing(edit.cell.getRow());
            }
        });

        history.reformatRows(edits);
        history.record(edits);
        markDirty();
        ensureBottomBlank();
    }

    function applyPaste(matrix) {
        var range = table.modules.selectRange && table.modules.selectRange.activeRange;
        var start = range ? range.getBounds().start : null;
        var cell = start ? start.getComponent() : state.lastCell;

        if (!cell || !cell.getColumn().getField()) {
            return;
        }

        var startRow = cell.getRow().getPosition();
        var startCol = Number(cell.getColumn().getField().slice(1));
        var missing = startRow + matrix.length - 1 - table.getRows().length;

        if (missing > 0) {
            var extra = [];
            var next = table.getRows().length + 1;

            for (var i = 0; i < missing; i++) {
                extra.push({ _row: next + i });
            }

            table.addData(extra).then(function () {
                writeMatrix(matrix, startRow, startCol);
            });

            return;
        }

        writeMatrix(matrix, startRow, startCol);
    }

    grid.addEventListener('copy', function (event) {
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

        // Tanpa hak edit: hentikan paste sebelum modul clipboard Tabulator.
        if (!canEdit) {
            event.preventDefault();
            event.stopPropagation();
            return;
        }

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

    return {
        applyPaste: applyPaste,
    };
}
