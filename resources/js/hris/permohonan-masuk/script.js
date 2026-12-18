const permohonanMasukRoots = new WeakSet();

function initPermohonanMasuk() {
    const root = document.getElementById('permohonan-masuk');

    if (!root || permohonanMasukRoots.has(root)) {
        return;
    }

    permohonanMasukRoots.add(root);

    var $ = function (id) {
        return root.querySelector('#' + id);
    };

    var LANG = document.documentElement.lang;
    var ST = {
        menunggu: [t('Menunggu'), 'w'],
        disetujui: [t('Disetujui'), 'ok'],
        ditolak: [t('Ditolak'), 'x'],
        batal: [t('Dibatalkan Pemohon'), 'g'],
    };
    var A4W = 794;

    function monthName(i) {
        return new Date(2020, i, 1).toLocaleDateString(LANG, { month: 'long' });
    }

    var TODAY = new Date(),
        THIS_YR = String(TODAY.getFullYear());
    var initial = {};

    try {
        initial = JSON.parse(root.querySelector('[data-hris-initial-data]')?.textContent || '{}');
    } catch (e) {}

    var query = new URLSearchParams(window.location.search);

    // State pagination & filter server-side (10 permohonan teratas per halaman)
    var REQ = [];
    var META = {
        page: 1,
        total_pages: 1,
        total: 0,
        per_page: 10,
        counts: { all: 0, menunggu: 0, disetujui: 0, ditolak: 0 },
    };

    var q = query.get('q') || '',
        stf = query.get('status') || 'all',
        mon = query.get('month') || 'all',
        yr = query.get('year') || 'all',
        dt = query.get('date') || '',
        page = Math.max(1, parseInt(query.get('page'), 10) || 1),
        sel = null,
        loading = false,
        reqSeq = 0;

    var lst = $('lst'),
        pgr = $('pgr'),
        dp = $('dpane'),
        wrap = $('wrap'),
        mn = $('mn'),
        ov = $('ov'),
        dtEl = $('dt'),
        dtx = $('dtx');

    $('q').value = q;

    function reloadData() {
        var seq = ++reqSeq;
        loading = true;
        renderPager();

        var params = {
            page: page,
            status: stf,
        };
        if (q.trim()) params.q = q.trim();
        if (dt) {
            params.date = dt;
        } else {
            if (mon !== 'all') params.month = mon;
            if (yr !== 'all') params.year = yr;
        }

        return window.axios
            .get('/api/permohonan-masuk', { params: params })
            .then(function (res) {
                if (seq !== reqSeq) return;
                REQ = (res.data && res.data.data) || [];
                META = (res.data && res.data.meta) || META;
                loading = false;
                render();
            })
            .catch(function () {
                if (seq !== reqSeq) return;
                loading = false;
                renderPager();
            });
    }

    function syncDtBtn() {
        dtx.hidden = !dt;
    }

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    function emit(n, d) {
        document.dispatchEvent(new CustomEvent(n, { detail: d }));
    }

    function D(r) {
        var p = r.tgl.split('-');
        return new Date(+p[0], +p[1] - 1, +p[2]);
    }

    function dshort(r) {
        return D(r).toLocaleDateString(LANG, { day: 'numeric', month: 'short', year: 'numeric' });
    }

    function dlong(r) {
        return D(r).toLocaleDateString(LANG, { day: 'numeric', month: 'long', year: 'numeric' });
    }

    function cur() {
        return REQ.filter(function (r) {
            return r.id === sel;
        })[0];
    }

    // Hanya approver yang ditunjuk yang boleh memberi keputusan.
    function canAct(r) {
        return r.mine && r.status === 'menunggu';
    }

    // Keputusan approver masih bisa dibatalkan maksimal 2 hari (per tanggal).
    function canUndo(r) {
        if (!r.mine || r.auto) return false;

        var t = r.status === 'disetujui' ? r.approved_at : r.status === 'ditolak' ? r.rejected_at : null;

        if (!t) return false;

        var cutoff = new Date();

        cutoff.setHours(0, 0, 0, 0);
        cutoff.setDate(cutoff.getDate() - 2);

        return new Date(t) >= cutoff;
    }

    // ---- dropdown kustom ----
    var DD = {},
        CK = '<svg class="i ck" viewBox="0 0 16 16"><path d="M3 8.5l3.5 3.5L13 4.5"/></svg>',
        curBtn = null,
        curDD = null;

    function paint(id) {
        var d = DD[id],
            o = d.opts.filter(function (x) {
                return x[0] === d.val;
            })[0];

        root.querySelectorAll('[data-dd="' + id + '"] .l').forEach(function (el) {
            el.textContent = o ? o[1] : '';
        });
    }

    function closeMenu() {
        mn.hidden = true;
        curBtn = null;
        curDD = null;
    }

    function openDD(btn) {
        var id = btn.dataset.dd,
            d = DD[id];

        mn.innerHTML = d.opts
            .map(function (o) {
                return (
                    '<button type="button" role="option" data-opt="' +
                    esc(o[0]) +
                    '" class="' +
                    (o[0] === d.val ? 'on' : '') +
                    '">' +
                    esc(o[1]) +
                    CK +
                    '</button>'
                );
            })
            .join('');
        var w = Math.max(btn.offsetWidth, 170);

        mn.style.width = w + 'px';
        mn.hidden = false;

        var r = btn.getBoundingClientRect(),
            h = mn.offsetHeight,
            top = r.bottom + 4;

        if (top + h > innerHeight - 8) {
            top = Math.max(8, r.top - h - 4);
        }

        mn.style.top = top + 'px';
        mn.style.left = Math.max(8, Math.min(innerWidth - w - 8, r.left)) + 'px';
        curBtn = btn;
        curDD = id;
    }

    document.addEventListener('click', function (e) {
        if (!root.isConnected) return;

        var b = e.target.closest('[data-dd]');
        if (b) {
            if (curBtn === b) {
                closeMenu();
                return;
            }
            closeMenu();
            openDD(b);
            return;
        }

        if (!mn.hidden && !mn.contains(e.target)) {
            closeMenu();
        }
    });

    mn.addEventListener('click', function (e) {
        var o = e.target.closest('[data-opt]');
        if (o && curDD) {
            var id = curDD,
                d = DD[id];

            d.val = o.dataset.opt;
            paint(id);
            closeMenu();
            d.cb(d.val);
        }
    });

    window.addEventListener(
        'scroll',
        function (e) {
            if (root.isConnected && !mn.hidden && !mn.contains(e.target)) {
                closeMenu();
            }
        },
        true,
    );

    window.addEventListener('resize', function () {
        if (root.isConnected) closeMenu();
    });

    // ---- surat (A4 identik 794px) ----
    function paper(r) {
        if (window.PermohonanPreview) {
            return '<div class="paper">' + window.PermohonanPreview.render(r) + '</div>';
        }
        return '<div class="paper"><p>' + t('Tidak ada pratinjau.') + '</p></div>';
    }

    function fit(host, zoom, cap) {
        var f = host.querySelector('.fit'),
            p = f && f.firstElementChild;

        if (!p) return 1;

        var cs = getComputedStyle(host),
            avail = host.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);

        p.style.width = A4W + 'px';
        p.style.minHeight = Math.round(A4W * 1.4142) + 'px';

        var s = zoom || Math.min(cap || 1, Math.max(0.3, avail / A4W));

        p.style.transform = 'scale(' + s + ')';
        f.style.width = Math.round(A4W * s) + 'px';
        f.style.height = Math.round(p.offsetHeight * s) + 'px';
        return s;
    }

    var ro = null,
        raf = 0,
        lw = -1;

    function watch(host, fn) {
        if (ro) ro.disconnect();
        lw = -1;
        if (!window.ResizeObserver) return;

        ro = new ResizeObserver(function () {
            var w = host.clientWidth;
            if (w === lw) return;
            lw = w;
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(fn);
        });
        ro.observe(host);
    }

    // ---- render ----
    function chips() {
        var c = META.counts || { all: REQ.length, menunggu: 0, disetujui: 0, ditolak: 0 };

        $('chips').innerHTML = [
            ['all', t('Semua')],
            ['menunggu', t('Menunggu')],
            ['disetujui', t('Disetujui')],
            ['ditolak', t('Ditolak')],
        ]
            .map(function (x) {
                return (
                    '<button type="button" class="chip' +
                    (stf === x[0] ? ' on' : '') +
                    '" data-st="' +
                    x[0] +
                    '">' +
                    x[1] +
                    (x[0] === 'menunggu' ? '<em>' + (c.menunggu || 0) + '</em>' : '') +
                    '</button>'
                );
            })
            .join('');
    }

    var CHK = '<svg class="i" viewBox="0 0 16 16"><path d="M3 8.5l3.5 3.5L13 4.5"/></svg>';
    var UNDO =
        '<svg class="i" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 3a5 5 0 1 1-4.546 2.914.5.5 0 0 0-.908-.417A6 6 0 1 0 8 2z"/><path d="M8 4.466V.534a.25.25 0 0 0-.41-.192L5.23 2.308a.25.25 0 0 0 0 .384l2.36 1.966A.25.25 0 0 0 8 4.466"/></svg>';

    function renderList() {
        if (REQ.length && !REQ.some(function (r) { return r.id === sel; })) {
            sel = REQ[0].id;
        }
        if (!REQ.length) {
            sel = null;
        }

        lst.innerHTML = REQ.length
            ? REQ.map(function (r) {
                  var s = ST[r.status] || [t('Menunggu'), 'w'];
                  var nf = (r.files ? r.files.length : 0) + (r.surat ? r.surat.length : 0);

                  return (
                      '<button type="button" class="it' +
                      (r.id === sel ? ' on' : '') +
                      '" data-id="' +
                      r.id +
                      '"><div class="t"><span class="n">' +
                      esc(r.nama) +
                      '</span><span class="d">' +
                      dshort(r) +
                      '</span></div>' +
                      '<div class="j">' +
                      esc(r.jenis) +
                      '</div><div class="b">' +
                      (nf ? '<span class="bdg ok">' + CHK + t('Lampiran: :n berkas', { n: nf }) + '</span>' : '') +
                      '<span class="bdg ' +
                      s[1] +
                      '">' +
                      s[0] +
                      '</span></div></button>'
                  );
              }).join('')
            : '<div class="none">' + t('Belum ada permohonan masuk.') + '</div>';
    }

    function renderPager() {
        if (!pgr) return;

        var curPage = META.page || page;
        var total = Math.max(curPage, META.total_pages || 1);
        var start = Math.max(1, curPage - 1);
        var end = Math.min(total, start + 3);
        if (end - start < 3) start = Math.max(1, end - 3);

        var btns = '<button type="button" class="pgb" data-page="' + (curPage - 1) + '"' + (curPage <= 1 || loading ? ' disabled' : '') + '>&lsaquo;</button>';
        for (var i = start; i <= end; i++) {
            btns += '<button type="button" class="pgb' + (i === curPage ? ' on' : '') + '" data-page="' + i + '"' + (loading ? ' disabled' : '') + '>' + i + '</button>';
        }
        btns += '<button type="button" class="pgb" data-page="' + (curPage + 1) + '"' + (loading || curPage >= total ? ' disabled' : '') + '>&rsaquo;</button>';

        pgr.innerHTML =
            '<div class="pgr-info"><span>' + t('Hal') + ' <b>' + curPage + '</b> ' + t('dari') + ' ' + total + '</span>' +
            '<span>' + (loading ? t('Memuat…') : t(':n permohonan', { n: META.total || 0 })) + '</span></div>' +
            '<div class="pgr-btns">' + btns + '</div>';
    }

    var PIC =
        '<svg class="i" viewBox="0 0 16 16"><path d="M13 7.5l-5 5a3.2 3.2 0 01-4.5-4.5l5.5-5.5a2.1 2.1 0 013 3L6.5 11a1 1 0 01-1.5-1.5L10 4.5"/></svg>';

    function renderDetail() {
        var r = cur();

        if (!r) {
            dp.innerHTML =
                '<button type="button" class="btn back" id="back">' + t('← Kembali') + '</button><div class="none">' + t('Pilih permohonan untuk melihat detail.') + '</div>';
            if (ro) ro.disconnect();
            return;
        }

        var sg;
        if (r.status === 'disetujui') {
            sg = [t('Sudah tanda tangan'), 'ok', 'ok'];
        } else if (r.status === 'ditolak') {
            sg = [t('Menolak'), 'x', ''];
        } else if (r.status === 'batal') {
            sg = [t('Dibatalkan pemohon'), '', ''];
        } else {
            sg = [t('Menunggu tanda tangan'), '', ''];
        }

        var approverName = (r.ap && r.ap.n) || '-';
        var approverRole = (r.ap && r.ap.r) || t('Atasan Langsung (Pemberi Izin)');
        var allFiles = (r.files || []).concat(r.surat || []);
        var filesHtml = allFiles.length
            ? '<div class="fl2">' +
              allFiles
                  .map(function (f) {
                      var name = typeof f === 'string' ? f : (f && f.name) || t('Berkas');
                      return f && f.url
                          ? '<a class="fch" href="' + esc(f.url) + '" target="_blank" rel="noopener">' + PIC + esc(name) + '</a>'
                          : '<span class="fch">' + PIC + esc(name) + '</span>';
                  })
                  .join('') +
              '</div>'
            : '<p class="em">' + t('Tidak ada lampiran.') + '</p>';

        dp.innerHTML =
            '<button type="button" class="btn back" id="back">' + t('← Kembali') + '</button>' +
            '<div class="dh"><div><h2>' +
            esc(r.nama) +
            '</h2><p>' +
            esc(r.jabatan) +
            ' · ' +
            esc(r.jenis) +
            ' · ' +
            t('Diajukan') + ' ' +
            dlong(r) +
            '</p></div>' +
            '<div class="ac">' +
            (canAct(r)
                ? '<button type="button" class="btn dg" id="tolak"><svg class="i" viewBox="0 0 16 16"><path d="M4 4l8 8M12 4l-8 8"/></svg>' + t('Tolak') + '</button><button type="button" class="btn go" id="setuju"><svg class="i" viewBox="0 0 16 16"><path d="M3 8.5l3.5 3.5L13 4.5"/></svg>' + t('Setujui') + '</button>'
                : '') +
            (canUndo(r)
                ? '<button type="button" class="btn dgb" id="undo">' +
                  UNDO +
                  (r.status === 'disetujui' ? t('Batalkan Persetujuan') : t('Batalkan Penolakan')) +
                  '</button>'
                : '') +
            '<button type="button" class="btn" id="full"><svg class="i" viewBox="0 0 16 16"><path d="M2 6V2h4M10 2h4v4M14 10v4h-4M6 14H2v-4"/></svg>' + t('Full') + '</button>' +
            '<button type="button" class="btn" id="pdf"><svg class="i" viewBox="0 0 16 16"><path d="M3.5 1.5h6l3 3v10h-9zM9.5 1.5v3h3M5.5 8h5M5.5 11h5"/></svg>' + t('Download PDF') + '</button></div></div>' +
            '<div class="info"><div class="box"><h3>' +
            PIC +
            t('Lampiran') + ' <span class="bdg">' +
            (allFiles.length ? t(':n berkas', { n: allFiles.length }) : t('Belum ada')) +
            '</span></h3>' +
            filesHtml +
            '</div>' +
            '<div class="box"><h3 class="u">' + t('Penandatanganan') + '</h3>' +
            '<div class="sgr"><span class="ic ' +
            sg[2] +
            '">' +
            (sg[2] === 'ok' ? CHK : '') +
            '</span><div class="tx"><span class="nm">' +
            esc(approverName) +
            '</span><span class="rl">' +
            esc(approverRole) +
            '</span><span class="stt ' +
            sg[1] +
            '">' +
            sg[0] +
            '</span></div></div>' +
            '<div class="sgr"><span class="ic"><svg class="i" viewBox="0 0 16 16"><rect x="3" y="2" width="10" height="12" rx="1"/><path d="M6 5h4M6 8h4M6 11h4"/></svg></span><div class="tx"><span class="nm">' +
            esc((r.hrd && r.hrd.n) || t('Salinan Departemen HRD')) +
            '</span>' +
            (r.hrd && r.hrd.r ? '<span class="rl">' + esc(r.hrd.r) + '</span>' : '') +
            '<span class="stt">' + t('Selalu menerima') + '</span></div></div>' +
            (r.status === 'ditolak' && r.alasan ? '<p class="alsn"><b>' + t('Alasan penolakan:') + '</b> ' + esc(r.alasan) + '</p>' : '') +
            '</div></div>' +
            '<div class="cv" id="cv"><div class="fit">' +
            paper(r) +
            '</div></div>';

        var cv = $('cv');
        fit(cv, null, 0.85);
        watch(cv, function () {
            fit(cv, null, 0.85);
        });
    }

    function render() {
        chips();
        renderList();
        renderPager();
        renderDetail();
    }

    // ---- setujui & tolak dengan Alert.confirm ----
    var toast = $('toast'),
        rejT = null;

    function say(m) {
        toast.textContent = m;
        toast.classList.add('on');
        clearTimeout(say.t);
        say.t = setTimeout(function () {
            toast.classList.remove('on');
        }, 2600);
    }

    // Pesan sukses memakai komponen alert sukses, toast hanya cadangan.
    function ok(message, title) {
        if (window.Alert && typeof window.Alert.success === 'function') {
            return window.Alert.success(message, title);
        }
        say(message);
    }

    // Hasil gagal menggantikan dialog konfirmasi yang sedang menunggu.
    function fail(message, title) {
        if (window.Alert && typeof window.Alert.error === 'function') {
            return window.Alert.error(message, title);
        }
        say(message);
    }

    function confirmAction(opts) {
        if (window.Alert && typeof window.Alert.confirm === 'function') {
            return window.Alert.confirm(opts);
        }
        return Promise.resolve(window.confirm(opts.message || opts.title || t('Lanjutkan?')));
    }

    function approve(r) {
        confirmAction({
            title: t('Setujui Permohonan?'),
            message: t('Anda yakin menyetujui permohonan :nama (:jenis)?', { nama: r.nama, jenis: r.jenis }),
            yes: t('Setujui'),
            no: t('Batal'),
        }).then(function (yes) {
            if (!yes) return;

            window.axios
                .post('/api/permohonan-masuk/' + r.id + '/approve')
                .then(function () {
                    reloadData();
                    ok(t('Permohonan disetujui.'), t('Disetujui'));
                })
                .catch(function (e) {
                    var msg = (e.response && e.response.data && e.response.data.message) || t('Gagal menyetujui permohonan.');
                    fail(msg);
                });
        });
    }

    function openReject(r) {
        rejT = r;
        ov.innerHTML =
            '<div class="dlg sm" role="dialog" aria-modal="true" aria-label="' + t('Tolak permohonan') + '"><div class="dlh"><span>' + t('Tolak Permohonan') + '</span><button type="button" class="x" data-close aria-label="' + t('Tutup') + '"><svg class="i" viewBox="0 0 16 16"><path d="M4 4l8 8M12 4l-8 8"/></svg></button></div>' +
            '<div class="dsb"><p>' + t('Anda akan menolak permohonan') + ' <b style="color:var(--fg)">' +
            esc(r.nama) +
            '</b> (' +
            esc(r.jenis) +
            ').</p>' +
            '<label for="rj-t">' + t('Alasan penolakan') + '</label>' +
            '<textarea class="fld" id="rj-t" rows="4" maxlength="500" placeholder="' + t('Tulis alasan penolakan') + '"></textarea></div>' +
            '<div class="dlf"><button type="button" class="btn" data-close>' + t('Batal') + '</button><button type="button" class="btn dgb" id="rj-ok">' + t('Tolak') + '</button></div></div>';
        ov.hidden = false;
        document.body.style.overflow = 'hidden';
        $('rj-t').focus();
    }

    function doReject() {
        var r = rejT,
            t = $('rj-t').value.trim();

        if (!r) return;
        if (!t) {
            $('rj-t').focus();
            return say(window.t('Tulis alasan penolakan terlebih dahulu.'));
        }

        confirmAction({
            title: window.t('Tolak Permohonan?'),
            message: window.t('Permohonan :nama (:jenis) akan ditolak.', { nama: r.nama, jenis: r.jenis }),
            yes: window.t('Tolak'),
            no: window.t('Batal'),
            danger: true,
        }).then(function (yes) {
            if (!yes) return;

            window.axios
                .post('/api/permohonan-masuk/' + r.id + '/reject', { alasan: t })
                .then(function () {
                    rejT = null;
                    close();
                    reloadData();
                    ok(window.t('Permohonan ditolak.'), window.t('Ditolak'));
                })
                .catch(function (e) {
                    var msg = (e.response && e.response.data && e.response.data.message) || window.t('Gagal menolak permohonan.');
                    fail(msg);
                });
        });
    }

    function undo(r) {
        var label = r.status === 'disetujui' ? t('persetujuan') : t('penolakan');

        confirmAction({
            title: t('Batalkan :label?', { label: label }),
            message: t('Permohonan :nama (:jenis) akan kembali menunggu keputusan.', { nama: r.nama, jenis: r.jenis }),
            yes: t('Ya, batalkan'),
            no: t('Tidak'),
            danger: true,
        }).then(function (yes) {
            if (!yes) return;

            window.axios
                .post('/api/permohonan-masuk/' + r.id + '/undo')
                .then(function () {
                    reloadData();
                    ok(t('Keputusan dibatalkan, permohonan kembali menunggu.'), t('Dibatalkan'));
                })
                .catch(function (e) {
                    var msg = (e.response && e.response.data && e.response.data.message) || t('Gagal membatalkan keputusan.');
                    fail(msg);
                });
        });
    }

    // ---- aksi ----
    lst.addEventListener('click', function (e) {
        var b = e.target.closest('[data-id]');
        if (!b) return;

        sel = b.dataset.id;
        renderList();
        renderDetail();
        wrap.classList.add('show-detail');
        root.scrollIntoView({ block: 'start' });
        emit('permohonan-pilih', cur());
    });

    if (pgr) {
        pgr.addEventListener('click', function (e) {
            var b = e.target.closest('[data-page]');
            if (!b || b.disabled) return;
            var next = Math.max(1, +b.dataset.page || 1);
            if (next === page) return;
            page = next;
            sel = null;
            reloadData();
        });
    }

    $('chips').addEventListener('click', function (e) {
        var b = e.target.closest('[data-st]');
        if (!b) return;
        stf = b.dataset.st;
        page = 1;
        sel = null;
        reloadData();
    });

    var searchTimer = null;
    $('q').addEventListener('input', function () {
        q = this.value;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            page = 1;
            reloadData();
        }, 250);
    });

    dtEl.addEventListener('input', function () {
        dt = this.value;
        syncDtBtn();

        if (dt) {
            var p = dt.split('-');
            mon = String(+p[1] - 1);
            yr = p[0];

            if (!DD.yr.opts.some(function (o) { return o[0] === yr; })) {
                DD.yr.opts.push([yr, yr]);
                DD.yr.opts.sort(function (a, b) {
                    return a[0] === 'all' ? -1 : b[0] === 'all' ? 1 : +b[0] - +a[0];
                });
            }
            DD.mon.val = mon;
            DD.yr.val = yr;
            paint('mon');
            paint('yr');
        }

        page = 1;
        sel = null;
        reloadData();
    });

    dtx.addEventListener('click', function () {
        dt = '';
        dtEl.value = '';
        mon = 'all';
        yr = 'all';
        page = 1;
        DD.mon.val = mon;
        DD.yr.val = yr;
        paint('mon');
        paint('yr');
        syncDtBtn();
        reloadData();
    });

    function close() {
        ov.hidden = true;
        ov.innerHTML = '';
        document.body.style.overflow = '';
        ov._upd = null;

        var cv = $('cv');
        if (cv) {
            watch(cv, function () {
                fit(cv, null, 0.85);
            });
        }
    }

    ov.addEventListener('click', function (e) {
        if (e.target === ov || e.target.closest('[data-close]')) {
            close();
            return;
        }
        if (e.target.closest('#rj-ok')) {
            doReject();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (!root.isConnected || e.key !== 'Escape') return;
        if (!mn.hidden) {
            closeMenu();
        } else if (!ov.hidden) {
            close();
        }
    });

    dp.addEventListener('click', function (e) {
        var r = cur();

        if (e.target.closest('#back')) {
            wrap.classList.remove('show-detail');
            root.scrollIntoView({ block: 'start' });
            return;
        }

        if (!r) return;

        if (e.target.closest('#setuju')) {
            approve(r);
            return;
        }

        if (e.target.closest('#tolak')) {
            openReject(r);
            return;
        }

        if (e.target.closest('#undo')) {
            undo(r);
            return;
        }

        // Full / Download PDF -> tab baru, dibuka pembaca PDF bawaan browser
        if (e.target.closest('#full') || e.target.closest('#pdf')) {
            window.open('/permohonan/' + encodeURIComponent(r.id) + '/pdf', '_blank', 'noopener');
        }
    });

    // ---- filter bulan & tahun ----
    DD.mon = {
        opts: [['all', t('Semua Bulan')]].concat(
            Array.from({ length: 12 }, function (_, i) {
                return [String(i), monthName(i)];
            }),
        ),
        val: mon,
        cb: function (v) {
            mon = v;
            dt = '';
            dtEl.value = '';
            page = 1;
            sel = null;
            syncDtBtn();
            reloadData();
        },
    };
    DD.yr = {
        opts: [['all', t('Semua Tahun')]].concat(
            [0, 1, 2, 3, 4].map(function (i) {
                var y = String(+THIS_YR - i);
                return [y, y];
            }),
        ),
        val: yr,
        cb: function (v) {
            yr = v;
            dt = '';
            dtEl.value = '';
            page = 1;
            sel = null;
            syncDtBtn();
            reloadData();
        },
    };
    dtEl.value = dt;
    syncDtBtn();
    paint('mon');
    paint('yr');
    var incoming = initial.incoming || {};
    REQ = incoming.data || [];
    META = incoming.meta || META;
    page = META.page || page;
    render();

    document.addEventListener('livewire:navigating', function () {
        if (root.isConnected) {
            close();
            closeMenu();
            document.body.classList.remove('printing');
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPermohonanMasuk);
} else {
    initPermohonanMasuk();
}

document.addEventListener('livewire:navigated', initPermohonanMasuk);
