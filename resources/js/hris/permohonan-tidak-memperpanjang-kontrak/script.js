const permohonanTidakMemperpanjangKontrakRoots = new WeakSet();

function initPermohonanTidakMemperpanjangKontrak() {
    const root = document.getElementById('permohonan-tidak-memperpanjang-kontrak');

    if (!root || permohonanTidakMemperpanjangKontrakRoots.has(root)) {
        return;
    }

    permohonanTidakMemperpanjangKontrakRoots.add(root);

    var FORM_TYPE = 'permohonan-tidak-memperpanjang-kontrak';
    var EMP = { nama: '', bagian: '', nik: '' };
    var userSig = null;

    var $ = function (id) {
        return root.querySelector('#' + id);
    };
    var fm = $('fm');
    var files = [];
    var sig = null;
    var MAX = 10;

    function fillUser(ctx) {
        if (!ctx) return;

        EMP = ctx.user || {};
        if ($('nama')) $('nama').value = EMP.nama || '';
        if ($('nik')) $('nik').value = EMP.nik || '';
        if ($('jabatan')) $('jabatan').value = EMP.jabatan || '';
        if ($('departemen')) $('departemen').value = EMP.departemen || '';
        if ($('divisi')) $('divisi').value = EMP.divisi || '';
        if ($('tanggal_masuk')) $('tanggal_masuk').value = EMP.tanggal_masuk || '';
        if ($('mulai_kontrak')) $('mulai_kontrak').value = EMP.tanggal_masuk || '';
        if ($('akhir_kontrak')) $('akhir_kontrak').value = EMP.tanggal_keluar || '';
        if ($('no_hp')) $('no_hp').value = EMP.no_hp || '';
        if ($('email')) $('email').value = EMP.email || '';
        if ($('mnm')) $('mnm').textContent = EMP.nama || '';
        if ($('nama_karyawan')) $('nama_karyawan').value = EMP.nama || '';

        if (ctx.signature && ctx.signature.png) {
            userSig = ctx.signature.png;
            window.PermohonanAPI.applySigToForm(root, ctx);
        }
    }

    if (window.PermohonanAPI) {
        window.PermohonanAPI.loadContext(root)
            .then(fillUser)
            .catch(function () {});

        window.PermohonanAPI.initEditForm(root, FORM_TYPE).then(function (ed) {
            if (!ed) return;

            if ($('draft')) $('draft').textContent = t('Simpan Perubahan');

            var saved = (ed.form_data && ed.form_data.ttd) || ed.signature_applicant;

            if (saved) {
                sig = saved;
                window.PermohonanAPI.applySelectedSig(root, saved);
            }

            updateStatus();
        });
    }

    function updateStatus() {
        var status = $('status');
        var from = $('tgl_surat').value;
        var to = $('hari_terakhir').value;

        if (!from || !to) {
            status.textContent = '---';
            status.classList.remove('bad');
            return;
        }

        var days = (Date.parse(to + 'T00:00:00Z') - Date.parse(from + 'T00:00:00Z')) / 86400000;

        if (isNaN(days)) {
            status.textContent = '---';
            status.classList.remove('bad');
            return;
        }

        status.textContent = days >= 30 ? t('One Month Notice') : t('Tidak One Month Notice');
        status.classList.toggle('bad', days < 30);
    }

    ['tgl_surat', 'hari_terakhir'].forEach(function (id) {
        $(id).addEventListener('input', updateStatus);
        $(id).addEventListener('change', updateStatus);
    });

    updateStatus();

    function say(message) {
        var toast = $('toast');
        toast.textContent = message;
        toast.classList.add('on');
        clearTimeout(say.timer);
        say.timer = setTimeout(function () {
            toast.classList.remove('on');
        }, 2600);
    }

    // Tanda tangan.
    function menu(open) {
        $('mn').hidden = !open;
        $('sb').setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    $('sb').addEventListener('click', function (event) {
        event.stopPropagation();
        menu($('mn').hidden);
    });

    $('mo').addEventListener('click', function () {
        if (!userSig) {
            menu(false);
            return say(t('Anda belum memiliki tanda tangan. Buat di menu Tanda Tangan.'));
        }

        sig = userSig;
        $('sb').innerHTML = window.PermohonanAPI.sigImg(userSig, 60, 180);
        $('sb').classList.add('ok');
        if (!$('nama_karyawan').value) {
            $('nama_karyawan').value = EMP.nama || '';
        }
        menu(false);
    });

    function onDocClick(event) {
        if (!root.isConnected) {
            return;
        }

        if (!$('mn').contains(event.target)) {
            menu(false);
        }
    }

    function onDocKey(event) {
        if (event.key === 'Escape') {
            menu(false);
        }
    }

    document.addEventListener('click', onDocClick);
    document.addEventListener('keydown', onDocKey);

    // Lampiran.
    function size(n) {
        return n < 1048576
            ? Math.max(1, Math.round(n / 1024)) + ' KB'
            : (n / 1048576).toFixed(1) + ' MB';
    }

    function compress(file) {
        return new Promise(function (resolve) {
            if (!/^image\//.test(file.type) || file.size < 1048576) {
                return resolve(file);
            }

            var image = new Image();
            var url = URL.createObjectURL(file);

            image.onload = function () {
                var scale = Math.min(1, 1600 / Math.max(image.width, image.height));
                var canvas = document.createElement('canvas');
                canvas.width = Math.round(image.width * scale);
                canvas.height = Math.round(image.height * scale);
                canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    URL.revokeObjectURL(url);
                    resolve(
                        blob
                            ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })
                            : file,
                    );
                }, 'image/jpeg', 0.8);
            };
            image.onerror = function () {
                URL.revokeObjectURL(url);
                resolve(file);
            };
            image.src = url;
        });
    }

    function escape(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function paintFiles() {
        $('cnt').textContent = files.length + ' / ' + MAX + ' ' + t('berkas');
        $('fem').hidden = files.length > 0;
        $('fls').innerHTML = files
            .map(function (file, index) {
                return (
                    '<div class="fi"><span>' + escape(file.name) + '</span><small>' + size(file.size) + '</small>' +
                    '<button type="button" data-x="' + index + '" aria-label="' + t('Hapus') + ' ' + escape(file.name) + '">' + t('Hapus') + '</button></div>'
                );
            })
            .join('');

        var disabled = $('ms').checked || files.length >= MAX;
        $('pb').disabled = disabled;
        $('fb').disabled = disabled;
    }

    async function addFiles(list) {
        var errors = [];
        $('fe').hidden = true;

        for (var file of Array.from(list)) {
            if (files.length >= MAX) {
                errors.push(t('Maksimal :n berkas.', { n: MAX }));
                break;
            }

            // Kamera sebagian perangkat mengirim type kosong, jadi hanya tolak type yang jelas asing.
            if (file.type && !/^(image\/|application\/pdf$)/.test(file.type)) {
                errors.push(t(':name: format tidak didukung.', { name: file.name }));
                continue;
            }

            file = await compress(file);

            if (file.size > 5242880) {
                errors.push(t(':name: lebih dari 5 MB.', { name: file.name }));
                continue;
            }

            files.push(file);
        }

        if (errors.length) {
            $('fe').textContent = errors.join(' ');
            $('fe').hidden = false;
        }

        paintFiles();
    }

    $('pb').onclick = function () {
        $('fp').click();
    };
    $('fb').onclick = function () {
        if (!window.PermohonanAPI) return;

        window.PermohonanAPI.openCamera(function () {
            $('fc').click();
        }).then(function (file) {
            if (file) addFiles([file]);
        });
    };

    ['fp', 'fc'].forEach(function (id) {
        $(id).addEventListener('change', function () {
            addFiles(this.files);
            this.value = '';
        });
    });

    $('fls').addEventListener('click', function (event) {
        var button = event.target.closest('[data-x]');

        if (button) {
            files.splice(+button.dataset.x, 1);
            paintFiles();
        }
    });

    $('ms').addEventListener('change', function () {
        if (this.checked) {
            files = [];
            $('fe').hidden = true;
        }

        paintFiles();
    });

    // Aksi formulir.
    function collect() {
        var data = {};

        new FormData(fm).forEach(function (value, key) {
            if (key === 'inventaris') {
                (data.inventaris = data.inventaris || []).push(value);
            } else {
                data[key] = value;
            }
        });

        data.karyawan = EMP;
        data.ttd = sig;
        data.lampiran = files;
        data.lampiran_menyusul = $('ms').checked;

        return data;
    }

    $('cetak').onclick = function () {
        window.print();
    };

    $('draft').onclick = function () {
        var data = collect();
        if (!window.PermohonanAPI) return say(t('API tidak tersedia.'));

        $('draft').disabled = true;
        window.PermohonanAPI.saveDraft(FORM_TYPE, data, files, $('ms').checked, sig)
            .then(function () {
                window.Alert.success(t('Draft berhasil disimpan.'), t('Tersimpan')).then(function () {
                    if (window.PermohonanAPI.isEditing()) {
                        window.location.href = '/modul/permohonan-saya';
                    }
                });
            })
            .catch(function (e) {
                var msg = (e.response && e.response.data && e.response.data.message) || t('Gagal menyimpan draft.');
                say(msg);
            })
            .finally(function () {
                $('draft').disabled = false;
            });
    };

    fm.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!fm.reportValidity()) {
            return;
        }

        if (!sig) {
            $('sb').focus();
            return say(t('Tanda tangan belum dipilih. Pilih tanda tangan terlebih dahulu.'));
        }

        if (!window.PermohonanAPI) {
            return say(t('API tidak tersedia.'));
        }

        var submitBtn = fm.querySelector('[type=submit]');
        if (submitBtn) submitBtn.disabled = true;

        var data = collect();
        window.PermohonanAPI.chooseRecipients()
            .then(function (penerima) {
                data.penerima_atasan = penerima.atasan;
                data.penerima_hrd = penerima.hrd;

                if (!data.nama_atasan) {
                    data.nama_atasan = penerima.atasan.nama || '';
                    if ($('nama_atasan')) $('nama_atasan').value = data.nama_atasan;
                }

                if (!data.nama_hrd) {
                    data.nama_hrd = penerima.hrd.nama || '';
                    if ($('nama_hrd')) $('nama_hrd').value = data.nama_hrd;
                }

                return window.PermohonanAPI.submitPermohonan(
                    root, FORM_TYPE, data, files, $('ms').checked, sig, penerima.atasan
                );
            })
            .then(function () {
                window.Alert.success(t('Permohonan berhasil dikirim.'), t('Terkirim'));
                setTimeout(function () {
                    window.location.href = '/modul/permohonan-saya';
                }, 1600);
            })
            .catch(function (e) {
                if (e && e.cancel) return;
                var msg = (e.response && e.response.data && e.response.data.message) || t('Gagal mengirim pengajuan.');
                window.Alert.error(msg);
            })
            .finally(function () {
                if (submitBtn) submitBtn.disabled = false;
            });
    });

    // Skala kertas A4 mengikuti lebar yang tersedia.
    var cleanupFit = window.PermohonanAPI
        ? window.PermohonanAPI.fitPaper($('stage'))
        : null;

    document.addEventListener('livewire:navigating', function () {
        if (!root.isConnected) {
            return;
        }

        if (cleanupFit) {
            cleanupFit();
        }

        document.removeEventListener('click', onDocClick);
        document.removeEventListener('keydown', onDocKey);
    });

    paintFiles();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPermohonanTidakMemperpanjangKontrak);
} else {
    initPermohonanTidakMemperpanjangKontrak();
}

document.addEventListener('livewire:navigated', initPermohonanTidakMemperpanjangKontrak);
