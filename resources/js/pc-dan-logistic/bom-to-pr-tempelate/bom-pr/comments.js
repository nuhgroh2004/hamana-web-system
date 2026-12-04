import { LETTERS } from './data';

// Komentar per sel E/F/G. Disimpan di sheet.comments, jadi ikut tersimpan
// bersama BOM tanpa tabel baru. Hanya penulis yang boleh mengubah/menghapus.
export function createComments(options) {
    var root = options.root;
    var table = options.table;
    var comments = options.comments;
    var canComment = options.canComment !== false;
    var userId = Number(options.userId);
    var userName = options.userName || 'Pengguna';
    var markDirty = options.markDirty;
    var pop = root.querySelector('#bom-comment-pop');
    var listEl = pop ? pop.querySelector('.bom-comment-list') : null;
    var form = pop ? pop.querySelector('.bom-comment-form') : null;
    var input = pop ? pop.querySelector('.bom-comment-input') : null;
    var titleEl = pop ? pop.querySelector('.bom-comment-pop-title') : null;
    var closeBtn = pop ? pop.querySelector('.bom-comment-pop-close') : null;
    var active = null;
    var lastRow = null;

    if (!pop || !listEl || !form || !input) {
        return { shiftRows: function () {} };
    }

    form.hidden = !canComment;

    function isCommentCol(col) {
        return col === 4 || col === 5 || col === 6;
    }

    function isOwn(comment) {
        return Number(comment.user_id) === userId;
    }

    function formatTime(value) {
        var date = new Date(value);

        return isNaN(date.getTime())
            ? ''
            : date.toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' });
    }

    function findCell(element) {
        var rowEl = element.closest('.tabulator-row');
        var row = rowEl
            ? table.getRows().find(function (candidate) {
                  return candidate.getElement() === rowEl;
              })
            : null;

        return row
            ? row.getCells().find(function (cell) {
                  return cell.getElement() === element;
              }) || null
            : null;
    }

    function reformat(rowNo) {
        var row = table.getRows().find(function (candidate) {
            return Number(candidate.getData()._row) === Number(rowNo);
        });

        if (row) {
            row.reformat();
        }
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

    function newId() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        return 'c' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10);
    }

    function item(comment) {
        var wrap = document.createElement('div');
        wrap.className = 'bom-comment-item';

        var meta = document.createElement('div');
        meta.className = 'bom-comment-meta';
        meta.textContent =
            (comment.user_name || 'Pengguna') +
            ' · ' +
            formatTime(comment.updated_at || comment.created_at);

        var text = document.createElement('div');
        text.className = 'bom-comment-text';
        text.textContent = comment.text;

        wrap.appendChild(meta);
        wrap.appendChild(text);

        if (canComment && isOwn(comment)) {
            var actions = document.createElement('div');
            actions.className = 'bom-comment-actions';

            var edit = document.createElement('button');
            edit.type = 'button';
            edit.className = 'bom-comment-link';
            edit.textContent = 'Ubah';
            edit.addEventListener('click', function () {
                startEdit(wrap, comment);
            });

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'bom-comment-link danger';
            remove.textContent = 'Hapus';
            remove.addEventListener('click', function () {
                deleteComment(comment);
            });

            actions.appendChild(edit);
            actions.appendChild(remove);
            wrap.appendChild(actions);
        }

        return wrap;
    }

    function startEdit(wrap, comment) {
        var textEl = wrap.querySelector('.bom-comment-text');
        var actionsEl = wrap.querySelector('.bom-comment-actions');
        var area = document.createElement('textarea');
        area.className = 'bom-comment-input';
        area.rows = 2;
        area.maxLength = 2000;
        area.value = comment.text;

        // Saat mengubah komentar, form "komentar baru" disembunyikan agar tidak
        // terlihat seperti membuka komentar baru.
        form.hidden = true;

        var actions = document.createElement('div');
        actions.className = 'bom-comment-actions';

        var save = document.createElement('button');
        save.type = 'button';
        save.className = 'bom-comment-send';
        save.textContent = 'Simpan';

        var cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'bom-comment-link';
        cancel.textContent = 'Batal';

        actions.appendChild(save);
        actions.appendChild(cancel);

        textEl.replaceWith(area);

        if (actionsEl) {
            actionsEl.replaceWith(actions);
        } else {
            wrap.appendChild(actions);
        }

        area.focus();

        save.addEventListener('click', function () {
            var value = area.value.trim();

            if (!value) {
                window.Alert.error('Komentar tidak boleh kosong.');
                return;
            }

            comment.text = value;
            comment.updated_at = new Date().toISOString();
            markDirty();
            reformat(active ? active.row : lastRow);
            render();
        });

        cancel.addEventListener('click', render);
    }

    function deleteComment(comment) {
        window.Alert.confirm({
            title: 'Hapus komentar?',
            message: 'Komentar ini akan dihapus permanen.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            var index = comments.indexOf(comment);

            if (index > -1) {
                comments.splice(index, 1);
            }

            markDirty();
            reformat(active ? active.row : lastRow);
            render();
            // Alert.confirm menahan dialog dalam keadaan "busy"; alert hasil ini
            // yang menutupnya, jika tidak spinner berputar sampai timeout.
            window.Alert.success('Komentar berhasil dihapus.');
        });
    }

    function render() {
        if (!active) {
            return;
        }

        form.hidden = !canComment;
        lastRow = active.row;
        titleEl.textContent =
            'Komentar ' + LETTERS[active.col] + ' baris ' + active.row;
        listEl.innerHTML = '';

        var items = comments.filter(function (comment) {
            return (
                Number(comment.row) === Number(active.row) &&
                Number(comment.col) === Number(active.col)
            );
        });

        if (!items.length) {
            var empty = document.createElement('p');
            empty.className = 'bom-comment-empty';
            empty.textContent = 'Belum ada komentar.';
            listEl.appendChild(empty);
        } else {
            items.forEach(function (comment) {
                listEl.appendChild(item(comment));
            });
        }
    }

    function openAt(cell, x, y) {
        var data = cell.getRow().getData();
        var col = Number(cell.getColumn().getField().slice(1));

        if (!isCommentCol(col) || Number(data._row) <= 2) {
            return;
        }

        active = { row: Number(data._row), col: col };
        render();
        place(x, y);
        input.value = '';
        input.focus();
    }

    root.addEventListener('contextmenu', function (event) {
        var element = event.target.closest && event.target.closest('.tabulator-cell');

        if (!element || !root.contains(element)) {
            return;
        }

        var cell = findCell(element);

        if (!cell) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        openAt(cell, event.clientX, event.clientY);
    });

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

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!canComment || !active) {
            return;
        }

        var value = input.value.trim();

        if (!value) {
            window.Alert.error('Komentar tidak boleh kosong.');
            return;
        }

        comments.push({
            id: newId(),
            row: active.row,
            col: active.col,
            text: value,
            user_id: userId,
            user_name: userName,
            created_at: new Date().toISOString(),
            updated_at: new Date().toISOString(),
        });

        input.value = '';
        markDirty();
        reformat(active.row);
        render();
    });

    // Saat baris disisipkan, komentar pada baris sesudahnya ikut bergeser.
    function shiftRows(afterRow) {
        comments.forEach(function (comment) {
            if (Number(comment.row) > Number(afterRow)) {
                comment.row = Number(comment.row) + 1;
            }
        });
    }

    return { shiftRows: shiftRows };
}
