const inputBukuHamanaRoots = new WeakSet();

function initInputBukuHamana() {
    const root = document.getElementById('input-buku-hamana');

    if (!root || inputBukuHamanaRoots.has(root)) {
        return;
    }

    inputBukuHamanaRoots.add(root);

    var initial = {};
    try {
        initial = JSON.parse(root.querySelector('[data-hris-initial-data]')?.textContent || '{}');
    } catch (e) {}

    var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
        LIM = 10 * 1048576;
    var $ = function (id) {
        return root.querySelector('#' + id);
    };

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    function sz(n) {
        return n < 1048576 ? Math.max(1, Math.round(n / 1024)) + ' KB' : (n / 1048576).toFixed(1) + ' MB';
    }

    function fmt(s) {
        var p = s.slice(0, 10).split('-');

        return +p[2] + ' ' + MON[p[1] - 1] + ' ' + p[0];
    }

    function emit(n, d) {
        document.dispatchEvent(new CustomEvent(n, { detail: d }));
    }

    function S(d) {
        return '<svg class="i" viewBox="0 0 16 16">' + d + '</svg>';
    }

    var I = {
        pdf: '<svg class="i pdf" viewBox="0 0 16 16"><path d="M3.5 1.5h6l3 3v10h-9z"/><path d="M9.5 1.5v3h3M5.5 9h5M5.5 11.5h5"/></svg>',
        img: S(
            '<rect x="2" y="2.5" width="12" height="11" rx="1.5"/><circle cx="6" cy="6.3" r="1.2"/><path d="M2.5 12l3.5-3.5 3 3 2-2 2.5 2.5"/>',
        ),
        eye: S(
            '<path d="M1.5 8S4 3.5 8 3.5 14.5 8 14.5 8 12 12.5 8 12.5 1.5 8 1.5 8z"/><circle cx="8" cy="8" r="2"/>',
        ),
        pen: S('<path d="M11 2.5l2.5 2.5L5.5 13H3v-2.5L11 2.5z"/>'),
        trash: S('<path d="M3 4.5h10M6.5 4.5V3h3v1.5M4.5 4.5l.5 8.5h6l.5-8.5"/>'),
        up: S('<path d="M8 11V2.5M4.5 6L8 2.5 11.5 6M2.5 10.5v3h11v-3"/>'),
        plus: S('<path d="M8 3v10M3 8h10"/>'),
        open: S('<path d="M9 2.5h4.5V7M13.5 2.5L7.5 8.5M12 9.5v4H2.5V4H6.5"/>'),
        x: S('<path d="M4 4l8 8M12 4l-8 8"/>'),
    };

    // ---- API server ----
    var API = '/api/input-buku-hamana';

    function fileUrl(r) {
        return API + '/' + r.id + '/file';
    }

    function pesanError(err) {
        var errors = err && err.response && err.response.data && err.response.data.errors;
        var kunci = errors && Object.keys(errors)[0];

        return kunci ? errors[kunci][0] : 'Permintaan gagal diproses. Coba lagi.';
    }

    // ---- kartu & modal ----

    function isImg(r) {
        return /^image\//.test(r.file.type);
    }

    function card(r, admin) {
        var id = ' data-id="' + esc(r.id) + '"',
            th = isImg(r) ? '<img src="' + fileUrl(r) + '" alt="">' : '<div class="pi">' + I.pdf + '<span>PDF</span></div>';
        var btn = function (a, c, ic, l) {
            return '<button type="button" class="btn sm' + (c ? ' ' + c : '') + '" data-a="' + a + '"' + id + '>' + ic + l + '</button>';
        };

        return (
            '<article class="dc"><div class="th">' +
            th +
            '</div><div class="bd2"><h3 class="jd">' +
            esc(r.judul) +
            '</h3><p class="kt' +
            (r.ket ? '' : ' mu') +
            '">' +
            (r.ket ? esc(r.ket) : 'Tidak ada keterangan.') +
            '</p>' +
            '<p class="mt2">' +
            (admin ? esc(r.file.name) + ' · ' : '') +
            sz(r.file.size) +
            ' · ' +
            fmt(r.dibuat) +
            '</p></div>' +
            '<div class="ac"><div class="ab">' +
            (admin ? btn('edit', '', I.pen, 'Edit') + btn('hapus', 'dg', I.trash, 'Hapus') : '') +
            btn('prev', admin ? '' : 'go', I.eye, 'Preview') +
            '</div></div></article>'
        );
    }

    function mdl(title, body, foot, from, onClose) {
        var ov = document.createElement('div');

        ov.className = 'md-ov';
        ov.innerHTML =
            '<div class="md" role="dialog" aria-modal="true" aria-label="' +
            esc(title) +
            '"><div class="mh"><span>' +
            esc(title) +
            '</span><button type="button" class="mx" data-c aria-label="Tutup">' +
            I.x +
            '</button></div><div class="mb">' +
            body +
            '</div><div class="mf">' +
            foot +
            '</div></div>';
        root.appendChild(ov);
        document.body.style.overflow = 'hidden';

        function close() {
            if (onClose) onClose();
            ov.remove();
            document.body.style.overflow = '';
            document.removeEventListener('keydown', k);

            if (from && from.isConnected) from.focus();
        }

        function k(e) {
            if (!root.isConnected) {
                return;
            }

            if (e.key === 'Escape') close();
        }

        document.addEventListener('keydown', k);
        ov.addEventListener('click', function (e) {
            if (e.target === ov || e.target.closest('[data-c]')) close();
        });

        return { el: ov, close: close };
    }

    function preview(r, from) {
        var u = fileUrl(r);
        var body =
            (isImg(r)
                ? '<img class="pvi" src="' + u + '" alt="' + esc(r.judul) + '">'
                : '<iframe class="pvf" src="' +
                  u +
                  '" title="' +
                  esc(r.judul) +
                  '"></iframe><div class="pva">' +
                  I.pdf +
                  '<p>Pratinjau PDF dibuka di tab baru.</p></div>') +
            (r.ket ? '<p class="pvk">' + esc(r.ket) + '</p>' : '');
        var m = mdl(
            r.judul,
            body,
            '<a class="btn" href="' +
                u +
                '" target="_blank" rel="noopener">' +
                I.open +
                'Buka di Tab Baru</a><button type="button" class="btn go" data-c>Tutup</button>',
            from,
        );

        m.el.querySelector('.md').classList.add('wd');
        m.el.querySelector('.go').focus();
        emit('buku-preview', { id: r.id, judul: r.judul });
    }

    function kind(f) {
        var e = (f.name.split('.').pop() || '').toLowerCase();

        if (f.type === 'application/pdf' || e === 'pdf') return 'pdf';
        if (/^image\/(jpeg|png)$/.test(f.type) || /^(jpe?g|png)$/.test(e)) return 'img';
        return '';
    }

    function order(a) {
        return a.sort(function (x, y) {
            return x.dibuat < y.dibuat ? 1 : -1;
        });
    }

    var list = order(initial.documents || []);

    function get(id) {
        return list.filter(function (r) {
            return String(r.id) === String(id);
        })[0];
    }

    function render() {
        $('cnt').textContent = list.length + ' dokumen';
        $('em').hidden = list.length > 0;
        $('gr').innerHTML = list
            .map(function (r) {
                return card(r, true);
            })
            .join('');
    }

    function load() {
        return window.axios
            .get(API)
            .then(function (res) {
                list = order((res.data && res.data.data) || []);
                render();
            })
            .catch(function () {
                list = [];
                render();
                $('em').textContent = 'Dokumen gagal dimuat. Coba muat ulang halaman.';
            });
    }

    function form(r, from) {
        var isNew = !r,
            file = null;
        var m = mdl(
            isNew ? 'Tambah Dokumen' : 'Edit Dokumen',
            '<div class="fg"><label for="f-j">Judul <span class="rq">*</span></label><input class="fld" id="f-j" maxlength="120" autocomplete="off" value="' +
                esc(r ? r.judul : '') +
                '"><p class="er" id="e-j"></p></div>' +
                '<div class="fg"><label for="f-k">Keterangan <span class="mu fw">(opsional)</span></label><textarea class="fld" id="f-k" maxlength="500">' +
                esc(r ? r.ket : '') +
                '</textarea></div>' +
                '<div class="fg"><label>File' +
                (isNew ? ' <span class="rq">*</span>' : '') +
                '</label><p class="hint">PDF, JPG, atau PNG. Maksimal 10 MB.' +
                (isNew ? '' : ' Biarkan jika tidak ingin mengganti file.') +
                '</p><div id="f-sel"></div><button type="button" class="btn" id="f-pick">' +
                I.up +
                'Pilih File</button><input type="file" id="f-in" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" hidden><p class="er" id="e-f"></p></div><p class="er" id="e-s" role="alert"></p>',
            '<button type="button" class="btn" data-c>Batal</button><button type="button" class="btn go" id="f-sv">Simpan</button>',
            from,
        );
        var el = m.el,
            q = function (id) {
                return el.querySelector('#' + id);
            };

        function sel() {
            var f = file || (r && r.file);

            q('f-sel').innerHTML = f
                ? '<div class="fsel">' +
                  (kind(f) === 'pdf' ? I.pdf : I.img) +
                  '<div class="tx"><span class="n">' +
                  esc(f.name) +
                  '</span><span class="s">' +
                  (file ? 'File baru · ' : 'File saat ini · ') +
                  sz(f.size) +
                  '</span></div></div>'
                : '';
        }

        sel();
        q('f-j').focus();
        q('f-j').addEventListener('input', function () {
            if (this.value.trim()) {
                q('e-j').textContent = '';
                this.classList.remove('bad');
            }
        });
        q('f-pick').onclick = function () {
            q('f-in').click();
        };
        q('f-in').onchange = function () {
            var f = this.files[0];

            this.value = '';
            if (!f) return;

            if (!kind(f)) q('e-f').textContent = 'Format file tidak didukung. Gunakan PDF, JPG, atau PNG.';
            else if (f.size > LIM) q('e-f').textContent = 'Ukuran file maksimal 10 MB.';
            else {
                file = f;
                q('e-f').textContent = '';
                sel();
            }
        };
        q('f-sv').onclick = function () {
            var j = q('f-j').value.trim(),
                k = q('f-k').value.trim(),
                ok = true;

            q('e-j').textContent = j ? '' : 'Judul wajib diisi.';
            q('f-j').classList.toggle('bad', !j);

            if (!j) {
                q('f-j').focus();
                ok = false;
            }

            if (isNew && !file) {
                q('e-f').textContent = 'File wajib dipilih.';
                if (ok) q('f-pick').focus();
                ok = false;
            }

            if (!ok) return;

            var fd = new FormData();
            fd.append('judul', j);
            fd.append('keterangan', k);
            if (file) fd.append('file', file);

            this.disabled = true;
            var simpan = r ? window.axios.post(API + '/' + r.id, fd) : window.axios.post(API, fd);

            simpan
                .then(function (res) {
                    var rec = res.data.data;
                    m.close();
                    return load().then(function () {
                        emit(isNew ? 'buku-tambah' : 'buku-edit', { id: rec.id, judul: rec.judul, ket: rec.ket });
                    });
                })
                .catch(
                    function (err) {
                        q('f-sv').disabled = false;
                        q('e-s').textContent = pesanError(err);
                    },
                );
        };
    }

    function hapus(r, from) {
        var m = mdl(
            'Hapus dokumen?',
            '<p style="margin:0">Dokumen <b>' +
                esc(r.judul) +
                '</b> akan dihapus dan tidak dapat dikembalikan.</p><p class="er" id="e-h" role="alert"></p>',
            '<button type="button" class="btn" data-c>Batal</button><button type="button" class="btn dgb" id="h-ok">Hapus</button>',
            from,
        );

        m.el.querySelector('.btn[data-c]').focus();
        m.el.querySelector('#h-ok').onclick = function () {
            this.disabled = true;
            window.axios
                .delete(API + '/' + r.id)
                .then(function () {
                    m.close();
                    return load().then(function () {
                        emit('buku-hapus', { id: r.id, judul: r.judul });
                    });
                })
                .catch(function (err) {
                    m.el.querySelector('#h-ok').disabled = false;
                    m.el.querySelector('#e-h').textContent = pesanError(err);
                });
        };
    }

    $('add').onclick = function () {
        form(null, this);
    };
    $('gr').addEventListener('click', function (e) {
        var b = e.target.closest('[data-a]');

        if (!b) return;

        var r = get(b.dataset.id),
            a = b.dataset.a;

        if (!r) return;

        if (a === 'prev') preview(r, b);
        else if (a === 'edit') form(r, b);
        else if (a === 'hapus') hapus(r, b);
    });
    render();

    document.addEventListener('livewire:navigating', function () {
        if (!root.isConnected) {
            return;
        }

        root.querySelectorAll('.md-ov').forEach(function (el) {
            el.remove();
        });
        document.body.style.overflow = '';
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initInputBukuHamana);
} else {
    initInputBukuHamana();
}

document.addEventListener('livewire:navigated', initInputBukuHamana);
