<?php

return [
    'groups' => [
        [
            'label' => 'HRIS Sistem',
            'items' => [
                ['label' => 'Dashboard', 'icon' => 'dash', 'slug' => 'dashboard', 'route' => 'dashboard'],
                ['label' => 'Profil', 'icon' => 'user', 'children' => [
                    ['label' => 'Data Pribadi', 'slug' => 'profil-data-pribadi'],
                    ['label' => 'Riwayat Pendidikan', 'slug' => 'profil-riwayat-pendidikan'],
                    ['label' => 'Anggota Keluarga', 'slug' => 'profil-anggota-keluarga'],
                    ['label' => 'Ciri Fisik', 'slug' => 'profil-ciri-fisik'],
                    ['label' => 'Kelola File', 'slug' => 'profil-kelola-file'],
                ]],
                ['label' => 'Permohonan', 'icon' => 'req', 'children' => [
                    ['label' => 'Permohonan Masuk', 'slug' => 'permohonan-masuk'],
                    ['label' => 'Permohonan Saya', 'slug' => 'permohonan-saya'],
                    ['label' => 'Izin Cuti atau Sakit', 'slug' => 'izin-cuti-atau-sakit'],
                    ['label' => 'Izin Keluar Kantor', 'slug' => 'izin-keluar-kantor'],
                    ['label' => 'Izin Dinas Dalam Kota', 'slug' => 'izin-dinas-dalam-kota'],
                    ['label' => 'Izin Dinas Luar Kota', 'slug' => 'izin-dinas-luar-kota'],
                    ['label' => 'Form Absensi', 'slug' => 'form-absensi'],
                ]],
                ['label' => 'Akses Semua Permohonan Masuk', 'icon' => 'inbox', 'slug' => 'permohonan-masuk-semua', 'sidebar' => false],
                ['label' => 'Data Pegawai', 'icon' => 'users', 'slug' => 'data-pegawai'],
                ['label' => 'Rekrutmen', 'icon' => 'brief', 'children' => [
                    ['label' => 'Pelamar Baru', 'slug' => 'rekrutmen-pelamar-baru'],
                    ['label' => 'Pelamar Diterima', 'slug' => 'rekrutmen-pelamar-diterima'],
                    ['label' => 'Talent Pool', 'slug' => 'rekrutmen-talent-pool'],
                    ['label' => 'Kirim Pesan', 'slug' => 'rekrutmen-kirim-pesan'],
                ]],
                ['label' => 'Absensi', 'icon' => 'clock', 'slug' => 'absensi'],
                ['label' => 'Input', 'icon' => 'edit', 'children' => [
                    ['label' => 'Cuti dan Sakit', 'slug' => 'input-cuti-dan-sakit'],
                    ['label' => 'Input Buku Hamana', 'slug' => 'input-buku-hamana'],
                ]],
                ['label' => 'Slip Gaji', 'icon' => 'money', 'slug' => 'slip-gaji'],
                ['label' => 'Buku Hamana', 'icon' => 'book', 'slug' => 'buku-hamana'],
                ['label' => 'Saran', 'icon' => 'msg', 'slug' => 'saran'],
                ['label' => 'Saran Masuk', 'icon' => 'inbox', 'slug' => 'saran-masuk'],
                ['label' => 'Dokumen Pegawai', 'icon' => 'folder', 'slug' => 'dokumen-pegawai'],
                ['label' => 'Data Admin', 'icon' => 'shield', 'children' => [
                    ['label' => 'List Admin', 'slug' => 'data-admin-list-admin'],
                    ['label' => 'Data Tingkat', 'slug' => 'data-admin-tingkat', 'view' => 'data-admin-data-tingkat'],
                    ['label' => 'Data Jabatan', 'slug' => 'data-admin-jabatan', 'view' => 'data-admin-data-jabatan'],
                    ['label' => 'Data Faskes BPJS', 'slug' => 'data-admin-faskes-bpjs', 'view' => 'data-admin-data-faskes-bpjs'],
                    ['label' => 'List Satpam', 'slug' => 'list-satpam'],
                ]],
                ['label' => 'Tanda Tangan', 'icon' => 'pen', 'slug' => 'tanda-tangan'],
                ['label' => 'Satpam', 'icon' => 'guard', 'slug' => 'page-satpam'],
            ],
        ],
        [
            'label' => 'Payroll Sistem',
            'separator' => true,
            'items' => [
                ['label' => 'Master Data', 'icon' => 'db', 'children' => [
                    ['label' => 'Data Pegawai', 'slug' => 'master-data-pegawai', 'view_path' => 'payroll.master-data.master-data-pegawai.index'],
                    ['label' => 'Data Hari Libur', 'slug' => 'master-data-hari-libur', 'view_path' => 'payroll.master-data.data-hari-libur.index'],
                    ['label' => 'BPJS Tenaga Kerja', 'slug' => 'master-data-bpjs-tenaga-kerja', 'view_path' => 'payroll.master-data.pengaturan-bpjs-tk.index'],
                    ['label' => 'BPJS Kesehatan', 'slug' => 'master-data-bpjs-kesehatan', 'view_path' => 'payroll.master-data.pengaturan-bpjs-kesehatan.index'],
                    ['label' => 'Aturan Potongan BPJS', 'slug' => 'master-data-aturan-potongan-bpjs', 'view_path' => 'payroll.master-data.golongan-bpjs.index'],
                ]],
                ['label' => 'Transaksi Payroll', 'icon' => 'swap', 'children' => [
                    ['label' => 'Lembur', 'slug' => 'transaksi-lembur', 'view_path' => 'payroll.data-transaksi.data-lembur.index'],
                    ['label' => 'Makan Lembur', 'slug' => 'transaksi-makan-lembur', 'view_path' => 'payroll.data-transaksi.makan-lembur.index'],
                    ['label' => 'Kehadiran', 'slug' => 'transaksi-kehadiran', 'view_path' => 'payroll.data-transaksi.data-kehadiran.index'],
                    ['label' => 'Rapel', 'slug' => 'transaksi-rapel', 'view_path' => 'payroll.data-transaksi.data-rapel.index'],
                    ['label' => 'Adjustment', 'slug' => 'transaksi-adjustment'],
                    ['label' => 'Tunjangan Lain-lain', 'slug' => 'transaksi-tunjangan-lain-lain'],
                ]],
                ['label' => 'Generate Payroll', 'icon' => 'calc', 'slug' => 'generate-payroll', 'view_path' => 'payroll.generate-payroll.index'],
                ['label' => 'Slip Gaji', 'icon' => 'money', 'slug' => 'payroll-slip-gaji', 'view_path' => 'payroll.slip-gaji-payroll.index'],
                ['label' => 'Laporan', 'icon' => 'chart', 'children' => [
                    ['label' => 'Laporan Akhir', 'slug' => 'laporan-akhir'],
                    ['label' => 'Rekap ke Direksi', 'slug' => 'laporan-rekap-ke-direksi'],
                    ['label' => 'Rekap Lembur', 'slug' => 'laporan-rekap-lembur'],
                    ['label' => 'Rekap Gaji', 'slug' => 'laporan-rekap-gaji'],
                    ['label' => 'Rekap per Karyawan', 'slug' => 'laporan-rekap-per-karyawan'],
                    ['label' => 'Rekap Kenaikan Gaji', 'slug' => 'laporan-rekap-kenaikan-gaji'],
                ]],
            ],
        ],
        [
            'label' => 'PC & Logistic System',
            'separator' => true,
            'items' => [
                ['label' => 'Project', 'icon' => 'brief', 'slug' => 'project', 'route' => 'project.index'],
                ['label' => 'PR List', 'icon' => 'req', 'slug' => 'pr-list', 'route' => 'pr-list.index'],
                ['label' => 'Dashboard Produksi', 'icon' => 'factory', 'slug' => 'dashboard-produksi', 'route' => 'dashboard-produksi.index'],
                // Hak edit (bukan halaman): tampil di Hak Akses, tidak di sidebar,
                // dan ikut saklar "aktifkan semua" grup ini.
                ['label' => 'Edit BOM Part Fabrikasi', 'slug' => 'project-bom-edit', 'sidebar' => false],
                ['label' => 'Edit BOM Part Fabrikasi (Engineering, hanya Kode Drawing)', 'slug' => 'project-bom-engineering', 'sidebar' => false],
                ['label' => 'Tambah Project, Type, dan Customer', 'slug' => 'project-create', 'sidebar' => false],
                ['label' => 'Edit Project, Type, dan Customer', 'slug' => 'project-edit', 'sidebar' => false],
                ['label' => 'Hapus Project, Type, dan Customer', 'slug' => 'project-delete', 'sidebar' => false],
                ['label' => 'Edit PR Fabrikasi', 'slug' => 'pr-list-fabrikasi-edit', 'sidebar' => false],
                ['label' => 'Ubah Status PR List (Sage)', 'slug' => 'pr-list-status-edit', 'sidebar' => false],
            ],
        ],
        [
            'separator' => true,
            'nav_only' => true,
            'items' => [
                [
                    'label' => 'Pengaturan',
                    'icon' => 'gear',
                    'slug' => 'pengaturan',
                    'route' => 'pengaturan',
                    'permission' => false,
                    'settings' => true,
                ],
            ],
        ],
        [
            'label' => 'Setting',
            'permissions_only' => true,
            'items' => [
                ['label' => 'Bahasa', 'icon' => 'globe', 'slug' => 'bahasa'],
                ['label' => 'Hak Akses', 'icon' => 'shield', 'slug' => 'hak-akses'],
                ['label' => 'Absensi by Foto', 'icon' => 'camera', 'slug' => 'absensi-by-foto'],
                ['label' => 'Daftar Hitam Presensi', 'icon' => 'ban', 'slug' => 'daftar-hitam-presensi'],
                ['label' => 'Ubah Password', 'icon' => 'lock', 'slug' => 'ubah-password'],
            ],
        ],
    ],
];
