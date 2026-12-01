import { TabulatorFull as Tabulator } from 'tabulator-tables';

const MIN_ROWS = 500;
// Kolom B dihapus: sheet hanya berisi kolom A lalu C sampai N.
const LETTERS = ['A', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N'];
const COLS = LETTERS.length;
const HEAD_FIELDS = ['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8'];
const HEAD_ROW = ['', 'No', 'Kode Sage', 'Nama Part', 'Kode Drawing', 'Qty/ Unit', 'Uom', 'Line', 'Vendor', '', '', '', ''];
const WIDTHS = [50, 60, 140, 260, 150, 90, 80, 140, 180, 100, 100, 100, 100];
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

function toObject(row) {
    var out = {};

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
    var saved = readSheet(root);
    var heights = Object.assign({}, (saved && saved.heights) || {});
    var widths = (saved && saved.widths) || {};
    var dirty = false;
    var ready = false;
    var leaving = false;
    var pendingSave = null;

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
            resizable: true,
            headerSort: false,
            headerHozAlign: 'center',
            editor: 'input',
        };
    });

    var table = new Tabulator(grid, {
        data: initialRows(saved && saved.rows).map(toObject),
        columns: columns,
        rowHeader: {
            formatter: 'rownum',
            headerSort: false,
            hozAlign: 'center',
            resizable: true,
            frozen: true,
            width: 50,
        },
        layout: 'fitData',
        height: 'calc(100vh - 260px)',
        minHeight: 320,
        resizableRows: true,
        resizableRowGuide: true,
        selectableRange: true,
        clipboard: true,
        clipboardCopyStyled: false,
        clipboardPasteParser: 'range',
        clipboardPasteAction: 'range',
        editTriggerEvent: 'dblclick',
        rowFormatter: function (row) {
            var isHead = row.getPosition() === 2;

            row.getCells().forEach(function (cell) {
                var field = cell.getField();

                if (HEAD_FIELDS.indexOf(field) > -1) {
                    cell.getElement().classList.toggle('bom-pr-head', isHead);
                }
            });
        },
    });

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
        setStatus('Belum disimpan', 'dirty');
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

        Object.keys(heights).forEach(function (position) {
            if (Number(position) > rows.length) {
                delete heights[position];
            }
        });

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

    function save() {
        if (pendingSave) {
            return pendingSave;
        }

        setStatus('Menyimpan...', 'saving');

        pendingSave = window.axios
            .put(api, { sheet: payload() })
            .then(function () {
                dirty = false;
                setStatus('Tersimpan', '');
            })
            .catch(function (error) {
                dirty = true;
                setStatus('Belum disimpan', 'dirty');

                var body = error && error.response && error.response.data;
                var message = body && body.message ? body.message : 'BOM-PR gagal disimpan.';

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
            title: 'Simpan BOM-PR?',
            message: 'Perubahan BOM-PR belum disimpan. Simpan sebelum meninggalkan halaman?',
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
                    window.Alert.success('BOM-PR berhasil disimpan.').then(function () {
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

    table.on('dataChanged', function () {
        if (!ready) {
            return;
        }

        markDirty();
        ensureBottomBlank();
    });

    table.on('columnResized', markDirty);

    table.on('rowResized', function (row) {
        if (!ready) {
            return;
        }

        heights[row.getPosition()] = Math.round(row.getHeight());
        markDirty();
    });

    table.on('tableBuilt', function () {
        Object.keys(heights).forEach(function (position) {
            var row = table.getRowFromPosition(Number(position));

            if (row) {
                row.setHeight(Number(heights[position]));
            }
        });

        ready = true;
        setStatus('Tersimpan', '');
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
