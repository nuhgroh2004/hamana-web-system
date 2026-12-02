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

// Data contoh; nanti diganti dari backend.
const SHEETS = [
    [
        ['RQNHSEQ', 'DATE', 'RQNNUMBER', 'EXPARRIVAL', 'DESCRIPTIO', 'COMMENT', 'REQUESTBY', 'STCODE'],
        [1, '23/04/2026', '*** NEW ***', '30/04/2026', 'Description PR', 'Note:\nTanggal kedatangan akan di informasikan kembali sesuai kebutuhan dari produksi', 'Logistik', 'TG03'],
    ],
    [
        ['RQNHSEQ', 'RQNLREV', 'RQNLSEQ', 'RQNCSEQ', 'ITEMNO', 'LOCATION', 'ORDERUNIT', 'OQORDERED', 'UNITCOST'],
        [1, 1, 1, 1, 'CB.G0.G01.00025', 'TG03', 'TUBE', 20, 0],
        [1, 1, 1, 1, 'CB.G0.G01.00025', 'TG03', 'TUBE', 20, 0],
    ],
    [
        ['RQNHSEQ', 'OPTFIELD', 'VALUE'],
        [1, 'T-Model Carrier', 'T-Model Carrier'],
    ],
];

// Kolom (indeks 0 = A) baris 1 yang diberi warna kuning per sheet.
const YELLOW = [[0, 2], [0], [0, 1]];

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

function build(panel, index) {
    var rows = SHEETS[index];

    return new Tabulator(panel, {
        data: data(rows, rows[0].length),
        columns: columns(rows[0]),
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
            var head = row.getPosition() === 1;
            var yellow = YELLOW[index] || [];

            row.getCells().forEach(function (cell) {
                var field = cell.getColumn().getField();

                // Kolom nomor baris tidak punya field; lewati.
                if (!field) {
                    return;
                }

                var el = cell.getElement();

                el.classList.toggle('bom-pr-head', head);
                el.classList.toggle('pr-yellow', head && yellow.indexOf(Number(field.slice(1))) > -1);
            });
        },
    });
}

function init() {
    var root = document.getElementById('pr-sheet');

    if (!root || root.dataset.pr !== 'part-fabrikasi') {
        return;
    }

    var tabs = root.querySelectorAll('.pr-tabs [data-sheet]');
    var panels = root.querySelectorAll('.pr-sheet');
    var tables = [];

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
            tables[index] = build(panels[index], index);
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            show(Number(tab.dataset.sheet));
        });
    });

    show(0);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
