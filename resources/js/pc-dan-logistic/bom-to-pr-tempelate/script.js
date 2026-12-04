const initializedBomRoots = new WeakSet();

function initBomPages() {
    document.querySelectorAll('.bom').forEach(function (root) {
        if (initializedBomRoots.has(root)) {
            return;
        }

        initializedBomRoots.add(root);
        setupBomPage(root);
    });
}

function setupBomPage(root) {
    var $ = function (id) {
        return root.querySelector('#' + id);
    };

    var tb = $('tb'),
        q = $('q'),
        sc = $('sc'),
        dlg = $('dlg'),
        dt = $('dt'),
        st = $('st'),
        fNama = $('f-nama'),
        fDesk = $('f-desk'),
        add = $('add');

    if (!tb || !q || !sc || !dlg || !dt || !st || !fNama || !add) {
        return;
    }

    var kind = root.dataset.kind,
        noun = root.dataset.noun || kind,
        api = root.dataset.api,
        rowUrl = root.dataset.rowUrl || '',
        cols = root.dataset.cols || '4',
        canCreate = root.dataset.canCreate === '1',
        canEdit = root.dataset.canEdit === '1',
        canDelete = root.dataset.canDelete === '1',
        rows = [],
        editing = null,
        iconEdit = ($('ic-edit') || {}).innerHTML || '',
        iconDel = ($('ic-del') || {}).innerHTML || '';

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    function cap(v) {
        return v.charAt(0).toUpperCase() + v.slice(1);
    }

    function p2(n) {
        return ('0' + n).slice(-2);
    }

    function fmt(iso) {
        if (!iso) {
            return '-';
        }

        var d = new Date(iso);

        if (isNaN(d)) {
            return '-';
        }

        return (
            p2(d.getDate()) +
            '/' +
            p2(d.getMonth() + 1) +
            '/' +
            d.getFullYear() +
            ' ' +
            p2(d.getHours()) +
            ':' +
            p2(d.getMinutes())
        );
    }

    function byId(id) {
        return rows.filter(function (r) {
            return String(r.id) === String(id);
        })[0];
    }

    function fail(e) {
        var body = e && e.response && e.response.data;
        var errors = body && body.errors;
        var first = errors
            ? errors[Object.keys(errors)[0]][0]
            : (body && body.message) || 'Data gagal diproses.';

        window.Alert.error(first);
    }

    function actions(r) {
        var html = '';

        if (canEdit) {
            html +=
                '<button type="button" class="ib" data-edit="' +
                r.id +
                '" title="Edit" aria-label="Edit">' +
                iconEdit +
                '</button>';
        }

        if (canDelete) {
            html +=
                '<button type="button" class="ib rm" data-del="' +
                r.id +
                '" title="Hapus" aria-label="Hapus">' +
                iconDel +
                '</button>';
        }

        return '<td class="ac">' + html + '</td>';
    }

    function rowHtml(r, i) {
        var open = rowUrl ? ' data-id="' + r.id + '" tabindex="0"' : '';
        var no = '<td class="no">' + (i + 1) + '</td>';

        if (kind === 'project') {
            return (
                '<tr' +
                open +
                '>' +
                no +
                '<td class="nm">' +
                esc(r.nama) +
                '</td><td class="ds">' +
                esc(r.deskripsi || '-') +
                '</td>' +
                actions(r) +
                '</tr>'
            );
        }

        if (kind === 'type') {
            return '<tr' + open + '>' + no + '<td class="nm">' + esc(r.nama) + '</td>' + actions(r) + '</tr>';
        }

        return (
            '<tr' +
            open +
            '>' +
            no +
            '<td class="nm">' +
            esc(r.nama) +
            '</td><td class="ds">' +
            esc(r.deskripsi || '-') +
            '</td><td class="tg" data-l="Dibuat">' +
            fmt(r.created_at) +
            '</td><td class="tg" data-l="Diperbarui">' +
            fmt(r.updated_at) +
            '</td>' +
            actions(r) +
            '</tr>'
        );
    }

    function render() {
        var needle = q.value.trim().toLowerCase();
        var list = rows.filter(function (r) {
            if (!needle) {
                return true;
            }

            var hay = (r.nama + ' ' + (r.deskripsi || '')).toLowerCase();

            if (kind === 'customer') {
                hay += ' ' + fmt(r.created_at) + ' ' + fmt(r.updated_at);
            }

            return hay.indexOf(needle) > -1;
        });

        sc.textContent = list.length + ' ' + noun;

        tb.innerHTML = list.length
            ? list.map(rowHtml).join('')
            : '<tr><td class="empty" colspan="' +
              cols +
              '">Belum ada ' +
              noun +
              '.' +
              (canCreate ? ' Klik tombol + untuk menambah.' : '') +
              '</td></tr>';
    }

    function load() {
        return window.axios
            .get(api)
            .then(function (res) {
                rows = (res.data && res.data.data) || [];
                render();
            })
            .catch(fail);
    }

    function openDialog(r) {
        editing = r ? r.id : null;
        fNama.value = r ? r.nama : '';

        if (fDesk) {
            fDesk.value = r ? r.deskripsi || '' : '';
        }

        dt.textContent = (r ? 'Edit ' : 'Tambah ') + cap(noun);
        st.textContent = r ? 'Simpan Perubahan' : 'Simpan';
        dlg.showModal();
        fNama.focus();
    }

    function closeDialog() {
        dlg.close();
    }

    function submit() {
        var nama = fNama.value.trim();

        if (!nama) {
            window.Alert.error('Nama ' + noun + ' wajib diisi.');
            fNama.focus();
            return;
        }

        var data = { nama: nama };

        if (fDesk) {
            data.deskripsi = fDesk.value.trim();
        }

        var isEdit = editing !== null;

        closeDialog();

        var ask = isEdit
            ? window.Alert.update({
                  title: 'Ubah ' + noun + '?',
                  message: 'Perubahan pada ' + noun + ' ini akan menggantikan data sebelumnya.',
                  yes: 'Ya, ubah',
              })
            : window.Alert.save({
                  title: 'Simpan ' + noun + '?',
                  message: cap(noun) + ' baru akan disimpan.',
                  yes: 'Ya, simpan',
              });

        ask.then(function (ok) {
            if (!ok) {
                return;
            }

            var request = isEdit
                ? window.axios.put(api + '/' + editing, data)
                : window.axios.post(api, data);

            request
                .then(function () {
                    return load().then(function () {
                        window.Alert.success(
                            cap(noun) + ' berhasil ' + (isEdit ? 'diperbarui' : 'disimpan') + '.',
                        );
                    });
                })
                .catch(fail);
        });
    }

    function remove(id) {
        var r = byId(id);

        if (!r) {
            return;
        }

        var extra =
            kind === 'project'
                ? ' Semua type dan customer di dalamnya juga dihapus.'
                : kind === 'type'
                  ? ' Semua customer di dalamnya juga dihapus.'
                  : '';

        window.Alert.confirm({
            title: 'Hapus ' + noun + '?',
            message:
                cap(noun) +
                ' "' +
                r.nama +
                '" akan dihapus.' +
                extra +
                ' Tindakan ini tidak dapat dibatalkan.',
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(function (ok) {
            if (!ok) {
                return;
            }

            window.axios
                .delete(api + '/' + id)
                .then(function () {
                    return load().then(function () {
                        window.Alert.success(cap(noun) + ' berhasil dihapus.');
                    });
                })
                .catch(fail);
        });
    }

    add.addEventListener('click', function () {
        openDialog(null);
    });

    if (!canCreate) {
        add.hidden = true;
    }

    $('x').addEventListener('click', closeDialog);
    $('bt').addEventListener('click', closeDialog);
    $('sv').addEventListener('click', submit);

    dlg.addEventListener('click', function (e) {
        if (e.target === dlg) {
            closeDialog();
        }
    });

    fNama.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            submit();
        }
    });

    q.addEventListener('input', render);

    tb.addEventListener('click', function (e) {
        var edit = e.target.closest('[data-edit]');

        if (edit) {
            openDialog(byId(edit.dataset.edit));
            return;
        }

        var del = e.target.closest('[data-del]');

        if (del) {
            remove(del.dataset.del);
            return;
        }

        var tr = e.target.closest('tr[data-id]');

        if (tr && rowUrl) {
            window.location.href = rowUrl.replace('__id__', encodeURIComponent(tr.dataset.id));
        }
    });

    tb.addEventListener('keydown', function (e) {
        var tr = e.target.closest('tr[data-id]');

        if (e.key === 'Enter' && tr && rowUrl && e.target === tr) {
            window.location.href = rowUrl.replace('__id__', encodeURIComponent(tr.dataset.id));
        }
    });

    load();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBomPages);
} else {
    initBomPages();
}

document.addEventListener('livewire:navigated', initBomPages);
