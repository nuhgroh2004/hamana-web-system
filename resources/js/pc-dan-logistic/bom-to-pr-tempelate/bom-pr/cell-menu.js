// Klik kanan sel E-I: pilih Komentar (E-G) atau History (F-I).
export function createCellMenu(options) {
    var root = options.root;
    var table = options.table;
    var comments = options.comments;
    var history = options.history;
    var menu = root.querySelector('#bom-cell-menu');
    var commentBtn = menu ? menu.querySelector('[data-action="comment"]') : null;
    var historyBtn = menu ? menu.querySelector('[data-action="history"]') : null;
    var cell = null;

    if (!menu || !commentBtn || !historyBtn) {
        return;
    }

    function findCell(element) {
        var rowEl = element.closest('.tabulator-row');
        var row = rowEl
            ? table.getRows().find(function (candidate) {
                  return candidate.getElement() === rowEl;
              })
            : null;

        return row
            ? row.getCells().find(function (found) {
                  return found.getElement() === element;
              }) || null
            : null;
    }

    function close() {
        menu.hidden = true;
    }

    function place(x, y) {
        menu.hidden = false;

        var rect = menu.getBoundingClientRect();
        var left = Math.min(x, window.innerWidth - rect.width - 8);
        var top = Math.min(y, window.innerHeight - rect.height - 8);

        menu.style.left = Math.max(8, left) + 'px';
        menu.style.top = Math.max(8, top) + 'px';
    }

    root.addEventListener('contextmenu', function (event) {
        var element = event.target.closest && event.target.closest('.tabulator-cell');

        if (!element || !root.contains(element)) {
            return;
        }

        var found = findCell(element);

        if (!found) {
            return;
        }

        var col = Number(found.getColumn().getField().slice(1));
        var row = Number(found.getRow().getData()._row);
        var canComment = col >= 4 && col <= 6 && row > 2;
        var canHistory = col >= 5 && col <= 8 && row > 2;

        if (!canComment && !canHistory) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        cell = found;
        commentBtn.hidden = !canComment;
        historyBtn.hidden = !canHistory;
        place(event.clientX, event.clientY);
    });

    function open(popup) {
        if (!cell) {
            return;
        }

        var rect = menu.getBoundingClientRect();
        close();
        popup.openAt(cell, rect.left, rect.top);
    }

    commentBtn.addEventListener('click', function () {
        open(comments);
    });

    historyBtn.addEventListener('click', function () {
        open(history);
    });

    document.addEventListener('mousedown', function (event) {
        if (!menu.hidden && !menu.contains(event.target)) {
            close();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (!menu.hidden && event.key === 'Escape') {
            close();
        }
    });
}
