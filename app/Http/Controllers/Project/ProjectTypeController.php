<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectType;
use App\Services\Project\CreateProjectTypeService;
use App\Services\Project\DeleteProjectTypeService;
use App\Services\Project\GetProjectTypesService;
use App\Services\Project\UpdateProjectTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectTypeController extends Controller
{
    public function index(Project $project, GetProjectTypesService $getTypes): JsonResponse
    {
        return response()->json(['data' => $getTypes->handle($project)]);
    }

    public function store(
        Project $project,
        Request $request,
        CreateProjectTypeService $createType,
    ): JsonResponse {
        abort_unless($request->user()?->canAccess('project-create'), 403);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
        ]);

        return response()->json([
            'data' => $this->payload($createType->handle($project, $data)),
        ], 201);
    }

    public function update(
        Project $project,
        ProjectType $type,
        Request $request,
        UpdateProjectTypeService $updateType,
    ): JsonResponse {
        abort_unless($request->user()?->canAccess('project-edit'), 403);

        $this->ensureTypeBelongsToProject($project, $type);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
        ]);

        return response()->json([
            'data' => $this->payload($updateType->handle($type, $data)),
        ]);
    }

    public function destroy(
        Project $project,
        ProjectType $type,
        Request $request,
        DeleteProjectTypeService $deleteType,
    ): JsonResponse {
        abort_unless($request->user()?->canAccess('project-delete'), 403);

        $this->ensureTypeBelongsToProject($project, $type);

        $deleteType->handle($type);

        return response()->json(null, 204);
    }

    private function ensureTypeBelongsToProject(Project $project, ProjectType $type): void
    {
        abort_unless((int) $type->project_id === (int) $project->id, 404);
    }

    private function payload(ProjectType $type): array
    {
        return [
            'id' => $type->id,
            'nama' => $type->nama,
        ];
    }
}
