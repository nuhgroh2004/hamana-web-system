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
    var sig = null;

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

            if ($('draft')) $('draft').textContent = 'Simpan Perubahan';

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
            return say('Anda belum memiliki tanda tangan. Buat di menu Tanda Tangan.');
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

    // Aksi formulir.
    function collect() {
        var data = {};

        new FormData(fm).forEach(function (value, key) {
            data[key] = value;
        });

        data.karyawan = EMP;
        data.ttd = sig;

        return data;
    }

    $('cetak').onclick = function () {
        window.print();
    };

    $('draft').onclick = function () {
        var data = collect();
        if (!window.PermohonanAPI) return say('API tidak tersedia.');
        $('draft').disabled = true;
        window.PermohonanAPI.saveDraft('form-absensi', data, [], false, sig)
            .then(function () {
                window.Alert.success('Draft berhasil disimpan.', 'Tersimpan').then(function () {
                    if (window.PermohonanAPI.isEditing()) {
                        window.location.href = '/modul/permohonan-saya';
                    }
                });
            })
            .catch(function (e) {
                var msg = (e.response && e.response.data && e.response.data.message) || 'Gagal menyimpan draft.';
                say(msg);
            })
            .finally(function () {
                $('draft').disabled = false;
            });
    };

    fm.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!fm.reportValidity()) {
            return say('Lengkapi ' + window.PermohonanAPI.fieldLabel(fm.querySelector(':invalid')) + ' terlebih dahulu.');
        }

        if (!sig) {
            $('sb').focus();
            return say('Tanda tangan belum dipilih — klik "Pilih tanda tangan".');
        }

        var submitBtn = fm.querySelector('[type=submit]');
        if (submitBtn) submitBtn.disabled = true;

        var data = collect();
        window.PermohonanAPI.submitPermohonan(root, 'form-absensi', data, [], false, sig)
            .then(function () {
                window.Alert.success('Permohonan berhasil dikirim.', 'Terkirim');
                setTimeout(function () {
                    window.location.href = '/modul/permohonan-saya';
                }, 1600);
            })
            .catch(function (e) {
                if (e && e.cancel) return;
                var msg = (e.response && e.response.data && e.response.data.message) || 'Gagal mengirim pengajuan.';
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
