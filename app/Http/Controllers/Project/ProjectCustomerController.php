<?php

namespace App\Http\Controllers\Project;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectCustomer;
use App\Models\ProjectType;
use App\Services\Project\CreateProjectCustomerService;
use App\Services\Project\DeleteProjectCustomerService;
use App\Services\Project\GetProjectCustomersService;
use App\Services\Project\UpdateProjectCustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectCustomerController extends Controller
{
    public function index(
        Project $project,
        ProjectType $type,
        GetProjectCustomersService $getCustomers,
    ): JsonResponse {
        $this->ensureTypeBelongsToProject($project, $type);

        return response()->json(['data' => $getCustomers->handle($type)]);
    }

    public function store(
        Project $project,
        ProjectType $type,
        Request $request,
        CreateProjectCustomerService $createCustomer,
    ): JsonResponse {
        $this->ensureTypeBelongsToProject($project, $type);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'data' => $this->payload($createCustomer->handle($type, $data)),
        ], 201);
    }

    public function update(
        Project $project,
        ProjectType $type,
        ProjectCustomer $customer,
        Request $request,
        UpdateProjectCustomerService $updateCustomer,
    ): JsonResponse {
        $this->ensureCustomerBelongsToType($project, $type, $customer);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json([
            'data' => $this->payload($updateCustomer->handle($customer, $data)),
        ]);
    }

    public function destroy(
        Project $project,
        ProjectType $type,
        ProjectCustomer $customer,
        DeleteProjectCustomerService $deleteCustomer,
    ): JsonResponse {
        $this->ensureCustomerBelongsToType($project, $type, $customer);

        $deleteCustomer->handle($customer);

        return response()->json(null, 204);
    }

    public function saveSheet(
        Project $project,
        ProjectType $type,
        ProjectCustomer $customer,
        Request $request,
    ): JsonResponse {
        $this->ensureCustomerBelongsToType($project, $type, $customer);

        $user = $request->user();
        $full = (bool) $user?->canAccess('project-bom-edit');
        $drawing = (bool) $user?->canAccess('project-bom-engineering');

        abort_unless($full || $drawing, 403, 'Anda hanya dapat melihat BOM Part Fabrikasi.');

        $data = $request->validate([
            'sheet' => ['required', 'array'],
            'sheet.rows' => ['required', 'array', 'max:5000'],
            'sheet.rows.*' => ['array', 'max:30'],
            'sheet.rows.*.*' => ['nullable', 'string', 'max:2000'],
            'sheet.widths' => ['nullable', 'array', 'max:30'],
            'sheet.widths.*' => ['nullable', 'integer', 'min:20', 'max:2000'],
            'sheet.heights' => ['nullable', 'array', 'max:5000'],
            'sheet.heights.*' => ['nullable', 'integer', 'min:20', 'max:500'],
        ]);

        // Engineering hanya boleh mengubah kolom E (Kode Drawing).
        if (! $full) {
            $before = $customer->sheet['rows'] ?? [];
            $after = $data['sheet']['rows'];

            for ($i = 0, $rows = max(count($before), count($after)); $i < $rows; $i++) {
                $old = $before[$i] ?? [];
                $new = $after[$i] ?? [];

                for ($c = 0, $cols = max(count($old), count($new)); $c < $cols; $c++) {
                    if ($c !== 4 && trim((string) ($old[$c] ?? '')) !== trim((string) ($new[$c] ?? ''))) {
                        abort(403, 'Engineering hanya boleh mengubah Kode Drawing.');
                    }
                }
            }
        }

        $customer->sheet = $data['sheet'];
        $customer->save();

        return response()->json(['saved_at' => now()->toIso8601String()]);
    }

    private function ensureTypeBelongsToProject(Project $project, ProjectType $type): void
    {
        abort_unless((int) $type->project_id === (int) $project->id, 404);
    }

    private function ensureCustomerBelongsToType(
        Project $project,
        ProjectType $type,
        ProjectCustomer $customer,
    ): void {
        $this->ensureTypeBelongsToProject($project, $type);

        abort_unless((int) $customer->project_type_id === (int) $type->id, 404);
    }

    private function payload(ProjectCustomer $customer): array
    {
        return [
            'id' => $customer->id,
            'nama' => $customer->nama,
            'deskripsi' => $customer->deskripsi,
            'created_at' => $customer->created_at?->toIso8601String(),
            'updated_at' => $customer->updated_at?->toIso8601String(),
        ];
    }
}
