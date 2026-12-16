import { DEL, PROJ, currentProject, daysUntil, fmt, toDelivery } from './data';
import { kpi, syncTabs, updateBadges } from './ui';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'delivery') init(root);

function init(root) {
    const $ = id => document.getElementById(id);
    const tag = $('tag'), sum = $('sum'), view = $('view');
    const dlg = $('del-dlg'), form = dlg.querySelector('form');
    const cur = currentProject();

    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const asDate = s => new Date(s + 'T00:00:00');
    const schedule = id => DEL.find(d => d.project_id === id);
    const statusOf = p => (schedule(p.id) || {}).status || 'wait';

    let project = null;
    let editing = null;

    const STATUS = [['wait', 'Belum dijadwalkan'], ['sched', 'Belum diambil'], ['done', 'Sudah diambil']];
    const PILL = { wait: 'pur', sched: 'info', done: 'ok' };
    const pillEl = dlg.querySelector('[data-pill]');

    function setPill(value) {
        const option = STATUS.find(o => o[0] === value) || STATUS[0];
        pillEl.className = 'pl ' + PILL[option[0]];
        pillEl.textContent = option[1];
    }

    function dropdown(name, options) {
        const box = form.querySelector(`.dd[data-dd="${name}"]`);
        const menu = box.querySelector('.ddm');
        const input = box.querySelector('input');
        const label = box.querySelector('[data-dd-label]');
        const button = box.querySelector('.ddb');

        menu.innerHTML = options.map(([value, text]) => `<button type="button" data-value="${value}">${text}</button>`).join('');

        const close = () => {
            menu.hidden = true;
            button.setAttribute('aria-expanded', 'false');
        };

        const set = value => {
            const option = options.find(o => String(o[0]) === String(value)) || options[0];
            input.value = option[0];
            label.textContent = option[1];
            menu.querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.value === String(option[0])));
            if (name === 'status') setPill(option[0]);
        };

        button.onclick = () => {
            const open = menu.hidden;
            document.querySelectorAll('.dd .ddm').forEach(m => m.hidden = true);
            menu.hidden = !open;
            button.setAttribute('aria-expanded', String(open));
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

    const status = dropdown('status', STATUS);

    document.addEventListener('click', e => {
        if (!e.target.closest('.dd')) dlg.querySelectorAll('.ddm').forEach(m => m.hidden = true);
    });

    function renderHead() {
        const nx = DEL.filter(d => d.status === 'sched' && d.date).map(d => d.date).sort()[0];
        tag.className = 'tag';
        tag.textContent = nx ? 'Pengambilan terdekat ' + fmt(asDate(nx)) : 'Belum ada jadwal';
        sum.innerHTML = kpi([['Total unit', PROJ.length], ['Sudah diambil', PROJ.filter(p => statusOf(p) === 'done').length], ['Belum diambil, sudah terjadwal', PROJ.filter(p => statusOf(p) === 'sched').length], ['Belum dijadwalkan', PROJ.filter(p => statusOf(p) === 'wait').length]]);
    }

    // Status tabel jadwal: hari ini, terjadwal, terlambat, atau belum dijadwalkan.
    function pill(p) {
        const d = schedule(p.id);
        if (!d || !d.date) return ['mut', 'Belum dijadwalkan'];

        const n = daysUntil(d.date);
        return n < 0 ? ['warn', 'Terlambat'] : n === 0 ? ['info', 'Hari ini'] : ['info', 'Terjadwal'];
    }

    function delivery() {
        const g = 'grid-template-columns:1fr 1fr .8fr 1.2fr 1.5fr 1.5fr';
        const hd = `<div class="row hd2" style="${g}"><span>Nomor unit</span><span>Model</span><span>Type</span><span>Customer</span><span>Jadwal pengambilan</span><span>Status</span></div>`;
        const active = PROJ.filter(p => statusOf(p) !== 'done');
        const rows = active.map(p => {
            const d = schedule(p.id), s = pill(p);
            const at = d && d.date
                ? `${fmt(asDate(d.date))}${d.time ? `<span class="mu" style="display:block">${esc(d.time)}</span>` : ''}`
                : '-';

            return `<div class="row drow" data-id="${p.id}" style="${g}"><b>${esc(p.production_number)}</b><span>${esc(p.model)}</span><span>${esc(p.type)}</span><span class="mu" style="font-size:13px">${esc(p.customer)}</span><span data-field="pickup_date">${at}</span><span class="pl ${s[0]}" data-field="status" style="justify-self:start">${s[1]}</span></div>`;
        }).join('');

        return `<div class="sec g"><div class="sh"><span>Jadwal pengambilan unit</span><span class="pl info">${active.length} unit</span></div><div class="box" style="overflow:auto">${active.length ? hd + rows : '<div class="empty">Belum ada proyek berjalan.</div>'}</div></div>`;
    }

    // Sudah diambil = unit yang status jadwalnya selesai, terbaru dulu.
    function history() {
        const g = 'grid-template-columns:1fr 1fr .8fr 1.2fr 1.5fr 1.5fr';
        const hd = `<div class="row hd2" style="${g}"><span>Nomor unit</span><span>Model</span><span>Type</span><span>Customer</span><span>Jadwal pengambilan</span><span>Status</span></div>`;
        const done = DEL.filter(d => d.status === 'done');
        const rows = done
            .sort((a, b) => (b.date || '').localeCompare(a.date || '') || (b.time || '').localeCompare(a.time || ''))
            .map(d => {
                const p = PROJ.find(x => x.id === d.project_id) || { model: '-', production_number: '-', type: '-', customer: '-' };
                const at = d.date
                    ? `${fmt(asDate(d.date))}${d.time ? `<span class="mu" style="display:block">${esc(d.time)}</span>` : ''}`
                    : '-';

                return `<div class="row drow" data-id="${d.project_id}" style="${g}"><b>${esc(p.production_number)}</b><span>${esc(p.model)}</span><span>${esc(p.type)}</span><span class="mu" style="font-size:13px">${esc(p.customer)}</span><span>${at}</span><span class="pl ok" style="justify-self:start">Sudah diambil</span></div>`;
            })
            .join('');

        return `<div class="sec g"><div class="sh"><span>Sudah diambil</span><span class="pl ok">${done.length} unit</span></div><div class="box" style="overflow:auto">${rows ? hd + rows : '<div class="empty">Belum ada unit yang sudah diambil.</div>'}</div></div>`;
    }

    function render() {
        renderHead();
        updateBadges(cur);
        view.innerHTML = `<div class="cols dt">${delivery()}${history()}</div>`;
    }

    function open(projectId, field) {
        project = PROJ.find(p => p.id === projectId);
        editing = schedule(projectId) || null;
        form.reset();
        form.elements.project_id.value = project.id;
        form.elements.pickup_date.value = editing ? editing.date || '' : '';
        form.elements.pickup_time.value = editing ? editing.time || '' : '';
        form.elements.picker.value = editing ? editing.picker : '';
        status.set(editing ? editing.status : 'wait');
        status.close();
        dlg.querySelector('[data-project]').textContent = project.name;
        dlg.querySelector('[data-del-hapus]').hidden = !editing;
        dlg.showModal();
        (form.elements[field] || form.elements.pickup_date).focus();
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

        const data = {
            project_id: Number(form.elements.project_id.value),
            pickup_date: form.elements.pickup_date.value || null,
            pickup_time: form.elements.pickup_time.value || null,
            picker: form.elements.picker.value.trim(),
            status: form.elements.status.value,
        };
        const target = editing;
        const ask = target
            ? window.Alert.update({
                  title: 'Ubah jadwal?',
                  message: 'Perubahan pada jadwal ini akan menggantikan data sebelumnya.',
                  yes: 'Ya, ubah',
              })
            : window.Alert.save({
                  title: 'Simpan jadwal?',
                  message: 'Jadwal pengambilan proyek ini akan disimpan.',
                  yes: 'Ya, simpan',
              });

        dlg.close();

        ask.then(ok => {
            if (!ok) return;

            const request = target
                ? window.axios.put('/dashboard-produksi/pengiriman/' + target.id, data)
                : window.axios.post('/dashboard-produksi/pengiriman', data);

            request
                .then(res => {
                    const item = toDelivery(res.data.data);

                    if (target) Object.assign(target, item);
                    else DEL.unshift(item);

                    window.Alert.success('Jadwal berhasil ' + (target ? 'diperbarui' : 'disimpan') + '.');
                    render();
                })
                .catch(fail);
        });
    }

    function remove(item) {
        // Dialog berada di top layer, jadi tutup dulu agar alert konfirmasi tidak tertimpa.
        if (dlg.open) dlg.close();

        window.Alert.confirm({
            title: 'Hapus jadwal?',
            message: `Jadwal pengambilan "${project.name}" akan dikosongkan. Tindakan ini tidak dapat dibatalkan.`,
            yes: 'Ya, hapus',
            no: 'Batal',
            danger: true,
        }).then(ok => {
            if (!ok) return;

            window.axios
                .delete('/dashboard-produksi/pengiriman/' + item.id)
                .then(() => {
                    const i = DEL.indexOf(item);
                    if (i >= 0) DEL.splice(i, 1);

                    window.Alert.success('Jadwal berhasil dihapus.');
                    render();
                })
                .catch(fail);
        });
    }

    view.onclick = e => {
        const row = e.target.closest('[data-id]');
        if (!row) return;

        const cell = e.target.closest('[data-field]');
        open(row.dataset.id, cell ? cell.dataset.field : null);
    };

    form.addEventListener('submit', save);
    dlg.querySelectorAll('[data-close]').forEach(button => {
        button.onclick = () => dlg.close();
    });
    dlg.querySelector('[data-del-hapus]').onclick = () => remove(editing);
    dlg.addEventListener('click', e => {
        if (e.target === dlg) dlg.close();
    });

    syncTabs();
    render();
}



