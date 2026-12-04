// Kode Sage yang tidak ditemukan dibagikan dari BOM ke PR List lewat localStorage
// (untuk tab yang dibuka belakangan) dan BroadcastChannel (untuk tab yang sudah terbuka).
const PREFIX = 'sage-missing-items';
let channel = null;
let channelName = '';

function normalise(value) {
    // Payload { codes, lines, rows, drawing }; array saja = format lama (hanya kode).
    var codes = Array.isArray(value) ? value : (value && value.codes) || [];
    var lines = Array.isArray(value) ? [] : (value && value.lines) || [];
    var rows = Array.isArray(value) ? [] : (value && value.rows) || [];
    var drawing = Array.isArray(value) ? [] : (value && value.drawing) || [];
    var units = Array.isArray(value) ? [] : (value && value.units) || [];

    return {
        codes: new Set(
            (Array.isArray(codes) ? codes : [])
                .map(function (code) {
                    return String(code == null ? '' : code)
                        .trim()
                        .toUpperCase();
                })
                .filter(Boolean),
        ),
        lines: new Set(
            (Array.isArray(lines) ? lines : [])
                .map(Number)
                .filter(function (line) {
                    return line > 0;
                }),
        ),
        // [nomor baris PR, kode Sage, Uom] untuk menyegarkan sheet PR.
        rows: (Array.isArray(rows) ? rows : [])
            .map(function (row) {
                return [
                    Number(row && row[0]),
                    String((row && row[1]) == null ? '' : row[1]).trim(),
                    String((row && row[2]) == null ? '' : row[2]).trim(),
                ];
            })
            .filter(function (row) {
                return row[0] > 0 && row[1] !== '';
            }),
        // Nomor baris yang Kode Drawing-nya tidak cocok dengan Nama Part.
        drawing: new Set(
            (Array.isArray(drawing) ? drawing : [])
                .map(Number)
                .filter(function (line) {
                    return line > 0;
                }),
        ),
        // Nomor baris yang Uom-nya tidak cocok dengan STOCKUNIT Sage.
        units: new Set(
            (Array.isArray(units) ? units : [])
                .map(Number)
                .filter(function (line) {
                    return line > 0;
                }),
        ),
    };
}

function channelFor(scope) {
    var name = PREFIX + ':' + scope;

    if (!channel || channelName !== name) {
        if (channel) {
            channel.close();
        }

        channel = typeof BroadcastChannel === 'undefined' ? null : new BroadcastChannel(name);
        channelName = name;
    }

    return channel;
}

export function readMissing(scope) {
    try {
        return normalise(JSON.parse(localStorage.getItem(PREFIX + ':' + scope) || 'null'));
    } catch (e) {
        return normalise(null);
    }
}

export function publishMissing(scope, codes, lines, rows, drawing, units) {
    var data = normalise({ codes: codes, lines: lines, rows: rows, drawing: drawing, units: units });
    var payload = {
        codes: Array.from(data.codes),
        lines: Array.from(data.lines),
        rows: data.rows,
        drawing: Array.from(data.drawing),
        units: Array.from(data.units),
    };

    try {
        localStorage.setItem(PREFIX + ':' + scope, JSON.stringify(payload));
    } catch (e) {
        // Penyimpanan penuh/diblokir: tab yang sedang terbuka tetap dapat lewat channel.
    }

    if (channelFor(scope)) {
        channel.postMessage(payload);
    }
}

export function watchMissing(scope, callback) {
    var ch = channelFor(scope);

    if (ch) {
        ch.onmessage = function (event) {
            callback(normalise(event.data));
        };
    }
}
