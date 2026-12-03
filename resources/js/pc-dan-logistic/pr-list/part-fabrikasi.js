import { TabulatorFull as Tabulator } from 'tabulator-tables';
import { readMissing, watchMissing } from '../sage-missing';

const ROWS = 100;
const WIDTHS = {
    RQNHSEQ: 90,
    DATE: 120,
    RQNNUMBER: 150,
    EXPARRIVAL: 120,
    DESCRIPTIO: 220,
    COMMENT: 360,
    REQUESTBY: 120,
    STCODE: 90,
    RQNLREV: 90,
    RQNLSEQ: 90,
    RQNCSEQ: 90,
    ITEMNO: 180,
    LOCATION: 100,
    ORDERUNIT: 110,
    OQORDERED: 110,
    UNITCOST: 110,
    OPTFIELD: 220,
    VALUE: 220,
};

// Baris 1 tiap sheet adalah header; data mulai baris 2.
const HEADERS = [
    ['RQNHSEQ', 'DATE', 'RQNNUMBER', 'EXPARRIVAL', 'DESCRIPTIO', 'COMMENT', 'REQUESTBY', 'STCODE'],
    ['RQNHSEQ', 'RQNLREV', 'RQNLSEQ', 'RQNCSEQ', 'ITEMNO', 'LOCATION', 'ORDERUNIT', 'OQORDERED', 'UNITCOST'],
    ['RQNHSEQ', 'OPTFIELD', 'VALUE'],
];

// Kolom (indeks 0 = A) baris 1 yang diberi warna kuning per sheet.
const YELLOW = [[0, 2], [0], [0, 1]];
// Pilihan kolom B/C sheet Requisition_Header_Opt__Fields.
const PROJECT_OPTIONS = [
    '112 - Project',
    'Asian STD',
    'Double Carrier',
    'General',
    'H-Model Carrier',
    'Non Stock',
    'Parking Lift',
    'T-Model Carrier',
    'T-Model Floor',
];
const initialized = new WeakSet();

function columns(head, canEdit, index) {
    return head.map(function (title, i) {
        var wrap = title === 'COMMENT';
        // Sheet Header Opt Fields: B dan C diisi dari daftar pilihan yang sama.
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
            // Baris 1 adalah header sheet dan selalu terkunci.
            editable: function (cell) {
                return canEdit && cell.getRow().getPosition() > 1;
            },
            cssClass: wrap ? 'pr-wrap' : undefined,
            variableHeight: wrap || undefined,
        };
    });
}

function blankRow(row) {
    return row.every(function (value) {
        return String(value == null ? '' : value).trim() === '';
    });
}

function data(rows, width) {
    var out = rows.map(function (row) {
        var item = {};

        for (var i = 0; i < width; i++) {
            item['c' + i] = row[i] == null ? '' : row[i];
        }

        return item;
    });

    while (out.length < ROWS) {
        var blank = {};

        for (var i = 0; i < width; i++) {
            blank['c' + i] = '';
        }

        out.push(blank);
    }

    return out;
}

function readJson(value) {
    try {
        return JSON.parse(value || 'null');
    } catch (e) {
        return null;
    }
}

function norm(value) {
    return String(value == null ? '' : value)
        .trim()
        .toUpperCase();
}

// Kelompokkan baris BOM per vendor (kolom I, indeks 8), mulai baris 3.
// Urutan kelompok = kemunculan pertama; huruf besar/kecil tidak dibedakan.
function bomGroups(root) {
    var sheet = readJson(root.dataset.sheet);
    var rows = (sheet && sheet.rows) || [];
    var groups = [];
    var index = {};

    for (var i = 2; i < rows.length; i++) {
        var row = rows[i] || [];
        var vendor = String(row[8] || '').trim();
        var key = vendor.toLowerCase();

        if (vendor === '') {
            continue;
        }

        if (index[key] === undefined) {
            index[key] = groups.length;
            groups.push({ rows: [] });
        }

        groups[index[key]].rows.push(row);
    }

    return groups;
}

// Sheet Requisitions: satu nomor PR per kelompok vendor.
function requisitionRows(root) {
    return bomGroups(root).map(function (_, i) {
        return [i + 1, '', '*** NEW ***', '', '', '', 'Logistik', 'TG03'];
    });
}

// Kolom G BOM (Uom) per kode Sage, mulai baris 3.
function bomUnits(root) {
    var sheet = readJson(root.dataset.sheet);
    var rows = (sheet && sheet.rows) || [];
    var units = {};

    for (var i = 2; i < rows.length; i++) {
        var row = rows[i] || [];
        var key = String(row[2] || '')
            .trim()
            .toUpperCase();
        var unit = String(row[6] || '').trim();

        if (key !== '' && unit !== '') {
            units[key] = unit;
        }
    }

    return units;
}

// Sheet Requisition_Lines: satu baris per part BOM; B/C/D = nomor urut dalam PR.
function lineRows(root) {
    var out = [];

    bomGroups(root).forEach(function (group, i) {
        group.rows.forEach(function (row, n) {
            var seq = n + 1;

            out.push([
                i + 1,
                seq,
                seq,
                seq,
                row[2] || '', // Kode Sage
                'TG03',
                row[6] || '', // Uom dari BOM kolom G
                row[5] || '', // Qty/ Unit
                0, // UNITCOST
            ]);
        });
    });

    return out;
}

// Sheet Requisition_Header_Opt__Fields: satu baris per nomor PR, kolom A = nomor PR.
function headerOptionRows(root) {
    return requisitionRows(root).map(function (row) {
        return [row[0], '', ''];
    });
}

// Isi G dari Uom BOM dan I default 0 untuk baris yang belum punya nilai.
function fillLineDefaults(root, rows) {
    var units = bomUnits(root);

    for (var i = 1; i < rows.length; i++) {
        var row = rows[i] || (rows[i] = []);
        var key = String(row[4] == null ? '' : row[4])
            .trim()
            .toUpperCase();

        if (units[key]) {
            row[6] = units[key];
        }

        if (String(row[8] == null ? '' : row[8]).trim() === '') {
            row[8] = 0;
        }
    }
}

// Kolom A Header Opt Fields mengikuti kolom A sheet Requisitions, satu baris per PR.
function fillHeaderPr(root, rows) {
    var saved = readJson(root.dataset.prSheet);
    var source =
        saved && Array.isArray(saved[0]) && saved[0].length > 1
            ? saved[0]
            : [HEADERS[0]].concat(requisitionRows(root));

    for (var i = 1; i < rows.length && i < source.length; i++) {
        rows[i] = (rows[i] || []).slice();
        rows[i][0] = source[i][0] == null ? '' : source[i][0];
    }
}

function sheetRows(root, index) {
    var saved = readJson(root.dataset.prSheet);
    var pick = saved && Array.isArray(saved[index]) && saved[index].length > 1 ? saved[index] : null;

    // Sheet Header Opt Fields versi lama berisi satu baris per part; sekarang per PR.
    if (index === 2 && pick) {
        var prCount =
            saved && Array.isArray(saved[0]) && saved[0].length > 1
                ? saved[0].length
                : requisitionRows(root).length + 1;

        if (pick.length !== prCount) {
            pick = null;
        }
    }

    var rows =
        pick ||
        [HEADERS[index]].concat(
            index === 0 ? requisitionRows(root) : index === 1 ? lineRows(root) : headerOptionRows(root),
        );

    if (index === 1) {
        fillLineDefaults(root, rows);
    } else if (index === 2) {
        fillHeaderPr(root, rows);
    }

    return rows;
}

function trimRows(rows) {
    var end = rows.length;

    while (end > 1 && blankRow(rows[end - 1])) {
        end--;
    }

    return rows.slice(0, end);
}

function tableRows(table, width) {
    return trimRows(
        table.getData().map(function (row) {
            var out = [];

            for (var i = 0; i < width; i++) {
                var value = row['c' + i];
                out.push(value == null ? '' : String(value));
            }

            return out;
        }),
    );
}

function build(panel, index, rows, onChange, isMiss, canEdit) {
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
        // Baris 1 (judul kolom dari Sage) tetap terlihat saat sheet di-scroll,
        // lihat aturan position: sticky di style.css. Render basic supaya baris
        // pertama tidak dibuang virtual DOM saat di-scroll.
        // shortcut: semua baris dirender sekaligus; tinjau lagi kalau jumlah baris jauh lebih besar.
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
        // Tanpa hak edit PR: copy tetap boleh, paste tidak mengubah apa pun.
        clipboardPasteAction: canEdit ? 'range' : function () {
            return [];
        },
        editTriggerEvent: 'click',
        rowFormatter: function (row) {
            var isHead = row.getPosition() === 1;
            var yellow = YELLOW[index] || [];
            var miss = !isHead && isMiss(row);
            // Requisition_Lines: kolom E (kode) dan G (Uom) seperti BOM.
            // Sheet per PR: seluruh baris karena satu baris mewakili satu PR.
            var missFields = index === 1 ? ['c4', 'c6'] : null;

            row.getCells().forEach(function (cell) {
                var field = cell.getColumn().getField();

                // Kolom nomor baris tidak punya field; lewati.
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

    // Delete/Backspace bawaan Tabulator tidak mengecek sel yang terkunci;
    // kosongkan sendiri dan lewati baris 1.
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

    // Kolom B dan C sheet Header Opt Fields selalu berisi nilai yang sama.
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
    var dirty = false;
    var ready = false;
    var revision = 0;
    var pending = null;
    var timer = null;
    var missScope = (String(api).match(/customers\/(\d+)\/sheet/) || [])[1] || '';
    var missing = readMissing(missScope);
    var badPrs = new Set();

    function setStatus(text, state) {
        if (!status) {
            return;
        }

        status.textContent = text;
        status.classList.toggle('dirty', state === 'dirty');
        status.classList.toggle('saving', state === 'saving');
    }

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

    function isMissing(value) {
        var key = norm(value);

        return key !== '' && missing.codes.has(key);
    }

    // Baris BOM merah juga menandai baris PR yang sama (urutan per vendor):
    // kode Sage tidak dikenal atau Kode Drawing tidak cocok dengan Nama Part.
    function isMissingLine(row) {
        var line = row.getPosition() - 1;

        return missing.lines.has(line) || missing.drawing.has(line);
    }

    // Samakan kode (E) dan Uom (G) Requisition_Lines dengan BOM terbaru.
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

    // Nomor PR yang punya minimal satu baris merah.
    function refreshBadPrs() {
        var rows = tables[1]
            ? tables[1].getRows().map(function (row) {
                  return { data: row.getData(), missing: isMissing(row.getData().c4) || isMissingLine(row) };
              })
            : sheets[1].map(function (row, i) {
                  return {
                      data: { c0: row[0], c4: row[4] },
                      missing: isMissing(row[4]) || missing.lines.has(i) || missing.drawing.has(i),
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

    function save() {
        if (!api || pending || !canEdit) {
            return pending;
        }

        var rev = revision;

        setStatus('Menyimpan...', 'saving');

        pending = window.axios
            .put(api, payload())
            .then(function () {
                // Ada edit baru selama menyimpan: jangan tandai bersih.
                if (revision === rev) {
                    dirty = false;
                    setStatus('Tersimpan', '');
                } else {
                    schedule();
                }
            })
            .catch(function (error) {
                dirty = true;
                setStatus('Belum disimpan', 'dirty');

                var body = error && error.response && error.response.data;
                var message = body && body.message ? body.message : 'Sheet PR gagal disimpan.';

                window.Alert.error(message);
            })
            .finally(function () {
                pending = null;
            });

        return pending;
    }

    function schedule() {
        clearTimeout(timer);

        timer = setTimeout(function () {
            timer = null;

            if (!dirty) {
                return;
            }

            // Jangan simpan saat masih mengetik di sel; tunggu edit selesai.
            if (editing()) {
                schedule();
                return;
            }

            save();
        }, 1500);
    }

    function markDirty() {
        if (!ready || !canEdit) {
            return;
        }

        dirty = true;
        revision++;
        setStatus('Belum disimpan', 'dirty');
        schedule();
    }

    function flush() {
        if (!canEdit) {
            return;
        }

        try {
            var meta = document.querySelector('meta[name="csrf-token"]');

            // short: keepalive dibatasi ~64 KB, cukup untuk sheet PR saat ini.
            fetch(api, {
                method: 'PUT',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': meta ? meta.getAttribute('content') || '' : '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload()),
            }).catch(function () {});
        } catch (e) {
            // Halaman sudah ditutup; tidak ada tempat menampilkan error.
        }
    }

    window.addEventListener('pagehide', function () {
        if (root.isConnected && ready && dirty) {
            flush();
        }
    });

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
            tables[index] = build(panels[index], index, sheets[index], markDirty, function (row) {
                return index === 1
                    ? isMissing(row.getData().c4) || isMissingLine(row)
                    : badPrs.has(norm(row.getData().c0));
            }, canEdit);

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

    // Kode merah dari BOM Part Fabrikasi ikut tampil di sini tanpa muat ulang.
    watchMissing(missScope, function (next) {
        missing = next;
        applyRows();
        refreshMissing();
    });

    show(0);

    // Nomor PR di Header Opt Fields ikut berubah saat kolom A Requisitions diedit.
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

    ready = true;
    setStatus('Tersimpan', '');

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
