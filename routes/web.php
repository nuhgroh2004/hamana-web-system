<?php

use App\Http\Controllers\Absensi\AttendanceOverrideController;
use App\Http\Controllers\Absensi\CutiSakitController;
use App\Http\Controllers\Absensi\RekapAbsensiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\BukuHamana\HamanaDocumentController;
use App\Http\Controllers\DataAdmin\AlasanResignController;
use App\Http\Controllers\DataAdmin\BaganJabatanController;
use App\Http\Controllers\DataAdmin\DepartementController;
use App\Http\Controllers\DataAdmin\DivisiController;
use App\Http\Controllers\DataAdmin\FaskesBpjsController;
use App\Http\Controllers\DataAdmin\JabatanController;
use App\Http\Controllers\DataAdmin\ListAdminController;
use App\Http\Controllers\DataAdmin\SatpamController;
use App\Http\Controllers\DataAdmin\TingkatController;
use App\Http\Controllers\Notifikasi\NotifikasiController;
use App\Http\Controllers\Payroll\AdjustmentController;
use App\Http\Controllers\Payroll\GeneratePayrollController;
use App\Http\Controllers\Payroll\GolonganBpjsController;
use App\Http\Controllers\Payroll\HariLiburController;
use App\Http\Controllers\Payroll\KehadiranController;
use App\Http\Controllers\Payroll\LainLainController;
use App\Http\Controllers\Payroll\LaporanPayrollController;
use App\Http\Controllers\Payroll\LemburController;
use App\Http\Controllers\Payroll\MakanLemburController;
use App\Http\Controllers\Payroll\MasterDataPegawaiController;
use App\Http\Controllers\Payroll\PayrollSlipGajiController;
use App\Http\Controllers\Payroll\PengaturanBpjsKesehatanController;
use App\Http\Controllers\Payroll\PengaturanBpjsTkController;
use App\Http\Controllers\Payroll\RapelController;
use App\Http\Controllers\Pegawai\DataKontrakPegawaiController;
use App\Http\Controllers\Pegawai\DataPegawaiController;
use App\Http\Controllers\Pegawai\MagangController;
use App\Http\Controllers\Pegawai\OutsourcingController;
use App\Http\Controllers\Pegawai\WizardPegawaiController;
use App\Http\Controllers\Permohonan\PermohonanController;
use App\Http\Controllers\Permohonan\PermohonanPageController;
use App\Http\Controllers\Permohonan\TandaTanganController;
use App\Http\Controllers\Profile\AnggotaKeluargaController;
use App\Http\Controllers\Profile\CiriFisikController;
use App\Http\Controllers\Profile\DataPribadiController;
use App\Http\Controllers\Profile\KelolaFileController;
use App\Http\Controllers\Profile\RiwayatPendidikanController;
use App\Http\Controllers\Saran\SaranController;
use App\Livewire\Dashboard;
use App\Livewire\DivisiPage;
use App\Livewire\Pengaturan;
use App\Livewire\TambahPegawai;
use Illuminate\Support\Facades\Route;

Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()]))->name('csrf.token');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/dashboard');

    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/pengaturan', Pengaturan::class)->name('pengaturan');

    Route::get('/pengaturan/{panel}', Pengaturan::class)
        ->whereIn('panel', ['bahasa', 'hak-akses', 'absensi-by-foto', 'daftar-hitam-presensi', 'ubah-password'])
        ->middleware('module.access')
        ->name('pengaturan.panel');

    Route::redirect('/modul/ubah-password', '/pengaturan/ubah-password');

    Route::get('/modul/data-pegawai/tambah', TambahPegawai::class)
        ->middleware('module.access:data-pegawai')
        ->name('data-pegawai.tambah');

    Route::get('/modul/data-pegawai/kontrak', [DataKontrakPegawaiController::class, 'index'])
        ->middleware('module.access:data-pegawai')
        ->name('data-pegawai.kontrak');

    Route::get('/modul/generate-payroll/priview', [GeneratePayrollController::class, 'preview'])
        ->middleware('module.access:generate-payroll')
        ->name('generate-payroll.priview');

    Route::get('/modul/generate-payroll', [GeneratePayrollController::class, 'index'])
        ->middleware('module.access:generate-payroll')
        ->name('generate-payroll.index');

    Route::get('/modul/payroll-slip-gaji', [PayrollSlipGajiController::class, 'index'])
        ->middleware('module.access:payroll-slip-gaji')
        ->name('payroll-slip-gaji.index');

    Route::get('/modul/data-admin-divisi', DivisiPage::class)
        ->middleware('module.access:data-admin-departement')
        ->name('data-admin.divisi');

    Route::get('/modul/{module}', PermohonanPageController::class)
        ->middleware('module.access')
        ->name('module');

    Route::get('/permohonan/{permohonan}/pdf', [PermohonanController::class, 'pdf'])
        ->name('permohonan.pdf');

    Route::prefix('api')->name('api.')->group(function () {
        Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
        Route::post('notifikasi/read', [NotifikasiController::class, 'read'])->name('notifikasi.read');
        Route::post('notifikasi/subscribe', [NotifikasiController::class, 'subscribe'])->name('notifikasi.subscribe');
        Route::post('notifikasi/unsubscribe', [NotifikasiController::class, 'unsubscribe'])->name('notifikasi.unsubscribe');

        Route::middleware('module.access:generate-payroll')->prefix('generate-payroll')->name('generate-payroll.')->group(function () {
            Route::post('preview', [GeneratePayrollController::class, 'createPreview'])->name('preview');
            Route::post('{payrollRun}/save', [GeneratePayrollController::class, 'save'])->whereNumber('payrollRun')->name('save');
            Route::put('{payrollRun}/items', [GeneratePayrollController::class, 'update'])->whereNumber('payrollRun')->name('update');
            Route::delete('{payrollRun}', [GeneratePayrollController::class, 'destroy'])->whereNumber('payrollRun')->name('destroy');
        });

        Route::get(
            'payroll-slip-gaji/{payrollRunItem}/pdf',
            [PayrollSlipGajiController::class, 'pdf']
        )->whereNumber('payrollRunItem')->name('payroll-slip-gaji.pdf');

        Route::get('laporan-payroll/{jenis}', [LaporanPayrollController::class, 'show'])
            ->whereIn('jenis', ['master', 'bod', 'finance-staff'])
            ->name('laporan-payroll.show');

        Route::middleware('module.access:absensi')->prefix('absensi')->name('absensi.')->group(function () {
            Route::get('rekap', [RekapAbsensiController::class, 'bulan'])->name('rekap');
            Route::get('tahun', [RekapAbsensiController::class, 'tahun'])->name('tahun');
            Route::post('override', [AttendanceOverrideController::class, 'store'])->name('override.store');
            Route::delete('override', [AttendanceOverrideController::class, 'destroy'])->name('override.destroy');
        });

        Route::middleware('module.access:input-cuti-dan-sakit')->prefix('cuti-sakit')->name('cuti-sakit.')->group(function () {
            Route::get('/', [CutiSakitController::class, 'index'])->name('index');
            Route::post('/', [CutiSakitController::class, 'store'])->name('store');
            Route::get('pengaturan', [CutiSakitController::class, 'pengaturan'])->name('pengaturan');
            Route::put('pengaturan', [CutiSakitController::class, 'simpanPengaturan'])->name('pengaturan.simpan');
            Route::post('jatah', [CutiSakitController::class, 'tambahJatah'])->name('jatah');
            Route::delete('{leaveRecord}', [CutiSakitController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:buku-hamana')->prefix('buku-hamana')->name('buku-hamana.')->group(function () {
            Route::get('/', [HamanaDocumentController::class, 'index'])->name('index');
            Route::get('{document}/file', [HamanaDocumentController::class, 'file'])->name('file');
        });

        Route::middleware('module.access:input-buku-hamana')->prefix('input-buku-hamana')->name('input-buku-hamana.')->group(function () {
            Route::get('/', [HamanaDocumentController::class, 'index'])->name('index');
            Route::post('/', [HamanaDocumentController::class, 'store'])->name('store');
            Route::post('{document}', [HamanaDocumentController::class, 'update'])->name('update');
            Route::delete('{document}', [HamanaDocumentController::class, 'destroy'])->name('destroy');
            Route::get('{document}/file', [HamanaDocumentController::class, 'file'])->name('file');
        });

        Route::middleware('module.access:master-data-pegawai')->prefix('master-data-pegawai')->name('master-data-pegawai.')->group(function () {
            Route::get('/', [MasterDataPegawaiController::class, 'index'])->name('index');
            Route::get('export', [MasterDataPegawaiController::class, 'export'])->name('export');
            Route::post('import', [MasterDataPegawaiController::class, 'import'])->name('import');
            Route::put('{employee}', [MasterDataPegawaiController::class, 'update'])->whereNumber('employee')->name('update');
        });

        Route::middleware('module.access:master-data-hari-libur')->prefix('hari-libur')->name('hari-libur.')->group(function () {
            Route::get('/', [HariLiburController::class, 'index'])->name('index');
            Route::post('/', [HariLiburController::class, 'store'])->name('store');
            Route::post('sinkron', [HariLiburController::class, 'sync'])->name('sinkron');
            Route::put('{hariLibur}', [HariLiburController::class, 'update'])->name('update');
            Route::delete('{hariLibur}', [HariLiburController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:transaksi-makan-lembur')->prefix('makan-lembur')->name('makan-lembur.')->group(function () {
            Route::get('/', [MakanLemburController::class, 'index'])->name('index');
            Route::post('/', [MakanLemburController::class, 'store'])->name('store');
            Route::get('export', [MakanLemburController::class, 'export'])->name('export');
            Route::get('template', [MakanLemburController::class, 'template'])->name('template');
            Route::post('import', [MakanLemburController::class, 'import'])->name('import');
            Route::put('{makanLembur}', [MakanLemburController::class, 'update'])->name('update');
            Route::delete('{makanLembur}', [MakanLemburController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:transaksi-lembur')->prefix('lembur')->name('lembur.')->group(function () {
            Route::get('/', [LemburController::class, 'index'])->name('index');
            Route::post('/', [LemburController::class, 'store'])->name('store');
            Route::get('export', [LemburController::class, 'export'])->name('export');
            Route::get('template', [LemburController::class, 'template'])->name('template');
            Route::post('import', [LemburController::class, 'import'])->name('import');
            Route::put('{lembur}', [LemburController::class, 'update'])->name('update');
            Route::delete('{lembur}', [LemburController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:transaksi-rapel')->prefix('rapel')->name('rapel.')->group(function () {
            Route::get('/', [RapelController::class, 'index'])->name('index');
            Route::post('/', [RapelController::class, 'store'])->name('store');
            Route::get('export', [RapelController::class, 'export'])->name('export');
            Route::get('template', [RapelController::class, 'template'])->name('template');
            Route::post('import', [RapelController::class, 'import'])->name('import');
            Route::put('{rapel}', [RapelController::class, 'update'])->name('update');
            Route::delete('{rapel}', [RapelController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:transaksi-adjustment')->prefix('adjustment')->name('adjustment.')->group(function () {
            Route::get('/', [AdjustmentController::class, 'index'])->name('index');
            Route::post('/', [AdjustmentController::class, 'store'])->name('store');
            Route::get('template', [AdjustmentController::class, 'template'])->name('template');
            Route::post('import', [AdjustmentController::class, 'import'])->name('import');
            Route::put('{adjustment}', [AdjustmentController::class, 'update'])->name('update');
            Route::delete('{adjustment}', [AdjustmentController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:transaksi-tunjangan-lain-lain')->prefix('tunjangan-lain-lain')->name('tunjangan-lain-lain.')->group(function () {
            Route::get('/', [LainLainController::class, 'index'])->name('index');
            Route::post('/', [LainLainController::class, 'store'])->name('store');
            Route::get('template', [LainLainController::class, 'template'])->name('template');
            Route::post('import', [LainLainController::class, 'import'])->name('import');
            Route::put('{lainLain}', [LainLainController::class, 'update'])->name('update');
            Route::delete('{lainLain}', [LainLainController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:transaksi-kehadiran')->prefix('kehadiran')->name('kehadiran.')->group(function () {
            Route::get('/', [KehadiranController::class, 'index'])->name('index');
            Route::post('/', [KehadiranController::class, 'store'])->name('store');
            Route::get('template', [KehadiranController::class, 'template'])->name('template');
            Route::post('import', [KehadiranController::class, 'import'])->name('import');
            Route::put('{kehadiran}', [KehadiranController::class, 'update'])->name('update');
            Route::delete('{kehadiran}', [KehadiranController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:master-data-aturan-potongan-bpjs')->prefix('golongan-bpjs')->name('golongan-bpjs.')->group(function () {
            Route::get('/', [GolonganBpjsController::class, 'index'])->name('index');
            Route::post('/', [GolonganBpjsController::class, 'store'])->name('store');
            Route::put('{golongan}', [GolonganBpjsController::class, 'update'])->name('update');
            Route::delete('{golongan}', [GolonganBpjsController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:master-data-bpjs-kesehatan')->prefix('pengaturan-bpjs-kesehatan')->name('pengaturan-bpjs-kesehatan.')->group(function () {
            Route::get('/', [PengaturanBpjsKesehatanController::class, 'index'])->name('index');
            Route::post('/', [PengaturanBpjsKesehatanController::class, 'store'])->name('store');
            Route::put('{pengaturan}', [PengaturanBpjsKesehatanController::class, 'update'])->name('update');
            Route::delete('{pengaturan}', [PengaturanBpjsKesehatanController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('module.access:master-data-bpjs-tenaga-kerja')->prefix('pengaturan-bpjs-tenaga-kerja')->name('pengaturan-bpjs-tenaga-kerja.')->group(function () {
            Route::get('/', [PengaturanBpjsTkController::class, 'index'])->name('index');
            Route::post('/', [PengaturanBpjsTkController::class, 'store'])->name('store');
            Route::put('{pengaturan}', [PengaturanBpjsTkController::class, 'update'])->name('update');
            Route::delete('{pengaturan}', [PengaturanBpjsTkController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('profil')->name('profil.')->group(function () {
            Route::get('data-pribadi', [DataPribadiController::class, 'show'])->name('data-pribadi.show');
            Route::put('data-pribadi', [DataPribadiController::class, 'update'])->name('data-pribadi.update');
            Route::post('data-pribadi/photo', [DataPribadiController::class, 'uploadPhoto'])->name('data-pribadi.photo');
            Route::get('faskes', [DataPribadiController::class, 'faskes'])->name('faskes');
            Route::get('faskes/options', [DataPribadiController::class, 'faskesOptions'])->name('faskes.options');
            Route::get('foto/{employee}', [DataPribadiController::class, 'showPhoto'])->name('foto');

            Route::get('pendidikan', [RiwayatPendidikanController::class, 'show'])->name('pendidikan.show');
            Route::put('pendidikan', [RiwayatPendidikanController::class, 'update'])->name('pendidikan.update');

            Route::get('keluarga', [AnggotaKeluargaController::class, 'show'])->name('keluarga.show');
            Route::put('keluarga', [AnggotaKeluargaController::class, 'update'])->name('keluarga.update');

            Route::get('ciri-fisik', [CiriFisikController::class, 'show'])->name('ciri-fisik.show');
            Route::put('ciri-fisik', [CiriFisikController::class, 'update'])->name('ciri-fisik.update');

            Route::get('dokumen', [KelolaFileController::class, 'index'])->name('dokumen.index');
            Route::post('dokumen', [KelolaFileController::class, 'store'])->name('dokumen.store');
            Route::delete('dokumen/{document}', [KelolaFileController::class, 'destroy'])->name('dokumen.destroy');
            Route::put('dokumen-nomor', [KelolaFileController::class, 'saveNumbers'])->name('dokumen.nomor');
            Route::get('dokumen/{document}/lihat', [KelolaFileController::class, 'show'])->name('dokumen.lihat');
        });

        Route::middleware('module.access:data-pegawai')->group(function () {
            Route::get('data-pegawai', [DataPegawaiController::class, 'index'])->name('data-pegawai.index');
            Route::post('data-pegawai', [DataPegawaiController::class, 'store'])->name('data-pegawai.store');
            Route::post('data-pegawai/import', [DataPegawaiController::class, 'import'])->name('data-pegawai.import');
            Route::get('data-pegawai/export', [DataPegawaiController::class, 'export'])->name('data-pegawai.export');
            Route::get('data-pegawai/template', [DataPegawaiController::class, 'template'])->name('data-pegawai.template');
            Route::get('data-pegawai/kontrak/export', [\App\Http\Controllers\Pegawai\DataKontrakPegawaiController::class, 'export'])->name('data-pegawai.kontrak.export');

            Route::prefix('data-pegawai/magang')->name('data-pegawai.magang.')->group(function () {
                Route::post('/', [MagangController::class, 'store'])->name('store');
                Route::put('{magang}', [MagangController::class, 'update'])->whereNumber('magang')->name('update');
                Route::delete('{magang}', [MagangController::class, 'destroy'])->whereNumber('magang')->name('destroy');
            });

            Route::prefix('data-pegawai/outsourcing')->name('data-pegawai.outsourcing.')->group(function () {
                Route::post('/', [OutsourcingController::class, 'store'])->name('store');
                Route::put('{outsourcing}', [OutsourcingController::class, 'update'])->whereNumber('outsourcing')->name('update');
                Route::delete('{outsourcing}', [OutsourcingController::class, 'destroy'])->whereNumber('outsourcing')->name('destroy');
            });

            Route::prefix('data-pegawai/wizard')->name('data-pegawai.wizard.')->group(function () {
                Route::post('/', [WizardPegawaiController::class, 'store'])->name('store');
                Route::get('{employee}', [WizardPegawaiController::class, 'show'])->name('show');
                Route::put('{employee}/data-pribadi', [WizardPegawaiController::class, 'updateDataPribadi'])->name('data-pribadi');
                Route::put('{employee}/pendidikan', [WizardPegawaiController::class, 'updatePendidikan'])->name('pendidikan');
                Route::put('{employee}/keluarga', [WizardPegawaiController::class, 'updateKeluarga'])->name('keluarga');
                Route::put('{employee}/ciri-fisik', [WizardPegawaiController::class, 'updateCiriFisik'])->name('ciri-fisik');
                Route::put('{employee}/nomor-dokumen', [WizardPegawaiController::class, 'updateNomorDokumen'])->name('nomor-dokumen');
                Route::post('{employee}/dokumen', [WizardPegawaiController::class, 'storeDokumen'])->name('dokumen.store');
                Route::delete('{employee}/dokumen/{document}', [WizardPegawaiController::class, 'destroyDokumen'])->name('dokumen.destroy');
            });

            Route::put('data-pegawai/{employee}', [DataPegawaiController::class, 'update'])->name('data-pegawai.update');
            Route::delete('data-pegawai/{employee}', [DataPegawaiController::class, 'destroy'])->name('data-pegawai.destroy');
        });

        Route::prefix('data-admin')->name('data-admin.')->group(function () {
            Route::middleware('module.access:data-bagan-jabatan')->prefix('bagan-jabatan')->name('bagan-jabatan.')->group(function () {
                Route::post('/', [BaganJabatanController::class, 'store'])->name('store');
                Route::put('{jabatan}', [BaganJabatanController::class, 'update'])->whereNumber('jabatan')->name('update');
                Route::put('{jabatan}/pindah', [BaganJabatanController::class, 'move'])->whereNumber('jabatan')->name('move');
                Route::delete('{jabatan}', [BaganJabatanController::class, 'destroy'])->whereNumber('jabatan')->name('destroy');
                Route::post('{jabatan}/pegawai', [BaganJabatanController::class, 'place'])->whereNumber('jabatan')->name('place');
                Route::delete('{jabatan}/pegawai/{employee}', [BaganJabatanController::class, 'unplace'])
                    ->whereNumber('jabatan')
                    ->whereNumber('employee')
                    ->name('unplace');
            });

            Route::middleware('module.access:data-admin-tingkat')->group(function () {
                Route::get('tingkat', [TingkatController::class, 'index'])->name('tingkat.index');
                Route::post('tingkat', [TingkatController::class, 'store'])->name('tingkat.store');
                Route::put('tingkat/{level}', [TingkatController::class, 'update'])->name('tingkat.update');
                Route::delete('tingkat/{level}', [TingkatController::class, 'destroy'])->name('tingkat.destroy');
            });

            Route::middleware('module.access:data-admin-jabatan')->group(function () {
                Route::get('jabatan', [JabatanController::class, 'index'])->name('jabatan.index');
                Route::post('jabatan', [JabatanController::class, 'store'])->name('jabatan.store');
                Route::put('jabatan/{jabatan}', [JabatanController::class, 'update'])->name('jabatan.update');
                Route::delete('jabatan/{jabatan}', [JabatanController::class, 'destroy'])->name('jabatan.destroy');
            });

            Route::middleware('module.access:data-admin-alasan-resign')->group(function () {
                Route::get('alasan-resign', [AlasanResignController::class, 'index'])->name('alasan-resign.index');
                Route::post('alasan-resign', [AlasanResignController::class, 'store'])->name('alasan-resign.store');
                Route::put('alasan-resign/{alasanResign}', [AlasanResignController::class, 'update'])->name('alasan-resign.update');
                Route::delete('alasan-resign/{alasanResign}', [AlasanResignController::class, 'destroy'])->name('alasan-resign.destroy');
            });

            Route::middleware('module.access:data-admin-departement')->group(function () {
                Route::get('departement', [DepartementController::class, 'index'])->name('departement.index');
                Route::post('departement', [DepartementController::class, 'store'])->name('departement.store');
                Route::put('departement/{departement}', [DepartementController::class, 'update'])->name('departement.update');
                Route::delete('departement/{departement}', [DepartementController::class, 'destroy'])->name('departement.destroy');

                Route::get('departement/{departement}/divisi', [DivisiController::class, 'index'])->name('divisi.index');
                Route::post('departement/{departement}/divisi', [DivisiController::class, 'store'])->name('divisi.store');
                Route::put('divisi/{divisi}', [DivisiController::class, 'update'])->name('divisi.update');
                Route::delete('divisi/{divisi}', [DivisiController::class, 'destroy'])->name('divisi.destroy');
            });

            Route::middleware('module.access:data-admin-faskes-bpjs')->group(function () {
                Route::get('faskes', [FaskesBpjsController::class, 'index'])->name('faskes.index');
                Route::post('faskes', [FaskesBpjsController::class, 'store'])->name('faskes.store');
                Route::post('faskes/import', [FaskesBpjsController::class, 'import'])->name('faskes.import');
                Route::get('faskes/export', [FaskesBpjsController::class, 'export'])->name('faskes.export');
                Route::put('faskes/{faskes}', [FaskesBpjsController::class, 'update'])->name('faskes.update');
                Route::delete('faskes/{faskes}', [FaskesBpjsController::class, 'destroy'])->name('faskes.destroy');
            });

            Route::middleware('module.access:data-admin-list-admin')->group(function () {
                Route::get('admin', [ListAdminController::class, 'index'])->name('admin.index');
                Route::post('admin', [ListAdminController::class, 'store'])->name('admin.store');
                Route::put('admin/{user}', [ListAdminController::class, 'update'])->name('admin.update');
                Route::delete('admin/{user}', [ListAdminController::class, 'destroy'])->name('admin.destroy');
            });
        });

        Route::middleware('module.access:list-satpam')->group(function () {
            Route::get('list-satpam', [SatpamController::class, 'index'])->name('list-satpam.index');
            Route::post('list-satpam', [SatpamController::class, 'store'])->name('list-satpam.store');
            Route::put('list-satpam/{user}', [SatpamController::class, 'update'])->name('list-satpam.update');
            Route::delete('list-satpam/{user}', [SatpamController::class, 'destroy'])->name('list-satpam.destroy');
        });

        // Saran
        Route::prefix('saran')->name('saran.')->group(function () {
            Route::middleware('module.access:saran')->group(function () {
                Route::get('/', [SaranController::class, 'saya'])->name('saya');
                Route::post('/', [SaranController::class, 'store'])->name('store');
            });

            Route::get('masuk', [SaranController::class, 'masuk'])
                ->middleware('module.access:saran-masuk')
                ->name('masuk');
        });

        // Tanda Tangan
        Route::get('tanda-tangan', [TandaTanganController::class, 'show'])->name('tanda-tangan.show');
        Route::post('tanda-tangan', [TandaTanganController::class, 'store'])->name('tanda-tangan.store');

        // Permohonan
        Route::get('user-context', [PermohonanController::class, 'getUserContext'])->name('user-context');
        Route::get('karyawan-aktif', [PermohonanController::class, 'getActiveEmployees'])->name('karyawan-aktif');
        Route::get('permohonan-saya', [PermohonanController::class, 'indexSaya'])->name('permohonan-saya');
        Route::get('permohonan/{permohonan}', [PermohonanController::class, 'show'])->name('permohonan.show');
        Route::post('permohonan', [PermohonanController::class, 'store'])->name('permohonan.store');
        Route::put('permohonan/{permohonan}', [PermohonanController::class, 'update'])->name('permohonan.update');
        Route::post('permohonan/{permohonan}/lampiran', [PermohonanController::class, 'uploadAttachment'])->name('permohonan.lampiran');
        Route::post('permohonan/{permohonan}/kirim', [PermohonanController::class, 'submitDraft'])->name('permohonan.kirim');
        Route::post('permohonan/{permohonan}/batal', [PermohonanController::class, 'cancel'])->name('permohonan.batal');
        Route::delete('permohonan/{permohonan}', [PermohonanController::class, 'destroy'])->name('permohonan.destroy');
        Route::get('permohonan-masuk', [PermohonanController::class, 'indexMasuk'])->name('permohonan-masuk');
        Route::get('satpam-permohonan', [PermohonanController::class, 'indexSatpam'])
            ->middleware('module.access:page-satpam')
            ->name('satpam-permohonan');
        Route::post('permohonan-masuk/{permohonan}/approve', [PermohonanController::class, 'approve'])->name('permohonan-masuk.approve');
        Route::post('permohonan-masuk/{permohonan}/reject', [PermohonanController::class, 'reject'])->name('permohonan-masuk.reject');
        Route::post('permohonan-masuk/{permohonan}/undo', [PermohonanController::class, 'undo'])->name('permohonan-masuk.undo');
    });

    Route::post('/logout', LogoutController::class)->name('logout');
});
