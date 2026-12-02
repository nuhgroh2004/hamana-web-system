<?php

namespace App\Services\Project;

use App\Models\ProjectType;

class DeleteProjectTypeService
{
    /**
     * Delete a project type; its customers follow via cascade.
     */
    public function handle(ProjectType $type): void
    {
        $type->delete();
    }
}
