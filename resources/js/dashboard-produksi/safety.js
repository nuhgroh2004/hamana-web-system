import { ALLINC, PROJ, SEV, STEPS, currentProject, day, fmt, toIncident } from './data';
import { I, kpi, sec, syncTabs, updateBadges } from './ui';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'safety') init(root);

function init(root) {
    const $ = id => document.getElementById(id);
    const view = $('view'), tag = $('tag'), sum = $('sum');
    const dlg = $('inc-dlg'), form = dlg.querySelector('form');
    const cur = currentProject();

    let mo = 0;
    let editing = null;

    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const find = id => PROJ.flatMap(p => p.inc).find(i => i.id === id);
    const owner = incident => PROJ.find(p => p.inc.includes(incident));

    form.elements.severity.innerHTML = Object.keys(SEV).map(s => `<option>${s}</option>`).join('');
    form.elements.step.innerHTML = STEPS.map((s, i) => `<option value="${i}">${s[0]}</option>`).join('');
    form.elements.project_id.innerHTML = PROJ.map(p => `<option value="${p.id}">${p.name}</option>`).join('');

    function open(incident, date) {
        if (!incident && !PROJ.length) {
            window.Alert.error('Tambahkan proyek terlebih dahulu sebelum mencatat insiden.');
            return;
        }

        editing = incident;
        form.reset();
        form.elements.date.value = incident ? incident.date : date || iso(new Date());
        form.elements.title.value = incident ? incident.t : '';
        form.elements.severity.value = incident ? incident.s : 'Sedang';
        form.elements.step.value = incident ? incident.p : 0;
        form.elements.note.value = incident ? incident.n : '';
        form.elements.project_id.value = incident ? owner(incident).id : (cur.id || PROJ[0].id);
        dlg.querySelector('[data-title]').textContent = incident ? 'Edit insiden' : 'Tambah insiden';
        dlg.showModal();
        form.elements.title.focus();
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

                    // Pindahkan insiden bila proyeknya diganti saat edit.
                    PROJ.forEach(p => {
                        const i = p.inc.findIndex(x => x.id === incident.id);
                        if (i >= 0) p.inc.splice(i, 1);
                    });

                    const project = PROJ.find(p => p.id === String(data.project_id));
                    if (project) project.inc.push(incident);

                    window.Alert.success('Insiden berhasil ' + (target ? 'diperbarui' : 'disimpan') + '.');
                    renderHead();
                    view.innerHTML = safety();
                    updateBadges(cur);
                })
                .catch(fail);
        });
    }

    function remove(incident) {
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
                    PROJ.forEach(p => {
                        const i = p.inc.indexOf(incident);
                        if (i >= 0) p.inc.splice(i, 1);
                    });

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
        sum.innerHTML = kpi([['Hari tanpa insiden', clean], ['Insiden 30 hari terakhir', inc.length], ['Tingkat sedang / tinggi', inc.filter(i => i.s !== 'Rendah').length], ['Proyek terdampak', new Set(inc.map(i => i.pj.id)).size + ' dari ' + PROJ.length]]);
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
            c += `<button type="button" class="dc ${w} ${dt.toDateString() === now.toDateString() ? 't' : ''}" data-date="${iso(dt)}" aria-label="Tambah insiden ${fmt(dt)}"><span class="n">${d}</span>` + hs.slice(0, 2).map(h => `<span class="ev">${h.t}</span>`).join('') + (hs.length > 2 ? `<span class="ev">+${hs.length - 2} lainnya</span>` : '') + `</button>`;
        }
        for (let i = (lead + dim) % 7; i && i < 7; i++) c += '<div class="dc e"></div>';
        const mn = m0.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        const cal = `<div class="sec g"><div class="sh"><span>${mn}</span><span style="display:flex;gap:6px"><button class="nb" data-mo="-1" aria-label="Bulan sebelumnya">${I('chevron-left')}</button><button class="nb" data-mo="1" aria-label="Bulan berikutnya">${I('chevron-right')}</button></span></div><div class="box"><div class="mcal"><div class="dh">${['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map(x => `<span>${x}</span>`).join('')}</div><div class="dg">${c}</div></div></div></div>`;
        const list = inM.length ? inM.map(i => `<div class="row top"><span class="ic ${SEV[i.s]}">${I('exclamation-triangle')}</span><div><b>${i.t}</b> <span class="pl ${SEV[i.s]}">${i.s}</span><div class="mu">${day(i.date)}, ${fmt(i.date)} di proses ${STEPS[i.p][0]}</div><div>${i.n}</div><div class="mu">${i.pj.name}</div><div class="iact"><button type="button" class="pbtn sm" data-edit="${i.id}">Edit</button><button type="button" class="pbtn sm danger" data-del="${i.id}">Hapus</button></div></div></div>`).join('') : `<div class="empty">Tidak ada insiden pada bulan ini.</div>`;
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

        const edit = e.target.closest('[data-edit]');
        if (edit) {
            open(find(edit.dataset.edit));
            return;
        }

        const del = e.target.closest('[data-del]');
        if (del) remove(find(del.dataset.del));
    };

    form.addEventListener('submit', save);
    dlg.querySelectorAll('[data-close]').forEach(button => {
        button.onclick = () => dlg.close();
    });
    dlg.addEventListener('click', e => {
        if (e.target === dlg) dlg.close();
    });

    syncTabs();
    renderHead();
    updateBadges(cur);
    view.innerHTML = safety();
}
