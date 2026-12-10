import { PROJ, STEPS, avg, currentProject, rel } from './data';
import { I, renderHead, sec, stt, syncTabs, updateBadges } from './ui';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'produksi') init(root);

function init(root) {
    const $ = id => document.getElementById(id);
    const list = $('list'), sq = $('sq'), more = $('more'), view = $('view'), tl = $('tl');

    let cur = currentProject();
    let filter = '';

    function renderList() {
        const l = PROJ.filter(p => (p.name + p.cust).toLowerCase().includes(filter));
        list.innerHTML = l.length
            ? l.map(p => `<button class="pr ${p === cur ? 'on' : ''}" data-id="${p.id}"><span class="pi">${I('box-seam')}</span><span class="t">${p.name}<small>${p.cust}</small></span><span class="mu">${avg(p.prog)}%</span></button>`).join('')
            : '<div class="more">Proyek tidak ditemukan.</div>';
        more.textContent = PROJ.length + ' proyek aktif';
    }

    function renderRight() {
        const ev = [];
        cur.inc.forEach(i => ev.push([i.d, `${i.t} di proses ${STEPS[i.p][0]}`]));
        const k = cur.prog.findIndex(v => v < 100);
        ev.push([0, k < 0 ? 'Seluruh proses produksi selesai' : `${STEPS[k][0]} berjalan ${cur.prog[k]}%`]);
        cur.q.chk.filter(c => c[3] === 0).forEach(c => ev.push([0, `Inspeksi gagal: ${c[0]}`]));
        const s = cur.units.filter(u => u.st === 'sched').map(u => u.d).sort((a, b) => a - b)[0];
        if (s !== undefined) ev.push([s, 'Pengambilan unit dijadwalkan']);
        const dn = cur.units.filter(u => u.st === 'done').map(u => u.d).sort((a, b) => b - a)[0];
        if (dn !== undefined) ev.push([dn, 'Unit diambil customer']);
        ev.sort((x, y) => y[0] - x[0]);
        tl.innerHTML = ev.slice(0, 6).map(e => `<li><small>${rel(e[0])}</small>${e[1]}</li>`).join('');
    }

    function produksi() {
        const done = cur.prog.filter(v => v === 100).length;
        return sec('Progres per proses', `${done} dari 8 proses selesai`, `<div class="cells">` + STEPS.map((s, i) => {
            const v = cur.prog[i], [k, c, l] = stt(v), u = Math.round(cur.qty * v / 100);
            return `<div><div class="cr"><span class="ic ${k}">${I(s[1])}</span><b>${s[0]}</b></div><div class="big">${v}%</div><div><div class="bar" style="margin-bottom:8px"><i class="${v === 100 ? 'f' : ''}" style="width:${v}%"></i></div><div style="display:flex;justify-content:space-between;align-items:center"><span class="mu">${u} dari ${cur.qty} unit</span><span class="pl ${c}">${l}</span></div></div></div>`;
        }).join('') + `</div>`, 'g');
    }

    function render() {
        renderList();
        renderHead(cur);
        renderRight();
        updateBadges(cur);
        view.innerHTML = produksi();
    }

    list.onclick = e => {
        const b = e.target.closest('.pr');
        if (b) {
            cur = PROJ.find(p => p.id === b.dataset.id);
            history.replaceState(null, '', '#' + cur.id);
            render();
        }
    };

    sq.oninput = e => {
        filter = e.target.value.toLowerCase();
        renderList();
    };

    syncTabs();
    render();
}
