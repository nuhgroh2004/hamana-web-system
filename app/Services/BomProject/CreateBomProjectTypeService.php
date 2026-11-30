<?php

namespace App\Services\BomProject;

use App\Models\BomProject;
use App\Models\BomProjectType;

class CreateBomProjectTypeService
{
    /**
     * Create a type under the given project.
     */
    public function handle(BomProject $project, array $data): BomProjectType
    {
        return $project->types()->create([
            'nama' => trim((string) $data['nama']),
        ]);
    }
}
