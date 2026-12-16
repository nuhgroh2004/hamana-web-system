<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\ProductionProject;
use App\Services\DashboardProduksi\CreateProjectService;
use App\Services\DashboardProduksi\DeleteProjectService;
use App\Services\DashboardProduksi\UpdateProjectService;
use App\Services\DashboardProduksi\UpdateProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductionProjectController extends Controller
{
    public function store(Request $request, CreateProjectService $createProject): JsonResponse
    {
        $data = $request->validate($this->rules());

        return response()->json([
            'data' => $createProject->handle($data),
        ], 201);
    }

    public function update(
        Request $request,
        ProductionProject $project,
        UpdateProjectService $updateProject,
    ): JsonResponse {
        $data = $request->validate($this->rules($project));

        return response()->json([
            'data' => $updateProject->handle($project, $data),
        ]);
    }

    public function destroy(ProductionProject $project, DeleteProjectService $deleteProject): JsonResponse
    {
        $deleteProject->handle($project);

        return response()->json(null, 204);
    }

    public function progress(
        Request $request,
        ProductionProject $project,
        UpdateProgressService $updateProgress,
    ): JsonResponse {
        $data = $request->validate([
            'step' => ['required', 'integer', 'between:0,7'],
            'percent' => ['required', 'integer', 'between:0,100'],
        ]);

        return response()->json([
            'data' => $updateProgress->handle($project, $data['step'], $data['percent']),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(?ProductionProject $project = null): array
    {
        return [
            'production_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('production_projects', 'production_number')->ignore($project?->id),
            ],
            'model' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', 'max:100'],
            'customer' => ['required', 'string', 'max:150'],
            'started_at' => ['nullable', 'date'],
            'finished_at' => ['nullable', 'date'],
            'defect_status' => ['nullable', Rule::in(['Tidak ada', 'Ada defect', 'Sudah diperbaiki'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'step' => ['nullable', 'integer', 'between:0,7'],
        ];
    }
}
