import { readMissing, watchMissing } from '../sage-missing';
import { HEADERS, norm, sheetRows, tableRows, trimRows } from './part-fabrikasi/data';
import { createExport } from './part-fabrikasi/export';
import { createPersistence } from './part-fabrikasi/persistence';
import { build } from './part-fabrikasi/table';
import { createUnitMultiplier } from './part-fabrikasi/units';

const initialized = new WeakSet();

function init() {
    var root = document.getElementById('pr-sheet');

    if (!root || root.dataset.pr !== 'part-fabrikasi' || initialized.has(root)) {
        return;
    }

    initialized.add(root);

    var tabs = root.querySelectorAll('.pr-tabs [data-sheet]');
    var panels = root.querySelectorAll('.pr-sheet');
    var status = root.querySelector('#pr-status');
    var api = root.dataset.api;
    var canEdit = root.dataset.prAccess === 'edit';
    var sheets = HEADERS.map(function (_, index) {
        return sheetRows(root, index);
    });
    var tables = [];
    var state = {
        dirty: false,
        ready: false,
        revision: 0,
        pending: null,
        timer: null,
    };
    var missScope = (String(api).match(/customers\/(\d+)\/sheet/) || [])[1] || '';
    var missing = readMissing(missScope);
    var badPrs = new Set();

    function editing() {
        return tables.some(function (table) {
            return table && table.modules.edit && table.modules.edit.currentCell;
        });
    }

    function payload() {
        return {
            pr_sheet: HEADERS.map(function (_, index) {
                return tables[index] ? tableRows(tables[index], HEADERS[index].length) : trimRows(sheets[index]);
            }),
        };
    }

    var persistence = createPersistence({
        root: root,
        api: api,
        canEdit: canEdit,
        status: status,
        state: state,
        payload: payload,
        editing: editing,
    });

    createUnitMultiplier({
        root: root,
        rows: sheets[1],
        canEdit: canEdit,
        table: function () {
            return tables[1];
        },
        onChange: persistence.markDirty,
    });

    createExport({
        root: root,
        payload: payload,
    });

    function isMissing(value) {
        var key = norm(value);

        return key !== '' && missing.codes.has(key);
    }

    function isMissingLine(row) {
        var line = row.getPosition() - 1;

        return missing.lines.has(line) || missing.drawing.has(line);
    }

    // Uom (G) beda dengan STOCKUNIT Sage: hanya kolom G yang merah.
    function isUnitLine(row) {
        return missing.units.has(row.getPosition() - 1);
    }

    function applyRows() {
        if (!canEdit || !missing.rows.length) {
            return;
        }

        var table = tables[1];

        missing.rows.forEach(function (entry) {
            var line = entry[0];
            var code = entry[1];
            var unit = entry[2];

            if (table) {
                var target = table.getRowFromPosition(line + 1);

                if (!target) {
                    return;
                }

                if (norm(target.getData().c4) !== norm(code)) {
                    target.getCell('c4').setValue(code);
                }

                if (String(target.getData().c6 == null ? '' : target.getData().c6).trim() !== unit) {
                    target.getCell('c6').setValue(unit);
                }

                return;
            }

            var row = sheets[1][line];

            if (!row) {
                return;
            }

            if (norm(row[4]) !== norm(code) || String(row[6] == null ? '' : row[6]).trim() !== unit) {
                row = sheets[1][line] = row.slice();
                row[4] = code;
                row[6] = unit;
            }
        });
    }

    function refreshBadPrs() {
        var rows = tables[1]
            ? tables[1].getRows().map(function (row) {
                  return {
                      data: row.getData(),
                      missing: isMissing(row.getData().c4) || isMissingLine(row) || isUnitLine(row),
                  };
              })
            : sheets[1].map(function (row, i) {
                  return {
                      data: { c0: row[0], c4: row[4] },
                      missing:
                          isMissing(row[4]) ||
                          missing.lines.has(i) ||
                          missing.drawing.has(i) ||
                          missing.units.has(i),
                  };
              });

        badPrs = new Set();

        rows.forEach(function (row) {
            if (row.missing) {
                badPrs.add(norm(row.data.c0));
            }
        });
    }

    function refreshMissing() {
        refreshBadPrs();

        tables.forEach(function (table) {
            if (table) {
                table.getRows().forEach(function (row) {
                    row.reformat();
                });
            }
        });
    }

    function show(index) {
        tabs.forEach(function (tab) {
            tab.setAttribute('aria-selected', String(Number(tab.dataset.sheet) === index));
        });

        panels.forEach(function (panel, i) {
            panel.hidden = i !== index;
        });

        if (tables[index]) {
            tables[index].redraw(true);
        } else {
            tables[index] = build(
                panels[index],
                index,
                sheets[index],
                persistence.markDirty,
                function (row) {
                    return index === 1
                        ? isMissing(row.getData().c4) || isMissingLine(row)
                        : badPrs.has(norm(row.getData().c0));
                },
                canEdit,
                index === 1 ? isUnitLine : null,
            );

            if (index === 1) {
                tables[1].on('cellEdited', function (cell) {
                    if (cell.getColumn().getField() === 'c4') {
                        refreshMissing();
                    }
                });
            }
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            show(Number(tab.dataset.sheet));
        });
    });

    applyRows();
    refreshBadPrs();

    watchMissing(missScope, function (next) {
        missing = next;
        applyRows();
        refreshMissing();
    });

    show(0);

    tables[0].on('cellEdited', function (cell) {
        if (cell.getColumn().getField() !== 'c0') {
            return;
        }

        var pos = cell.getRow().getPosition();

        if (!tables[2]) {
            if (sheets[2][pos - 1]) {
                sheets[2][pos - 1] = sheets[2][pos - 1].slice();
                sheets[2][pos - 1][0] = cell.getValue();
            }

            return;
        }

        var target = tables[2].getRowFromPosition(pos);

        if (target) {
            target.getCell('c0').setValue(cell.getValue());
        }
    });

    state.ready = true;
    persistence.setStatus('Tersimpan', '');

    if (!canEdit) {
        window.Alert.error(
            'Anda hanya dapat melihat PR List. Hubungi admin jika perlu izin edit.',
            'Mode lihat',
        );
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

document.addEventListener('livewire:navigated', init);
