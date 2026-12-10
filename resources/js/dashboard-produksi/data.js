// Data contoh Dashboard Produksi. Sumber: dasboarproduksi/*.html (empat halaman
// memakai data yang sama persis, jadi disatukan di sini).
export const STEPS = [
    ['Cutting', 'scissors'],
    ['Floor', 'layers'],
    ['Side Frame', 'bounding-box'],
    ['Axle', 'axle'],
    ['Main Assy', 'diagram-3'],
    ['Painting', 'palette'],
    ['Electric Fitting', 'lightning-charge'],
    ['Inspection', 'clipboard-check'],
];

export const D = n => {
    const d = new Date();
    d.setDate(d.getDate() + n);
    return d;
};

export const fmt = d => d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
export const day = d => d.toLocaleDateString('id-ID', { weekday: 'long' });
export const rel = o => o > 0 ? o + ' hari lagi' : o === 0 ? 'hari ini' : (-o) + ' hari lalu';
export const avg = a => Math.round(a.reduce((x, y) => x + y, 0) / a.length);

export const SEV = { Tinggi: 'bad', Sedang: 'warn', Rendah: 'info' };

const U = (st, d, j, w) => ({ st, d, j, w });

export const PROJ = [
    {
        id: 'CC-6', name: 'Car Carrier Open Deck CC-6', cust: 'PT Nusantara Auto Logistik', qty: 3, due: 12, pic: 'Budi Santoso',
        prog: [100, 100, 100, 92, 70, 45, 20, 0],
        inc: [{ d: -3, p: 4, t: 'Nyaris kecelakaan', s: 'Rendah', n: 'Rantai hoist slip saat mengangkat deck frame. Tidak ada korban.' }, { d: -19, p: 0, t: 'Luka ringan', s: 'Sedang', n: 'Operator terkena percikan potong pada lengan. Ditangani P3K.' }],
        q: { fpy: 96.2, def: 3.8, rew: 2, ins: [3.1, 2.4, 5.2, 4.8, 3.9, 6.1, 2.0, null], types: [['Dimensi deck di luar toleransi', 9], ['Cacat las (porositas)', 7], ['Cat tidak merata', 5], ['Baut kurang torsi', 3]], chk: [['Panjang deck', '12.500 mm ±3', '12.501 mm', 1], ['Kelurusan chassis', '≤ 2 mm/m', '1.4 mm/m', 1], ['Ketebalan cat', '80–120 µm', '74 µm', 0], ['Torsi baut axle', '280 Nm ±5', '281 Nm', 1], ['Uji lampu', 'Lulus', 'Menunggu', null]] },
        units: [U('sched', 14, '09:00', 'Driver A. Hidayat'), U('sched', 14, '09:00', 'Driver M. Rizal'), U('sched', 26, '13:00', 'Driver A. Hidayat')],
    },
    {
        id: 'CC-8', name: 'Car Carrier Double Deck CC-8', cust: 'CV Karya Mobilindo', qty: 2, due: -2, pic: 'Rina Wulandari',
        prog: [100, 100, 100, 100, 100, 100, 100, 100], inc: [],
        q: { fpy: 98.4, def: 1.6, rew: 1, ins: [1.2, 1.0, 1.8, 1.4, 2.2, 2.5, 0.9, 1.1], types: [['Cat tidak merata', 3], ['Dimensi deck di luar toleransi', 1]], chk: [['Dimensi deck atas', '12.800 × 2.500', 'OK', 1], ['Uji hidrolik ramp', '160 bar', '162 bar', 1], ['Ketebalan cat', '80–120 µm', '96 µm', 1]] },
        units: [U('done', -3, '10:00', 'Driver Y. Pratama'), U('done', -1, '10:00', 'Driver Y. Pratama')],
    },
    {
        id: 'CC-10', name: 'Car Carrier Hydraulic Ramp CC-10', cust: 'PT Samudra Mobil Express', qty: 2, due: 25, pic: 'Agus Prasetyo',
        prog: [100, 85, 60, 30, 0, 0, 0, 0],
        inc: [{ d: -1, p: 2, t: 'Luka ringan', s: 'Sedang', n: 'Jari tangan terjepit jig fit-up Side Frame. Operator istirahat 1 hari.' }],
        q: { fpy: 94.1, def: 5.9, rew: 3, ins: [2.0, 4.4, 7.9, 6.2, null, null, null, null], types: [['Cacat las (porositas)', 12], ['Dimensi deck di luar toleransi', 8], ['Distorsi pasca las', 6]], chk: [['Kerataan lantai deck', '≤ 3 mm', '2.1 mm', 1], ['Diagonal frame', '≤ 4 mm', '5.2 mm', 0], ['Uji las UT', 'Tanpa retak', 'Lulus', 1]] },
        units: [U('wait', null, '-', '-'), U('wait', null, '-', '-')],
    },
    {
        id: 'CC-12', name: 'Car Carrier Tri-Axle CC-12', cust: 'PT Garda Otomotif', qty: 3, due: 6, pic: 'Dewi Lestari',
        prog: [100, 100, 100, 100, 100, 90, 60, 15],
        inc: [{ d: -8, p: 5, t: 'Kebocoran bahan kimia', s: 'Tinggi', n: 'Tumpahan thinner di booth Painting. Area diisolasi, tanpa korban.' }, { d: -22, p: 4, t: 'Nyaris kecelakaan', s: 'Rendah', n: 'Kabel crane terkelupas ditemukan saat pengecekan harian.' }, { d: -27, p: 6, t: 'Luka ringan', s: 'Rendah', n: 'Sengatan listrik ringan saat pengujian wiring.' }],
        q: { fpy: 97.5, def: 2.5, rew: 2, ins: [1.0, 1.6, 2.0, 2.8, 2.1, 3.9, 1.8, 2.2], types: [['Cat tidak merata', 6], ['Baut kurang torsi', 4], ['Cacat las (porositas)', 2]], chk: [['Run-out axle', '≤ 0.05 mm', '0.04 mm', 1], ['Torsi baut roda', '350 Nm ±10', '352 Nm', 1], ['Ketebalan cat', '80–120 µm', '101 µm', 1]] },
        units: [U('sched', 7, '08:30', 'Driver B. Saputra'), U('sched', 7, '08:30', 'Driver D. Kurniawan'), U('sched', 15, '10:00', 'Driver B. Saputra')],
    },
    {
        id: 'CC-4', name: 'Car Carrier Tilt Deck CC-4', cust: 'PT Bumi Angkut Mandiri', qty: 2, due: 40, pic: 'Hendra Wijaya',
        prog: [55, 20, 0, 0, 0, 0, 0, 0], inc: [],
        q: { fpy: 99.0, def: 1.0, rew: 0, ins: [0.8, 1.5, null, null, null, null, null, null], types: [['Burr sisa potong', 2]], chk: [['Dimensi potong', '±1 mm', '0.6 mm', 1], ['Kerataan plat', '≤ 2 mm', '1.1 mm', 1]] },
        units: [U('wait', null, '-', '-'), U('wait', null, '-', '-')],
    },
];

export const ALLINC = () => PROJ.flatMap(p => p.inc.map(i => ({ ...i, pj: p, date: D(i.d) })));

export const currentProject = () => PROJ.find(p => p.id === location.hash.slice(1)) || PROJ[0];
