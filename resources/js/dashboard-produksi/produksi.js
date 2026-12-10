import { STEPS, currentProject } from './data';
import { I, initSidebar, renderActivity, renderHead, sec, stt, syncTabs, updateBadges } from './ui';

const root = document.getElementById('dashboard-produksi');
if (root && root.dataset.tab === 'produksi') init(root);

function init(root) {
    const view = document.getElementById('view');

    let cur = currentProject();
    let drawList;

    function produksi() {
        const done = cur.prog.filter(v => v === 100).length;
        return sec('Progres per proses', `${done} dari 8 proses selesai`, `<div class="cells">` + STEPS.map((s, i) => {
            const v = cur.prog[i], [k, c, l] = stt(v), u = Math.round(cur.qty * v / 100);
            return `<div><div class="cr"><span class="ic ${k}">${I(s[1])}</span><b>${s[0]}</b></div><div class="big">${v}%</div><div><div class="bar" style="margin-bottom:8px"><i class="${v === 100 ? 'f' : ''}" style="width:${v}%"></i></div><div style="display:flex;justify-content:space-between;align-items:center"><span class="mu">${u} dari ${cur.qty} unit</span><span class="pl ${c}">${l}</span></div></div></div>`;
        }).join('') + `</div>`, 'g');
    }

    function render() {
        drawList();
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

    syncTabs();
    render();
}
