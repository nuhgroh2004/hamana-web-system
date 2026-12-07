import assert from 'node:assert/strict';
import test from 'node:test';
import { sheetRows } from '../../resources/js/pc-dan-logistic/pr-list/part-fabrikasi/data.js';

const HEAD = ['', 'No', 'Kode Sage', 'Nama Part', 'Kode Drawing', 'Qty/ Unit', 'Uom', 'Line', 'Vendor'];

function bom(rows) {
    return { rows: [[''], HEAD].concat(rows) };
}

function lines(sheet, prSheet) {
    return sheetRows({ dataset: { sheet: JSON.stringify(sheet), prSheet: prSheet || 'null' } }, 1);
}

const base = bom([
    ['', '1', 'A1', 'Part A1', 'D1', '1', 'PCE', 'A', 'AAA'],
    ['', '2', 'A2', 'Part A2', 'D2', '2', 'PCE', 'B', 'AAA'],
    ['', '3', 'B1', 'Part B1', 'D3', '3', 'PCE', 'C', 'BBB'],
    ['', '4', 'A1', 'Part A1 lagi', 'D4', '4', 'PCE', 'D', 'AAA'],
]);

test('baris baru di tengah ikut kelompok vendor, bukan paling bawah', () => {
    const sheet = bom([
        ['', '1', 'A1', 'Part A1', 'D1', '1', 'PCE', 'A', 'AAA'],
        ['', '2', 'A3', 'Part A3', 'D5', '50', 'PCE', 'B', 'AAA'],
        ['', '3', 'A2', 'Part A2', 'D2', '2', 'PCE', 'C', 'AAA'],
        ['', '4', 'B1', 'Part B1', 'D3', '3', 'PCE', 'D', 'BBB'],
    ]);

    const rows = lines(sheet).slice(1);

    assert.deepEqual(
        rows.map((row) => [row[0], row[1], row[4]]),
        [
            [1, 1, 'A1'],
            [1, 2, 'A3'],
            [1, 3, 'A2'],
            [2, 1, 'B1'],
        ],
    );
});

test('hapus baris menghapus line dan mengurutkan ulang nomor', () => {
    const sheet = bom([
        ['', '1', 'A1', 'Part A1', 'D1', '1', 'PCE', 'A', 'AAA'],
        ['', '2', 'B1', 'Part B1', 'D3', '3', 'PCE', 'C', 'BBB'],
        ['', '3', 'A1', 'Part A1 lagi', 'D4', '4', 'PCE', 'D', 'AAA'],
    ]);

    const rows = lines(sheet).slice(1);

    assert.deepEqual(
        rows.map((row) => [row[0], row[1], row[4]]),
        [
            [1, 1, 'A1'],
            [1, 2, 'A1'],
            [2, 1, 'B1'],
        ],
    );
});

test('Location dan Unit Cost isian user dipertahankan, Qty/Uom ikut BOM', () => {
    const saved = {
        prSheet: JSON.stringify([
            [['RQNHSEQ']],
            [
                ['RQNHSEQ', 'RQNLREV', 'RQNLSEQ', 'RQNCSEQ', 'ITEMNO', 'LOCATION', 'ORDERUNIT', 'OQORDERED', 'UNITCOST'],
                ['1', '1', '1', '1', 'A1', 'TG03', 'PCE', '11', '9'],
                ['1', '2', '2', '2', 'A2', 'GUDANG', 'PCE', '22', '8'],
                ['2', '1', '1', '1', 'B1', 'TG03', 'PCE', '33', '7'],
            ],
            [],
        ]),
    };

    const rows = lines(base, saved.prSheet).slice(1);

    assert.deepEqual(
        rows.map((row) => [row[0], row[1], row[4], row[5], row[6], row[7], row[8]]),
        [
            [1, 1, 'A1', 'TG03', 'PCE', '1', '9'],
            [1, 2, 'A2', 'GUDANG', 'PCE', '2', '8'],
            [1, 3, 'A1', 'TG03', 'PCE', '4', 0],
            [2, 1, 'B1', 'TG03', 'PCE', '3', '7'],
        ],
    );
});

test('baris PR tersimpan yang itemnya sudah tidak ada di BOM dibuang', () => {
    const saved = JSON.stringify([
        [['RQNHSEQ']],
        [
            ['RQNHSEQ', 'RQNLREV', 'RQNLSEQ', 'RQNCSEQ', 'ITEMNO', 'LOCATION', 'ORDERUNIT', 'OQORDERED', 'UNITCOST'],
            ['1', '1', '1', '1', 'A1', 'TG03', 'PCE', '11', '9'],
            ['1', '2', '2', '2', 'LAMA', 'TG03', 'PCE', '99', '9'],
        ],
        [],
    ]);

    const rows = lines(base, saved).slice(1);

    assert.deepEqual(
        rows.map((row) => row[4]),
        ['A1', 'A2', 'A1', 'B1'],
    );
});

test('ganti Qty/Unit di BOM mengubah Qty sheet PR walau ada nilai lama', () => {
    const saved = JSON.stringify([
        [],
        [
            ['RQNHSEQ', 'RQNLREV', 'RQNLSEQ', 'RQNCSEQ', 'ITEMNO', 'LOCATION', 'ORDERUNIT', 'OQORDERED', 'UNITCOST'],
            ['1', '1', '1', '1', 'A1', 'TG03', 'PCE', '11', '9'],
        ],
        [],
    ]);
    const edited = bom(base.rows.slice(2).map((row) => row.slice()));

    edited.rows[2][5] = '42';

    assert.deepEqual(
        lines(edited, saved)
            .slice(1)
            .map((row) => row[7]),
        ['42', '2', '4', '3'],
    );
});

// Harapan independen: PR = grup vendor BOM sesuai kemunculan pertama.
function expectedLines(sheet) {
    const groups = [];
    const seen = {};

    sheet.rows.slice(2).forEach((row) => {
        const vendor = String(row[8] == null ? '' : row[8]).trim();

        if (vendor === '') {
            return;
        }

        const key = vendor.toLowerCase();

        if (seen[key] === undefined) {
            seen[key] = groups.length;
            groups.push([]);
        }

        groups[seen[key]].push(row);
    });

    return groups.flatMap((rows, group) =>
        rows.map((row, n) => [group + 1, n + 1, n + 1, n + 1, row[2] || '', row[5] || '']),
    );
}

function actualLines(sheet) {
    return lines(sheet)
        .slice(1)
        .map((row) => [row[0], row[1], row[2], row[3], row[4], row[7]]);
}

const edits = {
    'ganti Qty/Unit baris pertama': (rows) => {
        rows[2][5] = '77';
    },
    'ganti Qty/Unit baris tengah': (rows) => {
        rows[4][5] = '88';
    },
    'ganti Qty/Unit baris terakhir': (rows) => {
        rows[5][5] = '99';
    },
    'ganti Uom': (rows) => {
        rows[3][6] = 'SET';
    },
    'ganti Kode Sage': (rows) => {
        rows[3][2] = 'A9';
    },
    'ganti vendor ke vendor yang sudah ada': (rows) => {
        rows[5][8] = 'BBB';
    },
    'ganti vendor ke vendor baru': (rows) => {
        rows[3][8] = 'CCC';
    },
    'kosongkan vendor': (rows) => {
        rows[3][8] = '';
    },
    'tambah baris di tengah': (rows) => {
        rows.splice(3, 0, ['', '5', 'A5', 'Part A5', 'D5', '5', 'PCE', 'E', 'AAA']);
    },
    'hapus baris': (rows) => {
        rows.splice(2, 1);
    },
};

test('audit: semua edit BOM tetap menaruh baris PR di grup yang benar', () => {
    for (const [name, mutate] of Object.entries(edits)) {
        const sheet = bom(base.rows.slice(2).map((row) => row.slice()));

        mutate(sheet.rows);

        assert.deepEqual(actualLines(sheet), expectedLines(sheet), name);
    }
});
