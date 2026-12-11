import { ALLINC, INC, PROJ, SEV, STEPS, currentProject, day, fmt, toIncident } from './data';
import { I, kpi, sec, syncTabs, updateBadges } from './ui';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'safety') init(root);

function init(root) {
    const $ = id => document.getElementById(id);
    const view = $('view'), tag = $('tag'), sum = $('sum');
    const dlg = $('inc-dlg'), form = dlg.querySelector('form');
    const vdlg = $('inc-view'), vbody = vdlg.querySelector('[data-body]');
    const cur = currentProject();

    let mo = 0;
    let editing = null;
    let viewing = null;

    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const asDate = s => new Date(s + 'T00:00:00');
    const find = id => INC.find(i => i.id === id);
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const noProject = 'Tidak berdampak pada proyek';

    function dropdown(name, options) {
        const box = form.querySelector(`.dd[data-dd="${name}"]`);
        const menu = box.querySelector('.ddm');
        const input = box.querySelector('input');
        const label = box.querySelector('[data-dd-label]');
        const button = box.querySelector('.ddb');

        menu.innerHTML = options.map(([value, text]) => `<button type="button" data-value="${esc(value)}">${esc(text)}</button>`).join('');

        // Menu panjang dibuka ke arah yang muat dan dibatasi agar dialog tidak ikut scroll.
        const place = () => {
            menu.classList.remove('up');
            menu.style.maxHeight = '';
            const dr = dlg.getBoundingClientRect(), br = box.getBoundingClientRect();
            const need = Math.min(menu.scrollHeight, 240);
            const below = dr.bottom - br.bottom - 12, above = br.top - dr.top - 12;
            if (below < need && above > below) menu.classList.add('up');
            const space = menu.classList.contains('up') ? above : below;
            menu.style.maxHeight = Math.max(120, Math.min(240, space)) + 'px';
        };

        const close = () => {
            menu.hidden = true;
            button.setAttribute('aria-expanded', 'false');
        };

        const set = value => {
            const option = options.find(o => String(o[0]) === String(value)) || options[0];
            input.value = option[0];
            label.textContent = option[1];
            menu.querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.value === String(option[0])));
        };

        button.onclick = () => {
            const open = menu.hidden;
            document.querySelectorAll('.dd .ddm').forEach(m => m.hidden = true);
            menu.hidden = !open;
            button.setAttribute('aria-expanded', String(open));
            if (open) place();
        };

        menu.onclick = e => {
            const option = e.target.closest('button');
            if (!option) return;
            set(option.dataset.value);
            close();
            button.focus();
        };

        return { set, close };
    }

    const severity = dropdown('severity', Object.keys(SEV).map(s => [s, s]));
    const step = dropdown('step', STEPS.map((s, i) => [i, s[0]]));
    const project = dropdown('project', [['', 'Tidak berdampak'], ...PROJ.map(p => [p.id, p.name])]);

    document.addEventListener('click', e => {
        if (!e.target.closest('.dd')) document.querySelectorAll('.dd .ddm').forEach(m => m.hidden = true);
    });

    function open(incident, date) {
        editing = incident;
        form.reset();
        form.elements.date.value = incident ? incident.date : date || iso(new Date());
        form.elements.title.value = incident ? incident.t : '';
        form.elements.note.value = incident ? incident.n : '';
        project.set(incident ? incident.project_id || '' : '');
        severity.set(incident ? incident.s : 'Sedang');
        step.set(incident ? incident.p : 0);
        dlg.querySelector('[data-title]').textContent = incident ? 'Edit insiden' : 'Tambah insiden';
        dlg.showModal();
        form.elements.title.focus();
    }

    function showDetail(incident) {
        viewing = incident;
        vdlg.querySelector('[data-title]').textContent = incident.t;
        vbody.innerHTML = `<div><small>Tanggal</small><b>${esc(day(asDate(incident.date)) + ', ' + fmt(asDate(incident.date)))}</b></div>
            <div><small>Skala</small><span class="pl ${SEV[incident.s]}">${esc(incident.s)}</span></div>
            <div><small>Di proses apa</small><b>${esc(STEPS[incident.p][0])}</b></div>
            <div><small>Berdampak pada proyek</small><b>${esc(incident.pj ? incident.pj.name : noProject)}</b></div>
            <div><small>Keterangan</small><div>${esc(incident.n || '-')}</div></div>`;
        vdlg.showModal();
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

        const projectId = form.elements.project_id.value;
        const data = {
            project_id: projectId ? Number(projectId) : null,
            date: form.elements.date.value,
            title: form.elements.title.value.trim(),
            severity: form.elements.severity.value,
            step: Number(form.elements.step.value),
            note: form.elements.note.value.trim(),
        };
        const target = editing;
        const ask = target
            ? window.Alert.update({
                  title: 'Ubah insiden?',
                  message: 'Perubahan pada insiden ini akan menggantikan data sebelumnya.',
                  yes: 'Ya, ubah',
              })
            : window.Alert.save({
                  title: 'Simpan insiden?',
                  message: 'Insiden baru akan disimpan.',
                  yes: 'Ya, simpan',
              });

        dlg.close();

        ask.then(ok => {
            if (!ok) return;

            const request = target
                ? window.axios.put('/dashboard-produksi/insiden/' + target.id, data)
                : window.axios.post('/dashboard-produksi/insiden', data);

            request
                .then(res => {
                    const incident = toIncident(res.data.data);
                    const i = INC.findIndex(x => x.id === incident.id);

                    if (i >= 0) INC[i] = incident;
                    else INC.unshift(incident);

                    window.Alert.success('Insiden berhasil ' + (target ? 'diperbarui' : 'disimpan') + '.');
                    renderHead();
                    view.innerHTML = safety();
                    updateBadges(cur);
                })
                .catch(fail);
        });
    }

    function remove(incident) {
        // Dialog detail berada di top layer, jadi harus ditutup dulu agar alert konfirmasi tidak tertimpa.
        if (vdlg.open) vdlg.close();

        window.Alert.confirm({
            title: 'Hapus insiden?',
            message: `Insiden "${incident.t}" akan dihapus. Tindakan ini tidak dapat dibatalkan.`,
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(ok => {
            if (!ok) return;

            window.axios
                .delete('/dashboard-produksi/insiden/' + incident.id)
                .then(() => {
                    const i = INC.indexOf(incident);
                    if (i >= 0) INC.splice(i, 1);

                    window.Alert.success('Insiden berhasil dihapus.');
                    renderHead();
                    view.innerHTML = safety();
                    updateBadges(cur);
                })
                .catch(fail);
        });
    }

    function renderHead() {
        const inc = ALLINC(), past = inc.filter(i => i.d <= 0);
        const clean = past.length ? -Math.max(...past.map(i => i.d)) : '30+';
        tag.className = 'tag' + (inc.length && clean < 7 ? ' bad' : '');
        tag.textContent = clean + ' hari tanpa insiden';
        sum.innerHTML = kpi([['Hari tanpa insiden', clean], ['Insiden 30 hari terakhir', inc.length], ['Tingkat sedang / tinggi', inc.filter(i => i.s !== 'Rendah').length], ['Proyek terdampak', new Set(inc.filter(i => i.pj).map(i => i.pj.id)).size + ' dari ' + PROJ.length]]);
    }

    function safety() {
        const now = new Date(), m0 = new Date(now.getFullYear(), now.getMonth() + mo, 1), y = m0.getFullYear(), m = m0.getMonth();
        const dim = new Date(y, m + 1, 0).getDate(), lead = (m0.getDay() + 6) % 7, inc = ALLINC(), rank = { Tinggi: 3, Sedang: 2, Rendah: 1 };
        const inM = inc.filter(i => i.date.getMonth() === m && i.date.getFullYear() === y).sort((a, b) => b.d - a.d);
        let c = '';
        for (let i = 0; i < lead; i++) c += '<div class="dc e"></div>';
        for (let d = 1; d <= dim; d++) {
            const dt = new Date(y, m, d), hs = inc.filter(i => i.date.toDateString() === dt.toDateString());
            const w = hs.length ? SEV[hs.sort((a, b) => rank[b.s] - rank[a.s])[0].s] : '';
            c += `<button type="button" class="dc ${w} ${dt.toDateString() === now.toDateString() ? 't' : ''}" data-date="${iso(dt)}" aria-label="Tambah insiden ${fmt(dt)}"><span class="n">${d}</span>` + hs.slice(0, 2).map(h => `<span class="ev">${esc(h.t)}</span>`).join('') + (hs.length > 2 ? `<span class="ev">+${hs.length - 2} lainnya</span>` : '') + `</button>`;
        }
        for (let i = (lead + dim) % 7; i && i < 7; i++) c += '<div class="dc e"></div>';
        const mn = m0.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        const cal = `<div class="sec g"><div class="sh"><span>${mn}</span><span style="display:flex;gap:6px"><button class="nb" data-mo="-1" aria-label="Bulan sebelumnya">${I('chevron-left')}</button><button class="nb" data-mo="1" aria-label="Bulan berikutnya">${I('chevron-right')}</button></span></div><div class="box"><div class="mcal"><div class="dh">${['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map(x => `<span>${x}</span>`).join('')}</div><div class="dg">${c}</div></div></div></div>`;
        const list = inM.length ? inM.map(i => `<div class="row top incitem" data-open="${i.id}"><span class="ic ${SEV[i.s]}">${I('exclamation-triangle')}</span><div><b>${esc(i.t)}</b> <span class="pl ${SEV[i.s]}">${esc(i.s)}</span><div class="mu">${esc(day(i.date) + ', ' + fmt(i.date))} di proses ${esc(STEPS[i.p][0])}</div><div>${esc(i.n)}</div><div class="mu">${esc(i.pj ? i.pj.name : noProject)}</div></div></div>`).join('') : `<div class="empty">Tidak ada insiden pada bulan ini.</div>`;
        return `<div class="cols" style="grid-template-columns:1.45fr 1fr">${cal}${sec('Daftar insiden', `${inM.length} insiden`, list, 'g')}</div>`;
    }

    view.onclick = e => {
        const b = e.target.closest('[data-mo]');
        if (b) {
            mo += +b.dataset.mo;
            view.innerHTML = safety();
            return;
        }

        const cell = e.target.closest('[data-date]');
        if (cell) {
            open(null, cell.dataset.date);
            return;
        }

        const item = e.target.closest('[data-open]');
        if (item) showDetail(find(item.dataset.open));
    };

    form.addEventListener('submit', save);

    [dlg, vdlg].forEach(d => {
        d.querySelectorAll('[data-close]').forEach(button => {
            button.onclick = () => d.close();
        });
        d.addEventListener('click', e => {
            if (e.target === d) d.close();
        });
    });

    vdlg.querySelector('[data-view-edit]').onclick = () => {
        const incident = viewing;
        vdlg.close();
        open(incident);
    };

    vdlg.querySelector('[data-view-del]').onclick = () => remove(viewing);

    syncTabs();
    renderHead();
    updateBadges(cur);
    view.innerHTML = safety();
}
