<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\ProductionDelivery;
use App\Services\DashboardProduksi\CreateDeliveryService;
use App\Services\DashboardProduksi\DeleteDeliveryService;
use App\Services\DashboardProduksi\UpdateDeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductionDeliveryController extends Controller
{
    public function store(Request $request, CreateDeliveryService $createDelivery): JsonResponse
    {
        $data = $request->validate($this->rules());

        return response()->json([
            'data' => $createDelivery->handle($data),
        ], 201);
    }

    public function update(
        Request $request,
        ProductionDelivery $delivery,
        UpdateDeliveryService $updateDelivery,
    ): JsonResponse {
        $data = $request->validate($this->rules());

        return response()->json([
            'data' => $updateDelivery->handle($delivery, $data),
        ]);
    }

    public function destroy(ProductionDelivery $delivery, DeleteDeliveryService $deleteDelivery): JsonResponse
    {
        $deleteDelivery->handle($delivery);

        return response()->json(null, 204);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:production_projects,id'],
            'pickup_date' => ['nullable', 'date'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'picker' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'in:wait,sched,done'],
        ];
    }
}
