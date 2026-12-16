<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionProject;

class CreateProjectService
{
    /**
     * Create a production project.
     */
    public function handle(array $data): ProductionProject
    {
        return ProductionProject::query()->create([
            'unit_number' => trim((string) $data['unit_number']),
            'model' => trim((string) $data['model']),
            'type' => trim((string) $data['type']),
            'customer' => trim((string) $data['customer']),
            'pickup_date' => $data['pickup_date'] ?? null,
            'step' => (int) ($data['step'] ?? 0),
        ]);
    }
}
