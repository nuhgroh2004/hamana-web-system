<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\PengaturanBpjsTk;
use App\Services\Payroll\CreatePengaturanBpjsTkService;
use App\Services\Payroll\DeletePengaturanBpjsTkService;
use App\Services\Payroll\GetPengaturanBpjsTkService;
use App\Services\Payroll\UpdatePengaturanBpjsTkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengaturanBpjsTkController extends Controller
{
    public function index(GetPengaturanBpjsTkService $getPengaturan): JsonResponse
    {
        return response()->json(['data' => $getPengaturan->handle()]);
    }

    public function store(Request $request, CreatePengaturanBpjsTkService $createPengaturan): JsonResponse
    {
        return response()->json([
            'data' => $this->payload($createPengaturan->handle($request->validate($this->rules($request)))),
        ], 201);
    }

    public function update(
        Request $request,
        PengaturanBpjsTk $pengaturan,
        UpdatePengaturanBpjsTkService $updatePengaturan,
    ): JsonResponse {
        return response()->json([
            'data' => $this->payload(
                $updatePengaturan->handle($pengaturan, $request->validate($this->rules($request, $pengaturan)))
            ),
        ]);
    }

    public function destroy(
        PengaturanBpjsTk $pengaturan,
        DeletePengaturanBpjsTkService $deletePengaturan,
    ): JsonResponse {
        $deletePengaturan->handle($pengaturan);

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?PengaturanBpjsTk $row = null): array
    {
        $unique = Rule::unique('pengaturan_bpjs_tk', 'bulan_mulai')
            ->where(fn ($query) => $query->where('tahun_mulai', $request->integer('tahun_mulai')))
            ->ignore($row?->id);

        $rules = [
            'batas_upah' => ['required', 'numeric', 'min:0'],
            'bulan_mulai' => ['required', 'integer', 'between:1,12', $unique],
            'tahun_mulai' => ['required', 'integer', 'between:2000,2100'],
        ];

        foreach (['jkk', 'jkm_c', 'jht_c', 'jht_e', 'jp_c', 'jp_e'] as $field) {
            $rules[$field] = ['required', 'numeric', 'between:0,100'];
        }

        return $rules;
    }

    /**
     * @return array<string, int|float>
     */
    private function payload(PengaturanBpjsTk $row): array
    {
        return [
            'id' => $row->id,
            'jkk' => (float) $row->jkk,
            'jkm_c' => (float) $row->jkm_c,
            'jht_c' => (float) $row->jht_c,
            'jht_e' => (float) $row->jht_e,
            'jp_c' => (float) $row->jp_c,
            'jp_e' => (float) $row->jp_e,
            'batas_upah' => (float) $row->batas_upah,
            'bulan_mulai' => (int) $row->bulan_mulai,
            'tahun_mulai' => (int) $row->tahun_mulai,
        ];
    }
}
