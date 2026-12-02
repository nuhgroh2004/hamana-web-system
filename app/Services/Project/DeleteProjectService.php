<?php

namespace App\Services\Project;

use App\Models\Project;

class DeleteProjectService
{
    /**
     * Delete a BOM project; types and customers follow via cascade.
     */
    public function handle(Project $project): void
    {
        $project->delete();
    }
}
