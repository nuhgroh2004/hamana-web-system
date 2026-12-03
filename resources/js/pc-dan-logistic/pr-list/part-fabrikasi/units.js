// Jumlah unit mengalikan kolom H (OQORDERED) Requisition_Lines mulai baris 2.
// Nilai dasar diambil saat halaman dibuka.
// shortcut: edit H manual sebelum ganti unit akan tertimpa; upgrade kalau perlu simpan nilai dasar.
export function createUnitMultiplier(options) {
    var input = options.root.querySelector('#pr-unit');
    var rows = options.rows;
    var base = rows.map(function (row) {
        return row ? row[7] : '';
    });

    function apply() {
        var unit = parseInt(input.value, 10);

        if (!Number.isFinite(unit) || unit < 1) {
            unit = 1;
        }

        var table = options.table();
        var changed = false;

        if (table) {
            table.blockRedraw();
        }

        for (var i = 1; i < rows.length; i++) {
            if (!rows[i]) {
                continue;
            }

            var from = String(base[i] == null ? '' : base[i]).trim();
            var qty = Number(from);
            var value = from === '' || !Number.isFinite(qty) ? from : String(qty * unit);

            if (String(rows[i][7] == null ? '' : rows[i][7]) !== value) {
                rows[i] = rows[i].slice();
                rows[i][7] = value;
                changed = true;
            }

            var target = table && table.getRowFromPosition(i + 1);
            var cell = target && target.getCell('c7');

            if (cell && String(cell.getValue()) !== value) {
                cell.setValue(value);
            }
        }

        if (table) {
            table.restoreRedraw();
        }

        if (changed) {
            options.onChange();
        }
    }

    if (input) {
        input.disabled = !options.canEdit;
        input.addEventListener('input', apply);
    }
}
