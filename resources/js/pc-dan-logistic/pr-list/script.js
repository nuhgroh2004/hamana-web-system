document.addEventListener('click', function (event) {
    var row = event.target.closest('#pr-list tr[data-href]');

    if (row) {
        window.location.href = row.dataset.href;
    }
});

document.addEventListener('keydown', function (event) {
    var row = event.target.closest('#pr-list tr[data-href]');

    if (row && event.key === 'Enter') {
        window.location.href = row.dataset.href;
    }
});
