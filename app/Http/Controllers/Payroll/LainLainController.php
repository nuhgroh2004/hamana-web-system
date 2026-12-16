<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\LainLain;
use App\Services\Payroll\CreateLainLainService;
use App\Services\Payroll\DeleteLainLainService;
use App\Services\Payroll\GetLainLainService;
use App\Services\Payroll\ImportLainLainService;
use App\Services\Payroll\TemplateLainLainService;
use App\Services\Payroll\UpdateLainLainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LainLainController extends Controller
{
    public function index(GetLainLainService $getLainLain): JsonResponse
    {
        return response()->json($getLainLain->handle());
    }

    public function store(Request $request, CreateLainLainService $createLainLain): JsonResponse
    {
        $lainLain = $createLainLain->handle($this->validated($request));

        return response()->json([
            'data' => [
                'id' => $lainLain->id,
                'diperbarui' => ! $lainLain->wasRecentlyCreated,
            ],
        ], $lainLain->wasRecentlyCreated ? 201 : 200);
    }

    public function update(
        Request $request,
        LainLain $lainLain,
        UpdateLainLainService $updateLainLain,
    ): JsonResponse {
        $updateLainLain->handle($lainLain, $this->validated($request, $lainLain));

        return response()->json(['data' => ['id' => $lainLain->id]]);
    }

    public function destroy(LainLain $lainLain, DeleteLainLainService $deleteLainLain): Response
    {
        $deleteLainLain->handle($lainLain);

        return response()->noContent();
    }

    public function template(TemplateLainLainService $templateLainLain)
    {
        $path = $templateLainLain->handle();

        return response()
            ->download($path, 'template-import-tunjangan-lain-lain.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function import(Request $request, ImportLainLainService $importLainLain): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ]);

        return response()->json([
            'hasil' => $importLainLain->handle($request->file('file'), ! $request->boolean('preview')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?LainLain $lainLain = null): array
    {
        $bulan = ['required', 'integer', 'between:1,12'];

        if ($lainLain) {
            $bulan[] = Rule::unique('lain_lains', 'bulan')
                ->where('employee_id', $request->integer('employee_id'))
                ->where('tahun', $request->integer('tahun'))
                ->ignore($lainLain->id);
        }

        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'bulan' => $bulan,
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'project' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'kompensasi' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'others' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'thr' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'bonus' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'ket_project' => ['nullable', 'string', 'max:255'],
            'ket_kompensasi' => ['nullable', 'string', 'max:255'],
            'ket_others' => ['nullable', 'string', 'max:255'],
            'ket_thr' => ['nullable', 'string', 'max:255'],
            'ket_bonus' => ['nullable', 'string', 'max:255'],
            'kom_mode' => ['nullable', Rule::in(['kompensasi', 'pkwt'])],
            'kom_bulan' => ['nullable', 'required_if:kom_mode,pkwt', 'integer', 'between:1,120'],
        ]);

        foreach (['project', 'kompensasi', 'others', 'thr', 'bonus'] as $kolom) {
            $data[$kolom] = round((float) ($data[$kolom] ?? 0), 2);
            $data['ket_'.$kolom] = $this->keterangan($data['ket_'.$kolom] ?? null, $data[$kolom]);
        }

        $pkwt = ($data['kom_mode'] ?? 'kompensasi') === 'pkwt';
        $adaNominal = $data['project'] > 0
            || $data['others'] > 0
            || $data['thr'] > 0
            || $data['bonus'] > 0
            || ($pkwt ? ($data['kom_bulan'] ?? 0) > 0 : $data['kompensasi'] > 0);

        if (! $adaNominal) {
            throw ValidationException::withMessages([
                'project' => 'Isi minimal salah satu nominal tunjangan lain-lain.',
            ]);
        }

        if ($pkwt) {
            $data['ket_kompensasi'] = 'kompensasi pkwt';
        }

        return $data;
    }

    private function keterangan(?string $keterangan, float $nominal): ?string
    {
        $keterangan = trim((string) $keterangan);

        return $nominal > 0 && $keterangan !== '' ? $keterangan : null;
    }
}
