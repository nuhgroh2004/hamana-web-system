<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Services\Payroll\CreateHariLiburService;
use App\Services\Payroll\DeleteHariLiburService;
use App\Services\Payroll\GetHariLiburService;
use App\Services\Payroll\SyncHariLiburService;
use App\Services\Payroll\UpdateHariLiburService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class HariLiburController extends Controller
{
    public function index(GetHariLiburService $getHariLibur): JsonResponse
    {
        return response()->json(['data' => $getHariLibur->handle()]);
    }

    public function store(Request $request, CreateHariLiburService $createHariLibur): JsonResponse
    {
        $holiday = $createHariLibur->handle($this->validated($request));

        return response()->json(['data' => $this->payload($holiday)], 201);
    }

    public function update(
        Request $request,
        Holiday $hariLibur,
        UpdateHariLiburService $updateHariLibur,
    ): JsonResponse {
        $holiday = $updateHariLibur->handle($hariLibur, $this->validated($request, $hariLibur));

        return response()->json(['data' => $this->payload($holiday)]);
    }

    public function destroy(Holiday $hariLibur, DeleteHariLiburService $deleteHariLibur)
    {
        $deleteHariLibur->handle($hariLibur);

        return response()->noContent();
    }

    public function sync(Request $request, SyncHariLiburService $syncHariLibur): JsonResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        try {
            $hasil = $syncHariLibur->handle((int) $data['tahun']);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal mengambil data hari libur dari API.'], 502);
        }

        return response()->json(['hasil' => $hasil]);
    }

    /**
     * @return array{tanggal: string, nama: string}
     */
    private function validated(Request $request, ?Holiday $holiday = null): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('holidays', 'tanggal')->ignore($holiday?->id),
            ],
        ]);

        $data['nama'] = trim($data['nama']);

        if ($data['nama'] === '') {
            throw ValidationException::withMessages(['nama' => 'Keterangan wajib diisi.']);
        }

        return $data;
    }

    /**
     * @return array{id: int, tanggal: string, nama: string}
     */
    private function payload(Holiday $holiday): array
    {
        return [
            'id' => $holiday->id,
            'tanggal' => $holiday->tanggal->toDateString(),
            'nama' => $holiday->nama,
        ];
    }
}
