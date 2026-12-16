const formAbsensiRoots = new WeakSet();

function initFormAbsensi() {
    const root = document.getElementById('form-absensi');

    if (!root || formAbsensiRoots.has(root)) {
        return;
    }

    formAbsensiRoots.add(root);

    // Data user & tanda tangan dari server
    var EMP = { nama: '', bagian: '', jabatan: '' };
    var userSig = null;

    var $ = function (id) {
        return root.querySelector('#' + id);
    };
    var fm = $('fm');
    var files = [];
    var sig = null;
    var MAX = 10;

    if (window.PermohonanAPI) {
        window.PermohonanAPI.loadContext(root)
            .then(function (ctx) {
                if (!ctx) return;
                EMP = ctx.user || {};
                if ($('en')) $('en').value = EMP.nama || '';
                if ($('n2')) $('n2').value = EMP.nama || '';
                if ($('bg')) $('bg').value = EMP.bagian || '';
                if ($('ps')) $('ps').value = EMP.jabatan || '';
                if ($('mnm')) $('mnm').textContent = EMP.nama || '';

                if (ctx.signature && ctx.signature.png) {
                    userSig = ctx.signature.png;
                    window.PermohonanAPI.applySigToForm(root, ctx);
                }
            })
            .catch(function () {});
    }

    if (window.PermohonanAPI) {
        window.PermohonanAPI.initEditForm(root, 'form-absensi').then(function (ed) {
            if (!ed) return;

            if ($('draft')) $('draft').textContent = t('Simpan Perubahan');

            var saved = (ed.form_data && ed.form_data.ttd) || ed.signature_applicant;

            if (saved) {
                sig = saved;
                window.PermohonanAPI.applySelectedSig(root, saved);
            }
        });
    }

    // Area alasan menyesuaikan tinggi isinya.
    var reason = $('als');

    function grow() {
        reason.style.height = 'auto';
        reason.style.height = Math.max(30, reason.scrollHeight) + 'px';
    }

    reason.addEventListener('input', grow);
    grow();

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
        $('sb').setAttribute('aria-expanded', open);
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
        $('sb').innerHTML = '<img src="' + userSig + '" style="max-height:85px;max-width:180px;object-fit:contain" alt="TTD">';
        $('sb').classList.add('ok');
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
    var fileIcon = $('att-file') ? $('att-file').innerHTML.trim() : '';
    var xIcon = $('att-x') ? $('att-x').innerHTML.trim() : '';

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
                resolve(file);
            };
            image.src = url;
        });
    }

    function escapeHtml(value) {
        return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;');
    }

    function paintFiles() {
        $('cnt').textContent = files.length + ' / ' + MAX + ' ' + t('berkas');
        $('fem').hidden = files.length > 0;
        $('fls').innerHTML = files
            .map(function (file, index) {
                return (
                    '<div class="fi">' + fileIcon +
                    '<span>' + escapeHtml(file.name) + '</span><small>' + size(file.size) + '</small>' +
                    '<button type="button" data-x="' + index + '" aria-label="' + t('Hapus') + ' ' + escapeHtml(file.name) + '">' + xIcon + '</button></div>'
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

    paintFiles();

    // Aksi formulir.
    function collect() {
        var data = {};

        new FormData(fm).forEach(function (value, key) {
            data[key] = value;
        });

        data.karyawan = EMP;
        data.ttd = sig;
        data.lampiran = files;
        data.lampiran_kind = 'lampiran';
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
        window.PermohonanAPI.saveDraft('form-absensi', data, files, $('ms') && $('ms').checked, sig)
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
            return say(t('Lengkapi :field terlebih dahulu.', { field: window.PermohonanAPI.fieldLabel(fm.querySelector(':invalid')) }));
        }

        if (!sig) {
            $('sb').focus();
            return say(t('Tanda tangan belum dipilih — klik "Pilih tanda tangan".'));
        }

        var submitBtn = fm.querySelector('[type=submit]');
        if (submitBtn) submitBtn.disabled = true;

        var data = collect();
        window.PermohonanAPI.submitPermohonan(root, 'form-absensi', data, files, $('ms') && $('ms').checked, sig)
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
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFormAbsensi);
} else {
    initFormAbsensi();
}

document.addEventListener('livewire:navigated', initFormAbsensi);
