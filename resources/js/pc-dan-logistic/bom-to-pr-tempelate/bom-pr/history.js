export function createHistory(options) {
    var table = options.table;
    var state = options.state;
    var undoBtn = options.undoBtn;
    var redoBtn = options.redoBtn;
    var markDirty = options.markDirty;
    var syncCode = options.syncCode;
    var syncDrawing = options.syncDrawing;
    var ensureBottomBlank = options.ensureBottomBlank;
    var undoStack = [];
    var redoStack = [];

    function syncButtons() {
        if (undoBtn) {
            undoBtn.disabled = !undoStack.length;
        }

        if (redoBtn) {
            redoBtn.disabled = !redoStack.length;
        }
    }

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
        state.bulk = true;
        table.blockRedraw();

        edits.forEach(function (edit) {
            var row = table.getRowFromPosition(edit.row);
            var cell = row && edit.field ? row.getCell(edit.field) : null;

            if (cell) {
                cell.setValue(edit[key]);
            }
        });

        table.restoreRedraw();
        state.bulk = false;

        edits.forEach(function (edit) {
            var row = table.getRowFromPosition(edit.row);

            if (row) {
                if (edit.field === 'c2') {
                    syncCode(row);
                } else if (edit.field === 'c3') {
                    syncDrawing(row);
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

    function clear() {
        undoStack.length = 0;
        redoStack.length = 0;
        syncButtons();
    }

    return {
        record: record,
        redo: redo,
        clear: clear,
        reformatRows: reformatRows,
        syncButtons: syncButtons,
        undo: undo,
    };
}
