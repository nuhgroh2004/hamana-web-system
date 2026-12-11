<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionDelivery;

class UpdateDeliveryService
{
    public function handle(ProductionDelivery $delivery, array $data): ProductionDelivery
    {
        $delivery->update([
            'project_id' => $data['project_id'],
            'pickup_date' => $data['pickup_date'] ?? null,
            'pickup_time' => $data['pickup_time'] ?? null,
            'picker' => trim((string) ($data['picker'] ?? '')),
            'status' => $data['status'],
        ]);

        return $delivery;
    }
}
