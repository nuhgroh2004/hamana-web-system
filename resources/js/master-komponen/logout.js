/* Logout: konfirmasi lewat Alert.logout, lalu tampilkan hasilnya sebagai
   alert sukses/gagal sebelum berpindah ke halaman login. Listener dipasang
   di document karena sidebar ikut diganti saat wire:navigate. */
document.addEventListener('submit', function (event) {
    const form = event.target.closest('form[data-logout]');

    if (!form || !window.Alert) {
        return;
    }

    event.preventDefault();

    window.Alert.logout().then(function (confirmed) {
        if (!confirmed) {
            return;
        }

        fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            body: new FormData(form),
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Logout gagal');
                }

                return window.Alert.success(t('Anda telah keluar dari akun.'), t('Berhasil keluar'));
            })
            .then(function () {
                window.location.replace(form.dataset.redirect);
            })
            .catch(function () {
                window.Alert.error(t('Logout gagal. Periksa koneksi Anda lalu coba lagi.'), t('Gagal keluar'));
            });
    });
});
