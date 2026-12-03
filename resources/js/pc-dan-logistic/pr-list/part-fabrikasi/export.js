// Unduh isi sheet yang sedang tampil sebagai XLSX tiga sheet.
export function createExport(options) {
    var button = options.root.querySelector('#pr-export');
    var url = options.root.dataset.export;

    if (!button || !url) {
        return;
    }

    button.addEventListener('click', function () {
        button.disabled = true;

        window.axios
            .post(url, options.payload(), { responseType: 'blob' })
            .then(function (response) {
                var blob = new Blob([response.data], {
                    type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                });
                var header = response.headers['content-disposition'] || '';
                var match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(header);
                var href = URL.createObjectURL(blob);
                var link = document.createElement('a');

                link.href = href;
                link.download = match ? decodeURIComponent(match[1]) : 'PR-BOM-Part-Fabrikasi.xlsx';
                document.body.appendChild(link);
                link.click();
                link.remove();

                setTimeout(function () {
                    URL.revokeObjectURL(href);
                }, 0);
            })
            .catch(function () {
                window.Alert.error('File Excel gagal dibuat.');
            })
            .finally(function () {
                button.disabled = false;
            });
    });
}
