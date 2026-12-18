/**
 * PermohonanPreview.render(r) — render isi surat identik dengan lima formulir asli.
 * Pemanggil membungkusnya dengan <div class="paper">.
 */
(function (window) {
    'use strict';

    var LOGO = '<img src="/assets/logo-hamana-forms.png" alt="Hamana Works">';

    function esc(v) {
        return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }

    function tgl(v) {
        if (!v) return '';

        var p = String(v).slice(0, 10).split('-');
        if (p.length !== 3) return String(v);

        var d = new Date(+p[0], +p[1] - 1, +p[2]);
        return isNaN(d.getTime()) ? String(v) : d.toLocaleDateString(document.documentElement.lang, {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    }

    function row(label, value, cls) {
        return '<div class="rw' + (cls ? ' ' + cls : '') + '"><span class="lb">' + label + '</span><span class="cl">:</span>' +
            '<span class="v">' + esc(value || '') + '</span></div>';
    }

    function pairRow(label, v1, mid, v2) {
        return '<div class="rw p"><span class="lb">' + label + '</span><span class="cl">:</span>' +
            '<span class="v">' + esc(v1 || '') + '</span>' +
            '<span class="sm">' + mid + '</span>' +
            '<span class="v">' + esc(v2 || '') + '</span></div>';
    }

    function radio(label, on) {
        return '<span class="rdo"><span class="rdx' + (on ? ' on' : '') + '"></span>' + esc(label) + '</span>';
    }

    function logo() {
        return '<div class="hd">' + LOGO + '</div>';
    }

    function header(title) {
        return '<div class="hd">' + LOGO + '<h1>' + esc(title) + '</h1></div>';
    }

    function title(text) {
        return '<h1 class="tt">' + esc(text) + '</h1>';
    }

    function sigBox(png) {
        return '<div class="sig">' + (png ? '<img src="' + esc(png) + '" alt="TTD">' : '') + '</div>';
    }

    function parName(name) {
        return '<div class="par"><span>(</span><span class="v">' + esc(name || '') + '</span><span>)</span></div>';
    }

    function table(cols, head, rows, empty) {
        var body = rows || '<tr><td colspan="' + cols.length + '" style="text-align:center;color:#777">' + esc(empty || '-') + '</td></tr>';
        return '<table class="tb"><colgroup>' +
            cols.map(function (w) { return '<col style="width:' + w + '">'; }).join('') +
            '</colgroup><thead><tr>' +
            head.map(function (h) { return '<th>' + h + '</th>'; }).join('') +
            '</tr></thead><tbody>' + body + '</tbody></table>';
    }

    // ---- 1. Formulir Permintaan Cuti / Sakit (markup & CSS sama dengan form aslinya) ----
    function fVal(value, cls) {
        return '<input class="u' + (cls ? ' ' + cls : '') + '" value="' + esc(value) + '" readonly tabindex="-1">';
    }

    function fRow(label, value) {
        return '<div class="rw"><label>' + label + '</label><span>:</span>' + fVal(value) + '</div>';
    }

    function fPair(label, v1, mid, v2) {
        return '<div class="rw p"><label>' + label + '</label><span>:</span>' + fVal(v1) +
            '<label class="sm">' + mid + '</label>' + fVal(v2) + '</div>';
    }

    function fName(name) {
        return '<div class="par"><span>(</span><input class="u c" value="' + esc(name) + '" readonly tabindex="-1"><span>)</span></div>';
    }

    function fSig(png) {
        return png ? '<img src="' + esc(png) + '" alt="TTD" style="max-height:85px;max-width:180px;object-fit:contain">' : '';
    }

    function renderCuti(r) {
        var d = r.form_data || {};
        var k = d.karyawan || {};
        var jenis = Array.isArray(d.jenis) ? d.jenis.join(', ') : (d.jenis || '');
        var on = function (v) { return jenis.indexOf(v) >= 0; };

        return '<div class="pv ct">' +
            header(t('FORMULIR PERMINTAAN CUTI / SAKIT')) +
            '<div class="cb">' +
            '<label class="cbx"><input type="checkbox"' + (on('Cuti Fullday') ? ' checked' : '') + ' tabindex="-1">' + t('Cuti Fullday') + '</label>' +
            '<label class="cbx"><input type="checkbox"' + (on('Cuti Halfday') ? ' checked' : '') + ' tabindex="-1">' + t('Cuti Halfday') + '</label>' +
            '</div>' +
            fPair(t('Tanggal Cuti / Sakit'), tgl(d.tgl_mulai), t('Sampai'), tgl(d.tgl_sampai)) +
            fPair(t('Waktu'), d.waktu_mulai, t('Sampai'), d.waktu_sampai) +
            fRow(t('Tanggal Kembali Kerja'), tgl(d.tgl_kembali)) +
            fRow(t('Waktu'), d.waktu_kembali) +
            fRow(t('Untuk Keperluan'), t(d.keperluan)) +
            (d.keperluan === 'Lainnya' || d.keterangan_lain ? fRow(t('Keterangan'), d.keterangan_lain) : '') +
            (d.keperluan === 'Sakit' || d.surat
                ? '<div class="rd">' +
                  '<label class="rdo"><input type="radio"' + (d.surat === 'Sertakan surat dokter' ? ' checked' : '') + ' tabindex="-1">' + t('Sertakan surat dokter') + '</label>' +
                  '<label class="rdo"><input type="radio"' + (d.surat === 'Surat dokter menyusul' ? ' checked' : '') + ' tabindex="-1">' + t('Surat dokter menyusul') + '</label>' +
                  '</div>'
                : '') +
            '<p class="kt">' + t('Keterangan') + '</p>' +
            '<ol>' +
            '<li><span>1.</span><div><label>' + t('Selama menjalankan cuti / sakit saya beralamat di :') + '</label>' +
            '<textarea class="u" rows="2" readonly tabindex="-1">' + esc(d.alamat) + '</textarea></div></li>' +
            '<li><span>2.</span><p>' + t('Apabila dalam 5 (lima) hari sejak tanggal tersebut saya tidak kembali tanpa pemberitahuan dan alasan yang kuat, maka saya dianggap telah mengundurkan diri dari perusahaan.') + '</p></li>' +
            '</ol>' +
            '<div class="sg">' +
            '<div class="col">' +
            '<p class="ttl">' + t('Diketahui / disetujui :') + '<br>' + t('Kepala Unit / Bagian') + '</p>' +
            '<div class="sigx" aria-hidden="true">' + fSig(r.signature_approver) + '</div>' +
            fName(d.atasan_nama || (r.ap && r.ap.n)) +
            fRow(t('Tanggal'), tgl(d.atasan_tanggal)) +
            '</div>' +
            '<div class="col">' +
            fRow(t('Nama'), k.nama || r.nama) +
            fRow(t('Bagian'), k.bagian || d.bagian) +
            fRow('NIK', k.nik || r.nik) +
            '<div class="sigw"><div class="sigb ok">' + fSig(r.signature_applicant) + '</div></div>' +
            fName(d.nama_jelas || r.nama) +
            fRow(t('Tanggal'), tgl(d.tanggal_ttd || r.tgl)) +
            '</div>' +
            '</div></div>';
    }

    // ---- 2. Surat Izin Keluar Kantor ----
    function renderKeluar(r) {
        var d = r.form_data || {};

        return '<div class="pv kk">' +
            logo() +
            title(t('SURAT IZIN KELUAR KANTOR')) +
            '<p class="jus">' + t('Yang bertanda tangan di bawah ini, dengan ini memberikan izin kepada tersebut karyawan yang namanya tertera di bawah ini untuk izin keluar kantor pada jam kerja:') + '</p>' +
            row(t('Nama Karyawan'), r.nama) +
            row(t('Jabatan'), r.jabatan) +
            row(t('Hari/Tanggal'), tgl(d.tanggal)) +
            pairRow(t('Jam Keluar /Masuk'), d.jam_keluar, '/', d.jam_masuk) +
            row(t('Tujuan'), d.tujuan) +
            row(t('Kendaraan yang Digunakan'), t(d.kendaraan)) +
            '<div class="sg">' +
            '<div class="col"><p class="cap">' + t('Karyawan,') + '</p>' + sigBox(r.signature_applicant) + parName(d.nama_jelas || r.nama) + '<p class="cap">' + t('Pemohon Izin') + '</p></div>' +
            '<div class="col"><p class="cap">' + t('Atasan Langsung,') + '</p>' + sigBox(r.signature_approver) + parName(d.atasan_nama || (r.ap && r.ap.n)) + '<p class="cap">' + t('Pemberi Izin') + '</p></div>' +
            '</div></div>';
    }

    // ---- 3. Form Izin Dinas Dalam Kota ----
    function renderDinasDalam(r) {
        var d = r.form_data || {};
        var k = d.karyawan || {};
        var baris = Array.isArray(d.baris) ? d.baris : [];
        var rows = '';

        for (var i = 0; i < Math.max(5, baris.length); i++) {
            var b = baris[i] || {};
            rows += '<tr><td>' + esc(tgl(b.tanggal)) + '</td>' +
                '<td>' + esc(b.dari || '') + '</td>' +
                '<td>' + esc(b.selesai || '') + '</td>' +
                '<td>' + esc(b.tujuan || '') + '</td>' +
                '<td>' + esc(b.langsung || '') + '</td>' +
                '<td>' + esc(b.kembali || '') + '</td></tr>';
        }

        return '<div class="pv dk dd"><div class="frm">' +
            logo() +
            title(t('FORM IZIN DINAS DALAM KOTA')) +
            '<div class="ib">' +
            row(t('Nama'), k.nama || r.nama) +
            row('NPK', k.npk || r.nik) +
            row(t('Jabatan'), k.jabatan || r.jabatan) +
            row(t('Dept/ Bag'), k.dept || '') +
            '</div>' +
            table(
                ['112px', '68px', '68px', 'auto', '96px', '96px'],
                [t('Hari/<br>Tanggal'), t('Dari<br>Jam'), t('Selesai<br>Jam'), t('Tujuan'), t('Langsung dr<br>Rumah (Ya/ Tdk)'), t('Kembali ke<br>Kantor ( Ya/ Tdk )')],
                rows,
                ''
            ) +
            '<p class="kv"><b>' + t('Kendaraan yang digunakan :') + '</b> <span class="kbox">' + esc(t(d.kendaraan || '')) + '</span> <i>' + t('(pilih salah satu)') + '</i></p>' +
            '<div class="kt2"><b>' + t('Keterangan :') + '</b><ul>' +
            '<li>' + t('Untuk tugas rutin atau tugas luar kota > 3 kali dalam seminggu, maka formulir harus diserahkan ke Departemen HRD pada hari terakhir ybs bertugas di minggu tersebut.') + '</li>' +
            '<li>' + t('Untuk tugas-tugas luar insidental, formulir harus diserahkan pada hari itu juga/keesokan harinya.') + '</li>' +
            '<li>' + t('Formulir tugas luar dianggap tidak sah apabila tidak ada persetujuan dari atasan langsung/ pemberi tugas') + '</li>' +
            '</ul></div>' +
            '<div class="sg2">' +
            '<div class="col"><p class="by">' + t('Dibuat oleh,') + '</p>' + sigBox(r.signature_applicant) + '<div class="ul">' + esc(d.nama_jelas || r.nama || '') + '</div></div>' +
            '<div class="col dd-approved"><p class="by">' + t('Disetujui oleh,') + '</p>' + sigBox(r.signature_approver) + '<div class="ul">' + esc(d.atasan_nama || (r.ap && r.ap.n) || '') + '</div></div>' +
            '</div></div></div>';
    }

    // ---- 4. Surat Perintah Tugas (Dinas Luar Kota) ----
    function renderDinasLuar(r) {
        var d = r.form_data || {};
        var itinerary = Array.isArray(d.itinerary) ? d.itinerary : [];
        var transportasi = Array.isArray(d.transportasi) ? d.transportasi : [];
        var lokasi = Array.isArray(d.lokasi) ? d.lokasi : [];

        var itRows = '';
        for (var i = 0; i < Math.max(3, itinerary.length); i++) {
            var it = itinerary[i] || {};
            itRows += '<tr><td class="n">' + (i + 1) + '</td>' +
                '<td>' + esc(it.tempat || '') + '</td>' +
                '<td>' + esc(tgl(it.tanggal)) + (it.jam ? ', ' + esc(it.jam) : '') + '</td>' +
                '<td>' + esc(it.keperluan || '') + '</td></tr>';
        }

        var tpRows = '';
        for (var j = 0; j < Math.max(2, transportasi.length); j++) {
            var tp = transportasi[j] || {};
            tpRows += '<tr><td class="n">' + (j + 1) + '</td><td>' + esc(tp.transportasi || '') +
                '</td><td>' + esc(tp.pergi || '') + '</td><td>' + esc(tp.pulang || '') + '</td></tr>';
        }

        var lkRows = '';
        for (var k = 0; k < Math.max(2, lokasi.length); k++) {
            var lk = lokasi[k] || {};
            lkRows += '<tr><td class="n">' + (k + 1) + '</td><td>' + esc(lk.lokasi || '') +
                '</td><td>' + esc(lk.estimasi_jarak || '') + '</td><td>' + esc(lk.total_jarak || '') + '</td></tr>';
        }

        return '<div class="pv dk dl"><div class="frm">' +
            logo() +
            title(t('SURAT PERINTAH TUGAS')) +
            '<p class="no"><b>' + t('NO :') + '</b> <span class="ln2">' + esc(d.nomor || '') + '</span></p>' +
            '<p class="jus">' + t('Kami yang bertanda tangan di bawah ini, Direksi/General Manager/Kepala Departemen/Product Manager/Kepala Bagian/Area Manager PT. Hamana Works Indonesia, menerangkan bahwa :') + '</p>' +
            '<div class="nj">' + row(t('Nama'), r.nama) + row(t('Jabatan'), r.jabatan) + '</div>' +
            '<p class="jus">' + t('Untuk melaksanakan Tugas Perjalanan Dinas Dalam Negeri/Luar Negeri') + '</p>' +
            '<p class="sh">' + t('Detail Acara (Itinerary):') + '</p>' +
            table(['36px', 'auto', '184px', 'auto'], [t('No.'), t('Tempat yang dikunjungi'), t('Hari, Tanggal dan Waktu keberangkatan'), t('Keperluan')], itRows) +
            '<p class="jus">' + t('Demikian Surat Perintah Tugas ini dibuat untuk dipergunakan sebagaimana mestinya.') + '</p>' +
            '<p class="jus">' + t('Atas perhatian dan kerjasamanya, kami mengucapkan terima kasih.') + '</p>' +
            '<p class="tg">' + t('Tegal,') + ' <span class="ln2">' + esc(tgl(d.tanggal || r.tgl)) + '</span></p>' +
            '<div class="sg">' +
            '<div class="col"><p class="cap">' + t('Pemberi Tugas,') + '</p>' + sigBox(r.signature_approver) + parName(d.pemberi_nama || (r.ap && r.ap.n)) + '</div>' +
            '<div class="col"><p class="cap">' + t('Penerima Tugas,') + '</p>' + sigBox(r.signature_applicant) + parName(d.penerima_nama || r.nama) + '</div>' +
            '</div>' +
            '<p class="sh">' + t('Detail Transportasi:') + '</p>' +
            table(['36px', 'auto', 'auto', 'auto'], [t('No.'), t('Transportasi'), t('Pergi'), t('Pulang')], tpRows) +
            table(['36px', 'auto', 'auto', 'auto'], [t('No.'), t('Lokasi'), t('Estimasi Jarak'), t('Total Jarak Tempuh')], lkRows) +
            '</div></div>';
    }

    // ---- 5. Form Absensi ----
    function renderAbsensi(r) {
        var d = r.form_data || {};
        var jenis = d.jenis;

        return '<div class="pv dk fa"><div class="frm">' +
            header(t('FORM ABSENSI')) +
            '<div class="ib"><p>' + t('PILIH SALAH SATU BILA :') + '</p>' +
            radio(t('1. CUTI HAID (KHUSUS KARYAWATI)'), jenis === 'cuti_haid') +
            radio(t('2. MESIN ABSENSI ERROR'), jenis === 'mesin_error') +
            radio(t('3. TIDAK ABSEN / LUPA ABSEN'), jenis === 'lupa_absen') +
            '</div>' +
            row(t('NAMA'), r.nama) +
            row(t('DIVISI'), d.divisi) +
            row(t('POSISI'), d.posisi) +
            row(t('TANGGAL'), tgl(d.tanggal)) +
            row(t('JAM'), d.jam) +
            row(t('ALASAN'), d.alasan, 'top') +
            '<div class="sg2">' +
            '<div class="col"><p class="cap">' + t('Diajukan oleh,') + '</p>' + sigBox(r.signature_applicant) + '<div class="ul">' + esc(d.pengaju_nama || r.nama || '') + '</div></div>' +
            '<div class="col r"><p class="cap">' + t('Disetujui oleh,') + '<br>' + t('Kepala Bagian') + '</p>' + sigBox(r.signature_approver) + '<div class="ul">' + esc((r.ap && r.ap.n) || '') + '</div></div>' +
            '</div></div></div>';
    }

    // ---- 6. Formulir Resign & Pemberitahuan Tidak Memperpanjang Kontrak ----
    function noticeStatus(from, to) {
        if (!from || !to) return { text: '---', bad: false };

        var days = (Date.parse(String(to).slice(0, 10) + 'T00:00:00Z') - Date.parse(String(from).slice(0, 10) + 'T00:00:00Z')) / 86400000;

        if (isNaN(days)) return { text: '---', bad: false };

        return days >= 30
            ? { text: t('One Month Notice'), bad: false }
            : { text: t('Tidak One Month Notice'), bad: true };
    }

    function outRow(label, value, cls) {
        return '<div class="rw' + (cls ? ' ' + cls : '') + '"><label>' + esc(label) + '</label><span>:</span>' +
            '<span class="v' + (cls === 'top' ? ' ta' : '') + '">' + esc(value || '') + '</span></div>';
    }

    function outPair(a, b) {
        return '<div class="g2">' + a + b + '</div>';
    }

    function section(title) {
        return '<h2 class="sh">' + esc(title) + '</h2>';
    }

    function statusRow(st) {
        return '<div class="rw stat' + (st.bad ? ' bad' : '') + '"><label>' + t('Status') + '</label><span>:</span>' +
            '<span class="v">' + esc(st.text) + '</span></div>';
    }

    function inventaris(d) {
        var list = ['ID Card', 'Kartu asuransi', 'Laptop / HP kantor', 'Kasbon lunas', 'Seragam', 'Akses sistem / absen'];
        var checked = Array.isArray(d.inventaris) ? d.inventaris : [];

        return '<div class="inv">' + list.map(function (label) {
            return '<span><span class="ck' + (checked.indexOf(label) !== -1 ? ' on' : '') + '"></span>' + t(label) + '</span>';
        }).join('') + '</div>';
    }

    function signCol(cap, png, name, date) {
        return '<div class="col"><p class="cap">' + esc(cap) + '</p>' +
            '<div class="sigbox' + (png ? ' has' : '') + '">' + (png ? '<img src="' + esc(png) + '" alt="TTD">' : '') + '</div>' +
            '<div class="v nm">' + esc(name || '') + '</div>' +
            '<div class="v dt">' + esc(tgl(date)) + '</div></div>';
    }

    function renderResign(r) {
        var d = r.form_data || {};
        var k = d.karyawan || {};
        var st = noticeStatus(d.tgl_pengajuan, d.tgl_efektif);

        return '<div class="pv rk">' +
            header(t('FORMULIR PENGAJUAN RESIGN')) +
            section(t('DATA KARYAWAN')) +
            outPair(
                outRow(t('Nama'), d.nama || k.nama || r.nama) +
                outRow('NIK', d.nik || k.nik || r.nik) +
                outRow(t('Jabatan'), d.jabatan || r.jabatan) +
                outRow(t('Tanggal Masuk'), tgl(d.tanggal_masuk)),
                outRow(t('Departemen'), d.departemen) +
                outRow(t('Divisi'), d.divisi) +
                outRow(t('No. HP'), d.no_hp) +
                outRow(t('Email'), d.email)
            ) +
            section(t('PENGUNDURAN DIRI')) +
            outPair(
                outRow(t('Tgl. Pengajuan'), tgl(d.tgl_pengajuan)),
                outRow(t('Tgl. Efektif'), tgl(d.tgl_efektif))
            ) +
            statusRow(st) +
            outRow(t('Alasan'), d.alasan) +
            outRow(t('Keterangan'), d.keterangan, 'top') +
            section(t('SERAH TERIMA INVENTARIS')) +
            inventaris(d) +
            '<p class="stmt">' + t('Pengunduran diri ini saya ajukan atas kemauan sendiri, paling lambat 30 hari sebelum tanggal efektif. Saya akan menyelesaikan serah terima pekerjaan dan menjaga kerahasiaan data perusahaan.') + '</p>' +
            '<div class="sg3">' +
            signCol(t('Pemohon'), r.signature_applicant, d.nama_pemohon || r.nama, d.tgl_ttd_pemohon) +
            signCol(t('Atasan / Kepala Unit'), r.signature_approver, d.nama_atasan || (r.ap && r.ap.n), d.tgl_ttd_atasan) +
            signCol(t('HRD'), null, d.nama_hrd || (r.hrd && r.hrd.n), d.tgl_ttd_hrd) +
            '</div></div>';
    }

    function renderKontrak(r) {
        var d = r.form_data || {};
        var k = d.karyawan || {};
        var st = noticeStatus(d.tgl_surat, d.hari_terakhir);

        return '<div class="pv rk">' +
            header(t('PEMBERITAHUAN TIDAK MEMPERPANJANG KONTRAK')) +
            section(t('DATA KARYAWAN')) +
            outPair(
                outRow(t('Nama'), d.nama || k.nama || r.nama) +
                outRow('NIK', d.nik || k.nik || r.nik) +
                outRow(t('Jabatan'), d.jabatan || r.jabatan) +
                outRow(t('Tanggal Masuk'), tgl(d.tanggal_masuk)),
                outRow(t('Departemen'), d.departemen) +
                outRow(t('Divisi'), d.divisi) +
                outRow(t('No. HP'), d.no_hp) +
                outRow(t('Email'), d.email)
            ) +
            section(t('INFORMASI KONTRAK')) +
            outPair(
                outRow(t('Mulai Kontrak'), tgl(d.mulai_kontrak || d.tanggal_masuk)) +
                outRow(t('Tgl. Pengajuan'), tgl(d.tgl_surat)),
                outRow(t('Akhir Kontrak'), tgl(d.akhir_kontrak)) +
                outRow(t('Tgl. Efektif'), tgl(d.hari_terakhir))
            ) +
            statusRow(st) +
            outRow(t('Alasan'), d.alasan) +
            outRow(t('Keterangan'), d.keterangan, 'top') +
            section(t('SERAH TERIMA INVENTARIS')) +
            inventaris(d) +
            '<p class="stmt">' + t('Dengan ini perusahaan memberitahukan bahwa kontrak kerja Saudara tidak akan diperpanjang setelah berakhir pada tanggal di atas. Saudara diminta menyelesaikan serah terima pekerjaan dan mengembalikan inventaris perusahaan sebelum hari terakhir bekerja. Hak-hak Saudara akan diselesaikan sesuai ketentuan yang berlaku.') + '</p>' +
            '<div class="sg3">' +
            signCol(t('HRD'), null, d.nama_hrd || (r.hrd && r.hrd.n), d.tgl_ttd_hrd) +
            signCol(t('Atasan / Kepala Unit'), r.signature_approver, d.nama_atasan || (r.ap && r.ap.n), d.tgl_ttd_atasan) +
            signCol(t('Karyawan (mengetahui)'), r.signature_applicant, d.nama_karyawan || r.nama, d.tgl_ttd_karyawan) +
            '</div></div>';
    }

    function render(r) {
        switch (r.form_type) {
            case 'permohonan-resign':
                return renderResign(r);
            case 'permohonan-tidak-memperpanjang-kontrak':
                return renderKontrak(r);
            case 'izin-cuti-atau-sakit':
                return renderCuti(r);
            case 'izin-keluar-kantor':
                return renderKeluar(r);
            case 'izin-dinas-dalam-kota':
                return renderDinasDalam(r);
            case 'izin-dinas-luar-kota':
                return renderDinasLuar(r);
            case 'form-absensi':
                return renderAbsensi(r);
            default:
                return '<div class="pv"><p>' + t('Jenis form tidak diketahui.') + '</p></div>';
        }
    }

    window.PermohonanPreview = { render: render };

})(window);
