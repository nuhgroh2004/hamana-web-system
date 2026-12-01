<?php

namespace App\Http\Controllers\BomProject;

use App\Http\Controllers\Controller;
use App\Models\BomProject;
use App\Models\BomProjectCustomer;
use App\Models\BomProjectType;
use App\Services\BomProject\CreateBomProjectCustomerService;
use App\Services\BomProject\DeleteBomProjectCustomerService;
use App\Services\BomProject\GetBomProjectCustomersService;
use App\Services\BomProject\UpdateBomProjectCustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BomProjectCustomerController extends Controller
{
    public function index(
        BomProject $project,
        BomProjectType $type,
        GetBomProjectCustomersService $getCustomers,
    ): JsonResponse {
        $this->ensureTypeBelongsToProject($project, $type);

        return response()->json(['data' => $getCustomers->handle($type)]);
    }

    public function store(
        BomProject $project,
        BomProjectType $type,
        Request $request,
        CreateBomProjectCustomerService $createCustomer,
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
        BomProject $project,
        BomProjectType $type,
        BomProjectCustomer $customer,
        Request $request,
        UpdateBomProjectCustomerService $updateCustomer,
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
        BomProject $project,
        BomProjectType $type,
        BomProjectCustomer $customer,
        DeleteBomProjectCustomerService $deleteCustomer,
    ): JsonResponse {
        $this->ensureCustomerBelongsToType($project, $type, $customer);

        $deleteCustomer->handle($customer);

        return response()->json(null, 204);
    }

    public function saveSheet(
        BomProject $project,
        BomProjectType $type,
        BomProjectCustomer $customer,
        Request $request,
    ): JsonResponse {
        $this->ensureCustomerBelongsToType($project, $type, $customer);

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

        $customer->sheet = $data['sheet'];
        $customer->save();

        return response()->json(['saved_at' => now()->toIso8601String()]);
    }

    private function ensureTypeBelongsToProject(BomProject $project, BomProjectType $type): void
    {
        abort_unless((int) $type->bom_project_id === (int) $project->id, 404);
    }

    private function ensureCustomerBelongsToType(
        BomProject $project,
        BomProjectType $type,
        BomProjectCustomer $customer,
    ): void {
        $this->ensureTypeBelongsToProject($project, $type);

        abort_unless((int) $customer->bom_project_type_id === (int) $type->id, 404);
    }

    private function payload(BomProjectCustomer $customer): array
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
