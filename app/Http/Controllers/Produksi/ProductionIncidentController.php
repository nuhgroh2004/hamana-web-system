<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\ProductionIncident;
use App\Services\DashboardProduksi\CreateIncidentService;
use App\Services\DashboardProduksi\DeleteIncidentService;
use App\Services\DashboardProduksi\UpdateIncidentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductionIncidentController extends Controller
{
    public function store(Request $request, CreateIncidentService $createIncident): JsonResponse
    {
        $data = $request->validate($this->rules());

        return response()->json([
            'data' => $createIncident->handle($data),
        ], 201);
    }

    public function update(
        Request $request,
        ProductionIncident $incident,
        UpdateIncidentService $updateIncident,
    ): JsonResponse {
        $data = $request->validate($this->rules());

        return response()->json([
            'data' => $updateIncident->handle($incident, $data),
        ]);
    }

    public function destroy(ProductionIncident $incident, DeleteIncidentService $deleteIncident): JsonResponse
    {
        $deleteIncident->handle($incident);

        return response()->json(null, 204);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'project_id' => ['nullable', 'integer', 'exists:production_projects,id'],
            'date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:150'],
            'severity' => ['required', 'in:Tinggi,Sedang,Rendah'],
            'step' => ['required', 'integer', 'between:0,7'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
