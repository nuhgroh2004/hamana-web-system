const permohonanResignRoots = new WeakSet();

function initPermohonanResign() {
    const root = document.getElementById('permohonan-resign');

    if (!root || permohonanResignRoots.has(root)) {
        return;
    }

    permohonanResignRoots.add(root);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPermohonanResign);
} else {
    initPermohonanResign();
}
