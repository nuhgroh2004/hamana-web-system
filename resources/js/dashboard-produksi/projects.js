import { PROJ, toProject } from './data';

const FIELDS = ['unit_number', 'model', 'type', 'customer', 'pickup_date'];

// CRUD proyek di sidebar. onChange dipanggil setelah data berubah; kalau
// proyek baru dibuat, proyek itu ikut dikirim agar langsung dipilih.
export function initProjects(onChange) {
    const add = document.getElementById('add-project');
    const list = document.getElementById('list');
    const dlg = document.getElementById('project-dlg');
    const menu = document.getElementById('pmenu');

    if (!add || !list || !dlg || !menu) return;

    const form = dlg.querySelector('form');
    let editing = null;
    let menuFor = null;

    function open(project) {
        editing = project;
        form.reset();
        FIELDS.forEach(k => {
            form.elements[k].value = project ? project[k] || '' : '';
        });
        dlg.querySelector('[data-title]').textContent = project ? 'Edit proyek' : 'Tambah proyek';
        dlg.showModal();
        form.elements.unit_number.focus();
    }

    function fail(e) {
        const errors = e && e.response && e.response.data && e.response.data.errors;
        const message = errors
            ? errors[Object.keys(errors)[0]][0]
            : (e && e.response && e.response.data && e.response.data.message) || 'Data gagal diproses.';

        window.Alert.error(message);
    }

    function save(e) {
        e.preventDefault();

        const data = Object.fromEntries(FIELDS.map(k => [k, form.elements[k].value.trim()]));
        const target = editing;
        const ask = target
            ? window.Alert.update({
                  title: 'Ubah proyek?',
                  message: 'Perubahan pada proyek ini akan menggantikan data sebelumnya.',
                  yes: 'Ya, ubah',
              })
            : window.Alert.save({
                  title: 'Simpan proyek?',
                  message: 'Proyek baru akan disimpan.',
                  yes: 'Ya, simpan',
              });

        dlg.close();

        ask.then(ok => {
            if (!ok) return;

            const request = target
                ? window.axios.put('/dashboard-produksi/proyek/' + target.id, data)
                : window.axios.post('/dashboard-produksi/proyek', data);

            request
                .then(res => {
                    const project = toProject(res.data.data);

                    if (target) {
                        Object.assign(target, project);
                    } else {
                        PROJ.unshift(project);
                    }

                    window.Alert.success('Proyek berhasil ' + (target ? 'diperbarui' : 'disimpan') + '.');
                    onChange(target ? null : project);
                })
                .catch(fail);
        });
    }

    function remove(project) {
        window.Alert.confirm({
            title: 'Hapus proyek?',
            message: `Proyek "${project.name}" akan dihapus. Tindakan ini tidak dapat dibatalkan.`,
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(ok => {
            if (!ok) return;

            window.axios
                .delete('/dashboard-produksi/proyek/' + project.id)
                .then(() => {
                    const i = PROJ.indexOf(project);

                    if (i >= 0) PROJ.splice(i, 1);

                    window.Alert.success('Proyek berhasil dihapus.');
                    onChange();
                })
                .catch(fail);
        });
    }

    function closeMenu() {
        menu.hidden = true;
        menuFor = null;
    }

    list.addEventListener('contextmenu', e => {
        const item = e.target.closest('.pr');
        if (!item) return;

        const project = PROJ.find(p => p.id === item.dataset.id);
        if (!project) return;

        e.preventDefault();
        menuFor = project;
        menu.hidden = false;

        const box = menu.getBoundingClientRect();
        menu.style.left = Math.max(8, Math.min(innerWidth - box.width - 8, e.clientX)) + 'px';
        menu.style.top = Math.max(8, Math.min(innerHeight - box.height - 8, e.clientY)) + 'px';
    });

    menu.addEventListener('click', e => {
        const button = e.target.closest('[data-act]');
        if (!button || !menuFor) return;

        const project = menuFor;
        closeMenu();
        button.dataset.act === 'edit' ? open(project) : remove(project);
    });

    document.addEventListener('click', e => {
        if (!menu.hidden && !menu.contains(e.target)) closeMenu();
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeMenu();
    });

    addEventListener('scroll', closeMenu, true);
    addEventListener('resize', closeMenu);

    add.onclick = () => open(null);
    form.addEventListener('submit', save);

    dlg.querySelectorAll('[data-close]').forEach(button => {
        button.onclick = () => dlg.close();
    });

    dlg.addEventListener('click', e => {
        if (e.target === dlg) dlg.close();
    });
}
