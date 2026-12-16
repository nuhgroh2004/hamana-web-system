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
            'production_number' => trim((string) $data['production_number']),
            'model' => trim((string) $data['model']),
            'type' => trim((string) $data['type']),
            'customer' => trim((string) $data['customer']),
            'started_at' => $data['started_at'] ?? null,
            'finished_at' => $data['finished_at'] ?? null,
            'defect_status' => $data['defect_status'] ?? null,
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            'step' => (int) ($data['step'] ?? 0),
        ]);
    }
}
