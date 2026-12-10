import { ALLINC, PROJ, SEV, STEPS, currentProject, day, fmt } from './data';
import { I, kpi, sec, syncTabs, updateBadges } from './ui';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'safety') init(root);

function init(root) {
    const $ = id => document.getElementById(id);
    const view = $('view'), tag = $('tag'), sum = $('sum');
    const cur = currentProject();

    let mo = 0;

    function renderHead() {
        const inc = ALLINC(), clean = inc.length ? -Math.max(...inc.map(i => i.d)) : '30+';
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
            c += `<div class="dc ${w} ${dt.toDateString() === now.toDateString() ? 't' : ''}"><span class="n">${d}</span>` + hs.slice(0, 2).map(h => `<span class="ev">${h.t}</span>`).join('') + (hs.length > 2 ? `<span class="ev">+${hs.length - 2} lainnya</span>` : '') + `</div>`;
        }
        for (let i = (lead + dim) % 7; i && i < 7; i++) c += '<div class="dc e"></div>';
        const mn = m0.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        const cal = `<div class="sec g"><div class="sh"><span>${mn}</span><span style="display:flex;gap:6px"><button class="nb" data-mo="-1" aria-label="Bulan sebelumnya">${I('chevron-left')}</button><button class="nb" data-mo="1" aria-label="Bulan berikutnya">${I('chevron-right')}</button></span></div><div class="box"><div class="mcal"><div class="dh">${['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'].map(x => `<span>${x}</span>`).join('')}</div><div class="dg">${c}</div></div></div></div>`;
        const list = inM.length ? inM.map(i => `<div class="row top"><span class="ic ${SEV[i.s]}">${I('exclamation-triangle')}</span><div><b>${i.t}</b> <span class="pl ${SEV[i.s]}">${i.s}</span><div class="mu">${day(i.date)}, ${fmt(i.date)} di proses ${STEPS[i.p][0]}</div><div>${i.n}</div><div class="mu">${i.pj.name}</div></div></div>`).join('') : `<div class="empty">Tidak ada insiden pada bulan ini.</div>`;
        return `<div class="cols" style="grid-template-columns:1.45fr 1fr">${cal}${sec('Daftar insiden', `${inM.length} insiden`, list, 'g')}</div>`;
    }

    view.onclick = e => {
        const b = e.target.closest('[data-mo]');
        if (b) {
            mo += +b.dataset.mo;
            view.innerHTML = safety();
        }
    };

    syncTabs();
    renderHead();
    updateBadges(cur);
    view.innerHTML = safety();
}
