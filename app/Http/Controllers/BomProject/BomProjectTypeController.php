<?php

namespace App\Http\Controllers\BomProject;

use App\Http\Controllers\Controller;
use App\Models\BomProject;
use App\Models\BomProjectType;
use App\Services\BomProject\CreateBomProjectTypeService;
use App\Services\BomProject\DeleteBomProjectTypeService;
use App\Services\BomProject\GetBomProjectTypesService;
use App\Services\BomProject\UpdateBomProjectTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BomProjectTypeController extends Controller
{
    public function index(BomProject $project, GetBomProjectTypesService $getTypes): JsonResponse
    {
        return response()->json(['data' => $getTypes->handle($project)]);
    }

    public function store(
        BomProject $project,
        Request $request,
        CreateBomProjectTypeService $createType,
    ): JsonResponse {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
        ]);

        return response()->json([
            'data' => $this->payload($createType->handle($project, $data)),
        ], 201);
    }

    public function update(
        BomProject $project,
        BomProjectType $type,
        Request $request,
        UpdateBomProjectTypeService $updateType,
    ): JsonResponse {
        $this->ensureTypeBelongsToProject($project, $type);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
        ]);

        return response()->json([
            'data' => $this->payload($updateType->handle($type, $data)),
        ]);
    }

    public function destroy(
        BomProject $project,
        BomProjectType $type,
        DeleteBomProjectTypeService $deleteType,
    ): JsonResponse {
        $this->ensureTypeBelongsToProject($project, $type);

        $deleteType->handle($type);

        return response()->json(null, 204);
    }

    private function ensureTypeBelongsToProject(BomProject $project, BomProjectType $type): void
    {
        abort_unless((int) $type->bom_project_id === (int) $project->id, 404);
    }

    private function payload(BomProjectType $type): array
    {
        return [
            'id' => $type->id,
            'nama' => $type->nama,
        ];
    }
}
