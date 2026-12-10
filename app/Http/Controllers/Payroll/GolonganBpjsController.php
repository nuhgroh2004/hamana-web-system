<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\GolonganBpjs;
use App\Services\Payroll\CreateGolonganBpjsService;
use App\Services\Payroll\DeleteGolonganBpjsService;
use App\Services\Payroll\GetGolonganBpjsService;
use App\Services\Payroll\UpdateGolonganBpjsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GolonganBpjsController extends Controller
{
    public function index(GetGolonganBpjsService $getGolongan): JsonResponse
    {
        return response()->json(['data' => $getGolongan->handle()]);
    }

    public function store(Request $request, CreateGolonganBpjsService $createGolongan): JsonResponse
    {
        return response()->json([
            'data' => $this->payload($createGolongan->handle($request->validate($this->rules($request)))),
        ], 201);
    }

    public function update(
        Request $request,
        GolonganBpjs $golongan,
        UpdateGolonganBpjsService $updateGolongan,
    ): JsonResponse {
        return response()->json([
            'data' => $this->payload(
                $updateGolongan->handle($golongan, $request->validate($this->rules($request, $golongan)))
            ),
        ]);
    }

    public function destroy(GolonganBpjs $golongan, DeleteGolonganBpjsService $deleteGolongan)
    {
        $deleteGolongan->handle($golongan);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?GolonganBpjs $row = null): array
    {
        return [
            'kode' => ['required', 'string', 'max:50', Rule::unique('golongan_bpjs', 'kode')->ignore($row?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'jkk' => ['boolean'],
            'jkm' => ['boolean'],
            'jht' => ['boolean'],
            'jp' => ['boolean'],
            'reg' => ['boolean'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(GolonganBpjs $row): array
    {
        return [
            'id' => $row->id,
            'kode' => $row->kode,
            'nama' => $row->nama,
            'jkk' => $row->jkk,
            'jkm' => $row->jkm,
            'jht' => $row->jht,
            'jp' => $row->jp,
            'reg' => $row->reg,
            'keterangan' => (string) $row->keterangan,
        ];
    }
}
