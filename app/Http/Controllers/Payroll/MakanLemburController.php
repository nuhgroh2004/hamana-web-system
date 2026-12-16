<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\MealAllowance;
use App\Services\Payroll\CreateMakanLemburService;
use App\Services\Payroll\DeleteMakanLemburService;
use App\Services\Payroll\ExportMakanLemburService;
use App\Services\Payroll\GetMakanLemburService;
use App\Services\Payroll\ImportMakanLemburService;
use App\Services\Payroll\TemplateMakanLemburService;
use App\Services\Payroll\UpdateMakanLemburService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MakanLemburController extends Controller
{
    public function index(GetMakanLemburService $getMakanLembur): JsonResponse
    {
        return response()->json($getMakanLembur->handle());
    }

    public function store(Request $request, CreateMakanLemburService $createMakanLembur): JsonResponse
    {
        $makanLembur = $createMakanLembur->handle($this->validated($request));

        return response()->json(['data' => ['id' => $makanLembur->id]], 201);
    }

    public function update(
        Request $request,
        MealAllowance $makanLembur,
        UpdateMakanLemburService $updateMakanLembur,
    ): JsonResponse {
        $updateMakanLembur->handle($makanLembur, $this->validated($request, $makanLembur));

        return response()->json(['data' => ['id' => $makanLembur->id]]);
    }

    public function destroy(MealAllowance $makanLembur, DeleteMakanLemburService $deleteMakanLembur): Response
    {
        $deleteMakanLembur->handle($makanLembur);

        return response()->noContent();
    }

    public function export(ExportMakanLemburService $exportMakanLembur)
    {
        $path = $exportMakanLembur->handle();

        return response()
            ->download($path, 'data-makan-lembur-'.now()->format('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function template(TemplateMakanLemburService $templateMakanLembur)
    {
        $path = $templateMakanLembur->handle();

        return response()
            ->download($path, 'template-import-makan-lembur.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function import(Request $request, ImportMakanLemburService $importMakanLembur): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ]);

        return response()->json([
            'hasil' => $importMakanLembur->handle($request->file('file'), ! $request->boolean('preview')),
        ]);
    }

    /**
     * @return array{employee_id: int, bulan: int, tahun: int, jumlah: float}
     */
    private function validated(Request $request, ?MealAllowance $makanLembur = null): array
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('meal_allowances', 'bulan')
                    ->where('employee_id', $request->integer('employee_id'))
                    ->where('tahun', $request->integer('tahun'))
                    ->ignore($makanLembur?->id),
            ],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'jumlah' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ]);

        $data['jumlah'] = round((float) $data['jumlah'], 2);

        return $data;
    }
}
