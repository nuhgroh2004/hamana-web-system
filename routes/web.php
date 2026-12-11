<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\Project\ProjectCustomerController;
use App\Http\Controllers\Project\ProjectPageController;
use App\Http\Controllers\Project\ProjectTypeController;
use App\Http\Controllers\DataAdmin\FaskesBpjsController;
use App\Http\Controllers\DataAdmin\JabatanController;
use App\Http\Controllers\DataAdmin\ListAdminController;
use App\Http\Controllers\DataAdmin\SatpamController;
use App\Http\Controllers\DataAdmin\TingkatController;
use App\Http\Controllers\Pegawai\DataPegawaiController;
use App\Http\Controllers\Pegawai\WizardPegawaiController;
use App\Http\Controllers\Permohonan\PermohonanController;
use App\Http\Controllers\Permohonan\PermohonanPageController;
use App\Http\Controllers\Permohonan\TandaTanganController;
use App\Http\Controllers\PrList\PrListPageController;
use App\Http\Controllers\Profile\AnggotaKeluargaController;
use App\Http\Controllers\Profile\CiriFisikController;
use App\Http\Controllers\Profile\DataPribadiController;
use App\Http\Controllers\Profile\KelolaFileController;
use App\Http\Controllers\Profile\RiwayatPendidikanController;
use App\Http\Controllers\Produksi\DashboardProduksiController;
use App\Http\Controllers\Produksi\ProductionDeliveryController;
use App\Http\Controllers\Produksi\ProductionIncidentController;
use App\Http\Controllers\Produksi\ProductionProjectController;
use App\Livewire\Dashboard;
use App\Livewire\Pengaturan;
use App\Livewire\TambahPegawai;
use Illuminate\Support\Facades\Route;

Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()]))->name('csrf.token');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.post');
});

// Dashboard produksi terbuka tanpa login.
Route::get('/dashboard-produksi', [DashboardProduksiController::class, 'produksi'])
    ->name('dashboard-produksi.index');

Route::get('/dashboard-produksi/safety', [DashboardProduksiController::class, 'safety'])
    ->name('dashboard-produksi.safety');

Route::get('/dashboard-produksi/quality', [DashboardProduksiController::class, 'quality'])
    ->name('dashboard-produksi.quality');

Route::get('/dashboard-produksi/delivery', [DashboardProduksiController::class, 'delivery'])
    ->name('dashboard-produksi.delivery');

Route::post('/dashboard-produksi/proyek', [ProductionProjectController::class, 'store'])
    ->name('dashboard-produksi.proyek.store');

Route::put('/dashboard-produksi/proyek/{project}', [ProductionProjectController::class, 'update'])
    ->name('dashboard-produksi.proyek.update');

Route::delete('/dashboard-produksi/proyek/{project}', [ProductionProjectController::class, 'destroy'])
    ->name('dashboard-produksi.proyek.destroy');

Route::put('/dashboard-produksi/proyek/{project}/progres', [ProductionProjectController::class, 'progress'])
    ->name('dashboard-produksi.proyek.progress');

Route::post('/dashboard-produksi/insiden', [ProductionIncidentController::class, 'store'])
    ->name('dashboard-produksi.insiden.store');

Route::put('/dashboard-produksi/insiden/{incident}', [ProductionIncidentController::class, 'update'])
    ->name('dashboard-produksi.insiden.update');

Route::delete('/dashboard-produksi/insiden/{incident}', [ProductionIncidentController::class, 'destroy'])
    ->name('dashboard-produksi.insiden.destroy');

Route::post('/dashboard-produksi/pengiriman', [ProductionDeliveryController::class, 'store'])
    ->name('dashboard-produksi.pengiriman.store');

Route::put('/dashboard-produksi/pengiriman/{delivery}', [ProductionDeliveryController::class, 'update'])
    ->name('dashboard-produksi.pengiriman.update');

Route::delete('/dashboard-produksi/pengiriman/{delivery}', [ProductionDeliveryController::class, 'destroy'])
    ->name('dashboard-produksi.pengiriman.destroy');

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

    Route::get('/pc-logistic/project', [ProjectPageController::class, 'index'])
        ->middleware('module.access:project')
        ->name('project.index');

    Route::get('/pc-logistic/project/{project}', [ProjectPageController::class, 'types'])
        ->middleware('module.access:project')
        ->name('project.types');

    Route::get('/pc-logistic/project/{project}/type/{type}', [ProjectPageController::class, 'customers'])
        ->middleware('module.access:project')
        ->name('project.customers');

    Route::get('/pc-logistic/project/{project}/type/{type}/customer/{customer}', [ProjectPageController::class, 'customer'])
        ->middleware('module.access:project')
        ->name('project.customer');

    Route::get('/pc-logistic/project/{project}/type/{type}/customer/{customer}/part-fabrikasi', [ProjectPageController::class, 'partFabrikasi'])
        ->middleware('module.access:project')
        ->name('project.part-fabrikasi');

    Route::get('/pc-logistic/project/{project}/type/{type}/customer/{customer}/comon-part', [ProjectPageController::class, 'comonPart'])
        ->middleware('module.access:project')
        ->name('project.comon-part');

    Route::get('/pc-logistic/project/{project}/type/{type}/customer/{customer}/material', [ProjectPageController::class, 'material'])
        ->middleware('module.access:project')
        ->name('project.material');

    Route::get('/pc-logistic/project/{project}/type/{type}/customer/{customer}/painting', [ProjectPageController::class, 'painting'])
        ->middleware('module.access:project')
        ->name('project.painting');

    Route::get('/pc-logistic/pr-list', [PrListPageController::class, 'index'])
        ->middleware('module.access:pr-list')
        ->name('pr-list.index');

    Route::get('/pc-logistic/pr-list/customer/{customer}', [PrListPageController::class, 'customer'])
        ->middleware('module.access:pr-list')
        ->name('pr-list.customer');

    Route::get('/pc-logistic/pr-list/{id}/fabrikasi', [PrListPageController::class, 'fabrikasi'])
        ->whereNumber('id')
        ->middleware('module.access:pr-list')
        ->name('pr-list.part-fabrikasi');

    Route::get('/pc-logistic/pr-list/{id}/comon-part', [PrListPageController::class, 'comonPart'])
        ->whereNumber('id')
        ->middleware('module.access:pr-list')
        ->name('pr-list.comon-part');

    Route::get('/pc-logistic/pr-list/{id}/material', [PrListPageController::class, 'material'])
        ->whereNumber('id')
        ->middleware('module.access:pr-list')
        ->name('pr-list.material');

    Route::get('/pc-logistic/pr-list/{id}/painting', [PrListPageController::class, 'painting'])
        ->whereNumber('id')
        ->middleware('module.access:pr-list')
        ->name('pr-list.painting');

    Route::get('/modul/{module}', PermohonanPageController::class)
        ->middleware('module.access')
        ->name('module');

    Route::get('/permohonan/{permohonan}/pdf', [PermohonanController::class, 'pdf'])
        ->name('permohonan.pdf');

    Route::prefix('api')->name('api.')->group(function () {
        Route::prefix('profil')->name('profil.')->group(function () {
            Route::get('data-pribadi', [DataPribadiController::class, 'show'])->name('data-pribadi.show');
            Route::put('data-pribadi', [DataPribadiController::class, 'update'])->name('data-pribadi.update');
            Route::post('data-pribadi/photo', [DataPribadiController::class, 'uploadPhoto'])->name('data-pribadi.photo');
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

        Route::prefix('project')->name('project.')->middleware('module.access:project')->group(function () {
            Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
            Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
            Route::put('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
            Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

            Route::get('projects/{project}/types', [ProjectTypeController::class, 'index'])->name('types.index');
            Route::post('projects/{project}/types', [ProjectTypeController::class, 'store'])->name('types.store');
            Route::put('projects/{project}/types/{type}', [ProjectTypeController::class, 'update'])->name('types.update');
            Route::delete('projects/{project}/types/{type}', [ProjectTypeController::class, 'destroy'])->name('types.destroy');

            Route::get('projects/{project}/types/{type}/customers', [ProjectCustomerController::class, 'index'])->name('customers.index');
            Route::post('projects/{project}/types/{type}/customers', [ProjectCustomerController::class, 'store'])->name('customers.store');
            Route::put('projects/{project}/types/{type}/customers/{customer}', [ProjectCustomerController::class, 'update'])->name('customers.update');
            Route::delete('projects/{project}/types/{type}/customers/{customer}', [ProjectCustomerController::class, 'destroy'])->name('customers.destroy');
            Route::put('projects/{project}/types/{type}/customers/{customer}/sheet', [ProjectCustomerController::class, 'saveSheet'])->name('customers.sheet');
        });

        Route::patch('pr-list/customers/{customer}/status', [PrListPageController::class, 'updateStatus'])
            ->middleware('module.access:pr-list')
            ->name('pr-list.customers.status');

        Route::put('pr-list/customers/{customer}/sheet', [PrListPageController::class, 'saveSheet'])
            ->middleware('module.access:pr-list')
            ->name('pr-list.customers.sheet');

        Route::post('pr-list/customers/{customer}/sheet/export', [PrListPageController::class, 'exportSheet'])
            ->middleware('module.access:pr-list')
            ->name('pr-list.customers.sheet.export');

        Route::post('sage/stock-units', [ProjectPageController::class, 'stockUnits'])
            ->middleware('module.access:project')
            ->name('sage.stock-units');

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
        Route::post('permohonan-masuk/{permohonan}/approve', [PermohonanController::class, 'approve'])->name('permohonan-masuk.approve');
        Route::post('permohonan-masuk/{permohonan}/reject', [PermohonanController::class, 'reject'])->name('permohonan-masuk.reject');
        Route::post('permohonan-masuk/{permohonan}/undo', [PermohonanController::class, 'undo'])->name('permohonan-masuk.undo');
    });

    Route::post('/logout', LogoutController::class)->name('logout');
});
