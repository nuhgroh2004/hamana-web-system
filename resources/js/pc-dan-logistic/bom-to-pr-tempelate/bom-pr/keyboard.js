export function bindKeyboard(options) {
    var grid = options.grid;
    var table = options.table;
    var state = options.state;
    var history = options.history;
    var markDirty = options.markDirty;
    var ensureBottomBlank = options.ensureBottomBlank;
    var canEdit = options.canEdit;
    var canWrite = options.canWrite;
    var syncCode = options.syncCode;

    grid.addEventListener('click', function (event) {
        if (event.shiftKey || event.ctrlKey || event.metaKey) {
            event.stopPropagation();
            window.getSelection().removeAllRanges();
        }
    }, true);

    document.addEventListener('keydown', function (event) {
        var active = document.activeElement;
        var inGrid = grid.contains(active);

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
            // activeRange adalah objek Range internal: getCells() = sel mentah.
            var cells = range.getCells().map(function (cell) {
                return cell.getComponent ? cell.getComponent() : cell;
            });

            state.bulk = true;
            table.blockRedraw();

            cells.forEach(function (cell) {
                var from = cell.getValue();
                var field = cell.getColumn().getField();

                if (!field || !canWrite(field)) {
                    return;
                }

                if (from !== '' && from != null) {
                    cell.setValue('');
                    edits.push({ cell: cell, from: from, to: '' });
                }
            });

            table.restoreRedraw();
            state.bulk = false;

            if (edits.length) {
                history.reformatRows(edits);
                history.record(edits);

                // Kode Sage dikosongkan lewat Delete: D dan G ikut kosong.
                edits.forEach(function (edit) {
                    if (
                        syncCode &&
                        edit.cell.getColumn().getField() === 'c2' &&
                        String(edit.to == null ? '' : edit.to).trim() === ''
                    ) {
                        syncCode(edit.cell.getRow());
                    }
                });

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

        if (!canEdit) {
            return;
        }

        var key = String(event.key).toLowerCase();

        if (key !== 'z' && key !== 'y') {
            return;
        }

        if (editing) {
            var input = document.activeElement;

            if (!input || input.value !== editing.getValue()) {
                return;
            }

            table.modules.edit.cancelEdit();
        }

        event.preventDefault();
        event.stopPropagation();

        if (key === 'y' || event.shiftKey) {
            history.redo();
        } else {
            history.undo();
        }
    }, true);
}
