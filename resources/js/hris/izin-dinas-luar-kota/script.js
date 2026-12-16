const izinDinasLuarRoots = new WeakSet();

function initIzinDinasLuarKota() {
    const root = document.getElementById('izin-dinas-luar-kota');

    if (!root || izinDinasLuarRoots.has(root)) {
        return;
    }

    izinDinasLuarRoots.add(root);

    // Data user & tanda tangan dari server
    var EMP = { nama: '', jabatan: '' };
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
                if ($('jb')) $('jb').value = EMP.jabatan || '';
                if ($('mnm')) $('mnm').textContent = EMP.nama || '';
                if ($('n2')) $('n2').value = EMP.nama || '';

                if (ctx.signature && ctx.signature.png) {
                    userSig = ctx.signature.png;
                    window.PermohonanAPI.applySigToForm(root, ctx);
                }
            })
            .catch(function () {});
    }

    // Itinerary: baris pertama wajib, baris lain wajib lengkap bila terisi.
    var itineraryRows = Array.from(fm.querySelectorAll('#it tbody tr'));

    function syncRows() {
        itineraryRows.forEach(function (row, index) {
            var fields = row.querySelectorAll('textarea, input');
            var active =
                index === 0 ||
                Array.from(fields).some(function (field) {
                    return field.value;
                });

            fields.forEach(function (field) {
                field.required = !!active;
            });
        });
    }

    itineraryRows.forEach(function (row) {
        row.addEventListener('input', syncRows);
        row.addEventListener('change', syncRows);
    });
    syncRows();

    if (window.PermohonanAPI) {
        window.PermohonanAPI.initEditForm(root, 'izin-dinas-luar-kota').then(function (ed) {
            if (!ed) return;

            if ($('draft')) $('draft').textContent = t('Simpan Perubahan');

            var saved = (ed.form_data && ed.form_data.ttd) || ed.signature_applicant;

            if (saved) {
                sig = saved;
                window.PermohonanAPI.applySelectedSig(root, saved);
            }

            function fillTable(selector, list, keys) {
                var tableRows = fm.querySelectorAll(selector + ' tbody tr');

                (list || []).forEach(function (item, index) {
                    var row = tableRows[index];

                    if (!row) return;

                    var fields = row.querySelectorAll('textarea, input');

                    keys.forEach(function (key, position) {
                        if (fields[position]) fields[position].value = item[key] || '';
                    });
                });
            }

            fillTable('#it', ed.form_data.itinerary, ['tempat', 'tanggal', 'jam', 'keperluan']);
            fillTable('#tp', ed.form_data.transportasi, ['transportasi', 'pergi', 'pulang']);
            fillTable('#lk', ed.form_data.lokasi, ['lokasi', 'estimasi_jarak', 'total_jarak']);

            syncRows();
        });
    }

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
        if (!$('n2').value) {
            $('n2').value = EMP.nama;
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
                resolve(file);
            };
            image.src = url;
        });
    }

    function escape(value) {
        return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;');
    }

    function paintFiles() {
        $('cnt').textContent = files.length + ' / ' + MAX + ' ' + t('berkas');
        $('fem').hidden = files.length > 0;
        $('fls').innerHTML = files
            .map(function (file, index) {
                return (
                    '<div class="fi"><svg class="i" viewBox="0 0 16 16"><path d="M3.5 1.5h6l3 3v10h-9zM9.5 1.5v3h3"/></svg>' +
                    '<span>' + escape(file.name) + '</span><small>' + size(file.size) + '</small>' +
                    '<button type="button" data-x="' + index + '" aria-label="' + t('Hapus') + '"><svg class="i" viewBox="0 0 16 16"><path d="M4 4l8 8M12 4l-8 8"/></svg></button></div>'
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

    // Aksi formulir.
    function collect() {
        var data = {};

        new FormData(fm).forEach(function (value, key) {
            if (key === 'jenis') {
                (data.jenis = data.jenis || []).push(value);
            } else {
                data[key] = value;
            }
        });

        data.karyawan = EMP;

        var tableRows = function (selector) {
            return Array.from(fm.querySelectorAll(selector + ' tbody tr'))
                .map(function (row) {
                    return Array.from(row.querySelectorAll('textarea, input')).map(function (field) {
                        return field.value;
                    });
                })
                .filter(function (row) {
                    return row.some(Boolean);
                });
        };

        data.itinerary = tableRows('#it').map(function (row) {
            return { tempat: row[0], tanggal: row[1], jam: row[2], keperluan: row[3] };
        });
        data.transportasi = tableRows('#tp').map(function (row) {
            return { transportasi: row[0], pergi: row[1], pulang: row[2] };
        });
        data.lokasi = tableRows('#lk').map(function (row) {
            return { lokasi: row[0], estimasi_jarak: row[1], total_jarak: row[2] };
        });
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
        window.PermohonanAPI.saveDraft('izin-dinas-luar-kota', data, files, $('ms') && $('ms').checked, sig)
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

        syncRows();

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
        window.PermohonanAPI.submitPermohonan(root, 'izin-dinas-luar-kota', data, files, $('ms') && $('ms').checked, sig)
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
    document.addEventListener('DOMContentLoaded', initIzinDinasLuarKota);
} else {
    initIzinDinasLuarKota();
}

document.addEventListener('livewire:navigated', initIzinDinasLuarKota);
