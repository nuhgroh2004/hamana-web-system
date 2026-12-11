// Data Dashboard Produksi. Proyek diambil dari server (tabel production_projects)
// lewat <script id="project-data">; metrik produksi belum punya sumber data,
// jadi ditampilkan sebagai nol.

export const STEPS = [
    ['Cutting', 'scissors'],
    ['Floor', 'floor'],
    ['Side Frame', 'side-frame'],
    ['Axle', 'axle'],
    ['Main Assy', 'main-assy'],
    ['Painting', 'painting'],
    ['Electric Fitting', 'electric-fitting'],
    ['Inspection', 'inspection'],
];

export const D = n => {
    const d = new Date();
    d.setDate(d.getDate() + n);
    return d;
};

export const fmt = d => d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
export const day = d => d.toLocaleDateString('id-ID', { weekday: 'long' });
export const rel = o => o > 0 ? o + ' hari lagi' : o === 0 ? 'hari ini' : (-o) + ' hari lalu';
export const avg = a => a.length ? Math.round(a.reduce((x, y) => x + y, 0) / a.length) : 0;

export const SEV = { Tinggi: 'bad', Sedang: 'warn', Rendah: 'info' };

export const daysUntil = s => {
    if (!s) return 0;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return Math.round((new Date(String(s).slice(0, 10) + 'T00:00:00') - today) / 864e5);
};

// Insiden dari server dipetakan ke bentuk yang dipakai safety.js.
export const toIncident = i => ({
    id: String(i.id),
    date: String(i.date).slice(0, 10),
    t: i.title,
    s: i.severity,
    p: Number(i.step),
    n: i.note || '',
    d: daysUntil(i.date),
});

// Satu proyek untuk tampilan. Angka produksi masih nol karena belum ada
// pencatatan progres, insiden, quality, dan unit.
export const toProject = p => ({
    id: p.id == null ? null : String(p.id),
    unit_number: p.unit_number || '',
    model: p.model || '',
    type: p.type || '',
    customer: p.customer || '',
    pickup_date: p.pickup_date ? String(p.pickup_date).slice(0, 10) : '',
    name: `${p.model || ''} ${p.unit_number || ''}`.trim(),
    cust: p.customer || '',
    qty: 0,
    due: daysUntil(p.pickup_date),
    prog: STEPS.map((_, i) => Number((p.progress || [])[i]) || 0),
    progAt: STEPS.map((_, i) => (p.progress_at || [])[i] || null),
    inc: (p.incidents || []).map(toIncident),
    q: { fpy: 0, def: 0, rew: 0, ins: STEPS.map(() => null), types: [], chk: [] },
    units: [],
});

export const BLANK = toProject({});

const source = document.getElementById('project-data');

export const PROJ = (source ? JSON.parse(source.textContent) : []).map(toProject);

export const ALLINC = () => PROJ.flatMap(p => p.inc.map(i => ({ ...i, pj: p, date: new Date(i.date + 'T00:00:00') })));

export const currentProject = () => PROJ.find(p => p.id === location.hash.slice(1)) || PROJ[0] || BLANK;
