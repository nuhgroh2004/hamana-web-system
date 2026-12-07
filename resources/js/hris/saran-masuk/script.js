const initializedRoots = new WeakSet();

function initSaranMasuk() {
    const root = document.getElementById('saran-masuk');

    if (!root || initializedRoots.has(root)) {
        return;
    }

    initializedRoots.add(root);

    (function () {
        // Data contoh (ganti dengan data dari server). Tiap lampiran: [jenis "pdf"/"img", nama, ukuran byte, url]
        var DP = 'saran-dummy.pdf',
            DI = 'saran-dummy.png';

        function F(t, n, s) {
            return { t: t, n: n, s: s, u: t === 'pdf' ? DP : DI };
        }

        var all = [
            [
                '1026.29.01.04',
                'Budi Santoso',
                'Mohon ruang istirahat karyawan shift malam ditambah AC dan kursi yang lebih nyaman.\nSaat ini ruangan terlalu panas dan sempit ketika jam pergantian shift.',
                [F('img', 'ruang-istirahat-1.jpg', 1240000), F('img', 'ruang-istirahat-2.jpg', 980000), F('pdf', 'usulan-fasilitas.pdf', 420000)],
                '13 Nov 2026, 08:42',
            ],
            [
                '1026.29.01.05',
                'Siti Rahmawati',
                'Proses pengajuan cuti sebaiknya bisa dilakukan lewat aplikasi agar lebih cepat.',
                [],
                '12 Nov 2026, 16:05',
            ],
            [
                '1027.30.02.11',
                'Andi Pratama',
                'Jalur keluar masuk kendaraan di area parkir belakang perlu diberi marka dan rambu agar tidak saling berpapasan.',
                [F('img', 'area-parkir.png', 2100000)],
                '12 Nov 2026, 10:21',
            ],
            [
                '1026.29.03.02',
                'Dewi Lestari',
                'Terima kasih atas pelatihan keselamatan kerja bulan lalu, sangat bermanfaat. Semoga bisa diadakan rutin tiap kuartal.',
                [],
                '11 Nov 2026, 14:30',
            ],
            [
                '1028.31.01.07',
                'Rudi Hartono',
                'Kantin perlu menambah pilihan menu sehat dan harga yang lebih terjangkau.',
                [F('pdf', 'survei-menu-kantin.pdf', 610000), F('img', 'menu-1.jpg', 870000)],
                '11 Nov 2026, 09:12',
            ],
            [
                '1026.29.01.09',
                'Maya Anggraini',
                'Jadwal rapat mingguan sering molor. Mohon ditetapkan batas waktu dan agenda yang dibagikan sehari sebelumnya.',
                [],
                '10 Nov 2026, 17:48',
            ],
            [
                '1027.30.04.03',
                'Fajar Nugroho',
                'Terdapat kebocoran atap di gudang sisi timur. Mohon segera diperbaiki sebelum musim hujan.',
                [
                    F('img', 'atap-bocor-1.jpg', 1530000),
                    F('img', 'atap-bocor-2.jpg', 1470000),
                    F('img', 'atap-bocor-3.jpg', 1390000),
                    F('pdf', 'laporan-kerusakan.pdf', 530000),
                    F('img', 'denah-gudang.png', 720000),
                ],
                '10 Nov 2026, 08:03',
            ],
            [
                '1026.29.02.06',
                'Lina Marlina',
                'Mohon dipertimbangkan jam kerja fleksibel untuk karyawan administrasi.',
                [],
                '09 Nov 2026, 13:19',
            ],
            [
                '1028.31.02.01',
                'Hendra Wijaya',
                'Sistem absensi sering gagal membaca sidik jari pada pagi hari. Mohon dicek perangkatnya.',
                [F('img', 'layar-error.jpg', 640000)],
                '09 Nov 2026, 07:55',
            ],
            [
                '1026.29.01.12',
                'Rina Puspita',
                'Pengumuman internal sebaiknya dikirim lewat satu kanal saja supaya tidak ada informasi yang terlewat.',
                [],
                '06 Nov 2026, 15:40',
            ],
            [
                '1027.30.01.08',
                'Agus Setiawan',
                'Toilet lantai dua sering kehabisan sabun dan tisu. Mohon dilakukan pengecekan berkala.',
                [F('img', 'toilet-lt2.jpg', 1010000)],
                '05 Nov 2026, 11:27',
            ],
            [
                '1026.29.03.10',
                'Yuni Kartika',
                'Usulan program kesehatan: senam pagi bersama setiap Jumat dan pemeriksaan kesehatan berkala.',
                [F('pdf', 'proposal-program-sehat.pdf', 880000)],
                '04 Nov 2026, 09:00',
            ],
        ].map(function (r, i) {
            return { id: i, nik: r[0], nama: r[1], saran: r[2], files: r[3], tgl: r[4] };
        });
        var SIZE = 10,
            page = 1,
            $ = function (id) {
                return document.getElementById(id);
            },
            tb = $('tb');
        var PDF =
                '<svg class="i pdf" viewBox="0 0 16 16"><path d="M3.5 1.5h6l3 3v10h-9z"/><path d="M9.5 1.5v3h3M5.5 9h5M5.5 11.5h5"/></svg>',
            IMG =
                '<svg class="i img" viewBox="0 0 16 16"><rect x="2" y="2.5" width="12" height="11" rx="1.5"/><circle cx="6" cy="6.3" r="1.2"/><path d="M2.5 12l3.5-3.5 3 3 2-2 2.5 2.5"/></svg>',
            X = '<svg class="i" viewBox="0 0 16 16"><path d="M4 4l8 8M12 4l-8 8"/></svg>';

        function esc(v) {
            return String(v == null ? '' : v)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;');
        }

        function ic(f) {
            return f.t === 'pdf' ? PDF : IMG;
        }

        function sz(n) {
            return n < 1048576 ? Math.max(1, Math.round(n / 1024)) + ' KB' : (n / 1048576).toFixed(1) + ' MB';
        }

        var BLN = { Jan: '01', Feb: '02', Mar: '03', Apr: '04', Mei: '05', Jun: '06', Jul: '07', Agu: '08', Sep: '09', Okt: '10', Nov: '11', Des: '12' };

        function fmtWaktu(v) {
            var p = String(v || '').replace(',', '').split(/\s+/);
            var j = p.length > 3 ? p[3].split(':') : [];

            if (p.length < 4 || j.length < 2) {
                return String(v || '');
            }

            return ('0' + p[0]).slice(-2) + '-' + (BLN[p[1]] || p[1]) + '-' + p[2] + ' ' + ('0' + j[0]).slice(-2) + ':' + ('0' + j[1]).slice(-2);
        }

        function render() {
            var pages = Math.max(1, Math.ceil(all.length / SIZE));

            if (page > pages) {
                page = pages;
            }

            var from = (page - 1) * SIZE,
                rows = all.slice(from, from + SIZE);

            tb.innerHTML = rows
                .map(function (r) {
                    return (
                        '<tr data-id="' +
                        r.id +
                        '" tabindex="0" role="button" aria-label="Lihat detail saran dari ' +
                        esc(r.nama) +
                        '"><td class="nw">' +
                        esc(r.nik) +
                        '</td><td class="nw">' +
                        esc(r.nama) +
                        '</td><td class="nw wt">' +
                        esc(fmtWaktu(r.tgl)) +
                        '</td><td><div class="sx">' +
                        esc(r.saran.replace(/\n/g, ' ')) +
                        '</div></td><td><div class="at">' +
                        (r.files.length
                            ? r.files
                                  .slice(0, 5)
                                  .map(function (f) {
                                      return '<span title="' + esc(f.n) + '">' + ic(f) + '</span>';
                                  })
                                  .join('')
                            : '<span class="mu">-</span>') +
                        '</div></td></tr>'
                    );
                })
                .join('');
            $('empty').hidden = all.length > 0;
            $('cnt').textContent = all.length
                ? 'Menampilkan ' + (from + 1) + '–' + (from + rows.length) + ' dari ' + all.length + ' saran'
                : '0 saran';

            var h =
                    '<button type="button" data-p="' +
                    (page - 1) +
                    '"' +
                    (page <= 1 ? ' disabled' : '') +
                    '>Previous</button>',
                last = 0;

            for (var n = 1; n <= pages; n++) {
                if (!(n === 1 || n === pages || Math.abs(n - page) <= 1)) {
                    continue;
                }

                if (last && n - last > 1) {
                    h += '<span>…</span>';
                }

                h +=
                    '<button type="button" data-p="' +
                    n +
                    '"' +
                    (n === page ? ' class="on" aria-current="page"' : '') +
                    '>' +
                    n +
                    '</button>';
                last = n;
            }

            h +=
                '<button type="button" data-p="' +
                (page + 1) +
                '"' +
                (page >= pages ? ' disabled' : '') +
                '>Next</button>';
            $('pn').innerHTML = h;
        }

        $('pn').addEventListener('click', function (e) {
            var b = e.target.closest('[data-p]');

            if (b && !b.disabled) {
                page = +b.dataset.p;
                render();
            }
        });

        // ---- detail ----
        function detail(id, from) {
            var r = all.filter(function (x) {
                return x.id === id;
            })[0];

            if (!r) {
                return;
            }

            var ov = document.createElement('div');

            ov.className = 'md-ov';
            ov.innerHTML =
                '<div class="md" role="dialog" aria-modal="true" aria-label="Detail saran"><div class="mh"><span>Detail Saran</span><button type="button" class="mx" data-c aria-label="Tutup">' +
                X +
                '</button></div><div class="mb">' +
                '<dl class="dl"><dt>NIK</dt><dd>' +
                esc(r.nik) +
                '</dd><dt>Nama</dt><dd>' +
                esc(r.nama) +
                '</dd><dt>Tanggal</dt><dd>' +
                esc(r.tgl) +
                '</dd></dl>' +
                '<p class="lb">Saran</p><div class="sb">' +
                esc(r.saran) +
                '</div>' +
                '<p class="lb">Lampiran (' +
                r.files.length +
                ')</p>' +
                (r.files.length
                    ? r.files
                          .map(function (f) {
                              return (
                                  '<a class="al" href="' +
                                  esc(f.u) +
                                  '" target="_blank" rel="noopener">' +
                                  ic(f) +
                                  '<span class="n">' +
                                  esc(f.n) +
                                  '</span><span class="s">' +
                                  sz(f.s) +
                                  '</span></a>'
                              );
                          })
                          .join('')
                    : '<span class="mu">Tidak ada lampiran.</span>') +
                '</div><div class="mf"><button type="button" class="btn" data-c>Tutup</button></div></div>';
            root.appendChild(ov);
            document.body.style.overflow = 'hidden';
            ov.querySelector('.mf .btn').focus();

            function close() {
                ov.remove();
                document.body.style.overflow = '';
                document.removeEventListener('keydown', esk);

                if (from && from.focus) {
                    from.focus();
                }
            }

            function esk(e) {
                if (e.key === 'Escape') {
                    close();
                }
            }

            document.addEventListener('keydown', esk);
            ov.addEventListener('click', function (e) {
                if (e.target === ov || e.target.closest('[data-c]')) {
                    close();
                }
            });
            document.dispatchEvent(new CustomEvent('saran-lihat', { detail: r }));
        }

        tb.addEventListener('click', function (e) {
            var t = e.target.closest('tr[data-id]');

            if (t) {
                detail(+t.dataset.id, t);
            }
        });
        tb.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') {
                return;
            }

            var t = e.target.closest('tr[data-id]');

            if (t) {
                e.preventDefault();
                detail(+t.dataset.id, t);
            }
        });
        render();
    })();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSaranMasuk);
} else {
    initSaranMasuk();
}

document.addEventListener('livewire:navigated', initSaranMasuk);
