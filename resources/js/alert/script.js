/* Pemakaian:
   Alert.confirm({ title, message, yes, no, danger }).then(function (ok) { ... });
   Alert.save() / Alert.update() / Alert.logout()
   Alert.success('Pesan', 'Judul opsional')
   Alert.error('Pesan', 'Judul opsional') */
const ALERT_COLORS = ['#2da44e', '#0969da', '#8250df', '#d4a72c', '#bf3989', '#fb8500'];
let alertSequence = 0;

function alertTemplate(type) {
    return document.querySelector('template[data-alert="' + type + '"]');
}

function setAlertText(root, selector, value) {
    if (value == null) {
        return;
    }

    const el = root.querySelector(selector);

    if (el) {
        el.textContent = value;
    }
}

// Ubah dialog konfirmasi yang sedang terbuka menjadi alert sukses/gagal,
// supaya pengguna tidak melihat layar kosong selama menunggu permintaan.
function alertMorph(dialog, type, title, message) {
    const template = alertTemplate(type);

    if (template) {
        const source = template.content.firstElementChild;
        const icon = source.querySelector('.alert-icw');
        const actions = source.querySelector('.alert-f');
        const bar = source.querySelector('.alert-bar');
        const currentIcon = dialog.querySelector('.alert-icw');
        const currentActions = dialog.querySelector('.alert-f');

        if (icon && currentIcon) {
            currentIcon.replaceWith(icon.cloneNode(true));
        }

        if (actions && currentActions) {
            currentActions.replaceWith(actions.cloneNode(true));
        }

        if (bar && !dialog.querySelector('.alert-bar')) {
            dialog.appendChild(bar.cloneNode(true));
        }

        // Kembalikan teks bawaan tipe alert, lalu timpa dengan teks pemanggil.
        setAlertText(dialog, '.alert-t', source.querySelector('.alert-t').textContent);
        setAlertText(dialog, '.alert-m', source.querySelector('.alert-m').textContent);
    }

    dialog.classList.toggle('shake', type === 'error');
    setAlertText(dialog, '.alert-t', title);
    setAlertText(dialog, '.alert-m', message);
}

function alertConfetti(box) {
    for (let i = 0; i < 26; i++) {
        const angle = Math.random() * Math.PI * 2;
        const distance = 60 + Math.random() * 100;
        const size = 6 + Math.random() * 5;
        const piece = document.createElement('i');

        piece.className = 'alert-cf';
        piece.style.cssText =
            '--dx:' + Math.cos(angle) * distance + 'px;' +
            '--dy:' + (Math.sin(angle) * distance - 20) + 'px;' +
            '--r:' + (360 + Math.random() * 540) + 'deg;' +
            '--s:' + size + 'px;' +
            '--c:' + ALERT_COLORS[i % ALERT_COLORS.length] + ';' +
            '--d:' + (0.3 + Math.random() * 0.12) + 's;' +
            '--rd:' + (Math.random() < 0.4 ? '50%' : '2px');
        box.appendChild(piece);
    }
}

// Dialog konfirmasi yang sudah dijawab "ya" dan menunggu hasil permintaan.
// Alert sukses/gagal berikutnya mengambil alih dialog ini, bukan membuka baru.
let alertPending = null;

function alertShow(type, options) {
    const template = alertTemplate(type);

    if (!template) {
        return Promise.resolve(false);
    }

    const o = options || {};
    const reuse = alertPending && (type === 'success' || type === 'error') ? alertPending : null;

    if (reuse) {
        alertPending = null;
    }

    return new Promise(function (resolve) {
        const overlay = reuse ? reuse.overlay : document.createElement('div');
        const dialog = reuse ? reuse.dialog : template.content.firstElementChild.cloneNode(true);
        const previous = reuse ? reuse.previous : document.activeElement;
        const kind = template.dataset.kind || type;
        const ms = Number(o.ms != null ? o.ms : template.dataset.ms || 0);
        const id = 'alert-' + ++alertSequence;
        const title = dialog.querySelector('.alert-t');
        const message = dialog.querySelector('.alert-m');
        let timer = null;
        let left = ms;
        let startedAt = 0;
        let done = false;
        let waiting = false;

        if (reuse) {
            reuse.detach();
            dialog.classList.remove('busy');
            dialog.querySelectorAll('[data-r]').forEach(function (btn) {
                btn.disabled = false;
            });
            alertMorph(dialog, type, o.title, o.message);
            document.body.style.overflow = 'hidden';
        } else {
            overlay.className = 'alert-ov';
            overlay.appendChild(dialog);
            document.body.appendChild(overlay);
            document.body.style.overflow = 'hidden';

            setAlertText(dialog, '.alert-t', o.title);
            setAlertText(dialog, '.alert-m', o.message);

            if (type === 'confirm' || type === 'save' || type === 'update' || type === 'logout') {
                setAlertText(dialog, '[data-r="0"]', o.no);
                setAlertText(dialog, '[data-r="1"]', o.yes);
            }

            if (type === 'confirm') {
                const icon = dialog.querySelector('.alert-icw');
                const no = dialog.querySelector('[data-r="0"]');
                const yes = dialog.querySelector('[data-r="1"]');
                const danger = !!o.danger;

                icon.classList.toggle('danger', danger);
                icon.classList.toggle('er', danger);
                icon.classList.toggle('q', !danger);
                yes.classList.toggle('go', !danger);
                yes.classList.toggle('dgb', danger);

                if (danger) {
                    no.setAttribute('data-f', '');
                    yes.removeAttribute('data-f');
                } else {
                    yes.setAttribute('data-f', '');
                    no.removeAttribute('data-f');
                }
            }
        }

        title.id = id + '-t';
        message.id = id + '-m';
        dialog.setAttribute('aria-labelledby', title.id);
        dialog.setAttribute('aria-describedby', message.id);
        // Penanda agar jaring pengaman lama tidak menutup dialog yang sudah dipakai alert baru.
        dialog.dataset.alertId = id;

        if (ms) {
            dialog.style.setProperty('--ms', ms + 'ms');
        }

        const first = dialog.querySelector('[data-f]') || dialog.querySelector('[data-r]');

        if (kind === 'ok') {
            alertConfetti(dialog.querySelector('.alert-icw'));
        }

        first.focus();

        function detach() {
            clearTimeout(timer);
            document.removeEventListener('keydown', onKey, true);
            overlay.removeEventListener('click', onClick);
        }

        function end(value) {
            if (done || waiting) {
                return;
            }

            done = true;
            detach();
            overlay.classList.add('out');

            setTimeout(function () {
                overlay.remove();

                // Jangan buka kunci halaman bila masih ada dialog lain terbuka.
                if (!document.querySelector('.alert-ov')) {
                    document.body.style.overflow = '';
                }

                if (previous && previous.focus) {
                    previous.focus();
                }

                resolve(value);
            }, 180);
        }

        // Jangan tutup dialog saat pengguna menekan "ya": tampilkan spinner dan
        // tunggu hasil, lalu berubah menjadi alert sukses/gagal.
        function waitForResult() {
            if (done || waiting) {
                return;
            }

            waiting = true;
            detach();
            dialog.classList.add('busy');
            dialog.querySelectorAll('[data-r]').forEach(function (btn) {
                btn.disabled = true;
            });
            document.body.style.overflow = 'hidden';

            alertPending = {
                overlay: overlay,
                dialog: dialog,
                previous: previous,
                detach: detach,
            };

            resolve(true);

            // Jaring pengaman: pemanggil yang tidak menampilkan alert hasil
            // tidak boleh mengunci halaman selamanya. waitMs: 0 = tanpa batas.
            const waitMs = o.waitMs != null ? Number(o.waitMs) : 20000;

            if (waitMs > 0) {
                setTimeout(function () {
                    if (dialog.dataset.alertId !== id || done) {
                        return;
                    }

                    if (alertPending && alertPending.dialog === dialog) {
                        alertPending = null;
                    }

                    waiting = false;
                    end(false);
                }, waitMs);
            }
        }

        function run() {
            startedAt = Date.now();
            timer = setTimeout(function () {
                end(true);
            }, left);
        }

        function onKey(event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                end(false);
            } else if (event.key === 'Tab') {
                event.preventDefault();

                const buttons = Array.from(overlay.querySelectorAll('[data-r]'));
                const index = buttons.indexOf(document.activeElement);

                buttons[(index + (event.shiftKey ? buttons.length - 1 : 1)) % buttons.length].focus();
            }
        }

        function onClick(event) {
            if (event.target === overlay) {
                end(false);
                return;
            }

            const button = event.target.closest('[data-r]');

            if (!button) {
                return;
            }

            const affirmative = button.dataset.r === '1';

            if (affirmative && (type === 'confirm' || type === 'save' || type === 'update' || type === 'logout')) {
                waitForResult();
                return;
            }

            end(affirmative);
        }

        document.addEventListener('keydown', onKey, true);
        overlay.addEventListener('click', onClick);

        if (ms) {
            run();

            dialog.addEventListener('mouseenter', function () {
                clearTimeout(timer);
                left -= Date.now() - startedAt;
                dialog.classList.add('hold');
            });

            dialog.addEventListener('mouseleave', function () {
                dialog.classList.remove('hold');
                run();
            });
        }
    });
}

window.Alert = {
    confirm: function (o) {
        return alertShow('confirm', o);
    },
    success: function (message, title) {
        return alertShow('success', { message: message, title: title });
    },
    error: function (message, title) {
        return alertShow('error', { message: message, title: title });
    },
    save: function (o) {
        return alertShow('save', o);
    },
    update: function (o) {
        return alertShow('update', o);
    },
    logout: function (o) {
        return alertShow('logout', o);
    },
};
