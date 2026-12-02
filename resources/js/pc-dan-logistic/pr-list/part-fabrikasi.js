import { TabulatorFull as Tabulator } from 'tabulator-tables';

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
const initialized = new WeakSet();

function columns(head) {
    return head.map(function (title, i) {
        var wrap = title === 'COMMENT';

        return {
            title: String.fromCharCode(65 + i),
            field: 'c' + i,
            width: WIDTHS[title] || 140,
            minWidth: 60,
            resizable: 'header',
            headerSort: false,
            headerHozAlign: 'center',
            editor: 'input',
            editorParams: { selectContents: true },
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
                '',
                row[5] || '', // Qty/ Unit
                '',
            ]);
        });
    });

    return out;
}

// Sheet Requisition_Header_Opt__Fields: satu baris per part seperti Requisition_Lines,
// kolom A = nomor PR; B/C diisi user.
function headerOptionRows(root) {
    var out = [];

    bomGroups(root).forEach(function (group, i) {
        group.rows.forEach(function () {
            out.push([i + 1, '', '']);
        });
    });

    return out;
}

function sheetRows(root, index) {
    var saved = readJson(root.dataset.prSheet);
    var generated =
        index === 0 ? requisitionRows(root) : index === 1 ? lineRows(root) : headerOptionRows(root);

    // Sheet tersimpan yang hanya berisi header berasal dari versi lama; generate ulang.
    if (saved && Array.isArray(saved[index]) && saved[index].length > 1) {
        return saved[index];
    }

    return [HEADERS[index]].concat(generated);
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

function build(panel, index, rows, onChange) {
    var head = HEADERS[index];

    var table = new Tabulator(panel, {
        data: data(rows, head.length),
        columns: columns(head),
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
        editTriggerEvent: 'click',
        rowFormatter: function (row) {
            var isHead = row.getPosition() === 1;
            var yellow = YELLOW[index] || [];

            row.getCells().forEach(function (cell) {
                var field = cell.getColumn().getField();

                // Kolom nomor baris tidak punya field; lewati.
                if (!field) {
                    return;
                }

                var el = cell.getElement();

                el.classList.toggle('bom-pr-head', isHead);
                el.classList.toggle('pr-yellow', isHead && yellow.indexOf(Number(field.slice(1))) > -1);
            });
        },
    });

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
    var sheets = HEADERS.map(function (_, index) {
        return sheetRows(root, index);
    });
    var tables = [];
    var dirty = false;
    var ready = false;
    var revision = 0;
    var pending = null;
    var timer = null;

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

    function save() {
        if (!api || pending) {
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
        if (!ready) {
            return;
        }

        dirty = true;
        revision++;
        setStatus('Belum disimpan', 'dirty');
        schedule();
    }

    function flush() {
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
            tables[index] = build(panels[index], index, sheets[index], markDirty);
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            show(Number(tab.dataset.sheet));
        });
    });

    show(0);
    ready = true;
    setStatus('Tersimpan', '');
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

document.addEventListener('livewire:navigated', init);
