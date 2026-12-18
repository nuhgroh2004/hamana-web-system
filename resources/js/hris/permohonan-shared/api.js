/**
 * PermohonanAPI — shared utilities untuk semua form permohonan.
 * Ponytail: 1 file, 1 responsibility per function, no over-engineering.
 */
(function (window) {
    'use strict';

    var _ctx = null;   // cached user context (user + signature)
    var _ctxP = null;  // in-flight context request
    var _emp = null;   // cached active employees list
    var _editId = null;   // id permohonan yang sedang diedit lewat formulir
    var _editData = null;

    // ---- helpers ----

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/"/g, '&quot;');
    }

    function ini(n) {
        return String(n || '').trim().split(/\s+/).slice(0, 2)
            .map(function (w) { return w[0] || ''; }).join('').toUpperCase() || '?';
    }

    function sigImg(png, h, maxW) {
        return '<img src="' + esc(png) + '" style="max-height:' + (h || 85) + 'px;max-width:' + (maxW || 180) + 'px;object-fit:contain" alt="TTD">';
    }

    // ---- API fetch helpers ----

    function initialData(root) {
        var node = (root || document).querySelector('[data-hris-initial-data]');

        if (!node) return {};

        try {
            return JSON.parse(node.textContent || '{}');
        } catch (e) {
            return {};
        }
    }

    function loadContext(root) {
        if (_ctx) return Promise.resolve(_ctx);
        if (_ctxP) return _ctxP;

        var node = (root || document).querySelector('[data-hris-initial-data]');
        var data = initialData(root);

        if (Object.prototype.hasOwnProperty.call(data, 'context')) {
            _ctx = data.context;
            delete data.context;
            if (node) node.textContent = JSON.stringify(data);

            return Promise.resolve(_ctx);
        }

        _ctxP = window.axios.get('/api/user-context').then(function (r) {
            _ctx = r.data;
            _ctxP = null;

            return _ctx;
        }).catch(function (e) {
            _ctxP = null;
            throw e;
        });

        return _ctxP;
    }

    function loadKaryawanAktif() {
        if (_emp) return Promise.resolve(_emp);
        return window.axios.get('/api/karyawan-aktif').then(function (r) {
            _emp = r.data.data;
            return _emp;
        });
    }

    // ---- kamera ----
    // Membuka kamera (getUserMedia) dan mengembalikan File foto, atau null
    // jika dibatalkan. `fallback` dipanggil bila browser tidak mendukung kamera.
    function openCamera(fallback) {
        return new Promise(function (resolve) {
            if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) {
                if (fallback) fallback();
                resolve(null);
                return;
            }

            var ov = document.createElement('div');
            ov.className = 'cam-ov';
            ov.innerHTML =
                '<div class="cam-dlg" role="dialog" aria-modal="true" aria-label="' + t('Ambil Foto') + '">' +
                '<video class="cam-video" playsinline muted></video>' +
                '<div class="cam-act"><button type="button" class="cam-btn" data-cam-close>' + t('Batal') + '</button>' +
                '<button type="button" class="cam-btn go" data-cam-shot disabled>' + t('Ambil Foto') + '</button></div></div>';
            document.body.appendChild(ov);
            document.body.style.overflow = 'hidden';

            var video = ov.querySelector('video');
            var shot = ov.querySelector('[data-cam-shot]');
            var stream = null;
            var done = false;

            function close(file) {
                if (done) return;

                done = true;

                if (stream) {
                    stream.getTracks().forEach(function (t) { t.stop(); });
                }

                ov.remove();
                document.body.style.overflow = '';
                document.removeEventListener('keydown', onKey);
                resolve(file || null);
            }

            function onKey(e) {
                if (e.key === 'Escape') close(null);
            }

            document.addEventListener('keydown', onKey);
            ov.addEventListener('click', function (e) {
                if (e.target === ov || e.target.closest('[data-cam-close]')) close(null);
            });

            shot.addEventListener('click', function () {
                var c = document.createElement('canvas');

                c.width = video.videoWidth;
                c.height = video.videoHeight;
                c.getContext('2d').drawImage(video, 0, 0);
                c.toBlob(function (blob) {
                    if (!blob) return;

                    var d = new Date();
                    var p = function (n) { return ('0' + n).slice(-2); };
                    var name = 'foto-' + d.getFullYear() + p(d.getMonth() + 1) + p(d.getDate()) +
                        '-' + p(d.getHours()) + p(d.getMinutes()) + p(d.getSeconds()) + '.jpg';

                    close(new File([blob], name, { type: 'image/jpeg' }));
                }, 'image/jpeg', 0.9);
            });

            navigator.mediaDevices
                .getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
                .then(function (s) {
                    if (done) {
                        s.getTracks().forEach(function (t) { t.stop(); });
                        return;
                    }

                    stream = s;
                    video.srcObject = s;
                    video.play();
                    shot.disabled = false;
                    shot.focus();
                })
                .catch(function () {
                    close(null);
                    if (window.Alert) {
                        window.Alert.error(t('Kamera tidak dapat diakses. Periksa izin kamera atau gunakan Pilih Berkas.'), t('Kamera gagal'));
                    }
                });
        });
    }

    // ---- Approver Popup (Pilih Penerima -> Tombol Kirim -> Alert.confirm) ----

    function chooseRecipients() {
        return showApproverPopup(t('Atasan / Kepala Unit'), { confirm: false })
            .then(function (atasan) {
                if (!atasan) return Promise.reject(Object.assign(new Error('cancel'), { cancel: true }));

                return showApproverPopup(t('HRD'))
                    .then(function (hrd) {
                        if (!hrd) return Promise.reject(Object.assign(new Error('cancel'), { cancel: true }));

                        return { atasan: atasan, hrd: hrd };
                    });
            });
    }

    function showApproverPopup(role, options) {
        if (typeof role !== 'string') role = '';
        var opts = options || {};
        return loadKaryawanAktif().then(function (list) {
            return new Promise(function (resolve) {
                var selected = null;
                var ov = document.createElement('div');
                ov.className = 'ap-ov';
                ov.innerHTML = buildPopupHtml(list, role, opts.confirm === false ? t('Lanjut') : t('Kirim'));
                document.body.appendChild(ov);
                document.body.style.overflow = 'hidden';

                var inp = ov.querySelector('.ap-search');
                var pickEl = ov.querySelector('.ap-pick');
                var sendBtn = ov.querySelector('[data-pop-send]');
                if (inp) inp.focus();

                function close(result) {
                    document.removeEventListener('keydown', onKey);
                    ov.remove();
                    document.body.style.overflow = '';
                    resolve(result || null);
                }

                function onKey(e) {
                    if (e.key === 'Escape') {
                        close(null);
                    }
                }
                document.addEventListener('keydown', onKey);

                ov.addEventListener('click', function (e) {
                    if (e.target === ov || e.target.closest('[data-pop-close]')) {
                        close(null);
                        return;
                    }

                    var item = e.target.closest('.ap-item[data-id]');
                    if (item) {
                        ov.querySelectorAll('.ap-item.on').forEach(function (el) {
                            el.classList.remove('on');
                        });
                        item.classList.add('on');
                        selected = {
                            id: +item.dataset.id,
                            nama: item.dataset.nama,
                            jabatan: item.dataset.jabatan,
                        };
                        if (pickEl) {
                            pickEl.innerHTML = t('Penerima:') + ' <b>' + esc(selected.nama) + '</b> · ' + esc(selected.jabatan);
                        }
                        if (sendBtn) {
                            sendBtn.disabled = false;
                        }
                        return;
                    }

                    if (e.target.closest('[data-pop-send]') && selected) {
                        var target = selected;
                        if (opts.confirm === false) {
                            close(target);
                            return;
                        }
                        var confirmPromise = window.Alert && typeof window.Alert.confirm === 'function'
                            ? window.Alert.confirm({
                                title: t('Kirim Permohonan?'),
                                message: t('Permohonan akan dikirim ke :nama (:jabatan).', { nama: target.nama, jabatan: target.jabatan }),
                                yes: t('Kirim'),
                                no: t('Batal'),
                            })
                            : Promise.resolve(window.confirm(t('Kirim permohonan ke :nama?', { nama: target.nama })));

                        confirmPromise.then(function (ok) {
                            if (ok) {
                                close(target);
                            }
                        });
                    }
                });

                if (inp) {
                    inp.addEventListener('input', function () {
                        var q = inp.value.trim().toLowerCase();
                        var visible = 0;
                        ov.querySelectorAll('.ap-item[data-id]').forEach(function (el) {
                            var match = !q || el.textContent.toLowerCase().indexOf(q) !== -1;
                            el.hidden = !match;
                            if (match) visible++;
                        });
                        var emptyEl = ov.querySelector('.ap-none');
                        if (emptyEl) emptyEl.hidden = visible > 0;
                    });
                }
            });
        });
    }

    function buildPopupHtml(list, role, actionLabel) {
        var items = list.map(function (e) {
            return '<button type="button" class="ap-item" data-id="' + esc(e.id) +
                '" data-nama="' + esc(e.nama) + '" data-jabatan="' + esc(e.jabatan) + '">' +
                '<span class="ap-av">' + esc(ini(e.nama)) + '</span>' +
                '<span class="ap-info"><b>' + esc(e.nama) + '</b><small>' + esc(e.jabatan) + '</small></span>' +
                '<span class="ap-ck" aria-hidden="true">&#10003;</span>' +
                '</button>';
        }).join('');

        var heading = role ? t('Pilih Penerima') + ': ' + role : t('Pilih Penerima Permohonan');

        return '<div class="ap-dlg" role="dialog" aria-modal="true" aria-labelledby="ap-ttl">' +
            '<div class="ap-hd">' +
            '<div><span class="ap-eyebrow">' + t('Tujuan Pengiriman') + '</span><h2 id="ap-ttl">' + esc(heading) + '</h2></div>' +
            '<button type="button" class="ap-x" data-pop-close aria-label="' + t('Tutup') + '">&times;</button>' +
            '</div>' +
            '<div class="ap-searchw">' +
            '<input type="search" class="ap-search" placeholder="' + t('Cari nama atau jabatan…') + '" autocomplete="off">' +
            '</div>' +
            '<div class="ap-list">' +
            items +
            '<p class="ap-none"' + (list.length ? ' hidden' : '') + '>' + t('Tidak ada karyawan aktif yang cocok.') + '</p>' +
            '</div>' +
            '<div class="ap-ft">' +
            '<p class="ap-pick">' + t('Pilih salah satu penerima di atas untuk mengaktifkan tombol Kirim.') + '</p>' +
            '<div class="ap-fb">' +
            '<button type="button" class="ap-btn" data-pop-close>' + t('Batal') + '</button>' +
            '<button type="button" class="ap-btn go" data-pop-send disabled>' + esc(actionLabel || t('Kirim')) + '</button>' +
            '</div></div></div>';
    }

    // ---- signature display on form ----

    /**
     * Isi opsi dropdown tanda tangan (mo) tanpa memilih otomatis pada tombol sb.
     * User tetap harus klik "Pilih tanda tangan" secara manual.
     */
    function applySigToForm(root, ctx) {
        var $ = function (id) { return root.querySelector('#' + id); };
        var mo = $('mo'), mnm = $('mnm');
        if (!ctx || !ctx.signature || !ctx.user) return null;

        var png = ctx.signature.png;
        var th = mo && mo.querySelector('.th');
        if (th) th.innerHTML = sigImg(png, 25, 60);
        if (mnm) mnm.textContent = ctx.user.nama;

        return null;
    }

    // ---- mode edit formulir ----

    function applySelectedSig(root, png) {
        var sb = root.querySelector('#sb');

        if (!sb || !png) return;

        sb.innerHTML = sigImg(png, 85, 180);
        sb.classList.add('ok');
    }

    function applyFormData(root, data) {
        if (!data) return;

        var skip = {
            karyawan: 1,
            ttd: 1,
            lampiran: 1,
            baris: 1,
            itinerary: 1,
            transportasi: 1,
            lokasi: 1,
        };
        var changed = [];

        Object.keys(data).forEach(function (key) {
            if (skip[key]) return;

            var els = root.querySelectorAll('[name="' + key.replace(/"/g, '\\"') + '"]');

            if (!els.length) return;

            var value = data[key];

            Array.prototype.forEach.call(els, function (el) {
                if (el.type === 'checkbox' || el.type === 'radio') {
                    el.checked = Array.isArray(value)
                        ? value.indexOf(el.value) !== -1
                        : String(value) === el.value;
                } else if (el.type !== 'file') {
                    el.value = value == null ? '' : value;
                } else {
                    return;
                }

                changed.push(el);
            });
        });

        // Semua nilai sudah terisi, baru jalankan handler form (tanggal, jenis, dll).
        changed.forEach(function (el) {
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });

        var ms = root.querySelector('#ms');

        if (ms) {
            ms.checked = !!data.lampiran_menyusul;
            ms.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function initEditForm(root, formType) {
        var id = new URLSearchParams(window.location.search).get('edit');

        if (!id) return Promise.resolve(null);

        var initial = initialData(root);

        if (Object.prototype.hasOwnProperty.call(initial, 'editRequest')) {
            var preloaded = initial.editRequest;

            if (!preloaded || String(preloaded.id) !== String(id) || preloaded.form_type !== formType) {
                return Promise.resolve(null);
            }

            _editId = preloaded.id;
            _editData = preloaded;
            applyFormData(root, preloaded.form_data || {});

            return Promise.resolve(preloaded);
        }

        return loadContext(root)
            .catch(function () { return null; })
            .then(function () {
                return window.axios.get('/api/permohonan/' + encodeURIComponent(id));
            })
            .then(function (res) {
                var data = res && res.data && res.data.data;

                if (!data || data.form_type !== formType) return null;

                _editId = data.id;
                _editData = data;
                applyFormData(root, data.form_data || {});

                return data;
            })
            .catch(function () {
                return null;
            });
    }

    function editFormData() {
        return { id: _editId, data: _editData };
    }

    function isEditing() {
        return !!_editId;
    }

    // Nama kolom pertama yang tidak valid, untuk pesan yang terlihat.
    function fieldLabel(field) {        if (!field) return t('formulir');
        var label = field.id ? document.querySelector('label[for="' + field.id + '"]') : null;
        return (label && label.textContent.trim()) || field.getAttribute('aria-label') || field.name || t('formulir');
    }

    // ---- A4 stage scaler (dipakai semua form) ----

    function fitPaper(stage) {
        if (!stage) return null;
        var fit = stage.firstElementChild;
        var paper = fit && fit.firstElementChild;
        if (!fit || !paper) return null;

        var frame = 0;

        function resize() {
            var w = stage.clientWidth;
            if (!w) return;
            var scale = Math.min(1, w / 794);
            paper.style.transform = 'scale(' + scale + ')';
            fit.style.width = Math.round(794 * scale) + 'px';
            fit.style.height = Math.round(paper.offsetHeight * scale) + 'px';
        }

        function schedule() {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(resize);
        }

        var observer = null;
        if (window.ResizeObserver) {
            observer = new ResizeObserver(schedule);
            observer.observe(stage);
            observer.observe(paper);
        }
        window.addEventListener('resize', schedule);
        resize();

        return function cleanup() {
            cancelAnimationFrame(frame);
            if (observer) observer.disconnect();
            window.removeEventListener('resize', schedule);
        };
    }

    // ---- form submission ----

    function buildFd(formType, formData, files, lampiranMenyusul, sigPng, status, approverId) {
        var fd = new FormData();
        fd.append('form_type', formType);
        fd.append('form_data', JSON.stringify(formData));
        fd.append('status', status);
        fd.append('tanggal_pengajuan', new Date().toLocaleDateString('sv-SE'));
        fd.append('lampiran_kind', lampiranKind(formData));
        if (sigPng) fd.append('signature_applicant', sigPng);
        if (approverId) fd.append('approver_id', approverId);
        if (lampiranMenyusul) fd.append('lampiran_menyusul', '1');
        (files || []).forEach(function (f) { fd.append('lampiran[]', f); });
        return fd;
    }

    function lampiranKind(formData) {
        return formData && formData.lampiran_kind === 'surat_dokter' ? 'surat_dokter' : 'lampiran';
    }

    function uploadFiles(permohonanId, files, kind) {
        return (files || []).reduce(function (promise, file) {
            return promise.then(function () {
                return uploadAttachment(permohonanId, file, kind || 'lampiran');
            });
        }, Promise.resolve());
    }

    function updateRequest(id, formData, status, approverId, files) {
        var payload = Object.assign({}, formData);
        delete payload.lampiran;

        var body = {
            form_data: payload,
            status: status,
            tanggal_pengajuan: (_editData && _editData.tgl) || new Date().toLocaleDateString('sv-SE'),
        };

        if (approverId) body.approver_id = approverId;

        return window.axios.put('/api/permohonan/' + id, body).then(function (res) {
            return uploadFiles(id, files, lampiranKind(payload)).then(function () {
                return res;
            });
        });
    }

    function saveDraft(formType, formData, files, lampiranMenyusul, sigPng) {
        if (_editId) {
            return updateRequest(_editId, formData, 'draft', null, files);
        }

        return window.axios.post('/api/permohonan',
            buildFd(formType, formData, files, lampiranMenyusul, sigPng, 'draft'),
            { headers: { 'Content-Type': 'multipart/form-data' } }
        );
    }

    function submitPermohonan(root, formType, formData, files, lampiranMenyusul, sigPng, preselectedApprover) {
        return (preselectedApprover ? Promise.resolve(preselectedApprover) : showApproverPopup()).then(function (approver) {
            if (!approver) return Promise.reject(Object.assign(new Error('cancel'), { cancel: true }));

            if (_editId) {
                return updateRequest(_editId, formData, 'menunggu', approver.id, files);
            }

            return window.axios.post('/api/permohonan',
                buildFd(formType, formData, files, lampiranMenyusul, sigPng, 'menunggu', approver.id),
                { headers: { 'Content-Type': 'multipart/form-data' } }
            );
        });
    }

    function submitDraft(permohonanId, approverId) {
        return window.axios.post('/api/permohonan/' + permohonanId + '/kirim', { approver_id: approverId });
    }

    function updatePermohonan(permohonanId, data) {
        return window.axios.put('/api/permohonan/' + permohonanId, data);
    }

    function uploadAttachment(permohonanId, file, kind) {
        var fd = new FormData();
        fd.append('file', file);
        fd.append('kind', kind || 'lampiran');
        return window.axios.post('/api/permohonan/' + permohonanId + '/lampiran', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    }

    function cancelPermohonan(permohonanId) {
        return window.axios.post('/api/permohonan/' + permohonanId + '/batal');
    }

    function deleteDraft(permohonanId) {
        return window.axios.delete('/api/permohonan/' + permohonanId);
    }

    function clearCache() {
        _ctx = null;
        _ctxP = null;
        _emp = null;
        _editId = null;
        _editData = null;
    }

    // Auto-clear cache on Livewire navigation so stale user/employee data
    // is never reused after the user switches pages or the session refreshes.
    document.addEventListener('livewire:navigating', function () {
        _ctx = null;
        _ctxP = null;
        _emp = null;
        _editId = null;
        _editData = null;
    });

    // expose
    window.PermohonanAPI = {
        loadContext: loadContext,
        openCamera: openCamera,
        loadKaryawanAktif: loadKaryawanAktif,
        showApproverPopup: showApproverPopup,
        chooseRecipients: chooseRecipients,
        applySigToForm: applySigToForm,
        fieldLabel: fieldLabel,
        fitPaper: fitPaper,
        saveDraft: saveDraft,
        submitPermohonan: submitPermohonan,
        submitDraft: submitDraft,
        updatePermohonan: updatePermohonan,
        uploadAttachment: uploadAttachment,
        applyFormData: applyFormData,
        applySelectedSig: applySelectedSig,
        initEditForm: initEditForm,
        editFormData: editFormData,
        isEditing: isEditing,
        cancelPermohonan: cancelPermohonan,
        deleteDraft: deleteDraft,
        clearCache: clearCache,
        sigImg: sigImg,
        esc: esc,
    };

})(window);
