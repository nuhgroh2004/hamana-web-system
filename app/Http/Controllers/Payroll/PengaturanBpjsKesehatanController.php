<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PengaturanBpjsKesehatan;
use App\Services\Payroll\CreatePengaturanBpjsKesehatanService;
use App\Services\Payroll\DeletePengaturanBpjsKesehatanService;
use App\Services\Payroll\GetPengaturanBpjsKesehatanService;
use App\Services\Payroll\UpdatePengaturanBpjsKesehatanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengaturanBpjsKesehatanController extends Controller
{
    public function index(GetPengaturanBpjsKesehatanService $getPengaturan): JsonResponse
    {
        return response()->json(['data' => $getPengaturan->handle()]);
    }

    public function store(Request $request, CreatePengaturanBpjsKesehatanService $createPengaturan): JsonResponse
    {
        return response()->json([
            'data' => $this->payload($createPengaturan->handle($request->validate($this->rules($request)))),
        ], 201);
    }

    public function update(
        Request $request,
        PengaturanBpjsKesehatan $pengaturan,
        UpdatePengaturanBpjsKesehatanService $updatePengaturan,
    ): JsonResponse {
        return response()->json([
            'data' => $this->payload(
                $updatePengaturan->handle($pengaturan, $request->validate($this->rules($request, $pengaturan)))
            ),
        ]);
    }

    public function destroy(
        PengaturanBpjsKesehatan $pengaturan,
        DeletePengaturanBpjsKesehatanService $deletePengaturan,
    ) {
        $deletePengaturan->handle($pengaturan);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?PengaturanBpjsKesehatan $row = null): array
    {
        $unique = Rule::unique('pengaturan_bpjs_kesehatan', 'bulan_mulai')
            ->where(fn ($query) => $query->where('tahun_mulai', $request->integer('tahun_mulai')))
            ->ignore($row?->id);

        $rules = [
            'batas_upah' => ['required', 'numeric', 'min:0'],
            'bulan_mulai' => ['required', 'integer', 'between:1,12', $unique],
            'tahun_mulai' => ['required', 'integer', 'between:2000,2100'],
        ];

        foreach (['reguler_c', 'reguler_e', 'dependent_1', 'dependent_2', 'dependent_3'] as $field) {
            $rules[$field] = ['required', 'numeric', 'between:0,100'];
        }

        return $rules;
    }

    /**
     * @return array<string, int|float>
     */
    private function payload(PengaturanBpjsKesehatan $row): array
    {
        return [
            'id' => $row->id,
            'reguler_c' => (float) $row->reguler_c,
            'reguler_e' => (float) $row->reguler_e,
            'dependent_1' => (float) $row->dependent_1,
            'dependent_2' => (float) $row->dependent_2,
            'dependent_3' => (float) $row->dependent_3,
            'batas_upah' => (float) $row->batas_upah,
            'bulan_mulai' => (int) $row->bulan_mulai,
            'tahun_mulai' => (int) $row->tahun_mulai,
        ];
    }
}
