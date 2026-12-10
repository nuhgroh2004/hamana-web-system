<?php

namespace App\Services\DashboardProduksi;

use App\Models\ProductionProject;

class DeleteProjectService
{
    /**
     * Delete a production project.
     */
    public function handle(ProductionProject $project): void
    {
        $project->delete();
    }
}
