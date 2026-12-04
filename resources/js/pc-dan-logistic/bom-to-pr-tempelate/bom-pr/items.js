import { publishMissing } from '../../sage-missing';

export function createItemSync(options) {
    var table = options.table;
    var unitsApi = options.unitsApi;
    var missScope = options.missScope;
    var state = options.state;
    var markDirty = options.markDirty;
    // Hak edit: tanpa hak penuh, data dari Sage tidak ditulis ke sel.
    var canSync = options.canSync !== false;
    var canSyncDrawing = options.canSyncDrawing !== false;
    var knownItems = null;
    var unknownItems = new Set();
    var itemInfo = new Map();
    var missTimer = null;

    function itemKey(value) {
        return String(value == null ? '' : value).trim().toUpperCase();
    }

    function rowKey(row) {
        var data = row.getData();

        return data._row != null && data._row <= 2 ? '' : itemKey(data.c2);
    }

    function isMissing(row) {
        var key = rowKey(row);

        return knownItems !== null && key !== '' && !knownItems.has(key);
    }

    // Kode drawing = teks dalam kurung terakhir pada Nama Part (D).
    function drawingCode(name) {
        var found = String(name == null ? '' : name).match(/\(([^()]+)\)/g);

        return found ? found[found.length - 1].slice(1, -1).trim() : '';
    }

    function drawingRaw(row) {
        return drawingCode(row.getData().c3);
    }

    // Nama Part baru dari Sage: Kode Drawing (E) ikut teks dalam kurungnya.
    function syncDrawingTo(row, name) {
        var raw = drawingCode(name);

        if (raw === '' || itemKey(row.getData().c4) === itemKey(raw)) {
            return false;
        }

        row.getCell('c4').setValue(raw);

        return true;
    }

    // Kode Drawing (E) berbeda dari yang tertulis di Nama Part (D).
    function isDrawingBad(row) {
        var expected = drawingRaw(row);

        return expected !== '' && itemKey(row.getData().c4) !== itemKey(expected);
    }

    // Uom (G) berbeda dari STOCKUNIT item Sage untuk Kode Sage (C).
    function isUnitBad(row) {
        var key = rowKey(row);

        if (key === '' || !itemInfo.has(key)) {
            return false;
        }

        var expected = itemInfo.get(key).unit == null ? '' : String(itemInfo.get(key).unit);

        return expected !== '' && itemKey(row.getData().c6) !== itemKey(expected);
    }

    // Isi Kode Drawing yang masih kosong dari Nama Part; yang sudah terisi
    // dibiarkan supaya ketidakcocokan lama tetap terlihat merah.
    function fillDrawings() {
        if (!canSyncDrawing) {
            return;
        }

        var wasBulk = state.bulk;
        var changed = false;

        state.bulk = true;

        table.getRows().forEach(function (row) {
            var raw = drawingRaw(row);

            if (raw === '' || String(row.getData().c4 == null ? '' : row.getData().c4).trim() !== '') {
                return;
            }

            row.getCell('c4').setValue(raw);
            changed = true;
        });

        state.bulk = wasBulk;

        if (changed) {
            table.getRows().forEach(function (row) {
                row.reformat();
            });
            markDirty();
            scheduleMissing();
        }
    }

    // Nama Part berubah: Kode Drawing mengikuti teks dalam kurung.
    function syncDrawing(row) {
        var raw = drawingRaw(row);
        var wasBulk = state.bulk;
        var changed = false;

        if (raw === '') {
            return;
        }

        state.bulk = true;

        if (String(row.getData().c4 == null ? '' : row.getData().c4) !== raw) {
            row.getCell('c4').setValue(raw);
            changed = true;
        }

        state.bulk = wasBulk;

        if (changed) {
            row.reformat();
            markDirty();
            scheduleMissing();
        }
    }

    function publishMissingItems() {
        if (knownItems === null) {
            return;
        }

        var codes = [];
        var lines = [];
        var entries = [];
        var drawing = [];
        var units = [];
        var groups = new Map();
        var line = 0;

        table.getRows().forEach(function (row) {
            var data = row.getData();

            if (data._row == null || data._row <= 2) {
                return;
            }

            var vendor = String(data.c8 == null ? '' : data.c8).trim().toLowerCase();

            if (vendor === '') {
                return;
            }

            if (!groups.has(vendor)) {
                groups.set(vendor, []);
            }

            groups.get(vendor).push(row);
        });

        groups.forEach(function (rows) {
            rows.forEach(function (row) {
                line++;

                var key = rowKey(row);
                var data = row.getData();

                if (key !== '') {
                    entries.push([line, key, String(data.c6 == null ? '' : data.c6).trim()]);
                }

                if (key !== '' && !knownItems.has(key)) {
                    if (codes.indexOf(key) === -1) {
                        codes.push(key);
                    }

                    lines.push(line);
                }

                if (isDrawingBad(row)) {
                    drawing.push(line);
                }

                if (isUnitBad(row)) {
                    units.push(line);
                }
            });
        });

        publishMissing(missScope, codes, lines, entries, drawing, units);
    }

    function checkNewItems() {
        if (!unitsApi || knownItems === null) {
            return;
        }

        var seen = {};
        var items = [];

        table.getRows().forEach(function (row) {
            var key = rowKey(row);

            if (key !== '' && !knownItems.has(key) && !unknownItems.has(key) && !seen[key]) {
                seen[key] = true;
                items.push(key);
            }
        });

        if (!items.length) {
            return;
        }

        window.axios
            .post(unitsApi, { items: items })
            .then(function (response) {
                var units = (response.data && response.data.units) || {};
                var names = (response.data && response.data.names) || {};

                items.forEach(function (key) {
                    if (Object.prototype.hasOwnProperty.call(units, key)) {
                        knownItems.add(key);
                        itemInfo.set(key, {
                            name: names[key] == null ? '' : String(names[key]),
                            unit: units[key] == null ? '' : String(units[key]),
                        });
                    } else {
                        unknownItems.add(key);
                    }
                });

                table.getRows().forEach(function (row) {
                    var key = rowKey(row);

                    if (key !== '' && items.indexOf(key) > -1 && itemInfo.has(key)) {
                        applyInfo(row, itemInfo.get(key));
                    }
                });

                table.getRows().forEach(function (row) {
                    row.reformat();
                });
                publishMissingItems();
            })
            .catch(function () {
                // Gagal cek: kode tetap merah sampai dicoba lagi.
            });
    }

    function scheduleMissing() {
        clearTimeout(missTimer);

        missTimer = setTimeout(function () {
            publishMissingItems();
            checkNewItems();
        }, 300);
    }

    function fillUnits() {
        if (!unitsApi) {
            return;
        }

        var seen = {};
        var items = [];

        table.getRows().forEach(function (row) {
            var key = rowKey(row);

            if (key !== '' && !seen[key]) {
                seen[key] = true;
                items.push(key);
            }
        });

        if (!items.length) {
            return;
        }

        window.axios
            .post(unitsApi, { items: items })
            .then(function (response) {
                var units = (response.data && response.data.units) || {};
                var names = (response.data && response.data.names) || {};
                var known = new Set();
                var changed = false;

                state.bulk = true;
                table.blockRedraw();

                table.getRows().forEach(function (row) {
                    var key = rowKey(row);

                    if (key === '' || !Object.prototype.hasOwnProperty.call(units, key)) {
                        return;
                    }

                    known.add(key);

                    var name = names[key] == null ? '' : String(names[key]);

                    if (canSync && name !== '' && String(row.getData().c3 == null ? '' : row.getData().c3) !== name) {
                        row.getCell('c3').setValue(name);
                        syncDrawingTo(row, name);
                        changed = true;
                    }

                    var next = units[key] == null ? '' : String(units[key]);

                    itemInfo.set(key, { name: name, unit: next });

                    // Uom yang sudah diisi dibiarkan; bedanya dari Sage ditandai
                    // merah, bukan ditimpa saat halaman dimuat ulang.
                    if (
                        canSync &&
                        String(row.getData().c6 == null ? '' : row.getData().c6).trim() === '' &&
                        next !== ''
                    ) {
                        row.getCell('c6').setValue(next);
                        changed = true;
                    }
                });

                table.restoreRedraw();
                state.bulk = false;
                knownItems = known;

                items.forEach(function (key) {
                    if (!known.has(key)) {
                        unknownItems.add(key);
                    }
                });

                publishMissingItems();
                table.getRows().forEach(function (row) {
                    row.reformat();
                });

                if (changed) {
                    markDirty();
                }
            })
            .catch(function (error) {
                var body = error && error.response && error.response.data;
                var message = body && body.message ? body.message : 'Tidak bisa menghubungi Sage 300. Satuan tidak diisi.';

                window.Alert.error(message);
            });
    }

    function applyInfo(row, info) {
        if (!canSync) {
            return;
        }

        var name = info.name == null ? '' : String(info.name);
        var unit = info.unit == null ? '' : String(info.unit);
        var data = row.getData();
        var wasBulk = state.bulk;
        var changed = false;

        state.bulk = true;

        if (name !== '' && String(data.c3 == null ? '' : data.c3) !== name) {
            row.getCell('c3').setValue(name);
            syncDrawingTo(row, name);
            changed = true;
        }

        // Kode Sage berganti: Uom ikut item baru, sama seperti Kode Drawing.
        if (String(data.c6 == null ? '' : data.c6) !== unit) {
            row.getCell('c6').setValue(unit);
            changed = true;
        }

        state.bulk = wasBulk;

        if (changed) {
            row.reformat();
            markDirty();
            scheduleMissing();
        }
    }

    // Kode Sage (C) kosong: Nama Part (D) dan Uom (G) ikut kosong karena
    // keduanya diambil dari item Sage.
    function clearLinked(row) {
        var data = row.getData();

        if (!canSync || (data._row != null && data._row <= 2)) {
            return;
        }

        var wasBulk = state.bulk;
        var changed = false;

        state.bulk = true;

        ['c3', 'c6'].forEach(function (field) {
            if (String(data[field] == null ? '' : data[field]).trim() !== '') {
                row.getCell(field).setValue('');
                changed = true;
            }
        });

        state.bulk = wasBulk;

        if (changed) {
            row.reformat();
            markDirty();
            scheduleMissing();
        }
    }

    function syncCode(row) {
        var key = rowKey(row);

        if (key === '') {
            clearLinked(row);
            return;
        }

        if (itemInfo.has(key)) {
            applyInfo(row, itemInfo.get(key));
        } else {
            scheduleMissing();
        }
    }

    return {
        fillDrawings: fillDrawings,
        fillUnits: fillUnits,
        isDrawingBad: isDrawingBad,
        isMissing: isMissing,
        isUnitBad: isUnitBad,
        rowKey: rowKey,
        scheduleMissing: scheduleMissing,
        syncCode: syncCode,
        syncDrawing: syncDrawing,
    };
}
