<?php

namespace App\Services\BomProject;

use App\Models\BomProjectType;

class DeleteBomProjectTypeService
{
    /**
     * Delete a project type; its customers follow via cascade.
     */
    public function handle(BomProjectType $type): void
    {
        $type->delete();
    }
}
