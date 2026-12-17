<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\Payroll\EnsurePayrollPegawaiService;
use App\Services\Payroll\ExportPayrollPegawaiService;
use App\Services\Payroll\GetDaftarPayrollPegawaiService;
use App\Services\Payroll\ImportPayrollPegawaiService;
use App\Services\Payroll\UpdatePayrollPegawaiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterDataPegawaiController extends Controller
{
    public function index(
        EnsurePayrollPegawaiService $ensurePayroll,
        GetDaftarPayrollPegawaiService $getDaftarPayroll,
    ): JsonResponse {
        $ensurePayroll->handle();

        return response()->json($getDaftarPayroll->handle());
    }

    public function update(
        Request $request,
        Employee $employee,
        UpdatePayrollPegawaiService $updatePayroll,
    ): JsonResponse {
        $data = $request->validate([
            'golongan_bpjs' => ['nullable', 'string', 'max:100'],
            'gaji_pokok' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'tunjangan_profesional' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'tunjangan_jabatan' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'tunjangan_external' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'add_job' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'transport_per_hari' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'makan_per_hari' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'performance' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'dependent_1' => ['nullable', 'string', 'max:100'],
            'dependent_2' => ['nullable', 'string', 'max:100'],
            'dependent_3' => ['nullable', 'string', 'max:100'],
            'dependent_1_aktif' => ['sometimes', 'boolean'],
            'dependent_2_aktif' => ['sometimes', 'boolean'],
            'dependent_3_aktif' => ['sometimes', 'boolean'],
        ]);

        $updatePayroll->handle($employee, $data);

        return response()->json(['ok' => true]);
    }

    public function export(ExportPayrollPegawaiService $exportPayroll)
    {
        $path = $exportPayroll->handle();

        return response()
            ->download($path, 'data-payroll-pegawai-'.now()->format('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function import(Request $request, ImportPayrollPegawaiService $importPayroll): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ]);

        return response()->json($importPayroll->handle($request->file('file'), ! $request->boolean('preview')));
    }
}
