const initializedRoots = new WeakSet();

// Komponen Livewire pemilik tombol simpan.
function findLivewireComponent(element) {
    const root = element.closest('[wire\\:id]');
    const id = root ? root.getAttribute('wire:id') : null;

    return id && window.Livewire ? window.Livewire.find(id) : null;
}

function initHakAkses() {
    const root = document.querySelector('[data-panel="hak-akses"]');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ha-save]');

        if (!button || button.disabled) {
            return;
        }

        window.Alert.confirm({
            title: 'Simpan perubahan hak akses?',
            message: 'Hak akses halaman untuk pengguna ini akan diperbarui.',
            yes: 'Simpan',
            no: 'Batal',
        }).then((confirmed) => {
            if (!confirmed) {
                return;
            }

            const component = findLivewireComponent(button);

            if (!component) {
                window.Alert.error('Halaman perlu dimuat ulang sebelum menyimpan.', 'Gagal menyimpan');

                return;
            }

            button.disabled = true;

            component
                .call('saveAccess')
                .then(() => window.Alert.success('Hak akses pengguna berhasil disimpan.', 'Tersimpan'))
                .catch(() => window.Alert.error('Hak akses gagal disimpan. Periksa koneksi lalu coba lagi.', 'Gagal menyimpan'))
                .finally(() => {
                    button.disabled = false;
                });
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHakAkses);
} else {
    initHakAkses();
}

document.addEventListener('livewire:navigated', initHakAkses);

// Halaman Pengaturan bisa dipulihkan dari cache navigasi Livewire bersama draf
// yang belum disimpan. Buang drafnya agar tampilan kembali ke data tersimpan.
document.addEventListener('livewire:navigated', () => {
    const root = document.querySelector('[data-panel="hak-akses"]');
    const component = root ? findLivewireComponent(root) : null;

    if (component && component.get('accessDraft') !== null) {
        component.set('accessDraft', null).catch(() => {});
    }
});
