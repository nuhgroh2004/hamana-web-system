<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Adjustment;
use App\Services\Payroll\CreateAdjustmentService;
use App\Services\Payroll\DeleteAdjustmentService;
use App\Services\Payroll\GetAdjustmentService;
use App\Services\Payroll\ImportAdjustmentService;
use App\Services\Payroll\TemplateAdjustmentService;
use App\Services\Payroll\UpdateAdjustmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdjustmentController extends Controller
{
    public function index(GetAdjustmentService $getAdjustment): JsonResponse
    {
        return response()->json($getAdjustment->handle());
    }

    public function store(Request $request, CreateAdjustmentService $createAdjustment): JsonResponse
    {
        $adjustment = $createAdjustment->handle($this->validated($request));

        return response()->json([
            'data' => [
                'id' => $adjustment->id,
                'diperbarui' => ! $adjustment->wasRecentlyCreated,
            ],
        ], $adjustment->wasRecentlyCreated ? 201 : 200);
    }

    public function update(
        Request $request,
        Adjustment $adjustment,
        UpdateAdjustmentService $updateAdjustment,
    ): JsonResponse {
        $updateAdjustment->handle($adjustment, $this->validated($request, $adjustment));

        return response()->json(['data' => ['id' => $adjustment->id]]);
    }

    public function destroy(Adjustment $adjustment, DeleteAdjustmentService $deleteAdjustment): Response
    {
        $deleteAdjustment->handle($adjustment);

        return response()->noContent();
    }

    public function template(TemplateAdjustmentService $templateAdjustment)
    {
        $path = $templateAdjustment->handle();

        return response()
            ->download($path, 'template-import-adjustment.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function import(Request $request, ImportAdjustmentService $importAdjustment): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ]);

        return response()->json([
            'hasil' => $importAdjustment->handle($request->file('file'), ! $request->boolean('preview')),
        ]);
    }

    /**
     * @return array{employee_id: int, bulan: int, tahun: int, proporsional: float, deduction: float, ket_proporsional: ?string, ket_deduction: ?string}
     */
    private function validated(Request $request, ?Adjustment $adjustment = null): array
    {
        $bulan = ['required', 'integer', 'between:1,12'];

        if ($adjustment) {
            $bulan[] = Rule::unique('adjustments', 'bulan')
                ->where('employee_id', $request->integer('employee_id'))
                ->where('tahun', $request->integer('tahun'))
                ->ignore($adjustment->id);
        }

        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'bulan' => $bulan,
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'proporsional' => ['nullable', 'numeric', 'between:-9999999999999,9999999999999'],
            'deduction' => ['nullable', 'numeric', 'between:-9999999999999,9999999999999'],
            'ket_proporsional' => ['nullable', 'string', 'max:255'],
            'ket_deduction' => ['nullable', 'string', 'max:255'],
        ]);

        $data['proporsional'] = round((float) ($data['proporsional'] ?? 0), 2);
        $data['deduction'] = round((float) ($data['deduction'] ?? 0), 2);

        if ($data['proporsional'] == 0 && $data['deduction'] == 0) {
            throw ValidationException::withMessages([
                'proporsional' => 'Isi minimal salah satu dari Adjustment Proporsional atau Adjustment Deduction.',
            ]);
        }

        $data['ket_proporsional'] = $this->keterangan($data['ket_proporsional'] ?? null, $data['proporsional']);
        $data['ket_deduction'] = $this->keterangan($data['ket_deduction'] ?? null, $data['deduction']);

        return $data;
    }

    private function keterangan(?string $keterangan, float $nominal): ?string
    {
        $keterangan = trim((string) $keterangan);

        return $nominal != 0 && $keterangan !== '' ? $keterangan : null;
    }
}
