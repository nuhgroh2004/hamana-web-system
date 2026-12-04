import { LETTERS } from './data';

// Riwayat perubahan sel F-I. Isi awal sel kosong tidak dicatat; perubahan
// berikutnya dicatat dan sel tetap kuning meski nilainya kembali ke awal.
export function createCellHistory(options) {
    var root = options.root;
    var table = options.table;
    var log = options.log;
    var userId = Number(options.userId);
    var userName = options.userName || 'Pengguna';
    var pop = root.querySelector('#bom-history-pop');
    var listEl = pop ? pop.querySelector('.bom-history-list') : null;
    var titleEl = pop ? pop.querySelector('.bom-history-pop-title') : null;
    var closeBtn = pop ? pop.querySelector('.bom-history-pop-close') : null;
    var active = null;

    if (!pop || !listEl || !titleEl) {
        return {
            record: function () {},
            shiftRows: function () {},
            deleteRow: function () {},
            openAt: function () {},
            close: function () {},
        };
    }

    function isHistoryCol(col) {
        return col >= 5 && col <= 8;
    }

    function formatTime(value) {
        var date = new Date(value);

        return isNaN(date.getTime())
            ? ''
            : date.toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' });
    }

    function close() {
        pop.hidden = true;
    }

    function place(x, y) {
        pop.hidden = false;

        var rect = pop.getBoundingClientRect();
        var left = Math.min(x, window.innerWidth - rect.width - 8);
        var top = Math.min(y, window.innerHeight - rect.height - 8);

        pop.style.left = Math.max(8, left) + 'px';
        pop.style.top = Math.max(8, top) + 'px';
    }

    function valueEl(text) {
        var el = document.createElement('span');
        el.className = 'bom-history-value';
        el.textContent = text === '' ? '(kosong)' : text;

        return el;
    }

    function item(entry) {
        var wrap = document.createElement('div');
        wrap.className = 'bom-history-item';

        var meta = document.createElement('div');
        meta.className = 'bom-history-meta';
        meta.textContent =
            (entry.user_name || 'Pengguna') + ' · ' + formatTime(entry.at);

        var change = document.createElement('div');
        change.className = 'bom-history-change';
        var arrow = document.createElement('span');
        arrow.className = 'bom-history-arrow';
        arrow.textContent = '→';

        change.appendChild(valueEl(String(entry.from == null ? '' : entry.from)));
        change.appendChild(arrow);
        change.appendChild(valueEl(String(entry.to == null ? '' : entry.to)));

        wrap.appendChild(meta);
        wrap.appendChild(change);

        return wrap;
    }

    function render() {
        if (!active) {
            return;
        }

        titleEl.textContent =
            'History ' + LETTERS[active.col] + ' baris ' + active.row;
        listEl.innerHTML = '';

        var items = log
            .filter(function (entry) {
                return (
                    Number(entry.row) === Number(active.row) &&
                    Number(entry.col) === Number(active.col)
                );
            })
            .reverse();

        if (!items.length) {
            var empty = document.createElement('p');
            empty.className = 'bom-comment-empty';
            empty.textContent = 'Belum ada perubahan.';
            listEl.appendChild(empty);
        } else {
            items.forEach(function (entry) {
                listEl.appendChild(item(entry));
            });
        }
    }

    function openAt(cell, x, y) {
        var data = cell.getRow().getData();
        var col = Number(cell.getColumn().getField().slice(1));

        if (!isHistoryCol(col) || Number(data._row) <= 2) {
            return;
        }

        active = { row: Number(data._row), col: col };
        render();
        place(x, y);
    }

    // Isi pertama kali pada sel kosong tidak dicatat, supaya sel awal yang
    // baru diisi tidak langsung kuning. Setelah punya riwayat, semua perubahan
    // dicatat, termasuk mengosongkan lalu mengisi lagi.
    function record(cell, from, to) {
        var col = Number(cell.getColumn().getField().slice(1));
        var row = Number(cell.getRow().getData()._row);
        var oldValue = String(from == null ? '' : from);
        var newValue = String(to == null ? '' : to);

        if (!isHistoryCol(col) || row <= 2 || oldValue === newValue) {
            return;
        }

        var hasEntries = log.some(function (entry) {
            return Number(entry.row) === row && Number(entry.col) === col;
        });

        if (oldValue.trim() === '' && !hasEntries) {
            return;
        }

        log.push({
            row: row,
            col: col,
            from: oldValue,
            to: newValue,
            user_id: userId,
            user_name: userName,
            at: new Date().toISOString(),
        });
    }

    function shiftRows(afterRow) {
        log.forEach(function (entry) {
            if (Number(entry.row) > Number(afterRow)) {
                entry.row = Number(entry.row) + 1;
            }
        });
    }

    // Saat baris dihapus, history baris itu ikut hilang dan baris sesudahnya naik.
    function deleteRow(rowNo) {
        for (var i = log.length - 1; i >= 0; i--) {
            var row = Number(log[i].row);

            if (row === Number(rowNo)) {
                log.splice(i, 1);
            } else if (row > Number(rowNo)) {
                log[i].row = row - 1;
            }
        }
    }

    document.addEventListener('mousedown', function (event) {
        if (!pop.hidden && !pop.contains(event.target)) {
            close();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (!pop.hidden && event.key === 'Escape') {
            close();
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', close);
    }

    return {
        record: record,
        shiftRows: shiftRows,
        deleteRow: deleteRow,
        openAt: openAt,
        close: close,
    };
}
