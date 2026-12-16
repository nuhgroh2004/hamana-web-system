const initializedRoots = new WeakSet();

function initSaran() {
    const root = document.getElementById('saran');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    var initial = {};
    try {
        initial = JSON.parse(root.querySelector('[data-hris-initial-data]')?.textContent || '{}');
    } catch (e) {}

    (function () {
        var $ = function (id) {
                return document.getElementById(id);
            },
            MAX = 5,
            LIM = 5 * 1024 * 1024,
            files = [];
        var PDF =
                '<svg class="i" viewBox="0 0 16 16"><path d="M3.5 1.5h6l3 3v10h-9z"/><path d="M9.5 1.5v3h3M5.5 9h5M5.5 11.5h5"/></svg>',
            X = '<svg class="i" viewBox="0 0 16 16"><path d="M4 4l8 8M12 4l-8 8"/></svg>';

        function esc(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;');
        }

        function kind(f) {
            var t = f.type,
                e = (f.name.split('.').pop() || '').toLowerCase();

            if (t === 'application/pdf' || e === 'pdf') {
                return 'pdf';
            }

            if (t === 'image/jpeg' || t === 'image/png' || e === 'jpg' || e === 'jpeg' || e === 'png') {
                return 'img';
            }

            return '';
        }

        function sz(n) {
            return n < 1048576 ? Math.max(1, Math.round(n / 1024)) + ' KB' : (n / 1048576).toFixed(1) + ' MB';
        }

        // ---- tab & riwayat ----
        var tabs = root.querySelectorAll('.tabs [data-tab]');

        function tab(name) {
            tabs.forEach(function (b) {
                var on = b.dataset.tab === name;

                b.setAttribute('aria-selected', on ? 'true' : 'false');
                b.tabIndex = on ? 0 : -1;
                $('p-' + b.dataset.tab).hidden = !on;
            });
        }

        tabs.forEach(function (b) {
            b.addEventListener('click', function () {
                tab(b.dataset.tab);
            });
        });

        tab('tulis');

        function loadRiwayat(preloaded) {
            var request = preloaded
                ? Promise.resolve(preloaded)
                : window.axios.get('/api/saran').then(function (res) {
                    return (res.data && res.data.data) || [];
                });

            return request.then(function (rows) {

                $('re').hidden = rows.length > 0;
                $('rl').innerHTML = rows
                    .map(function (r) {
                        return (
                            '<article class="item"><time class="ih">' +
                            esc(r.tgl) +
                            '</time><p class="ib">' +
                            esc(r.saran) +
                            '</p>' +
                            (r.files && r.files.length
                                ? '<div class="ia">' +
                                  r.files
                                      .map(function (f) {
                                          return (
                                              '<a class="al" href="' +
                                              esc(f.u) +
                                              '" target="_blank" rel="noopener">' +
                                              esc(f.n) +
                                              '<span>' +
                                              sz(f.s) +
                                              '</span></a>'
                                          );
                                      })
                                      .join('') +
                                  '</div>'
                                : '') +
                            '</article>'
                        );
                    })
                    .join('');
            });
        }

        // ---- teks saran ----
        $('sr').addEventListener('input', function () {
            $('cn').textContent = this.value.length + '/2000';

            if (this.value.trim()) {
                $('se').textContent = '';
                this.classList.remove('bad');
            }
        });

        // ---- lampiran ----
        function add(list) {
            var bad = [];

            [].forEach.call(list, function (f) {
                if (!kind(f)) {
                    bad.push(f.name + t(' (format tidak didukung)'));
                    return;
                }

                if (f.size > LIM) {
                    bad.push(f.name + t(' (lebih dari 5 MB)'));
                    return;
                }

                if (
                    files.some(function (x) {
                        return x.file.name === f.name && x.file.size === f.size;
                    })
                ) {
                    return;
                }

                if (files.length >= MAX) {
                    bad.push(f.name + t(' (maksimal :n file)', { n: MAX }));
                    return;
                }

                files.push({ file: f, url: kind(f) === 'img' ? URL.createObjectURL(f) : '' });
            });

            draw();

            if (bad.length) {
                Alert.error(t('Tidak ditambahkan: ') + bad.join('; ') + '.', t('Lampiran gagal'));
            }
        }

        function draw() {
            $('fl').innerHTML = files
                .map(function (x, i) {
                    return (
                        '<div class="fi"><div class="fth">' +
                        (x.url ? '<img src="' + x.url + '" alt="">' : PDF) +
                        '</div><div class="fn"><b>' +
                        esc(x.file.name) +
                        '</b><span>' +
                        sz(x.file.size) +
                        '</span></div><button type="button" class="rm" data-rm="' +
                        i +
                        '" aria-label="' +
                        t('Hapus') +
                        ' ' +
                        esc(x.file.name) +
                        '">' +
                        X +
                        '</button></div>'
                    );
                })
                .join('');
            $('fc').textContent = files.length + '/' + MAX + t(' file');
            $('pick').disabled = $('cam').disabled = files.length >= MAX;
        }

        $('fl').addEventListener('click', function (e) {
            var b = e.target.closest('[data-rm]');

            if (!b) {
                return;
            }

            var x = files.splice(+b.dataset.rm, 1)[0];

            if (x && x.url) {
                URL.revokeObjectURL(x.url);
            }

            draw();
        });

        $('pick').onclick = function () {
            $('fin').click();
        };

        $('fin').onchange = function () {
            add(this.files);
            this.value = '';
        };

        $('cin').onchange = function () {
            add(this.files);
            this.value = '';
        };

        var dz = $('dz');

        ['dragenter', 'dragover'].forEach(function (n) {
            dz.addEventListener(n, function (e) {
                e.preventDefault();
                dz.classList.add('on');
            });
        });

        ['dragleave', 'drop'].forEach(function (n) {
            dz.addEventListener(n, function (e) {
                e.preventDefault();
                dz.classList.remove('on');
            });
        });

        dz.addEventListener('drop', function (e) {
            add(e.dataTransfer.files);
        });

        // ---- kamera ----
        $('cam').onclick = function () {
            if (files.length >= MAX) {
                return;
            }

            if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) {
                $('cin').click();
                return;
            }

            var ov = document.createElement('div'),
                stream;

            ov.className = 'md-ov';
            ov.innerHTML =
                '<div class="md" role="dialog" aria-modal="true" aria-label="' +
                t('Ambil foto') +
                '"><div class="mh"><span>' +
                t('Ambil Foto') +
                '</span><button type="button" class="mx" data-c aria-label="' +
                t('Tutup') +
                '">' +
                X +
                '</button></div><div class="mb"><video class="cv" playsinline muted></video></div><div class="mf"><button type="button" class="btn" data-c>' +
                t('Batal') +
                '</button><button type="button" class="btn go" id="shot" disabled>' +
                t('Ambil Foto') +
                '</button></div></div>';
            root.appendChild(ov);

            var v = ov.querySelector('video'),
                shot = ov.querySelector('#shot');

            function close() {
                if (stream) {
                    stream.getTracks().forEach(function (t) {
                        t.stop();
                    });
                }

                ov.remove();
                document.removeEventListener('keydown', esk);
            }

            function esk(e) {
                if (e.key === 'Escape') {
                    close();
                }
            }

            document.addEventListener('keydown', esk);
            ov.addEventListener('click', function (e) {
                if (e.target === ov || e.target.closest('[data-c]')) {
                    close();
                }
            });
            navigator.mediaDevices
                .getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
                .then(function (s) {
                    if (!ov.isConnected) {
                        s.getTracks().forEach(function (t) {
                            t.stop();
                        });
                        return;
                    }

                    stream = s;
                    v.srcObject = s;
                    v.play();
                    shot.disabled = false;
                    shot.focus();
                })
                .catch(function () {
                    close();
                    Alert.error(
                        t('Kamera tidak dapat diakses. Periksa izin kamera pada browser Anda atau gunakan Pilih File.'),
                        t('Kamera gagal'),
                    );
                });
            shot.onclick = function () {
                var c = document.createElement('canvas');

                c.width = v.videoWidth;
                c.height = v.videoHeight;
                c.getContext('2d').drawImage(v, 0, 0);
                c.toBlob(function (b) {
                    if (!b) {
                        return;
                    }

                    var d = new Date(),
                        p = function (n) {
                            return ('0' + n).slice(-2);
                        };

                    add([
                        new File(
                            [b],
                            'foto-' +
                                d.getFullYear() +
                                p(d.getMonth() + 1) +
                                p(d.getDate()) +
                                '-' +
                                p(d.getHours()) +
                                p(d.getMinutes()) +
                                p(d.getSeconds()) +
                                '.jpg',
                            { type: 'image/jpeg' },
                        ),
                    ]);
                    close();
                }, 'image/jpeg', 0.9);
            };
        };

        // ---- kirim ----
        var kirim = function (data) {
            var fd = new FormData();

            fd.append('saran', data.saran);
            data.files.forEach(function (f) {
                fd.append('lampiran[]', f);
            });

            return window.axios.post('/api/saran', fd);
        };

        $('send').onclick = function () {
            var teks = $('sr').value.trim();

            if (!teks) {
                $('se').textContent = t('Saran wajib diisi.');
                $('sr').classList.add('bad');
                $('sr').focus();
                return;
            }

            Alert.save({
                title: t('Kirim saran?'),
                message: t('Saran beserta lampiran Anda akan dikirim.'),
                yes: t('Ya, kirim'),
                no: t('Batal'),
            }).then(function (ok) {
                if (!ok) {
                    return;
                }

                var b = $('send');

                b.disabled = true;
                b.textContent = t('Mengirim…');

                var data = {
                    saran: teks,
                    files: files.map(function (x) {
                        return x.file;
                    }),
                };

                document.dispatchEvent(new CustomEvent('saran-kirim', { detail: data }));

                Promise.resolve(kirim(data))
                    .then(
                        function () {
                            files.forEach(function (x) {
                                if (x.url) {
                                    URL.revokeObjectURL(x.url);
                                }
                            });
                            files = [];
                            draw();
                            $('sr').value = '';
                            $('cn').textContent = '0/2000';
                            loadRiwayat().catch(function () {});
                            tab('riwayat');
                            Alert.success(t('Saran Anda berhasil dikirim. Terima kasih!'));
                        },
                        function () {
                            Alert.error(t('Saran gagal dikirim. Silakan coba lagi.'));
                        },
                    )
                    .then(function () {
                        b.disabled = false;
                        b.textContent = t('Kirim Saran');
                    });
            });
        };

        draw();
        loadRiwayat(initial.suggestions).catch(function () {});
    })();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSaran);
} else {
    initSaran();
}

document.addEventListener('livewire:navigated', initSaran);
