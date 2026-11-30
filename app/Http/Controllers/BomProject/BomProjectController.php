<?php

namespace App\Http\Controllers\BomProject;

use App\Http\Controllers\Controller;
use App\Models\BomProject;
use App\Services\BomProject\CreateBomProjectService;
use App\Services\BomProject\DeleteBomProjectService;
use App\Services\BomProject\GetBomProjectsService;
use App\Services\BomProject\UpdateBomProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BomProjectController extends Controller
{
    public function index(GetBomProjectsService $getProjects): JsonResponse
    {
        return response()->json(['data' => $getProjects->handle()]);
    }

    public function store(Request $request, CreateBomProjectService $createProject): JsonResponse
    {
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
        BomProject $project,
        UpdateBomProjectService $updateProject,
    ): JsonResponse {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'data' => $this->payload($updateProject->handle($project, $data)),
        ]);
    }

    public function destroy(BomProject $project, DeleteBomProjectService $deleteProject): JsonResponse
    {
        $deleteProject->handle($project);

        return response()->json(null, 204);
    }

    private function payload(BomProject $project): array
    {
        return [
            'id' => $project->id,
            'nama' => $project->nama,
            'deskripsi' => $project->deskripsi,
        ];
    }
}
