<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Rapel;
use App\Services\Payroll\CreateRapelService;
use App\Services\Payroll\DeleteRapelService;
use App\Services\Payroll\ExportRapelService;
use App\Services\Payroll\GetRapelService;
use App\Services\Payroll\ImportRapelService;
use App\Services\Payroll\TemplateRapelService;
use App\Services\Payroll\UpdateRapelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class RapelController extends Controller
{
    public function index(GetRapelService $getRapel): JsonResponse
    {
        return response()->json($getRapel->handle());
    }

    public function store(Request $request, CreateRapelService $createRapel): JsonResponse
    {
        $rapel = $createRapel->handle($this->validated($request));

        return response()->json(['data' => ['id' => $rapel->id]], 201);
    }

    public function update(
        Request $request,
        Rapel $rapel,
        UpdateRapelService $updateRapel,
    ): JsonResponse {
        $updateRapel->handle($rapel, $this->validated($request, $rapel));

        return response()->json(['data' => ['id' => $rapel->id]]);
    }

    public function destroy(Rapel $rapel, DeleteRapelService $deleteRapel): Response
    {
        $deleteRapel->handle($rapel);

        return response()->noContent();
    }

    public function export(ExportRapelService $exportRapel)
    {
        $path = $exportRapel->handle();

        return response()
            ->download($path, 'data-rapel-'.now()->format('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function template(TemplateRapelService $templateRapel)
    {
        $path = $templateRapel->handle();

        return response()
            ->download($path, 'template-import-rapel.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function import(Request $request, ImportRapelService $importRapel): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ]);

        return response()->json([
            'hasil' => $importRapel->handle($request->file('file'), ! $request->boolean('preview')),
        ]);
    }

    /**
     * @return array{employee_id: int, bulan: int, tahun: int, jumlah: float}
     */
    private function validated(Request $request, ?Rapel $rapel = null): array
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('rapels', 'bulan')
                    ->where('employee_id', $request->integer('employee_id'))
                    ->where('tahun', $request->integer('tahun'))
                    ->ignore($rapel?->id),
            ],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'jumlah' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ]);

        $data['jumlah'] = round((float) $data['jumlah'], 2);

        return $data;
    }
}
