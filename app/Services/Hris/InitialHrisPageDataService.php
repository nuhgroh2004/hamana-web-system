<?php

namespace App\Services\Hris;

use App\Http\Controllers\Absensi\RekapAbsensiController;
use App\Models\PermohonanRequest;
use App\Models\User;
use App\Services\Absensi\GetCutiSakitService;
use App\Services\Absensi\GetRekapAbsensiService;
use App\Services\BukuHamana\GetHamanaDocumentsService;
use App\Services\Cuti\LeaveQuotaService;
use App\Services\DataAdmin\GetAlasanResignService;
use App\Services\Permohonan\FormatPermohonanService;
use App\Services\Permohonan\GetPermohonanMasukService;
use App\Services\Permohonan\GetPermohonanSayaService;
use App\Services\Permohonan\GetSatpamPermohonanService;
use App\Services\Permohonan\GetSignatureService;
use App\Services\Permohonan\GetUserContextService;
use App\Services\Saran\GetSaranService;
use Illuminate\Http\Request;

class InitialHrisPageDataService
{
    private const FORM_MODULES = [
        'permohonan-resign',
        'permohonan-tidak-memperpanjang-kontrak',
        'izin-cuti-atau-sakit',
        'izin-keluar-kantor',
        'izin-dinas-dalam-kota',
        'izin-dinas-luar-kota',
        'form-absensi',
    ];

    public function __construct(
        private readonly GetPermohonanMasukService $getPermohonanMasuk,
        private readonly GetPermohonanSayaService $getPermohonanSaya,
        private readonly GetSatpamPermohonanService $getSatpamPermohonan,
        private readonly GetUserContextService $getUserContext,
        private readonly GetSignatureService $getSignature,
        private readonly FormatPermohonanService $formatPermohonan,
        private readonly GetHamanaDocumentsService $getHamanaDocuments,
        private readonly GetCutiSakitService $getCutiSakit,
        private readonly LeaveQuotaService $leaveQuota,
        private readonly GetSaranService $getSaran,
        private readonly GetAlasanResignService $getAlasanResign,
        private readonly RekapAbsensiController $rekapAbsensi,
        private readonly GetRekapAbsensiService $getRekapAbsensi,
    ) {}

    public function forModule(string $module, Request $request): array
    {
        $user = $request->user();

        if ($module === 'permohonan-masuk') {
            $result = ($this->getPermohonanMasuk)($user, $request);
            $result['items'] = $result['items']->map(function (array $item) use ($user) {
                $item['mine'] = ($item['ap']['id'] ?? null) === $user->id;

                return $item;
            });

            return ['incoming' => [
                'success' => true,
                'data' => $result['items'],
                'meta' => $result['meta'],
            ]];
        }

        if ($module === 'permohonan-saya') {
            return ['mine' => [
                'success' => true,
                'data' => ($this->getPermohonanSaya)($user),
            ]];
        }

        if (in_array($module, self::FORM_MODULES, true)) {
            $data = [
                'context' => [
                    'success' => true,
                    'user' => ($this->getUserContext)($user),
                    'signature' => ($this->getSignature)($user),
                ],
                'editRequest' => $this->editRequest($request, $user),
            ];

            if (in_array($module, ['permohonan-resign', 'permohonan-tidak-memperpanjang-kontrak'], true)) {
                $data['alasanResign'] = $this->getAlasanResign->handle([]);
            }

            return $data;
        }

        if ($module === 'page-satpam') {
            return ['satpamRequests' => ($this->getSatpamPermohonan)()];
        }

        if (in_array($module, ['buku-hamana', 'input-buku-hamana'], true)) {
            return ['documents' => ($this->getHamanaDocuments)()];
        }

        if ($module === 'input-cuti-dan-sakit') {
            $setting = $this->leaveQuota->setting();

            return [
                'employees' => ($this->getCutiSakit)(),
                'leaveSettings' => [
                    'wait_months' => $setting->wait_months,
                    'first_quota' => $setting->first_quota,
                    'first_valid_months' => $setting->first_valid_months,
                    'year_quota' => $setting->year_quota,
                    'year_valid_months' => $setting->year_valid_months,
                    'year_extension_months' => $setting->year_extension_months,
                    'effective_date' => $setting->effective_date?->toDateString(),
                ],
            ];
        }

        if ($module === 'saran') {
            return ['suggestions' => ($this->getSaran)($user)];
        }

        if ($module === 'saran-masuk') {
            return ['suggestions' => ($this->getSaran)()];
        }

        if ($module === 'tanda-tangan') {
            return ['signature' => ($this->getSignature)($user)];
        }

        if ($module === 'absensi') {
            return ['attendance' => $this->attendanceMonth($request)];
        }

        return [];
    }

    private function editRequest(Request $request, User $user): ?array
    {
        $id = $request->query('edit');
        if (! $id) {
            return null;
        }

        $record = PermohonanRequest::query()
            ->whereKey($id)
            ->where('user_id', $user->id)
            ->with(['approver.employee', 'user.employee', 'attachments'])
            ->first();

        return $record ? ($this->formatPermohonan)($record) : null;
    }

    private function attendanceMonth(Request $request): ?array
    {
        $month = $request->query('bulan');
        if (! is_string($month) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month)) {
            $month = now('Asia/Jakarta')->format('Y-m');
        }

        $apiRequest = Request::create('/api/absensi/rekap', 'GET', ['bulan' => $month]);
        $response = $this->rekapAbsensi->bulan($apiRequest, $this->getRekapAbsensi);

        return $response->getStatusCode() === 200 ? $response->getData(true) : null;
    }
}
