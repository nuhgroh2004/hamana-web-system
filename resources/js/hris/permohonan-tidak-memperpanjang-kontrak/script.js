const permohonanTidakMemperpanjangKontrakRoots = new WeakSet();

function initPermohonanTidakMemperpanjangKontrak() {
    const root = document.getElementById('permohonan-tidak-memperpanjang-kontrak');

    if (!root || permohonanTidakMemperpanjangKontrakRoots.has(root)) {
        return;
    }

    permohonanTidakMemperpanjangKontrakRoots.add(root);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPermohonanTidakMemperpanjangKontrak);
} else {
    initPermohonanTidakMemperpanjangKontrak();
}
