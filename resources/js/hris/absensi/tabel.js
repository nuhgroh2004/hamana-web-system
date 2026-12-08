/* Absensi: renderer tab. */
(function (HB) {
    HB.render = HB.render || {};
    /* ---------- tab tabel ---------- */
    let dataTabel = [];
    let tbodyTabel;
    const initializedTables = new WeakSet();

    function detailHtml(e) {
        const baris = (e.attendance || [])
            .map(function (a, ai) {
                const s = HB.statusAbsensi(a);
                const depan = HB.masaDepan(a);
                let cls = s && s.libur ? 'det is-libur' : 'det';
                if (depan) cls += ' is-depan';
                return `
                    <tr class="${cls}" data-ai="${ai}" data-nik="${HB.esc(e.nik)}" data-nama="${HB.esc(e.nama)}" data-tanggal="${HB.isoTanggal(a.tanggal) || ''}" title="${depan ? 'Tanggal belum tiba' : ''}">
                        <td>${HB.esc(a.tanggal)}</td>
                        <td>${HB.esc(a.jam_masuk ?? '—')}</td>
                        <td>${HB.badge(a.status_masuk, HB.jenisMasuk(a.status_masuk))}</td>
                        <td>${HB.esc(a.jam_keluar ?? '—')}</td>
                        <td>${HB.badge(a.status_keluar, HB.jenisKeluar(a.status_keluar))}</td>
                        <td>${s ? HB.badge(s.teks, s.jenis) : HB.badge(null)}</td>
                        <td>${HB.badgeKet(a.keterangan)}</td>
                    </tr>`;
            })
            .join('');

        return (
            '<div class="detail-inner"><table><thead><tr>' +
            '<th>Tanggal</th><th>Jam masuk</th><th>Status masuk</th>' +
            '<th>Jam keluar</th><th>Status keluar</th><th>Status absensi</th><th>Keterangan</th>' +
            '</tr></thead><tbody>' +
            (baris || '<tr><td colspan="7" class="b-none">Belum ada data kehadiran.</td></tr>') +
            '</tbody></table></div>'
        );
    }

    function isiDetail(i) {
        const d = document.getElementById('d' + i);
        if (!d || d.dataset.terisi === '1') return d;
        const e = dataTabel[i];
        if (!e) return d;
        d.querySelector('td').innerHTML = detailHtml(e);
        d.dataset.terisi = '1';
        return d;
    }

    function aturBaris(i, buka) {
        const d = isiDetail(i);
        if (!d) return;
        d.hidden = !buka;
        const tr = tbodyTabel?.querySelector('tr.emp[data-i="' + i + '"]');
        if (tr) {
            tr.classList.toggle('open', buka);
            tr.setAttribute('aria-expanded', String(buka));
        }
    }

    function toggle(i) {
        const d = document.getElementById('d' + i);
        if (!d) return;
        aturBaris(i, !!d.hidden);
    }

    HB.render.tabel = function (data) {
        if (!tbodyTabel) {
            dataTabel = data || [];
            return;
        }

        // Pertahankan baris yang sedang terbuka setelah data dimuat ulang.
        const buka = [...tbodyTabel.querySelectorAll('tr.emp[aria-expanded="true"]')]
            .map((tr) => dataTabel[+tr.dataset.i]?.nik)
            .filter(Boolean);

        dataTabel = data || [];

        if (!dataTabel.length) {
            tbodyTabel.innerHTML = '<tr><td colspan="7" class="b-none">Tidak ada karyawan yang cocok.</td></tr>';
            return;
        }

        tbodyTabel.innerHTML = dataTabel
            .map(function (e, i) {
                const h = HB.hitung(e);
                return `
                    <tr class="emp" data-i="${i}" tabindex="0" role="button" aria-expanded="false">
                        <td>${HB.esc(e.nik)}</td>
                        <td><span class="chev">▸</span>${HB.esc(e.nama)}</td>
                        <td class="div-tag">${HB.esc(e._div)}</td>
                        <td class="num">${h.berangkat}</td>
                        <td class="num">${h.terlambat}</td>
                        <td class="num">${h.tidak}</td>
                        <td class="num">${h.libur}</td>
                    </tr>
                    <tr class="detail" id="d${i}" data-i="${i}" hidden>
                        <td colspan="7"></td>
                    </tr>`;
            })
            .join('');

        if (buka.length) {
            tbodyTabel.querySelectorAll('tr.emp').forEach(function (tr) {
                if (buka.includes(dataTabel[+tr.dataset.i]?.nik)) aturBaris(+tr.dataset.i, true);
            });
        }
    };

    function pasangEvent() {
        tbodyTabel = HB.$('isi');
        if (!tbodyTabel || initializedTables.has(tbodyTabel)) return;
        initializedTables.add(tbodyTabel);

        tbodyTabel.addEventListener('click', function (ev) {
            const tr = ev.target.closest('tr.emp');
            if (tr) toggle(+tr.dataset.i);
        });

        tbodyTabel.addEventListener('keydown', function (ev) {
            if (ev.key !== 'Enter' && ev.key !== ' ') return;
            const tr = ev.target.closest('tr.emp');
            if (!tr) return;
            ev.preventDefault();
            toggle(+tr.dataset.i);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasangEvent, { once: true });
    } else {
        pasangEvent();
    }

    document.addEventListener('livewire:navigated', pasangEvent);

})(window.HB || (window.HB = {}));
