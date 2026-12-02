export const COLS = 14;
export const MIN_ROWS = 500;
export const LETTERS = 'ABCDEFGHIJKLMN'.split('');
export const HEAD_FIELDS = ['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8'];
export const HEAD_ROW = ['', 'No', 'Kode Sage', 'Nama Part', 'Kode Drawing', 'Qty/ Unit', 'Uom', 'Line', 'Vendor', '', '', '', '', ''];
export const WIDTHS = [50, 60, 140, 260, 150, 90, 80, 140, 180, 100, 100, 100, 100, 100];

export function blankRow() {
    return Array(COLS).fill('');
}

export function isEmptyRow(row) {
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

export function initialRows(saved) {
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

export function toObject(row, index) {
    var out = { _row: index + 1 };

    for (var i = 0; i < COLS; i++) {
        out['c' + i] = row[i];
    }

    return out;
}

export function readSheet(root) {
    try {
        return JSON.parse(root.dataset.sheet || 'null');
    } catch (e) {
        return null;
    }
}
