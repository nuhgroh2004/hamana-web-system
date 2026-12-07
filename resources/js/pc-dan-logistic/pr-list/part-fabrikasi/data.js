export const ROWS = 100;
export const WIDTHS = {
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

export const HEADERS = [
    ['RQNHSEQ', 'DATE', 'RQNNUMBER', 'EXPARRIVAL', 'DESCRIPTIO', 'COMMENT', 'REQUESTBY', 'STCODE'],
    ['RQNHSEQ', 'RQNLREV', 'RQNLSEQ', 'RQNCSEQ', 'ITEMNO', 'LOCATION', 'ORDERUNIT', 'OQORDERED', 'UNITCOST'],
    ['RQNHSEQ', 'OPTFIELD', 'VALUE'],
];

export const YELLOW = [[0, 2], [0], [0, 1]];
export const PROJECT_OPTIONS = [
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

export function blankRow(row) {
    return row.every(function (value) {
        return String(value == null ? '' : value).trim() === '';
    });
}

export function data(rows, width) {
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

export function readJson(value) {
    try {
        return JSON.parse(value || 'null');
    } catch (e) {
        return null;
    }
}

export function norm(value) {
    return String(value == null ? '' : value)
        .trim()
        .toUpperCase();
}

// Baris data sheet PR tersimpan (tanpa baris judul).
function savedRows(root, index) {
    var saved = readJson(root.dataset.prSheet);

    return saved && Array.isArray(saved[index]) && saved[index].length > 1
        ? saved[index].slice(1)
        : [];
}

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

// Susunan baris selalu dari BOM; nilai yang diisi user dipertahankan per nomor PR.
// shortcut: bila urutan vendor berubah, nilai ikut nomor PR (bukan nama vendor).
function requisitionRows(root) {
    var saved = savedRows(root, 0);

    return bomGroups(root).map(function (_, i) {
        var row = [i + 1, '', '*** NEW ***', '', '', '', 'Logistik', 'TG03'];
        var previous = saved[i];

        if (previous) {
            for (var c = 1; c < row.length; c++) {
                row[c] = previous[c] == null ? '' : previous[c];
            }
        }

        return row;
    });
}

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

function savedLineIndex(root) {
    var index = {};

    savedRows(root, 1).forEach(function (row) {
        var key = norm(row[0]) + '|' + norm(row[4]);

        if (norm(row[4]) !== '') {
            (index[key] = index[key] || []).push(row);
        }
    });

    return index;
}

function lineRows(root) {
    var out = [];
    var saved = savedLineIndex(root);
    var used = {};

    bomGroups(root).forEach(function (group, i) {
        group.rows.forEach(function (row, n) {
            var seq = n + 1;
            var item = row[2] || '';
            var key = (i + 1) + '|' + norm(item);
            var previous = null;

            if (norm(item) !== '' && saved[key]) {
                used[key] = used[key] || 0;
                previous = saved[key][used[key]] || null;
                used[key]++;
            }

            out.push([
                i + 1,
                seq,
                seq,
                seq,
                item,
                previous && previous[5] != null ? previous[5] : 'TG03',
                row[6] || '',
                previous && previous[7] != null ? previous[7] : row[5] || '',
                previous && previous[8] != null ? previous[8] : 0,
            ]);
        });
    });

    return out;
}

function headerOptionRows(root) {
    var saved = savedRows(root, 2);

    return bomGroups(root).map(function (_, i) {
        var previous = saved[i];

        return [
            i + 1,
            previous && previous[1] != null ? previous[1] : '',
            previous && previous[2] != null ? previous[2] : '',
        ];
    });
}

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

// Kolom B sheet Requisition_Header_Opt__Fields selalu "PRMONITOR".
function fillMonitor(rows) {
    for (var i = 1; i < rows.length; i++) {
        if (!rows[i] || rows[i][1] === 'PRMONITOR') {
            continue;
        }

        rows[i] = rows[i].slice();
        rows[i][1] = 'PRMONITOR';
    }
}

export function sheetRows(root, index) {
    var rows = [HEADERS[index]].concat(
        index === 0 ? requisitionRows(root) : index === 1 ? lineRows(root) : headerOptionRows(root),
    );

    if (index === 1) {
        fillLineDefaults(root, rows);
    } else if (index === 2) {
        fillMonitor(rows);
    }

    return rows;
}

export function trimRows(rows) {
    var end = rows.length;

    while (end > 1 && blankRow(rows[end - 1])) {
        end--;
    }

    // Sheet baru berisi angka bawaan (mis. nomor urut); simpan selalu sebagai teks
    // agar lolos validasi server walau tab-nya belum pernah dibuka.
    return rows.slice(0, end).map(function (row) {
        return row.map(function (value) {
            return value == null ? '' : String(value);
        });
    });
}

export function tableRows(table, width) {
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
