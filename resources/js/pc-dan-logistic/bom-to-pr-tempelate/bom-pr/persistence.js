import { blankRow, isEmptyRow, LETTERS, WIDTHS } from './data';

export function createPersistence(options) {
    var root = options.root;
    var api = options.api;
    var table = options.table;
    var heights = options.heights;
    var comments = options.comments || [];
    var history = options.history || [];
    var state = options.state;
    var status = options.status;
    var saveBtn = options.saveBtn;
    // Tanpa hak edit: jangan pernah menandai berubah atau mengirim simpan.
    var canSave = options.canSave !== false;
    var pendingSave = null;
    var saveTimer = null;

    function setStatus(text, value) {
        if (!status) {
            return;
        }

        status.textContent = text;
        status.classList.toggle('dirty', value === 'dirty');
        status.classList.toggle('saving', value === 'saving');
    }

    function scheduleSave() {
        clearTimeout(saveTimer);

        saveTimer = setTimeout(function () {
            saveTimer = null;

            if (!state.dirty) {
                return;
            }

            if (table.modules.edit && table.modules.edit.currentCell) {
                scheduleSave();
                return;
            }

            save().catch(function () {});
        }, 1500);
    }

    function markDirty() {
        if (!state.ready || !canSave) {
            return;
        }

        state.dirty = true;
        state.revision++;
        setStatus('Belum disimpan', 'dirty');
        scheduleSave();
    }

    function payload() {
        var rows = table.getData().map(function (row) {
            return LETTERS.map(function (_, i) {
                var value = row['c' + i];

                return value == null ? '' : String(value);
            });
        });

        while (rows.length > 2 && isEmptyRow(rows[rows.length - 1])) {
            rows.pop();
        }

        if (rows.length < 3 || !isEmptyRow(rows[rows.length - 1])) {
            rows.push(blankRow());
        }

        var sizes = {};

        LETTERS.forEach(function (_, i) {
            var column = table.getColumn('c' + i);

            sizes['c' + i] = column ? Math.round(column.getWidth()) : WIDTHS[i];
        });

        return {
            rows: rows,
            widths: sizes,
            heights: Object.assign({}, heights),
            comments: comments,
            history: history,
        };
    }

    function save() {
        if (pendingSave || !canSave) {
            return pendingSave;
        }

        var rev = state.revision;

        setStatus('Menyimpan...', 'saving');

        pendingSave = window.axios
            .put(api, { sheet: payload() })
            .then(function () {
                if (state.revision === rev) {
                    state.dirty = false;
                    setStatus('Tersimpan', '');
                } else {
                    scheduleSave();
                }
            })
            .catch(function (error) {
                state.dirty = true;
                setStatus('Belum disimpan', 'dirty');

                var body = error && error.response && error.response.data;
                var message = body && body.message ? body.message : 'BOM Part Fabrikasi gagal disimpan.';

                window.Alert.error(message);
                throw error;
            })
            .finally(function () {
                pendingSave = null;
            });

        return pendingSave;
    }

    function flush() {
        if (!canSave) {
            return;
        }

        try {
            var meta = document.querySelector('meta[name="csrf-token"]');

            // short: keepalive dibatasi ~64 KB, jadi simpan saat menutup tab bisa
            // gagal untuk sheet sangat besar; naikkan batas dengan endpoint ringkas
            // bila suatu saat dibutuhkan.
            fetch(api, {
                method: 'PUT',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': meta ? meta.getAttribute('content') || '' : '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ sheet: payload() }),
            }).catch(function () {});
        } catch (e) {
            // Halaman sudah ditutup; tidak ada tempat menampilkan error.
        }
    }

    function leave(href) {
        if (!state.dirty) {
            window.location.href = href;
            return;
        }

        window.Alert.save({
            title: 'Simpan BOM Part Fabrikasi?',
            message: 'Perubahan BOM Part Fabrikasi belum disimpan. Simpan sebelum meninggalkan halaman?',
            yes: 'Ya, simpan',
            no: 'Tidak, tinggalkan',
        }).then(function (ok) {
            if (!ok) {
                state.leaving = true;
                window.location.href = href;
                return;
            }

            save()
                .then(function () {
                    window.Alert.success('BOM Part Fabrikasi berhasil disimpan.').then(function () {
                        window.location.href = href;
                    });
                })
                .catch(function () {});
        });
    }

    root.bomPrGuard = function (event) {
        if (!root.isConnected || !state.dirty || event.defaultPrevented) {
            return;
        }

        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        var link = event.target.closest('a[href]');

        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }

        var href = link.getAttribute('href');

        if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) {
            return;
        }

        var url = new URL(link.href, window.location.href);

        if (url.origin !== window.location.origin || url.href === window.location.href) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        leave(url.href);
    };

    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            clearTimeout(saveTimer);
            saveTimer = null;

            save()
                .then(function () {
                    window.Alert.success('BOM Part Fabrikasi berhasil disimpan.');
                })
                .catch(function () {});
        });
    }

    window.addEventListener('beforeunload', function (event) {
        if (!root.isConnected || !state.dirty || state.leaving) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    window.addEventListener('pagehide', function () {
        if (root.isConnected && state.dirty && !state.leaving) {
            flush();
        }
    });

    return {
        markDirty: markDirty,
        setStatus: setStatus,
    };
}
