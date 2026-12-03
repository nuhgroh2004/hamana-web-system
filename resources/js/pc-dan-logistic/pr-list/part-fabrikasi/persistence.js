export function createPersistence(options) {
    var root = options.root;
    var api = options.api;
    var canEdit = options.canEdit;
    var status = options.status;
    var state = options.state;
    var payload = options.payload;
    var editing = options.editing;

    function setStatus(text, value) {
        if (!status) {
            return;
        }

        status.textContent = text;
        status.classList.toggle('dirty', value === 'dirty');
        status.classList.toggle('saving', value === 'saving');
    }

    function save() {
        if (!api || state.pending || !canEdit) {
            return state.pending;
        }

        var rev = state.revision;

        setStatus('Menyimpan...', 'saving');

        state.pending = window.axios
            .put(api, payload())
            .then(function () {
                if (state.revision === rev) {
                    state.dirty = false;
                    setStatus('Tersimpan', '');
                } else {
                    schedule();
                }
            })
            .catch(function (error) {
                state.dirty = true;
                setStatus('Belum disimpan', 'dirty');

                var body = error && error.response && error.response.data;
                var message = body && body.message ? body.message : 'Sheet PR gagal disimpan.';

                window.Alert.error(message);
            })
            .finally(function () {
                state.pending = null;
            });

        return state.pending;
    }

    function schedule() {
        clearTimeout(state.timer);

        state.timer = setTimeout(function () {
            state.timer = null;

            if (!state.dirty) {
                return;
            }

            if (editing()) {
                schedule();
                return;
            }

            save();
        }, 1500);
    }

    function markDirty() {
        if (!state.ready || !canEdit) {
            return;
        }

        state.dirty = true;
        state.revision++;
        setStatus('Belum disimpan', 'dirty');
        schedule();
    }

    function flush() {
        if (!canEdit) {
            return;
        }

        try {
            var meta = document.querySelector('meta[name="csrf-token"]');

            // short: keepalive dibatasi ~64 KB, cukup untuk sheet PR saat ini.
            fetch(api, {
                method: 'PUT',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': meta ? meta.getAttribute('content') || '' : '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload()),
            }).catch(function () {});
        } catch (e) {
            // Halaman sudah ditutup; tidak ada tempat menampilkan error.
        }
    }

    window.addEventListener('pagehide', function () {
        if (root.isConnected && state.ready && state.dirty) {
            flush();
        }
    });

    return {
        markDirty: markDirty,
        save: save,
        setStatus: setStatus,
    };
}
