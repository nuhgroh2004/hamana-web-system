import { ALLINC, D, PROJ, STEPS, avg, fmt, rel } from './data';

// Ikon dirender oleh Blade (<x-master-komponen::icon>) ke <template data-icon>,
// lalu dipakai ulang oleh JS agar tidak ada path SVG yang ditulis manual.
const icons = {};
document.querySelectorAll('template[data-icon]').forEach(t => {
    icons[t.dataset.icon] = t.innerHTML.trim();
});

export const I = n => icons[n] || '';

export const sec = (t, r, body, cls = '') => `<div class="sec ${cls}"><div class="sh"><span>${t}</span><a>${r || ''}</a></div><div class="box">${body}</div></div>`;

export const stt = v => v === 100 ? ['ok', 'ok', 'Selesai'] : v === 0 ? ['', 'mut', 'Belum mulai'] : ['run', 'info', 'Berjalan'];

export const kpi = a => `<div class="kp">${a.map(x => `<div><small>${x[0]}</small><b>${x[1]}</b></div>`).join('')}</div>`;

export function renderHead(cur) {
    const a = avg(cur.prog), run = cur.prog.findIndex(v => v < 100), late = a < 100 && cur.due < 0;
    const tag = document.getElementById('tag'), sum = document.getElementById('sum');

    tag.className = 'tag' + (late ? ' bad' : '');
    tag.textContent = a === 100 ? 'Selesai' : late ? 'Terlambat' : 'Berjalan';
    sum.innerHTML = `<div class="sumtop"><span>Progres keseluruhan, tahap aktif: <b>${run < 0 ? 'Semua tahap selesai' : STEPS[run][0]}</b></span><b class="pct">${a}%</b></div><div class="bar"><i class="${a === 100 ? 'f' : ''}" style="width:${a}%"></i></div>
 <div class="chips"><div class="chip">${I('building')}${cur.cust}</div><div class="chip">${I('person')}<span>PIC</span>${cur.pic}</div><div class="chip">${I('calendar')}<span>Target</span>${fmt(D(cur.due))}</div><div class="chip">${I('clock')}${cur.due < 0 ? 'Lewat ' + (-cur.due) : cur.due} <span>hari</span></div></div>`;
}

export function updateBadges(cur) {
    const counts = { safety: ALLINC().length, quality: cur.q.chk.filter(c => c[3] === 0).length };

    document.querySelectorAll('[data-badge]').forEach(el => {
        const n = counts[el.dataset.badge] || 0;
        el.textContent = n || '';
        el.hidden = !n;
    });
}

// Tab antar halaman tetap membawa proyek yang sedang dibuka (#CC-6).
export function syncTabs() {
    const nav = document.getElementById('tabs');
    if (!nav) return;

    nav.addEventListener('click', e => {
        const a = e.target.closest('a[data-tab]');
        if (a) a.href = a.href.split('#')[0] + location.hash;
    });
}

// Sidebar proyek dipakai produksi dan quality: cari, pilih, render ulang.
export function initSidebar(getCur, onPick) {
    const list = document.getElementById('list'), sq = document.getElementById('sq'), more = document.getElementById('more');
    if (!list) return () => {};

    let filter = '';

    const draw = () => {
        const l = PROJ.filter(p => (p.name + p.cust).toLowerCase().includes(filter));
        list.innerHTML = l.length
            ? l.map(p => `<button class="pr ${p === getCur() ? 'on' : ''}" data-id="${p.id}"><span class="pi">${I('box-seam')}</span><span class="t">${p.name}<small>${p.cust}</small></span><span class="mu">${avg(p.prog)}%</span></button>`).join('')
            : '<div class="more">Proyek tidak ditemukan.</div>';
        more.textContent = PROJ.length + ' proyek aktif';
    };

    list.onclick = e => {
        const b = e.target.closest('.pr');
        if (b) onPick(PROJ.find(p => p.id === b.dataset.id));
    };

    sq.oninput = e => {
        filter = e.target.value.toLowerCase();
        draw();
    };

    draw();
    return draw;
}

export function renderActivity(cur) {
    const tl = document.getElementById('tl');
    if (!tl) return;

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
