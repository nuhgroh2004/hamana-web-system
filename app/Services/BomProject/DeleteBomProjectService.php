<?php

namespace App\Services\BomProject;

use App\Models\BomProject;

class DeleteBomProjectService
{
    /**
     * Delete a BOM project; types and customers follow via cascade.
     */
    public function handle(BomProject $project): void
    {
        $project->delete();
    }
}
