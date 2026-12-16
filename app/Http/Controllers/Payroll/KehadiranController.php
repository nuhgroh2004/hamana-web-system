<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\AttendanceEntry;
use App\Services\Payroll\CreateKehadiranService;
use App\Services\Payroll\DeleteKehadiranService;
use App\Services\Payroll\ExportKehadiranService;
use App\Services\Payroll\GetKehadiranService;
use App\Services\Payroll\ImportKehadiranService;
use App\Services\Payroll\UpdateKehadiranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class KehadiranController extends Controller
{
    public function index(Request $request, GetKehadiranService $getKehadiran): JsonResponse
    {
        [$bulan, $tahun] = $this->periode($request);

        return response()->json($getKehadiran->handle($bulan, $tahun));
    }

    public function store(Request $request, CreateKehadiranService $createKehadiran): JsonResponse
    {
        $kehadiran = $createKehadiran->handle($this->validated($request));

        return response()->json(['data' => $this->row($kehadiran)], 201);
    }

    public function update(
        Request $request,
        AttendanceEntry $kehadiran,
        UpdateKehadiranService $updateKehadiran,
    ): JsonResponse {
        $updateKehadiran->handle($kehadiran, $this->validated($request, $kehadiran));

        return response()->json(['data' => $this->row($kehadiran)]);
    }

    public function destroy(AttendanceEntry $kehadiran, DeleteKehadiranService $deleteKehadiran): Response
    {
        $deleteKehadiran->handle($kehadiran);

        return response()->noContent();
    }

    public function template(Request $request, ExportKehadiranService $exportKehadiran)
    {
        [$bulan, $tahun] = $this->periode($request);
        $path = $exportKehadiran->handle($bulan, $tahun);

        return response()
            ->download($path, 'kehadiran-'.$tahun.'-'.str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function import(Request $request, ImportKehadiranService $importKehadiran): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ]);
        [$bulan, $tahun] = $this->periode($request);

        return response()->json([
            'hasil' => $importKehadiran->handle($request->file('file'), $bulan, $tahun, ! $request->boolean('preview')),
        ]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function periode(Request $request): array
    {
        $data = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        return [
            (int) ($data['bulan'] ?? now()->month),
            (int) ($data['tahun'] ?? now()->year),
        ];
    }

    /**
     * @return array{employee_id: int, bulan: int, tahun: int, jumlah: int}
     */
    private function validated(Request $request, ?AttendanceEntry $kehadiran = null): array
    {
        return $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('attendance_entries', 'bulan')
                    ->where('employee_id', $request->integer('employee_id'))
                    ->where('tahun', $request->integer('tahun'))
                    ->ignore($kehadiran?->id),
            ],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'jumlah' => ['required', 'integer', 'min:0', 'max:31'],
        ]);
    }

    /**
     * @return array{id: int, employee_id: int, jumlah: int, input: ?string}
     */
    private function row(AttendanceEntry $kehadiran): array
    {
        return [
            'id' => $kehadiran->id,
            'employee_id' => $kehadiran->employee_id,
            'jumlah' => (int) $kehadiran->jumlah,
            'input' => $kehadiran->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
