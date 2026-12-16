import { ALLINC, D, DEL, PROJ, STEPS, avg, daysUntil, fmt, rel } from './data';

// Ikon dirender oleh Blade (<x-master-komponen::icon>) ke <template data-icon>,
// lalu dipakai ulang oleh JS agar tidak ada path SVG yang ditulis manual.
const icons = {};
document.querySelectorAll('template[data-icon]').forEach(t => {
    icons[t.dataset.icon] = t.innerHTML.trim();
});

export const I = n => icons[n] || '';

export const sec = (t, r, body, cls = '') => `<div class="sec ${cls}"><div class="sh"><span>${t}</span><a>${r || ''}</a></div><div class="box">${body}</div></div>`;

export const stt = v => v === 100 ? ['ok', 'ok', 'Selesai'] : v === 0 ? ['', 'mut', 'Belum mulai'] : ['run', 'info', 'Berjalan'];

export const kpi = (a, cls = '') => `<div class="kp ${cls}">${a.map(x => `<div><small>${x[0]}</small><b>${x[1]}</b></div>`).join('')}</div>`;

export function renderHead(cur) {
    const a = avg(cur.prog), late = a < 100 && cur.due !== null && cur.due < 0;
    const tag = document.getElementById('tag'), sum = document.getElementById('sum');

    tag.className = 'tag' + (late ? ' bad' : '');
    tag.textContent = a === 100 ? 'Selesai' : late ? 'Terlambat' : 'Berjalan';
    sum.innerHTML = `<div class="sumtop"><span>Progres keseluruhan</span><b class="pct">${a}%</b></div><div class="bar"><i class="${a === 100 ? 'f' : ''}" style="width:${a}%"></i></div>
 <div class="chips"><div class="chip">${I('building')}${cur.cust}</div><div class="chip">${I('production')}${cur.type}</div>${cur.due === null ? `<div class="chip">${I('calendar')}<span>Target</span>Belum ditentukan</div>` : `<div class="chip">${I('calendar')}<span>Target</span>${fmt(D(cur.due))}</div><div class="chip">${I('clock')}${cur.due < 0 ? 'Lewat ' + (-cur.due) : cur.due} <span>hari</span></div>`}</div>`;
}

export function updateBadges(cur) {
    const counts = { safety: ALLINC().length, quality: cur.q.chk.filter(c => c[3] === 0).length };

    document.querySelectorAll('[data-badge]').forEach(el => {
        const n = counts[el.dataset.badge] || 0;
        el.textContent = n || '';
        el.hidden = !n;
    });
}

// Tab antar halaman produksi/quality tetap membawa proyek yang sedang dibuka
// (#CC-6). Safety dan delivery tidak memakai proyek terpilih, jadi tanpa #.
export function syncTabs() {
    const nav = document.getElementById('tabs');
    if (!nav) return;

    nav.addEventListener('click', e => {
        const a = e.target.closest('a[data-tab]');
        if (!a) return;

        const keep = ['produksi', 'quality'].includes(a.dataset.tab);
        a.href = a.href.split('#')[0] + (keep ? location.hash : '');
    });
}

// Sidebar proyek dipakai produksi dan quality: cari, pilih, render ulang.
// Proyek yang sudah diambil (status jadwal "done") pindah ke bagian History.
export function initSidebar(getCur, onPick) {
    const list = document.getElementById('list'), sq = document.getElementById('sq'), more = document.getElementById('more');
    if (!list) return () => {};

    let filter = '';

    const delivered = p => DEL.some(d => d.project_id === p.id && d.status === 'done');
    const row = p => `<button class="pr ${p === getCur() ? 'on' : ''}" data-id="${p.id}" data-project-id="${p.id}"><span class="pi">${I('box-seam')}</span><span class="t">${p.name}<small>${p.cust}</small></span><span class="mu">${avg(p.prog)}%</span></button>`;
    const draw = () => {
        const match = p => (p.name + p.cust).toLowerCase().includes(filter);
        const active = PROJ.filter(p => !delivered(p));
        const hist = PROJ.filter(delivered);
        const a = active.filter(match), h = hist.filter(match);
        list.innerHTML = a.length || h.length
            ? a.map(row).join('') + (h.length ? `<div class="ttl" style="padding-top:10px">Proyek selesai</div>` + h.map(row).join('') : '')
            : `<div class="more">${PROJ.length ? 'Proyek tidak ditemukan.' : 'Belum ada proyek.'}</div>`;
        more.textContent = active.length + ' proyek aktif';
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

    // Aktivitas hanya mencatat pengisian persen tiap proses, terbaru di atas.
    const ev = [];
    cur.prog.forEach((v, i) => {
        if (v > 0) {
            const at = cur.progAt[i];
            ev.push({
                at,
                i,
                day: at ? daysUntil(at) : 0,
                text: v === 100 ? `${STEPS[i][0]} selesai` : `${STEPS[i][0]} berjalan ${v}%`,
            });
        }
    });
    // Data lama tanpa waktu diurutkan dari proses terakhir sebagai pengganti.
    ev.sort((a, b) => String(b.at || '').localeCompare(String(a.at || '')) || b.i - a.i);
    tl.innerHTML = ev.length
        ? ev.slice(0, 6).map(e => `<li><small>${rel(e.day)}</small>${e.text}</li>`).join('')
        : '<li class="mu">Belum ada aktivitas.</li>';
}
