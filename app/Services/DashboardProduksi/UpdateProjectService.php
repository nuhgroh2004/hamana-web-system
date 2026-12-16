<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionProject;

class UpdateProjectService
{
    /**
     * Update a production project.
     */
    public function handle(ProductionProject $project, array $data): ProductionProject
    {
        $project->update([
            'unit_number' => trim((string) $data['unit_number']),
            'model' => trim((string) $data['model']),
            'type' => trim((string) $data['type']),
            'customer' => trim((string) $data['customer']),
            'pickup_date' => $data['pickup_date'] ?? null,
            'step' => (int) ($data['step'] ?? $project->step),
        ]);

        return $project;
    }
}
