import { BLANK, PROJ, STEPS, currentProject } from './data';
import { initSidebar, kpi, renderActivity, renderHead, sec, syncTabs, updateBadges } from './ui';
import { initProjects } from './projects';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'quality') init(root);

function init(root) {
    const view = document.getElementById('view');

    let cur = currentProject();
    let drawList;

    function quality() {
        const q = cur.q, mx = Math.max(...q.ins.filter(v => v !== null), 1), tot = q.types.reduce((a, b) => a + b[1], 0);
        const kp = kpi([['First pass yield', q.fpy + '%'], ['Tingkat cacat', q.def + '%'], ['Unit rework', q.rew], ['Item gagal', q.chk.filter(c => c[3] === 0).length + ' / ' + q.chk.length]]);
        const chart = STEPS.map((s, i) => {
            const v = q.ins[i];
            return `<div class="row hb"><span>${s[0]}</span><div class="bar"><i style="width:${v === null ? 0 : v / mx * 100}%;${v > 5 ? 'background:var(--bad)' : ''}"></i></div><b>${v === null ? '-' : v + '%'}</b></div>`;
        }).join('');
        const g = 'grid-template-columns:1.3fr 1fr 1fr 80px';
        const chk = `<div class="row hd2" style="${g}"><span>Item</span><span>Standar</span><span>Hasil</span><span>Status</span></div>` + q.chk.map(c => `<div class="row" style="${g}"><span>${c[0]}</span><span class="mu">${c[1]}</span><span>${c[2]}</span><span class="pl ${c[3] === 1 ? 'ok' : c[3] === 0 ? 'bad' : 'mut'}" style="justify-self:start">${c[3] === 1 ? 'Lulus' : c[3] === 0 ? 'Gagal' : 'Menunggu'}</span></div>`).join('');
        const ty = q.types.map(t => `<div class="row" style="grid-template-columns:1fr 70px 30px"><span>${t[0]}</span><div class="bar"><i style="width:${t[1] / tot * 100}%"></i></div><b style="text-align:right">${t[1]}</b></div>`).join('');

        return `<div class="sec" style="flex:none"><div class="box">${kp}</div></div><div class="cols">` + sec('Tingkat cacat per proses', 'merah = di atas 5%', chart, 'g') + `<div class="col">` + sec('Checksheet inspeksi', `${q.chk.length} item`, chk, 'g') + sec('Jenis cacat terbanyak', `${tot} temuan`, ty, 'g') + `</div></div>`;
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
        view.innerHTML = quality();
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

    syncTabs();
    render();
}
