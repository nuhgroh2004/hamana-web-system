<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionIncident;

class DeleteIncidentService
{
    public function handle(ProductionIncident $incident): void
    {
        $incident->delete();
    }
}
