<?php

namespace App\Services\Project;

use App\Models\ProjectType;

class UpdateProjectTypeService
{
    /**
     * Update a project type.
     */
    public function handle(ProjectType $type, array $data): ProjectType
    {
        $type->nama = trim((string) $data['nama']);
        $type->save();

        return $type;
    }
}
