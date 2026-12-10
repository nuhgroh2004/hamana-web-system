import { PROJ, D, currentProject, fmt, rel } from './data';
import { kpi, sec, syncTabs, updateBadges } from './ui';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'delivery') init(root);

function init(root) {
    const tag = document.getElementById('tag'), sum = document.getElementById('sum'), view = document.getElementById('view');
    const cur = currentProject();

    function renderHead() {
        const units = PROJ.flatMap(p => p.units), nx = units.filter(u => u.st === 'sched').map(u => u.d).sort((a, b) => a - b)[0];
        tag.className = 'tag';
        tag.textContent = nx === undefined ? 'Belum ada jadwal' : 'Pengambilan terdekat ' + fmt(D(nx));
        sum.innerHTML = kpi([['Total unit', units.length], ['Sudah diambil', units.filter(u => u.st === 'done').length], ['Belum diambil, sudah terjadwal', units.filter(u => u.st === 'sched').length], ['Belum dijadwalkan', units.filter(u => u.st === 'wait').length]]);
    }

    function delivery() {
        const all = PROJ.flatMap(p => p.units.map((u, k) => ({ ...u, no: `${p.id}-${String(k + 1).padStart(2, '0')}`, p }))).sort((a, b) => (a.d === null ? 1e9 : a.d) - (b.d === null ? 1e9 : b.d));
        const g = 'grid-template-columns:1fr 1.7fr 1.6fr 1.5fr .6fr 1.4fr 1.2fr';
        const S = { done: ['ok', 'Sudah diambil'], sched: ['info', 'Belum diambil'], wait: ['mut', 'Belum dijadwalkan'] };
        const hd = `<div class="row hd2" style="${g}"><span>No. unit</span><span>Model</span><span>Customer</span><span>Tanggal pengambilan</span><span>Jam</span><span>Pengambil</span><span>Status</span></div>`;
        const rows = all.map(u => `<div class="row" style="${g}"><b>${u.no}</b><span>${u.p.name}</span><span class="mu" style="font-size:13px">${u.p.cust}</span><span>${u.d === null ? '-' : `${fmt(D(u.d))} <span class="mu">(${rel(u.d)})</span>`}</span><span>${u.j}</span><span>${u.w}</span><span class="pl ${S[u.st][0]}" style="justify-self:start">${S[u.st][1]}</span></div>`).join('');

        return sec('Jadwal pengambilan seluruh unit', `${all.length} unit`, hd + rows, 'g');
    }

    syncTabs();
    renderHead();
    updateBadges(cur);
    view.innerHTML = delivery();
}
