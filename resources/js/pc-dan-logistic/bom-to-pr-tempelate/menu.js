// Baris menu BOM: klik atau Enter membuka halaman BOM yang dipilih.
document.querySelectorAll('.bom-customer-menu tr[data-href]').forEach(function (row) {
    function open() {
        window.location.href = row.dataset.href;
    }

    row.addEventListener('click', open);
    row.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            open();
        }
    });
});
