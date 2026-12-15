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
                ['label' => 'Edit Data Kepegawaian', 'slug' => 'edit-data-kepegawaian', 'sidebar' => false],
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
                    ['label' => 'Data Departement', 'slug' => 'data-admin-departement', 'view' => 'data-admin-data-departement'],
                    ['label' => 'Data Divisi', 'slug' => 'data-admin-divisi', 'view' => 'data-admin-data-divisi'],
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
                    ['label' => 'Adjustment', 'slug' => 'transaksi-adjustment', 'view_path' => 'payroll.data-transaksi.data-adjustment.index'],
                    ['label' => 'Tunjangan Lain-lain', 'slug' => 'transaksi-tunjangan-lain-lain', 'view_path' => 'payroll.data-transaksi.data-lain-lain.index'],
                ]],
                ['label' => 'Generate Payroll', 'icon' => 'calc', 'slug' => 'generate-payroll', 'view_path' => 'payroll.generate-payroll.index'],
                ['label' => 'Slip Gaji', 'icon' => 'money', 'slug' => 'payroll-slip-gaji', 'view_path' => 'payroll.slip-gaji-payroll.index'],
                ['label' => 'Laporan', 'icon' => 'chart', 'children' => [
                    ['label' => 'Laporan Master', 'slug' => 'laporan-master', 'view_path' => 'payroll.laporan.laporan-master.index'],
                    ['label' => 'Laporan BOD', 'slug' => 'laporan-bod', 'view_path' => 'payroll.laporan.laporan-bod.index'],
                    ['label' => 'Laporan Finance Staff', 'slug' => 'laporan-finance-staff', 'view_path' => 'payroll.laporan.laporan-finance-staff.index'],
                    ['label' => 'Rekap Lembur', 'slug' => 'laporan-rekap-lembur', 'view_path' => 'payroll.laporan.laporan-rekap-lembur.index'],
                    ['label' => 'Rekap Gaji', 'slug' => 'laporan-rekap-gaji'],
                    ['label' => 'Rekap Kenaikan Gaji', 'slug' => 'laporan-rekap-kenaikan-gaji', 'view_path' => 'payroll.laporan.laporan-rekap-kenaikan-gaji.index'],
                ]],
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
