<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Lembur;
use App\Services\Payroll\CreateLemburService;
use App\Services\Payroll\DeleteLemburService;
use App\Services\Payroll\ExportLemburService;
use App\Services\Payroll\GetLemburService;
use App\Services\Payroll\ImportLemburService;
use App\Services\Payroll\TemplateLemburService;
use App\Services\Payroll\UpdateLemburService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class LemburController extends Controller
{
    public function index(GetLemburService $getLembur): JsonResponse
    {
        return response()->json($getLembur->handle());
    }

    public function store(Request $request, CreateLemburService $createLembur): JsonResponse
    {
        $lembur = $createLembur->handle($this->validated($request));

        return response()->json(['data' => ['id' => $lembur->id]], 201);
    }

    public function update(
        Request $request,
        Lembur $lembur,
        UpdateLemburService $updateLembur,
    ): JsonResponse {
        $updateLembur->handle($lembur, $this->validated($request, $lembur));

        return response()->json(['data' => ['id' => $lembur->id]]);
    }

    public function destroy(Lembur $lembur, DeleteLemburService $deleteLembur): Response
    {
        $deleteLembur->handle($lembur);

        return response()->noContent();
    }

    public function export(Request $request, ExportLemburService $exportLembur)
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $dari = $data['dari'] ?? null;
        $sampai = $data['sampai'] ?? null;

        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $path = $exportLembur->handle($dari, $sampai);
        $nama = 'rekap-lembur-'.($dari ?: 'awal').'-'.($sampai ?: 'akhir').'.xlsx';

        return response()
            ->download($path, $nama, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function template(TemplateLemburService $templateLembur)
    {
        $path = $templateLembur->handle();

        return response()
            ->download($path, 'template-import-lembur.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function import(Request $request, ImportLemburService $importLembur): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ]);

        return response()->json([
            'hasil' => $importLembur->handle($request->file('file')),
        ]);
    }

    /**
     * @return array{employee_id: int, tanggal: string, jam_masuk: string, jam_keluar: string}
     */
    private function validated(Request $request, ?Lembur $lembur = null): array
    {
        return $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('lemburs', 'tanggal')
                    ->where('employee_id', $request->integer('employee_id'))
                    ->ignore($lembur?->id),
            ],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_keluar' => ['required', 'date_format:H:i'],
        ]);
    }
}
