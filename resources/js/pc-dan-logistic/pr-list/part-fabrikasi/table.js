import { TabulatorFull as Tabulator } from 'tabulator-tables';
import { data, HEADERS, PROJECT_OPTIONS, WIDTHS, YELLOW } from './data';

function columns(head, canEdit, index) {
    return head.map(function (title, i) {
        var wrap = title === 'COMMENT';
        var project = index === 2 && (i === 1 || i === 2);

        return {
            title: String.fromCharCode(65 + i),
            field: 'c' + i,
            width: WIDTHS[title] || 140,
            minWidth: 60,
            resizable: 'header',
            headerSort: false,
            headerHozAlign: 'center',
            editor: canEdit ? (project ? 'list' : 'input') : false,
            editorParams: project ? { values: PROJECT_OPTIONS } : { selectContents: true },
            editable: function (cell) {
                return canEdit && cell.getRow().getPosition() > 1;
            },
            cssClass: wrap ? 'pr-wrap' : undefined,
            variableHeight: wrap || undefined,
        };
    });
}

export function build(panel, index, rows, onChange, isMiss, canEdit) {
    var head = HEADERS[index];

    var table = new Tabulator(panel, {
        data: data(rows, head.length),
        columns: columns(head, canEdit, index),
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
        // Keep the first sheet row rendered for the sticky header.
        // shortcut: render all rows at once; revisit if sheet sizes grow significantly.
        renderVertical: 'basic',
        resizableRows: true,
        resizableRowGuide: true,
        selectableRange: true,
        selectableRangeColumns: true,
        selectableRangeRows: true,
        selectableRangeClearCells: false,
        clipboard: true,
        clipboardCopyStyled: false,
        clipboardPasteParser: 'range',
        clipboardPasteAction: canEdit ? 'range' : function () {
            return [];
        },
        editTriggerEvent: 'click',
        rowFormatter: function (row) {
            var isHead = row.getPosition() === 1;
            var yellow = YELLOW[index] || [];
            var miss = !isHead && isMiss(row);
            var missFields = index === 1 ? ['c4', 'c6'] : null;

            row.getCells().forEach(function (cell) {
                var field = cell.getColumn().getField();

                if (!field) {
                    return;
                }

                var el = cell.getElement();

                el.classList.toggle('bom-pr-head', isHead);
                el.classList.toggle('pr-yellow', isHead && yellow.indexOf(Number(field.slice(1))) > -1);
                el.classList.toggle('bom-miss', miss && (!missFields || missFields.indexOf(field) > -1));
            });
        },
    });

    panel.addEventListener(
        'keydown',
        function (event) {
            if (!canEdit || (event.key !== 'Delete' && event.key !== 'Backspace')) {
                return;
            }

            if (table.modules.edit && table.modules.edit.currentCell) {
                return;
            }

            var range = table.modules.selectRange && table.modules.selectRange.activeRange;

            if (!range) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            table.blockRedraw();

            range.getCells().forEach(function (cell) {
                if (cell.row.getPosition() < 2) {
                    return;
                }

                var field = cell.column.getField();

                if (field && cell.getValue() !== '') {
                    cell.setValue('');
                }
            });

            table.restoreRedraw();
        },
        true,
    );

    if (index === 2) {
        table.on('cellEdited', function (cell) {
            var field = cell.getColumn().getField();

            if (cell.getRow().getPosition() < 2 || (field !== 'c1' && field !== 'c2')) {
                return;
            }

            var other = cell.getRow().getCell(field === 'c1' ? 'c2' : 'c1');

            if (other && other.getValue() !== cell.getValue()) {
                other.setValue(cell.getValue());
            }
        });
    }

    table.on('dataChanged', onChange);

    return table;
}
