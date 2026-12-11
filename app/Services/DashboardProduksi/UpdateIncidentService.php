<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionIncident;

class UpdateIncidentService
{
    public function handle(ProductionIncident $incident, array $data): ProductionIncident
    {
        $incident->update([
            'project_id' => $data['project_id'] ?? null,
            'date' => $data['date'],
            'title' => trim((string) $data['title']),
            'severity' => $data['severity'],
            'step' => $data['step'],
            'note' => trim((string) ($data['note'] ?? '')),
        ]);

        return $incident->load('project');
    }
}
