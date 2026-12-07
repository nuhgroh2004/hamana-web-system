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

test('nilai yang sudah diisi user ikut pindah bersama itemnya', () => {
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
        rows.map((row) => [row[0], row[1], row[4], row[5], row[7], row[8]]),
        [
            [1, 1, 'A1', 'TG03', '11', '9'],
            [1, 2, 'A2', 'GUDANG', '22', '8'],
            [1, 3, 'A1', 'TG03', '4', 0],
            [2, 1, 'B1', 'TG03', '33', '7'],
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
