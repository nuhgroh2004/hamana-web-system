<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionIncident;

class CreateIncidentService
{
    public function handle(array $data): ProductionIncident
    {
        return ProductionIncident::query()->create([
            'project_id' => $data['project_id'],
            'date' => $data['date'],
            'title' => trim((string) $data['title']),
            'severity' => $data['severity'],
            'step' => $data['step'],
            'note' => trim((string) ($data['note'] ?? '')),
        ]);
    }
}
