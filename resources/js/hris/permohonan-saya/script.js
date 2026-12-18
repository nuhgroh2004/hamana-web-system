const permohonanSayaRoots = new WeakSet();

function initPermohonanSaya() {
    const root = document.getElementById('permohonan-saya');

    if (!root || permohonanSayaRoots.has(root)) {
        return;
    }

    permohonanSayaRoots.add(root);

    var initial = {};
    try {
        initial = JSON.parse(root.querySelector('[data-hris-initial-data]')?.textContent || '{}');
    } catch (e) {}

    (function () {
        var LANG = document.documentElement.lang;
        var MAXF = 5,
            LIM = 5 * 1048576;

        var all = (initial.mine && initial.mine.data) || [];

        function reloadData() {
            return window.axios
                .get('/api/permohonan-saya')
                .then(function (res) {
                    all = (res.data && res.data.data) || [];
                    render();
                })
                .catch(function () {});
        }

        var $ = function (id) {
                return root.querySelector('#' + id);
            },
            TABS = ['draft', 'menunggu', 'riwayat'],
            curUp = null,
            curKind = 'lamp',
            camStream = null;

        function S(d) {
            return '<svg class="i" viewBox="0 0 16 16">' + d + '</svg>';
        }

        var I = {
            clip: S(
                '<path d="M12.5 7.5l-4.8 4.8a3 3 0 01-4.2-4.2l5-5a2 2 0 112.8 2.8l-5 5a1 1 0 01-1.4-1.4l4.6-4.6"/>',
            ),
            up: S('<path d="M8 11V2.5M4.5 6L8 2.5 11.5 6M2.5 10.5v3h11v-3"/>'),
            pdf: '<svg class="i pdf" viewBox="0 0 16 16"><path d="M3.5 1.5h6l3 3v10h-9z"/><path d="M9.5 1.5v3h3M5.5 9h5M5.5 11.5h5"/></svg>',
            img: S(
                '<rect x="2" y="2.5" width="12" height="11" rx="1.5"/><circle cx="6" cy="6.3" r="1.2"/><path d="M2.5 12l3.5-3.5 3 3 2-2 2.5 2.5"/>',
            ),
            eye: S(
                '<path d="M1.5 8S4 3.5 8 3.5 14.5 8 14.5 8 12 12.5 8 12.5 1.5 8 1.5 8z"/><circle cx="8" cy="8" r="2"/>',
            ),
            dl: S('<path d="M8 2.5v8M4.5 7.5L8 11l3.5-3.5M2.5 13.5h11"/>'),
            ban: S('<circle cx="8" cy="8" r="6"/><path d="M3.8 12.2l8.4-8.4"/>'),
            pen: S('<path d="M11 2.5l2.5 2.5L5.5 13H3v-2.5L11 2.5z"/>'),
            send: S('<path d="M14 2L7 9M14 2l-4.5 12-2.5-5.5L1.5 6z"/>'),
            trash: S('<path d="M3 4.5h10M6.5 4.5V3h3v1.5M4.5 4.5l.5 8.5h6l.5-8.5"/>'),
            clock: S('<circle cx="8" cy="8" r="6.5"/><path d="M8 4.5V8l2.5 1.5"/>'),
            check: S('<path d="M3.5 8.5l3 3 6-6.5"/>'),
            info: S('<circle cx="8" cy="8" r="6.5"/><path d="M8 7.2V11M8 4.8v.01"/>'),
            cam: S(
                '<path d="M2 5.5h2.5L5.7 4h4.6l1.2 1.5H14v7H2z"/><circle cx="8" cy="8.8" r="2.2"/>',
            ),
            x: S('<path d="M4 4l8 8M12 4l-8 8"/>'),
        };

        function esc(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;');
        }

        function fmt(s) {
            var p = s.slice(0, 10).split('-');

            return new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString(LANG, {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            });
        }

        function fmtT(s) {
            return s.slice(11, 16);
        }

        function sz(n) {
            return n < 1048576 ? Math.max(1, Math.round(n / 1024)) + ' KB' : (n / 1048576).toFixed(1) + ' MB';
        }

        function ini(n) {
            return n
                .split(/\s+/)
                .slice(0, 2)
                .map(function (w) {
                    return w[0];
                })
                .join('')
                .toUpperCase();
        }

        function get(id) {
            return all.filter(function (r) {
                return r.id === id;
            })[0];
        }

        function emit(n, d) {
            document.dispatchEvent(new CustomEvent(n, { detail: d }));
        }

        function by(st) {
            return all.filter(function (r) {
                return st.indexOf(r.st) >= 0;
            });
        }

        // ---- komponen ----
        function link(f) {
            var pdf = /pdf/i.test(f.type || '') || /\.pdf$/i.test(f.name || '');

            return (
                '<a class="fr" href="' +
                esc(f.url) +
                '" target="_blank" rel="noopener" title="' +
                esc(f.name) +
                '">' +
                (pdf ? I.pdf : I.img) +
                '<span class="tx"><span class="n">' +
                esc(f.name) +
                '</span><span class="s">' +
                sz(f.size || 0) +
                '</span></span></a>'
            );
        }

        function ubtns(r, a, c, full, cls) {
            var d = full ? ' disabled title="' + t('Maksimal 5 berkas') + '"' : '';

            return (
                '<div class="' +
                cls +
                '"><button type="button" class="btn sm" data-a="' +
                a +
                '" data-id="' +
                r.id +
                '"' +
                d +
                '>' +
                I.up +
                t('Unggah') + '</button><button type="button" class="btn sm" data-a="' +
                c +
                '" data-id="' +
                r.id +
                '"' +
                d +
                '>' +
                I.cam +
                t('Foto') + '</button></div>'
            );
        }

        function lampiran(r) {
            var all = (r.files || []).concat(r.surat || []);
            var n = all.length;

            return (
                '<div class="lm"><div class="lh">' +
                I.clip +
                '<b>' + t('Lampiran') + '</b><span class="pl">' +
                (n ? t(':n berkas', { n: n }) : t('Belum ada')) +
                '</span>' +
                ubtns(r, 'up', 'cam', r.files.length >= MAXF, 'ubt') +
                '</div>' +
                (n
                    ? '<div class="fl">' +
                      all
                          .map(function (f) {
                              return link(f);
                          })
                          .join('') +
                      '</div>'
                    : '<p class="em">' + t('Tidak ada lampiran.') + '</p>') +
                '</div>'
            );
        }

        function meta(r) {
            return (
                '<div class="mg"><div class="mi"><small>' + t('Tanggal') + '</small>' +
                fmt(r.tgl) +
                '</div><div class="mi"><small>' + t('Dibuat') + '</small>' +
                fmt(r.dibuat) +
                ', ' +
                fmtT(r.dibuat) +
                '</div><div class="mi w"><small>' + t('Keperluan') + '</small>' +
                esc(r.kep) +
                '</div></div>'
            );
        }

        function badge(r) {
            if (r.st === 'ditolak' && r.auto) {
                return '<span class="bdg er">' + t('Ditolak Sistem') + '</span>';
            }

            var m = {
                draft: ['', t('Draft')],
                menunggu: ['wr', t('Menunggu Tanda Tangan')],
                disetujui: ['ok', t('Disetujui')],
                ditolak: ['er', t('Ditolak')],
                batal: ['', t('Dibatalkan Pemohon')],
            }[r.st];

            return '<span class="bdg ' + m[0] + '">' + m[1] + '</span>';
        }

        function canCancel(r) {
            return r.st === 'disetujui' && r.approved_at && Date.now() - Date.parse(r.approved_at) <= 2 * 864e5;
        }

        function detail(r) {
            if (r.st === 'disetujui') {
                return '<div class="sd">' + t('Disetujui oleh') + ' <b>' + esc(r.ap.n) + '</b><br><span class="mu">' + esc(r.ap.r) + '</span></div>';
            }

            if (r.st === 'ditolak') {
                return '<div class="rj">' + t('Alasan penolakan:') + ' ' + esc(r.alasan || '-') + '</div>';
            }

            if (r.st === 'batal') {
                return '<div class="sd mu">' + t('Dibatalkan oleh pemohon') + '</div>';
            }

            return '';
        }

        function step(c, ic, l) {
            return '<div class="sp ' + c + '"><span class="sc">' + ic + '</span><span>' + l + '</span></div>';
        }

        // ---- render ----
        function draftCard(r) {
            return (
                '<article class="cd"><div class="ch"><span class="ct">' +
                esc(r.jenis) +
                '</span>' +
                badge(r) +
                '</div><div class="cb">' +
                meta(r) +
                lampiran(r) +
                '<div class="ci">' +
                I.info +
                '<span>' + t('Draft ini belum dikirim. Periksa data dan lampiran, lalu klik') + ' <b>' + t('Kirim') + '</b> ' + t('agar diproses oleh atasan.') + '</span></div></div>' +
                '<div class="ca"><button type="button" class="btn" data-a="edit" data-id="' +
                r.id +
                '">' +
                I.pen +
                t('Edit') + '</button><button type="button" class="btn go" data-a="kirim" data-id="' +
                r.id +
                '">' +
                I.send +
                t('Kirim') + '</button><button type="button" class="btn dg" data-a="hapus" data-id="' +
                r.id +
                '">' +
                I.trash +
                t('Hapus') + '</button></div></article>'
            );
        }

        function waitCard(r) {
            return (
                '<article class="cd"><div class="ch"><span class="ct">' +
                esc(r.jenis) +
                '</span>' +
                badge(r) +
                '</div><div class="cb">' +
                meta(r) +
                lampiran(r) +
                '<div class="ap"><span class="av">' +
                esc(ini(r.ap.n)) +
                '</span><span>' + t('Menunggu approval dari') + ' <b>' +
                esc(r.ap.n) +
                '</b></span><span class="pl">' +
                esc(r.ap.r) +
                '</span></div>' +
                '<div class="alr"><p class="alt">' + t('Alur persetujuan') + '</p><div class="stp">' +
                step('done', I.check, t('Ajuan')) +
                '<span class="ln done"></span>' +
                step('cur', I.clock, t('Menunggu Approval')) +
                '<span class="ln"></span>' +
                step('', I.check, t('Selesai')) +
                '</div></div></div>' +
                '<div class="ca"><button type="button" class="btn" data-a="prev" data-id="' +
                r.id +
                '">' +
                I.eye +
                t('Preview') + '</button><button type="button" class="btn" data-a="edit" data-id="' +
                r.id +
                '">' +
                I.pen +
                t('Edit') + '</button><button type="button" class="btn dg" data-a="batal" data-id="' +
                r.id +
                '">' +
                I.ban +
                t('Batal') + '</button></div></article>'
            );
        }

        function row(r) {
            var n = r.files.length;

            return (
                '<tr><td data-l="' + t('Tanggal Dibuat') + '"><div class="b">' +
                fmt(r.dibuat) +
                '</div><div class="mu sm2">' +
                fmtT(r.dibuat) +
                '</div></td>' +
                '<td data-l="' + t('Tanggal Dilakukan') + '"><div class="b">' +
                fmt(r.tgl) +
                '</div><div class="mu sm2">' +
                esc(r.jenis) +
                '</div></td>' +
                '<td class="s2" data-l="' + t('Surat Dokter') + '">' +
                (r.surat && r.surat.length
                    ? '<div class="fl z">' + r.surat.map(link).join('') + '</div>'
                    : '<span class="mu">-</span>') +
                '' +
                ubtns(r, 'upsd', 'camsd', false, 'ubs') +
                '</td>' +
                '<td class="w" data-l="' + t('Lampiran') + '">' +
                (n
                    ? '<div class="fl z">' +
                      r.files
                          .map(function (f) {
                              return link(f);
                          })
                          .join('') +
                      '</div>'
                    : '<span class="mu">-</span>') +
                '' +
                ubtns(r, 'up', 'cam', n >= MAXF, 'ubs') +
                '</td>' +
                '<td class="w" data-l="' + t('Status') + '">' +
                badge(r) +
                detail(r) +
                '</td>' +
                '<td class="w" data-l="' + t('Aksi') + '"><div class="ab"><button type="button" class="btn sm" data-a="prev" data-id="' +
                r.id +
                '">' +
                I.eye +
                t('Preview') + '</button>' +
                '<button type="button" class="btn sm dg" data-a="batal" data-id="' +
                r.id +
                '"' +
                (canCancel(r)
                    ? ''
                    : ' disabled title="' + t('Pembatalan hanya bisa maksimal 2 hari setelah permohonan disetujui') + '"') +
                '>' +
                I.ban +
                t('Batal') + '</button>' +
                '<button type="button" class="btn sm" data-a="dl" data-id="' +
                r.id +
                '">' +
                I.dl +
                t('Download') + '</button></div></td></tr>'
            );
        }

        function render() {
            var d = by(['draft']),
                m = by(['menunggu']),
                h = by(['disetujui', 'ditolak', 'batal']).sort(function (a, b) {
                    return a.dibuat < b.dibuat ? 1 : -1;
                });

            $('c-draft').textContent = d.length;
            $('c-menunggu').textContent = m.length;
            $('p-draft').innerHTML = d.length
                ? d.map(draftCard).join('')
                : '<div class="emp2">' + t('Tidak ada draft permohonan.') + '</div>';
            $('p-menunggu').innerHTML = m.length
                ? m.map(waitCard).join('')
                : '<div class="emp2">' + t('Tidak ada permohonan yang menunggu.') + '</div>';
            $('p-riwayat').innerHTML = h.length
                ? '<div class="box"><table class="rt"><thead><tr><th class="c2">' + t('Tanggal Dibuat') + '</th><th class="c3">' + t('Tanggal Dilakukan') + '</th><th class="c4">' + t('Surat Dokter') + '</th><th class="c5">' + t('Lampiran') + '</th><th class="c6">' + t('Status') + '</th><th class="c7">' + t('Aksi') + '</th></tr></thead><tbody>' +
                  h.map(row).join('') +
                  '</tbody></table></div>'
                : '<div class="emp2">' + t('Belum ada riwayat permohonan.') + '</div>';
        }

        function setTab(t, focus) {
            TABS.forEach(function (k) {
                var on = k === t;

                $('t-' + k).setAttribute('aria-selected', on);
                $('t-' + k).tabIndex = on ? 0 : -1;
                $('p-' + k).hidden = !on;

                if (on && focus) {
                    $('t-' + k).focus();
                }
            });
        }

        root.querySelector('.tabs').addEventListener('click', function (e) {
            var b = e.target.closest('[data-tab]');

            if (b) {
                setTab(b.dataset.tab);
            }
        });

        root.querySelector('.tabs').addEventListener('keydown', function (e) {
            var i = TABS.indexOf(document.activeElement.dataset.tab);

            if (i < 0) {
                return;
            }

            if (e.key === 'ArrowRight') {
                e.preventDefault();
                setTab(TABS[(i + 1) % 3], true);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                setTab(TABS[(i + 2) % 3], true);
            }
        });

        // ---- modal ----
        function mdl(title, body, foot, from, onClose) {
            var ov = document.createElement('div');

            ov.className = 'md-ov';
            ov.innerHTML =
                '<div class="md" role="dialog" aria-modal="true" aria-label="' +
                esc(title) +
                '"><div class="mh"><span>' +
                esc(title) +
                '</span><button type="button" class="mx" data-c aria-label="' + t('Tutup') + '">' +
                I.x +
                '</button></div><div class="mb">' +
                body +
                '</div><div class="mf">' +
                foot +
                '</div></div>';
            root.appendChild(ov);
            document.body.style.overflow = 'hidden';

            function close() {
                if (onClose) {
                    onClose();
                }

                ov.remove();
                document.body.style.overflow = '';
                document.removeEventListener('keydown', k);

                if (from && from.isConnected) {
                    from.focus();
                }
            }

            function k(e) {
                if (e.key === 'Escape' && !root.querySelector('.ov2')) {
                    close();
                }
            }

            document.addEventListener('keydown', k);
            ov.addEventListener('click', function (e) {
                if (e.target === ov || e.target.closest('[data-c]')) {
                    close();
                }
            });

            return { el: ov, close: close };
        }

        function preview(r) {
            download(r);
            emit('permohonan-preview', r);
        }

        function edit(r) {
            window.location.href = '/modul/' + encodeURIComponent(r.form_type) + '?edit=' + encodeURIComponent(r.id);
        }

        // ---- aksi ----
        function kirim(r) {
            if (!window.PermohonanAPI) return;

            var unduhPenerima = ['permohonan-resign', 'permohonan-tidak-memperpanjang-kontrak'];
            var duaPenerima = unduhPenerima.indexOf(r.form_type) !== -1;
            var pilih = duaPenerima
                ? window.PermohonanAPI.chooseRecipients()
                : window.PermohonanAPI.showApproverPopup();

            pilih.then(function (pilihan) {
                if (!pilihan) return;

                var approver = duaPenerima ? pilihan.atasan : pilihan;
                var kirim;

                if (duaPenerima) {
                    var data = Object.assign({}, r.form_data || {}, {
                        penerima_atasan: pilihan.atasan,
                        penerima_hrd: pilihan.hrd,
                    });

                    if (!data.nama_atasan) data.nama_atasan = pilihan.atasan.nama || '';
                    if (!data.nama_hrd) data.nama_hrd = pilihan.hrd.nama || '';

                    kirim = window.PermohonanAPI.updatePermohonan(r.id, {
                        form_data: data,
                        status: 'menunggu',
                        approver_id: approver.id,
                        tanggal_pengajuan: new Date().toLocaleDateString('sv-SE'),
                    });
                } else {
                    kirim = window.PermohonanAPI.submitDraft(r.id, approver.id);
                }

                return kirim
                    .then(function () {
                        return reloadData();
                    })
                    .then(function () {
                        setTab('menunggu');
                        Alert.success(t('Permohonan berhasil dikirim.'));
                    });
            }).catch(function (e) {
                if (e && e.cancel) return;
                var msg = (e.response && e.response.data && e.response.data.message) || t('Gagal mengirim draft.');
                Alert.error(msg);
            });
        }

        function hapus(r) {
            Alert.confirm({
                title: t('Hapus draft?'),
                message: t('Draft yang dihapus tidak dapat dikembalikan.'),
                yes: t('Ya, hapus'),
                no: t('Tidak'),
                danger: true,
            }).then(function (ok) {
                if (!ok) return;
                if (!window.PermohonanAPI) return;
                window.PermohonanAPI.deleteDraft(r.id)
                    .then(function () {
                        reloadData();
                        Alert.success(t('Draft berhasil dihapus.'));
                    })
                    .catch(function (e) {
                        var msg = (e.response && e.response.data && e.response.data.message) || t('Gagal menghapus draft.');
                        Alert.error(msg);
                    });
            });
        }

        function batal(r) {
            Alert.confirm({
                title: t('Batalkan permohonan?'),
                message: t('Permohonan yang dibatalkan tidak dapat dikembalikan.'),
                yes: t('Ya, batalkan'),
                no: t('Tidak'),
                danger: true,
            }).then(function (ok) {
                if (!ok) return;
                if (!window.PermohonanAPI) return;
                window.PermohonanAPI.cancelPermohonan(r.id)
                    .then(function () {
                        reloadData();
                        setTab('riwayat');
                        Alert.success(t('Permohonan berhasil dibatalkan.'));
                    })
                    .catch(function (e) {
                        var msg = (e.response && e.response.data && e.response.data.message) || t('Gagal membatalkan permohonan.');
                        Alert.error(msg);
                    });
            });
        }

        function download(r) {
            window.open('/permohonan/' + r.id + '/pdf', '_blank', 'noopener');
            emit('permohonan-download', r);
        }

        document.addEventListener('click', function (e) {
            if (!root.isConnected) {
                return;
            }

            var b = e.target.closest('[data-a]');

            if (!b || b.disabled) {
                return;
            }

            var r = get(b.dataset.id),
                a = b.dataset.a;

            if (!r) {
                return;
            }

            if (a === 'up' || a === 'upsd') {
                curUp = r.id;
                curKind = a === 'up' ? 'lamp' : 'sd';
                $('fin').multiple = true;
                $('fin').click();
            } else if (a === 'cam' || a === 'camsd') {
                camera(r, a === 'camsd', b);
            } else if (a === 'edit') {
                edit(r, b);
            } else if (a === 'kirim') {
                kirim(r);
            } else if (a === 'hapus') {
                hapus(r);
            } else if (a === 'prev') {
                preview(r, b);
            } else if (a === 'batal') {
                batal(r);
            } else if (a === 'dl') {
                download(r);
            }
        });

        function addFiles(r, list, sd) {
            var bad = [],
                good = [];

            list.forEach(function (f) {
                var e = (f.name.split('.').pop() || '').toLowerCase(),
                    k = f.type === 'application/pdf' || e === 'pdf' ? 'pdf' : /^image\/(jpeg|png)$/.test(f.type) || /^(jpe?g|png)$/.test(e) ? 'img' : '';

                if (!k) {
                    bad.push(f.name + ' ' + t('(format tidak didukung)'));
                    return;
                }

                if (f.size > LIM) {
                    bad.push(f.name + ' ' + t('(lebih dari 5 MB)'));
                    return;
                }

                if (!sd && r.files.length + good.length >= MAXF) {
                    bad.push(f.name + ' ' + t('(maksimal :n berkas)', { n: MAXF }));
                    return;
                }

                good.push(f);
            });

            if (bad.length) {
                Alert.error(t('Tidak ditambahkan: :list.', { list: bad.join('; ') }), sd ? t('Surat dokter gagal') : t('Lampiran gagal'));
            }

            if (!good.length || !window.PermohonanAPI) {
                return;
            }

            var kind = sd ? 'surat_dokter' : 'lampiran';

            good.reduce(function (p, f) {
                return p.then(function () {
                    return window.PermohonanAPI.uploadAttachment(r.id, f, kind);
                });
            }, Promise.resolve())
                .then(reloadData)
                .then(function () {
                    emit('permohonan-unggah', { permohonan: r, tipe: sd ? 'surat-dokter' : 'lampiran' });
                    Alert.success(sd ? t('Surat dokter berhasil diunggah.') : t('Lampiran berhasil ditambahkan.'));
                })
                .catch(function (e) {
                    var msg = (e.response && e.response.data && e.response.data.message) || t('Gagal mengunggah berkas.');
                    Alert.error(msg, sd ? t('Surat dokter gagal') : t('Lampiran gagal'));
                });
        }

        function onFiles() {
            var r = get(curUp),
                l = [].slice.call(this.files);

            this.value = '';

            if (r) {
                addFiles(r, l, curKind === 'sd');
            }
        }

        $('fin').onchange = onFiles;
        $('cin').onchange = onFiles;

        // ---- foto dari kamera ----
        function camera(r, sd, from) {
            if (!sd && r.files.length >= MAXF) {
                Alert.error(t('Maksimal :n berkas lampiran.', { n: MAXF }));
                return;
            }

            if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) {
                curUp = r.id;
                curKind = sd ? 'sd' : 'lamp';
                $('cin').click();
                return;
            }

            var stream = null;
            var m = mdl(
                t('Ambil Foto'),
                '<video class="cv" playsinline muted></video>',
                '<button type="button" class="btn" data-c>' + t('Batal') + '</button><button type="button" class="btn go" id="shot" disabled>' +
                    I.cam +
                    t('Ambil Foto') + '</button>',
                from,
                function () {
                    if (stream) {
                        stream.getTracks().forEach(function (t) {
                            t.stop();
                        });
                    }

                    camStream = null;
                },
            );
            var v = m.el.querySelector('video'),
                shot = m.el.querySelector('#shot');

            navigator.mediaDevices
                .getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
                .then(function (s) {
                    if (!m.el.isConnected) {
                        s.getTracks().forEach(function (t) {
                            t.stop();
                        });
                        return;
                    }

                    stream = s;
                    camStream = s;
                    v.srcObject = s;
                    v.play();
                    shot.disabled = false;
                    shot.focus();
                })
                .catch(function () {
                    m.close();
                    Alert.error(
                        t('Kamera tidak dapat diakses. Periksa izin kamera pada browser Anda atau gunakan Unggah.'),
                        t('Kamera gagal'),
                    );
                });
            shot.onclick = function () {
                var c = document.createElement('canvas');

                c.width = v.videoWidth;
                c.height = v.videoHeight;
                c.getContext('2d').drawImage(v, 0, 0);
                c.toBlob(
                    function (b) {
                        if (!b) {
                            return;
                        }

                        var d = new Date(),
                            p = function (n) {
                                return ('0' + n).slice(-2);
                            };

                        m.close();
                        addFiles(
                            r,
                            [
                                new File([b], 'foto-' + d.getFullYear() + p(d.getMonth() + 1) + p(d.getDate()) + '-' + p(d.getHours()) + p(d.getMinutes()) + p(d.getSeconds()) + '.jpg', {
                                    type: 'image/jpeg',
                                }),
                            ],
                            sd,
                        );
                    },
                    'image/jpeg',
                    0.9,
                );
            };
        }

        render();

        document.addEventListener('livewire:navigating', function () {
            if (!root.isConnected) {
                return;
            }

            root.querySelectorAll('.md-ov, .ov2').forEach(function (el) {
                el.remove();
            });

            if (camStream) {
                camStream.getTracks().forEach(function (t) {
                    t.stop();
                });
                camStream = null;
            }

            document.body.style.overflow = '';
        });
    })();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPermohonanSaya);
} else {
    initPermohonanSaya();
}

document.addEventListener('livewire:navigated', initPermohonanSaya);
