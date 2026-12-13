# Arah Desain: hamana-web-system

Dokumen ini adalah sumber arah desain untuk skill antislop di proyek ini. Isinya menjelaskan tampilan yang sudah dipakai seluruh modul, bukan keinginan baru. Saat membangun halaman, ikuti dokumen ini sebagai data; jangan menanyakan `DESIGN.md` lain ke user.

## Identitas

Aplikasi HRIS/payroll internal yang padat data. Tampilan mengikuti pola halaman administratif bergaya GitHub: tenang, rapi, dan langsung terbaca. Bukan landing page, tidak ada hero, testimoni, harga, atau animasi dekoratif. Fokusnya formulir, filter, tabel, dan aksi yang jelas.

## Dials

| Dial | Nilai | Alasan |
| --- | --- | --- |
| ENERGY | 2 | Cukup hidup lewat satu aksen hijau dan tipografi yang tegas, tanpa warna ramai. |
| RHYTHM | 2 | Kartu berukuran sesuai isinya (form, import, tabel), bukan blok seragam. |
| MOTION | 1 | Hanya transisi state 0.15s (hover, fokus, buka dropdown). Tidak ada animasi masuk. |

## Palet

Token didefinisikan per modul di `resources/css/**/style.css` dengan nilai yang sama.

| Token | Light | Dark | Dipakai untuk |
| --- | --- | --- | --- |
| `--bg` | `#ffffff` | `#0d1117` | latar halaman dan kartu |
| `--bg2` | `#f6f8fa` | `#151b23` | header kartu, tombol sekunder, header tabel |
| `--fg` | `#1f2328` | `#f0f6fc` | teks utama |
| `--mute` | `#59636e` | `#9198a1` | deskripsi, label kolom, keterangan |
| `--bd` | `#d1d9e0` | `#3d444d` | garis, border kartu dan input |
| `--hov` | `#eff2f5` | `#262c36` | hover tombol sekunder dan baris |
| `--blue` | `#0969da` | `#4493f8` | tautan, fokus input, aksen sekunder |
| `--green` | `#1f883d` | `#238636` | aksi utama (Simpan, Import) |
| `--err` | `#cf222e` | `#ff7b72` | hapus, pesan galat |

Aturan warna: satu aksen utama (hijau) untuk aksi positif, biru hanya untuk tautan/fokus, merah hanya untuk hapus/galat. Jangan menambah warna merek lain, gradien, atau glow.

## Tipografi

- Font sistem: `-apple-system, "Segoe UI", Helvetica, Arial, sans-serif`, ukuran dasar 14px, line-height 1.5.
- Judul halaman `h1`: 28px, weight 400, padding bawah 12px, garis bawah 1px `--bd`. Di layar ≤760px menjadi 22px.
- Deskripsi halaman `.ds`: 14px, warna `--mute`, margin atas 12px.
- Judul kartu `h2`: 18px, weight 600. Deskripsi kartu 14px `--mute`.
- Header tabel: 12px, uppercase, letter-spacing 0.04em, weight 600, warna `--mute`.
- Angka uang dan tanggal memakai format Indonesia (`1.234.567,89`, `dd/mm/yyyy`), bukan format Inggris.

## Tata Letak

- Kontainer `.pg`: `max-width` 1100–1280px, `margin: 0 auto`, padding `24px 20px`, flex kolom dengan `gap: 20px` (mobile 16px).
- Halaman dengan judul memakai `.pg-head` berisi `h1` dan `.ds`.
- Kartu `.box`: border 1px `--bd`, radius 6px, latar `--bg`.
- Header kartu `.hd`: latar `--bg2`, padding 12–16px, garis bawah `--bd`; boleh berisi judul + deskripsi + satu aksi di kanan.
- Isi kartu `.bd`: padding 16px, flex/grid kolom dengan gap 16px.
- Grid formulir memakai `.fr` + `.f1`/`.f2`/`.f3`; kolom memakai `minmax(0, ...)` agar tidak meluber.
- Tabel berada di `.tw` (overflow horizontal). Baris memakai border atas `--bd`; sel padding 12px 14px.
- Di layar ≤760px tabel berubah menjadi kartu per baris (thead disembunyikan, `td` memakai `data-l` sebagai label). Jangan membuat tabel yang hanya mengecil.

## Komponen Rumah

Pakai ulang, jangan membuat varian baru:

- `.fld` untuk input/select/textarea; tinggi 34px (38px mobile); fokus `border-color: --blue` + ring 1px.
- `.btn` tombol sekunder; `.btn.go` tombol utama hijau; `.btn.bl` tombol bergaris biru untuk unduh.
- `.ib` tombol ikon 30×30 untuk aksi baris (edit/hapus).
- `.cb` combobox dengan pencarian untuk memilih karyawan; jangan memakai `<select>` biasa untuk daftar panjang.
- `.tp` badge tipe (Work Day biru, Holiday merah).
- `.empty` untuk keadaan kosong, selalu menjelaskan apa yang kosong dan langkah berikutnya.
- `.er` pesan galat per field; field bermasalah diberi class `.bad`.
- `x-master-komponen::icon` untuk semua ikon; nama ikon dari Bootstrap Icons (`pencil`, `trash-can`, `download`, `upload`, `save`, `plus-lg`, `down`, `x-lg`, `check`, `minus`, `undo`).
- `window.Alert.confirm`, `window.Alert.success`, `window.Alert.error` untuk konfirmasi dan notifikasi. Jangan memakai `alert()` atau `confirm()` bawaan browser.

## Interaksi

- Aksi yang mengubah data (Simpan, Simpan Perubahan, Import, Hapus) selalu minta konfirmasi lebih dulu, lalu tombol disabled selama proses.
- Setelah simpan/import, muat ulang data dari server dan tampilkan notifikasi sukses.
- Data awal halaman dirender server lewat `@json` di blade. Jangan melakukan fetch ulang saat halaman pertama tampil.
- Filter dan pencarian bekerja pada data yang sudah dirender, tanpa jeda kosong.
- Semua kontrol bisa dijangkau keyboard, punya fokus terlihat, label, dan status disabled yang jelas.

## Bahasa

- Seluruh teks UI berbahasa Indonesia, sapaan netral, tanpa kata pemasaran.
- Judul halaman: Kapital Di Awal Kata ("Data Lembur", "Aturan Potongan BPJS").
- Label field: 1–2 kata ("Tanggal", "Jam Masuk", "Pilih Karyawan").
- Tombol: kata kerja langsung ("Simpan", "Import", "Download Template", "Export Rekap Rupiah").
- Deskripsi singkat menjelaskan isi dan cara pakai, bukan menjual fitur.
- Jangan memakai em dash, buzzword, atau angka palsu.

## Verifikasi

Sebelum menyerahkan pekerjaan UI:

1. `npm run build` setelah mengubah CSS/JS di `resources/css` atau `resources/js`.
2. `php artisan view:clear` setelah mengubah blade.
3. `php artisan test` dan `vendor\bin\pint --test` bila menyentuh PHP.
4. Cek tampilan pada lebar desktop dan ≤760px; pastikan tidak ada overflow.
5. Laporan Delivery Gate ringkas: maksimal 3 baris berisi perubahan, PASS aturan yang tersentuh, dan risiko.
