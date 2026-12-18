<?php

namespace App\Livewire;

use App\Services\DataAdmin\GetAdminService;
use App\Services\DataAdmin\GetAlasanResignService;
use App\Services\DataAdmin\GetBaganJabatanService;
use App\Services\DataAdmin\GetDepartementService;
use App\Services\DataAdmin\GetDivisiService;
use App\Services\DataAdmin\GetFaskesOptionsService;
use App\Services\DataAdmin\GetFaskesService;
use App\Services\DataAdmin\GetJabatanOptionsService;
use App\Services\DataAdmin\GetJabatanService;
use App\Services\DataAdmin\GetPegawaiBaganJabatanService;
use App\Services\DataAdmin\GetSatpamService;
use App\Services\DataAdmin\GetTingkatOptionsService;
use App\Services\DataAdmin\GetTingkatService;
use App\Services\Employee\ResolveEmployeeService;
use App\Services\Hris\InitialHrisPageDataService;
use App\Services\Payroll\GetLaporanKenaikanGajiService;
use App\Services\Payroll\GetLaporanPayrollService;
use App\Services\Payroll\GetPayrollSlipSayaService;
use App\Services\Payroll\GetRekapLemburService;
use App\Services\Pegawai\GetDaftarPegawaiService;
use App\Services\Profile\GetAnggotaKeluargaService;
use App\Services\Profile\GetCiriFisikService;
use App\Services\Profile\GetDataPribadiService;
use App\Services\Profile\GetDokumenService;
use App\Services\Profile\GetRiwayatPendidikanService;
use App\Support\LaporanBodText;
use App\Support\Modules;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Livewire\Component;

class ModulePage extends Component
{
    public string $slug;

    public string $title;

    public string $active;

    public function mount(?string $module = null): void
    {
        $slug = $module ?: 'dashboard';
        $data = Modules::find($slug);

        abort_unless($data, 404);
        abort_unless(auth()->user()?->canAccess($slug), 403);

        $this->slug = $slug;
        $this->title = __($data['label']);
        $this->active = $slug;

        // Halaman ini bisa dibuka dari modul lain (mis. daftar Data Pegawai).
        // Sidebar tetap menyorot modul asal agar pengguna tidak kehilangan konteks.
        $from = (string) request()->query('from', '');

        if ($from !== '' && $from !== $slug && Modules::find($from) && auth()->user()?->canAccess($from)) {
            $this->active = $from;
        }
    }

    public function render()
    {
        // Sebagian modul memakai folder view yang berbeda dari slug-nya.
        $data = Modules::find($this->slug);
        $view = $data['view_path'] ?? 'hris.'.($data['view'] ?? $this->slug).'.index';
        $request = request();
        $language = auth()->user()?->language ?? 'ID';
        $periode = $this->periodeLaporan($request);

        $initialData = match ($this->slug) {
            'data-pegawai' => $this->initialPageData(app(GetDaftarPegawaiService::class), [
                'search' => $request->query('search', ''),
                'status' => $request->query('status', '1'),
                'page' => $request->query('page', 1),
                'per_page' => $request->query('per_page', 10),
            ]) + ['query' => [
                'search' => (string) $request->query('search', ''),
                'status' => (string) $request->query('status', '1'),
            ]],
            'data-bagan-jabatan' => [
                'tree' => app(GetBaganJabatanService::class)->handle(),
                'employees' => app(GetPegawaiBaganJabatanService::class)->handle(),
            ],
            'data-admin-tingkat' => $this->initialListData(
                app(GetTingkatService::class),
                $request->query('search', ''),
                $request->query('page', 1),
                $request->query('per_page', 10),
            ),
            'data-admin-jabatan' => $this->initialListData(
                app(GetJabatanService::class),
                $request->query('search', ''),
                $request->query('page', 1),
                $request->query('per_page', 10),
            ),
            'data-admin-alasan-resign' => app(GetAlasanResignService::class)->handle([
                'search' => (string) $request->query('search', ''),
            ]) + ['query' => ['search' => (string) $request->query('search', '')]],
            'data-admin-departement' => app(GetDepartementService::class)->handle([
                'search' => (string) $request->query('search', ''),
            ]) + ['query' => ['search' => (string) $request->query('search', '')]],
            'data-admin-list-admin' => $this->initialListData(
                app(GetAdminService::class),
                $request->query('search', ''),
                $request->query('page', 1),
                $request->query('per_page', 10),
            ),
            'data-admin-faskes-bpjs' => $this->initialFaskesData(
                app(GetFaskesService::class),
                app(GetFaskesOptionsService::class),
                $request->query('search', ''),
                $request->query('provinsi', ''),
                $request->query('kabupaten', ''),
                $request->boolean('tanpa_kode'),
                $request->query('page', 1),
                $request->query('per_page', 10),
            ),
            'list-satpam' => $this->initialListData(
                app(GetSatpamService::class),
                $request->query('search', ''),
                $request->query('page', 1),
                $request->query('per_page', 10),
            ),
            'profil-data-pribadi' => $this->profilDataPribadi($request),
            'profil-riwayat-pendidikan' => [
                'items' => app(GetRiwayatPendidikanService::class)->handle(
                    app(ResolveEmployeeService::class)->handle(auth()->user(), $request->query('nik')),
                ),
            ],
            'profil-anggota-keluarga' => [
                'items' => app(GetAnggotaKeluargaService::class)->handle(
                    app(ResolveEmployeeService::class)->handle(auth()->user(), $request->query('nik')),
                ),
            ],
            'profil-ciri-fisik' => app(GetCiriFisikService::class)->handle(
                app(ResolveEmployeeService::class)->handle(auth()->user(), $request->query('nik')),
            ),
            'profil-kelola-file' => app(GetDokumenService::class)->handle(
                app(ResolveEmployeeService::class)->handle(auth()->user(), $request->query('nik')),
            ),
            'laporan-master' => app(GetLaporanPayrollService::class)->handle('master', ...$periode),
            'laporan-bod' => app(GetLaporanPayrollService::class)->handle('bod', $periode[0], $periode[1], $language)
                + ['language' => $language, 'teks' => LaporanBodText::labels($language)],
            'laporan-finance-staff' => app(GetLaporanPayrollService::class)->handle('finance-staff', ...$periode),
            'laporan-rekap-kenaikan-gaji' => app(GetLaporanKenaikanGajiService::class)->handle(),
            'laporan-rekap-lembur' => $this->initialRekapLembur($request),
            'slip-gaji' => app(GetPayrollSlipSayaService::class)->handle($request->user()),
            'page-satpam',
            'input-cuti-dan-sakit',
            'buku-hamana',
            'input-buku-hamana',
            'saran',
            'saran-masuk',
            'tanda-tangan',
            'absensi' => app(InitialHrisPageDataService::class)->forModule($this->slug, $request),
            default => null,
        };

        return view(view()->exists($view) ? $view : 'livewire.module-page', [
            'initialData' => $initialData,
        ])->layout('components.layouts.app', [
            'title' => $this->title,
            'active' => $this->active,
        ]);
    }

    /**
     * Profil Data Pribadi memakai daftar departement dari master data.
     */
    private function profilDataPribadi(Request $request): array
    {
        $data = app(GetDataPribadiService::class)->handle(
            app(ResolveEmployeeService::class)->handle($request->user(), $request->query('nik')),
        );

        $departementList = app(GetDepartementService::class)->handle([])['data'];
        $departemen = array_column($departementList, 'nama');
        $divisiMap = [];

        foreach ($departementList as $departement) {
            $divisiMap[$departement['nama']] = array_column(
                app(GetDivisiService::class)->handle(['departement_id' => $departement['id']])['data'],
                'nama',
            );
        }

        return $data + [
            'jabatan_list' => app(GetJabatanOptionsService::class)->handle(),
            'tingkat_list' => app(GetTingkatOptionsService::class)->handle(),
            'departemen_list' => $departemen,
            'divisi_map' => $divisiMap,
        ];
    }

    private function initialListData(object $service, mixed $search, mixed $page, mixed $perPage): array
    {
        return $this->initialPageData($service, [
            'search' => $search,
            'page' => $page,
            'per_page' => $perPage,
        ]) + ['query' => ['search' => (string) $search]];
    }

    private function initialFaskesData(
        GetFaskesService $getFaskes,
        GetFaskesOptionsService $getOptions,
        mixed $search,
        mixed $provinsi,
        mixed $kabupaten,
        bool $tanpaKode,
        mixed $page,
        mixed $perPage,
    ): array {
        $filters = [
            'search' => $search,
            'provinsi' => $provinsi,
            'kabupaten' => $kabupaten,
            'tanpa_kode' => $tanpaKode,
            'page' => $page,
            'per_page' => $perPage,
        ];

        return $this->initialPageData($getFaskes, $filters) + [
            'options' => $getOptions->handle($provinsi ?: null),
            'query' => [
                'search' => (string) $search,
                'provinsi' => (string) $provinsi,
                'kabupaten' => (string) $kabupaten,
                'tanpa_kode' => $tanpaKode,
            ],
        ];
    }

    /**
     * Rekap lembur memakai rentang tanggal, bukan bulan/tahun.
     * Default-nya periode gaji berjalan: tanggal 16 bulan lalu sampai 15 bulan ini.
     */
    private function initialRekapLembur(Request $request): array
    {
        $dari = $this->tanggalFilter($request->query('dari'), now()->subMonthNoOverflow()->day(16));
        $sampai = $this->tanggalFilter($request->query('sampai'), now()->day(15));

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return app(GetRekapLemburService::class)->handle($dari, $sampai);
    }

    private function tanggalFilter(mixed $nilai, CarbonInterface $fallback): string
    {
        $nilai = is_string($nilai) ? $nilai : '';
        $tanggal = \DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);

        return $tanggal && $tanggal->format('Y-m-d') === $nilai ? $nilai : $fallback->toDateString();
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function periodeLaporan(Request $request): array
    {
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        return [
            $bulan >= 1 && $bulan <= 12 ? $bulan : (int) now()->month,
            $tahun >= 2000 && $tahun <= 2100 ? $tahun : (int) now()->year,
        ];
    }

    private function initialPageData(object $service, array $filters): array
    {
        $data = $service->handle($filters);

        if ($data['meta']['last_page'] && $data['meta']['current_page'] > $data['meta']['last_page']) {
            $filters['page'] = $data['meta']['last_page'];
            $data = $service->handle($filters);
        }

        return $data;
    }
}
