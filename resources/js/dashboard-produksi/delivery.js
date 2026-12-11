import { DEL, PROJ, currentProject, daysUntil, fmt, rel, toDelivery } from './data';
import { kpi, syncTabs, updateBadges } from './ui';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'delivery') init(root);

function init(root) {
    const $ = id => document.getElementById(id);
    const tag = $('tag'), sum = $('sum'), view = $('view');
    const dlg = $('del-dlg'), form = dlg.querySelector('form');
    const cur = currentProject();

    const S = { done: ['ok', 'Sudah diambil'], sched: ['info', 'Belum diambil'], wait: ['mut', 'Belum dijadwalkan'] };
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const asDate = s => new Date(s + 'T00:00:00');
    const schedule = id => DEL.find(d => d.project_id === id);

    let project = null;
    let editing = null;

    function renderHead() {
        const nx = DEL.filter(d => d.status === 'sched' && d.date).map(d => d.date).sort()[0];
        const statusOf = p => (schedule(p.id) || {}).status || 'wait';
        tag.className = 'tag';
        tag.textContent = nx ? 'Pengambilan terdekat ' + fmt(asDate(nx)) : 'Belum ada jadwal';
        sum.innerHTML = kpi([['Total unit', PROJ.length], ['Sudah diambil', PROJ.filter(p => statusOf(p) === 'done').length], ['Belum diambil, sudah terjadwal', PROJ.filter(p => statusOf(p) === 'sched').length], ['Belum dijadwalkan', PROJ.filter(p => statusOf(p) === 'wait').length]]);
    }

    function delivery() {
        const g = 'grid-template-columns:1fr 1.7fr 1.6fr 1.5fr .6fr 1.4fr 1.2fr';
        const hd = `<div class="row hd2" style="${g}"><span>No. unit</span><span>Model</span><span>Customer</span><span>Tanggal pengambilan</span><span>Jam</span><span>Pengambil</span><span>Status</span></div>`;
        const rows = PROJ.map(p => {
            const d = schedule(p.id), s = S[d ? d.status : 'wait'];
            const date = d && d.date ? `${fmt(asDate(d.date))} <span class="mu">(${rel(daysUntil(d.date))})</span>` : '-';

            return `<div class="row drow" data-id="${p.id}" style="${g}"><b>${esc(p.unit_number)}</b><span>${esc(p.name)}</span><span class="mu" style="font-size:13px">${esc(p.cust)}</span><span data-field="pickup_date">${date}</span><span data-field="pickup_time">${esc((d && d.time) || '-')}</span><span data-field="picker">${esc((d && d.picker) || '-')}</span><span class="pl ${s[0]}" data-field="status" style="justify-self:start">${s[1]}</span></div>`;
        }).join('');

        return `<div class="sec g"><div class="sh"><span>Jadwal pengambilan proyek berjalan</span><span class="mu" style="font-weight:400">${PROJ.length} unit</span></div><div class="box" style="overflow:auto">${PROJ.length ? hd + rows : '<div class="empty">Belum ada proyek berjalan.</div>'}</div></div>`;
    }

    function render() {
        renderHead();
        updateBadges(cur);
        view.innerHTML = delivery();
    }

    function open(projectId, field) {
        project = PROJ.find(p => p.id === projectId);
        editing = schedule(projectId) || null;
        form.reset();
        form.elements.project_id.value = project.id;
        form.elements.pickup_date.value = editing ? editing.date || '' : '';
        form.elements.pickup_time.value = editing ? editing.time || '' : '';
        form.elements.picker.value = editing ? editing.picker : '';
        form.elements.status.value = editing ? editing.status : 'wait';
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
