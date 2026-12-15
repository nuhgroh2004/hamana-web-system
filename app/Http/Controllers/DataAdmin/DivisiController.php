<?php

namespace App\Http\Controllers\DataAdmin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDivisi;
use App\Services\DataAdmin\CreateDivisiService;
use App\Services\DataAdmin\DeleteDivisiService;
use App\Services\DataAdmin\GetDivisiService;
use App\Services\DataAdmin\UpdateDivisiService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DivisiController extends Controller
{
    public function index(Request $request, GetDivisiService $getDivisi)
    {
        return response()->json($getDivisi->handle([
            'search' => $request->query('search'),
            'page' => $request->query('page', 1),
            'per_page' => $request->query('per_page', 10),
        ]));
    }

    public function store(Request $request, CreateDivisiService $createDivisi)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('employee_divisis', 'nama')],
        ]);

        return response()->json([
            'data' => $this->payload($createDivisi->handle($data)),
        ], 201);
    }

    public function update(
        Request $request,
        EmployeeDivisi $divisi,
        UpdateDivisiService $updateDivisi,
    ) {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('employee_divisis', 'nama')->ignore($divisi->id),
            ],
        ]);

        return response()->json([
            'data' => $this->payload($updateDivisi->handle($divisi, $data)),
        ]);
    }

    public function destroy(EmployeeDivisi $divisi, DeleteDivisiService $deleteDivisi)
    {
        $deleteDivisi->handle($divisi);

        return response()->noContent();
    }

    /**
     * Build the JSON payload for one divisi.
     */
    private function payload(EmployeeDivisi $divisi): array
    {
        return [
            'id' => $divisi->id,
            'nama' => $divisi->nama,
        ];
    }
}
