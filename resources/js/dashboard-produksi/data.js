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
export const dt = s => s ? new Date(s).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';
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
    project_id: i.project_id == null ? null : String(i.project_id),
    pj: i.project ? { id: String(i.project.id), name: `${i.project.model || ''} ${i.project.production_number || ''}`.trim() } : null,
});

// Satu proyek untuk tampilan. Angka produksi masih nol karena belum ada
// pencatatan progres, insiden, quality, dan unit.
export const toProject = p => ({
    id: p.id == null ? null : String(p.id),
    production_number: p.production_number || '',
    model: p.model || '',
    type: p.type || '',
    customer: p.customer || '',
    started_at: p.started_at || '',
    finished_at: p.finished_at || '',
    defect_status: p.defect_status || 'Tidak ada',
    notes: p.notes || '',
    name: `${p.model || ''} ${p.production_number || ''}`.trim(),
    cust: p.customer || '',
    step: Number(p.step) || 0,
    prog: STEPS.map((_, i) => Number((p.progress || [])[i]) || 0),
    progAt: STEPS.map((_, i) => (p.progress_at || [])[i] || null),
    q: { fpy: 0, def: 0, rew: 0, ins: STEPS.map(() => null), types: [], chk: [] },
});

export const BLANK = toProject({});

const source = document.getElementById('project-data');

export const PROJ = (source ? JSON.parse(source.textContent) : []).map(toProject);

const incidentSource = document.getElementById('incident-data');

// Insiden tidak selalu terikat proyek, jadi daftarnya berdiri sendiri.
export const INC = (incidentSource ? JSON.parse(incidentSource.textContent) : []).map(toIncident);

export const ALLINC = () => INC.map(i => ({ ...i, date: new Date(i.date + 'T00:00:00') }));

// Satu jadwal pengambilan. Model dan customer dibaca dari proyek terkait.
export const toDelivery = d => ({
    id: String(d.id),
    project_id: String(d.project_id),
    date: d.pickup_date ? String(d.pickup_date).slice(0, 10) : null,
    time: d.pickup_time ? String(d.pickup_time).slice(0, 5) : '',
    picker: d.picker || '',
    status: d.status,
});

const deliverySource = document.getElementById('delivery-data');

export const DEL = (deliverySource ? JSON.parse(deliverySource.textContent) : []).map(toDelivery);

export const currentProject = () => PROJ.find(p => p.id === location.hash.slice(1)) || PROJ[0] || BLANK;
