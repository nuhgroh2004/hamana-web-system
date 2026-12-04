<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\Project\CreateProjectService;
use App\Services\Project\DeleteProjectService;
use App\Services\Project\GetProjectsService;
use App\Services\Project\UpdateProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(GetProjectsService $getProjects): JsonResponse
    {
        return response()->json(['data' => $getProjects->handle()]);
    }

    public function store(Request $request, CreateProjectService $createProject): JsonResponse
    {
        abort_unless($request->user()?->canAccess('project-create'), 403);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'data' => $this->payload($createProject->handle($data)),
        ], 201);
    }

    public function update(
        Request $request,
        Project $project,
        UpdateProjectService $updateProject,
    ): JsonResponse {
        abort_unless($request->user()?->canAccess('project-edit'), 403);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'data' => $this->payload($updateProject->handle($project, $data)),
        ]);
    }

    public function destroy(Project $project, Request $request, DeleteProjectService $deleteProject): JsonResponse
    {
        abort_unless($request->user()?->canAccess('project-delete'), 403);

        $deleteProject->handle($project);

        return response()->json(null, 204);
    }

    private function payload(Project $project): array
    {
        return [
            'id' => $project->id,
            'nama' => $project->nama,
            'deskripsi' => $project->deskripsi,
        ];
    }
}
