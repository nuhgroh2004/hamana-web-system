import { ALLINC, D, STEPS, avg, fmt } from './data';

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
