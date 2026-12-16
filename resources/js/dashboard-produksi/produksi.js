import { BLANK, DEL, PROJ, STEPS, daysUntil, dt, rel, toProject } from './data';
import { I, kpi, stt, syncTabs, updateBadges } from './ui';
import { initProjects } from './projects';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'produksi') init(root);

function init(root) {
    const view = document.getElementById('view');
    const dlg = document.getElementById('prog-dlg');
    const form = dlg.querySelector('form');
    const steps = document.getElementById('steps');
    const sq = document.getElementById('sq');

    let step = 0;
    let editing = null;
    let filter = '';

    document.getElementById('sum').classList.add('cmp');

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

    // Tiap proses punya daftar proyek sendiri; proyek yang sudah diambil tidak ditampilkan.
    const active = () => PROJ.filter(p => p.step === step && !DEL.some(d => d.project_id === p.id && d.status === 'done'));

    function openProgress(project) {
        editing = project;
        form.reset();
        form.elements.percent.value = project.prog[step];
        dlg.querySelector('[data-title]').textContent = 'Progres ' + STEPS[step][0];
        dlg.showModal();
        form.elements.percent.select();
    }

    function saveProgress(e) {
        e.preventDefault();

        const project = editing;
        if (!project) return;

        const name = STEPS[step][0];
        const percent = Math.max(0, Math.min(100, Math.round(Number(form.elements.percent.value) || 0)));

        dlg.close();

        window.Alert.save({
            title: 'Simpan progres?',
            message: `Progres ${name} ${project.name} akan disimpan menjadi ${percent}%.`,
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

    // Sidebar hanya daftar proses; progres diisi dari daftar proyek di tengah.
    function renderSteps() {
        steps.innerHTML = STEPS.map((s, i) => `<button type="button" class="pr ${i === step ? 'on' : ''}" data-step="${i}"><span class="pi">${I(s[1])}</span><span class="t">${s[0]}</span></button>`).join('');
    }

    function renderActivity() {
        const tl = document.getElementById('tl');
        const ev = active()
            .filter(p => p.prog[step] > 0)
            .map(p => ({
                at: p.progAt[step],
                day: p.progAt[step] ? daysUntil(p.progAt[step]) : 0,
                text: `${p.name}: ${p.prog[step] === 100 ? 'selesai' : 'berjalan ' + p.prog[step] + '%'}`,
            }))
            .sort((a, b) => String(b.at || '').localeCompare(String(a.at || '')));

        tl.innerHTML = ev.length
            ? ev.slice(0, 6).map(e => `<li><small>${rel(e.day)}</small>${esc(e.text)}</li>`).join('')
            : '<li class="mu">Belum ada aktivitas.</li>';
    }

    function list() {
        const items = active().filter(p => (p.name + p.cust).toLowerCase().includes(filter));
        const done = active().filter(p => p.prog[step] === 100).length;
        const run = active().filter(p => p.prog[step] > 0 && p.prog[step] < 100).length;

        document.getElementById('tag').hidden = false;
        document.getElementById('tag').textContent = STEPS[step][0];
        document.getElementById('sum').hidden = false;
        document.getElementById('sum').innerHTML = kpi([
            ['Selesai ' + STEPS[step][0], done],
            ['Berjalan', run],
            ['Belum mulai', active().length - done - run],
        ], 'k3');

        const card = p => {
            const v = p.prog[step], [, c, l] = stt(v);
            const defect = p.defect_status || 'Tidak ada';
            const dc = defect === 'Tidak ada' ? 'mut' : defect === 'Sudah diperbaiki' ? 'ok' : 'warn';

            return `<article class="pc" data-project-id="${p.id}" title="Klik untuk ubah progres">
                <div class="pch"><b>${esc(p.production_number)}</b><span class="pl ${c}">${l}</span><span class="pl ${dc}">${esc(defect)}</span></div>
                <div class="pcg"><div><small>Model</small>${esc(p.model)}</div><div><small>Type</small>${esc(p.type)}</div><div><small>Customer</small>${esc(p.customer)}</div><div><small>Start</small>${dt(p.started_at)}</div><div><small>Selesai</small>${dt(p.finished_at)}</div></div>
                <div class="pcb"><div class="bar"><i class="${v === 100 ? 'f' : ''}" style="width:${v}%"></i></div><b>${v}%</b></div>
                ${p.notes ? `<div class="pcn"><small>Catatan</small>${esc(p.notes)}</div>` : ''}
            </article>`;
        };

        view.innerHTML = `<div class="sec g"><div class="sh"><span>Daftar unit pada proses ${STEPS[step][0]}</span><button type="button" class="addp" data-add-project data-step="${step}">${I('plus')}Tambah proyek</button></div><div class="box pcs">${items.length ? items.map(card).join('') : `<div class="empty">${filter ? 'Proyek tidak ditemukan.' : 'Belum ada proyek di proses ini.'}</div>`}</div></div>`;
    }

    function render() {
        renderSteps();
        list();
        renderActivity();
        updateBadges(BLANK);
    }

    steps.onclick = e => {
        const button = e.target.closest('[data-step]');
        if (!button) return;

        step = Number(button.dataset.step);
        render();
    };

    sq.oninput = e => {
        filter = e.target.value.toLowerCase();
        list();
    };

    initProjects(() => {
        filter = '';
        sq.value = '';
        render();
    });

    view.addEventListener('click', e => {
        const row = e.target.closest('[data-project-id]');
        if (row) openProgress(PROJ.find(p => p.id === row.dataset.projectId));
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
