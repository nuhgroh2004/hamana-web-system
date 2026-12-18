<?php

namespace App\Http\Controllers\DataAdmin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeAlasanResign;
use App\Services\DataAdmin\CreateAlasanResignService;
use App\Services\DataAdmin\DeleteAlasanResignService;
use App\Services\DataAdmin\GetAlasanResignService;
use App\Services\DataAdmin\UpdateAlasanResignService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlasanResignController extends Controller
{
    public function index(Request $request, GetAlasanResignService $getAlasanResign)
    {
        return response()->json($getAlasanResign->handle([
            'search' => $request->query('search'),
        ]));
    }

    public function store(Request $request, CreateAlasanResignService $createAlasanResign)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('employee_alasan_resigns', 'nama')],
        ]);

        return response()->json([
            'data' => $this->payload($createAlasanResign->handle($data)),
        ], 201);
    }

    public function update(
        Request $request,
        EmployeeAlasanResign $alasanResign,
        UpdateAlasanResignService $updateAlasanResign,
    ) {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('employee_alasan_resigns', 'nama')->ignore($alasanResign->id),
            ],
        ]);

        return response()->json([
            'data' => $this->payload($updateAlasanResign->handle($alasanResign, $data)),
        ]);
    }

    public function destroy(EmployeeAlasanResign $alasanResign, DeleteAlasanResignService $deleteAlasanResign)
    {
        $deleteAlasanResign->handle($alasanResign);

        return response()->noContent();
    }

    /**
     * Build the JSON payload for one resign reason.
     */
    private function payload(EmployeeAlasanResign $alasanResign): array
    {
        return [
            'id' => $alasanResign->id,
            'nama' => $alasanResign->nama,
        ];
    }
}
