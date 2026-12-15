<?php

namespace App\Http\Controllers\DataAdmin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDepartement;
use App\Services\DataAdmin\CreateDepartementService;
use App\Services\DataAdmin\DeleteDepartementService;
use App\Services\DataAdmin\GetDepartementService;
use App\Services\DataAdmin\UpdateDepartementService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartementController extends Controller
{
    public function index(Request $request, GetDepartementService $getDepartement)
    {
        return response()->json($getDepartement->handle([
            'search' => $request->query('search'),
            'page' => $request->query('page', 1),
            'per_page' => $request->query('per_page', 10),
        ]));
    }

    public function store(Request $request, CreateDepartementService $createDepartement)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('employee_departements', 'nama')],
        ]);

        return response()->json([
            'data' => $this->payload($createDepartement->handle($data)),
        ], 201);
    }

    public function update(
        Request $request,
        EmployeeDepartement $departement,
        UpdateDepartementService $updateDepartement,
    ) {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('employee_departements', 'nama')->ignore($departement->id),
            ],
        ]);

        return response()->json([
            'data' => $this->payload($updateDepartement->handle($departement, $data)),
        ]);
    }

    public function destroy(EmployeeDepartement $departement, DeleteDepartementService $deleteDepartement)
    {
        $deleteDepartement->handle($departement);

        return response()->noContent();
    }

    /**
     * Build the JSON payload for one departement.
     */
    private function payload(EmployeeDepartement $departement): array
    {
        return [
            'id' => $departement->id,
            'nama' => $departement->nama,
        ];
    }
}
