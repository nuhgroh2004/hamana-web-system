<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionDelivery;

class CreateDeliveryService
{
    public function handle(array $data): ProductionDelivery
    {
        return ProductionDelivery::query()->create([
            'project_id' => $data['project_id'],
            'pickup_date' => $data['pickup_date'] ?? null,
            'pickup_time' => $data['pickup_time'] ?? null,
            'picker' => trim((string) ($data['picker'] ?? '')),
            'status' => $data['status'],
        ]);
    }
}
