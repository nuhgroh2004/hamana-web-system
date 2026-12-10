import { BLANK, PROJ, STEPS, currentProject, toProject } from './data';
import { I, initSidebar, renderActivity, renderHead, sec, stt, syncTabs, updateBadges } from './ui';
import { initProjects } from './projects';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'produksi') init(root);

function init(root) {
    const view = document.getElementById('view');
    const dlg = document.getElementById('prog-dlg');
    const form = dlg.querySelector('form');

    let cur = currentProject();
    let drawList;
    let step = 0;

    function openProgress(i) {
        step = i;
        form.reset();
        form.elements.percent.value = cur.prog[i];
        dlg.querySelector('[data-title]').textContent = 'Progres ' + STEPS[i][0];
        dlg.showModal();
        form.elements.percent.select();
    }

    function saveProgress(e) {
        e.preventDefault();

        const project = cur;
        const name = STEPS[step][0];
        const percent = Math.max(0, Math.min(100, Math.round(Number(form.elements.percent.value) || 0)));

        dlg.close();

        window.Alert.save({
            title: 'Simpan progres?',
            message: `Progres ${name} akan disimpan menjadi ${percent}%.`,
            yes: 'Ya, simpan',
        }).then(ok => {
            if (!ok) return;

            window.axios
                .put('/dashboard-produksi/proyek/' + project.id + '/progres', { step, percent })
                .then(res => {
                    Object.assign(project, toProject(res.data.data));
                    render();
                    window.Alert.success(`Progres ${name} disimpan.`);
                })
                .catch(err => {
                    const errors = err.response && err.response.data && err.response.data.errors;
                    window.Alert.error(errors ? errors[Object.keys(errors)[0]][0] : 'Progres gagal disimpan.');
                });
        });
    }

    function produksi() {
        const done = cur.prog.filter(v => v === 100).length;
        return sec('Progres per proses', `${done} dari ${STEPS.length} proses selesai`, `<div class="cells">` + STEPS.map((s, i) => {
            const v = cur.prog[i], [k, c, l] = stt(v);
            return `<div data-step="${i}"><div class="cr"><span class="ic ${k}">${I(s[1])}</span><b>${s[0]}</b></div><div class="big">${v}%</div><div><div class="bar" style="margin-bottom:8px"><i class="${v === 100 ? 'f' : ''}" style="width:${v}%"></i></div><div style="display:flex;justify-content:flex-end"><span class="pl ${c}">${l}</span></div></div></div>`;
        }).join('') + `</div>`, 'g');
    }

    function render() {
        drawList();

        if (!cur.id) {
            document.getElementById('tag').hidden = true;
            document.getElementById('sum').hidden = true;
            document.getElementById('tl').innerHTML = '';
            view.innerHTML = '<div class="empty">Belum ada proyek. Tambahkan proyek dari sidebar.</div>';
            return;
        }

        document.getElementById('tag').hidden = false;
        document.getElementById('sum').hidden = false;
        renderHead(cur);
        renderActivity(cur);
        updateBadges(cur);
        view.innerHTML = produksi();
    }

    drawList = initSidebar(() => cur, p => {
        cur = p;
        history.replaceState(null, '', '#' + p.id);
        render();
    });

    initProjects(created => {
        if (created) cur = created;
        if (!PROJ.includes(cur)) cur = PROJ[0] || BLANK;
        render();
    });

    view.addEventListener('click', e => {
        const cell = e.target.closest('[data-step]');
        if (cell) openProgress(Number(cell.dataset.step));
    });

    form.addEventListener('submit', saveProgress);
    dlg.querySelectorAll('[data-close]').forEach(button => {
        button.onclick = () => dlg.close();
    });
    dlg.addEventListener('click', e => {
        if (e.target === dlg) dlg.close();
    });

    syncTabs();
    render();
}
